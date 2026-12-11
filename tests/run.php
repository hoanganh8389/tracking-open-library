<?php
/**
 * [2026-12-11 05:19 PM Johnny Chu - Chu Hoàng Anh] LCL-C03 — bộ test đồng bộ (parity) với bizcity-platform, không cần WordPress:
 *   T1 khuôn trong plugin = khuôn của bizcity-platform (cùng sha256)
 *   T2 64 vector bizcity_library_activity@1 / manifest (SC-LA-1 của platform) — cùng kết luận từng luật
 *   T3 23 ca chuẩn hoá GitHub (R-LA-12)
 *   T4 fixture xuất bản ĐÃ KÝ: kiểm chữ ký + tệp, replay 4 thứ tự ⇒ CÙNG BĂM với bản Node (expected.json)
 *   T5 sổ thật library/_activity/*.jsonl ⇒ cùng băm với library/_activity/projection.json do Node sinh
 *   T6 manifest thật library/manifest.json (SC-LA-5 của platform): phán quyết đồng bộ (UNSIGNED nhận / từ chối, chặn lùi thế hệ, tệp bị sửa)
 *   T7 cổng webhook: thiếu bí mật, sai HMAC, quá cỡ, tiêu đề sai, đúng
 * Chạy: php tests/run.php   (BIZCITY_PLATFORM_DIR mặc định ../bizcity-platform). Cần ext-sodium (hoặc sodium_compat) cho T2 / T4.
 */
define( 'TOL_CLI', true );
define( 'TOL_DIR', dirname( __DIR__ ) . '/' );
require TOL_DIR . 'includes/core/class-tol-json.php';
require TOL_DIR . 'includes/core/class-tol-rules.php';
define( 'ABSPATH', '/nonexistent/' ); // chỉ để nạp lớp WP có phần thuần (gate / judge); không gọi hàm WP
require TOL_DIR . 'includes/wp/class-tol-webhook.php';
require TOL_DIR . 'includes/wp/class-tol-sync.php';

$P = rtrim( getenv( 'BIZCITY_PLATFORM_DIR' ) ?: dirname( TOL_DIR ) . '/bizcity-platform', '/\\' ) . '/';
if ( ! is_dir( $P . 'schema/library-activity' ) ) { fwrite( STDERR, "không thấy bizcity-platform ở $P (đặt BIZCITY_PLATFORM_DIR)\n" ); exit( 2 ); }
$fail = 0;
$out  = function ( $name, $bad ) use ( &$fail ) {
	foreach ( $bad as $b ) fwrite( STDERR, "  ✘ $b\n" );
	echo $name . ': ' . ( $bad ? 'KHÔNG ĐẠT' : 'ĐẠT' ) . "\n";
	if ( $bad ) $fail++;
};
$read = function ( $p ) { return TOL_Json::decode( file_get_contents( $p ) ); };
$merge = function ( $base, $patch ) use ( &$merge ) {
	if ( ! ( $patch instanceof stdClass ) ) return $patch;
	$o = $base instanceof stdClass ? clone $base : new stdClass();
	foreach ( get_object_vars( $patch ) as $k => $v ) { if ( null === $v ) unset( $o->{$k} ); else $o->{$k} = $merge( property_exists( $o, $k ) ? $o->{$k} : null, $v ); }
	return $o;
};
$fill = function ( $v ) use ( &$fill ) {
	if ( '@null' === $v ) return null;
	if ( is_array( $v ) ) return array_map( $fill, $v );
	if ( $v instanceof stdClass ) { $o = new stdClass(); foreach ( get_object_vars( $v ) as $k => $x ) $o->{$k} = $fill( $x ); return $o; }
	return $v;
};
$has_sodium = function_exists( 'sodium_crypto_sign_verify_detached' );

// T1
$a = hash_file( 'sha256', TOL_DIR . 'schema/library-activity.schema.json' );
$b = hash( 'sha256', str_replace( "\r\n", "\n", file_get_contents( $P . 'schema/library-activity/library-activity.schema.json' ) ) );
$a2 = hash( 'sha256', str_replace( "\r\n", "\n", file_get_contents( TOL_DIR . 'schema/library-activity.schema.json' ) ) );
$out( 'T1 khuôn trùng bizcity-platform', $a2 === $b ? array() : array( 'schema/library-activity.schema.json lệch — chép lại từ bizcity-platform' ) );

