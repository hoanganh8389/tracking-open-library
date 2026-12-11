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
	foreach ( array( 'tol_db_version', 'tol_last_sync', 'tol_last_success', 'tol_projection' ) as $o ) delete_option( $o );
	foreach ( array( 'bol_library', 'bol_asset', 'bol_release', 'bol_contributor' ) as $type ) {
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", $type ) );
		foreach ( $ids as $id ) wp_delete_post( (int) $id, true );
	}
	wp_clear_scheduled_hook( 'tol_sync_cron' );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $id ) { switch_to_blog( $id ); tol_uninstall_site(); restore_current_blog(); }
} else {
	tol_uninstall_site();
}
