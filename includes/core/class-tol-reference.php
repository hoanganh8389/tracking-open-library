<?php
/**
 * [2026-12-11 10:04 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — tra cứu kiểu Reference (PHASE-005 · 32 B.2 LCL-REF, chủ duyệt đường dẫn 2026-12-11).
 * Phần THUẦN (tests/run.php T14, không cần WordPress): chuẩn hoá dòng symbol, tìm theo loại + tên, đếm, lọc A–Z, lịch sử theo bản,
 * dòng import theo public.entries (không theo package: symbol xuất lại khai ở gói khác), link nguồn GitHub ghim SHA.
 * Mọi đầu vào là tệp ĐÃ KIỂM của thế hệ đang dùng; vẫn kiểm khuôn từng trường (sai ⇒ bỏ trường đó, không đoán).
 */
if ( ! defined( 'ABSPATH' ) && ! defined( 'TOL_CLI' ) ) exit;

final class TOL_Reference {
	/** Loại trong đường dẫn ⇒ nhãn (số nhiều cho tiêu đề danh sách, số ít cho tiêu đề trang symbol). */
	const KINDS = array(
		'function'  => array( 'Hàm', 'hàm' ),
		'class'     => array( 'Lớp', 'lớp' ),
		'interface' => array( 'Interface', 'interface' ),
		'type'      => array( 'Kiểu', 'kiểu' ),
		'const'     => array( 'Hằng', 'hằng' ),
	);
	const PER_PAGE = 100;
	const LIB_RE   = '/^[a-z][a-z0-9-]{1,49}$/D';
	const NAME_RE  = '/^[A-Za-z_$][A-Za-z0-9_$]{0,119}$/D';
	const PKG_RE   = '~^@?[a-z0-9][a-z0-9._-]{0,60}(/[a-z0-9][a-z0-9._-]{0,60}){0,8}$~D'; // [2026-12-11 11:21 PM Johnny Chu - Chu Hoàng Anh] LCL-META — lối vào sâu của Platform (core/authz/engine)
	const PATH_RE  = '~^[A-Za-z0-9_][A-Za-z0-9._/-]{0,299}$~D';
	const ROLE_RE  = '/^[A-Z]{3}$/D';

	public static function valid_kind( $k ) { return is_string( $k ) && isset( self::KINDS[ $k ] ); }
	public static function valid_name( $n ) { return is_string( $n ) && (bool) preg_match( self::NAME_RE, $n ); }
	/** [2026-12-12 02:43 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — R-LIM-9 (Q-LCL-27): đường dẫn của trang và mã ngôn ngữ không bao giờ là tên thư viện. */
	const RESERVED_RE = '/^(impact|capability|intent|industry|repos|agents|benchmark|silk|silks|portfolio|[a-z]{2}(-[a-z]{2})?)$/D'; // [2026-12-12 06:52 PM Johnny Chu - Chu Hoàng Anh] MAT-10e — thêm repos, agents
	public static function valid_lib( $l ) { return is_string( $l ) && (bool) preg_match( self::LIB_RE, $l ) && ! preg_match( self::RESERVED_RE, $l ); }

	private static function known( $f ) { return is_array( $f ) && isset( $f['value'], $f['source'] ) && 'unknown' !== $f['source'] && is_string( $f['value'] ) && '' !== $f['value']; }

	/** Một symbol của bizcity_symbol_inventory@1 ⇒ dòng đã kiểm khuôn, hoặc null (loại / tên lạ ⇒ không có trang). */
	public static function row( $s ) {
		if ( ! is_array( $s ) || ! isset( $s['id'], $s['kind'], $s['name'] ) || ! self::valid_kind( $s['kind'] ) || ! self::valid_name( $s['name'] ) || ! is_string( $s['id'] ) ) return null;
		$entries = array();
		foreach ( isset( $s['public']['entries'] ) && is_array( $s['public']['entries'] ) ? $s['public']['entries'] : array() as $e ) if ( is_string( $e ) && preg_match( self::PKG_RE, $e ) ) $entries[] = $e;
		$pkg = isset( $s['package'] ) && is_string( $s['package'] ) && preg_match( self::PKG_RE, $s['package'] ) ? $s['package'] : '';
		$role = self::known( isset( $s['role'] ) ? $s['role'] : null ) && preg_match( self::ROLE_RE, $s['role']['value'] ) ? $s['role']['value'] : null;
		$role2 = array();
		if ( $role && ! empty( $s['role']['secondary'] ) && is_array( $s['role']['secondary'] ) ) foreach ( $s['role']['secondary'] as $r ) if ( is_string( $r ) && preg_match( self::ROLE_RE, $r ) ) $role2[] = $r;
		return array(
			'id'        => $s['id'],
			'kind'      => $s['kind'],
			'name'      => $s['name'],
			'package'   => $pkg,
			'entries'   => $entries ? $entries : ( $pkg ? array( $pkg ) : array() ),
			'path'      => isset( $s['path'] ) && is_string( $s['path'] ) && preg_match( self::PATH_RE, $s['path'] ) && false === strpos( $s['path'], '..' ) ? $s['path'] : '',
			'line'      => isset( $s['line'] ) && is_int( $s['line'] ) && $s['line'] > 0 ? $s['line'] : 0,
			'signature' => self::known( isset( $s['signature'] ) ? $s['signature'] : null ) ? $s['signature']['value'] : '',
			'summary'   => self::known( isset( $s['summary'] ) ? $s['summary'] : null ) ? $s['summary']['value'] : null,
			'role'      => $role,
			'role2'     => $role2,
			'layer'     => self::known( isset( $s['layer'] ) ? $s['layer'] : null ) && preg_match( '/^[A-Za-z0-9_-]{1,40}$/D', $s['layer']['value'] ) ? $s['layer']['value'] : null,
		);
	}

