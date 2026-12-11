<?php
/**
 * [2026-12-11 06:56 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — sao lưu / khôi phục sổ sự kiện (PHASE-005 · 32 C06). Chỉ sổ bol_events là dữ liệu gốc của site;
 * thế hệ / tệp là bản sao dữ liệu công khai (đồng bộ lại được), bài CPT là projection (replay được), bình luận + nhật ký kiểm duyệt đi theo sao lưu CSDL WordPress.
 * Khuôn bizcity_library_backup@1 (JSONL): dòng đầu = đầu tệp (số dòng, băm projection, băm toàn thân), mỗi dòng sau = { origin, event }.
 * Khôi phục CHỈ THÊM (INSERT IGNORE theo event_id + payload_hash): không xoá, không sửa dòng có sẵn; mỗi sự kiện phải qua luật R-LA trước khi ghi.
 * Băm toàn thân chứng minh tệp nguyên vẹn, KHÔNG chứng minh nguồn — nguồn tin cậy vẫn là đồng bộ lại từ bizcity-platform + đối soát GitHub.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Backup {
	const SCHEMA  = 'bizcity_library_backup@1';
	const ORIGINS = array( 'sync', 'webhook', 'reconcile', 'restore' );

	/** Thuần: dựng nội dung tệp từ danh sách array( origin, event ). */
	public static function build( $rows, $projection_hash, $plugin_version ) {
		$lines = array();
		foreach ( $rows as $r ) $lines[] = json_encode( (object) array( 'origin' => $r[0], 'event' => $r[1] ), TOL_Json::FLAGS );
		$body = implode( "\n", $lines );
		$head = (object) array( 'schema_version' => self::SCHEMA, 'plugin' => $plugin_version, 'events' => count( $lines ), 'projection_hash' => $projection_hash, 'body_sha256' => hash( 'sha256', $body ) );
		return json_encode( $head, TOL_Json::FLAGS ) . "\n" . $body . ( $lines ? "\n" : '' );
	}

	/** Thuần: đọc + kiểm. Trả array( head, rows[ array( origin, event ) ], errors[] ). Một lỗi bất kỳ ⇒ không khôi phục gì. */
	public static function parse( $text ) {
		$errors = array();
		$text = str_replace( "\r\n", "\n", (string) $text );
		$nl = strpos( $text, "\n" );
		if ( false === $nl ) return array( null, array(), array( 'tệp rỗng / thiếu đầu tệp' ) );
		$head = TOL_Json::decode( substr( $text, 0, $nl ), $ok );
		if ( ! $ok || ! ( $head instanceof stdClass ) || self::SCHEMA !== ( isset( $head->schema_version ) ? $head->schema_version : '' ) ) return array( null, array(), array( 'đầu tệp không phải ' . self::SCHEMA ) );
		$body = rtrim( substr( $text, $nl + 1 ), "\n" );
		if ( ! isset( $head->body_sha256 ) || ! hash_equals( (string) $head->body_sha256, hash( 'sha256', $body ) ) ) return array( $head, array(), array( 'băm thân lệch — tệp bị sửa hoặc cắt' ) );
		$rows = array();
		foreach ( '' === $body ? array() : explode( "\n", $body ) as $i => $line ) {
			$x = TOL_Json::decode( $line, $okl );
			if ( ! $okl || ! ( $x instanceof stdClass ) || ! isset( $x->origin, $x->event ) || ! in_array( $x->origin, self::ORIGINS, true ) ) { $errors[] = "dòng " . ( $i + 2 ) . ': khuôn sai'; continue; }
			$errs = TOL_Rules::check_activity( $x->event );
			if ( $errs ) { $errors[] = 'dòng ' . ( $i + 2 ) . ": {$errs[0]['rule']} {$errs[0]['message']}"; continue; }
			$rows[] = array( $x->origin, $x->event );
		}
		if ( count( $rows ) + count( $errors ) !== (int) $head->events ) $errors[] = 'số dòng lệch đầu tệp';
		return array( $head, $rows, $errors );
	}

	/** Mọi dòng của sổ, theo thứ tự ghi (origin + sự kiện). */
	public static function rows() {
		global $wpdb;
		$out = array(); $last = 0; $t = TOL_Store::t( 'events' );
		do {
			$rs = $wpdb->get_results( $wpdb->prepare( "SELECT id, origin, body FROM $t WHERE id > %d ORDER BY id LIMIT 1000", $last ) );
			foreach ( $rs as $r ) { $last = (int) $r->id; $out[] = array( in_array( $r->origin, self::ORIGINS, true ) ? $r->origin : 'restore', TOL_Json::decode( $r->body ) ); }
		} while ( count( $rs ) === 1000 );
		return $out;
	}

	public static function export() {
		$p = TOL_Rules::project( TOL_Store::events() );
		return self::build( self::rows(), $p['hash'], TOL_VERSION );
	}

	/** Khôi phục chỉ thêm. Trả đếm + băm projection sau khi dựng lại. */
	public static function import( $text ) {
		list( $head, $rows, $errors ) = self::parse( $text );
		if ( $errors ) return array( 'status' => 'refused', 'errors' => array_slice( $errors, 0, 10 ) );
		$c = array( 'added' => 0, 'duplicate' => 0, 'conflict' => 0, 'error' => 0 ); // [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — 'error' = lỗi CSDL khi ghi (chạy lại import được: chỉ thêm, trùng bỏ qua)
		foreach ( $rows as $r ) $c[ TOL_Store::add_event( $r[1], $r[0] ) ]++;
		$p = TOL_Projection::refresh();
		return array( 'status' => $c['error'] ? 'partial' : 'done', 'counts' => $c, 'projection_hash' => $p['hash'], 'backup_projection_hash' => $head->projection_hash, 'same' => $p['hash'] === $head->projection_hash );
	}
}
