<?php
/**
 * [2026-12-11 06:44 PM Johnny Chu - Chu Hoàng Anh] LCL-C05 — REST CHỈ ĐỌC /wp-json/bizcity-library/v1/ (PHASE-005 · 32 §7):
 *   libraries · assets · assets/{id} · assets/{id}/versions · search · activity · metrics · agent/search · agent/assets/{id} · agent/silks · agent/silks/{owner}/{repo}/{id}
 * Mọi route GET, công khai, mỗi route một permission_callback + khuôn tham số chặt (mẫu / enum / biên số); không route ghi nào ngoài webhook.
 * Dữ liệu chỉ từ thế hệ đang dùng (tệp đã kiểm) và sổ sự kiện đã lọc replay; không đọc bình luận, không tiêu đề bài, không postmeta tự do.
 * Endpoint agent: bộ tuần tự hoá TOL_Agent::asset (11 trường allowlist, chữ làm sạch lại); KHÔNG feed, KHÔNG summary sự kiện, KHÔNG URL.
 * ETag (băm thân) + If-None-Match ⇒ 304; Cache-Control công khai 5 phút; giới hạn tần suất theo IP băm (BOL_API_RATE / phút) ⇒ 429.
 * {id} = đoạn URL của tài sản (TOL_Projection::asset_slug — cùng đường với trang /tracking-open-library/<library>/<asset>/); phản hồi kèm mã đầy đủ.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Rest {
	const NS     = 'bizcity-library/v1';
	const SCHEMA = 'bizcity_library_api@1';
	const SLUG   = '[a-z0-9-]{1,100}';

	public static function register() {
		$lib  = array( 'type' => 'string', 'pattern' => '^[a-z][a-z0-9-]{1,49}$' );
		$rel  = array( 'type' => 'string', 'pattern' => '^[0-9A-Za-z][0-9A-Za-z.+-]{0,39}$' );
		$q    = array( 'type' => 'string', 'minLength' => 1, 'maxLength' => TOL_Agent::MAX_QUERY );
		$kind = array( 'type' => 'string', 'enum' => TOL_Agent::KINDS );
		$role = array( 'type' => 'string', 'pattern' => '^[A-Z]{3}$' );
		$pkg  = array( 'type' => 'string', 'pattern' => '^@?[a-z0-9_./-]{1,100}$' );
		$page = array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 1000, 'default' => 1 );
		$per  = array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 20 );
		$lim  = array( 'type' => 'integer', 'minimum' => 1, 'maximum' => TOL_Agent::MAX_LIMIT, 'default' => 10 );
		$win  = array( 'type' => 'string', 'enum' => array_keys( TOL_Metrics::WINDOWS ), 'default' => '7d' );
		$repo = array( 'type' => 'string', 'pattern' => '^[A-Za-z0-9-]{1,39}/[A-Za-z0-9._-]{1,100}$' );
		$ek   = array( 'type' => 'string', 'enum' => array_merge( TOL_Metrics::KINDS, array( 'other' ) ) );
		$ver  = array( 'type' => 'boolean', 'default' => false );
		$route = function ( $path, $cb, $args ) {
			register_rest_route( self::NS, $path, array(
				'methods' => 'GET', 'callback' => function ( WP_REST_Request $r ) use ( $cb ) { return TOL_Rest::serve( $r, $cb ); },
				'permission_callback' => array( 'TOL_Rest', 'can_read' ), 'args' => $args,
			) );
		};
		$route( '/libraries', array( __CLASS__, 'libraries' ), array() );
		$route( '/assets', array( __CLASS__, 'assets' ), array( 'library' => $lib, 'release' => $rel, 'kind' => $kind, 'role' => $role, 'package' => $pkg, 'page' => $page, 'per_page' => $per ) );
		$route( '/assets/(?P<id>' . self::SLUG . ')', array( __CLASS__, 'asset' ), array( 'library' => $lib, 'release' => $rel ) );
		$route( '/assets/(?P<id>' . self::SLUG . ')/versions', array( __CLASS__, 'versions' ), array( 'library' => $lib ) );
		$route( '/search', array( __CLASS__, 'search' ), array( 'q' => array_merge( $q, array( 'required' => true ) ), 'library' => $lib, 'release' => $rel, 'kind' => $kind, 'role' => $role, 'package' => $pkg, 'limit' => $lim ) );
		$route( '/activity', array( __CLASS__, 'activity' ), array( 'window' => $win, 'repo' => $repo, 'kind' => $ek, 'verified' => $ver, 'page' => $page, 'per_page' => $per ) );
		$route( '/metrics', array( __CLASS__, 'metrics' ), array( 'window' => $win, 'repo' => $repo ) );
		$route( '/agent/search', array( __CLASS__, 'agent_search' ), array( 'q' => array_merge( $q, array( 'required' => true ) ), 'library' => $lib, 'release' => $rel, 'kind' => $kind, 'role' => $role, 'package' => $pkg, 'limit' => $lim ) );
		$route( '/agent/assets/(?P<id>' . self::SLUG . ')', array( __CLASS__, 'agent_asset' ), array( 'library' => $lib, 'release' => $rel ) );
		// [2026-12-15 03:31 PM Johnny Chu - Chu Hoàng Anh] ON-05 — Silk cho agent: tra theo ý định (thẻ L0 + số token từng mức), lấy một sợi theo mức và ngân sách
		$lvl = array( 'type' => 'string', 'enum' => array( 'card', 'essence', 'core', 'context' ), 'default' => 'essence' );
		$bud = array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 1000000 );
		$route( '/agent/silks', array( __CLASS__, 'agent_silks' ), array( 'q' => array_merge( $q, array( 'required' => true ) ), 'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 20, 'default' => 5 ) ) );
		$route( '/agent/silks/(?P<owner>[A-Za-z0-9-]{1,39})/(?P<repo>[A-Za-z0-9._-]{1,100})/(?P<id>[a-z0-9][a-z0-9.-]{0,99})', array( __CLASS__, 'agent_silk' ), array( 'level' => $lvl, 'budget' => $bud, 'format' => array( 'type' => 'string', 'enum' => array( 'json', 'md' ), 'default' => 'json' ), 'view' => array( 'type' => 'string', 'enum' => array( 'silk', 'workflow' ), 'default' => 'silk' ) ) ); // [2026-12-15 04:34 PM Johnny Chu - Chu Hoàng Anh] ON-05 — format=md · [2026-12-15 07:07 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-09 — view=workflow
		// [2026-12-15 08:04 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-10 — framework: bản phát hành ổn định của repo lõi, cùng luật mức / ngân sách
		// [2026-12-15 09:22 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-11 — mã hợp đồng có thể chứa '/' (spine/app-lock): regex tham lam, repo không chứa '/' nên owner/repo/mã vẫn tách đúng
		$route( '/agent/contracts', array( __CLASS__, 'agent_contracts' ), array( 'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 30 ) ) );
		$route( '/agent/contracts/(?P<owner>[A-Za-z0-9-]{1,39})/(?P<repo>[A-Za-z0-9._-]{1,100})/(?P<id>[a-z0-9][a-z0-9/-]{0,200})', array( __CLASS__, 'agent_contract' ), array( 'level' => $lvl, 'budget' => $bud, 'format' => array( 'type' => 'string', 'enum' => array( 'json', 'md' ), 'default' => 'json' ) ) );
		// [2026-12-15 10:53 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-11 — evidence (mã = run_id) và bản đồ lỗi (mã = đường dẫn bỏ đuôi, có '/', chữ hoa) cùng luật mức / ngân sách
		$fmt = array( 'type' => 'string', 'enum' => array( 'json', 'md' ), 'default' => 'json' );
		$route( '/agent/evidence', array( __CLASS__, 'agent_evidences' ), array( 'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 30 ) ) );
		$route( '/agent/evidence/(?P<owner>[A-Za-z0-9-]{1,39})/(?P<repo>[A-Za-z0-9._-]{1,100})/(?P<id>[0-9]{8}T[0-9]{9}Z-[0-9a-f]{16})', array( __CLASS__, 'agent_evidence' ), array( 'level' => $lvl, 'budget' => $bud, 'format' => $fmt ) );
		$route( '/agent/failure-maps', array( __CLASS__, 'agent_failure_maps' ), array( 'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 30 ) ) );
		$route( '/agent/failure-maps/(?P<owner>[A-Za-z0-9-]{1,39})/(?P<repo>[A-Za-z0-9._-]{1,100})/(?P<id>[A-Za-z0-9][A-Za-z0-9_/-]{0,520})', array( __CLASS__, 'agent_failure_map' ), array( 'level' => $lvl, 'budget' => $bud, 'format' => $fmt ) );
		$route( '/agent/frameworks', array( __CLASS__, 'agent_frameworks' ), array( 'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 10 ) ) );
		// [2026-12-15 08:56 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-10 — WordPress khớp route bằng @…@i: @ trong id phải là \@
		$route( '/agent/frameworks/(?P<owner>[A-Za-z0-9-]{1,39})/(?P<repo>[A-Za-z0-9._-]{1,100})/(?P<id>[a-z0-9][a-z0-9.-]{0,99}\@[0-9]+\.[0-9]+\.[0-9]+)', array( __CLASS__, 'agent_framework' ), array( 'level' => $lvl, 'budget' => $bud, 'format' => array( 'type' => 'string', 'enum' => array( 'json', 'md' ), 'default' => 'json' ) ) );
		add_filter( 'rest_pre_serve_request', array( __CLASS__, 'serve_md' ), 10, 3 );
	}

	/** Đọc công khai, không cần đăng nhập (dữ liệu là bản chiếu của repo công khai). Giới hạn tần suất ở serve(). */
	public static function can_read() { return true; }

	// ── khung chung ─────────────────────────────────────────────────────────────────────────────
	private static function err( $code, $msg, $status, $extra = array() ) { return new WP_Error( $code, $msg, array_merge( array( 'status' => $status ), $extra ) ); }

	/**
	 * [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — khoá giới hạn tần suất: IPv4 nguyên địa chỉ; IPv6 gộp theo /64 (một máy thường giữ cả /64 — xoay địa chỉ không lách được).
	 * Chỉ dùng REMOTE_ADDR (không tin X-Forwarded-For); sau proxy thì máy chủ phải đặt REMOTE_ADDR đúng (docs/configuration.md).
	 */
	public static function client_bucket( $ip ) {
		$ip = (string) $ip;
		if ( false !== strpos( $ip, ':' ) && false !== ( $bin = @inet_pton( $ip ) ) && 16 === strlen( $bin ) ) return 'v6:' . bin2hex( substr( $bin, 0, 8 ) );
		return 'v4:' . $ip;
	}

	/** Giới hạn tần suất theo IP băm (không lưu IP thô). Trả số giây phải chờ, hoặc 0. */
	public static function throttle() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '';
		$key = 'tol_api_' . substr( hash_hmac( 'sha256', self::client_bucket( $ip ), wp_salt( 'nonce' ) ), 0, 24 );
		$win = (int) floor( time() / 60 );
		$n = get_transient( $key );
		$n = is_array( $n ) && $n[0] === $win ? $n : array( $win, 0 );
		if ( $n[1] >= TOL_Config::api_rate() ) return 60 - ( time() % 60 );
		$n[1]++;
		set_transient( $key, $n, 120 );
		return 0;
	}

	public static function serve( WP_REST_Request $r, $cb ) {
		$wait = self::throttle();
		if ( $wait ) { $res = new WP_REST_Response( array( 'code' => 'rate_limited', 'message' => 'Quá giới hạn tần suất.' ), 429 ); $res->header( 'Retry-After', (string) $wait ); return $res; }
		TOL_Store::maybe_install();
		$out = call_user_func( $cb, $r );
		if ( is_wp_error( $out ) ) return $out;
		// [2026-12-15 04:44 PM Johnny Chu - Chu Hoàng Anh] ON-05 HOTFIX — format=md trả WP_REST_Response (chuỗi Markdown): array_merge với đối tượng ⇒ TypeError ⇒ 500 trên bizcity.vn. Cho đi thẳng, giữ ETag / cache / nosniff.
		if ( $out instanceof WP_REST_Response ) {
			$etag = '"' . sha1( (string) $out->get_data() ) . '"';
			$inm  = (string) $r->get_header( 'if_none_match' );
			$res  = '' !== $inm && in_array( $etag, array_map( 'trim', explode( ',', $inm ) ), true ) ? new WP_REST_Response( null, 304 ) : $out;
			$res->header( 'ETag', $etag );
			$res->header( 'Cache-Control', 'public, max-age=300' );
			$res->header( 'X-Content-Type-Options', 'nosniff' );
			return $res;
		}
		$body = array_merge( array( 'schema_version' => self::SCHEMA ), $out, array( 'meta' => array_merge( self::meta(), isset( $out['meta'] ) ? $out['meta'] : array() ) ) );
		$etag = '"' . sha1( wp_json_encode( $body ) ) . '"';
		$inm = (string) $r->get_header( 'if_none_match' );
		$res = '' !== $inm && in_array( $etag, array_map( 'trim', explode( ',', $inm ) ), true ) ? new WP_REST_Response( null, 304 ) : new WP_REST_Response( $body, 200 );
		$res->header( 'ETag', $etag );
		$res->header( 'Cache-Control', 'public, max-age=300' );
		$res->header( 'X-Content-Type-Options', 'nosniff' );
		return $res;
	}

	/** Độ tươi + nguồn gốc, kèm mọi phản hồi. */
	public static function meta() {
		$a = TOL_Store::active(); $ok = (int) get_option( 'tol_last_success', 0 );
		if ( ! $a ) return array( 'generation' => null, 'stale' => true, 'fallback' => self::fallback() );
		return array(
			'generation' => (int) $a->generation, 'source_sha' => (string) $a->source_sha, 'signature_state' => (string) $a->signature_state,
			'last_success' => $ok ? gmdate( 'Y-m-d\TH:i:s\Z', $ok ) : null, 'stale' => ! $ok || ( time() - $ok ) > TOL_Config::stale_after(),
		);
	}
	/** Artifact tĩnh dự phòng (agent không phụ thuộc website): mẫu đường trong repo nguồn, ghim theo commit. */
	private static function fallback() { return array( 'repo' => TOL_Config::source_repo(), 'path' => 'library/_agent/<library>/<release>.json', 'pin' => 'source_sha của library/manifest.json' ); }

	private static function no_data() { return self::err( 'tol_no_data', 'Chưa có thế hệ dữ liệu đã kiểm — dùng artifact tĩnh library/_agent/ của repo nguồn.', 503, array( 'fallback' => self::fallback() ) ); }

	private static function index() {
		$b = TOL_Store::file( 'library/index.json' );
		$d = null === $b ? null : json_decode( $b, true );
		return is_array( $d ) && isset( $d['repos'] ) && is_array( $d['repos'] ) ? $d : null;
	}

	/** Thư viện + bản (mặc định: bản phát hành mới nhất) ⇒ array( library, release, view ) hoặc WP_Error. Đệm theo thế hệ. */
	public static function view( $library, $release ) {
		$a = TOL_Store::active(); if ( ! $a ) return self::no_data();
		$idx = self::index(); if ( ! $idx ) return self::no_data();
		$library = TOL_Rules::canonical_library( $library ); // [2026-12-27 11:00 PM Johnny Chu - Chu Hoàng Anh] OBM-G4 — ?library=open-backend ⇒ open-silk
		if ( ! $library ) { $ks = array_keys( $idx['repos'] ); sort( $ks ); $library = in_array( 'open-silk', $ks, true ) ? 'open-silk' : ( $ks ? $ks[0] : '' ); }
		if ( ! isset( $idx['repos'][ $library ] ) ) return self::err( 'tol_unknown_library', 'Không có thư viện này.', 404, array( 'libraries' => array_keys( $idx['repos'] ) ) );
		$rels = array_column( $idx['repos'][ $library ]['releases'], 'release' );
		if ( ! $release ) $release = (string) $idx['repos'][ $library ]['latest'];
		if ( ! in_array( $release, $rels, true ) ) return self::err( 'tol_unknown_release', 'Không có bản này (không tra bản khác thay).', 404, array( 'releases' => $rels ) );
		static $mem = array();
		$key = $a->id . ':' . $library . '@' . $release;
		if ( ! isset( $mem[ $key ] ) ) {
			$v = wp_cache_get( $key, 'tol_agent' );
			if ( false === $v ) {
				$b = TOL_Store::file( 'library/_agent/' . $library . '/' . $release . '.json' );
				$d = null === $b ? null : json_decode( $b, true );
				if ( ! is_array( $d ) || TOL_Agent::VIEW !== ( isset( $d['schema_version'] ) ? $d['schema_version'] : '' ) || ! isset( $d['assets'] ) || ! is_array( $d['assets'] ) ) return self::err( 'tol_no_view', 'Thế hệ này chưa có góc nhìn agent cho bản đã chọn.', 404 );
				$assets = array(); $slugs = array();
				foreach ( $d['assets'] as $x ) { $s = TOL_Agent::asset( $x ); if ( $s ) { $assets[] = $s; $slugs[ TOL_Projection::asset_slug( $s['id'] ) ] = count( $assets ) - 1; } }
				$v = array( 'library' => $library, 'release' => $release, 'source_sha' => isset( $d['source_sha'] ) ? (string) $d['source_sha'] : null, 'assets' => $assets, 'slugs' => $slugs );
				wp_cache_set( $key, $v, 'tol_agent', HOUR_IN_SECONDS );
			}
			$mem[ $key ] = $v;
		}
		return $mem[ $key ];
	}

	private static function syn() {
		$b = TOL_Store::file( 'library/_agent/synonyms.json' );
		$d = null === $b ? null : json_decode( $b, true );
		if ( ! is_array( $d ) || ! isset( $d['groups'], $d['stopwords'] ) || ! is_array( $d['groups'] ) || ! is_array( $d['stopwords'] ) ) return array( 'groups' => array(), 'stopwords' => array() );
		$ok = function ( $s ) { return is_string( $s ) && preg_match( '/^[a-z0-9 _.-]{1,40}$/D', $s ); };
		$g = array(); foreach ( $d['groups'] as $x ) if ( is_array( $x ) ) { $x = array_values( array_filter( $x, $ok ) ); if ( $x ) $g[] = $x; }
		// dòng "dùng khi nào": chữ có dấu, chỉ để khớp khi tra (không trả ra ngoài); chặn quá dài và câu giống chỉ dẫn
		$use = array();
		foreach ( isset( $d['use'] ) && is_array( $d['use'] ) ? $d['use'] : array() as $id => $t ) if ( is_string( $t ) && strlen( $t ) <= 600 && ! TOL_Agent::suspicious( $t ) ) $use[ (string) $id ] = $t;
		return array( 'groups' => $g, 'stopwords' => array_values( array_filter( $d['stopwords'], $ok ) ), 'use' => $use );
	}

	private static function scope( $v ) { return array( 'library' => $v['library'], 'release' => $v['release'], 'snapshot' => 'released', 'view_source_sha' => $v['source_sha'] ); }
	/** Bản công khai của một tài sản = bản agent + mã đường + trang (đường chuẩn chung với /developers/). */
	private static function pub( $s, $library ) { return array_merge( $s, array( 'slug' => TOL_Projection::asset_slug( $s['id'] ), 'page' => TOL_Projection::asset_url( $library, $s['id'] ) ) ); }
	private static function filter( $assets, $r ) {
		$k = $r['kind']; $ro = $r['role']; $p = $r['package'];
		return array_values( array_filter( $assets, function ( $a ) use ( $k, $ro, $p ) {
			return ( ! $k || $a['kind'] === $k ) && ( ! $p || $a['package'] === $p ) && ( ! $ro || $a['role']['value'] === $ro || in_array( $ro, isset( $a['role']['secondary'] ) ? $a['role']['secondary'] : array(), true ) );
		} ) );
	}
	private static function paged( $list, $r ) {
		$per = (int) $r['per_page']; $page = (int) $r['page']; $total = count( $list );
		return array( array_slice( $list, ( $page - 1 ) * $per, $per ), array( 'page' => $page, 'per_page' => $per, 'total' => $total, 'total_pages' => (int) ceil( $total / $per ) ) );
	}

	// ── route ─────────────────────────────────────────────────────────────────────────────────
	public static function libraries( WP_REST_Request $r ) {
		if ( ! TOL_Store::active() ) return self::no_data();
		$idx = self::index(); if ( ! $idx ) return self::no_data();
		$out = array(); $names = array_keys( $idx['repos'] ); sort( $names );
		foreach ( $names as $n ) {
			$x = $idx['repos'][ $n ];
			$out[] = array( 'library' => $n, 'latest' => $x['latest'], 'releases' => array_map( function ( $y ) use ( $n ) {
				return array( 'release' => $y['release'], 'head_sha' => $y['head_sha'], 'counts' => $y['counts'], 'packages' => $y['packages'], 'agent_view' => null !== TOL_Store::file( 'library/_agent/' . $n . '/' . $y['release'] . '.json' ) );
			}, $x['releases'] ), 'merged' => isset( $x['merged'] ) ? array( 'head_sha' => $x['merged']['head_sha'], 'base_release' => $x['merged']['base_release'], 'counts' => $x['merged']['counts'], 'note' => 'đã merge, chưa phát hành — agent mặc định dùng bản phát hành' ) : null );
		}
		return array( 'data' => $out );
	}

	public static function assets( WP_REST_Request $r ) {
		$v = self::view( $r['library'], $r['release'] ); if ( is_wp_error( $v ) ) return $v;
		list( $rows, $pg ) = self::paged( self::filter( $v['assets'], $r ), $r );
		$lib = $v['library'];
		return array( 'data' => array_map( function ( $s ) use ( $lib ) { return TOL_Rest::pub_row( $s, $lib ); }, $rows ), 'meta' => array_merge( self::scope( $v ), array( 'pagination' => $pg ) ) );
	}
	public static function pub_row( $s, $lib ) { return self::pub( $s, $lib ); }

	public static function asset( WP_REST_Request $r ) {
		$v = self::view( $r['library'], $r['release'] ); if ( is_wp_error( $v ) ) return $v;
		if ( ! isset( $v['slugs'][ $r['id'] ] ) ) return self::err( 'tol_unknown_asset', 'Không có tài sản này ở bản đã chọn.', 404 );
		return array( 'data' => self::pub( $v['assets'][ $v['slugs'][ $r['id'] ] ], $v['library'] ), 'meta' => self::scope( $v ) );
	}

	/** Dòng thời gian phiên bản: có mặt + chữ ký ở từng bản phát hành; thay đổi từ biên nhận (bizcity_symbol_changes@1, số PR gộp). */
	public static function versions( WP_REST_Request $r ) {
		$idx = self::index(); if ( ! $idx || ! TOL_Store::active() ) return self::no_data();
		$lib = $r['library'] ? TOL_Rules::canonical_library( $r['library'] ) : 'open-silk'; // [2026-12-27 11:00 PM Johnny Chu - Chu Hoàng Anh] OBM-G4
		if ( ! isset( $idx['repos'][ $lib ] ) ) return self::err( 'tol_unknown_library', 'Không có thư viện này.', 404 );
		$id = null; $rows = array();
		foreach ( $idx['repos'][ $lib ]['releases'] as $y ) {
			$v = self::view( $lib, $y['release'] );
			if ( is_wp_error( $v ) ) { $rows[] = array( 'release' => $y['release'], 'present' => null, 'note' => 'không có góc nhìn agent cho bản này' ); continue; }
			$i = isset( $v['slugs'][ $r['id'] ] ) ? $v['slugs'][ $r['id'] ] : null;
			if ( null !== $i ) $id = $v['assets'][ $i ]['id'];
			$ch = array();
			// tên tệp biên nhận có ".." (from..to) ⇒ mẫu riêng; đọc theo đường trong tập tệp đã kiểm (tra CSDL, không chạm hệ tệp)
			if ( null !== $i && ! empty( $y['changes']['file'] ) && preg_match( '~^' . preg_quote( $lib, '~' ) . '/changes/[0-9A-Za-z+-][0-9A-Za-z.+-]{0,39}\.\.[0-9A-Za-z+-][0-9A-Za-z.+-]{0,39}\.json$~D', $y['changes']['file'] ) ) {
				$c = json_decode( (string) TOL_Store::file( 'library/' . $y['changes']['file'] ), true );
				foreach ( isset( $c['changes'] ) && is_array( $c['changes'] ) ? $c['changes'] : array() as $x ) {
					if ( isset( $x['id'] ) && $x['id'] === $id ) $ch[] = array( 'type' => (string) $x['type'], 'from' => (string) $y['changes']['from'], 'prs' => isset( $x['evidence']['prs'] ) ? array_values( array_filter( (array) $x['evidence']['prs'], 'is_int' ) ) : array() );
				}
			}
			$rows[] = array( 'release' => $y['release'], 'present' => null !== $i, 'signature' => null !== $i ? $v['assets'][ $i ]['signature'] : null, 'changes' => $ch );
		}
		if ( null === $id ) return self::err( 'tol_unknown_asset', 'Không có tài sản này ở bản nào.', 404 );
		return array( 'data' => array( 'id' => $id, 'slug' => $r['id'], 'library' => $lib, 'versions' => $rows ) );
	}

	private static function run_search( WP_REST_Request $r, $agent ) {
		$v = self::view( $r['library'], $r['release'] ); if ( is_wp_error( $v ) ) return $v;
		$res = TOL_Agent::search( $v['assets'], (string) $r['q'], self::syn(), array( 'kind' => $r['kind'], 'role' => $r['role'], 'package' => $r['package'], 'limit' => $r['limit'] ) );
		$by = array(); foreach ( $v['assets'] as $s ) $by[ $s['id'] ] = $s;
		$lib = $v['library'];
		$data = array_map( function ( $x ) use ( $by, $agent, $lib ) {
			$s = $by[ $x['id'] ];
			return array_merge( $x, array( 'slug' => TOL_Projection::asset_slug( $x['id'] ), 'asset' => $agent ? $s : TOL_Rest::pub_row( $s, $lib ) ) );
		}, $res );
		return array( 'search_version' => TOL_Agent::SEARCH, 'data' => $data, 'meta' => array_merge( self::scope( $v ), array( 'match' => $data ? $data[0]['match'] : 'none', 'note' => 'partial = chỉ khớp một phần câu tra; không thấy ≠ không có (tra mã nguồn ở đúng bản)' ) ) );
	}
	public static function search( WP_REST_Request $r ) { return self::run_search( $r, false ); }

	/** Agent: chỉ bản tuần tự hoá agent + notice; không trang, không feed. */
	public static function agent_search( WP_REST_Request $r ) {
		$o = self::run_search( $r, true );
		return is_wp_error( $o ) ? $o : array_merge( array( 'notice' => TOL_Agent::NOTICE ), $o );
	}
	// [2026-12-15 03:31 PM Johnny Chu - Chu Hoàng Anh] ON-05 — đọc tệp _neuralese-*.json của thế hệ đang hoạt động; tệp sai khuôn bị bỏ cả tệp (không đọc một phần).
	private static function neuralese() {
		static $mem = null;
		if ( null !== $mem ) return $mem;
		$a = TOL_Store::active();
		if ( ! $a ) return $mem = array();
		$lists = array();
		foreach ( TOL_Store::file_paths( (int) $a->id ) as $p ) if ( preg_match( TOL_Neuralese::FILE_RE, $p ) ) $lists[] = TOL_Neuralese::parse( TOL_Store::file( $p ) );
		return $mem = TOL_Neuralese::merge( $lists );
	}
	/** [2026-12-15 04:34 PM Johnny Chu - Chu Hoàng Anh] ON-05 — trả Markdown thô (text/markdown) cho agent/silks/…?format=md; lỗi vẫn là JSON. */
	public static function serve_md( $served, $result, $request ) {
		if ( $served || 'md' !== $request->get_param( 'format' ) || ( 0 !== strpos( (string) $request->get_route(), '/' . self::NS . '/agent/silks/' ) && 0 !== strpos( (string) $request->get_route(), '/' . self::NS . '/agent/frameworks/' ) && 0 !== strpos( (string) $request->get_route(), '/' . self::NS . '/agent/contracts/' ) && 0 !== strpos( (string) $request->get_route(), '/' . self::NS . '/agent/evidence/' ) && 0 !== strpos( (string) $request->get_route(), '/' . self::NS . '/agent/failure-maps/' ) ) || /* [2026-12-15 08:04 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-10 — cả route framework */ ! $result instanceof WP_REST_Response || ! is_string( $result->get_data() ) ) return $served;
		if ( ! headers_sent() ) header( 'Content-Type: text/markdown; charset=utf-8' );
		echo $result->get_data(); // phpcs:ignore WordPress.Security.EscapeOutput -- văn bản thuần đã kiểm khuôn (TOL_Neuralese::parse).
		return true;
	}
	// [2026-12-15 08:04 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-10 — đọc tệp frameworks-*.json của thế hệ đang hoạt động (sai khuôn ⇒ bỏ cả tệp); bản mới nhất trước
	private static function frameworks() {
		static $mem = null;
		if ( null !== $mem ) return $mem;
		$a = TOL_Store::active();
		if ( ! $a ) return $mem = array();
		$lists = array();
		foreach ( TOL_Store::file_paths( (int) $a->id ) as $p ) if ( preg_match( TOL_Neuralese::FW_FILE_RE, $p ) ) $lists[] = TOL_Neuralese::parse_frameworks( TOL_Store::file( $p ) );
		$all = array_values( TOL_Neuralese::merge( $lists ) );
		usort( $all, function ( $x, $y ) { return version_compare( $y['version'], $x['version'] ); } );
		return $mem = $all;
	}
	// [2026-12-15 09:22 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-11 — đọc tệp contracts-*.json của thế hệ đang hoạt động (sai khuôn ⇒ bỏ cả tệp); ref tăng dần
	private static function contracts() {
		static $mem = null;
		if ( null !== $mem ) return $mem;
		$a = TOL_Store::active();
		if ( ! $a ) return $mem = array();
		$lists = array();
		foreach ( TOL_Store::file_paths( (int) $a->id ) as $p ) if ( preg_match( TOL_Neuralese::CT_FILE_RE, $p ) ) $lists[] = TOL_Neuralese::parse_contracts( TOL_Store::file( $p ) );
		return $mem = array_values( TOL_Neuralese::merge( $lists ) );
	}
	public static function agent_contracts( WP_REST_Request $r ) {
		if ( ! TOL_Store::active() ) return self::no_data();
		$rows = array_map( array( 'TOL_Neuralese', 'contract_row' ), array_slice( self::contracts(), 0, (int) $r['limit'] ) );
		return array( 'notice' => TOL_Neuralese::NOTICE, 'status' => $rows ? 'OK' : 'NOT_FOUND', 'data' => $rows, 'meta' => array( 'next' => 'agent/contracts/{owner}/{repo}/{id}?level=essence&budget=N' ) );
	}
	public static function agent_contract( WP_REST_Request $r ) {
		if ( ! TOL_Store::active() ) return self::no_data();
		$ref = "{$r['owner']}/{$r['repo']}:{$r['id']}"; $it = null;
		foreach ( self::contracts() as $c ) if ( $c['ref'] === $ref ) { $it = $c; break; }
		if ( null === $it ) return self::err( 'tol_unknown_contract', 'Không có hợp đồng này (chưa công bố, hoặc schema không đạt khuôn).', 404 );
		$sel = TOL_Neuralese::select( $it, (string) $r['level'], null === $r['budget'] ? null : (int) $r['budget'] );
		if ( 'md' === $r['format'] ) return new WP_REST_Response( TOL_Neuralese::markdown( $it, $sel ), 200 );
		return array( 'notice' => TOL_Neuralese::NOTICE, 'data' => array_merge( TOL_Neuralese::contract_row( $it ), array( 'source_digest' => $it['source_digest'], 'delivery' => $sel ) ) );
	}
	// [2026-12-15 10:53 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-11 — evidence + failure: cùng bộ đọc và cùng hai handler chung
	private static function lib_assets( $kind ) {
		static $mem = array();
		if ( isset( $mem[ $kind ] ) ) return $mem[ $kind ];
		$a = TOL_Store::active();
		if ( ! $a ) return $mem[ $kind ] = array();
		$lists = array(); $re = TOL_Neuralese::ASSET_KINDS[ $kind ]['file'];
		foreach ( TOL_Store::file_paths( (int) $a->id ) as $p ) if ( preg_match( $re, $p ) ) $lists[] = TOL_Neuralese::parse_assets( $kind, TOL_Store::file( $p ) );
		return $mem[ $kind ] = array_values( TOL_Neuralese::merge( $lists ) );
	}
	private static function asset_list( $kind, WP_REST_Request $r ) {
		if ( ! TOL_Store::active() ) return self::no_data();
		$rows = array_map( function ( $it ) use ( $kind ) { return TOL_Neuralese::asset_row( $kind, $it ); }, array_slice( self::lib_assets( $kind ), 0, (int) $r['limit'] ) );
		return array( 'notice' => TOL_Neuralese::NOTICE, 'status' => $rows ? 'OK' : 'NOT_FOUND', 'data' => $rows, 'meta' => array( 'next' => 'agent/' . TOL_Neuralese::ASSET_KINDS[ $kind ]['route'] . '/{owner}/{repo}/{id}?level=essence&budget=N' ) );
	}
	private static function asset_one( $kind, WP_REST_Request $r, $code, $msg ) {
		if ( ! TOL_Store::active() ) return self::no_data();
		$ref = "{$r['owner']}/{$r['repo']}:{$r['id']}"; $it = null;
		foreach ( self::lib_assets( $kind ) as $c ) if ( $c['ref'] === $ref ) { $it = $c; break; }
		if ( null === $it ) return self::err( $code, $msg, 404 );
		$sel = TOL_Neuralese::select( $it, (string) $r['level'], null === $r['budget'] ? null : (int) $r['budget'] );
		if ( 'md' === $r['format'] ) return new WP_REST_Response( TOL_Neuralese::markdown( $it, $sel ), 200 );
		return array( 'notice' => TOL_Neuralese::NOTICE, 'data' => array_merge( TOL_Neuralese::asset_row( $kind, $it ), array( 'source_digest' => $it['source_digest'], 'delivery' => $sel ) ) );
	}
	public static function agent_evidences( WP_REST_Request $r ) { return self::asset_list( 'evidence', $r ); }
	public static function agent_evidence( WP_REST_Request $r ) { return self::asset_one( 'evidence', $r, 'tol_unknown_evidence', 'Không có phiếu này (chưa công bố, quá 5 phiếu mới nhất của nhóm, hoặc sai khuôn).' ); }
	public static function agent_failure_maps( WP_REST_Request $r ) { return self::asset_list( 'failure', $r ); }
	public static function agent_failure_map( WP_REST_Request $r ) { return self::asset_one( 'failure', $r, 'tol_unknown_failure_map', 'Không có bản đồ lỗi này (chưa công bố hoặc sai khuôn).' ); }
	public static function agent_frameworks( WP_REST_Request $r ) {
		if ( ! TOL_Store::active() ) return self::no_data();
		$rows = array_map( array( 'TOL_Neuralese', 'framework_row' ), array_slice( self::frameworks(), 0, (int) $r['limit'] ) );
		return array( 'notice' => TOL_Neuralese::NOTICE, 'status' => $rows ? 'OK' : 'NOT_FOUND', 'data' => $rows, 'meta' => array( 'next' => 'agent/frameworks/{owner}/{repo}/{id}?level=essence&budget=N' ) );
	}
	public static function agent_framework( WP_REST_Request $r ) {
		if ( ! TOL_Store::active() ) return self::no_data();
		$ref = "{$r['owner']}/{$r['repo']}:{$r['id']}"; $it = null;
		foreach ( self::frameworks() as $f ) if ( $f['ref'] === $ref ) { $it = $f; break; }
		if ( null === $it ) return self::err( 'tol_unknown_framework', 'Không có bản phát hành này (chưa công bố, hoặc không phải bản ổn định có release-manifest.json).', 404 );
		$sel = TOL_Neuralese::select( $it, (string) $r['level'], null === $r['budget'] ? null : (int) $r['budget'] );
		if ( 'md' === $r['format'] ) return new WP_REST_Response( TOL_Neuralese::markdown( $it, $sel ), 200 );
		return array( 'notice' => TOL_Neuralese::NOTICE, 'data' => array_merge( TOL_Neuralese::framework_row( $it ), array( 'source_digest' => $it['source_digest'], 'delivery' => $sel ) ) );
	}
	/** [2026-12-15 04:34 PM Johnny Chu - Chu Hoàng Anh] ON-05 — mục Open Library cho llms.txt của site (open-hub gọi qua filter bizcity_open_hub_llms_sections). */
	public static function llms_lines( $lines = array() ) {
		if ( ! TOL_Store::active() ) return $lines;
		return array_merge( (array) $lines, TOL_Neuralese::llms_lines( self::neuralese(), rest_url( self::NS . '/' ) ), TOL_Neuralese::llms_framework_lines( self::frameworks(), rest_url( self::NS . '/' ) ), TOL_Neuralese::llms_contract_lines( self::contracts(), rest_url( self::NS . '/' ) ), TOL_Neuralese::llms_asset_lines( 'evidence', self::lib_assets( 'evidence' ), rest_url( self::NS . '/' ) ), TOL_Neuralese::llms_asset_lines( 'failure', self::lib_assets( 'failure' ), rest_url( self::NS . '/' ) ) ); // [2026-12-15 09:22 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-11 // [2026-12-15 08:04 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-10
	}
	public static function agent_silks( WP_REST_Request $r ) {
		if ( ! TOL_Store::active() ) return self::no_data();
		$data = TOL_Neuralese::search( TOL_Silk_Page::items(), self::neuralese(), (string) $r['q'], (int) $r['limit'] );
		return array( 'notice' => TOL_Neuralese::NOTICE, 'status' => $data ? 'OK' : 'NOT_FOUND', 'data' => $data, 'meta' => array( 'next' => 'agent/silks/{owner}/{repo}/{id}?level=essence&budget=N' ) );
	}
	public static function agent_silk( WP_REST_Request $r ) {
		if ( ! TOL_Store::active() ) return self::no_data();
		$all = self::neuralese(); $ref = "{$r['owner']}/{$r['repo']}:{$r['id']}";
		if ( ! isset( $all[ $ref ] ) ) return self::err( 'tol_unknown_silk', 'Không có phép chiếu cho sợi này (chưa công bố hoặc chưa có đồng ý).', 404 );
		$it = $all[ $ref ];
		if ( 'workflow' === $r['view'] ) { // [2026-12-15 07:07 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-09 — khung nhìn mục Luồng; sợi không có Luồng ⇒ 404, không trả sợi thay
			$it = TOL_Neuralese::workflow_view( $it );
			if ( null === $it ) return self::err( 'tol_no_workflow', 'Sợi này không có mục Luồng (hoặc thư viện chưa công bố khung nhìn luồng).', 404 );
		}
		$sel = TOL_Neuralese::select( $it, (string) $r['level'], null === $r['budget'] ? null : (int) $r['budget'] );
		if ( 'md' === $r['format'] ) return new WP_REST_Response( TOL_Neuralese::markdown( $it, $sel ), 200 ); // [2026-12-15 04:34 PM Johnny Chu - Chu Hoàng Anh] ON-05 — Markdown, cùng select()
		return array( 'notice' => TOL_Neuralese::NOTICE, 'data' => array_merge( TOL_Neuralese::card_row( $it ), array( 'asset_type' => 'workflow' === $r['view'] ? 'workflow' : 'business-silk', 'constraints' => $it['constraints'], 'source_digest' => $it['source_digest'], 'sources_pinned_at' => $it['sources_pinned_at'], 'concepts' => $it['concepts'], 'aliases' => $it['aliases'], 'delivery' => $sel ) ) );
	}
	public static function agent_asset( WP_REST_Request $r ) {
		$v = self::view( $r['library'], $r['release'] ); if ( is_wp_error( $v ) ) return $v;
		if ( ! isset( $v['slugs'][ $r['id'] ] ) ) return self::err( 'tol_unknown_asset', 'Không có tài sản này ở bản đã chọn (không tra bản khác thay).', 404 );
		return array( 'notice' => TOL_Agent::NOTICE, 'data' => $v['assets'][ $v['slugs'][ $r['id'] ] ], 'meta' => self::scope( $v ) );
	}

	/** Dòng hoạt động công khai (cộng đồng — KHÔNG dành cho agent): trường đã chiếu, link nguồn dựng từ locator. */
	public static function activity( WP_REST_Request $r ) {
		if ( ! TOL_Store::active() ) return self::no_data();
		$bad = self::known_repo( $r ); if ( $bad ) return $bad;
		// [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — chỉ lọc dòng hoạt động trên tập live tính sẵn (không chạy compute / lọc replay mỗi lượt gọi)
		$o = array( 'now' => time(), 'tz' => TOL_Config::display_tz(), 'window' => $r['window'], 'repo' => (string) $r['repo'], 'kind' => (string) $r['kind'], 'verified' => (bool) $r['verified'] );
		list( $range ) = TOL_Metrics::range( $o['window'], $o['now'], $o['tz'] );
		$m = array( 'feed' => TOL_Metrics::feed( TOL_Store::live_events(), $o ), 'window' => $o['window'], 'range' => $range, 'tz' => $o['tz'] );
		list( $rows, $pg ) = self::paged( $m['feed'], $r );
		return array( 'data' => array_map( function ( $e ) {
			return array( 'event_id' => $e->event_id, 'event_type' => $e->event_type, 'occurred_at' => $e->occurred_at, 'repo_slug' => $e->repo_slug, 'asset_ids' => $e->asset_ids,
				'pr_number' => $e->pr_number, 'release' => $e->release, 'public_actor_ids' => $e->public_actor_ids, 'provenance' => $e->provenance, 'verification_state' => $e->verification_state,
				'summary' => TOL_Community::show_summary( $e ) ? $e->summary : null, 'source' => TOL_Community::source_url( $e ) );
		}, $rows ), 'meta' => array( 'window' => $m['window'], 'range' => $m['range'], 'tz' => $m['tz'], 'pagination' => $pg ) );
	}

	public static function metrics( WP_REST_Request $r ) {
		if ( ! TOL_Store::active() ) return self::no_data();
		$bad = self::known_repo( $r ); if ( $bad ) return $bad;
		$m = TOL_Community::metrics( array( 'window' => $r['window'], 'repo' => (string) $r['repo'] ) );
		unset( $m['feed'] );
		// [2026-12-11 07:32 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — runtime tự khai (bol_runtime@1), khối riêng; measured false ⇒ "chưa đo"
		$m['runtime'] = TOL_Runtime::board( TOL_Community::runtime(), array( 'now' => time(), 'tz' => TOL_Config::display_tz(), 'window' => $r['window'], 'repo' => (string) $r['repo'], 'limit' => 10 ) );
		if ( $m['runtime']['measured'] ) $m['not_measured'] = array_values( array_diff( $m['not_measured'], array( 'runtime_calls' ) ) );
		return array( 'data' => $m );
	}

	/** [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — tham số repo phải là repo trong repos.json đã kiểm (rà bảo mật: repo tuỳ ý ⇒ khoá đệm vô hạn). */
	private static function known_repo( WP_REST_Request $r ) {
		$repo = (string) $r['repo'];
		if ( '' === $repo || in_array( $repo, TOL_Catalog::repos(), true ) ) return null;
		return self::err( 'tol_unknown_repo', 'Repo không thuộc danh sách theo dõi.', 404, array( 'repos' => array_values( TOL_Catalog::repos() ) ) );
	}
}
