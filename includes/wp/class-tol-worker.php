<?php
/**
 * [2026-12-11 05:19 PM Johnny Chu - Chu Hoàng Anh] LCL-C03 — worker hàng đợi: thuê dòng → TOL_Rules::from_github (R-LA-12, cùng vector với Node)
 * → kiểm luật → ghi sổ bol_events (chỉ thêm). Không có repos.json đã kiểm (chưa đồng bộ lần nào) ⇒ để lại hàng đợi, không đoán repo.
 * Sự kiện webhook là "observed" / merge "pending" cho tới khi bên phát (bizcity-platform) xuất bản bản xác minh qua REST.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Worker {
	const MAX_ATTEMPTS = 5;

	/** Hẹn worker chạy sớm (sau khi nhận webhook). */
	public static function kick() {
		if ( ! wp_next_scheduled( 'tol_worker' ) ) wp_schedule_single_event( time(), 'tol_worker' );
	}

	/** Chạy tối đa $limit dòng. Trả bảng đếm kết quả. */
	public static function run( $limit = 50 ) {
		TOL_Store::maybe_install();
		$out = array( 'added' => 0, 'duplicate' => 0, 'ignored' => 0, 'rejected' => 0, 'quarantined' => 0, 'retry' => 0, 'failed' => 0 );
		$repos_raw = TOL_Store::file( 'library/repos.json' );
		$repos = $repos_raw ? TOL_Json::decode( $repos_raw ) : null;
		if ( ! $repos ) return $out + array( 'waiting' => 'chưa có library/repos.json đã kiểm — chạy đồng bộ trước' );
		$dirty = false;
		for ( $i = 0; $i < $limit; $i++ ) {
			$row = TOL_Store::lease();
			if ( ! $row ) break;
			try {
				$payload = TOL_Json::decode( $row->body, $ok );
				if ( ! $ok ) { TOL_Store::finish( $row->id, 'rejected', 'thân không phải JSON' ); $out['rejected']++; continue; }
				$r = TOL_Rules::from_github( $payload, $row->gh_event, 'webhook', $repos, str_replace( ' ', 'T', $row->received_at ) . 'Z' );
				if ( ! empty( $r['ignored'] ) ) { TOL_Store::finish( $row->id, 'ignored', is_string( $r['ignored'] ) ? $r['ignored'] : '' ); $out['ignored']++; continue; }
				if ( ! empty( $r['rejected'] ) || empty( $r['event'] ) ) { TOL_Store::finish( $row->id, 'rejected', is_string( $r['rejected'] ?? null ) ? $r['rejected'] : 'không chuẩn hoá được' ); $out['rejected']++; continue; }
				$e = $r['event'];
				$errs = TOL_Rules::check_activity( $e );
				if ( $errs ) { TOL_Store::finish( $row->id, 'rejected', $errs[0]['rule'] . ': ' . $errs[0]['message'] ); $out['rejected']++; continue; }
				$s = TOL_Store::add_event( $e, 'webhook' );
				// [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — lỗi CSDL khi ghi sổ ⇒ thử lại (hết lượt ⇒ failed), không đánh dấu xong
				if ( 'error' === $s ) throw new RuntimeException( 'ghi sổ lỗi CSDL' );
				if ( 'conflict' === $s ) { TOL_Store::finish( $row->id, 'quarantined', 'R-LA-10: cùng khoá khác băm — replay cách ly cả hai', $e->event_id ); $out['quarantined']++; $dirty = true; continue; }
				TOL_Store::finish( $row->id, 'done', '', $e->event_id );
				$out[ $s ]++;
				if ( 'added' === $s ) $dirty = true;
			} catch ( Throwable $t ) {
				$final = (int) $row->attempts >= self::MAX_ATTEMPTS;
				TOL_Store::finish( $row->id, $final ? 'failed' : 'queued', get_class( $t ) . ': ' . $t->getMessage() );
				$out[ $final ? 'failed' : 'retry' ]++;
			}
		}
		if ( $dirty ) TOL_Projection::refresh();
		TOL_Store::prune_queue(); // [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — dòng xong / bỏ qua > 30 ngày
		return $out;
	}
}
