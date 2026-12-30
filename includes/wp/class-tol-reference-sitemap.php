<?php
/**
 * [2026-12-11 10:04 PM Johnny Chu - Chu Hoàng Anh] LCL-REF — sitemap WordPress "bolref": trang thư viện, trang loại, trang từng symbol của BẢN MỚI NHẤT
 * (bản cũ có noindex). Nạp khi WP có WP_Sitemaps_Provider (WP ≥ 5.5).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Reference_Sitemap extends WP_Sitemaps_Provider {
	const MAX = 2000;

	public function __construct() { $this->name = 'bolref'; $this->object_type = 'bolref'; }

	private function urls() {
		$out = TOL_Ba_Page::sitemap_urls(); // [2026-12-30 06:14 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-SEO
		if ( ! TOL_Reference_Pages::page_id() ) return $out;
		if ( TOL_Impact_Page::summary() ) { $out[] = TOL_Impact_Page::url( 'en' ); $out[] = TOL_Impact_Page::url( 'vi' ); } // [2026-12-12 02:43 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — trang tác động (Q-LCL-27)
		if ( TOL_Repos_Page::repos() ) { $out[] = TOL_Repos_Page::url( 'en' ); $out[] = TOL_Repos_Page::url( 'vi' ); } // [2026-12-12 06:52 PM Johnny Chu - Chu Hoàng Anh] MAT-10e — danh sách repo
		if ( TOL_Agents_Page::rows() ) { $out[] = TOL_Agents_Page::url( 'en' ); $out[] = TOL_Agents_Page::url( 'vi' ); } // [2026-12-12 10:06 PM Johnny Chu - Chu Hoàng Anh] MAT-10e — agent
		if ( TOL_Reference_Pages::libs() ) { $out[] = TOL_Benchmark_Page::url( 'en' ); $out[] = TOL_Benchmark_Page::url( 'vi' ); } // [2026-12-13 12:46 AM Johnny Chu - Chu Hoàng Anh]
		// [2026-12-14 12:29 AM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — danh sách và trang từng sợi
		if ( $silks = array_values( array_filter( TOL_Silk_Page::items(), function ( $x ) { return empty( $x['community'] ); } ) ) ) /* [2026-12-14 05:40 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3: repo cộng đồng không vào sitemap */ foreach ( array( 'en', 'vi' ) as $l ) { $out[] = TOL_Silk_Page::url( $l ); foreach ( $silks as $it ) $out[] = TOL_Silk_Page::url_item( $it, $l ); foreach ( $silks as $it ) $out[ 'r' . $l . $it['owner'] . '/' . $it['repo'] ] = TOL_Silk_Page::url_repo( $it['owner'], $it['repo'], $l ); }
		foreach ( TOL_Reference_Pages::libs() as $lib ) {
			$rows = TOL_Reference_Pages::rows( $lib );
			$out[] = TOL_Reference_Pages::url_lib( $lib );
			foreach ( TOL_Reference::counts( $rows ) as $k => $n ) if ( $n ) $out[] = TOL_Reference_Pages::url_kind( $lib, $k );
			foreach ( $rows as $r ) {
				$dup = count( TOL_Reference::find( $rows, $r['kind'], $r['name'] ) ) > 1;
				$out[] = TOL_Reference_Pages::url_symbol( $lib, $r['kind'], $r['name'], '', $dup ? $r['package'] : '' );
			}
		}
		return array_values( $out );
	}

	public function get_url_list( $page_num, $object_subtype = '' ) {
		return array_map( function ( $u ) { return array( 'loc' => $u ); }, array_slice( $this->urls(), ( max( 1, (int) $page_num ) - 1 ) * self::MAX, self::MAX ) );
	}

	public function get_max_num_pages( $object_subtype = '' ) { return max( 1, (int) ceil( count( $this->urls() ) / self::MAX ) ); }
}
