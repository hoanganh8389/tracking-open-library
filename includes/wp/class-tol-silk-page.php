<?php
/**
 * [2026-12-22 01:52 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA — tên hiển thị Open BA (tên cũ Open Library), chủ chốt 2026-12-22; slug, REST, shortcode, bảng, khoá giữ nguyên.
 * [2026-12-14 12:28 AM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — trang sợi nghiệp vụ, cùng trang gốc với Reference:
 *   <gốc>/silks/                        danh sách, tìm theo ý định / từ khoá      (và <gốc>/vi/silks/)
 *   <gốc>/silk/<owner>/<repo>/<id>/     trang tài sản của một sợi                 (và <gốc>/vi/silk/…)
 *   <gốc>/portfolio/<tên GitHub>/       sợi mà một người được ghi công, noindex   [2026-12-14 05:03 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3
 *   <gốc>/repos/<owner>/<repo>/         sợi và người đóng góp của một repo
 * Dữ liệu từ library/_silk/*.json của thế hệ đã kiểm đang dùng. Sợi không còn trong index (rút đồng ý) ⇒ 404 ở lần đồng bộ sau.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Silk_Page {
	const QV = array( 'tol_silk', 'tol_silk_owner', 'tol_silk_repo', 'tol_silk_id', 'tol_silk_who' );

	public static function register() {
		add_filter( 'query_vars', function ( $v ) { return array_merge( $v, self::QV ); } );
		$id = TOL_Reference_Pages::page_id();
		if ( $id ) {
			$b = preg_quote( TOL_Reference_Pages::base(), '#' );
			foreach ( array( 'en' => '', 'vi' => 'vi/' ) as $l => $p ) {
				// [2026-12-14 07:10 PM Johnny Chu - Chu Hoàng Anh] HUB-I18N — luật không mở đầu bằng "^": plugin đa ngôn ngữ ghép tiền tố (zh-tw)/ vào trước, "^" giữa chuỗi làm luật không bao giờ khớp (WordPress tự neo).
				add_rewrite_rule( $b . '/' . $p . 'silks/?$', 'index.php?page_id=' . (int) $id . '&tol_silk=' . $l, 'top' );
				add_rewrite_rule( $b . '/' . $p . 'silk/([A-Za-z0-9-]{1,39})/([A-Za-z0-9._-]{1,100})/([a-z0-9][a-z0-9.-]{0,99})/?$', 'index.php?page_id=' . (int) $id . '&tol_silk=' . $l . '&tol_silk_owner=$matches[1]&tol_silk_repo=$matches[2]&tol_silk_id=$matches[3]', 'top' );
				add_rewrite_rule( $b . '/' . $p . 'portfolio/([A-Za-z0-9-]{1,39})/?$', 'index.php?page_id=' . (int) $id . '&tol_silk=' . $l . '&tol_silk_who=$matches[1]', 'top' );
				add_rewrite_rule( $b . '/' . $p . 'repos/([A-Za-z0-9-]{1,39})/([A-Za-z0-9._-]{1,100})/?$', 'index.php?page_id=' . (int) $id . '&tol_silk=' . $l . '&tol_silk_owner=$matches[1]&tol_silk_repo=$matches[2]', 'top' );
			}
		}
		add_action( 'template_redirect', array( __CLASS__, 'route' ), 5 );
		add_filter( 'redirect_canonical', function ( $r ) { return self::lang() ? false : $r; } );
		add_filter( 'the_title', function ( $t, $pid = 0 ) { return self::lang() && $pid && (int) $pid === TOL_Reference_Pages::page_id() && ! is_admin() ? self::title() : $t; }, 10, 2 );
		add_filter( 'document_title_parts', function ( $p ) { if ( self::lang() ) $p['title'] = self::title(); return $p; } );
		add_filter( 'get_canonical_url', function ( $u, $post ) { return self::lang() && $post && (int) $post->ID === TOL_Reference_Pages::page_id() ? self::canonical() : $u; }, 10, 2 );
		foreach ( array( 'wpseo_canonical', 'rank_math/frontend/canonical' ) as $f ) add_filter( $f, function ( $u ) { return self::lang() ? self::canonical() : $u; } );
		foreach ( array( 'wpseo_title', 'rank_math/frontend/title' ) as $f ) add_filter( $f, function ( $t ) { return self::lang() ? self::title() . ' – ' . get_bloginfo( 'name' ) : $t; } );
		add_filter( 'wp_robots', function ( $r ) { if ( self::lang() && ( ! self::items() || get_query_var( 'tol_silk_who' ) || self::is_community() ) ) $r['noindex'] = true; return $r; } ); // trang người và repo cộng đồng: không lập chỉ mục
		add_filter( 'language_attributes', function ( $a ) { $l = self::lang(); return $l ? preg_replace( '/lang="[^"]*"/', 'lang="' . $l . '"', $a ) : $a; } );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 5 );
	}

	public static function lang() { $l = did_action( 'parse_query' ) ? get_query_var( 'tol_silk' ) : ''; return in_array( $l, array( 'en', 'vi' ), true ) ? $l : ''; }

	/** Trang đang xem: array( 'list'|'item'|'person'|'repo', dữ liệu ), hoặc false khi đường trỏ thứ không có. */
	public static function view() {
		$id = (string) get_query_var( 'tol_silk_id' ); $who = (string) get_query_var( 'tol_silk_who' );
		$owner = (string) get_query_var( 'tol_silk_owner' ); $repo = (string) get_query_var( 'tol_silk_repo' );
		if ( '' !== $who ) { $p = self::people(); $k = strtolower( $who ); return isset( $p[ $k ] ) ? array( 'person', $p[ $k ] ) : false; }
		if ( '' !== $id ) { $it = TOL_Silk::find( self::items(), $owner, $repo, $id ); return $it ? array( 'item', $it ) : false; }
		if ( '' !== $owner ) return TOL_Silk::of_repo( self::items(), $owner, $repo ) ? array( 'repo', array( $owner, $repo ) ) : false;
		return array( 'list', null );
	}

	/** Đang xem sợi hoặc repo cộng đồng: chữ của người ngoài, không để máy tìm kiếm lập chỉ mục dưới tên miền này. */
	private static function is_community() {
		$v = self::view(); if ( ! $v ) return false;
		if ( 'item' === $v[0] ) return ! empty( $v[1]['community'] );
		if ( 'repo' !== $v[0] ) return false;
		$mine = TOL_Silk::of_repo( self::items(), $v[1][0], $v[1][1] ); return ! empty( $mine[0]['community'] );
	}

	public static function people() {
		static $mem = null;
		if ( null !== $mem ) return $mem;
		$a = TOL_Store::active();
		if ( ! $a ) return $mem = array();
		$lists = array();
		foreach ( TOL_Store::file_paths( (int) $a->id ) as $p ) if ( preg_match( TOL_Silk::PEOPLE_RE, $p ) ) $lists[] = TOL_Silk::parse_people( TOL_Store::file( $p ) );
		return $mem = TOL_Silk::people( $lists, self::items() );
	}

	public static function items() {
		static $mem = null;
		if ( null !== $mem ) return $mem;
		$a = TOL_Store::active();
		if ( ! $a ) return $mem = array();
		$lists = array();
		foreach ( TOL_Store::file_paths( (int) $a->id ) as $p ) if ( preg_match( TOL_Silk::FILE_RE, $p ) ) $lists[] = TOL_Silk::parse( TOL_Store::file( $p ) );
		// [2026-12-14 05:40 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — gộp sau cùng: trùng đường thì sợi của dự án thắng.
		foreach ( TOL_Store::file_paths( (int) $a->id ) as $p ) if ( preg_match( TOL_Silk::COMMUNITY_RE, $p ) ) $lists[] = TOL_Silk::community( TOL_Silk::parse( TOL_Store::file( $p ) ) );
		// [2026-12-14 07:18 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — Gate E: gắn lượt dùng lại có phiếu vào sợi gốc.
		$reuse = array(); foreach ( TOL_Store::file_paths( (int) $a->id ) as $p ) if ( preg_match( TOL_Silk::REUSE_RE, $p ) ) $reuse[] = TOL_Silk::parse_reuse( TOL_Store::file( $p ) );
		return $mem = TOL_Silk::attach_reuse( TOL_Silk::merge( $lists ), $reuse );
	}

	public static function url( $lang ) { return TOL_Reference_Pages::base_url() . ( 'vi' === $lang ? 'vi/' : '' ) . 'silks/'; }
	public static function url_item( $it, $lang ) { return TOL_Reference_Pages::base_url() . ( 'vi' === $lang ? 'vi/' : '' ) . 'silk/' . $it['owner'] . '/' . $it['repo'] . '/' . $it['id'] . '/'; }
	public static function url_person( $login, $lang ) { return TOL_Reference_Pages::base_url() . ( 'vi' === $lang ? 'vi/' : '' ) . 'portfolio/' . $login . '/'; }
	public static function url_repo( $owner, $repo, $lang ) { return TOL_Reference_Pages::base_url() . ( 'vi' === $lang ? 'vi/' : '' ) . 'repos/' . $owner . '/' . $repo . '/'; }

	private static function view_url( $v, $lang ) {
		if ( ! $v ) return self::url( $lang );
		if ( 'item' === $v[0] ) return self::url_item( $v[1], $lang );
		if ( 'person' === $v[0] ) return self::url_person( $v[1]['login'], $lang );
		return 'repo' === $v[0] ? self::url_repo( $v[1][0], $v[1][1], $lang ) : self::url( $lang );
	}
	private static function view_name( $v ) {
		if ( ! $v || 'list' === $v[0] ) return '';
		if ( 'item' === $v[0] ) return $v[1]['title'];
		return 'person' === $v[0] ? '@' . $v[1]['login'] : $v[1][0] . '/' . $v[1][1];
	}
	public static function canonical() { return self::view_url( self::view(), self::lang() ); }
	public static function title() { $n = self::view_name( self::view() ); return ( $n ? $n . ' — ' : '' ) . TOL_Silk::t( 'title', self::lang() ) . ' — Open BA'; }

	/** Đường trỏ thứ không có (chưa công bố, đã rút) ⇒ 404 thật. */
	public static function route() {
		if ( ! self::lang() || false !== self::view() ) return;
		global $wp_query; $wp_query->set_404(); status_header( 404 ); nocache_headers();
	}

	public static function head() {
		$l = self::lang(); $v = $l ? self::view() : false;
		if ( ! $l || false === $v ) return;
		foreach ( array( 'en' => 'en', 'vi' => 'vi', 'x-default' => 'en' ) as $h => $k ) echo '<link rel="alternate" hreflang="' . esc_attr( $h ) . '" href="' . esc_url( self::view_url( $v, $k ) ) . '">' . "\n";
		$desc = 'item' === $v[0] ? $v[1]['intent'] : ( 'list' === $v[0] ? TOL_Silk::t( 'lead', $l ) : self::view_name( $v ) . ' — ' . TOL_Silk::t( 'title', $l ) );
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}

	public static function render() {
		$l = self::lang(); $o = 'vi' === $l ? 'en' : 'vi'; $v = self::view();
		if ( false === $v ) return '';
		list( $kind, $data ) = $v;
		$leaf = 'item' === $kind ? $data['id'] : self::view_name( $v );
		$h = TOL_Community::css() . TOL_Silk::css() . '<div class="bol bol-silk" lang="' . esc_attr( $l ) . '"><nav class="bol-crumbs" aria-label="Breadcrumb"><a href="' . esc_url( TOL_Reference_Pages::base_url() ) . '">Open BA</a> › '
			. ( 'list' === $kind ? '<span>' . esc_html( TOL_Silk::t( 'title', $l ) ) . '</span>' : '<a href="' . esc_url( self::url( $l ) ) . '">' . esc_html( TOL_Silk::t( 'title', $l ) ) . '</a> › <span>' . esc_html( $leaf ) . '</span>' )
			. ' · <a href="' . esc_url( self::view_url( $v, $o ) ) . '" hreflang="' . esc_attr( $o ) . '" lang="' . esc_attr( $o ) . '">' . esc_html( TOL_Silk::t( 'other', $l ) ) . '</a></nav>';
		$person = function ( $login ) use ( $l ) { return self::url_person( $login, $l ); };
		$item = function ( $x ) use ( $l ) { return self::url_item( $x, $l ); };
		$ext = function ( $href, $text ) { return '<p><a href="' . esc_url( $href ) . '" rel="ugc nofollow noopener">' . esc_html( $text ) . '</a></p>'; };
		if ( 'item' === $kind ) {
			$links = TOL_Silk::people_line( TOL_Silk::who( self::people(), array( $data ) ), $l, $person )
				. '<p><a href="' . esc_url( self::url_repo( $data['owner'], $data['repo'], $l ) ) . '">' . esc_html( TOL_Silk::t( 'repo_page', $l ) . ': ' . $data['owner'] . '/' . $data['repo'] ) . '</a></p>';
			return $h . TOL_Silk::render_asset( $data, $l, $links ) . '</div>';
		}
		if ( 'person' === $kind ) {
			return $h . $ext( 'https://github.com/' . $data['login'], TOL_Silk::t( 'github', $l ) . ' @' . $data['login'] )
				. TOL_Silk::render_portfolio( TOL_Silk::of_person( self::items(), $data ), $l, $item ) . '<p class="s-soft">' . esc_html( TOL_Silk::t( 'credit_note', $l ) ) . '</p></div>';
		}
		if ( 'repo' === $kind ) {
			$mine = TOL_Silk::of_repo( self::items(), $data[0], $data[1] );
			return $h . $ext( 'https://github.com/' . $data[0] . '/' . $data[1], TOL_Silk::t( 'repository', $l ) )
				. TOL_Silk::people_line( TOL_Silk::who( self::people(), $mine ), $l, $person ) . TOL_Silk::render_portfolio( $mine, $l, $item ) . '<p class="s-soft">' . esc_html( TOL_Silk::t( 'credit_note', $l ) ) . '</p></div>';
		}
		$q = TOL_Library_Shortcode::arg( 'silk_q', '/^[^<>"]{1,80}$/uD' );
		return $h . TOL_Silk::render_list( self::items(), $l, $q, self::url( $l ), $item, TOL_Silk::people_line( self::people(), $l, $person ) ) . '</div>';
	}
}
