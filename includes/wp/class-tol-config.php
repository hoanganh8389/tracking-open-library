<?php
/**
 * [2026-12-11 05:19 PM Johnny Chu - Chu Hoàng Anh] LCL-C03 — cấu hình chỉ từ hằng trong wp-config.php (không lưu bí mật / khoá tin cậy trong CSDL,
 * [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — mọi regex neo "$" thêm cờ D: PCRE cho "$" khớp trước "\n" cuối, RegExp của JS thì không ⇒ trước đây PHP nhận "abc\n" mà Node từ chối (lệch bộ kiểm, lọt giá trị có xuống dòng).
 * không có ô nhập trên màn quản trị: người có quyền sửa nội dung không đổi được gốc tin cậy). Bảng đầy đủ: docs/CONFIG.md.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Config {
	/**
	 * [2026-12-11 09:39 PM Johnny Chu - Chu Hoàng Anh] Q-LCL-12 — chủ yêu cầu nhúng khoá CÔNG KHAI vào plugin (wp-config bị BPS Security khoá, sửa sẽ bị khôi phục).
	 * Khoá riêng chỉ ở máy chủ dự án. BOL_TRUSTED_KEYS (nếu đặt) thay hẳn danh sách này, kể cả để thu hồi (status: revoked).
	 * [2026-12-25 08:46 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-CUTOVER C4 — ADR-0008: open-ba là nơi công bố; thêm khoá open-ba-library-2026 (cùng khoá công khai, gắn hoanganh8389/open-ba). Giữ khoá Platform để lùi nguồn được.
	 */
	const BUILTIN_TRUSTED_KEYS = '{"schema_version":"bizcity_library_trusted_keys@1","keys":[{"key_id":"bizcity-library-2026","alg":"ed25519","public_key":"rsDPfLDGWAUVc4Y6gbo3rP3yoMIfdZ3MVtkKEykhaIg=","status":"active","publisher_repo_slug":"hoanganh8389/bizcity-platform"},{"key_id":"open-ba-library-2026","alg":"ed25519","public_key":"rsDPfLDGWAUVc4Y6gbo3rP3yoMIfdZ3MVtkKEykhaIg=","status":"active","publisher_repo_slug":"hoanganh8389/open-ba"}]}';

	private static function c( $name, $default ) { return defined( $name ) ? constant( $name ) : $default; }

	public static function secret() { return (string) self::c( 'BOL_WEBHOOK_SECRET', '' ); }
	public static function max_body() { return max( 1024, (int) self::c( 'BOL_MAX_BODY', 1048576 ) ); }
	/** [2026-12-25 08:46 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-CUTOVER C4 — nguồn mặc định là open-ba (trước 0.22.0: bizcity-platform). Lùi: đặt BOL_SOURCE_BASE + BOL_SOURCE_REPO về Platform. */
	public static function source_base() { return rtrim( (string) self::c( 'BOL_SOURCE_BASE', 'https://raw.githubusercontent.com/hoanganh8389/open-ba' ), '/' ) . '/'; }
	public static function source_ref() { $r = (string) self::c( 'BOL_SOURCE_REF', 'main' ); return preg_match( '~^[A-Za-z0-9._/-]{1,100}$~D', $r ) ? $r : 'main'; }
	public static function source_repo() { return (string) self::c( 'BOL_SOURCE_REPO', 'hoanganh8389/open-ba' ); }
	public static function allowed_hosts() { $h = self::c( 'BOL_ALLOWED_HOSTS', array( 'raw.githubusercontent.com' ) ); return is_array( $h ) ? $h : array_map( 'trim', explode( ',', (string) $h ) ); }
	/** ADR-0004 quyết định 4: chỉ thế hệ VERIFIED được kích hoạt. BOL_ALLOW_UNSIGNED là lối thử cho staging khi chưa có khoá (Q-LCL-12): bị bỏ qua nếu môi trường là production (mặc định của WP). */
	public static function allow_unsigned() { return (bool) self::c( 'BOL_ALLOW_UNSIGNED', false ) && 'production' !== wp_get_environment_type(); }
	/** [2026-12-11 05:55 PM Johnny Chu - Chu Hoàng Anh] LCL-C04 — hiển thị / xếp hạng. */
	public static function display_tz() { $z = (string) self::c( 'BOL_DISPLAY_TZ', 'Asia/Ho_Chi_Minh' ); return in_array( $z, timezone_identifiers_list(), true ) ? $z : 'Asia/Ho_Chi_Minh'; }
	public static function stale_after() { return max( 600, (int) self::c( 'BOL_STALE_AFTER', 7200 ) ); }
	public static function report_hold() { return max( 1, (int) self::c( 'BOL_REPORT_HOLD', 3 ) ); }
	public static function comment_rate() { return max( 1, (int) self::c( 'BOL_COMMENT_RATE', 5 ) ); }
	/** [2026-12-11 06:44 PM Johnny Chu - Chu Hoàng Anh] LCL-C05 — REST chỉ đọc: số yêu cầu / phút / IP (băm). */
	public static function api_rate() { return max( 10, (int) self::c( 'BOL_API_RATE', 120 ) ); }
	/** [2026-12-11 06:56 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — chống dội webhook, áp lực ngược, đối soát. */
	public static function webhook_fail_rate() { return max( 5, (int) self::c( 'BOL_WEBHOOK_FAIL_RATE', 20 ) ); }
	public static function queue_max() { return max( 100, (int) self::c( 'BOL_QUEUE_MAX', 5000 ) ); }
	public static function reconcile() { return (bool) self::c( 'BOL_RECONCILE', true ); }
	public static function max_sync_bytes() { return (int) self::c( 'BOL_MAX_SYNC_BYTES', 32 * 1048576 ); }

	/** Khoá tin cậy bizcity_library_trusted_keys@1: BOL_TRUSTED_KEYS nếu đặt, không thì khoá nhúng sẵn. Sai khuôn ⇒ coi như không có khoá nào. */
	public static function trusted_keys() {
		$raw = self::c( 'BOL_TRUSTED_KEYS', '' );
		if ( '' === $raw ) $raw = self::BUILTIN_TRUSTED_KEYS;
		if ( ! is_string( $raw ) || '' === $raw ) return null;
		$k = TOL_Json::decode( $raw, $ok );
		if ( ! $ok ) return null;
		$s = TOL_Rules::schema();
		return TOL_Json::validate( $s, $s->{'$defs'}->trustedKeys, $k ) ? null : $k;
	}
}
