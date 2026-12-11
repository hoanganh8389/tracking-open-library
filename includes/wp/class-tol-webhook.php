<?php
/**
 * [2026-12-11 05:19 PM Johnny Chu - Chu Hoàng Anh] LCL-C03 — cửa nạp webhook GitHub CHỈ ĐỌC: POST /wp-json/bizcity-library/v1/github.
 * Thứ tự: cỡ thân → HMAC X-Hub-Signature-256 trên THÂN THÔ (hash_equals, trước khi giải mã JSON) → tiêu đề sự kiện / delivery
 * → nạp bền vào bol_sync_queue → 202. Không gọi API GitHub, không ghi gì về GitHub. Bộ chuẩn hoá chạy ở worker (TOL_Worker), không trong yêu cầu.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Webhook {
	const NS = 'bizcity-library/v1';
	const EVENTS = array( 'pull_request', 'pull_request_review' );

	public static function register() {
		register_rest_route( self::NS, '/github', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'receive' ),
			'permission_callback' => '__return_true', // xác thực = HMAC trong receive(); không có phiên WP
		) );
	}

	/** Phần kiểm thuần (không đụng CSDL) — test gọi thẳng. Trả array( mã HTTP, mã ngắn, thông điệp ) hoặc null nếu qua. */
	public static function gate( $secret, $raw, $sig, $event, $delivery, $max ) {
		if ( ! is_string( $secret ) || strlen( $secret ) < 20 ) return array( 503, 'not_configured', 'Chưa cấu hình BOL_WEBHOOK_SECRET (≥ 20 ký tự).' );
		if ( strlen( $raw ) > $max ) return array( 413, 'too_large', 'Thân quá lớn.' );
		if ( ! is_string( $sig ) || ! hash_equals( 'sha256=' . hash_hmac( 'sha256', $raw, $secret ), $sig ) ) return array( 401, 'bad_signature', 'Chữ ký HMAC không khớp.' );
		if ( ! is_string( $event ) || ! preg_match( '/^[a-z_]{1,40}$/', $event ) ) return array( 400, 'bad_event', 'Thiếu / sai X-GitHub-Event.' );
		if ( ! is_string( $delivery ) || ! preg_match( '/^[A-Za-z0-9-]{8,64}$/', $delivery ) ) return array( 400, 'bad_delivery', 'Thiếu / sai X-GitHub-Delivery.' );
		return null;
	}

	public static function receive( WP_REST_Request $req ) {
		TOL_Store::maybe_install();
		$raw = (string) $req->get_body();
		$bad = self::gate( TOL_Config::secret(), $raw, $req->get_header( 'x_hub_signature_256' ), $req->get_header( 'x_github_event' ), $req->get_header( 'x_github_delivery' ), TOL_Config::max_body() );
		if ( $bad ) return new WP_REST_Response( array( 'code' => $bad[1], 'message' => $bad[2] ), $bad[0] );
		$event = $req->get_header( 'x_github_event' );
		if ( 'ping' === $event ) return new WP_REST_Response( array( 'status' => 'pong' ), 200 );
		if ( ! in_array( $event, self::EVENTS, true ) ) return new WP_REST_Response( array( 'status' => 'ignored', 'reason' => 'loại sự kiện không theo dõi' ), 202 );
		$r = TOL_Store::enqueue( $req->get_header( 'x_github_delivery' ), $event, $raw );
		if ( 'quarantined' === $r ) return new WP_REST_Response( array( 'status' => 'quarantined', 'reason' => 'R-LA-10 cùng delivery khác thân' ), 409 );
		if ( 'queued' === $r ) TOL_Worker::kick();
		return new WP_REST_Response( array( 'status' => $r ), 202 );
	}
}
