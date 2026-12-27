<?php
/**
 * [2026-12-11 05:19 PM Johnny Chu - Chu Hoàng Anh] LCL-C03 — luật hợp đồng bizcity_library_activity@1 / bizcity_library_manifest@1, port 1-1 từ
 * [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — mọi regex neo "$" thêm cờ D: PCRE cho "$" khớp trước "\n" cuối, RegExp của JS thì không ⇒ trước đây PHP nhận "abc\n" mà Node từ chối (lệch bộ kiểm, lọt giá trị có xuống dòng).
 * bizcity-platform tools/library-activity.mjs (R-LA-2…13, R-LM-2…7). Chạy cùng vector của bizcity-platform (tests/run.php) để hai bên không lệch.
 * Không phụ thuộc WordPress.
 *
 * @package TrackingOpenLibrary
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'TOL_CLI' ) ) exit;

final class TOL_Rules {

	// [2026-12-27 11:00 PM Johnny Chu - Chu Hoàng Anh] OBM-G4 — bí danh repo (bizcity-platform schema/repo-alias, cùng quy tắc tools/lib/repo-alias.mjs): GitHub đổi tên open-silk ⇒ open-backend,
	//   repo_id giữ nguyên; khoá chuẩn (open-silk) giữ cho thư viện, Silk ID và tệp library/. schema/repo-aliases.json là bản sao (T32).
	private static $aliases = null;
	/** 'owner/tên' mới ⇒ 'owner/tên' chuẩn; không có bí danh ⇒ giữ nguyên. */
	public static function canonical_slug( $slug ) {
		if ( null === self::$aliases ) {
			$j = json_decode( (string) @file_get_contents( dirname( __DIR__, 2 ) . '/schema/repo-aliases.json' ), true );
			self::$aliases = is_array( $j ) && isset( $j['aliases'] ) && is_array( $j['aliases'] ) ? $j['aliases'] : array();
		}
		return is_string( $slug ) && isset( self::$aliases[ $slug ] ) ? self::$aliases[ $slug ] : $slug;
	}
	/** Tên thư viện ngắn (open-backend) ⇒ tên chuẩn (open-silk); cùng chủ repo với bảng bí danh. */
	public static function canonical_library( $lib ) {
		if ( ! is_string( $lib ) || '' === $lib ) return $lib;
		self::canonical_slug( '' );
		foreach ( self::$aliases as $from => $to ) {
			$f = explode( '/', $from ); $t = explode( '/', $to );
			if ( end( $f ) === $lib ) return end( $t );
		}
		return $lib;
	}
	const MAX_EVENT_BYTES = 8192;
	const SKEW_SECONDS    = 300;
	const SHA_RE          = '/^[0-9a-f]{40}$/D';

	private static $schema = null;

	public static function schema() {
		if ( null === self::$schema ) self::$schema = TOL_Json::decode( file_get_contents( TOL_DIR . 'schema/library-activity.schema.json' ) );
		return self::$schema;
	}

	/** LEAKS (R-VR-9) + email + ký tự điều khiển / ẩn / U+FFFD — cùng danh sách với UNSAFE của bizcity-platform. */
	public static function unsafe_patterns() {
		return array(
			array( '~[a-z][a-z0-9+.-]*://[^\s/:@]+:[^\s/@]+@~iu', 'DSN / URL có mật khẩu' ),
			array( '~\b[A-Z0-9_]*(TOKEN|SECRET|PASSWORD|PASSWD|API_KEY|PRIVATE_KEY|ACCESS_KEY)[A-Z0-9_]*=\S~iu', 'gán bí mật' ),
			array( '~\beyJ[A-Za-z0-9_-]{8,}\.[A-Za-z0-9_-]{8,}\.~u', 'JWT' ),
			array( '~(^|[\s"\'=(])[A-Za-z]:[\\\\/]~u', 'đường dẫn máy Windows' ),
			array( '~(^|[\s"\'=(])/(home|Users|root|var/folders|tmp)/~u', 'đường dẫn máy POSIX' ),
			array( '~[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}~u', 'địa chỉ email' ),
			array( '~[\x{0000}-\x{0008}\x{000b}\x{000c}\x{000e}-\x{001f}\x{007f}]~u', 'ký tự điều khiển' ),
			array( '~[\x{202a}-\x{202e}\x{2066}-\x{2069}\x{200b}-\x{200f}\x{feff}]~u', 'ký tự ẩn / đảo chiều' ),
			array( '~\x{fffd}~u', 'ký tự thay thế U+FFFD (mã hoá hỏng)' ),
		);
	}
	private static function strings( $v, $path, &$out ) {
		if ( is_string( $v ) ) $out[] = array( $path, $v );
		elseif ( is_array( $v ) ) foreach ( $v as $i => $x ) self::strings( $x, "{$path}[{$i}]", $out );
		elseif ( $v instanceof stdClass ) foreach ( get_object_vars( $v ) as $k => $x ) { $out[] = array( "{$path}{key}", (string) $k ); self::strings( $x, "$path.$k", $out ); }
	}
	public static function unsafe_text( $v, $rule ) {
		$out = array(); $all = array();
		self::strings( $v, '$', $all );
		foreach ( $all as $pair ) {
			foreach ( self::unsafe_patterns() as $p ) {
				if ( preg_match( $p[0], $pair[1] ) ) { $out[] = array( 'rule' => $rule, 'message' => "{$pair[0]}: {$p[1]}" ); break; }
			}
		}
		return $out;
	}

	// ── sự kiện ────────────────────────────────────────────────────────────────────────────────
	public static function event_id( $e ) {
		return 'act_' . substr( TOL_Json::sha256( TOL_Json::canon( array( $e->source, $e->repo_id, $e->upstream_key ) ) ), 0, 32 );
	}
	public static function dedupe_key( $e ) { return TOL_Json::canon( array( $e->source, $e->repo_id, $e->upstream_key ) ); }
	private static function ms( $iso ) { $t = strtotime( $iso ); return false === $t ? null : $t; }

	/** Luật ngoài khuôn của một sự kiện. Trả [ [rule, message] ]. */
	public static function check_activity( $e ) {
		$schema = self::schema();
		$se     = TOL_Json::validate( $schema, $schema->{'$defs'}->activity, $e );
		if ( $se ) return array_map( function ( $m ) { return array( 'rule' => 'schema', 'message' => $m ); }, $se );
		$out = array();
		$bad = function ( $rule, $message ) use ( &$out ) { $out[] = array( 'rule' => $rule, 'message' => $message ); };
		if ( $e->event_id !== self::event_id( $e ) ) $bad( 'R-LA-2', 'event_id phải suy từ source + repo_id + upstream_key' );
		$reason = property_exists( $e, 'source_sha_reason' ) && '' !== $e->source_sha_reason;
		if ( null === $e->source_sha && ! $reason ) $bad( 'R-LA-3', 'source_sha null thì phải có source_sha_reason' );
		if ( null !== $e->source_sha && $reason ) $bad( 'R-LA-3', 'source_sha_reason chỉ dùng khi source_sha null' );
		$t   = $e->event_type;
		$has = function ( $k ) use ( $e ) { return property_exists( $e, $k ); };
		if ( 0 === strpos( $t, 'pr.' ) && ( 'github' !== $e->source || null === $e->pr_number ) ) $bad( 'R-LA-4', "$t: nguồn github + pr_number" );
		if ( in_array( $t, array( 'pr.merged', 'release.published' ), true ) && null === $e->source_sha ) $bad( 'R-LA-4', "$t: phải có source_sha" );
		if ( 'release.published' === $t && null === $e->release ) $bad( 'R-LA-4', 'release.published: phải có release' );
		if ( 0 === strpos( $t, 'asset.' ) && ! count( $e->asset_ids ) ) $bad( 'R-LA-4', "$t: phải có asset_id" );
		if ( in_array( $t, array( 'asset.fixed', 'asset.optimized', 'asset.verified', 'asset.verification_failed' ), true ) && ! $has( 'evidence_ref' ) ) $bad( 'R-LA-4', "$t: phải có evidence_ref" );
		if ( 0 === strpos( $t, 'discussion.' ) && ! in_array( $e->source, array( 'wordpress', 'github' ), true ) ) $bad( 'R-LA-4', "$t: nguồn wordpress / github" );
		if ( 0 === strpos( $t, 'sync.' ) && ! in_array( $e->source, array( 'platform', 'wordpress' ), true ) ) $bad( 'R-LA-4', "$t: nguồn platform / wordpress" );
		$verified = 'verified' === $e->verification_state || 'verified' === $e->provenance;
		if ( $verified && ! ( 'verified' === $e->verification_state && 'verified' === $e->provenance ) ) $bad( 'R-LA-5', 'verified phải ở cả hai trường' );
		if ( $verified && ! in_array( $e->source, array( 'github', 'platform' ), true ) ) $bad( 'R-LA-5', "nguồn {$e->source} không bao giờ là verified" );
		if ( 'declared' === $e->provenance && 'verified' === $e->verification_state ) $bad( 'R-LA-5', 'tự khai không được là verified' );
		if ( in_array( $t, array( 'pr.opened', 'pr.updated', 'pr.reviewed', 'pr.closed_unmerged' ), true ) && 'verified' === $e->verification_state ) $bad( 'R-LA-5', "$t: chưa merge ⇒ không verified" );
		if ( 'asset.verified' === $t && 'verified' !== $e->verification_state ) $bad( 'R-LA-5', 'asset.verified cần verified' );
		if ( 'asset.verification_failed' === $t && 'failed' !== $e->verification_state ) $bad( 'R-LA-5', 'asset.verification_failed cần failed' );
		foreach ( self::unsafe_text( $e, 'R-LA-6' ) as $x ) $out[] = $x;
		if ( $has( 'summary' ) && preg_match( '~[<>]|[a-z][a-z0-9+.-]*://|\bjavascript:|\bdata:~iu', $e->summary ) ) $bad( 'R-LA-6', 'summary là chữ thuần' );
		foreach ( array( 'source_ref', 'evidence_ref' ) as $r ) {
			if ( $has( $r ) && preg_match( '~//|^[a-z][a-z0-9+.-]*:/~i', $e->{$r}->value ) ) $bad( 'R-LA-6', "$r: locator, không phải URL" );
		}
		if ( 'redacted' === $e->visibility && $has( 'summary' ) ) $bad( 'R-LA-6', 'redacted thì không có summary' );
		$occ = self::ms( $e->occurred_at ); $rec = self::ms( $e->received_at );
		if ( $occ > $rec + self::SKEW_SECONDS ) $bad( 'R-LA-7', 'occurred_at sau received_at quá 5 phút' );
		if ( $has( 'published_at' ) && self::ms( $e->published_at ) < $occ ) $bad( 'R-LA-7', 'published_at trước occurred_at' );
		$bytes = strlen( TOL_Json::canon( $e ) );
		if ( $bytes > self::MAX_EVENT_BYTES ) $bad( 'R-LA-8', "sự kiện $bytes byte" );
		foreach ( $e->public_actor_ids as $a ) if ( 0 === strpos( $a->id, 'wp:' ) && 'wordpress' !== $e->source ) $bad( 'R-LA-9', "{$a->id}: mã WP chỉ trong nguồn wordpress" );
		if ( $has( 'supersedes' ) && $e->supersedes === $e->event_id ) $bad( 'R-LA-9', 'supersedes không trỏ chính nó' );
		return $out;
	}

	public static function check_batch( $list ) {
		$seen = array();
		$res  = array( 'events' => count( $list ), 'unique' => 0, 'duplicates' => 0, 'conflicts' => array(), 'errors' => array() );
		foreach ( $list as $i => $e ) {
			foreach ( self::check_activity( $e ) as $f ) $res['errors'][] = array( 'index' => $i ) + $f;
			if ( ! ( $e instanceof stdClass ) ) continue;
			$k = self::dedupe_key( $e );
			if ( ! isset( $seen[ $k ] ) ) { $seen[ $k ] = $e->payload_hash; $res['unique']++; continue; }
			if ( $seen[ $k ] === $e->payload_hash ) $res['duplicates']++;
			else $res['conflicts'][] = array( 'index' => $i, 'rule' => 'R-LA-10', 'message' => "trùng khoá {$e->upstream_key} khác payload_hash" );
		}
		return $res;
	}

	/** R-LA-11: UTF-8 nghiêm, bỏ BOM, JSON một / mảng, hoặc JSONL. Ném Exception khi hỏng. */
	public static function parse_events( $bytes ) {
		if ( ! mb_check_encoding( $bytes, 'UTF-8' ) ) throw new Exception( 'R-LA-11: không phải UTF-8 hợp lệ' );
		if ( 0 === strpos( $bytes, "\xEF\xBB\xBF" ) ) $bytes = substr( $bytes, 3 );
		$t = trim( $bytes );
		if ( '' === $t ) throw new Exception( 'R-LA-11: tệp rỗng' );
		$v = TOL_Json::decode( $t, $ok );
		if ( $ok ) return is_array( $v ) ? $v : array( $v );
		$out = array();
		foreach ( preg_split( '/\r?\n/', $t ) as $i => $line ) {
			if ( '' === trim( $line ) ) continue;
			$x = TOL_Json::decode( $line, $ok );
			if ( ! $ok ) throw new Exception( 'R-LA-11: dòng ' . ( $i + 1 ) . ' không phải JSON' );
			$out[] = $x;
		}
		return $out;
	}

	// ── manifest ───────────────────────────────────────────────────────────────────────────────
	const SAFE_PATH = '~^library/(?!(.*/)?\.\.?(/|$))[A-Za-z0-9._@+-]+(/[A-Za-z0-9._@+-]+)*$~D';
	public static function scope_hash( $files ) { return 'sha256:' . TOL_Json::sha256( TOL_Json::canon( $files ) ); }
	public static function unsigned( $m ) { $c = clone $m; unset( $c->signature ); return $c; }
	public static function signing_bytes( $m ) { return TOL_Json::canon( self::unsigned( $m ) ); }

	public static function check_manifest( $m ) {
		$schema = self::schema();
		$se     = TOL_Json::validate( $schema, $schema->{'$defs'}->manifest, $m );
		if ( $se ) return array_map( function ( $x ) { return array( 'rule' => 'schema', 'message' => $x ); }, $se );
		$out   = array();
		$paths = array_map( function ( $f ) { return $f->path; }, $m->files );
		foreach ( $paths as $p ) if ( ! preg_match( self::SAFE_PATH, $p ) ) $out[] = array( 'rule' => 'R-LM-2', 'message' => "đường tệp không an toàn: $p" );
		for ( $i = 1; $i < count( $paths ); $i++ ) if ( strcmp( $paths[ $i - 1 ], $paths[ $i ] ) >= 0 ) { $out[] = array( 'rule' => 'R-LM-2', 'message' => 'files phải xếp tăng, không trùng' ); break; }
		if ( $m->scope_hash !== self::scope_hash( $m->files ) ) $out[] = array( 'rule' => 'R-LM-3', 'message' => 'scope_hash lệch' );
		if ( ( 'release' === $m->snapshot ) !== ( null !== $m->release ) ) $out[] = array( 'rule' => 'R-LM-4', 'message' => 'snapshot release ⇔ có release' );
		foreach ( self::unsafe_text( self::unsigned( $m ), 'R-LM-6' ) as $x ) $out[] = $x;
		return $out;
	}

	/** VERIFIED | UNSIGNED | UNTRUSTED_KEY | REVOKED_KEY | WRONG_PUBLISHER | BAD_SIGNATURE (khoá tin cậy đưa từ NGOÀI dữ liệu tải về). */
	public static function signature_state( $m, $trusted ) {
		if ( ! property_exists( $m, 'signature' ) ) return 'UNSIGNED';
		$k = null;
		foreach ( ( $trusted && isset( $trusted->keys ) ) ? $trusted->keys : array() as $x ) if ( $x->key_id === $m->signature->key_id ) $k = $x;
		if ( ! $k ) return 'UNTRUSTED_KEY';
		if ( 'active' !== $k->status ) return 'REVOKED_KEY';
		if ( $k->publisher_repo_slug !== $m->publisher->repo_slug ) return 'WRONG_PUBLISHER';
		if ( ! function_exists( 'sodium_crypto_sign_verify_detached' ) ) return 'BAD_SIGNATURE';
		try {
			$ok = sodium_crypto_sign_verify_detached( base64_decode( $m->signature->value, true ), self::signing_bytes( $m ), base64_decode( $k->public_key, true ) );
		} catch ( Throwable $e ) { $ok = false; }
		return $ok ? 'VERIFIED' : 'BAD_SIGNATURE';
	}

	/** R-LM-5 cho một tệp đã tải: so cỡ + sha256 với mục trong manifest. */
	public static function check_file( $entry, $bytes ) {
		if ( strlen( $bytes ) !== $entry->size ) return "{$entry->path}: cỡ " . strlen( $bytes ) . " ≠ {$entry->size}";
		if ( TOL_Json::sha256( $bytes ) !== $entry->sha256 ) return "{$entry->path}: sha256 lệch";
		return null;
	}

	// ── chuẩn hoá GitHub (R-LA-12) ───────────────────────────────────────────────────────────────
	public static function utc( $t ) {
		if ( is_int( $t ) ) $ts = $t;
		elseif ( is_string( $t ) && '' !== $t ) { $ts = strtotime( $t ); if ( false === $ts ) return null; }
		else return null;
		return gmdate( 'Y-m-d\TH:i:s\Z', $ts );
	}
	public static function safe_title( $t ) {
		if ( ! is_string( $t ) ) return null;
		$s = trim( preg_replace( '/\s+/u', ' ', $t ) );
		if ( '' === $s || TOL_Json::js_len( $s ) > 280 ) return null;
		foreach ( self::unsafe_patterns() as $p ) if ( preg_match( $p[0], $s ) ) return null;
		if ( preg_match( '~[<>]|[a-z][a-z0-9+.-]*://|\bjavascript:|\bdata:~iu', $s ) ) return null;
		return $s;
	}
	private static function g( $o, $path ) {
		foreach ( explode( '.', $path ) as $k ) { if ( ! ( $o instanceof stdClass ) || ! property_exists( $o, $k ) ) return null; $o = $o->{$k}; }
		return $o;
	}
	private static function hash_of( $facts ) { return 'sha256:' . TOL_Json::sha256( TOL_Json::canon( TOL_Json::obj( $facts ) ) ); }

	/** GitHub ⇒ [ 'event' => stdClass ] | [ 'ignored' => s ] | [ 'rejected' => s ]. Chỉ đọc trường có kiểu; không đọc body / comment / URL / handle. */
	public static function from_github( $payload, $event, $via, $repos, $received_at ) {
		$rej = function ( $m ) { return array( 'rejected' => "R-LA-12: $m" ); };
		if ( ! ( $payload instanceof stdClass ) ) return $rej( 'payload không phải object' );
		$pr   = 'api' === $via ? $payload : self::g( $payload, 'pull_request' );
		$repo = 'api' === $via ? self::g( $payload, 'base.repo' ) : self::g( $payload, 'repository' );
		if ( 'webhook' === $via && ! in_array( $event, array( 'pull_request', 'pull_request_review' ), true ) ) return $rej( 'loại sự kiện không nhận' );
		$n = self::g( $pr, 'number' );
		if ( ! is_int( $n ) || $n < 1 ) return $rej( 'thiếu pull_request.number' );
		$entry = null; $rid = self::g( $repo, 'id' );
		foreach ( get_object_vars( $repos->repos ) as $r ) if ( $r->repo_id === $rid ) $entry = $r;
		// [2026-12-27 11:00 PM Johnny Chu - Chu Hoàng Anh] OBM-G4 — GitHub trả full_name mới sau khi đổi tên; repo_id không đổi ⇒ so theo khoá chuẩn
		if ( ! $entry || $entry->repo_slug !== self::canonical_slug( self::g( $repo, 'full_name' ) ) ) return $rej( 'repo ngoài danh sách' );
		if ( self::g( $pr, 'base.ref' ) !== $entry->default_branch ) return $rej( 'PR không vào nhánh mặc định' );
		$slug = $entry->repo_slug;
		$gh   = function ( $u ) { $id = self::g( $u, 'id' ); return is_int( $id ) && $id > 0 ? "gh:$id" : null; };
		$actors = function ( $pairs ) { $o = array(); foreach ( $pairs as $p ) if ( $p[0] ) $o[] = (object) array( 'id' => $p[0], 'role' => $p[1] ); return $o; };
		$head = self::g( $pr, 'head.sha' ); $head = is_string( $head ) && preg_match( self::SHA_RE, $head ) ? $head : null;
		$sha = $head; $who = array(); $prov = 'observed'; $state = 'pending'; $ref = (object) array( 'type' => 'pr', 'value' => "$slug#$n" );
		$action = 'api' === $via ? ( true === self::g( $pr, 'merged' ) ? 'merged' : ( 'closed' === self::g( $pr, 'state' ) ? 'closed' : 'opened' ) ) : self::g( $payload, 'action' );
		if ( 'pull_request_review' === $event && 'webhook' === $via ) {
			if ( 'submitted' !== $action ) return array( 'ignored' => "review $action" );
			$rv = self::g( $payload, 'review' ); $rid2 = self::g( $rv, 'id' );
			if ( ! is_int( $rid2 ) ) return $rej( 'thiếu review.id' );
			$t = 'pr.reviewed'; $key = "pr/$n/review/$rid2"; $at = self::g( $rv, 'submitted_at' ); $state = 'not_applicable';
			$cid = self::g( $rv, 'commit_id' ); $sha = is_string( $cid ) && preg_match( self::SHA_RE, $cid ) ? $cid : $head;
			$who = $actors( array( array( $gh( self::g( $rv, 'user' ) ), 'reviewer' ) ) ); $ref = (object) array( 'type' => 'review', 'value' => "$slug#$n/$rid2" );
			$facts = array( 'n' => $n, 'review' => $rid2, 'state' => (string) self::g( $rv, 'state' ), 'at' => self::utc( $at ), 'reviewer' => $gh( self::g( $rv, 'user' ) ) );
		} elseif ( 'opened' === $action ) {
			$t = 'pr.opened'; $key = "pr/$n/opened"; $at = self::g( $pr, 'created_at' ); $who = $actors( array( array( $gh( self::g( $pr, 'user' ) ), 'opener' ) ) );
			$facts = array( 'n' => $n, 'at' => self::utc( $at ), 'opener' => $gh( self::g( $pr, 'user' ) ) );
		} elseif ( 'reopened' === $action ) {
			$t = 'pr.opened'; $at = self::g( $pr, 'updated_at' ); $key = "pr/$n/reopened/" . self::utc( $at ); $who = $actors( array( array( $gh( self::g( $pr, 'user' ) ), 'opener' ) ) );
			$facts = array( 'n' => $n, 'at' => self::utc( $at ), 'reopened' => true );
		} elseif ( 'synchronize' === $action ) {
			if ( ! $head ) return $rej( 'thiếu head.sha' );
			$t = 'pr.updated'; $key = "pr/$n/updated/$head"; $at = self::g( $pr, 'updated_at' ); $facts = array( 'n' => $n, 'head' => $head );
		} elseif ( 'edited' === $action ) {
			$t = 'pr.updated'; $at = self::g( $pr, 'updated_at' ); $key = "pr/$n/edited/" . self::utc( $at ); $facts = array( 'n' => $n, 'at' => self::utc( $at ) );
		} elseif ( 'merged' === $action || ( 'closed' === $action && true === self::g( $pr, 'merged' ) ) ) {
			$ms = self::g( $pr, 'merge_commit_sha' );
			if ( ! is_string( $ms ) || ! preg_match( self::SHA_RE, $ms ) ) return $rej( 'PR merged mà thiếu merge_commit_sha' );
			$t = 'pr.merged'; $key = 'api' === $via ? "pr/$n/merged/api" : "pr/$n/merged"; $at = self::g( $pr, 'merged_at' ); $sha = $ms;
			$who = $actors( array( array( $gh( self::g( $pr, 'user' ) ), 'author' ), array( $gh( self::g( $pr, 'merged_by' ) ), 'merger' ) ) );
			$facts = array( 'n' => $n, 'merge' => $sha, 'at' => self::utc( $at ), 'author' => $gh( self::g( $pr, 'user' ) ), 'merger' => $gh( self::g( $pr, 'merged_by' ) ) );
			if ( 'api' === $via ) { $prov = 'verified'; $state = 'verified'; }
		} elseif ( 'closed' === $action ) {
			$t = 'pr.closed_unmerged'; $at = self::g( $pr, 'closed_at' ); $key = "pr/$n/closed/" . self::utc( $at ); $state = 'not_applicable'; $facts = array( 'n' => $n, 'at' => self::utc( $at ) );
		} else {
			return array( 'ignored' => "pull_request $action" );
		}
		if ( ! self::utc( $at ) ) return $rej( "thiếu / sai giờ của $t" );
		$e = new stdClass();
		$e->schema_version = 'bizcity_library_activity@1'; $e->source = 'github'; $e->upstream_key = $key; $e->repo_id = $entry->repo_id; $e->repo_slug = $slug;
		$e->event_type = $t; $e->occurred_at = self::utc( $at ); $e->received_at = self::utc( $received_at ); $e->asset_ids = array(); $e->source_sha = $sha;
		if ( ! $sha ) $e->source_sha_reason = 'GitHub không gửi SHA cho sự kiện này';
		$e->pr_number = $n; $e->release = null; $e->source_ref = $ref; $e->public_actor_ids = $who; $e->provenance = $prov; $e->verification_state = $state; $e->visibility = 'public';
		$title = self::safe_title( self::g( $pr, 'title' ) );
		if ( in_array( $t, array( 'pr.opened', 'pr.updated', 'pr.merged' ), true ) && $title ) $e->summary = $title;
		$e->payload_hash = self::hash_of( $facts );
		$e->event_id     = self::event_id( $e );
		$errs = self::check_activity( $e );
		return $errs ? $rej( "sự kiện chuẩn hoá sai: {$errs[0]['rule']} {$errs[0]['message']}" ) : array( 'event' => $e );
	}

	// ── replay (R-LA-13) ───────────────────────────────────────────────────────────────────────
	public static function ver_cmp( $a, $b ) {
		$split = function ( $v ) { $i = strpos( $v, '-' ); return false === $i ? array( $v, null ) : array( substr( $v, 0, $i ), substr( $v, $i + 1 ) ); };
		$parts = function ( $x ) { return array_map( function ( $p ) { return preg_match( '/^\d+$/D', $p ) ? (int) $p : $p; }, preg_split( '/[.+]/', $x ) ); };
		$cmp_parts = function ( $p, $q ) {
			$n = max( count( $p ), count( $q ) );
			for ( $i = 0; $i < $n; $i++ ) {
				if ( ! array_key_exists( $i, $p ) ) return -1;
				if ( ! array_key_exists( $i, $q ) ) return 1;
				$x = $p[ $i ]; $y = $q[ $i ];
				if ( $x === $y ) continue;
				if ( is_int( $x ) && is_int( $y ) ) return $x - $y;
				return strcmp( (string) $x, (string) $y ) < 0 ? -1 : 1;
			}
			return 0;
		};
		list( $ca, $pa ) = $split( $a ); list( $cb, $pb ) = $split( $b );
		$c = $cmp_parts( $parts( $ca ), $parts( $cb ) );
		if ( $c ) return $c > 0 ? 1 : -1;
		if ( $pa === $pb ) return 0;
		if ( null === $pa ) return 1;
		if ( null === $pb ) return -1;
		$c = $cmp_parts( $parts( $pa ), $parts( $pb ) );
		return $c > 0 ? 1 : ( $c < 0 ? -1 : 0 );
	}

	/**
	 * [2026-12-11 05:55 PM Johnny Chu - Chu Hoàng Anh] LCL-C04 — tách bước lọc của replay (R-LA-13) để số đo / xếp hạng dùng ĐÚNG tập sự kiện mà projection dùng
	 * (bỏ sai khuôn, khử trùng, xung đột ⇒ quarantine cả khoá, supersedes ⇒ rút lại, xếp (occurred_at, event_id)). Không đổi hành vi project().
	 * Trả array( $live, $counts ).
	 */
	public static function live( $events ) {
		$counts = array( 'events' => count( $events ), 'invalid' => 0, 'duplicates' => 0, 'conflicts' => 0, 'retracted' => 0, 'applied' => 0 );
		$by = array();
		foreach ( $events as $e ) {
			if ( self::check_activity( $e ) ) { $counts['invalid']++; continue; }
			$k = self::dedupe_key( $e );
			if ( ! isset( $by[ $k ] ) ) $by[ $k ] = array( 'hashes' => array(), 'list' => array() );
			$dup = false; foreach ( $by[ $k ]['list'] as $x ) if ( $x->payload_hash === $e->payload_hash ) $dup = true;
			if ( $dup ) $counts['duplicates']++; else $by[ $k ]['list'][] = $e;
			$by[ $k ]['hashes'][ $e->payload_hash ] = true;
		}
		$ok = array();
		foreach ( $by as $g ) { if ( count( $g['hashes'] ) > 1 ) $counts['conflicts'] += count( $g['list'] ); else $ok[] = $g['list'][0]; }
		$gone = array(); foreach ( $ok as $e ) if ( property_exists( $e, 'supersedes' ) ) $gone[ $e->supersedes ] = true;
		$live = array_values( array_filter( $ok, function ( $e ) use ( $gone ) { return ! isset( $gone[ $e->event_id ] ); } ) );
		usort( $live, function ( $a, $b ) { return strcmp( $a->occurred_at, $b->occurred_at ) ?: strcmp( $a->event_id, $b->event_id ); } );
		$counts['retracted'] = count( $ok ) - count( $live );
		return array( $live, $counts );
	}

	/** Projection tất định — cùng thuật toán và cùng băm với `project` của bizcity-platform. */
	public static function project( $events ) {
		list( $live, $counts ) = self::live( $events );
		$state = (object) array( 'repos' => new stdClass(), 'reuse' => new stdClass() );
		foreach ( $live as $e ) {
			$counts['applied']++;
			$slug = $e->repo_slug;
			if ( ! property_exists( $state->repos, $slug ) ) $state->repos->{$slug} = (object) array( 'prs' => new stdClass(), 'releases' => array(), 'latest_release' => null, 'assets' => new stdClass(), 'discussions' => 0, 'last_sync' => null );
			$r = $state->repos->{$slug}; $t = $e->event_type;
			if ( 0 === strpos( $t, 'pr.' ) ) {
				$n = (string) $e->pr_number;
				if ( ! property_exists( $r->prs, $n ) ) $r->prs->{$n} = (object) array( 'state' => 'proposed', 'reviews' => 0, 'merge_sha' => null, 'verified' => false );
				$p = $r->prs->{$n};
				if ( 'pr.opened' === $t && 'merged' !== $p->state ) $p->state = 'proposed';
				if ( 'pr.reviewed' === $t ) $p->reviews++;
				if ( 'pr.closed_unmerged' === $t && 'merged' !== $p->state ) $p->state = 'closed_unmerged';
				if ( 'pr.merged' === $t ) { $p->state = 'merged'; $p->merge_sha = $e->source_sha; $p->verified = $p->verified || 'verified' === $e->verification_state; }
			} elseif ( 'release.published' === $t ) {
				if ( ! in_array( $e->release, $r->releases, true ) ) { $r->releases[] = $e->release; usort( $r->releases, array( __CLASS__, 'ver_cmp' ) ); }
				$r->latest_release = end( $r->releases );
			} elseif ( 'asset.reused' === $t ) {
				foreach ( $e->asset_ids as $id ) {
					if ( ! property_exists( $state->reuse, $id ) ) $state->reuse->{$id} = (object) array( 'consumers' => array(), 'verified' => false );
					$s = $state->reuse->{$id};
					if ( ! in_array( $slug, $s->consumers, true ) ) { $s->consumers[] = $slug; sort( $s->consumers, SORT_STRING ); }
					$s->verified = $s->verified || 'verified' === $e->verification_state;
				}
			} elseif ( 0 === strpos( $t, 'asset.' ) ) {
				foreach ( $e->asset_ids as $id ) {
					if ( ! property_exists( $r->assets, $id ) ) $r->assets->{$id} = (object) array( 'status' => 'active', 'changes' => 0, 'fixed' => 0, 'optimized' => 0, 'verified' => null, 'last_sha' => null );
					$a = $r->assets->{$id};
					if ( 'asset.created' === $t ) $a->status = 'active';
					if ( 'asset.removed' === $t ) $a->status = 'removed';
					if ( 'asset.deprecated' === $t ) $a->status = 'deprecated';
					if ( 'asset.changed' === $t ) $a->changes++;
					if ( 'asset.fixed' === $t ) $a->fixed++;
					if ( 'asset.optimized' === $t ) $a->optimized++;
					if ( 'asset.verified' === $t ) $a->verified = true;
					if ( 'asset.verification_failed' === $t ) $a->verified = false;
					if ( $e->source_sha ) $a->last_sha = $e->source_sha;
				}
			} elseif ( 0 === strpos( $t, 'discussion.' ) ) {
				$r->discussions += 'discussion.created' === $t ? 1 : ( 'discussion.removed' === $t ? -1 : 0 );
			} elseif ( 0 === strpos( $t, 'sync.' ) ) {
				$r->last_sync = $t;
			}
		}
		return array( 'schema' => 'bizcity_library_projection@1', 'counts' => $counts, 'state' => $state, 'hash' => 'sha256:' . TOL_Json::sha256( TOL_Json::canon( $state ) ) );
	}
}
