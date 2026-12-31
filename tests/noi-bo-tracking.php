<?php
// [2026-12-31 01:40 PM Johnny Chu - Chu Hoàng Anh] CONG-KHAI — khách ở /tracking/ và trang người đóng góp chỉ thấy số tổng, không thấy mã việc. Chạy: php tests/noi-bo-tracking.php
define( 'ABSPATH', '/' ); define( 'DAY_IN_SECONDS', 86400 );
$GLOBALS['admin'] = false; $GLOBALS['tol_shortcode'] = null;
function current_user_can( $c ) { return 'manage_options' === $c && $GLOBALS['admin']; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_attr( $s ) { return esc_html( $s ); } function esc_url( $s ) { return esc_html( $s ); }
function home_url( $p = '' ) { return 'https://x' . $p; } function get_permalink() { return 'https://x/tracking/'; } function get_option( $k, $d = false ) { return 'tol_last_success' === $k ? time() : $d; }
function wp_date( $f, $t ) { return gmdate( $f, $t ); } function wp_json_encode( $v ) { return json_encode( $v ); } function get_transient() { return false; } function set_transient() {} function wp_unslash( $v ) { return $v; }
function add_query_arg( $a, $u ) { return $u . '?' . http_build_query( array_filter( (array) $a ) ); } function selected() { return ''; } function checked() { return ''; } function human_time_diff() { return '1 phút'; }
class TOL_Config { static function display_tz() { return 'Asia/Ho_Chi_Minh'; } static function stale_after() { return 86400; } }
class TOL_Store { static $ev = array(); static function active() { return (object) array( 'signature_state' => 'VERIFIED', 'generation' => 7, 'source_sha' => str_repeat( 'a', 40 ) ); } static function queue_lag() { return null; } static function live_events() { return self::$ev; } static function file() { return ''; } }
class TOL_Catalog { static function repos() { return array( 'open-ketoan' => 'o/open-ketoan' ); } static function roles() { return array(); } static function get() { return null; } static function coverage() { return null; } }
class TOL_OAuth { const RESULTS = array(); static function claim( $id ) { return 'gh:1' === $id ? array( 'login' => 'nguoi-a', 'at' => 1 ) : null; } static function avatar( $id ) { return 'https://avatars.example/' . $id; } static function enabled() { return false; } }
class TOL_Library_Shortcode { static function css() { return ''; } static function page_url() { return 'https://x/open-library/'; } static function pct() { return '1 %'; } }
foreach ( array( 'core/class-tol-json', 'core/class-tol-metrics', 'core/class-tol-runtime', 'wp/class-tol-private', 'wp/class-tol-projection', 'wp/class-tol-community' ) as $f ) if ( is_file( __DIR__ . "/../includes/$f.php" ) ) require_once __DIR__ . "/../includes/$f.php";
$ev = function ( $n, $id, $role ) { return (object) array( 'event_id' => "e$n$role", 'event_type' => 'author' === $role ? 'pr.merged' : 'pr.reviewed', 'occurred_at' => gmdate( 'Y-m-d\TH:i:s\Z', time() - 3600 ), 'repo_slug' => 'o/open-ketoan', 'pr_number' => $n, 'release' => null, 'asset_ids' => array(), 'verification_state' => 'pending',
	'summary' => 'feat(BL-30 L1-C18): việc nội bộ', 'source_ref' => (object) array( 'type' => 'pr', 'value' => "o/open-ketoan#$n" ), 'source_sha' => null, 'public_actor_ids' => array( (object) array( 'id' => $id, 'role' => $role ) ) ); };
TOL_Store::$ev = array( $ev( 11, 'gh:1', 'author' ), $ev( 12, 'gh:1', 'author' ), $ev( 11, 'gh:2', 'reviewer' ) );
$hong = 0; $is = function ( $ok, $t ) use ( &$hong ) { $hong += ! $ok; echo ( $ok ? 'ĐẠT  ' : 'HỎNG ' ) . "$t\n"; };
$noi = '/BL-30|L1-C18|chưa đo|Chưa đo|chờ xác minh|STALE|hàng đợi|thế hệ|open-ketoan#|\/pull\//u';
$khach = TOL_Community::shortcode(); $is( ! preg_match( $noi, $khach ), 'khách ở /tracking/ không thấy mã việc, trạng thái nội bộ' );
$is( false !== strpos( $khach, '@nguoi-a' ) && false !== strpos( $khach, 'avatars.example/gh:1' ) && false !== strpos( $khach, '<td>2</td>' ), 'khách thấy tên, ảnh và số đóng góp' );
$is( false !== strpos( $khach, '#2' ) && false === strpos( $khach, 'avatars.example/gh:2' ), 'người chưa nhận hồ sơ chỉ hiện mã số' );
$p = TOL_Projection::render_contributor( (object) array( 'id' => 'gh:1' ) ); $is( ! preg_match( $noi, $p ) && false !== strpos( $p, '<span class="bol-n">2</span>' ), 'trang người đóng góp: khách chỉ thấy số' );
$GLOBALS['admin'] = true;
$is( false !== strpos( TOL_Community::shortcode(), 'BL-30' ) && false !== strpos( TOL_Projection::render_contributor( (object) array( 'id' => 'gh:1' ) ), '/pull/11' ), 'quản trị viên vẫn xem đủ' );
exit( $hong ? 1 : 0 );
