<?php
/**
 * [2026-12-11 05:19 PM Johnny Chu - Chu Hoàng Anh] LCL-C03 — cửa nạp webhook GitHub CHỈ ĐỌC: POST /wp-json/bizcity-library/v1/github.
 * [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — mọi regex neo "$" thêm cờ D: PCRE cho "$" khớp trước "\n" cuối, RegExp của JS thì không ⇒ trước đây PHP nhận "abc\n" mà Node từ chối (lệch bộ kiểm, lọt giá trị có xuống dòng).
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
		if ( ! is_string( $event ) || ! preg_match( '/^[a-z_]{1,40}$/D', $event ) ) return array( 400, 'bad_event', 'Thiếu / sai X-GitHub-Event.' );
		if ( ! is_string( $delivery ) || ! preg_match( '/^[A-Za-z0-9-]{8,64}$/D', $delivery ) ) return array( 400, 'bad_delivery', 'Thiếu / sai X-GitHub-Delivery.' );
		return null;
	}

	/** [2026-12-11 06:56 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — khoá đếm lần sai chữ ký theo IP băm (không lưu IP thô). */
	public static function fail_key() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
		return 'tol_whf_' . substr( hash_hmac( 'sha256', TOL_Rest::client_bucket( $ip ), wp_salt( 'nonce' ) ), 0, 24 ); // [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — IPv6 gộp /64
	}

	public static function receive( WP_REST_Request $req ) {
		TOL_Store::maybe_install();
		// [2026-12-11 06:56 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — chống dội: quá BOL_WEBHOOK_FAIL_RATE lần sai chữ ký / phút từ một IP ⇒ 429 trước cả khi tính HMAC; giao đúng chữ ký không bao giờ bị đếm
		$fk = self::fail_key(); $fails = (int) get_transient( $fk );
		if ( $fails >= TOL_Config::webhook_fail_rate() ) { $r = new WP_REST_Response( array( 'code' => 'too_many_failures', 'message' => 'Quá nhiều lần sai chữ ký.' ), 429 ); $r->header( 'Retry-After', '60' ); return $r; }
		$raw = (string) $req->get_body();
		$bad = self::gate( TOL_Config::secret(), $raw, $req->get_header( 'x_hub_signature_256' ), $req->get_header( 'x_github_event' ), $req->get_header( 'x_github_delivery' ), TOL_Config::max_body() );
		if ( $bad ) { if ( 401 === $bad[0] ) set_transient( $fk, $fails + 1, 60 ); return new WP_REST_Response( array( 'code' => $bad[1], 'message' => $bad[2] ), $bad[0] ); }
		$event = $req->get_header( 'x_github_event' );
		if ( 'ping' === $event ) return new WP_REST_Response( array( 'status' => 'pong' ), 200 );
		if ( ! in_array( $event, self::EVENTS, true ) ) return new WP_REST_Response( array( 'status' => 'ignored', 'reason' => 'loại sự kiện không theo dõi' ), 202 );
		// [2026-12-11 06:56 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — áp lực ngược: hàng đợi đầy ⇒ 503 (GitHub ghi lần giao hỏng; đối soát TOL_Reconcile lấy lại sự kiện), không nạp vô hạn
		if ( TOL_Store::pending() >= TOL_Config::queue_max() ) return new WP_REST_Response( array( 'code' => 'queue_full', 'message' => 'Hàng đợi đầy — thử lại sau.' ), 503 );
		$r = TOL_Store::enqueue( $req->get_header( 'x_github_delivery' ), $event, $raw );
		if ( 'quarantined' === $r ) return new WP_REST_Response( array( 'status' => 'quarantined', 'reason' => 'R-LA-10 cùng delivery khác thân' ), 409 );
		if ( 'queued' === $r ) TOL_Worker::kick();
		return new WP_REST_Response( array( 'status' => $r ), 202 );
	}
}
