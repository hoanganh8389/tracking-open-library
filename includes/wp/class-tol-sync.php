<?php
/**
 * [2026-12-11 05:19 PM Johnny Chu - Chu Hoàng Anh] LCL-C03 — đồng bộ CHỈ ĐỌC từ bizcity-platform (R-LM-1…7):
 *   1. tải library/manifest.json ở nhánh BOL_SOURCE_REF (máy chủ trong danh sách cho phép, https)
 *   2. kiểm khuôn + luật (TOL_Rules::check_manifest), đúng repo phát, thế hệ không lùi
 *   3. chữ ký bằng khoá tin cậy lấy từ wp-config (BOL_TRUSTED_KEYS) hoặc khoá nhúng trong plugin (TOL_Config::BUILTIN_TRUSTED_KEYS, [2026-12-11 09:39 PM Johnny Chu - Chu Hoàng Anh] Q-LCL-12) — KHÔNG từ manifest. UNSIGNED chỉ nhận khi BOL_ALLOW_UNSIGNED và môi trường KHÔNG phải production (ADR-0004 qđ 4; huy hiệu "chưa ký")
 *   4. tải từng tệp GHIM theo source_sha (bất biến, không lệch CDN), kiểm cỡ + sha256 (R-LM-5)
 *   5. ghi thế hệ + tệp trong một giao dịch rồi mới bật active; hỏng bất cứ bước nào ⇒ giữ thế hệ cũ, ghi STALE / QUARANTINED
 *   6. nạp sự kiện library/_activity/*.jsonl vào sổ cục bộ (chỉ thêm) → replay → upsert CPT
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Sync {
	const MANIFEST = 'library/manifest.json';

	/** Tải một URL; trả chuỗi thân hoặc WP_Error. */
	/** [2026-12-26 12:21 PM Johnny Chu - Chu Hoàng Anh] LCL-PIN-COMMIT — URL API GitHub đổi tên nhánh ra commit (thuần, test gọi thẳng). null nếu nguồn không phải raw.githubusercontent.com hoặc ref đã là commit. */
	public static function commit_api_url( $base, $ref ) {
		if ( preg_match( '/^[0-9a-f]{40}$/D', $ref ) ) return null;
		if ( ! preg_match( '~^https://raw\.githubusercontent\.com/([A-Za-z0-9-]{1,39})/([A-Za-z0-9._-]{1,100})/$~D', $base, $m ) ) return null;
		return 'https://api.github.com/repos/' . $m[1] . '/' . $m[2] . '/commits/' . $ref; // ref đã qua source_ref(): [A-Za-z0-9._/-]
	}

	/** Hỏi GitHub commit của nhánh; chỉ nhận đúng 40 ký tự hex. Mọi lỗi ⇒ trả lại tên nhánh (hành vi trước 0.24.1). Máy chủ api.github.com cố định trong mã, không theo BOL_ALLOWED_HOSTS: nó chỉ trả một mã commit, nội dung vẫn kiểm bằng chữ ký. */
	public static function resolve_ref( $base, $ref ) {
		$api = self::commit_api_url( $base, $ref );
		if ( ! $api ) return $ref;
		$res = wp_safe_remote_get( $api, array( 'timeout' => 10, 'redirection' => 0, 'limit_response_size' => 100, 'headers' => array( 'Accept' => 'application/vnd.github.sha', 'User-Agent' => 'tracking-open-library/' . TOL_VERSION ) ) );
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) return $ref;
		$sha = trim( (string) wp_remote_retrieve_body( $res ) );
		return preg_match( '/^[0-9a-f]{40}$/D', $sha ) ? $sha : $ref;
	}

	public static function get( $url, $max ) {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( 0 !== strpos( $url, 'https://' ) || ! in_array( $host, TOL_Config::allowed_hosts(), true ) ) return new WP_Error( 'tol_host', "máy chủ ngoài danh sách cho phép: $host" );
		$res = wp_safe_remote_get( $url, array( 'timeout' => 20, 'redirection' => 0, 'limit_response_size' => $max + 1, 'headers' => array( 'Accept' => 'application/json' ) ) );
		if ( is_wp_error( $res ) ) return $res;
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( 200 !== $code ) return new WP_Error( 'tol_http', "HTTP $code: $url" );
		$body = wp_remote_retrieve_body( $res );
		if ( strlen( $body ) > $max ) return new WP_Error( 'tol_size', "quá cỡ: $url" );
		return $body;
	}

	/**
	 * Kiểm manifest (thuần, không mạng / CSDL — test gọi thẳng). Trả array( trạng thái, lỗi[] ).
	 * trạng thái: VERIFIED | UNSIGNED (nhận được) | QUARANTINED | UNTRUSTED_KEY | REVOKED_KEY | WRONG_PUBLISHER | BAD_SIGNATURE | UNSIGNED_REFUSED
	 */
	public static function judge( $m, $trusted, $allow_unsigned, $repo_slug, $active_generation, $active_scope ) {
		$errs = array();
		foreach ( TOL_Rules::check_manifest( $m ) as $x ) $errs[] = "{$x['rule']}: {$x['message']}";
		if ( $errs ) return array( 'QUARANTINED', $errs );
		if ( $m->repo_slug !== $repo_slug || $m->publisher->repo_slug !== $repo_slug ) return array( 'QUARANTINED', array( "manifest của {$m->repo_slug}, cần $repo_slug" ) );
		if ( $active_generation && $m->generation < $active_generation ) return array( 'QUARANTINED', array( "thế hệ lùi {$m->generation} < $active_generation (chặn rollback)" ) );
		if ( $active_generation && $m->generation === $active_generation && $m->scope_hash !== $active_scope ) return array( 'QUARANTINED', array( "cùng thế hệ {$m->generation} mà scope_hash khác" ) );
		$sig = TOL_Rules::signature_state( $m, $trusted );
		if ( 'VERIFIED' === $sig ) return array( 'VERIFIED', array() );
		if ( 'UNSIGNED' === $sig ) return $allow_unsigned ? array( 'UNSIGNED', array() ) : array( 'UNSIGNED_REFUSED', array( 'manifest chưa ký — production chỉ nhận thế hệ VERIFIED (ADR-0004 qđ 4, cần BOL_TRUSTED_KEYS); staging nhận được khi BOL_ALLOW_UNSIGNED và WP_ENVIRONMENT_TYPE khác production' ) );
		return array( $sig, array( "chữ ký: $sig" ) );
	}

	public static function run( $force = false ) {
		TOL_Store::maybe_install();
		// [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — khoá nguyên tử GET_LOCK (rà bảo mật: transient get/set có khe chạy đua)
		if ( ! TOL_Store::lock( 'tol_sync' ) ) return array( 'status' => 'busy', 'message' => 'Một lần đồng bộ khác đang chạy.' );
		try { $r = self::run_locked( $force ); } finally { TOL_Store::unlock( 'tol_sync' ); }
		update_option( 'tol_last_sync', array( 'at' => time(), 'status' => $r['status'], 'message' => $r['message'] ), false );
		if ( in_array( $r['status'], array( 'active', 'unchanged' ), true ) ) update_option( 'tol_last_success', time(), false ); // [2026-12-11 05:55 PM Johnny Chu - Chu Hoàng Anh] LCL-C04 — độ tươi công khai
		return $r;
	}

	private static function run_locked( $force ) {
		$base = TOL_Config::source_base();
		// [2026-12-26 12:21 PM Johnny Chu - Chu Hoàng Anh] LCL-PIN-COMMIT — tên nhánh đổi ra commit trước khi tải manifest: bản cache của raw.githubusercontent theo tên nhánh có thể cũ (bizcity.vn 2026-12-26 nhận thế hệ 46 khi main đã là 48). Không đổi được thì dùng tên nhánh như cũ.
		$ref  = self::resolve_ref( $base, TOL_Config::source_ref() );
		$raw  = self::get( $base . $ref . '/' . self::MANIFEST, 512 * 1024 );
		if ( is_wp_error( $raw ) ) { TOL_Store::record_failure( 'stale', array( $raw->get_error_message() ) ); return array( 'status' => 'stale', 'message' => $raw->get_error_message() ); }
		$m = TOL_Json::decode( $raw, $ok );
		if ( ! $ok || ! ( $m instanceof stdClass ) ) { TOL_Store::record_failure( 'quarantined', array( 'manifest không phải JSON object' ) ); return array( 'status' => 'quarantined', 'message' => 'manifest không phải JSON' ); }
		$act = TOL_Store::active();
		list( $state, $errs ) = self::judge( $m, TOL_Config::trusted_keys(), TOL_Config::allow_unsigned(), TOL_Config::source_repo(), $act ? (int) $act->generation : 0, $act ? $act->scope_hash : '' );
		if ( $errs ) { TOL_Store::record_failure( 'quarantined', $errs, $m, $state ); return array( 'status' => 'quarantined', 'message' => implode( '; ', $errs ) ); }
		if ( ! $force && $act && (int) $act->generation === $m->generation && $act->source_sha === $m->source_sha ) return array( 'status' => 'unchanged', 'message' => "thế hệ {$m->generation} đã dùng ($state)" );
		// tải tệp ghim theo commit
		$files = array(); $total = 0; $errs = array();
		foreach ( $m->files as $f ) {
			$total += $f->size;
			if ( $total > TOL_Config::max_sync_bytes() ) { $errs[] = 'tổng cỡ vượt BOL_MAX_SYNC_BYTES'; break; }
			$b = self::get( $base . $m->source_sha . '/' . $f->path, $f->size );
			if ( is_wp_error( $b ) ) { $errs[] = $b->get_error_message(); break; }
			if ( $e = TOL_Rules::check_file( $f, $b ) ) { $errs[] = "R-LM-5 $e"; break; }
			$files[ $f->path ] = array( 'sha256' => $f->sha256, 'body' => $b );
		}
		// tệp có khuôn: phải giải mã được, và sự kiện phải qua luật
		$events = array();
		if ( ! $errs ) {
			foreach ( $files as $path => $f ) {
				if ( '.jsonl' === substr( $path, -6 ) ) {
					try { foreach ( TOL_Rules::parse_events( $f['body'] ) as $e ) $events[] = $e; } catch ( Exception $x ) { $errs[] = "$path: " . $x->getMessage(); }
				} elseif ( '.json' === substr( $path, -5 ) ) {
					TOL_Json::decode( $f['body'], $okj ); if ( ! $okj ) $errs[] = "$path: không phải JSON";
				}
			}
			$cb = TOL_Rules::check_batch( $events );
			foreach ( array_merge( $cb['errors'], $cb['conflicts'] ) as $x ) $errs[] = "sổ phát [{$x['index']}] {$x['rule']}: {$x['message']}";
			if ( ! isset( $files['library/repos.json'] ) ) $errs[] = 'thiếu library/repos.json';
		}
		if ( $errs ) { TOL_Store::record_failure( 'quarantined', $errs, $m, $state ); return array( 'status' => 'quarantined', 'message' => implode( '; ', array_slice( $errs, 0, 3 ) ) ); }
		$gid = TOL_Store::activate( $m, $state, $files );
		if ( is_wp_error( $gid ) ) { TOL_Store::record_failure( 'stale', array( $gid->get_error_message() ), $m, $state ); return array( 'status' => 'stale', 'message' => $gid->get_error_message() ); }
		$n = 0; foreach ( $events as $e ) if ( 'added' === TOL_Store::add_event( $e, 'sync' ) ) $n++;
		$p = TOL_Projection::refresh();
		return array( 'status' => 'active', 'message' => "thế hệ {$m->generation} @ " . substr( $m->source_sha, 0, 8 ) . " ($state): " . count( $files ) . " tệp, thêm $n sự kiện, projection " . substr( $p['hash'], 7, 12 ) );
	}
}
