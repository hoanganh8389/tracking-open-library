<?php
/**
 * [2026-12-11 05:19 PM Johnny Chu - Chu Hoàng Anh] LCL-C03 — lệnh WP-CLI (multisite: thêm --url=<site>):
 *   wp tol sync [--force]     đồng bộ thế hệ mới từ bizcity-platform
 *   wp tol worker [--limit=N] xử lý hàng đợi webhook
 *   wp tol status             thế hệ đang dùng, hàng đợi, projection
 *   wp tol replay             dựng lại CPT từ sổ cục bộ (in băm projection)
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

	public function replay() {
		$p = TOL_Projection::refresh();
		WP_CLI::success( "{$p['hash']} " . wp_json_encode( $p['counts'] ) );
	}
}
