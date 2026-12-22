<?php
/**
 * [2026-12-22 01:52 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA — tên hiển thị Open BA (tên cũ Open Library), chủ chốt 2026-12-22; slug, REST, shortcode, bảng, khoá giữ nguyên.
 * [2026-12-13 12:46 AM Johnny Chu - Chu Hoàng Anh] LCL — trang số đo: <gốc>/benchmark/ (en), <gốc>/vi/benchmark/. Chỉ số đo đã ghi trong thế hệ đã kiểm: tra cứu (ba bộ câu, KỂ CẢ bộ khó nhất), kiểm chứng, SilkBench.
 * SilkBench: token / chi phí chỉ hiện khi nhánh có đủ lượt đạt; chưa đủ thì nói chưa đủ.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Benchmark_Page {
	const QV = 'tol_bench';
	const T = array(
		'title'  => array( 'en' => 'Benchmarks', 'vi' => 'Số đo' ),
		'lead'   => array( 'en' => 'Measured numbers only. Weak results are shown next to strong ones.', 'vi' => 'Chỉ số đã đo. Kết quả yếu được hiện cạnh kết quả tốt.' ),
		'other'  => array( 'en' => 'Tiếng Việt', 'vi' => 'English' ),
		'search' => array( 'en' => 'Finding the right function', 'vi' => 'Tìm đúng hàm' ),
		'set'    => array( 'en' => 'Question set', 'vi' => 'Bộ câu hỏi' ),
		'n'      => array( 'en' => 'Questions', 'vi' => 'Số câu' ),
		'at1'    => array( 'en' => 'First result', 'vi' => 'Đúng ngay đầu' ),
		'at5'    => array( 'en' => 'In top 5', 'vi' => 'Trong 5 kết quả đầu' ),
		'independent' => array( 'en' => 'Independent: written from the code, no function names (hardest)', 'vi' => 'Độc lập: viết từ mã, không dùng tên hàm (khó nhất)' ),
		'holdout' => array( 'en' => 'Held out', 'vi' => 'Để riêng' ),
		'dev'    => array( 'en' => 'Used while tuning (optimistic)', 'vi' => 'Dùng khi chỉnh (lạc quan)' ),
		'proof'  => array( 'en' => 'Verification', 'vi' => 'Kiểm chứng' ),
		'claims' => array( 'en' => 'required claims backed by a test run', 'vi' => 'tuyên bố bắt buộc có lượt test chứng minh' ),
		'gates'  => array( 'en' => 'critical gates met', 'vi' => 'cổng trọng yếu đạt' ),
		'bench'  => array( 'en' => 'Building with and without the core (SilkBench)', 'vi' => 'Làm có lõi và không lõi (SilkBench)' ),
		'rule'   => array( 'en' => 'Tokens and cost are published only when an arm has this many passing runs:', 'vi' => 'Token và chi phí chỉ công bố khi một nhánh có đủ số lượt đạt:' ),
		'task'   => array( 'en' => 'Task', 'vi' => 'Bài' ),
		'arm'    => array( 'en' => 'Arm', 'vi' => 'Nhánh' ),
		'runs'   => array( 'en' => 'Passing / total runs', 'vi' => 'Lượt đạt / tổng' ),
		'tokens' => array( 'en' => 'Median tokens', 'vi' => 'Token trung vị' ),
		'cost'   => array( 'en' => 'Median USD', 'vi' => 'USD trung vị' ),
		'few'    => array( 'en' => 'not enough runs', 'vi' => 'chưa đủ lượt' ),
		'none'   => array( 'en' => 'No data yet.', 'vi' => 'Chưa có số.' ),
		'raw'    => array( 'en' => 'Raw run files', 'vi' => 'Tệp lượt chạy gốc' ),
	);
	private static function t( $k, $l ) { return esc_html( self::T[ $k ][ 'vi' === $l ? 'vi' : 'en' ] ); }

	public static function register() {
		add_filter( 'query_vars', function ( $v ) { $v[] = self::QV; return $v; } );
		$id = TOL_Reference_Pages::page_id();
		if ( $id ) {
			$b = preg_quote( TOL_Reference_Pages::base(), '#' );
			// [2026-12-14 07:10 PM Johnny Chu - Chu Hoàng Anh] HUB-I18N — luật không mở đầu bằng "^": plugin đa ngôn ngữ ghép tiền tố (zh-tw)/ vào trước, "^" giữa chuỗi làm luật không bao giờ khớp (WordPress tự neo).
			add_rewrite_rule( $b . '/benchmark/?$', 'index.php?page_id=' . (int) $id . '&' . self::QV . '=en', 'top' );
			add_rewrite_rule( $b . '/vi/benchmark/?$', 'index.php?page_id=' . (int) $id . '&' . self::QV . '=vi', 'top' );
		}
		add_filter( 'redirect_canonical', function ( $r ) { return self::lang() ? false : $r; } );
		add_filter( 'the_title', function ( $t, $pid = 0 ) { return self::lang() && $pid && (int) $pid === TOL_Reference_Pages::page_id() && ! is_admin() ? self::title() : $t; }, 10, 2 );
		add_filter( 'document_title_parts', function ( $p ) { if ( self::lang() ) $p['title'] = self::title(); return $p; } );
		add_filter( 'get_canonical_url', function ( $u, $post ) { return self::lang() && $post && (int) $post->ID === TOL_Reference_Pages::page_id() ? self::url( self::lang() ) : $u; }, 10, 2 );
		foreach ( array( 'wpseo_canonical', 'rank_math/frontend/canonical' ) as $f ) add_filter( $f, function ( $u ) { return self::lang() ? self::url( self::lang() ) : $u; } );
		foreach ( array( 'wpseo_title', 'rank_math/frontend/title' ) as $f ) add_filter( $f, function ( $t ) { return self::lang() ? self::title() . ' – ' . get_bloginfo( 'name' ) : $t; } );
	}
	public static function lang() { $l = did_action( 'parse_query' ) ? get_query_var( self::QV ) : ''; return in_array( $l, array( 'en', 'vi' ), true ) ? $l : ''; }
	public static function url( $lang ) { return TOL_Reference_Pages::base_url() . ( 'vi' === $lang ? 'vi/' : '' ) . 'benchmark/'; }
	public static function title() { return self::T['title'][ 'vi' === self::lang() ? 'vi' : 'en' ] . ' — Open BA'; }

	private static function json( $path ) { $b = TOL_Store::file( $path ); $d = null === $b ? null : json_decode( $b, true ); return is_array( $d ) ? $d : array(); }
	private static function pct( $v ) { return is_int( $v ) || is_float( $v ) ? esc_html( str_replace( '.0', '', number_format( (float) $v, 1 ) ) . '%' ) : '—'; }

	public static function render() {
		$l = self::lang(); $o = 'vi' === $l ? 'en' : 'vi';
		$h = TOL_Community::css() . '<div class="bol bol-ref" lang="' . esc_attr( $l ) . '"><nav class="bol-crumbs" aria-label="Breadcrumb"><a href="' . esc_url( TOL_Reference_Pages::base_url() ) . '">Open BA</a> › <span>' . self::t( 'title', $l ) . '</span>'
			. ' · <a href="' . esc_url( self::url( $o ) ) . '" hreflang="' . esc_attr( $o ) . '" lang="' . esc_attr( $o ) . '">' . self::t( 'other', $l ) . '</a></nav><p class="bol-lead">' . self::t( 'lead', $l ) . '</p>';
		$r = self::json( 'library/_agent/eval/report.json' );
		$h .= '<h2>' . self::t( 'search', $l ) . '</h2>';
		if ( isset( $r['bol_search'] ) ) {
			$h .= '<p class="bol-meta">' . esc_html( ( isset( $r['library'], $r['release'], $r['search_version'] ) ? $r['library'] . ' ' . $r['release'] . ' · ' . $r['search_version'] : '' ) ) . '</p><div class="bol-scroll"><table class="bol-table"><thead><tr><th>' . self::t( 'set', $l ) . '</th><th>' . self::t( 'n', $l ) . '</th><th>' . self::t( 'at1', $l ) . '</th><th>' . self::t( 'at5', $l ) . '</th></tr></thead><tbody>';
			foreach ( array( 'independent' => isset( $r['independent'] ) ? $r['independent'] : null, 'holdout' => isset( $r['holdout'] ) ? $r['holdout'] : null, 'dev' => $r ) as $k => $x ) {
				if ( ! isset( $x['bol_search'], $x['counts']['positive'] ) ) continue;
				$h .= '<tr><th scope="row">' . self::t( $k, $l ) . '</th><td>' . (int) $x['counts']['positive'] . '</td><td>' . self::pct( $x['bol_search']['hit_at_1'] ) . '</td><td>' . self::pct( $x['bol_search']['hit_at_5'] ) . '</td></tr>';
			}
			$h .= '</tbody></table></div>';
		} else $h .= '<p class="bol-unk">' . self::t( 'none', $l ) . '</p>';
		$s = TOL_Impact_Page::summary(); $h .= '<h2>' . self::t( 'proof', $l ) . '</h2>';
		$m = $s && isset( $s['libraries']['open-silk'] ) ? TOL_Impact_Page::matrix( 'open-silk', $s['libraries']['open-silk']['latest'] ) : null;
		$h .= $m ? '<p><strong>' . (int) $m['totals']['claims'][0] . ' / ' . (int) $m['totals']['claims'][1] . '</strong> ' . self::t( 'claims', $l ) . ' · <strong>' . (int) $m['totals']['gates'][0] . ' / ' . (int) $m['totals']['gates'][1] . '</strong> ' . self::t( 'gates', $l ) . ' · <a href="' . esc_url( TOL_Impact_Page::url( $l ) ) . '">' . esc_html( TOL_Impact::t( 'title', $l ) ) . '</a></p>' : '<p class="bol-unk">' . self::t( 'none', $l ) . '</p>';
		$b = self::json( 'library/_impact/silkbench.json' ); $h .= '<h2>' . self::t( 'bench', $l ) . '</h2>';
		if ( isset( $b['results'], $b['needed_passing_runs'], $b['source_sha'] ) && is_array( $b['results'] ) && preg_match( '/^[0-9a-f]{40}$/D', (string) $b['source_sha'] ) ) {
			$h .= '<p class="bol-meta">' . self::t( 'rule', $l ) . ' ' . (int) $b['needed_passing_runs'] . '</p><div class="bol-scroll"><table class="bol-table"><thead><tr>';
			foreach ( array( 'task', 'arm', 'runs', 'tokens', 'cost' ) as $k ) $h .= '<th>' . self::t( $k, $l ) . '</th>';
			$h .= '</tr></thead><tbody>';
			foreach ( array_slice( $b['results'], 0, 100 ) as $x ) {
				if ( ! is_array( $x ) || ! isset( $x['task'], $x['arm'], $x['runs'], $x['passed'] ) ) continue;
				$h .= '<tr><td>' . esc_html( (string) $x['task'] ) . '</td><td>' . esc_html( (string) $x['arm'] ) . '</td><td>' . (int) $x['passed'] . ' / ' . (int) $x['runs'] . '</td>'
					. ( isset( $x['median_tokens'], $x['median_usd'] ) ? '<td>' . esc_html( number_format( (float) $x['median_tokens'] ) ) . '</td><td>' . esc_html( number_format( (float) $x['median_usd'], 3 ) ) . '</td>' : '<td colspan="2" class="bol-unk">' . self::t( 'few', $l ) . '</td>' ) . '</tr>';
			}
			$h .= '</tbody></table></div><p><a href="' . esc_url( 'https://github.com/hoanganh8389/opensilk-benchmarks/tree/' . $b['source_sha'] . '/results' ) . '" rel="noopener">' . self::t( 'raw', $l ) . '</a></p>';
		} else $h .= '<p class="bol-unk">' . self::t( 'none', $l ) . '</p>';
		return $h . '</div>';
	}
}
