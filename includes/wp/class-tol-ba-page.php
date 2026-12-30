<?php
/**
 * [2026-12-25 09:11 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES bước 3 — đường /open-ba/ trên site (open-ba docs/TRANG-NGHIEP-VU.md §5.5, Q-BA-3, Q-BA-5):
 *   <gốc>/                        danh sách miền và chủ đề (gốc = trang đã đăng có [open_ba], hoặc BOL_BA_PATH)
 *   <gốc>/<miền>/<chủ đề>/        một trang nghiệp vụ; chủ đề có trong mục lục mà chưa có trang ⇒ 200 kèm hướng dẫn; mã lạ ⇒ 404
 * Tiếng Việt ở đường gốc; tiếng Anh là /en/<gốc>/… do plugin dịch của site ghép tiền tố (cùng cách TOL_Reference_Pages::is_en):
 * nhãn tiếng Anh của plugin (no_translate), nội dung trang giữ tiếng Việt kèm thông báo, noindex tới khi nguồn trang có bản tiếng Anh.
 * Dữ liệu chỉ từ library/_ba/ của thế hệ đã kiểm đang dùng (projection, ADR-0004). /open-library/ giữ song song (Q-OBA-3).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Ba_Page {
	const QV = array( 'tol_ba_dom', 'tol_ba_topic' );
	/** Đã trả 404 cho mã chủ đề lạ: is_page() thành false sau set_404, nên chặn redirect_canonical bằng cờ này (không thì WordPress 301 về trang gần nhất). */
	private static $nf = false;

	public static function register() {
		add_shortcode( 'open_ba', array( __CLASS__, 'shortcode' ) );
		add_filter( 'bol_ba_status', array( __CLASS__, 'status' ) ); // [2026-12-26 02:14 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-MENU — theme / plugin khác (open-hub) đọc số trang Open BA cho menu
		add_action( 'save_post_page', function () { delete_transient( 'tol_bapage' ); } );
		add_filter( 'the_content', array( 'TOL_Library_Shortcode', 'unwrap' ), 99 );
		add_filter( 'query_vars', function ( $v ) { return array_merge( $v, self::QV ); } );
		$id = self::page_id();
		if ( $id ) {
			// luật không mở đầu bằng "^": plugin dịch ghép tiền tố "en/" vào trước (xem TOL_Silk_Page)
			add_rewrite_rule( preg_quote( self::base(), '#' ) . '/([a-z][a-z0-9-]{0,29})/([a-z0-9][a-z0-9-]{0,59})/?$', 'index.php?page_id=' . (int) $id . '&tol_ba_dom=$matches[1]&tol_ba_topic=$matches[2]', 'top' );
			// [2026-12-30 06:14 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-SEO — /open-ba/<miền>/ (trước đây 404 hoặc nhảy sang trang khác) ⇒ 301 về đúng mục trên trang danh sách
			add_rewrite_rule( preg_quote( self::base(), '#' ) . '/(?!feed/?$|embed/?$)([a-z][a-z0-9-]{0,29})/?$', 'index.php?page_id=' . (int) $id . '&tol_ba_dom=$matches[1]', 'top' );
		}
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 31 );
		add_action( 'template_redirect', array( __CLASS__, 'route' ), 5 );
		add_filter( 'redirect_canonical', function ( $r ) { return self::on() || self::$nf ? false : $r; } );
		add_filter( 'the_title', function ( $t, $pid = 0 ) { return $pid && (int) $pid === self::page_id() && self::on() && ! is_admin() && in_the_loop() ? self::heading() : $t; }, 10, 2 ); // [2026-12-25 09:27 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES — tiêu đề trên trang không kèm " — Open BA" (chỉ thẻ <title> có)
		add_filter( 'document_title_parts', function ( $p ) { if ( self::on() ) $p['title'] = self::title(); return $p; } );
		add_filter( 'get_canonical_url', function ( $u, $post ) { return self::on() && $post && (int) $post->ID === self::page_id() ? self::canonical() : $u; }, 10, 2 );
		foreach ( array( 'wpseo_canonical', 'rank_math/frontend/canonical' ) as $f ) add_filter( $f, function ( $u ) { return self::on() ? self::canonical() : $u; } );
		foreach ( array( 'wpseo_title', 'rank_math/frontend/title' ) as $f ) add_filter( $f, function ( $t ) { return self::on() ? self::title() . ' – ' . get_bloginfo( 'name' ) : $t; } );
		add_filter( 'wp_robots', function ( $r ) { if ( self::on() && ( self::lang() === 'en' || ! self::index() || self::is_empty_topic() ) ) $r['noindex'] = true; return $r; } );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 5 );
	}

	// ── trang gốc ───────────────────────────────────────────────────────────────────────────────
	/** Mã trang gốc: BOL_BA_PATH (đường tương đối) ⇒ trang đã đăng có [open_ba] (đệm 1 giờ, xoá khi lưu trang) ⇒ 0. */
	public static function page_id() {
		if ( defined( 'BOL_BA_PATH' ) && is_string( BOL_BA_PATH ) && preg_match( '~^/[a-z0-9/_-]{1,100}$~D', BOL_BA_PATH ) ) { $p = get_page_by_path( trim( BOL_BA_PATH, '/' ) ); return $p && 'publish' === $p->post_status ? (int) $p->ID : 0; }
		$id = get_transient( 'tol_bapage' );
		if ( false === $id ) {
			global $wpdb;
			$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE %s ORDER BY ID ASC LIMIT 1", '%' . $wpdb->esc_like( '[open_ba' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			set_transient( 'tol_bapage', $id, HOUR_IN_SECONDS );
		}
		return (int) $id;
	}
	public static function base() { $id = self::page_id(); return $id ? (string) get_page_uri( $id ) : 'open-ba'; }
	public static function base_url() { $id = self::page_id(); $u = $id ? get_permalink( $id ) : ''; return trailingslashit( $u ? $u : home_url( '/open-ba/' ) ); }
	/** Đổi trang gốc / đường ⇒ làm mới luật một lần. */
	public static function maybe_flush() {
		$sig = self::page_id() . '|' . self::base() . '|ba2';
		if ( get_option( 'tol_ba_rules' ) !== $sig ) { flush_rewrite_rules( false ); update_option( 'tol_ba_rules', $sig, false ); }
	}

	// ── ngữ cảnh ────────────────────────────────────────────────────────────────────────────────
	public static function lang() { return TOL_Reference_Pages::is_en() ? 'en' : 'vi'; }
	/** Đang ở trang gốc Open BA (danh sách hoặc chủ đề). */
	public static function on() { return did_action( 'wp' ) && self::page_id() && is_page( self::page_id() ); }
	private static function topic_arg() {
		$d = (string) get_query_var( 'tol_ba_dom' ); $t = (string) get_query_var( 'tol_ba_topic' );
		return preg_match( TOL_Ba::DOM_RE, $d ) && preg_match( TOL_Ba::ID_RE, $t ) ? array( $d, $t ) : null;
	}
	/** Đường của bản ngôn ngữ $l cho đường tiếng Việt $vi (tiếng Anh: plugin dịch ghép /en/ sau tên miền). */
	public static function lang_url( $vi, $l ) {
		if ( 'en' !== $l ) return $vi;
		$home = trailingslashit( home_url( '/' ) );
		return 0 === strpos( $vi, $home ) ? $home . 'en/' . substr( $vi, strlen( $home ) ) : $vi;
	}
	public static function url( $domain, $slug, $l = 'vi' ) { return self::lang_url( self::base_url() . $domain . '/' . $slug . '/', $l ); }

	// ── dữ liệu (thế hệ đang dùng, đệm trong lượt) ─────────────────────────────────────────────
	public static function gen() { $a = TOL_Store::active(); return $a ? array( (int) $a->generation, (string) $a->source_sha, (string) $a->signature_state ) : null; }
	/**
	 * [2026-12-26 02:14 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-MENU — bộ lọc bol_ba_status
	 * apply_filters( 'bol_ba_status', null ) ⇒ null khi chưa có trang Open BA hoặc chưa có library/_ba/, hoặc
	 * array( url, domains, topics, pages ): số đọc từ mục lục có ký của thế hệ đang dùng. Đệm theo thế hệ, không đọc tệp mỗi lượt.
	 */
	public static function status() {
		$a = TOL_Store::active();
		if ( ! $a || ! self::page_id() ) return null;
		$k = 'tol_bastatus_' . (int) $a->id;
		$x = get_transient( $k );
		if ( ! is_array( $x ) ) {
			$i = self::index();
			$x = $i ? array( 'domains' => count( $i['domains'] ), 'topics' => (int) $i['topics'], 'pages' => (int) $i['pages'] ) : array();
			set_transient( $k, $x, DAY_IN_SECONDS );
		}
		if ( empty( $x['topics'] ) ) return null;
		$x['url'] = self::base_url();
		return $x;
	}

	public static function index() {
		static $mem = false;
		if ( false !== $mem ) return $mem;
		$a = TOL_Store::active();
		return $mem = $a ? TOL_Ba::parse_index( TOL_Store::file( TOL_Ba::INDEX ) ) : null;
	}
	public static function page( $topic ) {
		static $mem = array();
		if ( ! array_key_exists( $topic, $mem ) ) { $raw = TOL_Store::file( TOL_Ba::file_of( $topic ) ); $mem[ $topic ] = is_string( $raw ) ? TOL_Ba::parse_page( $raw, $topic ) : null; }
		return $mem[ $topic ];
	}
	/** Chủ đề đang xem: array( miền, chủ đề ), null ở trang danh sách, false khi mã không có (404). */
	public static function view() {
		$a = self::topic_arg();
		if ( ! $a ) return null;
		$f = TOL_Ba::find( self::index(), $a[0], $a[1] );
		return $f ? $f : false;
	}

	public static function route() {
		$dom = (string) get_query_var( 'tol_ba_dom' );
		if ( self::on() && '' !== $dom && '' === (string) get_query_var( 'tol_ba_topic' ) ) { // [2026-12-30 06:14 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-SEO
			$idx = self::index();
			foreach ( $idx ? $idx['domains'] : array() as $d ) if ( $d['id'] === $dom ) { wp_safe_redirect( self::lang_url( self::base_url(), self::lang() ) . '#ba-' . $dom, 301 ); exit; }
			self::$nf = true;
			global $wp_query; $wp_query->set_404(); status_header( 404 ); nocache_headers();
			return;
		}
		if ( ! self::on() || false !== self::view() ) return;
		self::$nf = true;
		global $wp_query; $wp_query->set_404(); status_header( 404 ); nocache_headers();
	}
	public static function title() {
		$v = self::view(); $l = self::lang();
		if ( ! $v ) return 'Open BA';
		$p = $v[1]['page'] ? self::page( $v[1]['topic'] ) : null;
		return ( $p ? $p['title'] : $v[1][ $l ] ) . ' — Open BA';
	}
	/** [2026-12-30 06:14 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-SEO — chủ đề chưa có nội dung: noindex, không vào sitemap. */
	public static function is_empty_topic() { $v = self::view(); return $v && ! ( $v[1]['page'] && self::page( $v[1]['topic'] ) ); }
	/** Địa chỉ cho sitemap: trang danh sách và các chủ đề có nội dung (bản tiếng Việt; bản en đang noindex). */
	public static function sitemap_urls() {
		$idx = self::page_id() ? self::index() : null; $out = array();
		foreach ( $idx ? $idx['domains'] : array() as $d ) foreach ( $d['topics'] as $t ) if ( $t['page'] && self::page( $t['topic'] ) ) $out[] = self::url( $d['id'], $t['slug'] );
		return $out;
	}
	public static function heading() { return preg_replace( '/ — Open BA$/u', '', self::title() ); }
	public static function canonical() { $v = self::view(); return $v ? self::url( $v[0]['id'], $v[1]['slug'], self::lang() ) : self::lang_url( self::base_url(), self::lang() ); }
	public static function head() {
		if ( ! self::on() || false === self::view() ) return;
		$v = self::view(); $p = $v && $v[1]['page'] ? self::page( $v[1]['topic'] ) : null;
		$l = self::lang(); $desc = $v ? TOL_Ba::meta_desc( $p, $v[0], $v[1], $l ) : TOL_Ba::t( 'lead', $l ); // [2026-12-30 06:14 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-SEO
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		if ( $v ) echo '<script type="application/ld+json">' . wp_json_encode( TOL_Ba::schema( $p, $v[1], $l, self::lang_url( self::base_url(), $l ), self::canonical(), $desc ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . "</script>\n";
	}

	public static function shortcode() {
		$l = self::lang(); $v = self::view();
		if ( false === $v ) return '';
		if ( ! $v ) {
			$idx = self::index(); $stats = array();
			if ( $idx ) foreach ( $idx['domains'] as $d ) foreach ( $d['topics'] as $t ) if ( $t['page'] && ( $p = self::page( $t['topic'] ) ) ) $stats[ $t['topic'] ] = array( count( $p['silks'] ), count( array_filter( $p['silks'], function ( $s ) { return $s['public']; } ) ), $p['origin'] ); // [2026-12-25 10:28 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES chắt từ Silk — origin cho nhãn "Chắt từ Silk"
			$out = TOL_Ba::render_landing( $idx, $stats, $l, function ( $d, $s ) use ( $l ) { return self::url( $d, $s, $l ); }, self::gen() );
		} else {
			list( $d, $t ) = $v; $home = self::lang_url( self::base_url(), $l );
			$p = $t['page'] ? self::page( $t['topic'] ) : null;
			if ( ! $p ) $out = TOL_Ba::render_missing( $d, $t, $l, $home, $t['page'] );
			else {
				$other = 'vi' === $l ? 'en' : 'vi';
				$silk_url = function ( $it ) use ( $l ) { return TOL_Silk_Page::url_item( $it, $l ); };
				$out = TOL_Ba::render_page( $p, $d, $t, $l, $home, TOL_Silk_Page::items(), $silk_url, array( $other, self::url( $d['id'], $t['slug'], $other ) ), self::gen() );
			}
		}
		return '<!--bol:start-->' . $out . '<!--bol:end-->';
	}
}
