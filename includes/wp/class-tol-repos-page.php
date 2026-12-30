<?php
/**
 * [2026-12-22 01:52 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA — tên hiển thị Open BA (tên cũ Open Library), chủ chốt 2026-12-22; slug, REST, shortcode, bảng, khoá giữ nguyên.
 * [2026-12-12 06:52 PM Johnny Chu - Chu Hoàng Anh] MAT-10e — danh sách repo của cộng đồng: <gốc>/repos/ (tiếng Anh, ngôn ngữ gốc) và <gốc>/vi/repos/.
 * Cùng trang gốc với Reference; dữ liệu từ thế hệ đã kiểm đang dùng (TOL_Repos). Link ra repo của người khác: rel="ugc nofollow".
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Repos_Page {
	const QV = 'tol_repos'; // 'en' | 'vi'

	public static function register() {
		add_filter( 'query_vars', function ( $v ) { $v[] = self::QV; return $v; } );
		$id = TOL_Reference_Pages::page_id();
		if ( $id ) {
			$b = preg_quote( TOL_Reference_Pages::base(), '#' );
			// [2026-12-14 07:10 PM Johnny Chu - Chu Hoàng Anh] HUB-I18N — luật không mở đầu bằng "^": plugin đa ngôn ngữ ghép tiền tố (zh-tw)/ vào trước, "^" giữa chuỗi làm luật không bao giờ khớp (WordPress tự neo).
			add_rewrite_rule( $b . '/repos/?$', 'index.php?page_id=' . (int) $id . '&' . self::QV . '=en', 'top' );
			add_rewrite_rule( $b . '/vi/repos/?$', 'index.php?page_id=' . (int) $id . '&' . self::QV . '=vi', 'top' );
		}
		add_filter( 'redirect_canonical', function ( $r ) { return self::lang() ? false : $r; } );
		add_filter( 'the_title', function ( $t, $pid = 0 ) { return self::lang() && $pid && (int) $pid === TOL_Reference_Pages::page_id() && ! is_admin() ? self::title() : $t; }, 10, 2 );
		add_filter( 'document_title_parts', function ( $p ) { if ( self::lang() ) $p['title'] = self::title(); return $p; } );
		add_filter( 'get_canonical_url', function ( $u, $post ) { return self::lang() && $post && (int) $post->ID === TOL_Reference_Pages::page_id() ? self::url( self::lang() ) : $u; }, 10, 2 );
		foreach ( array( 'wpseo_canonical', 'rank_math/frontend/canonical' ) as $f ) add_filter( $f, function ( $u ) { return self::lang() ? self::url( self::lang() ) : $u; } );
		foreach ( array( 'wpseo_title', 'rank_math/frontend/title' ) as $f ) add_filter( $f, function ( $t ) { return self::lang() ? self::title() . ' – ' . get_bloginfo( 'name' ) : $t; } );
		add_filter( 'wp_robots', function ( $r ) { if ( self::lang() && ! self::repos() ) $r['noindex'] = true; return $r; } ); // chưa có repo nào ⇒ trang rỗng, không lập chỉ mục
		add_filter( 'language_attributes', function ( $a ) { $l = self::lang(); return $l ? preg_replace( '/lang="[^"]*"/', 'lang="' . $l . '"', $a ) : $a; } );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 5 );
	}

	public static function lang() { $l = did_action( 'parse_query' ) ? get_query_var( self::QV ) : ''; return in_array( $l, array( 'en', 'vi' ), true ) ? $l : ''; }
	public static function url( $lang ) { return TOL_Reference_Pages::base_url() . ( 'vi' === $lang ? 'vi/' : '' ) . 'repos/'; }
	public static function title() { return TOL_Repos::t( 'title', self::lang() ) . ' — Open BA'; }
	/** Repo đang được hiện; chưa có dữ liệu đã kiểm ⇒ mảng rỗng. */
	public static function repos() {
		static $m = null;
		if ( null === $m ) $m = (array) TOL_Repos::parse( TOL_Store::file( 'library/_community/repos.json' ) );
		return $m;
	}

	public static function head() {
		$l = self::lang(); if ( ! $l ) return;
		foreach ( array( 'en' => 'en', 'vi' => 'vi', 'x-default' => 'en' ) as $h => $k ) echo '<link rel="alternate" hreflang="' . esc_attr( $h ) . '" href="' . esc_url( self::url( $k ) ) . '">' . "\n";
		echo '<meta name="description" content="' . esc_attr( TOL_Repos::t( 'lead', $l ) ) . '">' . "\n";
	}

	private static function e( $k, $l ) { return esc_html( TOL_Repos::t( $k, $l ) ); }

	public static function render() {
		$l = self::lang(); $o = 'vi' === $l ? 'en' : 'vi'; $repos = self::repos();
		$h = TOL_Community::css() . '<style>.bol-repos{list-style:none;margin:24px 0;padding:0}.bol-repos>li{border-top:1px solid #e5e7eb;padding:16px 0;margin:0}.bol-repos h2{font-size:18px;margin:0 0 4px;overflow-wrap:anywhere}.bol-repos p{margin:4px 0}</style>'
			. '<div class="bol bol-ref" lang="' . esc_attr( $l ) . '"><nav class="bol-crumbs" aria-label="Breadcrumb"><a href="' . esc_url( TOL_Reference_Pages::base_url() ) . '">Open BA</a> › <span>' . self::e( 'title', $l ) . '</span>'
			. ' · <a href="' . esc_url( self::url( $o ) ) . '" hreflang="' . esc_attr( $o ) . '" lang="' . esc_attr( $o ) . '">' . self::e( 'other', $l ) . '</a></nav>'
			. '<p class="bol-lead">' . self::e( 'lead', $l ) . '</p><p class="bol-meta">' . self::e( 'scope', $l ) . '</p>';
		list( $rows, $page, $pages ) = TOL_Repos::page( $repos, TOL_Library_Shortcode::arg( 'lib_page', '/^[0-9]{1,4}$/D' ) ); // [2026-12-12 07:01 PM Johnny Chu - Chu Hoàng Anh] MAT-10h — phân trang
		$h .= $rows ? '<ul class="bol-repos">' . implode( '', array_map( function ( $r ) use ( $l ) { return self::item( $r, $l ); }, $rows ) ) . '</ul>' : '<p class="bol-unk">' . self::e( 'empty', $l ) . '</p>';
		if ( $pages > 1 ) {
			$nav = array();
			if ( $page > 1 ) $nav[] = '<a href="' . esc_url( add_query_arg( 'lib_page', $page - 1, self::url( $l ) ) ) . '" rel="prev">‹</a>';
			$nav[] = '<span>' . (int) $page . ' / ' . (int) $pages . '</span>';
			if ( $page < $pages ) $nav[] = '<a href="' . esc_url( add_query_arg( 'lib_page', $page + 1, self::url( $l ) ) ) . '" rel="next">›</a>';
			$h .= '<p class="bol-meta">' . implode( ' ', $nav ) . '</p>';
		}
		if ( TOL_Private::can() && TOL_Agents_Page::rows() ) $h .= '<p><a href="' . esc_url( TOL_Agents_Page::url( $l ) ) . '">' . esc_html( TOL_Receipts::t( 'title', $l ) ) . '</a></p>'; // [2026-12-12 10:06 PM Johnny Chu - Chu Hoàng Anh] MAT-10e
		$h .= '<h2>' . self::e( 'how', $l ) . '</h2><ol>';
		foreach ( array( 'how_1', 'how_2', 'how_3' ) as $k ) $h .= '<li>' . self::e( $k, $l ) . '</li>';
		return $h . '</ol><p><a href="https://github.com/hoanganh8389/open-agent" rel="noopener">' . self::e( 'tool', $l ) . '</a></p></div>';
	}

	private static function item( $r, $l ) {
		$meta = array();
		foreach ( array( 'language', 'license' ) as $k ) if ( $r[ $k ] ) $meta[] = esc_html( $r[ $k ] );
		if ( $r['pushed'] ) $meta[] = self::e( 'updated', $l ) . ' ' . esc_html( $r['pushed'] );
		$meta[] = self::e( 'since', $l ) . ' <a href="' . esc_url( 'https://github.com/' . $r['slug'] . '/blob/' . $r['consent_sha'] . '/.bizcity/open-agent.json' ) . '" rel="ugc nofollow noopener">' . esc_html( $r['since'] ) . '</a>';
		return '<li><h2><a href="' . esc_url( 'https://github.com/' . $r['slug'] ) . '" rel="ugc nofollow noopener">' . esc_html( $r['slug'] ) . '</a></h2>'
			. ( $r['description'] ? '<p>' . esc_html( $r['description'] ) . '</p>' : '<p class="bol-unk">' . self::e( 'no_desc', $l ) . '</p>' )
			. ( $r['fork_of'] ? '<p class="bol-meta">' . self::e( 'fork', $l ) . ' ' . esc_html( $r['fork_of'] ) . '</p>' : '' )
			. '<p class="bol-meta">' . implode( ' · ', $meta ) . '</p>'
			. ( $r['topics'] ? '<p class="bol-meta">' . esc_html( implode( ', ', $r['topics'] ) ) . '</p>' : '' )
			. ( $r['available'] ? '' : '<p class="bol-meta bol-stale">' . self::e( 'unavailable', $l ) . '</p>' ) . '</li>';
	}
}
