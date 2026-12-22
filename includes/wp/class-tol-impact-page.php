<?php
/**
 * [2026-12-22 01:52 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA — tên hiển thị Open BA (tên cũ Open Library), chủ chốt 2026-12-22; slug, REST, shortcode, bảng, khoá giữ nguyên.
 * [2026-12-12 02:43 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — trang công khai tác động và kiểm chứng (bizcity-platform PHASE-005 · 35, chủ duyệt Q-LCL-27 ngày 2026-12-12):
 *   <gốc>/impact/       tiếng Anh (ngôn ngữ gốc, Q-LCL-18 / 21)
 *   <gốc>/vi/impact/    tiếng Việt
 *   ?lib_release=<bản>  ma trận của bản cũ (noindex)
 * Cùng trang gốc với Reference (page_id của trang có [bizcity_open_library]). Dữ liệu: TOL_Impact đọc từ thế hệ đã kiểm đang dùng; đồng bộ hỏng ⇒ vẫn là thế hệ tốt cuối, ghi STALE.
 * Hai bảng "phải chứng minh" và "đã chứng minh" luôn tách nhau. Mọi chuỗi ra trang đều esc_html / esc_url.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Impact_Page {
	const QV = 'tol_impact'; // 'en' | 'vi'

	public static function register() {
		add_filter( 'query_vars', function ( $v ) { $v[] = self::QV; return $v; } );
		$id = TOL_Reference_Pages::page_id();
		if ( $id ) {
			$b = preg_quote( TOL_Reference_Pages::base(), '#' );
			// [2026-12-14 07:10 PM Johnny Chu - Chu Hoàng Anh] HUB-I18N — luật không mở đầu bằng "^": plugin đa ngôn ngữ ghép tiền tố (zh-tw)/ vào trước, "^" giữa chuỗi làm luật không bao giờ khớp (WordPress tự neo).
			add_rewrite_rule( $b . '/impact/?$', 'index.php?page_id=' . (int) $id . '&' . self::QV . '=en', 'top' );
			add_rewrite_rule( $b . '/vi/impact/?$', 'index.php?page_id=' . (int) $id . '&' . self::QV . '=vi', 'top' );
		}
		add_filter( 'redirect_canonical', function ( $r ) { return self::lang() ? false : $r; } );
		add_filter( 'the_title', function ( $t, $pid = 0 ) { return self::lang() && $pid && (int) $pid === TOL_Reference_Pages::page_id() && ! is_admin() ? self::title() : $t; }, 10, 2 );
		add_filter( 'document_title_parts', function ( $p ) { if ( self::lang() ) $p['title'] = self::title(); return $p; } );
		add_filter( 'get_canonical_url', function ( $u, $post ) { return self::lang() && $post && (int) $post->ID === TOL_Reference_Pages::page_id() ? self::url( self::lang() ) : $u; }, 10, 2 );
		foreach ( array( 'wpseo_canonical', 'rank_math/frontend/canonical' ) as $f ) add_filter( $f, function ( $u ) { return self::lang() ? self::url( self::lang() ) : $u; } );
		foreach ( array( 'wpseo_title', 'rank_math/frontend/title' ) as $f ) add_filter( $f, function ( $t ) { return self::lang() ? self::title() . ' – ' . get_bloginfo( 'name' ) : $t; } );
		add_filter( 'wp_robots', function ( $r ) { if ( self::lang() && '' !== self::release_arg() ) $r['noindex'] = true; return $r; } );
		add_filter( 'language_attributes', function ( $a ) { $l = self::lang(); return $l ? preg_replace( '/lang="[^"]*"/', 'lang="' . $l . '"', $a ) : $a; } );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 5 );
		add_action( 'save_post_page', function () { delete_transient( 'tol_commpage' ); } );
		add_filter( 'bol_library_status', array( __CLASS__, 'status' ) ); // [2026-12-12 03:10 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — cho theme / plugin khác đọc trạng thái đã kiểm
	}

	/** Ngôn ngữ của trang tác động đang xem, '' khi không ở tuyến này. */
	public static function lang() { $l = did_action( 'parse_query' ) ? get_query_var( self::QV ) : ''; return in_array( $l, array( 'en', 'vi' ), true ) ? $l : ''; }
	public static function url( $lang, $args = array() ) { return add_query_arg( $args, TOL_Reference_Pages::base_url() . ( 'vi' === $lang ? 'vi/' : '' ) . 'impact/' ); }
	public static function title() { return TOL_Impact::t( 'title', self::lang() ) . ' — Open BA'; }
	private static function release_arg() { return TOL_Library_Shortcode::arg( 'lib_release', TOL_Impact::REL_RE ); }

	public static function head() {
		$l = self::lang(); if ( ! $l ) return;
		foreach ( array( 'en' => 'en', 'vi' => 'vi', 'x-default' => 'en' ) as $h => $k ) echo '<link rel="alternate" hreflang="' . esc_attr( $h ) . '" href="' . esc_url( self::url( $k ) ) . '">' . "\n";
		echo '<meta name="description" content="' . esc_attr( TOL_Impact::t( 'lead', $l ) ) . '">' . "\n";
	}

	// ── dữ liệu ─────────────────────────────────────────────────────────────────────────────────
	public static function summary() {
		static $m = false;
		if ( false === $m ) $m = TOL_Impact::parse_summary( TOL_Store::file( 'library/_impact/summary.json' ) );
		return $m;
	}
	/** Ma trận của một bản có trong bảng tổng hợp; không có / sai ⇒ null (không dựng đường tuỳ ý). */
	public static function matrix( $lib, $release ) {
		static $m = array();
		$s = self::summary();
		if ( ! $s || ! isset( $s['libraries'][ $lib ] ) || ! in_array( $release, $s['libraries'][ $lib ]['releases'], true ) ) return null;
		$k = $lib . "\n" . $release;
		if ( ! array_key_exists( $k, $m ) ) $m[ $k ] = TOL_Impact::parse_matrix( TOL_Store::file( 'library/_impact/' . $lib . '/' . $release . '.json' ), $lib, $release );
		return $m[ $k ];
	}

	/**
	 * [2026-12-12 03:10 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — bộ lọc bol_library_status
	 * apply_filters( 'bol_library_status', null ) ⇒ null khi chưa có dữ liệu đã kiểm, hoặc
	 * array( library, release, claims [có bằng chứng, tổng], gates [đạt, tổng], urls { library, impact, community } ). Đệm theo thế hệ.
	 */
	public static function status() {
		$a = TOL_Store::active();
		if ( ! $a || ! TOL_Reference_Pages::page_id() ) return null;
		$k = 'tol_status_' . (int) $a->id;
		$x = get_transient( $k );
		if ( ! is_array( $x ) ) {
			$s = self::summary(); $x = array();
			if ( $s && $s['libraries'] ) {
				$lib = isset( $s['libraries']['open-silk'] ) ? 'open-silk' : key( $s['libraries'] );
				$x = (array) TOL_Impact::status( $s, self::matrix( $lib, $s['libraries'][ $lib ]['latest'] ) );
			}
			set_transient( $k, $x, DAY_IN_SECONDS );
		}
		if ( empty( $x['library'] ) ) return null;
		$x['urls'] = array( 'library' => TOL_Reference_Pages::base_url(), 'impact' => self::url( 'vi' ), 'community' => self::community_url( $x['library'] ) );
		return $x;
	}

	/**
	 * [2026-12-12 03:17 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — trang cộng đồng nằm ở trang người quản trị đặt shortcode (bizcity.vn: /tracking/), không phải lúc nào cũng /tracking-open-library/ (địa chỉ gốc đó trả 404 khi không có trang).
	 * Trang đã đăng có [tracking_open_library]; không có ⇒ trang thư viện của cộng đồng (luôn tồn tại sau khi đồng bộ).
	 */
	private static function community_url( $lib ) {
		$id = get_transient( 'tol_commpage' );
		if ( false === $id ) {
			global $wpdb;
			$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE %s ORDER BY ID ASC LIMIT 1", '%' . $wpdb->esc_like( '[tracking_open_library' ) . '%' ) );
			set_transient( 'tol_commpage', $id, HOUR_IN_SECONDS );
		}
		$u = $id ? get_permalink( (int) $id ) : '';
		return $u ? $u : home_url( '/' . TOL_Projection::BASE . '/' . $lib . '/' );
	}

	// ── dựng ────────────────────────────────────────────────────────────────────────────────────
	private static function e( $k, $l ) { return esc_html( TOL_Impact::t( $k, $l ) ); }
	private static function badge( $state, $l, $text = '' ) { return '<span class="bol-st bol-st-' . esc_attr( strtolower( $state ) ) . '">' . ( '' === $text ? self::e( $state, $l ) : esc_html( $text ) ) . '</span>'; }
	private static function run_anchor( $id ) { return 'run-' . sanitize_html_class( $id ); }

	private static function fresh( $l ) {
		$a = TOL_Store::active(); $ok = (int) get_option( 'tol_last_success', 0 );
		if ( ! $a ) return '';
		$stale = ! $ok || ( time() - $ok ) > TOL_Config::stale_after();
		return '<p class="bol-fresh' . ( $stale ? ' bol-stale' : '' ) . '">' . ( $stale ? '<strong>' . self::e( 'stale', $l ) . '</strong> · ' : '' ) . self::e( 'synced', $l ) . ': ' . esc_html( $ok ? gmdate( 'Y-m-d H:i', $ok ) . ' UTC' : '—' )
			. ' · ' . self::e( 'generation', $l ) . ' ' . (int) $a->generation . ' (' . self::e( 'VERIFIED' === $a->signature_state ? 'signed' : 'unsigned', $l ) . ')</p>';
	}

	public static function render() {
		$l = self::lang(); $s = self::summary(); $o = 'vi' === $l ? 'en' : 'vi';
		$h = TOL_Community::css() . self::css() . '<div class="bol bol-ref bol-impact" lang="' . esc_attr( $l ) . '"><nav class="bol-crumbs" aria-label="Breadcrumb"><a href="' . esc_url( TOL_Reference_Pages::base_url() ) . '">Open BA</a> › <span>' . self::e( 'title', $l ) . '</span>'
			. ' · <a href="' . esc_url( self::url( $o ) ) . '" hreflang="' . esc_attr( $o ) . '" lang="' . esc_attr( $o ) . '">' . self::e( 'other', $l ) . '</a></nav>';
		$h .= '<p class="bol-lead">' . self::e( 'lead', $l ) . '</p>' . self::fresh( $l );
		if ( ! $s || ! $s['libraries'] ) return $h . '<p class="bol-unk">' . self::e( 'empty', $l ) . '</p></div>';
		$want = self::release_arg();
		foreach ( $s['libraries'] as $lib => $x ) {
			$rel = in_array( $want, $x['releases'], true ) ? $want : $x['latest'];
			$h .= '<section><h2>' . esc_html( $lib . ' ' . $rel ) . '</h2>';
			if ( $rel !== $x['latest'] ) $h .= '<p class="bol-fresh bol-stale">' . self::e( 'old', $l ) . ' <a href="' . esc_url( self::url( $l ) ) . '">' . esc_html( $x['latest'] ) . '</a></p>';
			$m = self::matrix( $lib, $rel );
			$h .= $m ? self::render_matrix( $m, $l ) : '<p class="bol-unk">' . self::e( 'bad_matrix', $l ) . '</p>';
			if ( $rel === $x['latest'] ) $h .= self::render_kpis( $x['kpis'], $l );
			if ( count( $x['releases'] ) > 1 ) {
				$links = array(); foreach ( array_reverse( $x['releases'] ) as $r ) $links[] = '<a href="' . esc_url( self::url( $l, $r === $x['latest'] ? array() : array( 'lib_release' => $r ) ) ) . '">' . esc_html( $r ) . '</a>';
				$h .= '<p class="bol-meta">' . self::e( 'releases', $l ) . ': ' . implode( ' · ', $links ) . '</p>';
			}
			$h .= '</section>';
		}
		$h .= '<h2>' . self::e( 'experiments', $l ) . '</h2><p>' . self::e( 'experiments_n', $l ) . '</p><ul>';
		foreach ( $s['experiments'] as $x ) $h .= '<li><code>' . esc_html( $x['id'] ) . '</code> ' . self::badge( $x['status'], $l ) . ' ' . esc_html( $x['reason'][ $l ] ) . '</li>';
		$a = TOL_Store::active();
		$h .= '</ul><p class="bol-meta">' . self::e( 'scope', $l ) . '</p>';
		if ( $a && preg_match( '/^[0-9a-f]{40}$/D', (string) $a->source_sha ) ) $h .= '<p class="bol-meta">' . self::e( 'source', $l ) . ': <a href="' . esc_url( 'https://github.com/hoanganh8389/bizcity-platform/tree/' . $a->source_sha . '/library/_impact' ) . '" rel="noopener">library/_impact</a> @ <code>' . esc_html( substr( $a->source_sha, 0, 8 ) ) . '</code></p>';
		return $h . '</div>';
	}

	private static function dims_head( $l ) { $h = '<tr><th>' . self::e( 'capability', $l ) . '</th>'; foreach ( TOL_Impact::DIMS as $d ) $h .= '<th>' . esc_html( TOL_Impact::DIM_LABEL[ $d ][ $l ] ) . '</th>'; return $h . '</tr>'; }

	private static function render_matrix( $m, $l ) {
		$h = '<div class="bol-figs">';
		foreach ( array( 'claims', 'cells', 'gates' ) as $k ) $h .= '<p><strong>' . (int) $m['totals'][ $k ][0] . ' / ' . (int) $m['totals'][ $k ][1] . '</strong> ' . self::e( 'f_' . $k, $l ) . '</p>';
		$h .= '</div><p class="bol-meta">commit <code>' . esc_html( substr( $m['head_sha'], 0, 8 ) ) . '</code></p>';

		$h .= '<h3>' . self::e( 'actual', $l ) . '</h3><p class="bol-meta">' . self::e( 'actual_n', $l ) . '</p><div class="bol-scroll"><table class="bol-table"><thead>' . self::dims_head( $l ) . '</thead><tbody>';
		foreach ( $m['capabilities'] as $c ) {
			$h .= '<tr><th scope="row"><a href="#cap-' . esc_attr( $c['id'] ) . '">' . esc_html( $c['name'][ $l ] ) . '</a></th>';
			foreach ( $c['cells'] as $x ) {
				if ( 'NA' === $x['state'] ) { $h .= '<td class="bol-unk">—</td>'; continue; }
				$h .= '<td>' . self::badge( $x['state'], $l ) . '<br><span class="bol-n2">' . (int) $x['verified'] . ' / ' . (int) $x['claims'] . '</span>' . ( $x['critical'] && 'PASS' !== $x['state'] ? '<br><span class="bol-gate">' . self::e( 'gate_closed', $l ) . '</span>' : '' ) . '</td>';
			}
			$h .= '</tr>';
		}
		$h .= '</tbody></table></div>';

		$h .= '<h3>' . self::e( 'required', $l ) . '</h3><p class="bol-meta">' . self::e( 'required_n', $l ) . ' ' . self::e( $m['profile_status'], $l ) . ' (' . esc_html( $m['profile_decision'] ) . ').</p><div class="bol-scroll"><table class="bol-table"><thead>' . self::dims_head( $l ) . '</thead><tbody>';
		foreach ( $m['capabilities'] as $c ) {
			$h .= '<tr><th scope="row">' . esc_html( $c['name'][ $l ] ) . '</th>';
			foreach ( $c['cells'] as $x ) $h .= '<td>' . ( 'required' === $x['need'] ? self::e( 'need_required', $l ) : '<span class="bol-unk">' . self::e( 'need_' . $x['need'], $l ) . '</span>' ) . ( $x['critical'] ? '<br><span class="bol-gate">' . self::e( 'gate', $l ) . '</span>' : '' )
				. ( $x['reason'] ? '<br><span class="bol-n2">' . esc_html( $x['reason'][ $l ] ) . '</span>' : '' ) . '</td>';
			$h .= '</tr>';
		}
		$h .= '</tbody></table></div>';

		$slug = TOL_Reference_Pages::repo_slug( $m['repo'] );
		$h .= '<h3>' . self::e( 'claims', $l ) . '</h3>';
		foreach ( $m['capabilities'] as $c ) $h .= self::render_capability( $c, $m, $slug, $l );
		return $h . self::render_runs( $m['runs'], $l );
	}

	private static function render_capability( $c, $m, $slug, $l ) {
		$n = count( $c['claims'] ); $ok = count( array_filter( $c['claims'], function ( $x ) { return 'PASS' === $x['state']; } ) );
		$h = '<details><summary><strong>' . esc_html( $c['name'][ $l ] ) . '</strong> <span class="bol-n2">' . (int) $ok . ' / ' . (int) $n . '</span></summary><div id="cap-' . esc_attr( $c['id'] ) . '">'; // neo nằm TRONG details ⇒ trình duyệt tự mở khi đi tới neo
		if ( $c['note'] ) $h .= '<p>' . esc_html( $c['note'][ $l ] ) . '</p>';
		$h .= '<div class="bol-scroll"><table class="bol-table"><thead><tr><th>' . self::e( 'claim', $l ) . '</th><th>' . self::e( 'check', $l ) . '</th><th>' . self::e( 'state', $l ) . '</th><th>' . self::e( 'tests', $l ) . '</th></tr></thead><tbody>';
		foreach ( $c['claims'] as $x ) {
			$ts = array();
			foreach ( $x['tests'] as $t ) {
				$u = TOL_Reference::source_url( $slug, $m['head_sha'], $t['file'], 0 ); $name = '<code>' . esc_html( basename( $t['file'] ) ) . '</code>';
				$ts[] = ( $u ? '<a href="' . esc_url( $u ) . '" rel="noopener" title="' . esc_attr( $t['file'] ) . '">' . $name . '</a>' : $name ) . ' “' . esc_html( $t['name'] ) . '”'
					. ( 'PASS' === $t['state'] ? '' : ' ' . self::badge( $t['state'], $l ) ) . ( $t['run_id'] ? ' · <a href="#' . esc_attr( self::run_anchor( $t['run_id'] ) ) . '"><code>' . esc_html( substr( $t['run_id'], -8 ) ) . '</code></a>' : '' );
			}
			$h .= '<tr id="' . esc_attr( $x['id'] ) . '"><td class="bol-claim">' . esc_html( $x[ $l ] ) . '</td><td>' . esc_html( TOL_Impact::DIM_LABEL[ $x['cell'] ][ $l ] ) . '</td><td>' . self::badge( $x['state'], $l ) . ( $x['reason'] ? '<br><span class="bol-n2">' . esc_html( TOL_Impact::why( $x['reason'], $l ) ) . '</span>' : '' ) . '</td><td>' . ( $ts ? implode( '<br>', $ts ) : '<span class="bol-unk">—</span>' ) . '</td></tr>';
		}
		$h .= '</tbody></table></div><p class="bol-meta">' . self::e( 'functions', $l ) . ':</p><ul class="bol-inline">';
		foreach ( $c['assets'] as $a ) { $u = TOL_Reference_Pages::asset_target( $a ); $h .= '<li>' . ( $u ? '<a href="' . esc_url( $u ) . '"><code>' . esc_html( $a ) . '</code></a>' : '<code>' . esc_html( $a ) . '</code>' ) . '</li>'; }
		return $h . '</ul></div></details>';
	}

	private static function render_runs( $runs, $l ) {
		$h = '<h3>' . self::e( 'runs', $l ) . '</h3>';
		if ( ! $runs ) return $h . '<p class="bol-unk">' . self::e( 'no_runs', $l ) . '</p>';
		$h .= '<p class="bol-meta">' . self::e( 'runs_n', $l ) . '</p><div class="bol-scroll"><table class="bol-table"><thead><tr>';
		foreach ( array( 'r_id', 'r_result', 'r_use', 'r_env', 'r_time' ) as $k ) $h .= '<th>' . self::e( $k, $l ) . '</th>';
		$h .= '</tr></thead><tbody>';
		foreach ( array_reverse( $runs ) as $r ) {
			$use = TOL_Impact::usable( $r ) ? 'r_yes' : ( $r['dirty'] ? 'r_dirty' : 'r_bad' );
			$h .= '<tr id="' . esc_attr( self::run_anchor( $r['run_id'] ) ) . '"><td><code>' . esc_html( $r['run_id'] ) . '</code></td><td>' . (int) $r['counts']['passed'] . ' / ' . (int) $r['counts']['total'] . '<br><span class="bol-n2">' . esc_html( $r['status'] ) . '</span></td><td>' . self::e( $use, $l ) . '</td><td>' . esc_html( $r['runner'] . ( $r['env'] ? ' · ' . $r['env'] : '' ) ) . '</td><td>'
				. esc_html( str_replace( 'T', ' ', substr( $r['started_at'], 0, 16 ) ) ) . '<br><span class="bol-n2">' . esc_html( TOL_Impact::n( round( $r['duration_ms'] / 60000, 1 ), $l ) ) . ' ' . self::e( 'minutes', $l ) . '</span></td></tr>';
		}
		return $h . '</tbody></table></div>';
	}

	private static function render_kpis( $kpis, $l ) {
		$h = '<h3>' . self::e( 'kpis', $l ) . '</h3><div class="bol-scroll"><table class="bol-table"><thead><tr>';
		foreach ( array( 'kpis', 'state', 'k_value', 'k_base', 'k_n', 'release' ) as $k ) $h .= '<th>' . self::e( $k, $l ) . '</th>';
		$h .= '</tr></thead><tbody>';
		foreach ( $kpis as $k ) {
			$h .= '<tr><td class="bol-claim">' . esc_html( $k[ $l ] ) . ( $k['metrics'] ? ' <span class="bol-n2">' . esc_html( implode( ', ', $k['metrics'] ) ) . '</span>' : '' ) . '</td><td>' . self::badge( $k['status'], $l ) . ( $k['reason'] ? '<br><span class="bol-n2">' . esc_html( TOL_Impact::why( $k['reason'], $l ) ) . '</span>' : '' ) . '</td><td>' . esc_html( TOL_Impact::kpi_value( $k, $l ) ) . '</td><td>'
				. esc_html( null === $k['baseline'] ? '—' : TOL_Impact::n( $k['baseline'], $l ) . ( null !== $k['percent'] ? '%' : '' ) ) . '</td><td>' . esc_html( null === $k['n'] ? '—' : TOL_Impact::n( $k['n'], $l ) ) . '</td><td>' . esc_html( null === $k['release'] ? '—' : $k['release'] ) . '</td></tr>';
		}
		return $h . '</tbody></table></div>';
	}

	// ── mục "Tin cậy" trên trang tài sản (34 §3, Q-LCL-24) ──────────────────────────────────────
	public static function trust_section( $lib, $release, $row, $slug ) {
		$g = TOL_Impact::guidance( $row ); $m = self::matrix( $lib, $release ); $caps = TOL_Impact::asset_capabilities( $m, $row['id'] ); $v = TOL_Impact::verification( $caps );
		$use = TOL_Impact::adopters( TOL_Projection::live_events(), $row['id'], $slug ); $a = TOL_Impact::adoption( $use );
		$names = array( 'summary' => 'mô tả', 'role' => 'vai', 'layer' => 'lớp', 'signature' => 'chữ ký' );
		$miss = array(); foreach ( $g['missing'] as $k ) $miss[] = $names[ $k ];
		$gt = 'described' === $g['state'] ? array( 'PASS', 'có mô tả', 'Có mô tả, vai, lớp. Thư viện chưa có mục "khi nào dùng" và ví dụ chạy được.' ) : array( 'UNKNOWN', 'mới khai báo', 'Còn thiếu: ' . implode( ', ', $miss ) . '.' );
		$vl = array( 'proven' => array( 'PASS', 'năng lực đã đủ bằng chứng' ), 'partial' => array( 'PARTIAL', 'năng lực mới có một phần bằng chứng' ), 'unknown' => array( 'UNKNOWN', 'chưa đo' ) );
		$why = array();
		foreach ( $caps as $c ) $why[] = 'Thuộc năng lực <a href="' . esc_url( self::url( 'vi', self::summary()['libraries'][ $lib ]['latest'] === $release ? array() : array( 'lib_release' => $release ) ) . '#cap-' . $c['id'] ) . '">' . esc_html( $c['name']['vi'] ) . '</a>: ' . (int) $c['verified'] . ' / ' . (int) $c['claims'] . ' tuyên bố bắt buộc có bằng chứng' . ( $c['closed'] ? ', còn ' . count( $c['closed'] ) . ' cổng trọng yếu đóng' : '' ) . '.';
		$vt = $caps ? implode( '<br>', $why ) . '<br>Đây là bằng chứng của cả năng lực; test gọi thẳng symbol này chưa được đo.' : ( $m ? 'Chưa năng lực nào trong ma trận của bản này có symbol này.' : 'Bản này chưa có ma trận kiểm chứng.' );
		$al = array( 'widely_reused' => array( 'PASS', 'nhiều repo dùng' ), 'reused' => array( 'PASS', 'có repo dùng' ), 'none_known' => array( 'UNKNOWN', 'chưa thấy nơi dùng' ) );
		$at = $use ? count( $use ) . ' repo khác import symbol này (đã xác minh): ' . esc_html( implode( ', ', $use ) ) . '.' : 'Chưa xác minh được repo nào khác import symbol này.';
		$tr = function ( $label, $b, $html ) { return '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . self::badge( $b[0], 'vi', $b[1] ) . '</td><td>' . $html . '</td></tr>'; };
		return self::css() . '<h3 id="verification">Tin cậy</h3><p class="bol-meta">Ba câu hỏi tách nhau, không cộng thành điểm: được dùng nhiều không có nghĩa là đã kiểm.</p><div class="bol-scroll"><table class="bol-table"><tbody>'
			. $tr( 'Hướng dẫn', $gt, esc_html( $gt[2] ) ) . $tr( 'Kiểm chứng', $vl[ $v ], $vt ) . $tr( 'Mức được dùng', $al[ $a ], $at ) . '</tbody></table></div>';
	}

	public static function css() {
		static $done = false; if ( $done ) return ''; $done = true;
		return '<style>.bol-st{display:inline-block;padding:1px 7px;border-radius:4px;font-size:12px;white-space:nowrap;background:#f3f4f6;color:#374151;border:1px solid #d1d5db}.bol-st-pass,.bol-st-measured,.bol-st-published{background:#f0fdf4;color:#166534;border-color:#86efac}'
			. '.bol-st-partial,.bol-st-stale{background:#fffbeb;color:#92400e;border-color:#fcd34d}.bol-st-fail,.bol-st-blocked{background:#fef2f2;color:#991b1b;border-color:#fca5a5}.bol-gate{font-size:12px;color:#92400e}'
			. '.bol-figs{display:flex;flex-wrap:wrap;gap:8px 32px;margin:8px 0}.bol-figs p{margin:0}.bol-figs strong{display:block;font-size:26px;line-height:1.2;font-variant-numeric:tabular-nums}'
			. '.bol-impact details{border-top:1px solid #e5e7eb;padding:8px 0}.bol-impact summary{cursor:pointer}.bol-impact .bol-table tbody th{font-weight:600}.bol-impact .bol-table td.bol-claim{white-space:normal;min-width:240px}.bol-impact .bol-table td{min-width:72px}.bol-impact .bol-table tbody th{min-width:96px}.bol-impact [id]{scroll-margin-top:96px}</style>';
	}
}
