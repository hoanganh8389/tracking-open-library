<?php
/**
 * Plugin Name:       Tracking Open Library
 * Plugin URI:        https://github.com/hoanganh8389/tracking-open-library
 * Description:       Community tracking for Open BA (formerly Bizcity Open Library): read-only GitHub webhook intake, verified sync from bizcity-platform, CPT projection at /tracking-open-library/ and the [bizcity_open_library] API browser (default /open-library/).
 * Version:           0.30.2
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Johnny Chu (Chu Hoàng Anh)
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tracking-open-library
 *
 * [2026-12-11 05:19 PM Johnny Chu - Chu Hoàng Anh] LCL-C03 — tệp chính: nạp lớp, móc vòng đời (multisite: bảng theo từng site), cron, REST, CLI.
 * [2026-12-11 08:10 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — bỏ "Network: true": từng site tự kích hoạt được (vẫn kích hoạt cả mạng được).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'TOL_VERSION', '0.30.2' ); // [2026-12-31 11:42 PM Johnny Chu - Chu Hoàng Anh] CONG-KHAI — 0.30.2 lọc mã nội bộ ở trang khách · [2026-12-30 06:14 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-SEO — 0.28.0 chủ đề Open BA vào sitemap · [2026-12-29 10:37 PM Johnny Chu - Chu Hoàng Anh] OBF-1 — 0.27.1 tên hiển thị Open Backend · [2026-12-27 11:01 PM Johnny Chu - Chu Hoàng Anh] OBM-G4 — 0.27.0 bí danh repo open-backend · [2026-12-26 02:27 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-FRAME — 0.26.0 trang plugin trong khung open-hub · [2026-12-26 02:14 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-MENU — 0.25.0 bộ lọc bol_ba_status · [2026-12-26 12:21 PM Johnny Chu - Chu Hoàng Anh] LCL-PIN-COMMIT — 0.24.1 tải manifest theo commit · [2026-12-25 10:28 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES chắt từ Silk — 0.24.0 trang chắt từ Silk · [2026-12-25 09:39 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES bố cục — 0.23.1 bảng chủ đề ngay hàng · [2026-12-25 09:11 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES bước 3 — 0.23.0 trang /open-ba/ · [2026-12-25 08:46 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-CUTOVER C4 — 0.22.0 nguồn mặc định open-ba, khoá open-ba nhúng sẵn · [2026-12-22 08:29 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-UX — 0.21.3 ô tìm kiếm giãn đủ rộng, trang chủ tra cứu có chữ tiếng Anh thật cho bản /en/ · [2026-12-22 01:52 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA — 0.21.2 tên hiển thị Open BA · [2026-12-16 03:19 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-C10 — 0.21.1 tra Silk bỏ dấu, cùng luật Node · [2026-12-15 10:59 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-11 — 0.21.0 evidence + bản đồ lỗi · [2026-12-15 09:22 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-11 — 0.20.0 hợp đồng (schema JSON) · [2026-12-15 08:56 PM Johnny Chu - Chu Hoàng Anh] ON-10 HOTFIX — [2026-12-15 09:01 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-10 HOTFIX — 0.19.1 route framework khớp (@ thoát) · [2026-12-15 08:07 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-10 — 0.19.0 framework (bản phát hành lõi) · // [2026-12-15 07:50 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-09 HOTFIX — 0.18.1 đầu Markdown đúng khuôn · // [2026-12-15 07:07 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-09 — 0.18.0 thư viện @2 + view=workflow · // [2026-12-15 04:44 PM Johnny Chu - Chu Hoàng Anh] ON-05 HOTFIX — 0.17.1 sửa 500 của format=md · // [2026-12-15 04:34 PM Johnny Chu - Chu Hoàng Anh] ON-05 — 0.17.0 Markdown + llms.txt · // [2026-12-15 03:31 PM Johnny Chu - Chu Hoàng Anh] ON-05 — 0.16.0 Silk cho agent theo ngân sách · // [2026-12-14 07:18 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — 0.15.0 dùng lại có phiếu test · [2026-12-14 07:10 PM Johnny Chu - Chu Hoàng Anh] HUB-I18N — 0.14.1 đường dẫn có tiền tố ngôn ngữ · [2026-12-14 05:40 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — 0.14.0 nền trắng, Silk của repo cộng đồng · [2026-12-12 02:43 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — 0.7.0 trang tác động và kiểm chứng · [2026-12-11 06:44 PM Johnny Chu - Chu Hoàng Anh] LCL-C05 — REST chỉ đọc + endpoint agent · [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — 0.4.0 red-team · [2026-12-11 07:32 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — 0.5.0 runtime tự khai + nhận hồ sơ OAuth
define( 'TOL_DIR', plugin_dir_path( __FILE__ ) );

require_once TOL_DIR . 'includes/core/class-tol-json.php';
require_once TOL_DIR . 'includes/core/class-tol-rules.php';
require_once TOL_DIR . 'includes/core/class-tol-metrics.php'; // [2026-12-11 05:55 PM Johnny Chu - Chu Hoàng Anh] LCL-C04
require_once TOL_DIR . 'includes/core/class-tol-agent.php'; // [2026-12-11 06:44 PM Johnny Chu - Chu Hoàng Anh] LCL-C05
require_once TOL_DIR . 'includes/core/class-tol-runtime.php'; // [2026-12-11 07:32 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — số đếm runtime tự khai
require_once TOL_DIR . 'includes/core/class-tol-reference.php'; // [2026-12-11 10:04 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — tra cứu kiểu Reference
require_once TOL_DIR . 'includes/core/class-tol-impact.php'; // [2026-12-12 02:43 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — ma trận năng lực, chỉ số, ba chiều tin cậy
require_once TOL_DIR . 'includes/core/class-tol-repos.php'; // [2026-12-12 06:52 PM Johnny Chu - Chu Hoàng Anh] MAT-10e — repo của cộng đồng có tệp đồng ý
require_once TOL_DIR . 'includes/core/class-tol-neuralese.php'; // [2026-12-15 03:31 PM Johnny Chu - Chu Hoàng Anh] ON-05 — phép chiếu Open Neuralese đã tính sẵn
require_once TOL_DIR . 'includes/core/class-tol-scrub.php'; // [2026-12-31 11:42 PM Johnny Chu - Chu Hoàng Anh] CONG-KHAI
require_once TOL_DIR . 'includes/core/class-tol-silk.php'; // [2026-12-14 12:29 AM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — sợi nghiệp vụ đã công bố
require_once TOL_DIR . 'includes/core/class-tol-ba.php'; // [2026-12-25 09:11 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES bước 3 — trang nghiệp vụ từ library/_ba/
require_once TOL_DIR . 'includes/core/class-tol-receipts.php'; // [2026-12-12 10:06 PM Johnny Chu - Chu Hoàng Anh] MAT-10e — biên nhận công việc đã ký
foreach ( array( 'config', 'store', 'webhook', 'worker', 'sync', 'projection', 'library-shortcode', 'catalog', 'community', 'moderation', 'rest', 'reconcile', 'backup', 'oauth', 'reference-pages', 'impact-page', 'repos-page', 'agents-page', 'benchmark-page', 'ba-page', 'admin' ) as $tol_f ) require_once TOL_DIR . "includes/wp/class-tol-$tol_f.php";
unset( $tol_f );

/** Kích hoạt: một site, hoặc cả mạng (cài bảng cho các site hiện có; site khác tự cài lần đầu dùng qua maybe_install). */
function tol_activate( $network_wide ) {
	if ( is_multisite() && $network_wide ) {
		foreach ( get_sites( array( 'fields' => 'ids', 'number' => 500 ) ) as $id ) { switch_to_blog( $id ); tol_activate_site(); restore_current_blog(); }
	} else {
		tol_activate_site();
	}
}
function tol_activate_site() {
	TOL_Store::install();
	TOL_Projection::register();
	flush_rewrite_rules();
	if ( ! wp_next_scheduled( 'tol_sync_cron' ) ) wp_schedule_event( time() + 60, 'hourly', 'tol_sync_cron' );
}
register_activation_hook( __FILE__, 'tol_activate' );

