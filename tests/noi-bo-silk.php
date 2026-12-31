<?php
// CONG-KHAI — khách không thấy mục nội bộ của Silk. Chạy: php tests/noi-bo-silk.php
define( 'ABSPATH', '/' );
function current_user_can( $c ) { return $GLOBALS['admin']; }
require __DIR__ . '/../includes/core/class-tol-silk.php';
require __DIR__ . '/../includes/wp/class-tol-private.php';
$s = array(); foreach ( TOL_Silk::SECTIONS as $k ) $s[] = array( 'key' => $k, 'text' => array( 'x' ) );
$hong = 0;
foreach ( array( false => 'reuse,applicability', true => 'tests,acceptance,reuse,limits,applicability' ) as $a => $mong ) {
	$GLOBALS['admin'] = (bool) $a; TOL_Private::gon();
	$r = implode( ',', array_column( TOL_Silk::shown( $s ), 'key' ) );
	$hong += $r !== $mong; echo ( $r === $mong ? 'ĐẠT  ' : 'HỎNG ' ) . ( $a ? 'quản trị' : 'khách' ) . " → $r\n";
}
exit( $hong ? 1 : 0 );
