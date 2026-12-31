<?php
// [2026-12-31 12:07 AM Johnny Chu - Chu Hoàng Anh] CONG-KHAI — khách không xem được trang điểm kiểm nội bộ. Chạy: php tests/noi-bo.php
define( 'ABSPATH', '/' );
$GLOBALS['admin'] = false; $GLOBALS['tuyen'] = '';
class Chuyen extends Exception {}
function current_user_can( $c ) { return 'manage_options' === $c && $GLOBALS['admin']; }
function nocache_headers() {} function add_action() {}
function wp_safe_redirect( $u, $m ) { throw new Chuyen( "$m $u" ); }
class TOL_Impact_Page { static function lang() { return 'impact' === $GLOBALS['tuyen'] ? 'vi' : ''; } }
class TOL_Benchmark_Page { static function lang() { return 'benchmark' === $GLOBALS['tuyen'] ? 'en' : ''; } }
class TOL_Agents_Page { static function lang() { return 'agents' === $GLOBALS['tuyen'] ? 'vi' : ''; } }
class TOL_Reference_Pages { static function base_url() { return 'https://x/open-library/'; } }
require __DIR__ . '/../includes/wp/class-tol-private.php';
$hong = 0;
foreach ( array( 'impact', 'benchmark', 'agents', 'khac' ) as $t ) foreach ( array( false, true ) as $a ) {
	$GLOBALS['tuyen'] = $t; $GLOBALS['admin'] = $a; $r = 'xem';
	try { @TOL_Private::guard(); } catch ( Chuyen $e ) { $r = $e->getMessage(); }
	$mong = ( 'khac' === $t || $a ) ? 'xem' : '302 https://x/open-library/';
	$hong += $r !== $mong; echo ( $r === $mong ? 'ĐẠT  ' : 'HỎNG ' ) . $t . ( $a ? ' quản trị' : ' khách' ) . " → $r\n";
}
$s = (string) file_get_contents( __DIR__ . '/../includes/wp/class-tol-reference-sitemap.php' );
$ok = ! preg_match( '/(Impact|Benchmark|Agents)_Page::url/', $s ); $hong += ! $ok; echo ( $ok ? 'ĐẠT  ' : 'HỎNG ' ) . "sitemap không có trang nội bộ\n";
exit( $hong ? 1 : 0 );
