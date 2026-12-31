<?php
/**
 * [2026-12-11 05:55 PM Johnny Chu - Chu Hoàng Anh] LCL-C04 — trang cộng đồng [tracking_open_library] ở /tracking-open-library/ (PHASE-005 · 32 §4–§5, §8):
 * [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — mọi regex neo "$" thêm cờ D: PCRE cho "$" khớp trước "\n" cuối, RegExp của JS thì không ⇒ trước đây PHP nhận "abc\n" mà Node từ chối (lệch bộ kiểm, lọt giá trị có xuống dòng).
 *   độ tươi (lần đồng bộ thành công cuối, thế hệ, chữ ký, độ trễ hàng đợi, STALE) · tab Hôm nay / 7 ngày / 30 ngày / Tất cả (ngày theo BOL_DISPLAY_TZ)
 *   · lọc repo / loại / chỉ đã xác minh · bộ đếm · dòng hoạt động có link nguồn · xếp hạng theo hạng mục (bol_rank@1, không điểm tổng hợp)
 *   · sức khoẻ thư viện · "chưa đo" cho số đo chưa có nguồn. Render phía máy chủ, mọi chữ qua esc_*; không trang SEO cho từng sự kiện.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Community {
	const PER_PAGE = 30;
	const LABELS = array(
		'pr.opened' => 'PR mở', 'pr.updated' => 'PR cập nhật', 'pr.reviewed' => 'review', 'pr.merged' => 'PR merge', 'pr.closed_unmerged' => 'PR đóng không merge',
		'asset.created' => 'tài sản mới', 'asset.changed' => 'tài sản đổi', 'asset.fixed' => 'sửa lỗi', 'asset.optimized' => 'tối ưu', 'asset.deprecated' => 'ngừng dùng',
		'asset.removed' => 'gỡ bỏ', 'asset.reused' => 'dùng lại', 'asset.verified' => 'kiểm đạt', 'asset.verification_failed' => 'kiểm không đạt',
		'release.published' => 'phát hành', 'discussion.created' => 'thảo luận', 'discussion.updated' => 'thảo luận sửa', 'discussion.removed' => 'thảo luận gỡ',
		'sync.failed' => 'đồng bộ lỗi', 'sync.recovered' => 'đồng bộ hồi phục',
	);
	const COUNTERS = array(
		'prs_opened' => 'PR mở', 'prs_merged_verified' => 'PR merge đã xác minh', 'prs_merged_pending' => 'PR merge chờ xác minh', 'prs_closed_unmerged' => 'PR đóng không merge',
		'reviews' => 'Lượt review', 'releases' => 'Bản phát hành', 'assets_created' => 'Tài sản mới', 'assets_changed' => 'Tài sản đổi', 'assets_retired' => 'Ngừng / gỡ',
		'fixed_verified' => 'Sửa lỗi đã xác minh', 'optimized_verified' => 'Tối ưu đã xác minh', 'reuse_new_verified' => 'Cạnh dùng lại mới (xác minh)',
		'reuse_new_observed' => 'Cạnh dùng lại mới (chỉ quan sát)', 'active_repos' => 'Repo hoạt động', 'active_contributors' => 'Người đóng góp hoạt động',
	);
	const NOT_MEASURED_LABELS = array( 'runtime_calls' => 'lượt gọi runtime', 'agent_lookups' => 'lượt agent tra / dùng lại', 'domain_contributors' => 'người góp nghiệp vụ',
		'docs_contributors' => 'người viết tài liệu', 'test_contributors' => 'người viết test', 'asset_contributors' => 'người đóng góp theo tài sản' );

	public static function register() { add_shortcode( 'tracking_open_library', array( __CLASS__, 'shortcode' ) ); }

	// ── link nguồn: dựng từ kiểu + giá trị đã kiểm khuôn, không bao giờ lấy URL từ dữ liệu ──
	public static function source_url( $e ) {
		$gh = 'https://github.com/'; $ref = $e->source_ref; $v = (string) $ref->value;
		if ( in_array( $ref->type, array( 'pr', 'review' ), true ) && preg_match( '~^([A-Za-z0-9-]+/[A-Za-z0-9._-]+)#([0-9]{1,9})(?:/([0-9]{1,15}))?$~D', $v, $m ) ) {
			return $gh . $m[1] . '/pull/' . $m[2] . ( isset( $m[3] ) && '' !== $m[3] ? '#pullrequestreview-' . $m[3] : '' );
		}
		if ( is_string( $e->source_sha ) && preg_match( '/^[0-9a-f]{40}$/D', $e->source_sha ) ) return $gh . $e->repo_slug . '/commit/' . $e->source_sha;
		return $gh . $e->repo_slug;
	}

	public static function person_url( $id ) {
		return preg_match( '/^gh:([0-9]{1,12})$/D', $id, $m ) ? home_url( '/' . TOL_Projection::BASE . '/contributors/' . $m[1] . '/' ) : '';
	}

	/** [2026-12-11 07:32 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — người đã nhận hồ sơ (R-LA-23): hiện @handle + huy hiệu; KHÔNG đổi thứ hạng (R-LA-24). */
	public static function person_link( $id ) {
		$u = self::person_url( $id );
		$cl = class_exists( 'TOL_OAuth' ) ? TOL_OAuth::claim( $id ) : null;
		$t = $cl ? '@' . $cl['login'] : '#' . substr( $id, 3 );
		$badge = $cl ? ' <span class="bol-ok" title="đã nhận hồ sơ qua GitHub — không ảnh hưởng thứ hạng">✓</span>' : '';
		return ( $u ? '<a href="' . esc_url( $u ) . '">' . esc_html( $t ) . '</a>' : esc_html( $id ) ) . $badge;
	}

	/** [2026-12-11 07:32 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — số đếm runtime tự nguyện (library/_runtime/summary.json, bol_runtime@1). null = chưa có / sai khuôn. */
	public static function runtime() {
		static $s = false;
		if ( false === $s ) $s = TOL_Runtime::parse( TOL_Store::file( 'library/_runtime/summary.json' ) );
		return $s;
	}

	/** [2026-12-11 07:32 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — thông báo kết quả nhận hồ sơ: chỉ chữ cố định theo mã, không phản chiếu đầu vào. */
	public static function claim_notice() {
		$k = isset( $_GET['tol_claim'] ) && is_string( $_GET['tol_claim'] ) ? $_GET['tol_claim'] : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return isset( TOL_OAuth::RESULTS[ $k ] ) ? '<p class="bol-fresh">' . esc_html( TOL_OAuth::RESULTS[ $k ] ) . '</p>' : '';
	}

	public static function asset_link( $id ) {
		$s = TOL_Catalog::get( $id );
		$code = '<code>' . esc_html( $id ) . '</code>';
		return $s ? '<a href="' . esc_url( TOL_Projection::asset_url( $s['library'], $id ) ) . '">' . $code . '</a>' : $code;
	}

	public static function when( $iso ) {
		$d = new DateTime( $iso, new DateTimeZone( 'UTC' ) ); $d->setTimezone( new DateTimeZone( TOL_Config::display_tz() ) );
		return $d->format( 'Y-m-d H:i' );
	}

	/** Một dòng sự kiện (chỉ chữ thuần đã qua R-LA-6, mọi thứ thoát). */
	public static function event_row( $e, $names ) {
		$lib = array_search( $e->repo_slug, $names, true );
		$state = 'verified' === $e->verification_state ? '<span class="bol-ok">đã xác minh</span>' : ( 'pending' === $e->verification_state ? '<span class="bol-unk">chờ xác minh</span>' : ( 'unverified' === $e->verification_state ? '<span class="bol-unk">chưa xác minh</span>' : '' ) );
		$h = '<tr><td>' . esc_html( self::when( $e->occurred_at ) ) . '</td><td>' . esc_html( isset( self::LABELS[ $e->event_type ] ) ? self::LABELS[ $e->event_type ] : $e->event_type ) . ' ' . $state . '</td><td>'
			. ( $lib ? '<a href="' . esc_url( home_url( '/' . TOL_Projection::BASE . '/' . $lib . '/' ) ) . '">' . esc_html( $lib ) . '</a>' : esc_html( $e->repo_slug ) ) . '</td><td>';
		$bits = array();
		if ( $e->pr_number ) $bits[] = 'PR #' . (int) $e->pr_number;
		if ( $e->release ) $bits[] = esc_html( $e->release );
		foreach ( array_slice( $e->asset_ids, 0, 3 ) as $id ) $bits[] = self::asset_link( $id );
		if ( count( $e->asset_ids ) > 3 ) $bits[] = '+' . ( count( $e->asset_ids ) - 3 );
		if ( self::show_summary( $e ) ) $bits[] = esc_html( $e->summary );
		$people = array(); foreach ( $e->public_actor_ids as $a ) $people[] = self::person_link( $a->id ) . ' <small>' . esc_html( $a->role ) . '</small>';
		if ( $people ) $bits[] = implode( ', ', $people );
		return $h . implode( ' · ', $bits ) . '</td><td><a href="' . esc_url( self::source_url( $e ) ) . '" rel="nofollow noopener">nguồn</a></td></tr>';
	}

	/**
	 * [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — tiêu đề (summary) chỉ hiện cho sự kiện đã xác minh hoặc PR đã merge; PR mở / review / đóng không merge
	 * (ai trên GitHub cũng tạo được) không đưa chữ của người lạ lên trang. Dữ liệu vẫn ở sổ, chỉ ẩn khi hiển thị.
	 */
	public static function show_summary( $e ) {
		return property_exists( $e, 'summary' ) && is_string( $e->summary ) && ( 'verified' === $e->verification_state || 'pr.merged' === $e->event_type );
	}

	/** Thanh độ tươi: hiện công khai lần thành công cuối, thế hệ, chữ ký, độ trễ hàng đợi; quá BOL_STALE_AFTER ⇒ STALE. */
	public static function freshness() {
		$a = TOL_Store::active(); $ok = (int) get_option( 'tol_last_success', 0 ); $lag = TOL_Store::queue_lag();
		if ( ! TOL_Private::can() ) return $a && $ok ? '<p class="bol-meta">Cập nhật lần cuối: ' . esc_html( wp_date( 'd/m/Y H:i', $ok, new DateTimeZone( TOL_Config::display_tz() ) ) ) . '</p>' : ''; // [2026-12-31 02:23 PM Johnny Chu - Chu Hoàng Anh] CONG-KHAI — khách không cần thế hệ, chữ ký, hàng đợi.
		if ( ! $a ) return '<p class="bol-fresh bol-stale">Chưa đồng bộ lần nào — chưa có dữ liệu (không phải 0).</p>';
		$stale = ! $ok || ( time() - $ok ) > TOL_Config::stale_after();
		$sig = 'VERIFIED' === $a->signature_state ? 'đã ký, đã kiểm' : 'chưa ký — chỉ kiểm nguyên vẹn';
		return '<p class="bol-fresh' . ( $stale ? ' bol-stale' : '' ) . '">' . ( $stale ? '<strong>STALE</strong> · ' : '' ) . 'Đồng bộ thành công lần cuối: ' . esc_html( $ok ? wp_date( 'Y-m-d H:i', $ok, new DateTimeZone( TOL_Config::display_tz() ) ) : '—' )
			. ' · thế hệ ' . (int) $a->generation . ' @ <code>' . esc_html( substr( $a->source_sha, 0, 8 ) ) . '</code> (' . esc_html( $sig ) . ')'
			. ' · hàng đợi webhook: ' . ( null === $lag ? 'trống' : esc_html( 'chờ lâu nhất ' . human_time_diff( time() - $lag, time() ) ) ) . '</p>';
	}

	/**
	 * Số đo. [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — rà bảo mật: đệm KHÔNG chứa feed (feed lấy lại từ tập live tính sẵn, rẻ);
	 * khoá = băm projection + NGÀY địa phương + tham số (cửa sổ tính theo ngày ⇒ cùng ngày cùng kết quả) — số khoá có giới hạn,
	 * không còn một khoá mới mỗi 5 phút. Đệm sống tới hết ngày hoặc tới khi sổ đổi (băm đổi ⇒ khoá đổi).
	 */
	public static function metrics( $args ) {
		$proj = get_option( 'tol_projection' ); $tz = TOL_Config::display_tz();
		$o = array_merge( array( 'now' => time(), 'tz' => $tz, 'window' => '7d', 'repo' => '', 'kind' => '', 'verified' => false, 'limit' => 10 ), $args );
		$day = TOL_Metrics::day( gmdate( 'Y-m-d\TH:i:s\Z', $o['now'] ), $tz );
		$k = $o; unset( $k['now'] );
		$key = 'tol_m_' . md5( wp_json_encode( array( $proj ? $proj['hash'] : '', $day, $k ) ) );
		$live = TOL_Store::live_events();
		$hit = get_transient( $key );
		if ( is_array( $hit ) && isset( $hit['counters'] ) ) { $hit['feed'] = TOL_Metrics::feed( $live, $o ); return $hit; }
		$o['roles'] = TOL_Catalog::roles();
		$m = TOL_Metrics::compute( $live, $o );
		$keep = $m; unset( $keep['feed'] );
		set_transient( $key, $keep, DAY_IN_SECONDS );
		return $m;
	}

	private static function arg( $k, $re, $def = '' ) {
		$v = isset( $_GET[ $k ] ) && is_string( $_GET[ $k ] ) ? wp_unslash( $_GET[ $k ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- chỉ đọc, lọc theo mẫu; [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — mảng ⇒ bỏ (không ép kiểu "Array")
		return preg_match( $re, $v ) ? $v : $def;
	}

	private static function board( $title, $head, $rows, $empty ) {
		$h = '<div class="bol-board"><h3>' . esc_html( $title ) . '</h3>';
		if ( ! $rows ) return $h . '<p class="bol-unk">' . esc_html( $empty ) . '</p></div>';
		$h .= '<table class="bol-table"><thead><tr><th>#</th>'; foreach ( $head as $x ) $h .= '<th>' . esc_html( $x ) . '</th>'; $h .= '</tr></thead><tbody>';
		foreach ( $rows as $i => $cells ) $h .= '<tr><td>' . ( $i + 1 ) . '</td><td>' . implode( '</td><td>', $cells ) . '</td></tr>';
		return $h . '</tbody></table></div>';
	}

	public static function shortcode() {
		if ( ! TOL_Store::active() ) return TOL_Library_Shortcode::css() . self::css() . self::freshness();
		$names = TOL_Catalog::repos();
		$win  = self::arg( 'tol_window', '/^(today|7d|30d|all)$/D', '7d' );
		$lib  = self::arg( 'tol_repo', '/^[a-z][a-z0-9-]{1,49}$/D' );
		$kind = self::arg( 'tol_kind', '/^(pr|asset|release|reuse)$/D' );
		$ver  = '1' === self::arg( 'tol_verified', '/^1$/D' );
		$page = max( 1, (int) self::arg( 'tol_page', '/^[0-9]{1,4}$/D', '1' ) );
		$repo = $lib && isset( $names[ $lib ] ) ? $names[ $lib ] : '';
		$m = self::metrics( array( 'window' => $win, 'repo' => $repo, 'kind' => $kind, 'verified' => $ver ) );
		$url = get_permalink() ?: home_url( '/' . TOL_Projection::BASE . '/' );
		if ( ! TOL_Private::can() ) return self::guest( $win, $url ); // [2026-12-31 02:23 PM Johnny Chu - Chu Hoàng Anh] CONG-KHAI — khách xem bản gọn, không có dòng sự kiện và mã việc.
		$h = TOL_Library_Shortcode::css() . self::css() . '<div class="bol">' . self::claim_notice() . self::freshness();
		// tab cửa sổ
		$tabs = array( 'today' => 'Hôm nay', '7d' => '7 ngày', '30d' => '30 ngày', 'all' => 'Tất cả' ); $t = array();
		foreach ( $tabs as $k => $label ) $t[] = $k === $win ? '<strong>' . esc_html( $label ) . '</strong>' : '<a href="' . esc_url( add_query_arg( array( 'tol_window' => $k, 'tol_page' => false ), $url ) ) . '">' . esc_html( $label ) . '</a>';
		$h .= '<p class="bol-tabs">' . implode( ' · ', $t ) . '</p>';
		$h .= '<form class="bol-filter" method="get"><input type="hidden" name="tol_window" value="' . esc_attr( $win ) . '"><select name="tol_repo"><option value="">Mọi repo</option>';
		foreach ( array_keys( $names ) as $n ) $h .= '<option' . selected( $lib, $n, false ) . ' value="' . esc_attr( $n ) . '">' . esc_html( $n ) . '</option>';
		$h .= '</select> <select name="tol_kind"><option value="">Mọi loại</option>';
		foreach ( array( 'pr' => 'PR', 'asset' => 'Tài sản', 'release' => 'Phát hành', 'reuse' => 'Dùng lại' ) as $k => $label ) $h .= '<option' . selected( $kind, $k, false ) . ' value="' . esc_attr( $k ) . '">' . esc_html( $label ) . '</option>';
		$h .= '</select> <label><input type="checkbox" name="tol_verified" value="1"' . checked( $ver, true, false ) . '> chỉ đã xác minh</label> <button type="submit">Lọc</button></form>';
		$range = $m['range'] ? esc_html( $m['range'][0] . ' → ' . $m['range'][1] ) : 'toàn bộ sổ';
		$h .= '<p class="bol-meta">Khoảng: ' . $range . ' (' . esc_html( $m['tz'] ) . ')' . ( $repo ? ' · repo ' . esc_html( $lib ) : '' ) . '</p>';
		// bộ đếm
		$h .= '<div class="bol-counters">';
		foreach ( self::COUNTERS as $k => $label ) $h .= '<div><span class="bol-n">' . (int) $m['counters'][ $k ] . '</span><span class="bol-l">' . esc_html( $label ) . '</span></div>';
		// [2026-12-11 07:32 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — lượt gọi runtime: có tệp tự khai ⇒ hiện số (kèm nhãn tự khai), không ⇒ vẫn "chưa đo"
		$rt = TOL_Runtime::board( self::runtime(), array( 'now' => time(), 'tz' => $m['tz'], 'window' => $win, 'repo' => $repo, 'limit' => 10 ) );
		if ( $rt['measured'] ) $h .= '<div><span class="bol-n">' . (int) $rt['calls'] . '</span><span class="bol-l">' . esc_html( 'Lượt gọi runtime (tự khai, ' . (int) $rt['consumers'] . ' repo báo)' ) . '</span></div>';
		$nm = array(); foreach ( $m['not_measured'] as $k ) { if ( 'runtime_calls' === $k && $rt['measured'] ) continue; $nm[] = isset( self::NOT_MEASURED_LABELS[ $k ] ) ? self::NOT_MEASURED_LABELS[ $k ] : $k; }
		$h .= '</div><p class="bol-meta">Chưa đo (không phải 0): ' . esc_html( implode( ', ', $nm ) ) . '.</p>';
		// xếp hạng theo hạng mục
		$rows = array(); foreach ( $m['reused'] as $r ) $rows[] = array( self::asset_link( $r['id'] ), (int) $r['repos'], (int) $r['events'], esc_html( implode( ', ', array_map( function ( $s ) use ( $names ) { $k = array_search( $s, $names, true ); return $k ? $k : $s; }, $r['consumers'] ) ) ) );
		$h .= '<div class="bol-boards">' . self::board( 'Dùng lại nhiều nhất', array( 'Tài sản', 'Repo dùng (xác minh)', 'Sự kiện dùng lại', 'Repo' ), $rows, 'Chưa có cạnh dùng lại đã xác minh.' );
		if ( null !== $m['rising'] ) {
			$rows = array(); foreach ( $m['rising'] as $r ) $rows[] = array( self::asset_link( $r['id'] ), (int) $r['new'], sprintf( '%+d', $r['delta'] ) );
			$h .= self::board( 'Đang lên', array( 'Tài sản', 'Cạnh mới', 'So kỳ trước' ), $rows, 'Không có cạnh dùng lại mới đã xác minh trong khoảng này.' );
		}
		foreach ( array( 'fixed' => 'Sửa lỗi nhiều nhất', 'optimized' => 'Tối ưu nhiều nhất' ) as $k => $title ) {
			$rows = array(); foreach ( $m['improved'][ $k ] as $r ) $rows[] = array( self::asset_link( $r['id'] ), (int) $r['count'] );
			$h .= self::board( $title, array( 'Tài sản', 'Lần (đã xác minh)' ), $rows, 'Chưa có sự kiện đã xác minh (chỉ gắn khi có regression / benchmark được kiểm).' );
		}
		if ( $rt['measured'] ) { // [2026-12-11 07:32 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — bảng riêng bol_runtime@1, không trộn với bol_rank@1
			$rows = array(); foreach ( $rt['top'] as $r ) $rows[] = array( self::asset_link( $r['id'] ), (int) $r['calls'], (int) $r['consumers'] );
			$h .= self::board( 'Gọi nhiều nhất (runtime tự khai)', array( 'Tài sản', 'Lượt gọi', 'Repo báo' ), $rows, 'Không có lượt gọi production trong khoảng này.' );
			$cv = array(); foreach ( $rt['coverage'] as $c ) $cv[] = $c['consumer'] . ': ' . $c['reporting'] . ( null === $c['total'] ? '' : '/' . $c['total'] ) . ' bản cài' . ( 'sampled' === $c['method'] ? ', lấy mẫu ' . round( 100 * $c['rate'] ) . ' % (không nhân lên)' : '' );
			$oe = array(); foreach ( $rt['other_env'] as $env => $n ) $oe[] = $env . ' ' . (int) $n;
			$h .= '<p class="bol-meta">' . esc_html( 'Runtime: số app tự khai, không xác minh, không ước toàn cục. Độ phủ — ' . ( $cv ? implode( '; ', $cv ) : 'không có' ) . '.' . ( $oe ? ' Môi trường khác (không xếp hạng): ' . implode( ', ', $oe ) . '.' : '' ) ) . '</p>';
		}
		$rows = array(); foreach ( $m['contributors']['author'] as $r ) $rows[] = array( self::person_link( $r['id'] ), (int) $r['verified'], (int) $r['pending'] );
		$h .= self::board( 'Tác giả PR đã merge', array( 'Người', 'PR xác minh', 'PR chờ xác minh' ), $rows, 'Chưa có PR merge có tác giả trong khoảng này.' );
		$rows = array(); foreach ( $m['contributors']['reviewer'] as $r ) $rows[] = array( self::person_link( $r['id'] ), (int) $r['prs'] );
		$h .= self::board( 'Người review', array( 'Người', 'PR đã review' ), $rows, 'Chưa có review trong khoảng này.' );
		$rows = array(); foreach ( $m['roles'] as $r ) $rows[] = array( 'UNKNOWN' === $r['id'] ? '<em class="bol-unk">chưa khai vai</em>' : esc_html( $r['id'] ), (int) $r['edges'] );
		$h .= self::board( 'Dùng lại theo vai chính', array( 'Vai', 'Cạnh xác minh' ), $rows, 'Chưa có.' ) . '</div>';
		// dòng hoạt động
		$feed = $m['feed']; $pages = max( 1, (int) ceil( count( $feed ) / self::PER_PAGE ) ); $page = min( $page, $pages );
		$h .= '<h3>Hoạt động</h3><p class="bol-meta">' . count( $feed ) . ' sự kiện</p>';
		if ( $feed ) {
			$h .= '<table class="bol-table"><thead><tr><th>Lúc</th><th>Loại</th><th>Thư viện</th><th>Chi tiết</th><th></th></tr></thead><tbody>';
			foreach ( array_slice( $feed, ( $page - 1 ) * self::PER_PAGE, self::PER_PAGE ) as $e ) $h .= self::event_row( $e, $names );
			$h .= '</tbody></table>';
			if ( $pages > 1 ) { $h .= '<p class="bol-pages">'; for ( $i = 1; $i <= $pages; $i++ ) $h .= $i === $page ? '<strong>' . $i . '</strong> ' : '<a href="' . esc_url( add_query_arg( 'tol_page', $i, $url ) ) . '">' . $i . '</a> '; $h .= '</p>'; }
		}
		// sức khoẻ thư viện
		$h .= '<h3>Sức khoẻ thư viện</h3><table class="bol-table"><thead><tr><th>Thư viện</th><th>Bản mới nhất</th><th>Symbol công khai</th><th>Có mô tả</th><th>Có vai</th></tr></thead><tbody>';
		foreach ( array_keys( $names ) as $n ) {
			$cv = TOL_Catalog::coverage( $n );
			$h .= '<tr><td><a href="' . esc_url( home_url( '/' . TOL_Projection::BASE . '/' . $n . '/' ) ) . '">' . esc_html( $n ) . '</a></td>';
			$h .= $cv ? '<td>' . esc_html( $cv['release'] ) . '</td><td>' . (int) $cv['counts']['symbols'] . '</td><td>' . esc_html( TOL_Library_Shortcode::pct( (int) $cv['counts']['with_summary'], (int) $cv['counts']['symbols'] ) ) . '</td><td>' . esc_html( TOL_Library_Shortcode::pct( (int) $cv['counts']['with_role'], (int) $cv['counts']['symbols'] ) ) . '</td>'
				: '<td colspan="4" class="bol-unk">chưa xuất bản API (chưa đo, không phải 0)</td>';
			$h .= '</tr>';
		}
		$h .= '</tbody></table>';
		return $h . '<p class="bol-meta">Xếp hạng ' . esc_html( $m['version'] ) . ': mỗi bảng một số đo, không điểm tổng hợp; hoà ⇒ theo mã tăng dần; không tính commit / LOC / star / số function tạo mới; người merge không được tính là tác giả. '
			. '<a href="https://github.com/hoanganh8389/tracking-open-library/blob/main/docs/ranking.md" rel="noopener">Thuật toán, mẫu số, loại trừ</a>. Dữ liệu ở <a href="' . esc_url( TOL_Library_Shortcode::page_url() ) . '">tra API</a> là API công khai theo bản phát hành.</p></div>';
	}

	/** Bản cho khách: số tổng và người đóng góp. Dòng sự kiện, bảng tài sản, độ phủ và trạng thái đồng bộ là thông tin nội bộ. */
	private static function guest( $win, $url ) { // [2026-12-31 02:23 PM Johnny Chu - Chu Hoàng Anh] CONG-KHAI
		$m = self::metrics( array( 'window' => $win ) );
		$t = array(); foreach ( array( 'today' => 'Hôm nay', '7d' => '7 ngày', '30d' => '30 ngày', 'all' => 'Tất cả' ) as $k => $label ) $t[] = $k === $win ? '<strong>' . esc_html( $label ) . '</strong>' : '<a href="' . esc_url( add_query_arg( array( 'tol_window' => $k ), $url ) ) . '">' . esc_html( $label ) . '</a>';
		$c = $m['counters']; $so = array( 'Thay đổi đã đưa vào mã nguồn' => $c['prs_merged_verified'] + $c['prs_merged_pending'], 'Bản phát hành' => $c['releases'], 'Người đóng góp' => $c['active_contributors'], 'Repo có thay đổi' => $c['active_repos'] );
		$h = TOL_Library_Shortcode::css() . self::css() . '<div class="bol">' . self::claim_notice() . self::freshness() . '<p class="bol-tabs">' . implode( ' · ', $t ) . '</p><div class="bol-counters">';
		foreach ( $so as $label => $n ) $h .= '<div><span class="bol-n">' . (int) $n . '</span><span class="bol-l">' . esc_html( $label ) . '</span></div>';
		$rows = array(); foreach ( $m['contributors']['author'] as $r ) $rows[] = array( self::person_card( $r['id'] ), (int) $r['verified'] + (int) $r['pending'] );
		$h .= '</div><div class="bol-boards">' . self::board( 'Người viết mã', array( 'Người', 'Đóng góp' ), $rows, 'Không có đóng góp mới trong khoảng này.' );
		$rows = array(); foreach ( $m['contributors']['reviewer'] as $r ) $rows[] = array( self::person_card( $r['id'] ), (int) $r['prs'] );
		$h .= self::board( 'Người rà soát', array( 'Người', 'Lượt rà' ), $rows, 'Không có lượt rà mới trong khoảng này.' ) . '</div>';
		return $h . '<p class="bol-meta">Muốn tham gia? <a href="https://github.com/hoanganh8389" rel="noopener">Xem các kho mã nguồn trên GitHub</a>.</p></div>';
	}

	/** Người đã nhận hồ sơ: ảnh và @tên. Người chưa nhận: chỉ mã số, như quy tắc R-LA-23. */
	private static function person_card( $id ) {
		$cl = class_exists( 'TOL_OAuth' ) ? TOL_OAuth::claim( $id ) : null;
		return ( $cl ? '<img src="' . esc_url( TOL_OAuth::avatar( $id ) ) . '" alt="" width="28" height="28" loading="lazy" referrerpolicy="no-referrer" style="vertical-align:middle;border-radius:50%"> ' : '' ) . self::person_link( $id );
	}

	public static function css() {
		return '<style>.bol-fresh{padding:6px 10px;background:#f0fdf4;border-left:3px solid #16a34a;font-size:14px}.bol-fresh.bol-stale{background:#fef2f2;border-color:#dc2626}'
			. '.bol-counters{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;margin:8px 0}.bol-counters div{border:1px solid #e5e7eb;border-radius:6px;padding:8px}'
			. '.bol-n{display:block;font-size:22px;font-weight:600}.bol-l{font-size:13px;color:#4b5563}.bol-boards{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:12px}'
			. '.bol-board h3{font-size:16px;margin:12px 0 4px}.bol-ok{color:#15803d;font-size:12px}.bol .bol-unk{font-size:inherit}'
			// [2026-12-11 11:31 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — trang cộng đồng vỡ trong khung đọc 760px: mở khung, ô lưới được co (min-width:0), bảng cuộn ngang, mã tài sản xuống dòng
			. '.wp-prose:has(.bol),.entry-content:has(.bol){max-width:none}.bol-boards{grid-template-columns:repeat(auto-fit,minmax(min(100%,520px),1fr))}.bol-board{min-width:0;overflow-x:auto}'
			. '.bol-board .bol-table{font-family:inherit}.bol-board .bol-table td code{word-break:break-all;white-space:normal}.bol-board .bol-table th{white-space:nowrap;font-family:inherit}</style>';
	}
}