// T2
$V   = $read( $P . 'schema/library-activity/vectors/library-activity.vectors.json' );
$bad = array();
$mat = function ( $c, $patch ) use ( $V, $merge, $fill ) {
	$v = $fill( $merge( TOL_Json::copy( $V->bases->{$c->base} ), $patch ? $patch : new stdClass() ) );
	if ( ( ! property_exists( $c, 'fixId' ) || false !== $c->fixId ) && $v instanceof stdClass && isset( $v->schema_version ) && 'bizcity_library_activity@1' === $v->schema_version ) $v->event_id = TOL_Rules::event_id( $v );
	if ( ( ! property_exists( $c, 'fixScope' ) || false !== $c->fixScope ) && $v instanceof stdClass && isset( $v->files ) && is_array( $v->files ) ) $v->scope_hash = TOL_Rules::scope_hash( $v->files );
	if ( isset( $c->signWith ) && 'vector' === $c->signWith ) $v->signature = (object) array( 'alg' => 'ed25519', 'key_id' => $V->trusted_keys->keys[0]->key_id, 'value' => $c->signature );
	return $v;
};
$skipped = 0;
foreach ( $V->cases as $c ) {
	$got = array();
	if ( property_exists( $c, 'raw' ) ) {
		$bytes = isset( $c->encoding ) && 'base64' === $c->encoding ? base64_decode( $c->raw ) : $c->raw;
		try { $r = TOL_Rules::check_batch( TOL_Rules::parse_events( $bytes ) ); $got = array_column( $r['errors'], 'rule' ); }
		catch ( Exception $e ) { $got = array( explode( ':', $e->getMessage() )[0] ); }
	} elseif ( isset( $c->kind ) && 'batch' === $c->kind ) {
		$list = array_map( function ( $p ) use ( $mat, $c ) { return $mat( $c, $p ); }, $c->batch );
		$r    = TOL_Rules::check_batch( $list );
		$got  = array_merge( array_column( $r['errors'], 'rule' ), array_column( $r['conflicts'], 'rule' ) );
		if ( isset( $c->expect_unique ) && $r['unique'] !== $c->expect_unique ) $bad[] = "{$c->name}: unique {$r['unique']}";
	} elseif ( isset( $c->kind ) && 'manifest' === $c->kind ) {
		$v   = $mat( $c, isset( $c->patch ) ? $c->patch : null );
		$got = array_column( TOL_Rules::check_manifest( $v ), 'rule' );
		if ( isset( $c->expect_signature ) ) {
			if ( ! $has_sodium && 'UNSIGNED' !== $c->expect_signature && ! in_array( $c->expect_signature, array( 'UNTRUSTED_KEY', 'REVOKED_KEY', 'WRONG_PUBLISHER' ), true ) ) $skipped++;
			else {
				$s = TOL_Rules::signature_state( $v, $merge( $V->trusted_keys, isset( $c->keys_patch ) ? $c->keys_patch : new stdClass() ) );
				if ( $s !== $c->expect_signature ) $bad[] = "{$c->name}: chữ ký $s ≠ {$c->expect_signature}";
			}
		}
	} else {
		$got = array_column( TOL_Rules::check_activity( $mat( $c, isset( $c->patch ) ? $c->patch : null ) ), 'rule' );
	}
	$want = isset( $c->expect ) ? $c->expect : array();
	$ok   = $want ? ! array_diff( $want, $got ) : ! $got;
	if ( ! $ok ) $bad[] = "{$c->name}: cần [" . ( implode( ', ', $want ) ?: 'ĐẠT' ) . '], được [' . ( implode( ', ', array_unique( $got ) ) ?: 'ĐẠT' ) . ']';
}
$out( 'T2 ' . count( $V->cases ) . ' vector hợp đồng' . ( $skipped ? " ($skipped ca chữ ký BỎ QUA — thiếu sodium)" : '' ), $bad );

