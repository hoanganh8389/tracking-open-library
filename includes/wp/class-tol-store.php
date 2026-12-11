<?php
/**
 * [2026-12-11 05:19 PM Johnny Chu - Chu Hoàng Anh] LCL-C03 — kho dữ liệu riêng từng site (multisite: mỗi site một bộ bảng theo $wpdb->prefix).
 *   bol_events       sổ sự kiện CHỈ THÊM (khoá duy nhất event_id + payload_hash: cùng khoá khác băm = hai dòng ⇒ replay quarantine cả hai, R-LA-10)
 *   bol_sync_queue   hàng đợi nạp webhook bền (khoá duy nhất delivery_id), thuê (lease) + thử lại + quarantine
 *   bol_generations  mỗi lần đồng bộ một dòng: manifest, trạng thái chữ ký, active / stale / quarantined / superseded
 *   bol_files        tệp đã kiểm sha256 của từng thế hệ (shortcode và CPT chỉ đọc từ đây — không đọc mạng khi hiển thị)
 *   bol_moderation_log ([2026-12-11 05:55 PM Johnny Chu - Chu Hoàng Anh] LCL-C04) nhật ký kiểm duyệt bình luận: ai / thao tác / lúc nào — không chép nội dung bình luận
 * Gỡ plugin KHÔNG xoá bảng trừ khi đặt BOL_UNINSTALL_DROP (uninstall.php).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Store {
	const DB_VERSION = '3'; // [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — v3: cột events.live (tập sự kiện sau lọc replay, tính sẵn ở refresh)
	const KEEP_GENERATIONS = 3;

	public static function t( $name ) { global $wpdb; return $wpdb->prefix . 'bol_' . $name; }

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		dbDelta( 'CREATE TABLE ' . self::t( 'events' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  event_id char(36) NOT NULL,
  payload_hash char(71) NOT NULL,
  repo_slug varchar(140) NOT NULL,
  event_type varchar(40) NOT NULL,
  occurred_at varchar(25) NOT NULL,
  origin varchar(12) NOT NULL,
  body mediumtext NOT NULL,
  created_at datetime NOT NULL,
  live tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY event_payload (event_id,payload_hash),
  KEY repo_slug (repo_slug),
  KEY live (live)
) $c;" );
		dbDelta( 'CREATE TABLE ' . self::t( 'sync_queue' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  delivery_id varchar(80) NOT NULL,
  gh_event varchar(40) NOT NULL,
  body_sha char(64) NOT NULL,
  body longtext NOT NULL,
  status varchar(12) NOT NULL DEFAULT 'queued',
  attempts int(11) NOT NULL DEFAULT 0,
  lease_until datetime NULL,
  last_error varchar(255) NOT NULL DEFAULT '',
  event_id char(36) NOT NULL DEFAULT '',
  received_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY delivery_id (delivery_id),
  KEY status (status)
) $c;" );
		dbDelta( 'CREATE TABLE ' . self::t( 'generations' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  generation int(11) NOT NULL DEFAULT 0,
  source_sha char(40) NOT NULL DEFAULT '',
  scope_hash char(71) NOT NULL DEFAULT '',
  signature_state varchar(20) NOT NULL DEFAULT '',
  status varchar(12) NOT NULL,
  projection_hash char(71) NOT NULL DEFAULT '',
  manifest longtext NULL,
  errors text NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY status (status)
) $c;" );
		dbDelta( 'CREATE TABLE ' . self::t( 'files' ) . " (
  generation_id bigint(20) unsigned NOT NULL,
  path varchar(191) NOT NULL,
  sha256 char(64) NOT NULL,
  body longtext NOT NULL,
  PRIMARY KEY  (generation_id,path)
) $c;" );
		dbDelta( 'CREATE TABLE ' . self::t( 'moderation_log' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  comment_id bigint(20) unsigned NOT NULL DEFAULT 0,
  post_id bigint(20) unsigned NOT NULL DEFAULT 0,
  action varchar(30) NOT NULL,
  actor_user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY comment_id (comment_id)
) $c;" );
		update_option( 'tol_db_version', self::DB_VERSION, false );
	}

	/** Gọi rẻ ở mọi yêu cầu cần bảng (site mới trong multisite, nâng cấp). */
	public static function maybe_install() {
		if ( get_option( 'tol_db_version' ) !== self::DB_VERSION ) self::install();
	}

	public static function tables() { return array( self::t( 'events' ), self::t( 'sync_queue' ), self::t( 'generations' ), self::t( 'files' ), self::t( 'moderation_log' ) ); }

	public static function log_moderation( $comment_id, $post_id, $action ) {
		global $wpdb;
		$wpdb->insert( self::t( 'moderation_log' ), array( 'comment_id' => (int) $comment_id, 'post_id' => (int) $post_id, 'action' => substr( (string) $action, 0, 30 ), 'actor_user_id' => (int) get_current_user_id(), 'created_at' => self::now() ) );
	}

	public static function recent_moderation( $n = 10 ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'moderation_log' ) . ' ORDER BY id DESC LIMIT %d', $n ) );
	}

	/** Tuổi (giây) của dòng hàng đợi cũ nhất còn chờ — độ trễ hàng đợi công khai. null = không có việc chờ. */
	public static function queue_lag() {
		global $wpdb;
		$t = $wpdb->get_var( 'SELECT MIN(received_at) FROM ' . self::t( 'sync_queue' ) . " WHERE status IN ('queued','leased')" );
		return $t ? max( 0, time() - strtotime( $t . ' UTC' ) ) : null;
	}

	public static function now() { return gmdate( 'Y-m-d H:i:s' ); }

	// ── sự kiện ──────────────────────────────────────────────────────────────────────
	/** Ghi một sự kiện đã qua luật. Trả 'added' | 'duplicate' | 'conflict' (đã ghi thêm, sẽ quarantine khi replay). */
	public static function add_event( $e, $origin ) {
		global $wpdb;
		$n = $wpdb->query( $wpdb->prepare(
			'INSERT IGNORE INTO ' . self::t( 'events' ) . ' (event_id,payload_hash,repo_slug,event_type,occurred_at,origin,body,created_at) VALUES (%s,%s,%s,%s,%s,%s,%s,%s)',
			$e->event_id, $e->payload_hash, $e->repo_slug, $e->event_type, $e->occurred_at, $origin, json_encode( $e, TOL_Json::FLAGS ), self::now()
		) );
		// [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — lỗi CSDL ≠ trùng: trả 'error' để worker để dòng lại hàng đợi (không đánh dấu xong)
		if ( false === $n || '' !== (string) $wpdb->last_error ) return 'error';
		if ( ! $n ) return 'duplicate';
		$k = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::t( 'events' ) . ' WHERE event_id = %s', $e->event_id ) );
		return $k > 1 ? 'conflict' : 'added';
	}

	/** Mọi sự kiện (giải mã). Sổ nhỏ (hàng nghìn); đọc theo trang để không giữ cả hai bản chuỗi + đối tượng quá lâu. */
	public static function events() {
		global $wpdb;
		$out = array(); $last = 0;
		do {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, body FROM ' . self::t( 'events' ) . ' WHERE id > %d ORDER BY id LIMIT 1000', $last ) );
			foreach ( $rows as $r ) { $last = (int) $r->id; $out[] = TOL_Json::decode( $r->body ); }
		} while ( count( $rows ) === 1000 );
		return $out;
	}

	/**
	 * [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — tập "live" tính sẵn (rà bảo mật: mỗi lượt xem trang không chạy lại lọc replay toàn sổ).
	 * mark_live(): đánh dấu theo (event_id, payload_hash) rồi ghi băm projection vào tol_live_marked. live_events(): đọc cột live khi dấu khớp
	 * băm projection hiện hành; không khớp (vừa nâng cấp, refresh dở) ⇒ tính lại bằng TOL_Rules::live (đúng trước, nhanh sau).
	 */
	public static function mark_live( $live, $hash ) {
		global $wpdb;
		$t = self::t( 'events' ); $want = array();
		foreach ( $live as $e ) $want[ $e->event_id . '|' . $e->payload_hash ] = true;
		$on = array(); $off = array(); $last = 0;
		do {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, event_id, payload_hash, live FROM $t WHERE id > %d ORDER BY id LIMIT 2000", $last ) );
			foreach ( $rows as $r ) {
				$last = (int) $r->id; $k = isset( $want[ $r->event_id . '|' . $r->payload_hash ] );
				if ( $k && ! (int) $r->live ) $on[] = $last; elseif ( ! $k && (int) $r->live ) $off[] = $last;
			}
		} while ( count( $rows ) === 2000 );
		foreach ( array( 1 => $on, 0 => $off ) as $v => $ids ) foreach ( array_chunk( $ids, 500 ) as $c ) $wpdb->query( "UPDATE $t SET live = " . (int) $v . ' WHERE id IN (' . implode( ',', array_map( 'intval', $c ) ) . ')' );
		update_option( 'tol_live_marked', (string) $hash, false );
		wp_cache_delete( 'live', 'tol' );
	}

	public static function live_events() {
		global $wpdb;
		$p = get_option( 'tol_projection' ); $hash = is_array( $p ) && isset( $p['hash'] ) ? (string) $p['hash'] : '';
		$c = wp_cache_get( 'live', 'tol' );
		if ( is_array( $c ) && $c[0] === $hash ) return $c[1];
		if ( '' === $hash || get_option( 'tol_live_marked' ) !== $hash ) {
			list( $live ) = TOL_Rules::live( self::events() );
		} else {
			$live = array(); $last = 0; $t = self::t( 'events' );
			do {
				$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, body FROM $t WHERE live = 1 AND id > %d ORDER BY id LIMIT 1000", $last ) );
				foreach ( $rows as $r ) { $last = (int) $r->id; $live[] = TOL_Json::decode( $r->body ); }
			} while ( count( $rows ) === 1000 );
			usort( $live, function ( $a, $b ) { return strcmp( $a->occurred_at, $b->occurred_at ) ?: strcmp( $a->event_id, $b->event_id ); } );
		}
		wp_cache_set( 'live', array( $hash, $live ), 'tol' );
		return $live;
	}

	// ── hàng đợi ─────────────────────────────────────────────────────────────────────
	/** Nạp bền. Trả 'queued' | 'duplicate' | 'quarantined' (cùng delivery khác thân). */
	public static function enqueue( $delivery, $event, $body ) {
		global $wpdb;
		$sha = hash( 'sha256', $body ); $now = self::now();
		$n = $wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO ' . self::t( 'sync_queue' ) . ' (delivery_id,gh_event,body_sha,body,status,received_at,updated_at) VALUES (%s,%s,%s,%s,%s,%s,%s)', $delivery, $event, $sha, $body, 'queued', $now, $now ) );
		if ( $n ) return 'queued';
		$old = $wpdb->get_var( $wpdb->prepare( 'SELECT body_sha FROM ' . self::t( 'sync_queue' ) . ' WHERE delivery_id = %s', $delivery ) );
		if ( $old === $sha ) return 'duplicate';
		// không ghi đè bản đầu: lưu bản lạ thành dòng riêng ở trạng thái quarantined để người trực xem
		$wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO ' . self::t( 'sync_queue' ) . ' (delivery_id,gh_event,body_sha,body,status,last_error,received_at,updated_at) VALUES (%s,%s,%s,%s,%s,%s,%s,%s)',
			substr( $delivery, 0, 60 ) . '#' . substr( $sha, 0, 16 ), $event, $sha, $body, 'quarantined', 'R-LA-10: cùng X-GitHub-Delivery, khác thân', $now, $now ) );
		return 'quarantined';
	}

	/** Thuê một dòng (nguyên tử theo điều kiện UPDATE). Trả dòng hoặc null. */
	public static function lease( $seconds = 120 ) {
		global $wpdb;
		$q = self::t( 'sync_queue' ); $now = self::now();
		// [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — dòng đã thuê đủ MAX_ATTEMPTS mà hết hạn (worker chết giữa chừng, lỗi fatal) ⇒ failed, không thuê lại mãi
		$wpdb->query( $wpdb->prepare( "UPDATE $q SET status = 'failed', last_error = 'hết số lần thử (lease hết hạn)', lease_until = NULL, updated_at = %s WHERE status = 'leased' AND lease_until < %s AND attempts >= %d", $now, $now, TOL_Worker::MAX_ATTEMPTS ) );
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM $q WHERE status = 'queued' OR (status = 'leased' AND lease_until < %s) ORDER BY id LIMIT 10", $now ) );
		foreach ( $ids as $id ) {
			$until = gmdate( 'Y-m-d H:i:s', time() + $seconds );
			$got = $wpdb->query( $wpdb->prepare( "UPDATE $q SET status = 'leased', lease_until = %s, attempts = attempts + 1, updated_at = %s WHERE id = %d AND (status = 'queued' OR (status = 'leased' AND lease_until < %s))", $until, $now, $id, $now ) );
			if ( $got ) return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $q WHERE id = %d", $id ) );
		}
		return null;
	}

	public static function finish( $id, $status, $error = '', $event_id = '' ) {
		global $wpdb;
		$set = array( 'status' => $status, 'last_error' => substr( (string) $error, 0, 255 ), 'event_id' => (string) $event_id, 'lease_until' => null, 'updated_at' => self::now() );
		// [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — xong / bỏ qua ⇒ xoá thân (sự kiện đã ở sổ; giữ body_sha để nhận ra gửi lại). Cách ly / từ chối / hỏng giữ thân cho người trực.
		if ( in_array( $status, array( 'done', 'ignored' ), true ) ) $set['body'] = '';
		$wpdb->update( self::t( 'sync_queue' ), $set, array( 'id' => (int) $id ) );
	}

	/** [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — dọn hàng đợi: dòng xong / bỏ qua cũ hơn $days ngày. Không chạm sổ bol_events. */
	public static function prune_queue( $days = 30 ) {
		global $wpdb;
		return (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::t( 'sync_queue' ) . " WHERE status IN ('done','ignored') AND updated_at < %s LIMIT 5000", gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) );
	}

	/** [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — khoá nguyên tử MySQL GET_LOCK (thay cặp get/set_transient có khe chạy đua). */
	public static function lock( $name ) { global $wpdb; return '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $wpdb->prefix . $name ) ); }
	public static function unlock( $name ) { global $wpdb; $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $wpdb->prefix . $name ) ); }

	/** [2026-12-11 06:56 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — số dòng chưa xong (queued + leased). */
	public static function pending() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::t( 'sync_queue' ) . " WHERE status IN ('queued','leased')" );
	}

	public static function queue_counts() {
		global $wpdb;
		$out = array();
		foreach ( (array) $wpdb->get_results( 'SELECT status, COUNT(*) n FROM ' . self::t( 'sync_queue' ) . ' GROUP BY status' ) as $r ) $out[ $r->status ] = (int) $r->n;
		return $out;
	}

	// ── thế hệ ───────────────────────────────────────────────────────────────────────
	public static function active() {
		global $wpdb;
		$g = wp_cache_get( 'active', 'tol' );
		if ( false !== $g ) return $g ?: null;
		$g = $wpdb->get_row( 'SELECT id, generation, source_sha, scope_hash, signature_state, status, projection_hash, created_at FROM ' . self::t( 'generations' ) . " WHERE status = 'active' ORDER BY id DESC LIMIT 1" );
		wp_cache_set( 'active', $g ?: 0, 'tol' );
		return $g ?: null;
	}

	/** Ghi lại lần đồng bộ hỏng / bị cách ly — không đụng thế hệ đang dùng. */
	public static function record_failure( $status, $errors, $manifest = null, $sig = '' ) {
		global $wpdb;
		$wpdb->insert( self::t( 'generations' ), array(
			'generation' => $manifest && isset( $manifest->generation ) && is_int( $manifest->generation ) ? $manifest->generation : 0,
			'source_sha' => $manifest && isset( $manifest->source_sha ) && is_string( $manifest->source_sha ) ? substr( $manifest->source_sha, 0, 40 ) : '',
			'signature_state' => $sig, 'status' => $status,
			'manifest' => $manifest ? json_encode( $manifest, TOL_Json::FLAGS ) : null,
			'errors' => implode( "\n", array_slice( (array) $errors, 0, 50 ) ), 'created_at' => self::now(),
		) );
		self::prune();
	}

	/** Ghi thế hệ mới + tệp trong một giao dịch rồi mới bật active (nguyên tử: lỗi giữa chừng ⇒ thế hệ cũ vẫn dùng). */
	public static function activate( $m, $sig, $files ) {
		global $wpdb;
		$wpdb->query( 'START TRANSACTION' );
		$ok = $wpdb->insert( self::t( 'generations' ), array( 'generation' => $m->generation, 'source_sha' => $m->source_sha, 'scope_hash' => $m->scope_hash, 'signature_state' => $sig, 'status' => 'staged', 'manifest' => json_encode( $m, TOL_Json::FLAGS ), 'errors' => '', 'created_at' => self::now() ) );
		$gid = (int) $wpdb->insert_id;
		foreach ( $files as $path => $f ) {
			if ( ! $ok ) break;
			$ok = $wpdb->insert( self::t( 'files' ), array( 'generation_id' => $gid, 'path' => $path, 'sha256' => $f['sha256'], 'body' => $f['body'] ) );
		}
		if ( $ok ) {
			$wpdb->query( 'UPDATE ' . self::t( 'generations' ) . " SET status = 'superseded' WHERE status = 'active'" );
			$ok = false !== $wpdb->update( self::t( 'generations' ), array( 'status' => 'active' ), array( 'id' => $gid ) );
		}
		$err = (string) $wpdb->last_error; // [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — đọc TRƯỚC ROLLBACK (lệnh ROLLBACK xoá last_error ⇒ thông báo từng rỗng)
		$wpdb->query( $ok ? 'COMMIT' : 'ROLLBACK' );
		wp_cache_delete( 'active', 'tol' );
		if ( ! $ok ) return new WP_Error( 'tol_db', 'Không ghi được thế hệ mới: ' . ( '' !== $err ? $err : 'không rõ' ) );
		self::prune();
		return $gid;
	}

	public static function set_projection_hash( $gid, $hash ) {
		global $wpdb;
		$wpdb->update( self::t( 'generations' ), array( 'projection_hash' => $hash ), array( 'id' => (int) $gid ) );
		wp_cache_delete( 'active', 'tol' );
	}

	/** Giữ KEEP_GENERATIONS thế hệ có tệp gần nhất (bản sao của dữ liệu công khai, không phải sổ) và 200 dòng nhật ký. */
	public static function prune() {
		global $wpdb;
		$g = self::t( 'generations' );
		$keep = $wpdb->get_col( "SELECT id FROM $g WHERE status IN ('active','superseded') ORDER BY id DESC LIMIT " . (int) self::KEEP_GENERATIONS );
		if ( $keep ) $wpdb->query( 'DELETE FROM ' . self::t( 'files' ) . ' WHERE generation_id NOT IN (' . implode( ',', array_map( 'intval', $keep ) ) . ')' );
		$floor = (int) $wpdb->get_var( "SELECT id FROM $g ORDER BY id DESC LIMIT 1 OFFSET 199" );
		if ( $floor ) $wpdb->query( $wpdb->prepare( "DELETE FROM $g WHERE id <= %d AND status <> 'active'", $floor ) );
	}

	public static function file( $path, $gid = null ) {
		global $wpdb;
		if ( null === $gid ) { $a = self::active(); if ( ! $a ) return null; $gid = $a->id; }
		$key = $gid . ':' . $path;
		$hit = wp_cache_get( $key, 'tol_files' );
		if ( false !== $hit ) return $hit;
		$b = $wpdb->get_var( $wpdb->prepare( 'SELECT body FROM ' . self::t( 'files' ) . ' WHERE generation_id = %d AND path = %s', $gid, $path ) );
		if ( null !== $b ) wp_cache_set( $key, $b, 'tol_files' );
		return $b;
	}

	public static function file_paths( $gid ) {
		global $wpdb;
		return $wpdb->get_col( $wpdb->prepare( 'SELECT path FROM ' . self::t( 'files' ) . ' WHERE generation_id = %d ORDER BY path', $gid ) );
	}

	public static function recent_generations( $n = 10 ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT id, generation, source_sha, signature_state, status, projection_hash, errors, created_at FROM ' . self::t( 'generations' ) . ' ORDER BY id DESC LIMIT %d', $n ) );
	}

	public static function recent_queue( $n = 10 ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT id, delivery_id, gh_event, status, attempts, last_error, event_id, received_at FROM ' . self::t( 'sync_queue' ) . ' ORDER BY id DESC LIMIT %d', $n ) );
	}
}
