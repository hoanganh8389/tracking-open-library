<?php
/**
 * [2026-12-11 05:19 PM Johnny Chu - Chu Hoàng Anh] LCL-C03 — CPT là PROJECTION của sổ (ADR-0004): dựng lại từ replay bất cứ lúc nào, không phải nguồn sự thật.
 *   bol_library   /tracking-open-library/<library>/            một repo: PR, bản phát hành, tài sản, dùng lại
 *   bol_asset     /tracking-open-library/<library>/<asset>/    một tài sản (định danh gói#tên) — đường chuẩn dùng chung với /developers/ (Q-LCL-10)
 *   bol_release   (không có URL riêng) bản phát hành, hiện trong trang thư viện
 *   bol_contributor (đăng ký, chưa nạp — hồ sơ người đóng góp cần đồng ý riêng)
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
			'label' => 'Thư viện (Open Library)', 'public' => true, 'publicly_queryable' => true, 'query_var' => 'bol_library',
			'has_archive' => self::BASE, 'rewrite' => array( 'slug' => self::BASE, 'with_front' => false, 'feeds' => false, 'pages' => false ),
		) ) );
		register_post_type( 'bol_asset', array_merge( $common, array( 'label' => 'Tài sản thư viện', 'public' => true, 'publicly_queryable' => true, 'query_var' => 'bol_asset' ) ) );
		register_post_type( 'bol_release', array_merge( $common, array( 'label' => 'Bản phát hành thư viện' ) ) );
		register_post_type( 'bol_contributor', array_merge( $common, array( 'label' => 'Người đóng góp thư viện' ) ) );
		// /tracking-open-library/<library>/<asset>/ — bài bol_asset có post_name "<library>-<asset>" (WP gộp "--" nên dùng một gạch; thư viện lấy từ meta _tol_library)
		add_rewrite_rule( '^' . self::BASE . '/([a-z0-9-]+)/([a-z0-9-]+)/?$', 'index.php?bol_asset=$matches[1]-$matches[2]', 'top' );
		add_filter( 'post_type_link', array( __CLASS__, 'link' ), 10, 2 );
		add_filter( 'the_content', array( __CLASS__, 'content' ) );
	}

	/** Đoạn URL của một tài sản: chữ thường an toàn + 8 ký tự băm (định danh gói#tên không đổi ⇒ URL không đổi). */
	public static function asset_slug( $id ) {
		$s = trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $id ) ), '-' );
		return substr( $s, 0, 80 ) . '-' . substr( sha1( $id ), 0, 8 );
	}

	public static function asset_url( $library, $id ) { return home_url( '/' . self::BASE . '/' . $library . '/' . self::asset_slug( $id ) . '/' ); }

	public static function link( $url, $post ) {
		if ( 'bol_asset' === $post->post_type ) {
			$lib = (string) get_post_meta( $post->ID, '_tol_library', true );
			if ( $lib && 0 === strpos( $post->post_name, $lib . '-' ) ) return home_url( '/' . self::BASE . '/' . $lib . '/' . substr( $post->post_name, strlen( $lib ) + 1 ) . '/' );
		}
		return $url;
	}

	/** Replay toàn sổ cục bộ → upsert CPT. Trả kết quả project(). */
	public static function refresh() {
		$p = TOL_Rules::project( TOL_Store::events() );
		$a = TOL_Store::active();
		if ( $a ) TOL_Store::set_projection_hash( $a->id, $p['hash'] );
		update_option( 'tol_projection', array( 'hash' => $p['hash'], 'counts' => $p['counts'], 'at' => time() ), false );
		self::upsert( $p['state'] );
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
		$q = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'meta_key' => '_tol_key', 'meta_value' => $key, 'numberposts' => 1, 'fields' => 'ids', 'suppress_filters' => true ) );
		$data = array( 'post_type' => $type, 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $name, 'post_content' => '', 'comment_status' => 'closed', 'ping_status' => 'closed' );
		if ( $q ) { $data['ID'] = $q[0]; $id = wp_update_post( wp_slash( $data ), true ); } else { $id = wp_insert_post( wp_slash( $data ), true ); }
		if ( is_wp_error( $id ) ) return;
		update_post_meta( $id, '_tol_key', $key );
		if ( $lib ) update_post_meta( $id, '_tol_library', $lib );
		update_post_meta( $id, '_tol_data', wp_slash( json_encode( $meta, TOL_Json::FLAGS ) ) );
	}

	public static function upsert( $state ) {
		$names = self::names(); $seen = array();
		foreach ( get_object_vars( $state->repos ) as $slug => $r ) {
			if ( ! isset( $names[ $slug ] ) ) continue;
			$lib = $names[ $slug ];
			self::put( 'bol_library', $slug, $lib, $slug, array( 'library' => $lib, 'repo_slug' => $slug, 'state' => $r ), $seen );
			foreach ( $r->releases as $v ) self::put( 'bol_release', "$slug@$v", sanitize_title( "$lib-$v" ), "$lib $v", array( 'library' => $lib, 'release' => $v ), $seen );
			foreach ( get_object_vars( $r->assets ) as $id => $x ) {
				$reuse = isset( $state->reuse->{$id} ) ? $state->reuse->{$id} : null;
				self::put( 'bol_asset', "$slug#$id", $lib . '-' . self::asset_slug( $id ), $id, array( 'library' => $lib, 'id' => $id, 'state' => $x, 'reuse' => $reuse ), $seen, $lib );
			}
		}
		// vắng mặt ⇒ nháp (không xoá: projection có thể quay lại sau khi sổ được sửa)
		foreach ( array( 'bol_library', 'bol_release', 'bol_asset' ) as $type ) {
			foreach ( get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true ) ) as $id ) {
				if ( empty( $seen[ $type . ':' . get_post_meta( $id, '_tol_key', true ) ] ) ) wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
			}
		}
	}

	public static function data( $id ) { return TOL_Json::decode( (string) get_post_meta( $id, '_tol_data', true ) ); }

	private static function badge() {
		$a = TOL_Store::active();
		if ( ! $a ) return '<p class="bol-badge bol-stale">Chưa đồng bộ.</p>';
		$s = 'VERIFIED' === $a->signature_state ? 'Đã ký, đã kiểm' : 'Chưa ký — chỉ kiểm nguyên vẹn, chưa chứng minh nguồn';
		return '<p class="bol-meta">Dữ liệu thế hệ ' . (int) $a->generation . ' @ <code>' . esc_html( substr( $a->source_sha, 0, 8 ) ) . '</code> · <span class="bol-badge">' . esc_html( $s ) . '</span></p>';
	}

	public static function content( $html ) {
		$post = get_post();
		if ( ! $post || ! in_array( $post->post_type, array( 'bol_library', 'bol_asset' ), true ) || ! in_the_loop() || ! is_main_query() ) return $html;
		$d = self::data( $post->ID );
		if ( ! $d ) return $html;
		return TOL_Library_Shortcode::css() . ( 'bol_library' === $post->post_type ? self::render_library( $d ) : self::render_asset( $d ) ) . self::badge();
	}

	public static function render_library( $d ) {
		$r = $d->state; $h = '<div class="bol">';
		$prs = get_object_vars( $r->prs ); $by = array( 'proposed' => 0, 'merged' => 0, 'closed_unmerged' => 0 ); $ver = 0;
		foreach ( $prs as $p ) { $by[ $p->state ]++; if ( $p->verified ) $ver++; }
		$h .= '<p class="bol-meta">Bản mới nhất: <strong>' . esc_html( $r->latest_release ?: '—' ) . '</strong> · PR: ' . (int) $by['merged'] . ' đã merge (' . $ver . ' xác minh) · '
			. (int) $by['proposed'] . ' đang mở · ' . (int) $by['closed_unmerged'] . ' đóng không merge</p>';
		if ( $r->releases ) $h .= '<p class="bol-meta">Các bản: ' . esc_html( implode( ' · ', array_reverse( $r->releases ) ) ) . '</p>';
		$assets = get_object_vars( $r->assets );
		if ( $assets ) {
			ksort( $assets );
			$h .= '<table class="bol-table"><thead><tr><th>Tài sản</th><th>Trạng thái</th><th>Đổi / sửa / tối ưu</th><th>Kiểm</th></tr></thead><tbody>';
			foreach ( $assets as $id => $a ) {
				$h .= '<tr><td><a href="' . esc_url( self::asset_url( $d->library, $id ) ) . '"><code>' . esc_html( $id ) . '</code></a></td><td>' . esc_html( $a->status ) . '</td><td>' . (int) $a->changes . ' / ' . (int) $a->fixed . ' / ' . (int) $a->optimized
					. '</td><td>' . ( null === $a->verified ? '—' : ( $a->verified ? 'đạt' : 'không đạt' ) ) . '</td></tr>';
			}
			$h .= '</tbody></table>';
		}
		return $h . '<p class="bol-meta"><a href="' . esc_url( home_url( '/developers/' ) ) . '">Tra API công khai ở /developers/</a></p></div>';
	}

	public static function render_asset( $d ) {
		$a = $d->state;
		$h = '<div class="bol"><p><a href="' . esc_url( home_url( '/' . self::BASE . '/' . $d->library . '/' ) ) . '">← ' . esc_html( $d->library ) . '</a></p>';
		$h .= '<p class="bol-meta">Trạng thái <strong>' . esc_html( $a->status ) . '</strong> · ' . (int) $a->changes . ' lần đổi · ' . (int) $a->fixed . ' lần sửa lỗi · ' . (int) $a->optimized . ' lần tối ưu'
			. ( $a->last_sha ? ' · commit gần nhất <code>' . esc_html( substr( $a->last_sha, 0, 8 ) ) . '</code>' : '' ) . '</p>';
		if ( $d->reuse && $d->reuse->consumers ) $h .= '<p class="bol-meta">Được dùng lại ở: ' . esc_html( implode( ', ', $d->reuse->consumers ) ) . ( $d->reuse->verified ? '' : ' (quan sát tĩnh, chưa xác minh)' ) . '</p>';
		return $h . '</div>';
	}
}
