<?php
/**
 * [2026-12-11 05:19 PM Johnny Chu - Chu Hoàng Anh] LCL-C03 — chuyển shortcode [bizcity_open_library] từ bizcity-web (include/open-library, LCQ-07) vào plugin.
 * Khác bản cũ: đọc tệp của THẾ HỆ ĐÃ KIỂM (bol_files, sha256 khớp manifest) thay vì tải thẳng mạng mỗi lần xem; mỗi tài sản có
 * trang chuẩn /tracking-open-library/<library>/<asset>/ (Q-LCL-10: /developers/ = tra API, /tracking-open-library/ = cộng đồng, chung đường tài sản).
 * Đăng ký ở init ưu tiên 20 ⇒ thay bản của bizcity-web nếu cả hai cùng bật.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Library_Shortcode {
	const ROLES = array( 'FND', 'CTR', 'GRD', 'RNT', 'DAT', 'DOC', 'DOM', 'POL', 'FIN', 'INT', 'EVT', 'UIX', 'TRS', 'DEV', 'TST', 'ADP' );
	const PER_PAGE = 50;

	/** [2026-12-26 02:27 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-FRAME — trang của plugin (shortcode này nằm trên trang WordPress) dùng header / footer của open-hub thay header theme. */
	const FRAME_RE = '/\[(?:bizcity_open_library|open_ba|tracking_open_library)[\s\]\/]/';

	/** Thuần (test gọi thẳng): giữ quyết định của open-hub; thêm "có" khi nội dung trang có shortcode của plugin. */
	public static function frame_wanted( $want, $content ) {
		return $want || ( is_string( $content ) && 1 === preg_match( self::FRAME_RE, $content ) );
	}

	public static function register() {
		// [2026-12-26 02:27 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-FRAME — open-hub (bizcity.vn) chỉ đóng khung blog / Tài khoản; trang Open Library, Silk, Open BA, /tracking/ hiện header theme. Tắt: define( 'BOL_OPEN_HUB_FRAME', false ).
		add_filter( 'bizcity_open_hub_frame', function ( $want ) {
			if ( $want || ( defined( 'BOL_OPEN_HUB_FRAME' ) && ! BOL_OPEN_HUB_FRAME ) || ! is_page() ) return $want;
			$p = get_queried_object();
			return self::frame_wanted( false, $p instanceof WP_Post ? $p->post_content : '' );
		} );
		remove_shortcode( 'bizcity_open_library' );
		add_shortcode( 'bizcity_open_library', array( __CLASS__, 'shortcode' ) );
		add_action( 'save_post_page', function () { delete_transient( 'tol_libpage' ); } );
		add_filter( 'the_content', array( __CLASS__, 'unwrap' ), 99 ); // [2026-12-11 10:38 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — gỡ <code> / <p> trình soạn bọc quanh shortcode
	}

	/**
	 * [2026-12-11 10:38 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — trang soạn có thể bọc shortcode trong <p><code>…</code></p> (định dạng "mã" trong trình soạn):
	 * cả trang thành chữ đơn cách và có ô xám rỗng. Chỉ gỡ đúng thẻ nằm sát hai dấu mốc của plugin.
	 */
	public static function unwrap( $html ) {
		if ( ! is_string( $html ) || false === strpos( $html, '<!--bol:start-->' ) ) return $html;
		$html = preg_replace( '#(?:<p[^>]*>\s*)?(?:<code[^>]*>\s*)+(?=<!--bol:start-->)#', '', $html );
		return preg_replace( '#(?<=<!--bol:end-->)(?:\s*</code>)+(?:\s*</p>)?#', '', $html );
	}

	/** [2026-12-11 10:38 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — khung chung: dấu mốc + lớp bol-ref (mở rộng khung đọc hẹp của mẫu trang). */
	public static function wrap( $inner ) {
		return '<!--bol:start-->' . self::css() . '<div class="bol-ref">' . $inner . '</div><!--bol:end-->';
	}

	/**
	 * [2026-12-11 08:14 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — chủ đổi Q-LCL-10: trang tra API ở /open-library/ (bizcity.vn/developers/ giữ cho open-hub).
	 * Thứ tự: hằng BOL_LIBRARY_PATH (đường tương đối) ⇒ trang đã đăng có [bizcity_open_library] (đệm 1 giờ, xoá khi lưu trang) ⇒ /open-library/.
	 */
	public static function page_url() {
		if ( defined( 'BOL_LIBRARY_PATH' ) && is_string( BOL_LIBRARY_PATH ) && preg_match( '~^/[a-z0-9/_-]{0,100}$~D', BOL_LIBRARY_PATH ) ) return home_url( BOL_LIBRARY_PATH );
		$id = self::page_id();
		$u = $id ? get_permalink( (int) $id ) : '';
		return $u ? $u : home_url( '/open-library/' );
	}

	/** [2026-12-11 10:04 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — mã trang gốc tra cứu (0 = chưa có). BOL_LIBRARY_PATH ⇒ trang ở đường đó. */
	public static function page_id() {
		if ( defined( 'BOL_LIBRARY_PATH' ) && is_string( BOL_LIBRARY_PATH ) && preg_match( '~^/[a-z0-9/_-]{1,100}$~D', BOL_LIBRARY_PATH ) ) { $p = get_page_by_path( trim( BOL_LIBRARY_PATH, '/' ) ); return $p && 'publish' === $p->post_status ? (int) $p->ID : 0; }
		$id = get_transient( 'tol_libpage' );
		if ( false === $id ) {
			global $wpdb;
			$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE %s ORDER BY ID ASC LIMIT 1", '%' . $wpdb->esc_like( '[bizcity_open_library' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			set_transient( 'tol_libpage', $id, HOUR_IN_SECONDS );
		}
		return (int) $id;
	}

	/** Đường tương đối hợp lệ trong library/ (chặn ../, đường tuyệt đối, ký tự lạ). */
	public static function valid_rel( $rel ) {
		if ( ! is_string( $rel ) ) return false;
		// [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — biên nhận thay đổi tên "<từ>..<đến>.json": mẫu riêng (mỗi vế không bắt đầu bằng dấu chấm, không có "/") ⇒ không thể là "../"
		if ( preg_match( '#^[a-z][a-z0-9-]{1,49}/changes/[0-9A-Za-z+-][0-9A-Za-z.+-]{0,39}\.\.[0-9A-Za-z+-][0-9A-Za-z.+-]{0,39}\.json$#D', $rel ) ) return true; // D: "$" không khớp trước \n cuối
		return (bool) preg_match( '#^(index|[a-z][a-z0-9-]{1,49}/(changes/)?[A-Za-z0-9._+-]{1,130})\.json$#D', $rel ) && false === strpos( $rel, '..' );
	}

	public static function fetch( $rel ) {
		if ( ! self::valid_rel( $rel ) ) return null;
		$b = TOL_Store::file( 'library/' . $rel );
		$d = null === $b ? null : json_decode( $b, true );
		return is_array( $d ) ? $d : null;
	}

	public static function arg( $k, $pattern ) {
		$v = isset( $_GET[ $k ] ) && is_string( $_GET[ $k ] ) ? wp_unslash( $_GET[ $k ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- chỉ đọc, lọc theo mẫu; [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — mảng ⇒ bỏ
		return preg_match( $pattern, $v ) ? $v : '';
	}

	public static function pct( $n, $total ) { return $total ? round( 100 * $n / $total ) . ' %' : '—'; }

	/** Trang tài sản chuẩn có tồn tại không (chỉ tài sản đã có sự kiện trong sổ). _tol_key của bol_asset = "<repo_slug>#<gói>#<tên>". */
	private static function asset_link( $library, $id ) {
		static $have = null;
		if ( null === $have ) {
			$have = array();
			foreach ( get_posts( array( 'post_type' => 'bol_asset', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true ) ) as $pid ) {
				$k = (string) get_post_meta( $pid, '_tol_key', true );
				$have[ get_post_meta( $pid, '_tol_library', true ) . "\n" . substr( $k, strpos( $k, '#' ) + 1 ) ] = true;
			}
		}
		return isset( $have[ $library . "\n" . $id ] ) ? TOL_Projection::asset_url( $library, $id ) : null;
	}

	public static function render_index( $index, $url ) {
		if ( ! is_array( $index ) || empty( $index['repos'] ) ) return '<p class="bol-empty">Chưa có dữ liệu thư viện đã kiểm (chưa đồng bộ). Thử lại sau.</p>';
		$h = '<div class="bol' . ( TOL_Reference_Pages::is_en() ? ' no_translate' : '' ) . '"><p class="bol-lead">' . esc_html( TOL_Reference_Pages::tx( 'Tài sản mã công khai của hệ sinh thái Bizcity Open: hàm, kiểu, hằng mà ứng dụng của bạn dùng được — theo từng bản phát hành. Tra ở đây trước khi viết lại.', 'Public code assets of the Bizcity Open ecosystem: the functions, types and constants your application can use, per release. Look them up here before you write them again.' ) ) . '</p>';
		$h .= '<table class="bol-table"><thead><tr><th>Repo</th><th>' . esc_html( TOL_Reference_Pages::tx( 'Bản mới nhất', 'Latest version' ) ) . '</th><th>' . esc_html( TOL_Reference_Pages::tx( 'Symbol công khai', 'Public symbols' ) ) . '</th><th>' . esc_html( TOL_Reference_Pages::tx( 'Có mô tả', 'Documented' ) ) . '</th><th>' . esc_html( TOL_Reference_Pages::tx( 'Có vai trò', 'Has role' ) ) . '</th><th>' . esc_html( TOL_Reference_Pages::tx( 'Các bản', 'Versions' ) ) . '</th></tr></thead><tbody>';
		foreach ( $index['repos'] as $repo => $r ) {
			$rels = isset( $r['releases'] ) && is_array( $r['releases'] ) ? $r['releases'] : array();
			$last = end( $rels );
			$c    = $last && isset( $last['counts'] ) ? $last['counts'] : array( 'symbols' => 0, 'with_summary' => 0, 'with_role' => 0 );
			$links = array();
			foreach ( array_reverse( $rels ) as $x ) $links[] = '<a href="' . esc_url( add_query_arg( array( 'lib_repo' => $repo, 'lib_release' => $x['release'] ), $url ) ) . '">' . esc_html( $x['release'] ) . '</a>';
			$community = home_url( '/' . TOL_Projection::BASE . '/' . $repo . '/' );
			$h .= '<tr><td><strong>' . esc_html( $repo ) . '</strong> <a class="bol-meta" href="' . esc_url( $community ) . '">' . esc_html( TOL_Reference_Pages::tx( 'cộng đồng', 'community' ) ) . '</a></td><td>' . esc_html( isset( $r['latest'] ) ? (string) $r['latest'] : '—' ) . '</td><td>' . (int) $c['symbols'] . '</td><td>'
				. esc_html( self::pct( (int) $c['with_summary'], (int) $c['symbols'] ) ) . '</td><td>' . esc_html( self::pct( (int) $c['with_role'], (int) $c['symbols'] ) ) . '</td><td>' . implode( ' · ', $links ) . '</td></tr>';
		}
		return $h . '</tbody></table></div>';
	}

	public static function render_release( $inv, $changes, $url, $f ) {
		if ( ! is_array( $inv ) || ! isset( $inv['symbols'] ) ) return '<p class="bol-empty">Chưa có bản này trong dữ liệu đã kiểm.</p>';
		$back = remove_query_arg( array( 'lib_repo', 'lib_release', 'lib_pkg', 'lib_q', 'lib_role', 'lib_page' ), $url );
		$h  = '<div class="bol"><p><a href="' . esc_url( $back ) . '">← Mọi repo</a></p>';
		$h .= '<h2>' . esc_html( $inv['repo'] . ' ' . $inv['release'] ) . '</h2>';
		$h .= '<p class="bol-meta">Commit <code>' . esc_html( substr( (string) $inv['head_sha'], 0, 8 ) ) . '</code> · ' . (int) $inv['counts']['symbols'] . ' symbol công khai · có mô tả '
			. esc_html( self::pct( (int) $inv['counts']['with_summary'], (int) $inv['counts']['symbols'] ) ) . ' · có vai trò ' . esc_html( self::pct( (int) $inv['counts']['with_role'], (int) $inv['counts']['symbols'] ) ) . '</p>';
		if ( is_array( $changes ) && isset( $changes['counts'] ) ) {
			$parts = array();
			foreach ( $changes['counts'] as $k => $n ) $parts[] = esc_html( $k ) . ' ' . (int) $n;
			$h .= '<p class="bol-meta">So với ' . esc_html( (string) $changes['from']['release'] ) . ': ' . ( $parts ? implode( ' · ', $parts ) : 'API công khai không đổi' ) . '</p>';
		}
		$pkgs = array();
		foreach ( $inv['symbols'] as $s ) if ( ! empty( $s['package'] ) ) $pkgs[ $s['package'] ] = true;
		ksort( $pkgs );
		$h .= '<form class="bol-filter" method="get">';
		foreach ( array( 'lib_repo' => $inv['repo'], 'lib_release' => $inv['release'] ) as $k => $v ) $h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
		$h .= '<select name="lib_pkg"><option value="">Mọi gói</option>';
		foreach ( array_keys( $pkgs ) as $p ) $h .= '<option' . selected( $f['pkg'], $p, false ) . ' value="' . esc_attr( $p ) . '">' . esc_html( $p ) . '</option>';
		$h .= '</select> <select name="lib_role"><option value="">Mọi vai trò</option><option value="UNKNOWN"' . selected( $f['role'], 'UNKNOWN', false ) . '>Chưa khai</option>';
		foreach ( self::ROLES as $r ) $h .= '<option' . selected( $f['role'], $r, false ) . ' value="' . esc_attr( $r ) . '">' . esc_html( $r ) . '</option>';
		$h .= '</select> <input type="search" name="lib_q" value="' . esc_attr( $f['q'] ) . '" placeholder="Tìm tên, mô tả"> <button type="submit">Lọc</button></form>';
		$rows = array();
		foreach ( $inv['symbols'] as $s ) {
			if ( $f['pkg'] && ( ! isset( $s['package'] ) || $s['package'] !== $f['pkg'] ) ) continue;
			if ( $f['role'] && $s['role']['value'] !== $f['role'] ) continue;
			if ( $f['q'] && false === stripos( $s['name'] . ' ' . $s['summary']['value'], $f['q'] ) ) continue;
			$rows[] = $s;
		}
		$pages = max( 1, (int) ceil( count( $rows ) / self::PER_PAGE ) );
		$page  = min( $pages, max( 1, (int) $f['page'] ) );
		$h .= '<p class="bol-meta">' . count( $rows ) . ' kết quả</p><table class="bol-table"><thead><tr><th>Mã</th><th>Loại</th><th>Chữ ký</th><th>Mô tả</th><th>Vai trò</th></tr></thead><tbody>';
		foreach ( array_slice( $rows, ( $page - 1 ) * self::PER_PAGE, self::PER_PAGE ) as $s ) {
			$sum  = 'unknown' === $s['summary']['source'] ? '<em class="bol-unk">chưa có mô tả</em>' : esc_html( $s['summary']['value'] );
			$role = 'unknown' === $s['role']['source'] ? '<em class="bol-unk">chưa khai</em>' : esc_html( $s['role']['value'] . ( empty( $s['role']['secondary'] ) ? '' : ' +' . implode( ' ', $s['role']['secondary'] ) ) );
			$link = TOL_Reference::valid_kind( $s['kind'] ) && TOL_Reference::valid_name( $s['name'] ) ? TOL_Reference_Pages::url_symbol( $inv['repo'], $s['kind'], $s['name'], $inv['release'], isset( $s['package'] ) ? (string) $s['package'] : '' ) : self::asset_link( $inv['repo'], $s['id'] ); // [2026-12-11 10:04 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — mỗi dòng về trang symbol
			$idh  = '<code>' . esc_html( $s['id'] ) . '</code>';
			$h .= '<tr><td>' . ( $link ? '<a href="' . esc_url( $link ) . '">' . $idh . '</a>' : $idh ) . '</td><td>' . esc_html( $s['kind'] ) . '</td><td><code class="bol-sig">' . esc_html( $s['signature']['value'] ) . '</code></td><td>' . $sum . '</td><td>' . $role . '</td></tr>';
		}
		$h .= '</tbody></table>';
		if ( $pages > 1 ) {
			$h .= '<p class="bol-pages">';
			for ( $i = 1; $i <= $pages; $i++ ) $h .= $i === $page ? '<strong>' . $i . '</strong> ' : '<a href="' . esc_url( add_query_arg( 'lib_page', $i, $url ) ) . '">' . $i . '</a> ';
			$h .= '</p>';
		}
		return $h . '<p class="bol-meta">Dữ liệu: bizcity-platform <code>library/</code> (khuôn bizcity_symbol_inventory@1). "Chưa khai" = tác giả chưa ghi thẻ <code>@bizcity-role</code> — không đoán.</p></div>';
	}

	public static function css() {
		return '<style>.bol-table{width:100%;border-collapse:collapse;font-size:14px}.bol-table th,.bol-table td{border-bottom:1px solid #e5e7eb;padding:6px 8px;text-align:left;vertical-align:top}'
			. '.bol-table th{text-transform:none;letter-spacing:0}.bol-sig{font-size:12px;word-break:break-word}.bol-unk{color:#6b7280}.bol-meta{color:#4b5563;font-size:14px}'
			. '.bol-badge{display:inline-block;padding:1px 6px;border-radius:4px;background:#f3f4f6;font-size:12px}'
			. '.bol-filter{display:flex;gap:6px;flex-wrap:wrap;margin:8px 0}.bol-filter select,.bol-filter input{width:auto;margin:0}.bol-filter button{text-transform:none;letter-spacing:0;margin:0}'
			// [2026-12-22 08:29 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-UX — ô tìm kiếm giãn hết chiều ngang, nút cùng chiều cao
			. '.bol-filter.bol-search{flex-wrap:nowrap;align-items:stretch;gap:8px;margin:14px 0 18px}.bol-filter.bol-search input[type=search]{flex:1 1 auto;width:100%;min-width:0;box-sizing:border-box;padding:12px 16px;font-size:16px;line-height:1.3;border:1px solid #d1d5db;border-radius:8px}.bol-filter.bol-search input[type=search]:focus{outline:2px solid #b50916;outline-offset:0;border-color:#b50916}.bol-filter.bol-search button{flex:0 0 auto;padding:0 24px;border-radius:8px;font-size:16px;cursor:pointer;white-space:nowrap}'
			// [2026-12-11 10:04 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — trang Reference
			. '.bol-crumbs{font-size:14px;margin:0 0 8px}.bol-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px;margin:12px 0}.bol-card{border:1px solid #e5e7eb;border-radius:8px;padding:12px 16px}.bol-card ul{margin:8px 0 0 18px}'
			. '.bol-n2{color:#6b7280;font-size:12px}.bol-tabs a,.bol-tabs strong,.bol-tabs span{margin-right:12px}.bol-az a,.bol-az strong,.bol-az span{display:inline-block;min-width:1.4em;text-align:center}'
			. '.bol-code{background:#f6f8fa;border:1px solid #e5e7eb;border-radius:6px;padding:10px 12px;overflow:auto;white-space:pre-wrap;font-size:13px}.bol-inline{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:6px 16px}.bol-desc p{white-space:normal}'
			// [2026-12-11 10:38 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — mẫu trang có khung đọc hẹp (open-hub "Khung trống" 760px): trang thư viện dùng hết bề ngang khung ngoài
			. '.wp-prose:has(.bol-ref),.entry-content:has(.bol-ref){max-width:none}.bol-ref{width:100%}'
			. '.bol-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch}.bol-pkg{white-space:nowrap}.bol-pkg code{font-size:12px}.bol-ref .bol-table td:first-child{white-space:nowrap}'
			. '@media(max-width:640px){.bol-pkg{white-space:normal;word-break:break-all}.bol-ref .bol-table td:first-child{white-space:normal}}</style>';
	}

	public static function shortcode() {
		return self::wrap( self::inner() ); // [2026-12-11 10:38 PM Johnny Chu - Chu Hoàng Anh] LCL-REF
	}
	private static function inner() {
		if ( TOL_Silk_Page::lang() ) return TOL_Silk_Page::render(); // [2026-12-14 12:29 AM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — /open-library/silks/, /open-library/silk/…
		if ( TOL_Benchmark_Page::lang() ) return TOL_Benchmark_Page::render(); // [2026-12-13 12:46 AM Johnny Chu - Chu Hoàng Anh] LCL — /open-library/benchmark/
		if ( TOL_Agents_Page::lang() ) return TOL_Agents_Page::render(); // [2026-12-12 10:06 PM Johnny Chu - Chu Hoàng Anh] MAT-10e — /open-library/agents/
		if ( TOL_Repos_Page::lang() ) return TOL_Repos_Page::render(); // [2026-12-12 06:52 PM Johnny Chu - Chu Hoàng Anh] MAT-10e — /open-library/repos/
		if ( TOL_Impact_Page::lang() ) return TOL_Impact_Page::render(); // [2026-12-12 02:43 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — /open-library/impact/ (Q-LCL-27)
		if ( TOL_Reference_Pages::current() ) return TOL_Reference_Pages::render(); // [2026-12-11 10:04 PM Johnny Chu - Chu Hoàng Anh] LCL-REF
		$url     = get_permalink() ?: self::page_url();
		$repo    = TOL_Rules::canonical_library( self::arg( 'lib_repo', '/^[a-z][a-z0-9-]{1,49}$/D' ) ); // [2026-12-27 11:00 PM Johnny Chu - Chu Hoàng Anh] OBM-G4
		$release = self::arg( 'lib_release', '/^[A-Za-z0-9._+-]{1,60}$/D' );
		$index   = self::fetch( 'index.json' );
		if ( ! $repo || ! $release ) return ( TOL_Reference_Pages::libs() ? TOL_Reference_Pages::render_landing( self::render_index( $index, $url ) ) : self::render_index( $index, $url ) );
		$entry = null; // chỉ mở bản có trong mục lục (không dựng đường tuỳ ý)
		if ( isset( $index['repos'][ $repo ]['releases'] ) ) foreach ( $index['repos'][ $repo ]['releases'] as $x ) if ( $x['release'] === $release ) $entry = $x;
		if ( ! $entry ) return '<p class="bol-empty">Không có bản ' . esc_html( $repo . ' ' . $release ) . ' trong thư viện.</p>' . self::render_index( $index, $url );
		$inv     = self::fetch( $entry['file'] );
		$changes = ! empty( $entry['changes']['file'] ) ? self::fetch( $entry['changes']['file'] ) : null;
		$f = array(
			'pkg'  => self::arg( 'lib_pkg', '/^[@a-z0-9._\/-]{1,120}$/D' ),
			'role' => self::arg( 'lib_role', '/^(UNKNOWN|' . implode( '|', self::ROLES ) . ')$/D' ),
			'q'    => self::arg( 'lib_q', '/^[^<>"]{1,80}$/uD' ),
			'page' => self::arg( 'lib_page', '/^[0-9]{1,4}$/D' ),
		);
		return self::render_release( $inv, $changes, $url, $f );
	}
}
