<?php
/**
 * [2026-12-31 12:06 AM Johnny Chu - Chu Hoàng Anh] CONG-KHAI — chủ 2026-12-30: điểm kiểm, lượt test, cổng, benchmark, biên nhận agent là thông tin nội bộ kỹ thuật.
 * Khách mở /impact/, /benchmark/, /agents/ (en, vi) ⇒ 302 về trang gốc thư viện, không vào sitemap, không có liên kết. Người có quyền manage_options vẫn xem. Dữ liệu và đồng bộ không đổi.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Private {
	public static function can() { return current_user_can( 'manage_options' ); }

	public static function register() { add_action( 'template_redirect', array( __CLASS__, 'guard' ), 1 ); add_action( 'wp', array( __CLASS__, 'gon' ) ); }

	/** [2026-12-31 05:41 PM Johnny Chu - Chu Hoàng Anh] CONG-KHAI — khách không xem đường tệp test, mã phiếu nghiệm thu và điểm chưa giải của Silk. */
	public static function gon() {
		TOL_Silk::$hide = self::can() ? array() : array( 'tests', 'acceptance', 'limits' );
		// [2026-12-31 11:42 PM Johnny Chu - Chu Hoàng Anh] CONG-KHAI — trang thư viện của khách: lọc liên kết tài liệu nội bộ và mã phiếu còn lại.
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
		if ( ! self::can() && preg_match( '~/open-(library|ba)(/|\?|$)~', $uri ) ) ob_start( array( 'TOL_Scrub', 'html' ) );
	}

	/** Đang ở tuyến nội bộ? */
	public static function here() { return (bool) ( TOL_Impact_Page::lang() || TOL_Benchmark_Page::lang() || TOL_Agents_Page::lang() ); }

	public static function guard() {
		if ( ! self::here() ) return;
		nocache_headers();
		if ( self::can() ) { header( 'X-Robots-Tag: noindex, nofollow' ); return; }
		wp_safe_redirect( TOL_Reference_Pages::base_url(), 302 );
		exit;
	}
}
