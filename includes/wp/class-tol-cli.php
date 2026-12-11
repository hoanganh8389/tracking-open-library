<?php
/**
 * [2026-12-11 05:19 PM Johnny Chu - Chu Hoàng Anh] LCL-C03 — lệnh WP-CLI (multisite: thêm --url=<site>):
 *   wp tol sync [--force]     đồng bộ thế hệ mới từ bizcity-platform
 *   wp tol worker [--limit=N] xử lý hàng đợi webhook
 *   wp tol status             thế hệ đang dùng, hàng đợi, projection
 *   wp tol replay             dựng lại CPT từ sổ cục bộ (in băm projection)
 * [2026-12-11 06:56 PM Johnny Chu - Chu Hoàng Anh] LCL-C06:
 *   wp tol reconcile          đọc REST công khai GitHub, lấy lại sự kiện PR bị mất webhook (chỉ đọc, không token)
 *   wp tol export <tệp> [--force]   sao lưu sổ (bizcity_library_backup@1)
 *   wp tol import <tệp>       khôi phục CHỈ THÊM, kiểm băm + luật từng sự kiện, in băm projection trước / sau
 */
/* [2026-12-11 07:32 PM Johnny Chu - Chu Hoàng Anh] LCL-C07:
 *   wp tol claims list        hồ sơ đã nhận (mã số, handle, ngày)
 *   wp tol claims remove <N>  gỡ hồ sơ gh:N (quản trị, ví dụ theo yêu cầu người đó) — ghi nhật ký
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_CLI {
	/** @subcommand sync */
	public function sync( $args, $assoc ) {
		$r = TOL_Sync::run( ! empty( $assoc['force'] ) );
		$line = "{$r['status']}: {$r['message']}";
		in_array( $r['status'], array( 'active', 'unchanged' ), true ) ? WP_CLI::success( $line ) : WP_CLI::error( $line );
	}

	public function worker( $args, $assoc ) {
		$r = TOL_Worker::run( isset( $assoc['limit'] ) ? max( 1, (int) $assoc['limit'] ) : 50 );
		WP_CLI::success( wp_json_encode( $r ) );
	}

	public function status() {
		$a = TOL_Store::active();
		WP_CLI::line( 'thế hệ: ' . ( $a ? "{$a->generation} @ {$a->source_sha} {$a->signature_state} (projection {$a->projection_hash})" : 'chưa có' ) );
		WP_CLI::line( 'hàng đợi: ' . wp_json_encode( TOL_Store::queue_counts() ) );
		WP_CLI::line( 'projection: ' . wp_json_encode( get_option( 'tol_projection' ) ) );
	}

	public function reconcile() {
		$r = TOL_Reconcile::run();
		in_array( $r['status'], array( 'done', 'off' ), true ) ? WP_CLI::success( wp_json_encode( $r ) ) : WP_CLI::warning( wp_json_encode( $r ) );
	}

	public function export( $args, $assoc ) {
		if ( empty( $args[0] ) ) WP_CLI::error( 'cần đường tệp' );
		if ( file_exists( $args[0] ) && empty( $assoc['force'] ) ) WP_CLI::error( 'tệp đã có — thêm --force để ghi đè' );
		$t = TOL_Backup::export();
		if ( false === file_put_contents( $args[0], $t ) ) WP_CLI::error( 'không ghi được tệp' );
		$h = json_decode( strtok( $t, "\n" ), true );
		WP_CLI::success( "{$h['events']} sự kiện, projection {$h['projection_hash']}" );
	}

	public function import( $args ) {
		if ( empty( $args[0] ) || ! is_readable( $args[0] ) ) WP_CLI::error( 'không đọc được tệp' );
		$r = TOL_Backup::import( file_get_contents( $args[0] ) );
		'done' === $r['status'] ? WP_CLI::success( wp_json_encode( $r ) ) : WP_CLI::error( wp_json_encode( $r ) );
	}

	public function claims( $args ) {
		$sub = isset( $args[0] ) ? $args[0] : 'list';
		if ( 'list' === $sub ) { foreach ( TOL_OAuth::claims() as $id => $c ) WP_CLI::line( $id . "\t@" . $c['login'] . "\t" . gmdate( 'Y-m-d', (int) $c['at'] ) ); return; }
		if ( 'remove' === $sub && isset( $args[1] ) && preg_match( '/^[0-9]{1,12}$/D', $args[1] ) ) {
			$c = TOL_OAuth::claims(); $id = 'gh:' . $args[1];
			if ( ! isset( $c[ $id ] ) ) WP_CLI::error( "$id chưa nhận hồ sơ" );
			unset( $c[ $id ] ); update_option( TOL_OAuth::OPTION, $c, false ); TOL_Store::log_moderation( 0, 0, 'unlinked-admin:' . $id );
			WP_CLI::success( "đã gỡ $id" ); return;
		}
		WP_CLI::error( 'dùng: wp tol claims list | wp tol claims remove <mã số>' );
	}

	public function replay() {
		$p = TOL_Projection::refresh();
		WP_CLI::success( "{$p['hash']} " . wp_json_encode( $p['counts'] ) );
	}
}
