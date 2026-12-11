<?php
/**
 * [2026-12-11 05:19 PM Johnny Chu - Chu Hoàng Anh] LCL-C03 — màn trạng thái (Công cụ → Tracking Open Library): chỉ xem + hai nút có nonce và quyền manage_options.
 * Không có ô sửa cấu hình / khoá / bí mật (chỉ ở wp-config.php). Không hiện thân webhook.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Admin {
	public static function register() {
		add_action( 'admin_menu', function () {
			add_management_page( 'Tracking Open Library', 'Tracking Open Library', 'manage_options', 'tracking-open-library', array( __CLASS__, 'page' ) );
		} );
		add_action( 'admin_post_tol_sync', array( __CLASS__, 'act_sync' ) );
		add_action( 'admin_post_tol_worker', array( __CLASS__, 'act_worker' ) );
	}

	private static function guard( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Không đủ quyền.', 403 );
		check_admin_referer( $action );
	}

	public static function act_sync() {
		self::guard( 'tol_sync' );
		$r = TOL_Sync::run( true );
		self::back( $r['status'] . ': ' . $r['message'] );
	}

	public static function act_worker() {
		self::guard( 'tol_worker' );
		$r = TOL_Worker::run();
		$parts = array(); foreach ( $r as $k => $v ) if ( $v ) $parts[] = "$k $v";
		self::back( 'hàng đợi: ' . ( $parts ? implode( ', ', $parts ) : 'không có việc' ) );
	}

	private static function back( $msg ) {
		set_transient( 'tol_notice_' . get_current_user_id(), $msg, 60 );
		wp_safe_redirect( admin_url( 'tools.php?page=tracking-open-library' ) );
		exit;
	}

	private static function button( $action, $label ) {
		return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin-right:8px">'
			. wp_nonce_field( $action, '_wpnonce', true, false ) . '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">'
			. '<button class="button" type="submit">' . esc_html( $label ) . '</button></form>';
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) return;
		TOL_Store::maybe_install();
		$a = TOL_Store::active(); $last = get_option( 'tol_last_sync' ); $proj = get_option( 'tol_projection' );
		$notice = get_transient( 'tol_notice_' . get_current_user_id() );
		echo '<div class="wrap"><h1>Tracking Open Library</h1>';
		if ( $notice ) { delete_transient( 'tol_notice_' . get_current_user_id() ); echo '<div class="notice notice-info"><p>' . esc_html( $notice ) . '</p></div>'; }
		echo '<table class="widefat striped" style="max-width:900px"><tbody>';
		$row = function ( $k, $v ) { echo '<tr><th style="width:240px">' . esc_html( $k ) . '</th><td>' . $v . '</td></tr>'; };
		$row( 'Phiên bản plugin', esc_html( TOL_VERSION ) );
		$row( 'Nguồn', '<code>' . esc_html( TOL_Config::source_base() . TOL_Config::source_ref() . '/' . TOL_Sync::MANIFEST ) . '</code>' );
		$row( 'Thế hệ đang dùng', $a ? esc_html( "thế hệ {$a->generation} @ " . substr( $a->source_sha, 0, 12 ) . " · {$a->signature_state} · {$a->created_at} UTC" ) . ( 'UNSIGNED' === $a->signature_state ? ' <strong>— chưa ký: chỉ kiểm nguyên vẹn, chưa chứng minh nguồn</strong>' : '' ) : '<em>chưa có — bấm Đồng bộ</em>' );
		$row( 'Lần đồng bộ gần nhất', $last ? esc_html( wp_date( 'Y-m-d H:i', $last['at'] ) . " · {$last['status']} · {$last['message']}" ) : '—' );
		$row( 'Projection', $proj ? esc_html( substr( $proj['hash'], 0, 23 ) . '… · ' . wp_json_encode( $proj['counts'] ) ) : '—' );
		$q = TOL_Store::queue_counts(); $parts = array(); foreach ( $q as $k => $n ) $parts[] = "$k $n";
		$row( 'Hàng đợi webhook', esc_html( $parts ? implode( ' · ', $parts ) : 'trống' ) );
		$row( 'Webhook', '<code>' . esc_html( rest_url( TOL_Webhook::NS . '/github' ) ) . '</code> · bí mật ' . ( strlen( TOL_Config::secret() ) >= 20 ? 'đã cấu hình' : '<strong>CHƯA cấu hình (BOL_WEBHOOK_SECRET)</strong>' ) );
		$row( 'Khoá tin cậy', TOL_Config::trusted_keys() ? 'đã cấu hình' : 'chưa có (BOL_TRUSTED_KEYS)' . ( TOL_Config::allow_unsigned() ? ' · đang nhận manifest chưa ký (BOL_ALLOW_UNSIGNED)' : '' ) );
		echo '</tbody></table><p>' . self::button( 'tol_sync', 'Đồng bộ ngay' ) . self::button( 'tol_worker', 'Chạy hàng đợi' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- đã thoát trong button()
		echo '<h2>Các lần đồng bộ</h2><table class="widefat striped"><thead><tr><th>#</th><th>Thế hệ</th><th>Commit</th><th>Chữ ký</th><th>Trạng thái</th><th>Lỗi</th><th>Lúc (UTC)</th></tr></thead><tbody>';
		foreach ( TOL_Store::recent_generations() as $g ) {
			echo '<tr><td>' . (int) $g->id . '</td><td>' . (int) $g->generation . '</td><td><code>' . esc_html( substr( $g->source_sha, 0, 8 ) ) . '</code></td><td>' . esc_html( $g->signature_state ) . '</td><td>' . esc_html( $g->status )
				. '</td><td>' . esc_html( wp_trim_words( (string) $g->errors, 30 ) ) . '</td><td>' . esc_html( $g->created_at ) . '</td></tr>';
		}
		echo '</tbody></table><h2>Webhook gần đây</h2><table class="widefat striped"><thead><tr><th>Delivery</th><th>Sự kiện</th><th>Trạng thái</th><th>Lần thử</th><th>Ghi chú</th><th>Nhận lúc (UTC)</th></tr></thead><tbody>';
		foreach ( TOL_Store::recent_queue() as $r ) {
			echo '<tr><td><code>' . esc_html( $r->delivery_id ) . '</code></td><td>' . esc_html( $r->gh_event ) . '</td><td>' . esc_html( $r->status ) . '</td><td>' . (int) $r->attempts . '</td><td>' . esc_html( $r->last_error ?: $r->event_id ) . '</td><td>' . esc_html( $r->received_at ) . '</td></tr>';
		}
		// [2026-12-11 05:55 PM Johnny Chu - Chu Hoàng Anh] LCL-C04 — kiểm duyệt: hàng chờ (màn Bình luận của WP) + nhật ký
		$held = 0;
		foreach ( TOL_Moderation::TYPES as $type ) $held += (int) get_comments( array( 'post_type' => $type, 'status' => 'hold', 'count' => true ) );
		echo '</tbody></table><h2>Kiểm duyệt bình luận</h2><p>' . (int) $held . ' bình luận chờ duyệt — <a href="' . esc_url( admin_url( 'edit-comments.php?comment_status=moderated' ) ) . '">mở hàng chờ</a>.</p>';
		echo '<table class="widefat striped"><thead><tr><th>Lúc (UTC)</th><th>Bình luận</th><th>Bài</th><th>Thao tác</th><th>Người</th></tr></thead><tbody>';
		foreach ( TOL_Store::recent_moderation( 15 ) as $r ) {
			echo '<tr><td>' . esc_html( $r->created_at ) . '</td><td>' . (int) $r->comment_id . '</td><td>' . (int) $r->post_id . '</td><td>' . esc_html( $r->action ) . '</td><td>' . (int) $r->actor_user_id . '</td></tr>';
		}
		echo '</tbody></table></div>';
	}
}
