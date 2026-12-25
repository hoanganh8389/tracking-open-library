<?php
/**
 * [2026-12-22 01:52 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA — tên hiển thị Open BA (tên cũ Open Library), chủ chốt 2026-12-22; slug, REST, shortcode, bảng, khoá giữ nguyên.
 * [2026-12-11 05:19 PM Johnny Chu - Chu Hoàng Anh] LCL-C03 — màn trạng thái (Công cụ → Tracking Open Library): chỉ xem + hai nút có nonce và quyền manage_options.
 * Không có ô sửa cấu hình / khoá / bí mật (chỉ ở wp-config.php). Không hiện thân webhook.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Admin {
	public static function register() {
		add_action( 'admin_menu', function () {
			add_management_page( 'Tracking Open BA', 'Tracking Open BA', 'manage_options', 'tracking-open-library', array( __CLASS__, 'page' ) );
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
		echo '<div class="wrap"><h1>Tracking Open BA</h1>';
		if ( $notice ) { delete_transient( 'tol_notice_' . get_current_user_id() ); echo '<div class="notice notice-info"><p>' . esc_html( $notice ) . '</p></div>'; }
		echo '<table class="widefat striped" style="max-width:900px"><tbody>';
		$row = function ( $k, $v ) { echo '<tr><th style="width:240px">' . esc_html( $k ) . '</th><td>' . $v . '</td></tr>'; };
		$row( 'Phiên bản plugin', esc_html( TOL_VERSION ) );
		$row( 'Nguồn', '<code>' . esc_html( TOL_Config::source_base() . TOL_Config::source_ref() . '/' . TOL_Sync::MANIFEST ) . '</code>' );
		$row( 'Thế hệ đang dùng', $a ? esc_html( "thế hệ {$a->generation} @ " . substr( $a->source_sha, 0, 12 ) . " · {$a->signature_state} · {$a->created_at} UTC" ) . ( 'UNSIGNED' === $a->signature_state ? ' <strong>— chưa ký: chỉ kiểm nguyên vẹn, chưa chứng minh nguồn</strong>' : '' ) : '<em>chưa có — bấm Đồng bộ</em>' );
		// [2026-12-25 09:11 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES bước 3 — trang gốc Open BA và dữ liệu library/_ba/
		$bi = TOL_Ba_Page::index();
		$row( 'Trang Open BA', ( TOL_Ba_Page::page_id() ? '<a href="' . esc_url( TOL_Ba_Page::base_url() ) . '">' . esc_html( TOL_Ba_Page::base_url() ) . '</a>' : '<em>chưa có — tạo trang đã đăng có shortcode [open_ba] (ví dụ đường /open-ba/)</em>' ) . ' · ' . ( $bi ? esc_html( "library/_ba/: {$bi['topics']} chủ đề, {$bi['pages']} trang" ) : esc_html( 'library/_ba/: không có hoặc sai khuôn trong thế hệ đang dùng' ) ) );
		$row( 'Lần đồng bộ gần nhất', $last ? esc_html( wp_date( 'Y-m-d H:i', $last['at'] ) . " · {$last['status']} · {$last['message']}" ) : '—' );
		$row( 'Projection', $proj ? esc_html( substr( $proj['hash'], 0, 23 ) . '… · ' . wp_json_encode( $proj['counts'] ) ) : '—' );
		$q = TOL_Store::queue_counts(); $parts = array(); foreach ( $q as $k => $n ) $parts[] = "$k $n";
		$row( 'Hàng đợi webhook', esc_html( $parts ? implode( ' · ', $parts ) : 'trống' ) );
		$row( 'Webhook', '<code>' . esc_html( rest_url( TOL_Webhook::NS . '/github' ) ) . '</code> · bí mật ' . ( strlen( TOL_Config::secret() ) >= 20 ? 'đã cấu hình' : '<strong>CHƯA cấu hình (BOL_WEBHOOK_SECRET)</strong>' ) );
		$row( 'Khoá tin cậy', TOL_Config::trusted_keys() ? ( defined( 'BOL_TRUSTED_KEYS' ) && '' !== BOL_TRUSTED_KEYS ? 'BOL_TRUSTED_KEYS' : 'khoá nhúng sẵn (bizcity-library-2026)' ) : 'chưa có (BOL_TRUSTED_KEYS)' . ( TOL_Config::allow_unsigned() ? ' · đang nhận manifest chưa ký (BOL_ALLOW_UNSIGNED)' : '' ) );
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
		echo '</tbody></table>';
		self::candidates();
		echo '</div>';
	}

	/** [2026-12-11 06:44 PM Johnny Chu - Chu Hoàng Anh] LCL-C05 — ứng viên cải tiến + đánh giá tra cứu (library/_agent/ của thế hệ đang dùng). Chỉ đọc: người duyệt chuyển thành issue ở repo chủ; plugin không tạo issue / PR. */
	private static function candidates() {
		$c = json_decode( (string) TOL_Store::file( 'library/_agent/candidates.json' ), true );
		$e = json_decode( (string) TOL_Store::file( 'library/_agent/eval/report.json' ), true );
		echo '<h2>Tra cứu cho agent</h2><p>REST chỉ đọc: <code>' . esc_html( rest_url( TOL_Rest::NS . '/agent/search' ) ) . '?q=…</code> · tần suất ' . (int) TOL_Config::api_rate() . ' / phút / IP.</p>';
		if ( is_array( $e ) && isset( $e['bol_search'] ) ) {
			$b = $e['bol_search']; $o = $e['baseline_find'];
			echo '<p>Đánh giá ' . esc_html( $e['search_version'] . ' trên ' . $e['library'] . '@' . $e['release'] ) . ': ' . (int) $e['counts']['positive'] . ' ca dương, ' . (int) $e['counts']['negative'] . ' ca âm — hit@1 ' . esc_html( $b['hit_at_1'] ) . ' %, hit@5 ' . esc_html( $b['hit_at_5'] ) . ' %, MRR ' . esc_html( $b['mrr'] ) . ', ca âm sạch ' . esc_html( $b['negatives_clean'] ) . ' % (find cũ: hit@5 ' . esc_html( $o['hit_at_5'] ) . ' %).</p>';
		}
		if ( ! is_array( $c ) || ! isset( $c['candidates'] ) || ! is_array( $c['candidates'] ) ) { echo '<p><em>Thế hệ này chưa có library/_agent/candidates.json.</em></p>'; return; }
		echo '<h2>Ứng viên cải tiến (' . count( $c['candidates'] ) . ')</h2><p>' . esc_html( (string) $c['notice'] ) . '<br>Ưu tiên: ' . esc_html( (string) $c['priority_rule'] ) . '</p>';
		echo '<table class="widefat striped"><thead><tr><th>Việc</th><th>Tài sản</th><th>Repo dùng</th><th>Lý do</th><th>Bằng chứng</th></tr></thead><tbody>';
		foreach ( array_slice( $c['candidates'], 0, 30 ) as $x ) {
			$ev = array(); foreach ( isset( $x['evidence'] ) && is_array( $x['evidence'] ) ? $x['evidence'] : array() as $y ) $ev[] = esc_html( (string) $y['kind'] . ': ' . (string) $y['ref'] );
			echo '<tr><td>' . esc_html( (string) $x['action'] ) . '</td><td><code>' . esc_html( (string) $x['asset_id'] ) . '</code></td><td>' . (int) $x['repos'] . '</td><td>' . esc_html( (string) $x['reason'] ) . '</td><td>' . implode( '<br>', $ev ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput -- từng mục đã esc_html
		}
		echo '</tbody></table><p>Chưa đo (không bịa): ';
		$nm = array(); foreach ( isset( $c['not_measured'] ) && is_array( $c['not_measured'] ) ? $c['not_measured'] : array() as $x ) $nm[] = esc_html( (string) $x['signal'] . ' — ' . (string) $x['why'] );
		echo implode( '; ', $nm ) . '.</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- từng mục đã esc_html
	}
}