// T3
$G = $read( $P . 'schema/library-activity/vectors/github.vectors.json' ); $bad = array();
foreach ( $G->cases as $c ) {
	$payload = $fill( $merge( TOL_Json::copy( $G->bases->{$c->base} ), isset( $c->patch ) ? $c->patch : new stdClass() ) );
	$r = TOL_Rules::from_github( $payload, isset( $c->event ) ? $c->event : null, isset( $c->via ) ? $c->via : 'webhook', $G->repos, $G->received_at );
	$x = $c->expect;
	if ( ! empty( $x->rejected ) ) { if ( empty( $r['rejected'] ) ) $bad[] = "{$c->name}: cần từ chối"; continue; }
	if ( ! empty( $x->ignored ) ) { if ( empty( $r['ignored'] ) ) $bad[] = "{$c->name}: cần bỏ qua"; continue; }
	if ( empty( $r['event'] ) ) { $bad[] = "{$c->name}: không ra sự kiện (" . json_encode( $r, TOL_Json::FLAGS ) . ')'; continue; }
	$e = $r['event'];
	foreach ( array( 'type' => 'event_type', 'key' => 'upstream_key', 'provenance' => 'provenance', 'state' => 'verification_state', 'sha' => 'source_sha' ) as $k => $f ) if ( isset( $x->{$k} ) && $e->{$f} !== $x->{$k} ) $bad[] = "{$c->name}: $f {$e->{$f}}";
	if ( isset( $x->summary ) && property_exists( $e, 'summary' ) !== $x->summary ) $bad[] = "{$c->name}: summary";
	if ( isset( $x->actors ) && TOL_Json::canon( array_map( function ( $a ) { return "{$a->id}:{$a->role}"; }, $e->public_actor_ids ) ) !== TOL_Json::canon( $x->actors ) ) $bad[] = "{$c->name}: người";
}
$out( 'T3 ' . count( $G->cases ) . ' ca chuẩn hoá GitHub', $bad );

// T4
$F = $P . 'tools/fixtures/library-activity/publish/'; $bad = array();
$m = $read( $F . 'manifest.json' ); $keys = $read( $F . 'keys.json' ); $exp = $read( $F . 'expected.json' );
foreach ( TOL_Rules::check_manifest( $m ) as $x ) $bad[] = "manifest {$x['rule']} {$x['message']}";
$evs = array();
foreach ( $m->files as $f ) {
	$bytes = file_get_contents( $F . $f->path );
	if ( $err = TOL_Rules::check_file( $f, $bytes ) ) $bad[] = "R-LM-5 $err";
	if ( '.jsonl' === substr( $f->path, -6 ) ) $evs = array_merge( $evs, TOL_Rules::parse_events( $bytes ) );
}
if ( $has_sodium ) { $s = TOL_Rules::signature_state( $m, $keys ); if ( 'VERIFIED' !== $s ) $bad[] = "chữ ký $s"; }
$odd = array(); $even = array(); foreach ( $evs as $i => $e ) { if ( $i % 2 ) $odd[] = $e; else $even[] = $e; }
foreach ( array( 'thứ tự ghi' => $evs, 'đảo ngược' => array_reverse( $evs ), 'giao trùng' => array_merge( $evs, array_slice( $evs, 0, 4 ) ), 'xen kẽ' => array_merge( $odd, $even ) ) as $n => $list ) {
	$pr = TOL_Rules::project( $list );
	if ( $pr['hash'] !== $exp->projection_hash ) $bad[] = "replay $n: băm PHP {$pr['hash']} ≠ Node {$exp->projection_hash}";
}
$pr = TOL_Rules::project( $evs ); $st = $pr['state']->repos->{$exp->repo_slug};
if ( $st->latest_release !== $exp->latest_release ) $bad[] = "bản mới nhất {$st->latest_release}";
if ( 'merged' !== $st->prs->{(string) $exp->pr}->state || true !== $st->prs->{(string) $exp->pr}->verified ) $bad[] = 'PR phải merged + verified';
if ( $pr['counts']['retracted'] !== $exp->retracted ) $bad[] = 'số rút lại lệch';
$evil = clone $evs[0]; $evil->payload_hash = 'sha256:' . str_repeat( 'f', 64 );
if ( 2 !== TOL_Rules::project( array_merge( $evs, array( $evil ) ) )['counts']['conflicts'] ) $bad[] = 'xung đột phải quarantine cả hai';
$out( 'T4 fixture xuất bản đã ký + replay cùng băm Node' . ( $has_sodium ? '' : ' (chữ ký BỎ QUA — thiếu sodium)' ), $bad );

