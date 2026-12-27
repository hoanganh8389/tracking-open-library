<?php
/**
 * [2026-12-11 05:55 PM Johnny Chu - Chu Hoàng Anh] LCL-C04 — danh mục symbol từ tệp ĐÃ KIỂM của thế hệ đang dùng (bản phát hành mới nhất mỗi thư viện,
 * khuôn bizcity_symbol_inventory@1). Dùng cho trang tài sản (chữ ký, mô tả, vai), ô "dùng theo vai" và chủ sở hữu của tài sản được dùng lại.
 * Chỉ trường cần hiển thị; đệm theo id thế hệ (đổi thế hệ ⇒ tự hết hạn).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Catalog {
	/** id ⇒ array( library, release, kind, name, package, signature, summary|null, role|null, role2[] ). */
	public static function symbols() {
		static $mem = null;
		$a = TOL_Store::active();
		if ( ! $a ) return array();
		if ( null !== $mem && $mem[0] === $a->id ) return $mem[1];
		$key = 'tol_catalog2_' . $a->id; // [2026-12-11 10:04 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — khuôn đệm mới (thêm entries)
		$map = get_transient( $key );
		if ( ! is_array( $map ) ) {
			$map = array();
			$idx = json_decode( (string) TOL_Store::file( 'library/index.json' ), true );
			foreach ( isset( $idx['repos'] ) ? $idx['repos'] : array() as $lib => $r ) {
				$rels = isset( $r['releases'] ) ? $r['releases'] : array();
				$last = end( $rels );
				if ( ! $last || ! TOL_Library_Shortcode::valid_rel( $last['file'] ) ) continue;
				$inv = json_decode( (string) TOL_Store::file( 'library/' . $last['file'] ), true );
				foreach ( isset( $inv['symbols'] ) ? $inv['symbols'] : array() as $s ) {
					if ( isset( $map[ $s['id'] ] ) ) continue; // một mã một chủ: thư viện đầu tiên theo mục lục
					$map[ $s['id'] ] = array(
						'library' => (string) $lib, 'release' => (string) $last['release'], 'kind' => (string) $s['kind'], 'name' => (string) $s['name'],
						'package' => isset( $s['package'] ) ? (string) $s['package'] : '', 'signature' => (string) $s['signature']['value'],
						'entries' => isset( $s['public']['entries'] ) && is_array( $s['public']['entries'] ) ? array_values( array_filter( $s['public']['entries'], function ( $e ) { return is_string( $e ) && preg_match( TOL_Reference::PKG_RE, $e ); } ) ) : array(), // [2026-12-11 10:04 PM Johnny Chu - Chu Hoàng Anh] LCL-REF
						'summary' => 'unknown' === $s['summary']['source'] ? null : (string) $s['summary']['value'],
						// [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — vai phải đúng khuôn 3 chữ in hoa (như bộ làm sạch agent); sai khuôn ⇒ coi như chưa khai
						'role' => 'unknown' === $s['role']['source'] || ! is_string( $s['role']['value'] ) || ! preg_match( '/^[A-Z]{3}$/D', $s['role']['value'] ) ? null : $s['role']['value'],
						'role2' => empty( $s['role']['secondary'] ) || ! is_array( $s['role']['secondary'] ) ? array() : array_values( array_filter( $s['role']['secondary'], function ( $r ) { return is_string( $r ) && preg_match( '/^[A-Z]{3}$/D', $r ); } ) ),
					);
				}
			}
			set_transient( $key, $map, DAY_IN_SECONDS );
		}
		$mem = array( $a->id, $map );
		return $map;
	}

	public static function get( $id ) { $m = self::symbols(); return isset( $m[ $id ] ) ? $m[ $id ] : null; }

	/** asset_id ⇒ vai chính (thiếu ⇒ không có khoá ⇒ ô UNKNOWN). */
	public static function roles() {
		$out = array();
		foreach ( self::symbols() as $id => $s ) if ( $s['role'] ) $out[ $id ] = $s['role'];
		return $out;
	}

	/** Độ phủ của thư viện ở bản mới nhất (mục lục), hoặc null. */
	public static function coverage( $library ) {
		$library = TOL_Rules::canonical_library( $library ); // [2026-12-27 11:00 PM Johnny Chu - Chu Hoàng Anh] OBM-G4
		$idx = json_decode( (string) TOL_Store::file( 'library/index.json' ), true );
		if ( empty( $idx['repos'][ $library ]['releases'] ) ) return null;
		$rels = $idx['repos'][ $library ]['releases']; $last = end( $rels );
		return array( 'release' => $last['release'], 'counts' => $last['counts'] );
	}

	/** Tên ngắn ⇒ slug và ngược lại (library/repos.json). */
	public static function repos() {
		$r = TOL_Json::decode( (string) TOL_Store::file( 'library/repos.json' ) );
		$out = array();
		if ( $r && isset( $r->repos ) ) foreach ( get_object_vars( $r->repos ) as $name => $x ) $out[ $name ] = $x->repo_slug;
		return $out;
	}
}
