<?php
/**
 * [2026-12-11 05:19 PM Johnny Chu - Chu Hoàng Anh] LCL-C03 — gỡ plugin: MẶC ĐỊNH GIỮ dữ liệu (sổ sự kiện, hàng đợi, thế hệ, bài CPT).
 * Chỉ xoá khi wp-config.php có define( 'BOL_UNINSTALL_DROP', true ) — xoá bảng bol_*, tuỳ chọn tol_*, bài bol_* trên MỌI site.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) exit;
if ( ! defined( 'BOL_UNINSTALL_DROP' ) || true !== BOL_UNINSTALL_DROP ) return;

function tol_uninstall_site() {
	global $wpdb;
	foreach ( array( 'events', 'sync_queue', 'generations', 'files', 'moderation_log' ) as $t ) $wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'bol_' . $t ); // phpcs:ignore
	// [2026-12-11 06:56 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — thêm tuỳ chọn reconcile
	// [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — sửa: chú thích cũ nằm cùng dòng đã nuốt lệnh delete_option; thêm tol_live_marked, transient tol_* (đệm, giới hạn tần suất), meta _tol_reporters
	foreach ( array( 'tol_db_version', 'tol_last_sync', 'tol_last_success', 'tol_projection', 'tol_last_reconcile', 'tol_reconcile_fails', 'tol_reconcile_wait_until', 'tol_live_marked', 'tol_claims', 'tol_rules_version', 'tol_ref_rules' ) as $o ) delete_option( $o ); // [2026-12-11 07:32 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — tol_claims (hồ sơ đã nhận)
	foreach ( array( 'tol_catalog_', 'tol_m_', 'tol_api_', 'tol_whf_', 'tol_oa_', 'tol_oar_', 'tol_libpage', 'tol_catalog2_', 'tol_ref_' ) as $p ) { // [2026-12-11 10:04 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — đệm Reference
		$like = $wpdb->esc_like( '_transient_' . $p ) . '%'; $like2 = $wpdb->esc_like( '_transient_timeout_' . $p ) . '%';
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $like, $like2 ) ); // phpcs:ignore
	}
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->commentmeta} WHERE meta_key = %s", '_tol_reporters' ) ); // phpcs:ignore
	foreach ( array( 'bol_library', 'bol_asset', 'bol_release', 'bol_contributor' ) as $type ) {
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", $type ) );
		foreach ( $ids as $id ) wp_delete_post( (int) $id, true );
	}
	wp_clear_scheduled_hook( 'tol_sync_cron' );
	wp_clear_scheduled_hook( 'tol_worker' );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $id ) { switch_to_blog( $id ); tol_uninstall_site(); restore_current_blog(); }
} else {
	tol_uninstall_site();
}