// T5
$bad = array(); $all = array();
foreach ( glob( $P . 'library/_activity/*.jsonl' ) as $f ) $all = array_merge( $all, TOL_Rules::parse_events( file_get_contents( $f ) ) );
$pj = $read( $P . 'library/_activity/projection.json' );
$pr = TOL_Rules::project( $all );
if ( $pr['hash'] !== $pj->hash ) $bad[] = "sổ thật: băm PHP {$pr['hash']} ≠ Node {$pj->hash}";
$out( 'T5 sổ thật library/_activity/ (' . count( $all ) . ' sự kiện) cùng băm Node', $bad );

// T6
$bad = array();
$lm  = $P . 'library/manifest.json';
if ( ! is_file( $lm ) ) $bad[] = 'bizcity-platform chưa có library/manifest.json (SC-LA-5)';
else {
	$m = $read( $lm ); $repo = 'hoanganh8389/bizcity-platform';
	list( $s1, $e1 ) = TOL_Sync::judge( $m, null, true, $repo, 0, '' );
	if ( 'UNSIGNED' !== $s1 ) $bad[] = "staging nhận UNSIGNED: được $s1 " . implode( '; ', $e1 );
	list( $s2 ) = TOL_Sync::judge( $m, null, false, $repo, 0, '' );
	if ( 'UNSIGNED_REFUSED' !== $s2 ) $bad[] = "production phải từ chối UNSIGNED: được $s2";
	list( $s3 ) = TOL_Sync::judge( $m, null, true, $repo, $m->generation + 1, '' );
	if ( 'QUARANTINED' !== $s3 ) $bad[] = 'thế hệ lùi phải bị cách ly';
	list( $s4 ) = TOL_Sync::judge( $m, null, true, $repo, $m->generation, 'sha256:' . str_repeat( '0', 64 ) );
	if ( 'QUARANTINED' !== $s4 ) $bad[] = 'cùng thế hệ khác scope_hash phải bị cách ly';
	list( $s5 ) = TOL_Sync::judge( $m, null, true, 'evil/fork', 0, '' );
	if ( 'QUARANTINED' !== $s5 ) $bad[] = 'manifest của repo khác phải bị cách ly';
	$m2 = TOL_Json::copy( $m ); $m2->files[0]->size++;
	list( $s6 ) = TOL_Sync::judge( $m2, null, true, $repo, 0, '' );
	if ( 'QUARANTINED' !== $s6 ) $bad[] = 'sửa manifest (lệch scope_hash) phải bị cách ly';
	foreach ( $m->files as $f ) { $b = file_get_contents( $P . $f->path ); if ( $e = TOL_Rules::check_file( $f, $b ) ) $bad[] = $e; if ( null === TOL_Rules::check_file( $f, $b . ' ' ) ) $bad[] = "{$f->path}: tệp bị sửa mà vẫn qua"; }
}
$out( 'T6 manifest library/ thật: phán quyết đồng bộ', $bad );

// T7
$bad = array(); $sec = str_repeat( 'k', 32 ); $body = '{"action":"opened"}'; $sig = 'sha256=' . hash_hmac( 'sha256', $body, $sec ); $dl = '72d3162e-cc78-11e3-81ab-4c9367dc0958';
$cases = array(
	array( 503, '', $body, $sig, 'pull_request', $dl ), array( 503, 'short', $body, $sig, 'pull_request', $dl ),
	array( 401, $sec, $body, 'sha256=' . str_repeat( '0', 64 ), 'pull_request', $dl ), array( 401, $sec, $body . ' ', $sig, 'pull_request', $dl ), array( 401, $sec, $body, null, 'pull_request', $dl ),
	array( 413, $sec, str_repeat( 'x', 2049 ), $sig, 'pull_request', $dl ),
	array( 400, $sec, $body, $sig, 'Pull Request', $dl ), array( 400, $sec, $body, $sig, 'pull_request', '../x' ), array( 400, $sec, $body, $sig, null, $dl ),
	array( null, $sec, $body, $sig, 'pull_request', $dl ),
);
foreach ( $cases as $i => $c ) { $g = TOL_Webhook::gate( $c[1], $c[2], $c[3], $c[4], $c[5], 2048 ); $code = $g ? $g[0] : null; if ( $code !== $c[0] ) $bad[] = "ca $i: cần " . var_export( $c[0], true ) . ', được ' . var_export( $code, true ); }
$out( 'T7 cổng webhook (' . count( $cases ) . ' ca)', $bad );

exit( $fail ? 1 : 0 );
