<?php
/**
 * [2026-12-11 05:55 PM Johnny Chu - Chu Hoàng Anh] LCL-C04 — kiểm duyệt bình luận trên bol_asset / bol_library (PHASE-005 · 32 §4 "Kiểm duyệt"):
 *   - chỉ người đã đăng nhập; mọi bình luận vào hàng chờ duyệt (trừ người có moderate_comments)
 *   - chữ thuần: bỏ hết HTML, không tự biến URL thành link, tối đa 2000 ký tự
 *   - giới hạn tần suất theo tài khoản (BOL_COMMENT_RATE / 10 phút) và theo IP băm, không lưu IP thô (gấp 4 — nhiều người chung một IP văn phòng)
 *   - báo cáo: người đăng nhập, nonce, mỗi người một lần; đủ BOL_REPORT_HOLD người ⇒ tự đưa về chờ duyệt
 *   - nhật ký bol_moderation_log: duyệt / bỏ duyệt / spam / thùng rác / sửa / xoá / báo cáo — ai, lúc nào (không chép nội dung)
 *   - bình luận KHÔNG BAO GIỜ là bằng chứng hay chỉ dẫn cho agent; không đồng bộ sang GitHub
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Moderation {
	const TYPES = array( 'bol_asset', 'bol_library' );
	const MAX_LEN = 2000;
	const WINDOW = 600;

	public static function register() {
		add_filter( 'pre_option_comment_registration', array( __CLASS__, 'require_login_option' ) );
		add_filter( 'preprocess_comment', array( __CLASS__, 'preprocess' ), 1 );
		add_filter( 'pre_comment_approved', array( __CLASS__, 'approve' ), 99, 2 );
		add_filter( 'comment_text', array( __CLASS__, 'text' ), 1, 2 );
		add_filter( 'comment_text', array( __CLASS__, 'report_link' ), 99, 2 );
		add_action( 'admin_post_tol_report', array( __CLASS__, 'report' ) );
		add_action( 'transition_comment_status', function ( $new, $old, $c ) {
			self::log( $c, 'status:' . $new );
			// [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — người duyệt bật lại bình luận đã bị giữ ⇒ xoá danh sách người báo (không để cùng nhóm báo lại giữ ngay lập tức)
			if ( 'approved' === $new && 'approved' !== $old && self::ours( $c->comment_post_ID ) ) delete_comment_meta( $c->comment_ID, '_tol_reporters' );
		}, 10, 3 );
		add_action( 'edit_comment', function ( $id ) { self::log( get_comment( $id ), 'edit' ); } );
		add_action( 'delete_comment', function ( $id, $c ) { self::log( $c, 'delete' ); }, 10, 2 );
		add_action( 'wp_insert_comment', function ( $id, $c ) { self::log( $c, 'new:' . ( '1' === (string) $c->comment_approved ? 'approved' : 'held' ) ); }, 10, 2 );
	}

	public static function ours( $post_id ) { $t = get_post_type( $post_id ); return $t && in_array( $t, self::TYPES, true ); }

	private static function log( $c, $action ) {
		if ( $c && self::ours( $c->comment_post_ID ) ) TOL_Store::log_moderation( $c->comment_ID, $c->comment_post_ID, $action );
	}

	/** Trên trang của plugin, form bình luận đòi đăng nhập (dù tuỳ chọn chung của site thế nào). */
	public static function require_login_option( $v ) {
		return ( is_singular( self::TYPES ) ) ? 1 : $v;
	}

	/** Kiểm thuần (test gọi thẳng): trả array( nội dung đã làm sạch, lỗi|null ). */
	public static function clean( $text ) {
		if ( ! mb_check_encoding( (string) $text, 'UTF-8' ) ) return array( '', 'Bình luận không phải UTF-8 hợp lệ.' );
		$t = wp_strip_all_tags( (string) $text );
		$t = preg_replace( '/[\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}\x{007F}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', $t );
		$t = trim( preg_replace( "/\n{3,}/", "\n\n", str_replace( "\r", '', (string) $t ) ) );
		if ( '' === $t ) return array( '', 'Bình luận trống.' );
		if ( mb_strlen( $t ) > self::MAX_LEN ) return array( '', 'Bình luận quá dài (tối đa ' . self::MAX_LEN . ' ký tự).' );
		return array( $t, null );
	}

	public static function preprocess( $data ) {
		if ( empty( $data['comment_post_ID'] ) || ! self::ours( $data['comment_post_ID'] ) ) return $data;
		if ( ! is_user_logged_in() ) wp_die( 'Cần đăng nhập để bình luận.', 403 );
		if ( ! empty( $data['comment_type'] ) && 'comment' !== $data['comment_type'] ) wp_die( 'Không nhận loại phản hồi này.', 400 ); // không pingback / trackback
		list( $t, $err ) = self::clean( $data['comment_content'] );
		if ( $err ) wp_die( esc_html( $err ), 400 );
		$data['comment_content'] = $t;
		$data['comment_author_url'] = ''; // không link ra ngoài từ tên người bình luận
		$limits = array( 'u' . get_current_user_id() => TOL_Config::comment_rate(), 'ip' . wp_hash( isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '' ) => 4 * TOL_Config::comment_rate() ); // phpcs:ignore
		foreach ( $limits as $who => $max ) {
			$k = 'tol_rate_' . md5( $who ); $n = (int) get_transient( $k );
			if ( $n >= $max && ! current_user_can( 'moderate_comments' ) ) wp_die( 'Bạn bình luận quá nhanh. Thử lại sau ít phút.', 429 );
			set_transient( $k, $n + 1, self::WINDOW );
		}
		return $data;
	}

	public static function approve( $approved, $data ) {
		if ( empty( $data['comment_post_ID'] ) || ! self::ours( $data['comment_post_ID'] ) ) return $approved;
		if ( 'spam' === $approved || 'trash' === $approved || is_wp_error( $approved ) ) return $approved;
		return current_user_can( 'moderate_comments' ) ? 1 : 0;
	}

	/** Hiển thị: chữ thuần đã thoát, giữ xuống dòng, KHÔNG tự tạo link. */
	public static function text( $text, $c = null ) {
		if ( ! $c || ! self::ours( $c->comment_post_ID ) ) return $text;
		remove_filter( 'comment_text', 'make_clickable', 9 );
		return esc_html( $c->comment_content );
	}

	public static function report_link( $text, $c = null ) {
		if ( ! $c || ! self::ours( $c->comment_post_ID ) || ! is_user_logged_in() || is_admin() || (int) $c->user_id === get_current_user_id() ) return $text;
		$u = wp_nonce_url( add_query_arg( array( 'action' => 'tol_report', 'c' => (int) $c->comment_ID ), admin_url( 'admin-post.php' ) ), 'tol_report_' . (int) $c->comment_ID );
		return $text . '<p class="bol-meta"><a href="' . esc_url( $u ) . '" rel="nofollow">Báo cáo bình luận này</a></p>';
	}

	public static function report() {
		$id = isset( $_GET['c'] ) ? (int) $_GET['c'] : 0; // phpcs:ignore WordPress.Security.NonceVerification -- kiểm ngay dưới
		if ( ! is_user_logged_in() ) wp_die( 'Cần đăng nhập.', 403 );
		check_admin_referer( 'tol_report_' . $id );
		$c = get_comment( $id );
		if ( ! $c || ! self::ours( $c->comment_post_ID ) ) wp_die( 'Không tìm thấy bình luận.', 404 );
		$who = get_current_user_id();
		$list = (array) get_comment_meta( $id, '_tol_reporters', true );
		if ( ! in_array( $who, $list, true ) ) {
			$list[] = $who; update_comment_meta( $id, '_tol_reporters', array_values( array_filter( $list ) ) );
			TOL_Store::log_moderation( $id, $c->comment_post_ID, 'report' );
			if ( count( array_filter( $list ) ) >= TOL_Config::report_hold() && '1' === (string) $c->comment_approved ) wp_set_comment_status( $id, 'hold' );
		}
		wp_safe_redirect( add_query_arg( 'tol_reported', 1, get_permalink( $c->comment_post_ID ) ) );
		exit;
	}
}