// [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — tắt cả mạng ⇒ gỡ lịch cron trên MỌI site (trước chỉ site hiện tại). Không xoá dữ liệu.
function tol_deactivate_site() {
	wp_clear_scheduled_hook( 'tol_sync_cron' );
	wp_clear_scheduled_hook( 'tol_worker' );
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, function ( $network_wide ) {
	if ( is_multisite() && $network_wide ) { foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $id ) { switch_to_blog( $id ); tol_deactivate_site(); restore_current_blog(); } }
	else tol_deactivate_site();
} );

// site mới trong mạng
add_action( 'wp_initialize_site', function ( $site ) {
	if ( ! function_exists( 'is_plugin_active_for_network' ) ) require_once ABSPATH . 'wp-admin/includes/plugin.php';
	if ( ! is_plugin_active_for_network( plugin_basename( __FILE__ ) ) ) return;
	switch_to_blog( $site->blog_id ); tol_activate_site(); restore_current_blog();
}, 20 );
// xoá hẳn một site (thao tác có chủ ý của quản trị mạng) ⇒ xoá luôn bảng của site đó
add_filter( 'wpmu_drop_tables', function ( $tables ) { return array_merge( $tables, TOL_Store::tables() ); } );

add_action( 'init', function () {
	TOL_Projection::register();
	TOL_Library_Shortcode::register();
	TOL_Reference_Pages::register(); // [2026-12-11 10:04 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — /open-library/<thư viện>/<loại>/<tên>/
	TOL_Impact_Page::register(); // [2026-12-12 02:43 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — /open-library/impact/, /open-library/vi/impact/
	TOL_Repos_Page::register(); // [2026-12-12 06:52 PM Johnny Chu - Chu Hoàng Anh] MAT-10e — /open-library/repos/, /open-library/vi/repos/
	TOL_Agents_Page::register(); // [2026-12-12 10:06 PM Johnny Chu - Chu Hoàng Anh] MAT-10e — /open-library/agents/
	require_once TOL_DIR . 'includes/wp/class-tol-private.php';
	TOL_Private::register(); // [2026-12-31 12:06 AM Johnny Chu - Chu Hoàng Anh] CONG-KHAI — khách không xem trang điểm kiểm nội bộ.
	TOL_Benchmark_Page::register(); // [2026-12-13 12:46 AM Johnny Chu - Chu Hoàng Anh] LCL — /open-library/benchmark/
	require_once TOL_DIR . 'includes/wp/class-tol-silk-page.php';
	TOL_Silk_Page::register(); // [2026-12-14 12:29 AM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — /open-library/silks/, /open-library/silk/<owner>/<repo>/<id>/
	TOL_Ba_Page::register(); // [2026-12-25 09:11 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES bước 3 — /open-ba/, /open-ba/<miền>/<chủ đề>/ (trang có [open_ba])
	TOL_Community::register();   // [2026-12-11 05:55 PM Johnny Chu - Chu Hoàng Anh] LCL-C04 — [tracking_open_library]
}, 20 );
TOL_Moderation::register();
add_action( 'rest_api_init', array( 'TOL_Webhook', 'register' ) );
add_action( 'rest_api_init', array( 'TOL_Rest', 'register' ) ); // [2026-12-11 06:44 PM Johnny Chu - Chu Hoàng Anh] LCL-C05 — GET chỉ đọc
add_filter( 'bizcity_open_hub_llms_sections', array( 'TOL_Rest', 'llms_lines' ) ); // [2026-12-15 04:34 PM Johnny Chu - Chu Hoàng Anh] ON-05 — Silk trong /llms.txt (open-hub có filter thì mới gọi) // [2026-12-11 06:44 PM Johnny Chu - Chu Hoàng Anh] LCL-C05 — GET chỉ đọc
add_action( 'tol_worker', function () { TOL_Worker::run(); } );
add_action( 'tol_sync_cron', function () {
	TOL_Store::maybe_install();
	TOL_Sync::run();
	TOL_Worker::run(); // dự phòng khi cron đơn lẻ sau webhook bị lỡ
	TOL_Reconcile::run(); // [2026-12-11 06:56 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — lấy lại sự kiện PR bị mất webhook (BOL_RECONCILE)
	if ( ! wp_next_scheduled( 'tol_sync_cron' ) ) wp_schedule_event( time() + 3600, 'hourly', 'tol_sync_cron' );
} );
add_action( 'admin_init', array( 'TOL_Store', 'maybe_install' ) );
add_action( 'init', function () { // [2026-12-11 05:55 PM Johnny Chu - Chu Hoàng Anh] LCL-C04 — nâng bảng (bol_moderation_log) + luật URL mới sau khi cập nhật plugin
	if ( get_option( 'tol_db_version' ) !== TOL_Store::DB_VERSION ) { TOL_Store::install(); flush_rewrite_rules( false ); }
	// [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — site ngoài 500 site đầu lúc bật cả mạng (hoặc lịch bị mất) ⇒ tự hẹn lại cron ở lượt dùng đầu
	if ( ! wp_next_scheduled( 'tol_sync_cron' ) ) wp_schedule_event( time() + 60, 'hourly', 'tol_sync_cron' );
	// [2026-12-11 07:32 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — luật URL mới (/claim/) khi đổi phiên bản plugin mà không đổi bảng
	if ( get_option( 'tol_rules_version' ) !== TOL_VERSION ) { flush_rewrite_rules( false ); update_option( 'tol_rules_version', TOL_VERSION, false ); }
}, 30 );
if ( is_admin() ) TOL_Admin::register();
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once TOL_DIR . 'includes/wp/class-tol-cli.php';
	WP_CLI::add_command( 'tol', 'TOL_CLI' );
}
