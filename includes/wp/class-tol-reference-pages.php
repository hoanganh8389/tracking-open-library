<?php
/**
 * [2026-12-22 01:52 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA — tên hiển thị Open BA (tên cũ Open Library), chủ chốt 2026-12-22; slug, REST, shortcode, bảng, khoá giữ nguyên.
 * [2026-12-11 10:04 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — trang tra cứu kiểu Reference (PHASE-005 · 32 B.2 LCL-REF, chủ duyệt đường dẫn 2026-12-11):
 *   <gốc>/                         trang chủ tra cứu (gốc = trang đã đăng có [bizcity_open_library], hoặc BOL_LIBRARY_PATH)
 *   <gốc>/<thư viện>/              trang thư viện
 *   <gốc>/<thư viện>/<loại>/       danh sách theo loại, A–Z
 *   <gốc>/<thư viện>/<loại>/<tên>/ trang chuẩn duy nhất của symbol
 * Luật rewrite trỏ vào CHÍNH trang gốc (page_id) ⇒ giữ mẫu trang của site (vd open-hub "Khung trống"); shortcode đọc biến truy vấn rồi dựng.
 * Không tạo bài cho từng symbol: dựng thẳng từ tệp đã kiểm của thế hệ đang dùng (đệm theo thế hệ). Tên không có ⇒ 404 thật.
 * Đường cũ /tracking-open-library/<thư viện>/<tài sản>/ ⇒ 301 về trang symbol khi symbol có trong bản mới nhất.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Reference_Pages {
	const QV = array( 'tol_ref_lib', 'tol_ref_kind', 'tol_ref_name' );

	public static function register() {
		add_filter( 'query_vars', function ( $v ) { return array_merge( $v, self::QV ); } );
		self::rules();
		add_action( 'template_redirect', array( __CLASS__, 'route' ), 5 );
		add_filter( 'redirect_canonical', function ( $r ) { return self::current() ? false : $r; } );
		add_filter( 'the_title', array( __CLASS__, 'title_filter' ), 10, 2 );
		add_filter( 'document_title_parts', function ( $p ) { $t = self::title(); if ( $t ) $p['title'] = $t; return $p; } );
		add_filter( 'get_canonical_url', function ( $u, $post ) { $c = self::canonical(); return $c && $post && (int) $post->ID === self::page_id() ? $c : $u; }, 10, 2 );
		add_filter( 'wpseo_canonical', function ( $u ) { $c = self::canonical(); return $c ? $c : $u; } );
		add_filter( 'rank_math/frontend/canonical', function ( $u ) { $c = self::canonical(); return $c ? $c : $u; } );
		add_filter( 'wpseo_title', function ( $t ) { $x = self::title(); return $x ? $x . ' – ' . get_bloginfo( 'name' ) : $t; } );
		add_filter( 'rank_math/frontend/title', function ( $t ) { $x = self::title(); return $x ? $x . ' – ' . get_bloginfo( 'name' ) : $t; } );
		add_filter( 'wp_robots', function ( $r ) { $c = self::current(); if ( $c && '' !== $c['release_arg'] ) $r['noindex'] = true; return $r; } ); // bản cũ: không lập chỉ mục (trùng nội dung)
		add_filter( 'wp_sitemaps_post_types', function ( $t ) { unset( $t['bol_asset'] ); return $t; } ); // trang tài sản đã chuyển về trang symbol
		add_action( 'init', function () {
			if ( function_exists( 'wp_register_sitemap_provider' ) && class_exists( 'WP_Sitemaps_Provider' ) ) { require_once TOL_DIR . 'includes/wp/class-tol-reference-sitemap.php'; wp_register_sitemap_provider( 'bolref', new TOL_Reference_Sitemap() ); }
		}, 21 );
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 31 );
	}

	// ── gốc, thư viện, luật ─────────────────────────────────────────────────────────────────────
	public static function page_id() { return TOL_Library_Shortcode::page_id(); }
	public static function base() {
		if ( defined( 'BOL_LIBRARY_PATH' ) && is_string( BOL_LIBRARY_PATH ) && preg_match( '~^/[a-z0-9/_-]{1,100}$~D', BOL_LIBRARY_PATH ) ) return trim( BOL_LIBRARY_PATH, '/' );
		$id = self::page_id();
		return $id ? (string) get_page_uri( $id ) : 'open-library';
	}
	public static function base_url() { return trailingslashit( TOL_Library_Shortcode::page_url() ); }

	/** Tên thư viện có trong mục lục của thế hệ đang dùng (đã kiểm khuôn). */
	public static function libs() {
		static $mem = null;
		if ( null !== $mem ) return $mem;
		$idx = self::index(); $mem = array();
		foreach ( isset( $idx['repos'] ) && is_array( $idx['repos'] ) ? $idx['repos'] : array() as $lib => $r ) if ( TOL_Reference::valid_lib( (string) $lib ) && ! empty( $r['releases'] ) ) $mem[] = (string) $lib;
		sort( $mem );
		return $mem;
	}

	private static function rules() {
		$id = self::page_id(); $libs = self::libs();
		if ( ! $id || ! $libs ) return;
		$b = preg_quote( self::base(), '#' ); $l = '(' . implode( '|', array_map( function ( $x ) { return preg_quote( $x, '#' ); }, $libs ) ) . ')'; $k = '(' . implode( '|', array_keys( TOL_Reference::KINDS ) ) . ')';
		$q = 'index.php?page_id=' . (int) $id . '&tol_ref_lib=$matches[1]';
		// [2026-12-14 07:10 PM Johnny Chu - Chu Hoàng Anh] HUB-I18N — luật không mở đầu bằng "^": plugin đa ngôn ngữ ghép tiền tố (zh-tw)/ vào trước, "^" giữa chuỗi làm luật không bao giờ khớp (WordPress tự neo).
		add_rewrite_rule( $b . '/' . $l . '/' . $k . '/([A-Za-z_$][A-Za-z0-9_$]{0,119})/?$', $q . '&tol_ref_kind=$matches[2]&tol_ref_name=$matches[3]', 'top' );
		add_rewrite_rule( $b . '/' . $l . '/' . $k . '/?$', $q . '&tol_ref_kind=$matches[2]', 'top' );
		add_rewrite_rule( $b . '/' . $l . '/?$', $q, 'top' );
	}

	/** Đổi trang gốc / đường / danh sách thư viện ⇒ làm mới luật một lần. */
	public static function maybe_flush() {
		$sig = self::page_id() . '|' . self::base() . '|' . implode( ',', self::libs() ) . '|silk2'; // [2026-12-14 12:29 AM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — thêm luật /silks/ ⇒ làm mới luật một lần
		if ( get_option( 'tol_ref_rules' ) !== $sig ) { flush_rewrite_rules( false ); update_option( 'tol_ref_rules', $sig, false ); }
	}

	// ── dữ liệu (tệp đã kiểm, đệm theo thế hệ) ─────────────────────────────────────────────────
	public static function index() {
		static $mem = null;
		if ( null === $mem ) { $mem = TOL_Library_Shortcode::fetch( 'index.json' ); if ( ! is_array( $mem ) ) $mem = array(); }
		return $mem;
	}
	/** Mục lục của một bản; $release rỗng ⇒ bản mới nhất. */
	public static function entry( $lib, $release = '' ) {
		$lib = TOL_Rules::canonical_library( $lib ); // [2026-12-27 11:00 PM Johnny Chu - Chu Hoàng Anh] OBM-G4
		$idx = self::index();
		$rels = isset( $idx['repos'][ $lib ]['releases'] ) && is_array( $idx['repos'][ $lib ]['releases'] ) ? $idx['repos'][ $lib ]['releases'] : array();
		if ( '' === $release ) { $last = end( $rels ); return $last ? $last : null; }
		foreach ( $rels as $y ) if ( isset( $y['release'] ) && $y['release'] === $release ) return $y;
		return null;
	}
	private static function gen() { $a = TOL_Store::active(); return $a ? (int) $a->id : 0; }
	public static function rows( $lib, $release = '' ) {
		static $mem = array();
		$e = self::entry( $lib, $release ); if ( ! $e || ! TOL_Library_Shortcode::valid_rel( $e['file'] ) ) return array();
		$k = 'tol_ref_r_' . md5( self::gen() . '|' . $lib . '|' . $e['release'] );
		if ( isset( $mem[ $k ] ) ) return $mem[ $k ];
		$rows = get_transient( $k );
		if ( ! is_array( $rows ) ) { $rows = TOL_Reference::rows( TOL_Library_Shortcode::fetch( $e['file'] ) ); set_transient( $k, $rows, DAY_IN_SECONDS ); }
		return $mem[ $k ] = $rows;
	}
	/** Dữ liệu lịch sử của thư viện: mỗi bản (cũ ⇒ mới) id ⇒ chữ ký + biên nhận thay đổi. */
	public static function releases( $lib ) {
		$k = 'tol_ref_h_' . md5( self::gen() . '|' . $lib );
		$h = get_transient( $k );
		if ( is_array( $h ) ) return $h;
		$idx = self::index(); $h = array();
		foreach ( isset( $idx['repos'][ $lib ]['releases'] ) ? $idx['repos'][ $lib ]['releases'] : array() as $y ) {
			$by = array();
			foreach ( self::rows( $lib, $y['release'] ) as $r ) $by[ $r['id'] ] = $r['signature'];
			$ch = ! empty( $y['changes']['file'] ) && TOL_Library_Shortcode::valid_rel( $y['changes']['file'] ) ? TOL_Reference::changes_by_id( TOL_Library_Shortcode::fetch( $y['changes']['file'] ) ) : array();
			$pk = null; // [2026-12-11 11:21 PM Johnny Chu - Chu Hoàng Anh] LCL-META — gói thư viện theo dõi ở bản này (để phân biệt "không có" với "chưa theo dõi")
			if ( isset( $y['packages'] ) && is_array( $y['packages'] ) ) { $pk = array(); foreach ( $y['packages'] as $p ) if ( is_string( $p ) && preg_match( TOL_Reference::PKG_RE, $p ) ) $pk[] = $p; }
			$h[] = array( 'release' => (string) $y['release'], 'by_id' => $by, 'changes' => $ch, 'packages' => $pk );
		}
		set_transient( $k, $h, DAY_IN_SECONDS );
		return $h;
	}
	public static function repo_slug( $lib ) { $r = TOL_Catalog::repos(); return isset( $r[ $lib ] ) ? $r[ $lib ] : ''; }

	// ── URL ─────────────────────────────────────────────────────────────────────────────────────
	public static function url_lib( $lib, $args = array() ) { return add_query_arg( $args, self::base_url() . $lib . '/' ); }
	public static function url_kind( $lib, $kind, $args = array() ) { return add_query_arg( $args, self::base_url() . $lib . '/' . $kind . '/' ); }
	public static function url_symbol( $lib, $kind, $name, $release = '', $pkg = '' ) {
		$a = array();
		if ( '' !== $release ) $a['lib_release'] = $release;
		if ( '' !== $pkg ) $a['lib_pkg'] = $pkg;
		return add_query_arg( $a, self::base_url() . $lib . '/' . $kind . '/' . rawurlencode( $name ) . '/' );
	}
	/** URL mới cho một tài sản (id gói#tên) nếu nó có trong bản mới nhất của thư viện chủ; không có ⇒ ''. */
	public static function asset_target( $id ) {
		$s = TOL_Catalog::get( $id );
		if ( ! $s || ! TOL_Reference::valid_kind( $s['kind'] ) || ! TOL_Reference::valid_name( $s['name'] ) || ! in_array( $s['library'], self::libs(), true ) ) return '';
		$dup = TOL_Reference::find( self::rows( $s['library'] ), $s['kind'], $s['name'] );
		return self::url_symbol( $s['library'], $s['kind'], $s['name'], '', count( $dup ) > 1 ? $s['package'] : '' );
	}

	// ── tuyến hiện tại ─────────────────────────────────────────────────────────────────────────
	/** array( lib, kind, name, release (đã chọn), release_arg (tham số thô hợp lệ), pkg ) hoặc null khi không ở tuyến Reference. */
	public static function current() {
		static $mem = false;
		if ( false !== $mem ) return $mem;
		$lib = (string) get_query_var( 'tol_ref_lib' );
		if ( '' === $lib || ! in_array( $lib, self::libs(), true ) ) return $mem = null;
		$kind = (string) get_query_var( 'tol_ref_kind' ); $name = (string) get_query_var( 'tol_ref_name' );
		if ( '' !== $kind && ! TOL_Reference::valid_kind( $kind ) ) return $mem = null;
		if ( '' !== $name && ( '' === $kind || ! TOL_Reference::valid_name( rawurldecode( $name ) ) ) ) return $mem = null;
		$rel = TOL_Library_Shortcode::arg( 'lib_release', '/^[A-Za-z0-9._+-]{1,60}$/D' );
		$latest = self::entry( $lib );
		$rel_ok = '' !== $rel && self::entry( $lib, $rel ) && $rel !== $latest['release'];
		return $mem = array( 'lib' => $lib, 'kind' => $kind, 'name' => rawurldecode( $name ), 'release' => $rel_ok ? $rel : '', 'release_arg' => $rel_ok ? $rel : '', 'pkg' => TOL_Library_Shortcode::arg( 'lib_pkg', TOL_Reference::PKG_RE ) );
	}

	/** 404 cho tên không có; 301 đường tài sản cũ. */
	public static function route() {
		if ( is_singular( 'bol_asset' ) ) {
			$d = TOL_Projection::data( get_queried_object_id() );
			$to = $d && isset( $d->id ) ? self::asset_target( (string) $d->id ) : '';
			if ( $to ) { wp_safe_redirect( $to, 301 ); exit; }
			return;
		}
		$c = self::current();
		if ( ! $c || '' === $c['name'] ) return;
		if ( ! TOL_Reference::find( self::rows( $c['lib'], $c['release'] ), $c['kind'], $c['name'] ) ) {
			global $wp_query;
			$wp_query->set_404(); status_header( 404 ); nocache_headers();
		}
	}

	public static function title() {
		$c = self::current(); if ( ! $c ) return '';
		if ( '' !== $c['name'] ) return $c['name'] . ( 'function' === $c['kind'] ? '()' : '' ) . ' — ' . TOL_Reference::KINDS[ $c['kind'] ][1] . ' ' . $c['lib'];
		if ( '' !== $c['kind'] ) return TOL_Reference::KINDS[ $c['kind'] ][0] . ' — ' . $c['lib'];
		return $c['lib'] . ' — Open BA';
	}
	public static function title_filter( $t, $id = 0 ) {
		if ( ! $id || (int) $id !== self::page_id() || is_admin() ) return $t;
		$x = self::title();
		return $x ? $x : $t;
	}
	public static function canonical() {
		$c = self::current(); if ( ! $c ) return '';
		if ( '' !== $c['name'] ) return self::url_symbol( $c['lib'], $c['kind'], $c['name'], '', count( TOL_Reference::find( self::rows( $c['lib'] ), $c['kind'], $c['name'] ) ) > 1 ? $c['pkg'] : '' );
		return '' !== $c['kind'] ? self::url_kind( $c['lib'], $c['kind'] ) : self::url_lib( $c['lib'] );
	}

	// ── dựng ────────────────────────────────────────────────────────────────────────────────────
	private static function crumbs( $items ) {
		$h = array( '<a href="' . esc_url( self::base_url() ) . '">Open BA</a>' );
		foreach ( $items as $x ) $h[] = isset( $x[1] ) ? '<a href="' . esc_url( $x[1] ) . '">' . esc_html( $x[0] ) . '</a>' : '<span>' . esc_html( $x[0] ) . '</span>';
		return '<nav class="bol-crumbs" aria-label="Đường dẫn">' . implode( ' › ', $h ) . '</nav>';
	}
	private static function summary_short( $s, $n = 160 ) {
		if ( null === $s ) return '<em class="bol-unk">chưa có mô tả</em>';
		$t = trim( preg_replace( '/\s+/u', ' ', $s ) );
		return esc_html( mb_strlen( $t ) > $n ? mb_substr( $t, 0, $n - 1 ) . '…' : $t );
	}
	private static function kinds_nav( $lib, $counts, $cur = '' ) {
		$h = '<p class="bol-tabs">';
		foreach ( TOL_Reference::KINDS as $k => $lab ) {
			$t = esc_html( $lab[0] ) . ' <span class="bol-n2">' . (int) $counts[ $k ] . '</span>';
			$h .= $k === $cur ? '<strong>' . $t . '</strong> ' : ( $counts[ $k ] ? '<a href="' . esc_url( self::url_kind( $lib, $k ) ) . '">' . $t . '</a> ' : '<span class="bol-unk">' . $t . '</span> ' );
		}
		return $h . '</p>';
	}
	private static function release_note( $c ) {
		if ( '' === $c['release'] ) return '';
		$l = self::entry( $c['lib'] );
		return '<p class="bol-fresh bol-stale">Đang xem bản <strong>' . esc_html( $c['release'] ) . '</strong>. Bản mới nhất: ' . esc_html( $l['release'] ) . ' — <a href="' . esc_url( remove_query_arg( 'lib_release' ) ) . '">xem bản mới nhất</a>.</p>';
	}
	private static function table( $rows, $c, $with_kind = false ) {
		if ( ! $rows ) return '<p class="bol-unk">Không có kết quả.</p>';
		$h = '<div class="bol-scroll"><table class="bol-table"><thead><tr><th>Tên</th>' . ( $with_kind ? '<th>Loại</th>' : '' ) . '<th>Gói</th><th>Mô tả</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$u = self::url_symbol( $c['lib'], $r['kind'], $r['name'], $c['release'] );
			$h .= '<tr><td><a href="' . esc_url( $u ) . '"><code>' . esc_html( $r['name'] ) . '</code></a></td>' . ( $with_kind ? '<td>' . esc_html( TOL_Reference::KINDS[ $r['kind'] ][1] ) . '</td>' : '' )
				. '<td class="bol-pkg"><code>' . esc_html( $r['entries'] ? $r['entries'][0] : $r['package'] ) . '</code></td><td>' . self::summary_short( $r['summary'] ) . '</td></tr>';
		}
		return $h . '</tbody></table></div>'; // [2026-12-11 10:38 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — cuộn ngang trên màn hẹp, cột gói không gãy chữ
	}
	private static function pager( $total, $page ) {
		$pages = max( 1, (int) ceil( $total / TOL_Reference::PER_PAGE ) );
		if ( $pages < 2 ) return '';
		$h = '<p class="bol-pages">';
		for ( $i = 1; $i <= $pages; $i++ ) $h .= $i === $page ? '<strong>' . $i . '</strong> ' : '<a href="' . esc_url( add_query_arg( 'lib_page', $i ) ) . '">' . $i . '</a> ';
		return $h . '</p>';
	}
	private static function page_arg() { return max( 1, (int) TOL_Library_Shortcode::arg( 'lib_page', '/^[0-9]{1,4}$/D' ) ); }
	private static function q_arg() { return TOL_Library_Shortcode::arg( 'lib_q', '/^[^<>"]{1,80}$/uD' ); }
	/** [2026-12-22 08:29 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-UX — bản /en/ (Transposh dịch máy nên "Hàm" thành "Jaw"): trang chủ tra cứu tự có chữ tiếng Anh và được đánh dấu no_translate. */
	public static function is_en() { $p = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : ''; return 1 === preg_match( '#^/en(/|$)#', $p ); }
	public static function tx( $vi, $en ) { return self::is_en() ? $en : $vi; }
	private static function kind_label( $k ) { $en = array( 'function' => 'Functions', 'class' => 'Classes', 'interface' => 'Interfaces', 'type' => 'Types', 'const' => 'Constants' ); return self::is_en() && isset( $en[ $k ] ) ? $en[ $k ] : TOL_Reference::KINDS[ $k ][0]; }
	private static function search_form( $action, $q, $hidden = array(), $placeholder = '' ) {
		if ( '' === $placeholder ) $placeholder = self::tx( 'Tìm hàm, kiểu, hằng…', 'Search functions, types, constants…' );
		$h = '<form class="bol-filter bol-search" method="get" action="' . esc_url( $action ) . '" role="search">';
		foreach ( $hidden as $k => $v ) $h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
		return $h . '<input type="search" name="lib_q" value="' . esc_attr( $q ) . '" placeholder="' . esc_attr( $placeholder ) . '" aria-label="' . esc_attr( self::tx( 'Tìm', 'Search' ) ) . '"> <button type="submit">' . esc_html( self::tx( 'Tìm', 'Search' ) ) . '</button></form>';
	}

	/** Shortcode gọi khi đang ở tuyến Reference. */
	public static function render() {
		$c = self::current();
		if ( '' === $c['kind'] ) return self::render_library( $c );
		if ( '' === $c['name'] ) return self::render_kind( $c );
		return self::render_symbol( $c );
	}

	/** Trang chủ tra cứu (gốc, không tham số). */
	public static function render_landing( $index_html ) {
		$q = self::q_arg(); $libs = self::libs();
		$h = '<div class="bol bol-ref' . ( self::is_en() ? ' no_translate' : '' ) . '"><p class="bol-lead">' . esc_html( self::tx( 'Tài sản mã công khai của hệ sinh thái Bizcity Open — hàm, kiểu, hằng mà ứng dụng của bạn dùng được, theo từng bản phát hành. Tra ở đây trước khi viết lại.', 'Public code assets of the Bizcity Open ecosystem: the functions, types and constants your application can use, per release. Look them up here before you write them again.' ) ) . '</p>';
		$h .= self::search_form( self::base_url(), $q );
		if ( '' !== $q ) {
			foreach ( $libs as $lib ) {
				$rows = TOL_Reference::filter( self::rows( $lib ), array( 'q' => $q ) );
				$h .= '<h3>' . esc_html( $lib ) . ' — ' . count( $rows ) . ' kết quả</h3>' . self::table( array_slice( $rows, 0, 50 ), array( 'lib' => $lib, 'release' => '' ), true );
				if ( count( $rows ) > 50 ) $h .= '<p class="bol-meta"><a href="' . esc_url( self::url_lib( $lib, array( 'lib_q' => $q ) ) ) . '">Xem cả ' . count( $rows ) . ' kết quả trong ' . esc_html( $lib ) . '</a></p>';
			}
		}
		if ( TOL_Private::can() ) $h .= '<p><a href="' . esc_url( TOL_Impact_Page::url( 'vi' ) ) . '">' . esc_html( self::tx( 'Tác động và kiểm chứng', 'Impact and verification' ) ) . '</a>: ' . esc_html( self::tx( 'điều thư viện đã chứng minh, điều chưa, và lượt test đứng sau.', 'what the library has proven, what it has not yet, and the tests behind it.' ) ) . '</p>';
		if ( TOL_Private::can() ) $h .= '<p><a href="' . esc_url( TOL_Benchmark_Page::url( 'vi' ) ) . '">' . esc_html( self::tx( 'Số đo', 'Measurements' ) ) . '</a>: ' . esc_html( self::tx( 'tìm đúng hàm, kiểm chứng và SilkBench, kể cả kết quả yếu.', 'finding the right function, verification and SilkBench, weak results included.' ) ) . '</p>'; // [2026-12-13 12:46 AM Johnny Chu - Chu Hoàng Anh] // [2026-12-12 02:43 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — Q-LCL-27
		if ( $n = count( TOL_Silk_Page::items() ) ) $h .= '<p><a href="' . esc_url( TOL_Silk_Page::url( 'vi' ) ) . '">' . esc_html( self::tx( 'Sợi nghiệp vụ (Silk)', 'Business Silks' ) ) . '</a>: ' . (int) $n . ' ' . esc_html( self::tx( 'năng lực đã công bố kèm trạng thái thật.', 'published capabilities with their real status.' ) ) . '</p>'; // [2026-12-14 12:29 AM Johnny Chu - Chu Hoàng Anh] Q-SILK-3
		if ( $n = count( TOL_Repos_Page::repos() ) ) $h .= '<p><a href="' . esc_url( TOL_Repos_Page::url( 'vi' ) ) . '">' . esc_html( self::tx( 'Repo của cộng đồng', 'Community repos' ) ) . '</a>: ' . (int) $n . ' ' . esc_html( self::tx( 'dự án công khai xây trên Open Backend, do chủ repo chọn liệt kê.', 'public projects built on Open Backend, listed by their owners.' ) ) . '</p>'; // [2026-12-12 06:52 PM Johnny Chu - Chu Hoàng Anh] MAT-10e
		$h .= '<div class="bol-cards">';
		foreach ( $libs as $lib ) {
			$e = self::entry( $lib ); $cn = TOL_Reference::counts( self::rows( $lib ) );
			$h .= '<div class="bol-card"><h3><a href="' . esc_url( self::url_lib( $lib ) ) . '">' . esc_html( $lib ) . '</a></h3><p class="bol-meta">' . esc_html( self::tx( 'Bản', 'Version' ) ) . ' ' . esc_html( $e['release'] ) . ' · ' . (int) array_sum( $cn ) . ' ' . esc_html( self::tx( 'symbol công khai', 'public symbols' ) ) . '</p><ul>';
			foreach ( TOL_Reference::KINDS as $k => $lab ) if ( $cn[ $k ] ) $h .= '<li><a href="' . esc_url( self::url_kind( $lib, $k ) ) . '">' . esc_html( self::kind_label( $k ) ) . '</a> <span class="bol-n2">' . (int) $cn[ $k ] . '</span></li>';
			$h .= '</ul></div>';
		}
		return $h . '</div><h3' . ( self::is_en() ? ' class="no_translate"' : '' ) . '>' . esc_html( self::tx( 'Các bản phát hành', 'Releases' ) ) . '</h3></div>' . $index_html;
	}

	private static function render_library( $c ) {
		$rows = self::rows( $c['lib'], $c['release'] ); $e = self::entry( $c['lib'], $c['release'] ); $q = self::q_arg();
		$h = '<div class="bol bol-ref">' . self::crumbs( array( array( $c['lib'] ) ) ) . self::release_note( $c );
		$slug = self::repo_slug( $c['lib'] );
		$h .= '<p class="bol-meta">' . ( $slug ? '<a href="' . esc_url( 'https://github.com/' . $slug ) . '" rel="noopener">' . esc_html( $slug ) . '</a> · ' : '' ) . 'bản ' . esc_html( $e['release'] ) . ' · commit <code>' . esc_html( substr( (string) $e['head_sha'], 0, 8 ) ) . '</code> · ' . count( $rows ) . ' symbol công khai'
			. ' · <a href="' . esc_url( home_url( '/' . TOL_Projection::BASE . '/' . $c['lib'] . '/' ) ) . '">hoạt động cộng đồng</a></p>';
		$h .= self::kinds_nav( $c['lib'], TOL_Reference::counts( $rows ) );
		$h .= self::search_form( self::url_lib( $c['lib'] ), $q, $c['release'] ? array( 'lib_release' => $c['release'] ) : array() );
		if ( '' !== $q || '' !== $c['pkg'] ) {
			$hit = TOL_Reference::filter( $rows, array( 'q' => $q, 'pkg' => $c['pkg'] ) ); $page = self::page_arg();
			$h .= '<p class="bol-meta">' . count( $hit ) . ' kết quả' . ( $c['pkg'] ? ' trong gói <code>' . esc_html( $c['pkg'] ) . '</code>' : '' ) . '</p>' . self::table( array_slice( $hit, ( $page - 1 ) * TOL_Reference::PER_PAGE, TOL_Reference::PER_PAGE ), $c, true ) . self::pager( count( $hit ), $page );
		}
		$h .= '<h3>Gói</h3><ul>';
		foreach ( TOL_Reference::packages( $rows ) as $p => $n ) $h .= '<li><a href="' . esc_url( self::url_lib( $c['lib'], array_filter( array( 'lib_pkg' => $p, 'lib_release' => $c['release'] ) ) ) ) . '"><code>' . esc_html( $p ) . '</code></a> <span class="bol-n2">' . (int) $n . '</span></li>';
		$h .= '</ul><h3>Các bản</h3><p>';
		$idx = self::index(); $links = array();
		foreach ( array_reverse( $idx['repos'][ $c['lib'] ]['releases'] ) as $y ) $links[] = '<a href="' . esc_url( self::url_lib( $c['lib'], array( 'lib_release' => $y['release'] ) ) ) . '">' . esc_html( $y['release'] ) . '</a>';
		return $h . implode( ' · ', $links ) . '</p></div>';
	}

	private static function render_kind( $c ) {
		$rows = self::rows( $c['lib'], $c['release'] ); $q = self::q_arg(); $page = self::page_arg();
		$letter = TOL_Library_Shortcode::arg( 'lib_az', '/^([A-Z]|#)$/D' );
		$mine = TOL_Reference::filter( $rows, array( 'kind' => $c['kind'] ) );
		$hit = TOL_Reference::filter( $mine, array( 'q' => $q, 'pkg' => $c['pkg'], 'letter' => $letter ) );
		$lab = TOL_Reference::KINDS[ $c['kind'] ][0];
		$h = '<div class="bol bol-ref">' . self::crumbs( array( array( $c['lib'], self::url_lib( $c['lib'] ) ), array( $lab ) ) ) . self::release_note( $c ) . self::kinds_nav( $c['lib'], TOL_Reference::counts( $rows ), $c['kind'] );
		$have = array(); foreach ( $mine as $r ) $have[ TOL_Reference::letter( $r['name'] ) ] = true;
		$h .= '<p class="bol-az">' . ( '' === $letter ? '<strong>Tất cả</strong>' : '<a href="' . esc_url( remove_query_arg( array( 'lib_az', 'lib_page' ) ) ) . '">Tất cả</a>' );
		foreach ( array_merge( range( 'A', 'Z' ), array( '#' ) ) as $L ) $h .= ' ' . ( $L === $letter ? '<strong>' . esc_html( $L ) . '</strong>' : ( isset( $have[ $L ] ) ? '<a href="' . esc_url( add_query_arg( 'lib_az', $L, remove_query_arg( 'lib_page' ) ) ) . '">' . esc_html( $L ) . '</a>' : '<span class="bol-unk">' . esc_html( $L ) . '</span>' ) );
		$h .= '</p><form class="bol-filter" method="get">' . ( $c['release'] ? '<input type="hidden" name="lib_release" value="' . esc_attr( $c['release'] ) . '">' : '' ) . '<select name="lib_pkg"><option value="">Mọi gói</option>';
		foreach ( array_keys( TOL_Reference::packages( $mine ) ) as $p ) $h .= '<option' . selected( $c['pkg'], $p, false ) . ' value="' . esc_attr( $p ) . '">' . esc_html( $p ) . '</option>';
		$h .= '</select> <input type="search" name="lib_q" value="' . esc_attr( $q ) . '" placeholder="Lọc tên, mô tả" aria-label="Lọc"> <button type="submit">Lọc</button></form>';
		$h .= '<p class="bol-meta">' . count( $hit ) . ' / ' . count( $mine ) . ' ' . esc_html( TOL_Reference::KINDS[ $c['kind'] ][1] ) . '</p>';
		return $h . self::table( array_slice( $hit, ( $page - 1 ) * TOL_Reference::PER_PAGE, TOL_Reference::PER_PAGE ), $c ) . self::pager( count( $hit ), $page ) . '</div>';
	}

	private static function render_symbol( $c ) {
		$rows = self::rows( $c['lib'], $c['release'] );
		$m = TOL_Reference::find( $rows, $c['kind'], $c['name'], $c['pkg'] );
		$lab = TOL_Reference::KINDS[ $c['kind'] ];
		$h = '<div class="bol bol-ref">' . self::crumbs( array( array( $c['lib'], self::url_lib( $c['lib'] ) ), array( $lab[0], self::url_kind( $c['lib'], $c['kind'] ) ), array( $c['name'] ) ) ) . self::release_note( $c );
		if ( ! $m ) $m = TOL_Reference::find( $rows, $c['kind'], $c['name'] ); // lib_pkg lạ ⇒ bỏ lọc
		if ( count( $m ) > 1 ) {
			$h .= '<p>Có ' . count( $m ) . ' ' . esc_html( $lab[1] ) . ' cùng tên <code>' . esc_html( $c['name'] ) . '</code> ở các gói khác nhau:</p><ul>';
			foreach ( $m as $r ) $h .= '<li><a href="' . esc_url( self::url_symbol( $c['lib'], $r['kind'], $r['name'], $c['release'], $r['package'] ) ) . '"><code>' . esc_html( $r['id'] ) . '</code></a></li>';
			return $h . '</ul></div>';
		}
		if ( ! $m ) return $h . '<p class="bol-unk">Không có ' . esc_html( $lab[1] ) . ' này ở bản đang xem.</p></div>';
		$r = $m[0]; $e = self::entry( $c['lib'], $c['release'] ); $slug = self::repo_slug( $c['lib'] );
		$h .= '<p class="bol-meta"><span class="bol-badge">' . esc_html( $lab[1] ) . '</span> <code>' . esc_html( $r['entries'] ? $r['entries'][0] : $r['package'] ) . '</code></p>';
		$h .= null === $r['summary'] ? '<p class="bol-unk">Chưa có mô tả (tác giả chưa viết TSDoc). Không đoán.</p>' : '<div class="bol-desc"><p>' . nl2br( esc_html( $r['summary'] ) ) . '</p></div>';
		if ( '' !== $r['signature'] ) $h .= '<h3>Chữ ký</h3><pre class="bol-code"><code>' . esc_html( $r['signature'] ) . '</code></pre>';
		if ( $r['entries'] ) $h .= '<h3>Dùng</h3><pre class="bol-code"><code>' . esc_html( implode( "\n", TOL_Reference::imports( $r ) ) ) . '</code></pre>';
		$hist = TOL_Reference::history( $r['id'], self::releases( $c['lib'] ), $r['entries'] ); // [2026-12-11 11:21 PM Johnny Chu - Chu Hoàng Anh] LCL-META
		$src = TOL_Reference::source_url( $slug, (string) $e['head_sha'], $r['path'], $r['line'] );
		$role = $r['role'] ? esc_html( $r['role'] . ( $r['role2'] ? ' +' . implode( ' ', $r['role2'] ) : '' ) ) : '<em class="bol-unk">chưa khai</em>';
		$h .= '<h3>Thông tin</h3><table class="bol-table"><tbody>'
			. '<tr><th>Định danh</th><td><code>' . esc_html( $r['id'] ) . '</code></td></tr>'
			. '<tr><th>Gói khai báo</th><td><code>' . esc_html( $r['package'] ) . '</code>' . ( $r['entries'] && $r['entries'] !== array( $r['package'] ) ? ' · lối vào công khai: <code>' . esc_html( implode( '</code>, <code>', $r['entries'] ) ) . '</code>' : '' ) . '</td></tr>'
			. '<tr><th>Vai</th><td>' . $role . '</td></tr><tr><th>Lớp</th><td>' . ( $r['layer'] ? esc_html( $r['layer'] ) : '<em class="bol-unk">chưa khai</em>' ) . '</td></tr>'
			. '<tr><th>Nguồn</th><td>' . ( $src ? '<a href="' . esc_url( $src ) . '" rel="noopener"><code>' . esc_html( $r['path'] . ( $r['line'] ? ':' . $r['line'] : '' ) ) . '</code></a> @ <code>' . esc_html( substr( (string) $e['head_sha'], 0, 8 ) ) . '</code>' : '<em class="bol-unk">không rõ</em>' ) . '</td></tr>'
			. '<tr><th>Có từ bản</th><td>' . esc_html( $hist['first'] ? $c['lib'] . ' ' . $hist['first'] : '—' )
			. ( $hist['tracked_from'] && $hist['first'] === $hist['tracked_from'] ? ' <span class="bol-unk">(thư viện bắt đầu theo dõi gói này từ bản ' . esc_html( $hist['tracked_from'] ) . '; bản trước chưa trích, không có nghĩa là chưa có)</span>' : '' ) // [2026-12-11 11:21 PM Johnny Chu - Chu Hoàng Anh] LCL-META
			. '</td></tr></tbody></table>';
		if ( TOL_Private::can() ) $h .= TOL_Impact_Page::trust_section( $c['lib'], (string) $e['release'], $r, $slug ); // [2026-12-12 02:43 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — ba chiều tin cậy (34 §3, Q-LCL-24)
		$h .= '<h3>Lịch sử theo bản</h3><table class="bol-table"><thead><tr><th>Bản</th><th>Có mặt</th><th>Thay đổi</th></tr></thead><tbody>';
		$prev = null; $hr = $hist['rows'];
		foreach ( $hr as $i => $x ) {
			$older = isset( $hr[ $i + 1 ] ) ? $hr[ $i + 1 ] : null;
			$notes = array();
			foreach ( $x['changes'] as $ch ) {
				$prs = array(); foreach ( $ch['prs'] as $n ) $prs[] = $slug ? '<a href="' . esc_url( 'https://github.com/' . $slug . '/pull/' . (int) $n ) . '" rel="noopener">#' . (int) $n . '</a>' : '#' . (int) $n;
				$notes[] = esc_html( $ch['type'] ) . ( $prs ? ' (' . implode( ', ', $prs ) . ')' : '' );
			}
			if ( ! $notes && $older && $x['present'] && $older['present'] && $x['signature'] !== $older['signature'] ) $notes[] = 'đổi chữ ký';
			$h .= '<tr><td>' . esc_html( $x['release'] ) . '</td><td>' . ( $x['present'] ? 'có' : ( $x['in_scope'] ? '<span class="bol-unk">không</span>' : '<span class="bol-unk">chưa theo dõi</span>' ) ) . '</td><td>' . ( $notes ? implode( '; ', $notes ) : '<span class="bol-unk">—</span>' ) . '</td></tr>';
		}
		$h .= '</tbody></table>';
		$rel = TOL_Reference::same_file( $rows, $r );
		if ( $rel ) {
			$h .= '<h3>Cùng tệp nguồn</h3><ul class="bol-inline">';
			foreach ( $rel as $x ) $h .= '<li><a href="' . esc_url( self::url_symbol( $c['lib'], $x['kind'], $x['name'], $c['release'] ) ) . '"><code>' . esc_html( $x['name'] ) . '</code></a> <span class="bol-unk">' . esc_html( TOL_Reference::KINDS[ $x['kind'] ][1] ) . '</span></li>';
			$h .= '</ul>';
		}
		return $h . self::community( $slug, $r['id'] ) . '</div>';
	}

	/** Bài bol_asset của (repo, id) nếu có (so khoá chính xác — MySQL so meta không phân biệt hoa thường). */
	private static function asset_post( $slug, $id ) {
		if ( '' === $slug ) return 0;
		$key = $slug . '#' . $id;
		foreach ( get_posts( array( 'post_type' => 'bol_asset', 'post_status' => 'publish', 'meta_key' => '_tol_key', 'meta_value' => $key, 'numberposts' => 5, 'fields' => 'ids', 'suppress_filters' => true ) ) as $pid ) {
			if ( (string) get_post_meta( $pid, '_tol_key', true ) === $key ) return (int) $pid;
		}
		return 0;
	}

	/** Hoạt động cộng đồng + thảo luận (bình luận của bài bol_asset, cùng kiểm duyệt TOL_Moderation). */
	private static function community( $slug, $id ) {
		$pid = self::asset_post( $slug, $id );
		if ( ! $pid ) return '<h3>Cộng đồng</h3><p class="bol-unk">Chưa có hoạt động cộng đồng ghi nhận cho symbol này (chưa đổi / sửa / dùng lại sau khi bắt đầu theo dõi).</p>';
		$d = TOL_Projection::data( $pid );
		$h = '<h3>Cộng đồng</h3>' . ( $d ? TOL_Projection::render_asset_activity( $d ) : '' );
		$h .= '<h3 id="comments">Thảo luận</h3>';
		$list = get_comments( array( 'post_id' => $pid, 'status' => 'approve', 'order' => 'ASC' ) );
		$h .= $list ? '<ol class="commentlist">' . wp_list_comments( array( 'echo' => false, 'style' => 'ol' ), $list ) . '</ol>' : '<p class="bol-unk">Chưa có góp ý.</p>';
		if ( comments_open( $pid ) ) {
			if ( is_user_logged_in() ) { ob_start(); comment_form( array( 'title_reply' => 'Góp ý', 'logged_in_as' => '', 'comment_notes_after' => '<p class="bol-meta">Chữ thuần, được duyệt trước khi hiện; không phải bằng chứng và không vào dữ liệu cho agent.</p>' ), $pid ); $h .= ob_get_clean(); }
			else $h .= '<p class="bol-meta"><a href="' . esc_url( wp_login_url( self::canonical() ) ) . '" rel="nofollow">Đăng nhập để góp ý</a>.</p>';
		}
		return $h;
	}
}
