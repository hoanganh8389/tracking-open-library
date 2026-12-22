<?php
/**
 * [2026-12-22 01:52 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA — tên hiển thị Open BA (tên cũ Open Library), chủ chốt 2026-12-22; slug, REST, shortcode, bảng, khoá giữ nguyên.
 * [2026-12-12 10:06 PM Johnny Chu - Chu Hoàng Anh] MAT-10e — agent và công việc đã ký: <gốc>/agents/ (en), <gốc>/vi/agents/; ?lib_agent=oa_… xem một agent.
 * Dữ liệu từ thế hệ đã kiểm (TOL_Receipts, lọc theo TOL_Repos). Không xếp hạng.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Agents_Page {
	const QV = 'tol_agents'; // 'en' | 'vi'

	public static function register() {
		add_filter( 'query_vars', function ( $v ) { $v[] = self::QV; return $v; } );
		$id = TOL_Reference_Pages::page_id();
		if ( $id ) {
			$b = preg_quote( TOL_Reference_Pages::base(), '#' );
			// [2026-12-14 07:10 PM Johnny Chu - Chu Hoàng Anh] HUB-I18N — luật không mở đầu bằng "^": plugin đa ngôn ngữ ghép tiền tố (zh-tw)/ vào trước, "^" giữa chuỗi làm luật không bao giờ khớp (WordPress tự neo).
			add_rewrite_rule( $b . '/agents/?$', 'index.php?page_id=' . (int) $id . '&' . self::QV . '=en', 'top' );
			add_rewrite_rule( $b . '/vi/agents/?$', 'index.php?page_id=' . (int) $id . '&' . self::QV . '=vi', 'top' );
		}
		add_filter( 'redirect_canonical', function ( $r ) { return self::lang() ? false : $r; } );
		add_filter( 'the_title', function ( $t, $pid = 0 ) { return self::lang() && $pid && (int) $pid === TOL_Reference_Pages::page_id() && ! is_admin() ? self::title() : $t; }, 10, 2 );
		add_filter( 'document_title_parts', function ( $p ) { if ( self::lang() ) $p['title'] = self::title(); return $p; } );
		add_filter( 'get_canonical_url', function ( $u, $post ) { return self::lang() && $post && (int) $post->ID === TOL_Reference_Pages::page_id() ? self::url( self::lang() ) : $u; }, 10, 2 );
		foreach ( array( 'wpseo_canonical', 'rank_math/frontend/canonical' ) as $f ) add_filter( $f, function ( $u ) { return self::lang() ? self::url( self::lang() ) : $u; } );
		foreach ( array( 'wpseo_title', 'rank_math/frontend/title' ) as $f ) add_filter( $f, function ( $t ) { return self::lang() ? self::title() . ' – ' . get_bloginfo( 'name' ) : $t; } );
		add_filter( 'wp_robots', function ( $r ) { if ( self::lang() && ( ! self::rows() || '' !== self::agent_arg() ) ) $r['noindex'] = true; return $r; } );
		add_filter( 'language_attributes', function ( $a ) { $l = self::lang(); return $l ? preg_replace( '/lang="[^"]*"/', 'lang="' . $l . '"', $a ) : $a; } );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 5 );
	}

	public static function lang() { $l = did_action( 'parse_query' ) ? get_query_var( self::QV ) : ''; return in_array( $l, array( 'en', 'vi' ), true ) ? $l : ''; }
	public static function url( $lang, $args = array() ) { return add_query_arg( $args, TOL_Reference_Pages::base_url() . ( 'vi' === $lang ? 'vi/' : '' ) . 'agents/' ); }
	public static function title() { return TOL_Receipts::t( 'title', self::lang() ) . ' — Open BA'; }
	private static function agent_arg() { return TOL_Library_Shortcode::arg( 'lib_agent', TOL_Receipts::AGENT_RE ); }
	public static function rows() {
		static $m = null;
		if ( null === $m ) {
			$slugs = array(); foreach ( TOL_Repos_Page::repos() as $r ) $slugs[] = $r['slug'];
			$m = (array) TOL_Receipts::parse( TOL_Store::file( 'library/_community/receipts.json' ), $slugs );
		}
		return $m;
	}

	public static function head() {
		$l = self::lang(); if ( ! $l ) return;
		foreach ( array( 'en' => 'en', 'vi' => 'vi', 'x-default' => 'en' ) as $h => $k ) echo '<link rel="alternate" hreflang="' . esc_attr( $h ) . '" href="' . esc_url( self::url( $k ) ) . '">' . "\n";
		echo '<meta name="description" content="' . esc_attr( TOL_Receipts::t( 'lead', $l ) ) . '">' . "\n";
	}

	private static function e( $k, $l ) { return esc_html( TOL_Receipts::t( $k, $l ) ); }
	private static function short( $id ) { return substr( $id, 0, 11 ) . '…'; }
	private static function gh( $path, $label ) { return '<a href="' . esc_url( 'https://github.com/' . $path ) . '" rel="ugc nofollow noopener">' . esc_html( $label ) . '</a>'; }

	public static function render() {
		$l = self::lang(); $o = 'vi' === $l ? 'en' : 'vi'; $rows = self::rows(); $agents = TOL_Receipts::agents( $rows ); $want = self::agent_arg();
		$h = TOL_Community::css() . '<style>.bol-agents{list-style:none;margin:24px 0;padding:0}.bol-agents>li{border-top:1px solid #e5e7eb;padding:14px 0;margin:0}.bol-agents p{margin:4px 0}.bol-agents code{overflow-wrap:anywhere}</style>'
			. '<div class="bol bol-ref" lang="' . esc_attr( $l ) . '"><nav class="bol-crumbs" aria-label="Breadcrumb"><a href="' . esc_url( TOL_Reference_Pages::base_url() ) . '">Open BA</a> › <span>' . self::e( 'title', $l ) . '</span>'
			. ' · <a href="' . esc_url( self::url( $o, $want ? array( 'lib_agent' => $want ) : array() ) ) . '" hreflang="' . esc_attr( $o ) . '" lang="' . esc_attr( $o ) . '">' . self::e( 'other', $l ) . '</a></nav>'
			. '<p class="bol-lead">' . self::e( 'lead', $l ) . '</p><p class="bol-meta">' . self::e( 'scope', $l ) . '</p>';
		if ( ! $agents ) return $h . '<p class="bol-unk">' . self::e( 'empty', $l ) . '</p></div>';
		if ( '' === $want || ! isset( $agents[ $want ] ) ) {
			$h .= '<ul class="bol-agents">';
			foreach ( $agents as $a ) $h .= '<li><p><a href="' . esc_url( self::url( $l, array( 'lib_agent' => $a['id'] ) ) ) . '"><code>' . esc_html( $a['id'] ) . '</code></a></p><p class="bol-meta">' . (int) $a['receipts'] . ' ' . self::e( 'receipts', $l ) . ' · ' . count( $a['repos'] ) . ' ' . self::e( 'repos', $l )
				. ' · ' . (int) $a['claimed'] . ' ' . self::e( 'claimed', $l ) . ' · ' . (int) $a['matches'] . ' ' . self::e( 'matches', $l ) . '</p></li>';
			return $h . '</ul></div>';
		}
		$mine = array_values( array_filter( $rows, function ( $r ) use ( $want ) { return $r['agent'] === $want; } ) );
		list( $part, $page, $pages ) = TOL_Repos::page( $mine, TOL_Library_Shortcode::arg( 'lib_page', '/^[0-9]{1,4}$/D' ) );
		$h .= '<p><a href="' . esc_url( self::url( $l ) ) . '">← ' . self::e( 'back', $l ) . '</a></p><h2><code>' . esc_html( self::short( $want ) ) . '</code></h2><ul class="bol-agents">';
		foreach ( $part as $r ) {
			$dec = array(); foreach ( $r['decisions'] as $x ) $dec[] = esc_html( $x[1] . ' ' . $x[0] );
			$h .= '<li><p>' . self::gh( $r['repo'], $r['repo'] ) . ( $r['pr'] ? ' · ' . self::gh( $r['repo'] . '/pull/' . $r['pr'], 'PR #' . $r['pr'] ) : '' ) . ' · ' . esc_html( $r['day'] ) . '</p>'
				. ( $dec ? '<p class="bol-meta">' . implode( ', ', $dec ) . '</p>' : '' )
				. '<p class="bol-meta">' . self::e( $r['identity'], $l ) . ' · ' . self::e( $r['work'], $l ) . ' · ' . (int) $r['files'] . ' ' . self::e( 'files', $l ) . ' · ' . self::gh( $r['repo'] . '/blob/' . $r['commit'] . '/.bizcity/receipts/' . $r['id'] . '.json', TOL_Receipts::t( 'receipt', $l ) ) . '</p></li>';
		}
		$h .= '</ul>';
		if ( $pages > 1 ) {
			$nav = array();
			if ( $page > 1 ) $nav[] = '<a href="' . esc_url( self::url( $l, array( 'lib_agent' => $want, 'lib_page' => $page - 1 ) ) ) . '" rel="prev">‹</a>';
			$nav[] = '<span>' . (int) $page . ' / ' . (int) $pages . '</span>';
			if ( $page < $pages ) $nav[] = '<a href="' . esc_url( self::url( $l, array( 'lib_agent' => $want, 'lib_page' => $page + 1 ) ) ) . '" rel="next">›</a>';
			$h .= '<p class="bol-meta">' . implode( ' ', $nav ) . '</p>';
		}
		return $h . '</div>';
	}
}
