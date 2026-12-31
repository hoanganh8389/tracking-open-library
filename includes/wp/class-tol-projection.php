<?php
/**
 * [2026-12-22 01:52 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA — tên hiển thị Open BA (tên cũ Open Library), chủ chốt 2026-12-22; slug, REST, shortcode, bảng, khoá giữ nguyên.
 * [2026-12-11 05:19 PM Johnny Chu - Chu Hoàng Anh] LCL-C03 — CPT là PROJECTION của sổ (ADR-0004): dựng lại từ replay bất cứ lúc nào, không phải nguồn sự thật.
 *   bol_library   /tracking-open-library/<library>/            một repo: PR, bản phát hành, tài sản, dùng lại
 *   bol_asset     /tracking-open-library/<library>/<asset>/    một tài sản (định danh gói#tên) — đường chuẩn dùng chung với /developers/ (Q-LCL-10)
 *   bol_release   (không có URL riêng) bản phát hành, hiện trong trang thư viện
 *   bol_contributor (đăng ký, chưa nạp — hồ sơ người đóng góp cần đồng ý riêng)
 * [2026-12-11 05:55 PM Johnny Chu - Chu Hoàng Anh] LCL-C04 — bol_asset cho cả tài sản ĐƯỢC DÙNG LẠI (chủ = thư viện có symbol trong danh mục); bol_contributor /tracking-open-library/contributors/<số>/
 *   (mã GitHub số, không handle / email — hồ sơ có handle cần OAuth, LCL-C07); bình luận có kiểm duyệt trên bol_asset / bol_library (TOL_Moderation).
 * Không hiện trên REST (show_in_rest false), không có màn sửa (show_ui false); bài vắng mặt trong projection mới ⇒ chuyển nháp, KHÔNG xoá.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Projection {
	const BASE = 'tracking-open-library';
	const TYPES = array( 'bol_library', 'bol_asset', 'bol_release', 'bol_contributor' );

	public static function register() {
		$common = array(
			'public' => false, 'show_ui' => false, 'show_in_rest' => false, 'exclude_from_search' => false,
			'capability_type' => array( 'bol_item', 'bol_items' ), 'map_meta_cap' => true,
			'capabilities' => array( 'create_posts' => 'do_not_allow' ), 'supports' => array( 'title' ), 'rewrite' => false,
		);
		register_post_type( 'bol_library', array_merge( $common, array(
			'label' => 'Thư viện (Open BA)', 'public' => true, 'publicly_queryable' => true, 'query_var' => 'bol_library',
			'supports' => array( 'title', 'comments' ), 'has_archive' => false, 'rewrite' => array( 'slug' => self::BASE, 'with_front' => false, 'feeds' => false, 'pages' => false ),
		) ) );
		register_post_type( 'bol_asset', array_merge( $common, array( 'label' => 'Tài sản thư viện', 'public' => true, 'publicly_queryable' => true, 'query_var' => 'bol_asset', 'supports' => array( 'title', 'comments' ) ) ) );
		register_post_type( 'bol_release', array_merge( $common, array( 'label' => 'Bản phát hành thư viện' ) ) );
		register_post_type( 'bol_contributor', array_merge( $common, array( 'label' => 'Người đóng góp thư viện', 'public' => true, 'publicly_queryable' => true, 'query_var' => 'bol_contributor' ) ) );
		TOL_OAuth::register(); // [2026-12-11 07:32 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — luật /claim/ phải đứng trước luật tài sản <library>/<asset>
		// [2026-12-14 07:10 PM Johnny Chu - Chu Hoàng Anh] HUB-I18N — luật không mở đầu bằng "^": plugin đa ngôn ngữ ghép tiền tố (zh-tw)/ vào trước, "^" giữa chuỗi làm luật không bao giờ khớp (WordPress tự neo).
		add_rewrite_rule( self::BASE . '/contributors/([0-9]{1,12})/?$', 'index.php?bol_contributor=gh-$matches[1]', 'top' ); // trước luật tài sản
		// /tracking-open-library/<library>/<asset>/ — bài bol_asset có post_name "<library>-<asset>" (WP gộp "--" nên dùng một gạch; thư viện lấy từ meta _tol_library)
		add_rewrite_rule( self::BASE . '/([a-z0-9-]+)/([a-z0-9-]+)/?$', 'index.php?bol_asset=$matches[1]-$matches[2]', 'top' );
		add_filter( 'post_type_link', array( __CLASS__, 'link' ), 10, 2 );
		add_filter( 'the_content', array( __CLASS__, 'content' ) );
		// [2026-12-11 07:32 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — tiêu đề trang người đóng góp đã nhận hồ sơ: @handle
		add_filter( 'the_title', function ( $t, $id = 0 ) { $p = $id ? get_post( $id ) : null; if ( $p && 'bol_contributor' === $p->post_type && preg_match( '/^gh-([0-9]{1,12})$/D', $p->post_name, $m ) ) { $c = TOL_OAuth::claim( 'gh:' . $m[1] ); if ( $c ) return '@' . $c['login']; } return $t; }, 10, 2 );
		// [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — trang người đóng góp: noindex (rà bảo mật — chặn dùng trang làm mồi SEO bằng PR rác)
		add_filter( 'wp_robots', function ( $r ) { if ( is_singular( 'bol_contributor' ) ) { $r['noindex'] = true; $r['nofollow'] = true; } return $r; } );
	}

	/**
	 * [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — chỉ dựng trang cho người có ÍT NHẤT một sự kiện đã xác minh hoặc là tác giả của PR đã merge.
	 * Người chỉ mở PR / review (ai trên GitHub cũng làm được) không có trang riêng — chặn spam tạo trang hàng loạt. Bảng xếp hạng không đổi (bol_rank@1).
	 */
	public static function trusted_people( $live ) {
		$ok = array();
		foreach ( $live as $e ) foreach ( $e->public_actor_ids as $a ) {
			if ( 'verified' === $e->verification_state || ( 'pr.merged' === $e->event_type && 'author' === $a->role ) ) $ok[ $a->id ] = true;
		}
		$ok = array_keys( $ok ); sort( $ok, SORT_STRING );
		return $ok;
	}

	/** Đoạn URL của một tài sản: chữ thường an toàn + 8 ký tự băm (định danh gói#tên không đổi ⇒ URL không đổi). */
	public static function asset_slug( $id ) {
		$s = trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $id ) ), '-' );
		return substr( $s, 0, 80 ) . '-' . substr( sha1( $id ), 0, 8 );
	}

	public static function asset_url( $library, $id ) { return home_url( '/' . self::BASE . '/' . $library . '/' . self::asset_slug( $id ) . '/' ); }

	public static function link( $url, $post ) {
		if ( 'bol_asset' === $post->post_type ) {
			$d = self::data( $post->ID ); // [2026-12-11 10:04 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — symbol có trong bản mới nhất ⇒ trang symbol là trang chuẩn
			$to = $d && isset( $d->id ) ? TOL_Reference_Pages::asset_target( (string) $d->id ) : '';
			if ( $to ) return $to;
			$lib = (string) get_post_meta( $post->ID, '_tol_library', true );
			if ( $lib && 0 === strpos( $post->post_name, $lib . '-' ) ) return home_url( '/' . self::BASE . '/' . $lib . '/' . substr( $post->post_name, strlen( $lib ) + 1 ) . '/' );
		}
		if ( 'bol_contributor' === $post->post_type && preg_match( '/^gh-([0-9]{1,12})$/D', $post->post_name, $m ) ) return home_url( '/' . self::BASE . '/contributors/' . $m[1] . '/' );
		return $url;
	}

	/**
	 * Replay toàn sổ cục bộ → upsert CPT. Trả kết quả project().
	 * [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — một lần lọc replay (không hai); đánh dấu tập live (TOL_Store::mark_live) cho trang / REST đọc rẻ;
	 * khoá GET_LOCK tol_refresh (chờ tối đa 30 giây) để hai worker không ghi CPT chồng nhau.
	 */
	public static function refresh() {
		global $wpdb;
		$got = '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 30)', $wpdb->prefix . 'tol_refresh' ) );
		try {
			$events = TOL_Store::events();
			$p = TOL_Rules::project( $events );
			list( $live ) = TOL_Rules::live( $events ); unset( $events );
			$a = TOL_Store::active();
			if ( $a ) TOL_Store::set_projection_hash( $a->id, $p['hash'] );
			update_option( 'tol_projection', array( 'hash' => $p['hash'], 'counts' => $p['counts'], 'at' => time() ), false );
			TOL_Store::mark_live( $live, $p['hash'] );
			self::$live = null;
			self::upsert( $p['state'], $live );
		} finally {
			if ( $got ) TOL_Store::unlock( 'tol_refresh' );
		}
		return $p;
	}

	private static function names() {
		$raw = TOL_Store::file( 'library/repos.json' );
		$r = $raw ? TOL_Json::decode( $raw ) : null;
		$out = array();
		if ( $r && isset( $r->repos ) ) foreach ( get_object_vars( $r->repos ) as $name => $x ) $out[ $x->repo_slug ] = $name;
		return $out;
	}

	private static function put( $type, $key, $name, $title, $meta, &$seen, $lib = '' ) {
		$seen[ $type . ':' . $key ] = true;
		// [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — so khoá CHÍNH XÁC (MySQL so meta_value không phân biệt hoa thường ⇒ "#WebModuleParts" và "#webModuleParts" từng dùng chung một bài, đè nhau mỗi lần refresh)
		$q = array_values( array_filter( get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'meta_key' => '_tol_key', 'meta_value' => $key, 'numberposts' => 20, 'fields' => 'ids', 'suppress_filters' => true ) ),
			function ( $pid ) use ( $key ) { return (string) get_post_meta( $pid, '_tol_key', true ) === $key; } ) );
		$open = in_array( $type, array( 'bol_asset', 'bol_library' ), true ) ? 'open' : 'closed';
		$json = json_encode( $meta, TOL_Json::FLAGS );
		// [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — không đổi gì ⇒ không ghi (rà bảo mật: mỗi webhook từng ghi lại mọi bài + 3 meta)
		if ( $q ) {
			$old = get_post( $q[0] );
			if ( $old && 'publish' === $old->post_status && $old->post_title === $title && $old->post_name === $name && $old->comment_status === $open
				&& (string) get_post_meta( $q[0], '_tol_data', true ) === $json && ( ! $lib || (string) get_post_meta( $q[0], '_tol_library', true ) === $lib ) ) return;
		}
		$data = array( 'post_type' => $type, 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $name, 'post_content' => '', 'comment_status' => $open, 'ping_status' => 'closed' );
		if ( $q ) { $data['ID'] = $q[0]; $id = wp_update_post( wp_slash( $data ), true ); } else { $id = wp_insert_post( wp_slash( $data ), true ); }
		if ( is_wp_error( $id ) ) return;
		update_post_meta( $id, '_tol_key', $key );
		if ( $lib ) update_post_meta( $id, '_tol_library', $lib );
		update_post_meta( $id, '_tol_data', wp_slash( $json ) );
	}

	public static function upsert( $state, $live = array() ) {
		$names = self::names(); $seen = array(); $done = array();
		foreach ( get_object_vars( $state->repos ) as $slug => $r ) {
			if ( ! isset( $names[ $slug ] ) ) continue;
			$lib = $names[ $slug ];
			self::put( 'bol_library', $slug, $lib, $slug, array( 'library' => $lib, 'repo_slug' => $slug, 'state' => $r ), $seen );
			foreach ( $r->releases as $v ) self::put( 'bol_release', "$slug@$v", sanitize_title( "$lib-$v" ), "$lib $v", array( 'library' => $lib, 'release' => $v ), $seen );
			foreach ( get_object_vars( $r->assets ) as $id => $x ) {
				$reuse = isset( $state->reuse->{$id} ) ? $state->reuse->{$id} : null;
				self::put( 'bol_asset', "$slug#$id", $lib . '-' . self::asset_slug( $id ), $id, array( 'library' => $lib, 'id' => $id, 'state' => $x, 'reuse' => $reuse ), $seen, $lib );
				$done[ $id ] = true;
			}
		}
		// tài sản được dùng lại mà chủ chưa có sự kiện tài sản: chủ = thư viện có symbol trong danh mục (không đoán khi không thấy)
		$slug_of = array_flip( $names );
		foreach ( get_object_vars( $state->reuse ) as $id => $reuse ) {
			if ( isset( $done[ $id ] ) ) continue;
			$sym = TOL_Catalog::get( $id );
			if ( ! $sym || ! isset( $slug_of[ $sym['library'] ] ) ) continue;
			$lib = $sym['library'];
			self::put( 'bol_asset', $slug_of[ $lib ] . "#$id", $lib . '-' . self::asset_slug( $id ), $id, array( 'library' => $lib, 'id' => $id, 'state' => null, 'reuse' => $reuse ), $seen, $lib );
		}
		foreach ( self::trusted_people( $live ) as $pid ) {
			if ( ! preg_match( '/^gh:([0-9]{1,12})$/D', $pid, $m ) ) continue;
			self::put( 'bol_contributor', $pid, 'gh-' . $m[1], 'Người đóng góp #' . $m[1], array( 'id' => $pid ), $seen );
		}
		// vắng mặt ⇒ nháp (không xoá: projection có thể quay lại sau khi sổ được sửa)
		foreach ( array( 'bol_library', 'bol_release', 'bol_asset', 'bol_contributor' ) as $type ) {
			foreach ( get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true ) ) as $id ) {
				if ( empty( $seen[ $type . ':' . get_post_meta( $id, '_tol_key', true ) ] ) ) wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
			}
		}
	}

	public static function data( $id ) { return TOL_Json::decode( (string) get_post_meta( $id, '_tol_data', true ) ); }

	private static function badge() { return TOL_Community::freshness(); }

	private static $live = null;
	public static function live_events() {
		if ( null === self::$live ) self::$live = TOL_Store::live_events(); // [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — tập tính sẵn
		return self::$live;
	}

	public static function content( $html ) {
		$post = get_post();
		if ( ! $post || ! in_array( $post->post_type, array( 'bol_library', 'bol_asset', 'bol_contributor' ), true ) || ! in_the_loop() || ! is_main_query() ) return $html;
		$d = self::data( $post->ID );
		if ( ! $d ) return $html;
		$body = 'bol_library' === $post->post_type ? self::render_library( $d ) : ( 'bol_asset' === $post->post_type ? self::render_asset( $d ) : self::render_contributor( $d ) );
		return TOL_Library_Shortcode::css() . TOL_Community::css() . self::badge() . $body;
	}

	private static function events_table( $events, $limit = 20 ) {
		if ( ! $events ) return '<p class="bol-unk">Chưa có sự kiện.</p>';
		$names = TOL_Catalog::repos();
		$h = '<table class="bol-table"><thead><tr><th>Lúc</th><th>Loại</th><th>Thư viện</th><th>Chi tiết</th><th></th></tr></thead><tbody>';
		foreach ( array_slice( $events, 0, $limit ) as $e ) $h .= TOL_Community::event_row( $e, $names );
		return $h . '</tbody></table>' . ( count( $events ) > $limit ? '<p class="bol-meta">' . ( count( $events ) - $limit ) . ' sự kiện cũ hơn không hiện.</p>' : '' );
	}

	public static function render_library( $d ) {
		$r = $d->state; $h = '<div class="bol">';
		if ( ! TOL_Private::can() ) { // [2026-12-31 02:23 PM Johnny Chu - Chu Hoàng Anh] CONG-KHAI — khách: kho mã, bản phát hành, lối tra API.
			$cv = TOL_Catalog::coverage( $d->library );
			$h .= '<p class="bol-meta"><a href="' . esc_url( 'https://github.com/' . $d->repo_slug ) . '" rel="noopener">Mã nguồn ' . esc_html( $d->library ) . '</a>' . ( $r->latest_release ? ' · bản mới nhất: <strong>' . esc_html( $r->latest_release ) . '</strong>' : '' )
				. ( $cv ? ' · <a href="' . esc_url( add_query_arg( array( 'lib_repo' => $d->library, 'lib_release' => $cv['release'] ), TOL_Library_Shortcode::page_url() ) ) . '">tra API</a>' : '' ) . '</p>';
			if ( $r->releases ) $h .= '<h3>Các bản phát hành</h3><p>' . esc_html( implode( ' · ', array_reverse( $r->releases ) ) ) . '</p>';
			return $h . '<p class="bol-meta"><a href="' . esc_url( home_url( '/' . self::BASE . '/' ) ) . '">← Cộng đồng</a></p></div>';
		}
		$prs = get_object_vars( $r->prs ); $by = array( 'proposed' => 0, 'merged' => 0, 'closed_unmerged' => 0 ); $ver = 0;
		foreach ( $prs as $p ) { $by[ $p->state ]++; if ( $p->verified ) $ver++; }
		$h .= '<p class="bol-meta"><a href="' . esc_url( 'https://github.com/' . $d->repo_slug ) . '" rel="noopener">' . esc_html( $d->repo_slug ) . '</a> · bản mới nhất: <strong>' . esc_html( $r->latest_release ?: '—' ) . '</strong> · PR: ' . (int) $by['merged'] . ' đã merge (' . $ver . ' xác minh) · '
			. (int) $by['proposed'] . ' đang mở · ' . (int) $by['closed_unmerged'] . ' đóng không merge</p>';
		$cv = TOL_Catalog::coverage( $d->library );
		$h .= $cv ? '<p class="bol-meta">API công khai ' . esc_html( $cv['release'] ) . ': ' . (int) $cv['counts']['symbols'] . ' symbol · có mô tả ' . esc_html( TOL_Library_Shortcode::pct( (int) $cv['counts']['with_summary'], (int) $cv['counts']['symbols'] ) )
			. ' · có vai ' . esc_html( TOL_Library_Shortcode::pct( (int) $cv['counts']['with_role'], (int) $cv['counts']['symbols'] ) ) . ' — <a href="' . esc_url( add_query_arg( array( 'lib_repo' => $d->library, 'lib_release' => $cv['release'] ), TOL_Library_Shortcode::page_url() ) ) . '">tra API</a></p>'
			: '<p class="bol-meta bol-unk">Chưa xuất bản API công khai (chưa đo, không phải 0).</p>';
		if ( $r->releases ) $h .= '<p class="bol-meta">Các bản: ' . esc_html( implode( ' · ', array_reverse( $r->releases ) ) ) . '</p>';
		$assets = get_object_vars( $r->assets );
		if ( $assets ) {
			ksort( $assets );
			$h .= '<h3>Tài sản có hoạt động</h3><table class="bol-table"><thead><tr><th>Tài sản</th><th>Trạng thái</th><th>Đổi / sửa / tối ưu</th><th>Kiểm</th></tr></thead><tbody>';
			foreach ( $assets as $id => $a ) {
				$h .= '<tr><td><a href="' . esc_url( self::asset_url( $d->library, $id ) ) . '"><code>' . esc_html( $id ) . '</code></a></td><td>' . esc_html( $a->status ) . '</td><td>' . (int) $a->changes . ' / ' . (int) $a->fixed . ' / ' . (int) $a->optimized
					. '</td><td>' . ( null === $a->verified ? '—' : ( $a->verified ? 'đạt' : 'không đạt' ) ) . '</td></tr>';
			}
			$h .= '</tbody></table>';
		}
		$mine = array_values( array_filter( self::live_events(), function ( $e ) use ( $d ) { return $e->repo_slug === $d->repo_slug; } ) );
		usort( $mine, function ( $a, $b ) { return strcmp( $b->occurred_at, $a->occurred_at ) ?: strcmp( $b->event_id, $a->event_id ); } );
		$h .= '<h3>Hoạt động gần đây</h3>' . self::events_table( $mine );
		return $h . '<p class="bol-meta"><a href="' . esc_url( home_url( '/' . self::BASE . '/' ) ) . '">← Cộng đồng Open BA</a></p></div>';
	}

	public static function render_asset( $d ) {
		$a = $d->state; $s = TOL_Catalog::get( $d->id );
		$h = '<div class="bol"><p><a href="' . esc_url( home_url( '/' . self::BASE . '/' . $d->library . '/' ) ) . '">← ' . esc_html( $d->library ) . '</a></p>';
		if ( $s ) {
			$role = $s['role'] ? esc_html( $s['role'] . ( $s['role2'] ? ' +' . implode( ' ', $s['role2'] ) : '' ) ) : '<em class="bol-unk">chưa khai</em>';
			$h .= '<table class="bol-table"><tbody><tr><th>Loại</th><td>' . esc_html( $s['kind'] ) . '</td></tr><tr><th>Chữ ký</th><td><code class="bol-sig">' . esc_html( $s['signature'] ) . '</code></td></tr>'
				. '<tr><th>Mô tả</th><td>' . ( $s['summary'] ? esc_html( $s['summary'] ) : '<em class="bol-unk">chưa có mô tả</em>' ) . '</td></tr><tr><th>Vai</th><td>' . $role . '</td></tr>'
				. '<tr><th>Import</th><td><code>' . esc_html( 'import { ' . $s['name'] . " } from '" . ( ! empty( $s['entries'] ) ? $s['entries'][0] : $s['package'] ) . "'" ) . '</code></td></tr>' // [2026-12-11 10:04 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — lối vào công khai, không phải gói khai báo
				. '<tr><th>Bản</th><td>' . esc_html( $d->library . ' ' . $s['release'] ) . ' — <a href="' . esc_url( add_query_arg( array( 'lib_repo' => $s['library'], 'lib_release' => $s['release'], 'lib_q' => $s['name'] ), TOL_Library_Shortcode::page_url() ) ) . '">xem trong tra API</a></td></tr></tbody></table>';
		} else {
			$h .= '<p class="bol-meta bol-unk">Không có trong API công khai của bản phát hành mới nhất (có thể đã gỡ, hoặc chưa phát hành).</p>';
		}
		return $h . self::render_asset_activity( $d ) . '</div>';
	}

	/** [2026-12-11 10:04 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — phần hoạt động của tài sản (dùng chung cho trang symbol). */
	public static function render_asset_activity( $d ) {
		$a = $d->state; $h = '';
		if ( $a && TOL_Private::can() ) $h .= '<p class="bol-meta">Trạng thái <strong>' . esc_html( $a->status ) . '</strong> · ' . (int) $a->changes . ' lần đổi · ' . (int) $a->fixed . ' lần sửa lỗi (xác minh) · ' . (int) $a->optimized . ' lần tối ưu (xác minh)'
			. ( $a->last_sha ? ' · commit gần nhất <code>' . esc_html( substr( $a->last_sha, 0, 8 ) ) . '</code>' : '' ) . '</p>';
		if ( $d->reuse && $d->reuse->consumers ) {
			$names = TOL_Catalog::repos(); $c = array();
			foreach ( $d->reuse->consumers as $slug ) { $k = array_search( $slug, $names, true ); $c[] = $k ? '<a href="' . esc_url( home_url( '/' . self::BASE . '/' . $k . '/' ) ) . '">' . esc_html( $k ) . '</a>' : esc_html( $slug ); }
			$h .= '<p class="bol-meta">Được dùng lại ở: ' . implode( ', ', $c ) . ( ! TOL_Private::can() ? '' : ( $d->reuse->verified ? ' (dùng lại tĩnh đã phân giải)' : ' (chỉ quan sát, chưa xác minh)' ) ) . '</p>';
		}
		// [2026-12-11 07:32 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — lượt gọi runtime tự khai của tài sản này (production, 30 ngày / toàn bộ); không có tệp ⇒ "chưa đo"
		if ( ! TOL_Private::can() ) return $h; // [2026-12-31 02:23 PM Johnny Chu - Chu Hoàng Anh] CONG-KHAI — khách không xem dòng sự kiện.
		$rs = TOL_Community::runtime(); $tz = TOL_Config::display_tz();
		if ( TOL_Runtime::measured( $rs ) ) {
			$a30 = TOL_Runtime::board( $rs, array( 'now' => time(), 'tz' => $tz, 'window' => '30d', 'asset' => $d->id ) ); $all = TOL_Runtime::board( $rs, array( 'now' => time(), 'tz' => $tz, 'window' => 'all', 'asset' => $d->id ) );
			$h .= '<p class="bol-meta">Lượt gọi runtime (tự khai, production): ' . (int) $a30['calls'] . ' trong 30 ngày · ' . (int) $all['calls'] . ' từ trước tới nay · ' . (int) $all['consumers'] . ' repo báo. Không xác minh, không ước toàn cục.</p>';
		} else {
			$h .= '<p class="bol-meta">Lượt gọi runtime: <em class="bol-unk">chưa đo</em> (chưa app nào gửi số tự nguyện).</p>';
		}
		$h .= '<p class="bol-meta">Người đóng góp theo tài sản: <em class="bol-unk">chưa đo</em> (sự kiện tài sản chưa gắn người; xem tác giả PR ở dòng thời gian).</p>';
		$h .= '<h3>Dòng thời gian</h3>' . self::events_table( TOL_Metrics::timeline( self::live_events(), $d->id ) );
		return $h . '<p class="bol-meta">Bình luận là ý kiến cộng đồng, được duyệt trước khi hiện; không phải bằng chứng và không bao giờ vào dữ liệu cho agent.</p>';
	}

	public static function render_contributor( $d ) {
		$p = TOL_Metrics::person( self::live_events(), $d->id );
		// [2026-12-11 07:32 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — hồ sơ đã nhận (R-LA-23): ảnh dựng từ mã số, @handle, huy hiệu; nút nhận / gỡ khi đã cấu hình OAuth
		$cl = TOL_OAuth::claim( $d->id ); $h = '<div class="bol">' . TOL_Community::claim_notice();
		if ( $cl ) {
			$h .= '<p class="bol-meta"><img src="' . esc_url( TOL_OAuth::avatar( $d->id ) ) . '" alt="" width="48" height="48" loading="lazy" referrerpolicy="no-referrer" style="vertical-align:middle;border-radius:50%"> <a href="' . esc_url( 'https://github.com/' . $cl['login'] ) . '" rel="nofollow noopener">@' . esc_html( $cl['login'] ) . '</a>'
				. ' <span class="bol-ok">đã nhận hồ sơ qua GitHub ' . esc_html( wp_date( 'Y-m-d', $cl['at'], new DateTimeZone( TOL_Config::display_tz() ) ) ) . '</span> · không ảnh hưởng thứ hạng'
				. ( TOL_OAuth::enabled() ? ' · <a href="' . esc_url( TOL_OAuth::start_url( 'unlink' ) ) . '" rel="nofollow">gỡ liên kết</a>' : '' ) . '</p>';
		}
		$h .= '<p class="bol-meta">Mã GitHub số <code>' . esc_html( substr( $d->id, 3 ) ) . '</code> · hoạt động ' . esc_html( $p['first'] ? TOL_Community::when( $p['first'] ) . ' → ' . TOL_Community::when( $p['last'] ) : '—' ) . '.'
			. ( ! $cl && TOL_OAuth::enabled() ? ' Đây là bạn? <a href="' . esc_url( TOL_OAuth::start_url( 'claim' ) ) . '" rel="nofollow">Nhận hồ sơ bằng GitHub</a> (chỉ đọc hồ sơ công khai, không lấy email, không cần tài khoản website).' : '' ) . '</p>';
		if ( ! TOL_Private::can() ) { // [2026-12-31 02:23 PM Johnny Chu - Chu Hoàng Anh] CONG-KHAI — khách chỉ xem số đóng góp, không xem từng việc.
			return $h . '<div class="bol-counters"><div><span class="bol-n">' . count( $p['author'] ) . '</span><span class="bol-l">Đóng góp mã nguồn</span></div><div><span class="bol-n">' . count( $p['reviewer'] ) . '</span><span class="bol-l">Lượt rà soát</span></div></div>'
				. '<p class="bol-meta"><a href="' . esc_url( home_url( '/' . self::BASE . '/' ) ) . '">← Cộng đồng</a></p></div>';
		}
		$sec = array( 'author' => 'Tác giả PR đã merge', 'reviewer' => 'PR đã review', 'opener' => 'PR đã mở', 'merger' => 'PR đã bấm merge (không tính là tác giả)' );
		foreach ( $sec as $k => $title ) {
			$rows = $p[ $k ];
			$h .= '<h3>' . esc_html( $title ) . ' (' . count( $rows ) . ')</h3>';
			if ( ! $rows ) { $h .= '<p class="bol-unk">Chưa có.</p>'; continue; }
			$h .= '<table class="bol-table"><tbody>';
			foreach ( $rows as $r ) {
				$u = 'https://github.com/' . $r['repo'] . '/pull/' . (int) $r['pr'];
				$h .= '<tr><td>' . esc_html( TOL_Community::when( $r['at'] ) ) . '</td><td><a href="' . esc_url( $u ) . '" rel="nofollow noopener">' . esc_html( $r['repo'] . '#' . $r['pr'] ) . '</a></td><td>' . ( $r['summary'] && ( in_array( $k, array( 'author', 'merger' ), true ) || $r['verified'] ) ? esc_html( $r['summary'] ) : '' ) // [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — tiêu đề PR chưa merge / chưa xác minh không hiện
					. '</td><td>' . ( 'author' === $k ? ( $r['verified'] ? '<span class="bol-ok">đã xác minh</span>' : '<span class="bol-unk">chờ xác minh</span>' ) : '' ) . '</td></tr>';
			}
			$h .= '</tbody></table>';
		}
		return $h . '<p class="bol-meta">Chưa đo: tài liệu, test, đặc tả nghiệp vụ (chưa có nguồn bằng chứng). <a href="' . esc_url( home_url( '/' . self::BASE . '/' ) ) . '">← Cộng đồng</a></p></div>';
	}
}