	/** Mọi dòng hợp lệ của một bản, sắp theo tên (không phân biệt hoa thường) rồi id ⇒ thứ tự tất định. */
	public static function rows( $inv ) {
		$out = array();
		foreach ( is_array( $inv ) && isset( $inv['symbols'] ) && is_array( $inv['symbols'] ) ? $inv['symbols'] : array() as $s ) { $r = self::row( $s ); if ( $r ) $out[] = $r; }
		usort( $out, function ( $a, $b ) { return strcasecmp( $a['name'], $b['name'] ) ?: strcmp( $a['name'], $b['name'] ) ?: strcmp( $a['id'], $b['id'] ); } );
		return $out;
	}

	/** Loại + tên (phân biệt hoa thường) ⇒ mọi dòng khớp; hai gói trùng ⇒ nhiều dòng (trang chọn gói). $pkg lọc khi có. */
	public static function find( $rows, $kind, $name, $pkg = '' ) {
		$m = array();
		foreach ( $rows as $r ) if ( $r['kind'] === $kind && $r['name'] === $name && ( '' === $pkg || $r['package'] === $pkg ) ) $m[] = $r;
		return $m;
	}

	public static function counts( $rows ) {
		$c = array_fill_keys( array_keys( self::KINDS ), 0 );
		foreach ( $rows as $r ) $c[ $r['kind'] ]++;
		return $c;
	}

	/** Chữ cái nhóm A–Z; không phải chữ cái Latin ⇒ "#". */
	public static function letter( $name ) { $c = strtoupper( substr( ltrim( (string) $name, '_$' ), 0, 1 ) ); return preg_match( '/^[A-Z]$/D', $c ) ? $c : '#'; }

	/** Lọc danh sách: kind, pkg, letter, q (tên / mô tả, không phân biệt hoa thường). */
	public static function filter( $rows, $f ) {
		$out = array();
		foreach ( $rows as $r ) {
			if ( ! empty( $f['kind'] ) && $r['kind'] !== $f['kind'] ) continue;
			if ( ! empty( $f['pkg'] ) && $r['package'] !== $f['pkg'] && ! in_array( $f['pkg'], $r['entries'], true ) ) continue;
			if ( ! empty( $f['letter'] ) && self::letter( $r['name'] ) !== $f['letter'] ) continue;
			if ( ! empty( $f['q'] ) && false === stripos( $r['name'] . ' ' . (string) $r['summary'], $f['q'] ) ) continue;
			$out[] = $r;
		}
		return $out;
	}

	/** Các gói (theo entries) có trong tập dòng, sắp xếp. */
	public static function packages( $rows ) {
		$p = array();
		foreach ( $rows as $r ) foreach ( $r['entries'] as $e ) $p[ $e ] = isset( $p[ $e ] ) ? $p[ $e ] + 1 : 1;
		ksort( $p );
		return $p;
	}

	/** Dòng import cho từng lối vào công khai. Interface / type ⇒ "import type". */
	public static function imports( $r ) {
		$out = array();
		foreach ( $r['entries'] as $e ) $out[] = 'import ' . ( in_array( $r['kind'], array( 'interface', 'type' ), true ) ? 'type ' : '' ) . '{ ' . $r['name'] . " } from '" . $e . "';";
		return $out;
	}

