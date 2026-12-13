<?php
/**
 * [2026-12-14 12:28 AM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — trang sợi nghiệp vụ, cùng trang gốc với Reference:
 *   <gốc>/silks/                        danh sách, tìm theo ý định / từ khoá      (và <gốc>/vi/silks/)
 *   <gốc>/silk/<owner>/<repo>/<id>/     trang tài sản của một sợi                 (và <gốc>/vi/silk/…)
 * Dữ liệu từ library/_silk/*.json của thế hệ đã kiểm đang dùng. Sợi không còn trong index (rút đồng ý) ⇒ 404 ở lần đồng bộ sau.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Silk_Page {
	const QV = array( 'tol_silk', 'tol_silk_owner', 'tol_silk_repo', 'tol_silk_id' );

	public static function register() {
		add_filter( 'query_vars', function ( $v ) { return array_merge( $v, self::QV ); } );
		$id = TOL_Reference_Pages::page_id();
		if ( $id ) {
			$b = preg_quote( TOL_Reference_Pages::base(), '#' );
			foreach ( array( 'en' => '', 'vi' => 'vi/' ) as $l => $p ) {
				add_rewrite_rule( '^' . $b . '/' . $p . 'silks/?$', 'index.php?page_id=' . (int) $id . '&tol_silk=' . $l, 'top' );
				add_rewrite_rule( '^' . $b . '/' . $p . 'silk/([A-Za-z0-9-]{1,39})/([A-Za-z0-9._-]{1,100})/([a-z0-9][a-z0-9.-]{0,99})/?$', 'index.php?page_id=' . (int) $id . '&tol_silk=' . $l . '&tol_silk_owner=$matches[1]&tol_silk_repo=$matches[2]&tol_silk_id=$matches[3]', 'top' );
			}
		}
		add_action( 'template_redirect', array( __CLASS__, 'route' ), 5 );
		add_filter( 'redirect_canonical', function ( $r ) { return self::lang() ? false : $r; } );
		add_filter( 'the_title', function ( $t, $pid = 0 ) { return self::lang() && $pid && (int) $pid === TOL_Reference_Pages::page_id() && ! is_admin() ? self::title() : $t; }, 10, 2 );
		add_filter( 'document_title_parts', function ( $p ) { if ( self::lang() ) $p['title'] = self::title(); return $p; } );
		add_filter( 'get_canonical_url', function ( $u, $post ) { return self::lang() && $post && (int) $post->ID === TOL_Reference_Pages::page_id() ? self::canonical() : $u; }, 10, 2 );
		foreach ( array( 'wpseo_canonical', 'rank_math/frontend/canonical' ) as $f ) add_filter( $f, function ( $u ) { return self::lang() ? self::canonical() : $u; } );
		foreach ( array( 'wpseo_title', 'rank_math/frontend/title' ) as $f ) add_filter( $f, function ( $t ) { return self::lang() ? self::title() . ' – ' . get_bloginfo( 'name' ) : $t; } );
		add_filter( 'wp_robots', function ( $r ) { if ( self::lang() && ! self::items() ) $r['noindex'] = true; return $r; } );
		add_filter( 'language_attributes', function ( $a ) { $l = self::lang(); return $l ? preg_replace( '/lang="[^"]*"/', 'lang="' . $l . '"', $a ) : $a; } );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 5 );
	}

	public static function lang() { $l = did_action( 'parse_query' ) ? get_query_var( 'tol_silk' ) : ''; return in_array( $l, array( 'en', 'vi' ), true ) ? $l : ''; }

	/** Sợi đang xem: mục, null khi là trang danh sách, false khi đường trỏ sợi không có. */
	public static function current() {
		$id = (string) get_query_var( 'tol_silk_id' );
		if ( '' === $id ) return null;
		$it = TOL_Silk::find( self::items(), (string) get_query_var( 'tol_silk_owner' ), (string) get_query_var( 'tol_silk_repo' ), $id );
		return $it ? $it : false;
	}

	public static function items() {
		static $mem = null;
		if ( null !== $mem ) return $mem;
		$a = TOL_Store::active();
		if ( ! $a ) return $mem = array();
		$lists = array();
		foreach ( TOL_Store::file_paths( (int) $a->id ) as $p ) if ( preg_match( TOL_Silk::FILE_RE, $p ) ) $lists[] = TOL_Silk::parse( TOL_Store::file( $p ) );
		return $mem = TOL_Silk::merge( $lists );
	}

	public static function url( $lang ) { return TOL_Reference_Pages::base_url() . ( 'vi' === $lang ? 'vi/' : '' ) . 'silks/'; }
	public static function url_item( $it, $lang ) { return TOL_Reference_Pages::base_url() . ( 'vi' === $lang ? 'vi/' : '' ) . 'silk/' . $it['owner'] . '/' . $it['repo'] . '/' . $it['id'] . '/'; }
	public static function canonical() { $it = self::current(); return $it ? self::url_item( $it, self::lang() ) : self::url( self::lang() ); }
	public static function title() { $it = self::current(); return ( $it ? $it['title'] . ' — ' : '' ) . TOL_Silk::t( 'title', self::lang() ) . ' — Open Library'; }

	/** Đường trỏ sợi không có (chưa công bố, đã rút) ⇒ 404 thật. */
	public static function route() {
		if ( ! self::lang() || false !== self::current() ) return;
		global $wp_query; $wp_query->set_404(); status_header( 404 ); nocache_headers();
	}

	public static function head() {
		$l = self::lang(); $it = $l ? self::current() : false;
		if ( ! $l || false === $it ) return;
		$url = function ( $k ) use ( $it ) { return $it ? self::url_item( $it, $k ) : self::url( $k ); };
		foreach ( array( 'en' => 'en', 'vi' => 'vi', 'x-default' => 'en' ) as $h => $k ) echo '<link rel="alternate" hreflang="' . esc_attr( $h ) . '" href="' . esc_url( $url( $k ) ) . '">' . "\n";
		echo '<meta name="description" content="' . esc_attr( $it ? $it['intent'] : TOL_Silk::t( 'lead', $l ) ) . '">' . "\n";
	}

	public static function render() {
		$l = self::lang(); $o = 'vi' === $l ? 'en' : 'vi'; $it = self::current();
		if ( false === $it ) return '';
		$other = $it ? self::url_item( $it, $o ) : self::url( $o );
		$h = TOL_Community::css() . TOL_Silk::css() . '<div class="bol bol-silk" lang="' . esc_attr( $l ) . '"><nav class="bol-crumbs" aria-label="Breadcrumb"><a href="' . esc_url( TOL_Reference_Pages::base_url() ) . '">Open Library</a> › '
			. ( $it ? '<a href="' . esc_url( self::url( $l ) ) . '">' . esc_html( TOL_Silk::t( 'title', $l ) ) . '</a> › <span>' . esc_html( $it['id'] ) . '</span>' : '<span>' . esc_html( TOL_Silk::t( 'title', $l ) ) . '</span>' )
			. ' · <a href="' . esc_url( $other ) . '" hreflang="' . esc_attr( $o ) . '" lang="' . esc_attr( $o ) . '">' . esc_html( TOL_Silk::t( 'other', $l ) ) . '</a></nav>';
		if ( $it ) return $h . TOL_Silk::render_asset( $it, $l ) . '</div>';
		$q = TOL_Library_Shortcode::arg( 'silk_q', '/^[^<>"]{1,80}$/uD' );
		return $h . TOL_Silk::render_list( self::items(), $l, $q, self::url( $l ), function ( $x ) use ( $l ) { return self::url_item( $x, $l ); } ) . '</div>';
	}
}
