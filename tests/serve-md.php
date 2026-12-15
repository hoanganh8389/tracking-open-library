<?php
/**
 * T24 — TOL_Rest::serve với kết quả WP_REST_Response (agent/silks …?format=md). Chạy trong tiến trình riêng vì giả lập vài hàm WordPress.
 * Ca thật 15/12/2026 trên bizcity.vn: array_merge( …, WP_REST_Response, … ) ⇒ TypeError ⇒ 500.
 *
 * @package tracking-open-library
 */
// [2026-12-15 04:44 PM Johnny Chu - Chu Hoàng Anh] ON-05 HOTFIX — test hồi quy cho nhánh Markdown của serve().
define( 'ABSPATH', '/nonexistent/' );
function get_transient( $k ) { return false; }
function set_transient( $k, $v, $t ) { return true; }
function wp_salt( $s ) { return 'salt'; }
function wp_json_encode( $v ) { return json_encode( $v ); }
function is_wp_error( $v ) { return false; }
function get_option( $k, $d = false ) { return $d; }
class TOL_Config { public static function api_rate() { return 100; } public static function source_repo() { return 'o/r'; } public static function stale_after() { return 86400; } }
class TOL_Store { public static function maybe_install() {} public static function active() { return null; } }
class WP_REST_Request { private $h = array(); public function get_header( $k ) { return isset( $this->h[ $k ] ) ? $this->h[ $k ] : ''; } public function set_header( $k, $v ) { $this->h[ $k ] = $v; } }
class WP_REST_Response { public $data; public $status; public $headers = array(); public function __construct( $d = null, $s = 200 ) { $this->data = $d; $this->status = $s; } public function header( $k, $v ) { $this->headers[ $k ] = $v; } public function get_data() { return $this->data; } }
require dirname( __DIR__ ) . '/includes/wp/class-tol-rest.php';
$bad = array();
try {
	$r   = new WP_REST_Request();
	$md  = function () { return new WP_REST_Response( "# md\n", 200 ); };
	$res = TOL_Rest::serve( $r, $md );
	if ( "# md\n" !== $res->get_data() || 200 !== $res->status || empty( $res->headers['ETag'] ) || 'nosniff' !== $res->headers['X-Content-Type-Options'] ) $bad[] = 'Markdown phải đi thẳng, kèm ETag và nosniff';
	$r->set_header( 'if_none_match', $res->headers['ETag'] );
	if ( 304 !== TOL_Rest::serve( $r, $md )->status ) $bad[] = 'ETag trùng ⇒ 304';
	$j = TOL_Rest::serve( new WP_REST_Request(), function () { return array( 'data' => array( 'x' => 1 ) ); } );
	if ( ! is_array( $j->get_data() ) || TOL_Rest::SCHEMA !== $j->get_data()['schema_version'] ) $bad[] = 'JSON vẫn bọc schema_version';
	// [2026-12-15 08:04 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-10 — serve_md nhận cả route silk lẫn route framework, bỏ qua route khác
	$rq = function ( $route, $fmt ) { return new class( $route, $fmt ) extends WP_REST_Request { private $ro; private $fm; public function __construct( $ro, $fm ) { $this->ro = $ro; $this->fm = $fm; } public function get_route() { return $this->ro; } public function get_param( $k ) { return 'format' === $k ? $this->fm : null; } }; };
	$ns = '/' . TOL_Rest::NS;
	foreach ( array( '/agent/silks/o/r/x' => true, '/agent/frameworks/o/r/r@1.0.0' => true, '/agent/contracts/o/r/spine/app-lock' => true, '/agent/evidence/o/r/20261215T081917092Z-592c70133f179fa1' => true, '/agent/failure-maps/o/r/web/A' => true, '/agent/evidence' => false, '/agent/contracts' => false, '/agent/assets/x' => false, '/agent/frameworks' => false ) as $path => $want ) {
		ob_start(); $served = TOL_Rest::serve_md( false, new WP_REST_Response( "# md\n", 200 ), $rq( $ns . $path, 'md' ) ); $out = ob_get_clean();
		if ( $want !== $served || ( $want && "# md\n" !== $out ) ) $bad[] = "serve_md $path: mong " . ( $want ? 'văn bản thuần' : 'bỏ qua' );
	}
	if ( false !== TOL_Rest::serve_md( false, new WP_REST_Response( "# md\n", 200 ), $rq( $ns . '/agent/frameworks/o/r/r@1.0.0', 'json' ) ) ) $bad[] = 'format=json không được đi thẳng';
} catch ( Throwable $e ) {
	$bad[] = get_class( $e ) . ': ' . $e->getMessage();
}
echo $bad ? 'KHÔNG ĐẠT: ' . implode( ' | ', $bad ) . "\n" : "ĐẠT\n";
exit( $bad ? 1 : 0 );