	/** Link nguồn ghim SHA; thiếu / sai khuôn ⇒ ''. */
	public static function source_url( $repo_slug, $sha, $path, $line ) {
		if ( ! is_string( $repo_slug ) || ! preg_match( '~^[A-Za-z0-9-]{1,39}/[A-Za-z0-9._-]{1,100}$~D', $repo_slug ) || ! is_string( $sha ) || ! preg_match( '/^[0-9a-f]{40}$/D', $sha ) || '' === $path ) return '';
		$p = implode( '/', array_map( 'rawurlencode', explode( '/', $path ) ) );
		return 'https://github.com/' . $repo_slug . '/blob/' . $sha . '/' . $p . ( $line > 0 ? '#L' . (int) $line : '' );
	}

	/**
	 * Lịch sử theo bản (thuần). $releases: mảng theo thứ tự cũ ⇒ mới, mỗi phần tử array( 'release', 'by_id' => id ⇒ chữ ký, 'changes' => id ⇒ [ {type, prs[]} ] ).
	 * Trả array( 'first' => bản đầu tiên có mặt|null, 'rows' => [ {release, present, signature, changes[]} ] mới ⇒ cũ ).
	 * [2026-12-11 11:21 PM Johnny Chu - Chu Hoàng Anh] LCL-META — phần tử có 'packages' (gói thư viện theo dõi ở bản đó) và $entries (lối vào của symbol): bản chưa theo dõi gói nào
	 * của symbol ⇒ in_scope = false ("ngoài phạm vi", không phải "không có"); 'tracked_from' = bản đầu tiên theo dõi, khi muộn hơn bản cũ nhất.
	 */
	public static function history( $id, $releases, $entries = array() ) {
		$first = null; $rows = array(); $from = null; $all = true;
		foreach ( $releases as $y ) {
			$present = isset( $y['by_id'][ $id ] );
			$scope   = $present || self::in_scope( $entries, isset( $y['packages'] ) ? $y['packages'] : null );
			if ( $scope && null === $from ) $from = $y['release'];
			if ( ! $scope ) $all = false;
			if ( $present && null === $first ) $first = $y['release'];
			$rows[] = array( 'release' => $y['release'], 'present' => $present, 'in_scope' => $scope, 'signature' => $present ? $y['by_id'][ $id ] : null, 'changes' => isset( $y['changes'][ $id ] ) ? $y['changes'][ $id ] : array() );
		}
		return array( 'first' => $first, 'tracked_from' => $all ? null : $from, 'rows' => array_reverse( $rows ) );
	}
	/** [2026-12-11 11:21 PM Johnny Chu - Chu Hoàng Anh] LCL-META — gói gốc của lối vào (`@a/b/c/d` ⇒ `@a/b`, `x/y` ⇒ `x`) có trong danh sách gói của bản; không có danh sách ⇒ coi như có. */
	public static function in_scope( $entries, $packages ) {
		if ( ! is_array( $packages ) ) return true;
		foreach ( (array) $entries as $e ) {
			$seg = explode( '/', (string) $e );
			$root = '@' === substr( (string) $e, 0, 1 ) ? implode( '/', array_slice( $seg, 0, 2 ) ) : $seg[0];
			if ( in_array( $root, $packages, true ) ) return true;
		}
		return false;
	}

	/** Biên nhận thay đổi bizcity_symbol_changes@1 ⇒ id ⇒ [ {type, prs[]} ] (chỉ loại và số PR nguyên dương). */
	public static function changes_by_id( $c ) {
		$out = array();
		foreach ( is_array( $c ) && isset( $c['changes'] ) && is_array( $c['changes'] ) ? $c['changes'] : array() as $x ) {
			if ( ! is_array( $x ) || ! isset( $x['id'], $x['type'] ) || ! is_string( $x['id'] ) || ! is_string( $x['type'] ) || ! preg_match( '/^[a-z]{1,20}$/D', $x['type'] ) ) continue;
			$prs = array();
			foreach ( isset( $x['evidence']['prs'] ) && is_array( $x['evidence']['prs'] ) ? $x['evidence']['prs'] : array() as $n ) if ( is_int( $n ) && $n > 0 ) $prs[] = $n;
			$out[ $x['id'] ][] = array( 'type' => $x['type'], 'prs' => $prs );
		}
		return $out;
	}

	/** Symbol khác cùng tệp nguồn (liên quan), tối đa $limit, bỏ chính nó. */
	public static function same_file( $rows, $r, $limit = 12 ) {
		if ( '' === $r['path'] ) return array();
		$out = array();
		foreach ( $rows as $x ) if ( $x['path'] === $r['path'] && $x['id'] !== $r['id'] ) { $out[] = $x; if ( count( $out ) >= $limit ) break; }
		return $out;
	}
}
