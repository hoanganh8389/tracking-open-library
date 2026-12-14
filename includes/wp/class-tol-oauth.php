<?php
/**
 * [2026-12-11 07:32 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — nhận hồ sơ người đóng góp qua GitHub OAuth (chuẩn LIBRARY-ACTIVITY 0.4.0 §3d, R-LA-23 / R-LA-24; Q-LCL-17).
 *   /tracking-open-library/claim/?intent=claim|unlink  ⇒ GitHub authorize (state + PKCE S256, phạm vi rỗng, allow_signup=false)
 *   /tracking-open-library/claim/callback/             ⇒ đổi code lấy token (máy chủ) ⇒ GET /user (mã số + login) ⇒ thu hồi token ⇒ bỏ token
 * - state: 32 byte ngẫu nhiên, một lần, 10 phút, gắn cookie HttpOnly của trình duyệt đã bắt đầu (chống CSRF đăng nhập / gửi link cho nạn nhân).
 * - KHÔNG lưu token, KHÔNG lấy email, KHÔNG tạo tài khoản WP, KHÔNG cấp quyền. Chỉ lưu tol_claims[gh:<mã số>] = { login, at }.
 * - Chỉ người đã có trang người đóng góp (TOL_Projection::trusted_people) nhận được; gỡ = OAuth lần nữa với intent=unlink, hoặc wp tol claims remove.
 * - Ảnh dựng từ mã số; handle khớp ^[A-Za-z0-9-]{1,39}$. Huy hiệu không đổi thứ hạng (bol_rank@1, Q-LCL-13).
 * - Địa chỉ GitHub đổi được (BOL_OAUTH_GITHUB_BASE / BOL_OAUTH_API_BASE) CHỈ khi môi trường khác production — để thử bằng GitHub giả lập.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_OAuth {
	const OPTION = 'tol_claims';
	const TTL    = 600;
	const COOKIE = 'tol_oauth';
	const LOGIN_RE = '/^[A-Za-z0-9](?:[A-Za-z0-9-]{0,38})$/D';
	const RESULTS = array(
		'claimed'   => 'Đã nhận hồ sơ. Handle GitHub của bạn hiện trên trang này.',
		'unlinked'  => 'Đã gỡ liên kết. Trang trở về mã số GitHub.',
		'refused'   => 'Tài khoản GitHub này chưa có trang người đóng góp (cần một PR đã merge là tác giả, hoặc một sự kiện đã xác minh).',
		'nothing'   => 'Tài khoản GitHub này chưa nhận hồ sơ nên không có gì để gỡ.',
		'expired'   => 'Phiên nhận hồ sơ hết hạn hoặc không khớp trình duyệt. Thử lại từ đầu.',
		'denied'    => 'Bạn đã huỷ trên GitHub. Không có gì thay đổi.',
		'error'     => 'GitHub không trả lời như mong đợi. Không có gì thay đổi; thử lại sau.',
		'off'       => 'Nhận hồ sơ chưa bật trên website này.',
		'busy'      => 'Quá nhiều lần thử. Thử lại sau một phút.',
	);

	// ── cấu hình ──────────────────────────────────────────────────────────────────────────────
	private static function c( $n, $d ) { return defined( $n ) ? constant( $n ) : $d; }
	public static function client_id() { $v = (string) self::c( 'BOL_GITHUB_CLIENT_ID', '' ); return preg_match( '/^[A-Za-z0-9._-]{8,80}$/D', $v ) ? $v : ''; }
	public static function client_secret() { $v = (string) self::c( 'BOL_GITHUB_CLIENT_SECRET', '' ); return strlen( $v ) >= 20 ? $v : ''; }
	public static function enabled() { return '' !== self::client_id() && '' !== self::client_secret(); }
	private static function base( $const, $default ) {
		if ( 'production' === wp_get_environment_type() ) return $default;
		$v = rtrim( (string) self::c( $const, $default ), '/' );
		return preg_match( '~^https?://[A-Za-z0-9.-]+(:[0-9]{2,5})?$~D', $v ) ? $v : $default;
	}
	public static function web() { return self::base( 'BOL_OAUTH_GITHUB_BASE', 'https://github.com' ); }
	public static function api() { return self::base( 'BOL_OAUTH_API_BASE', 'https://api.github.com' ); }
	public static function callback_url() { return home_url( '/' . TOL_Projection::BASE . '/claim/callback/' ); }
	public static function start_url( $intent ) { return add_query_arg( 'intent', 'unlink' === $intent ? 'unlink' : 'claim', home_url( '/' . TOL_Projection::BASE . '/claim/' ) ); }

	// ── phần thuần (tests/run.php T12) ─────────────────────────────────────────────────────────
	public static function b64url( $bin ) { return rtrim( strtr( base64_encode( $bin ), '+/', '-_' ), '=' ); }
	/** RFC 7636 S256. */
	public static function challenge( $verifier ) { return self::b64url( hash( 'sha256', $verifier, true ) ); }
	public static function valid_state( $s ) { return is_string( $s ) && (bool) preg_match( '/^[0-9a-f]{64}$/D', $s ); }
	public static function valid_code( $s ) { return is_string( $s ) && (bool) preg_match( '/^[A-Za-z0-9_-]{1,100}$/D', $s ); }
	public static function valid_token( $s ) { return is_string( $s ) && (bool) preg_match( '/^[A-Za-z0-9_]{20,255}$/D', $s ); }
	/** Hồ sơ GitHub /user ⇒ array( id, login ) hoặc null. Chỉ đọc hai trường; mọi trường khác (email…) bỏ qua. */
	public static function profile( $u ) {
		if ( ! is_array( $u ) || ! isset( $u['id'], $u['login'] ) || ! is_int( $u['id'] ) || $u['id'] < 1 || $u['id'] > 999999999999 || ! is_string( $u['login'] ) || ! preg_match( self::LOGIN_RE, $u['login'] ) ) return null;
		return array( 'id' => 'gh:' . $u['id'], 'login' => $u['login'] );
	}
	/**
	 * Quyết định (thuần). $claims: gh:N ⇒ { login, at }. $trusted: danh sách mã người có trang.
	 * Trả array( kết quả, $claims mới ). Không bao giờ đụng mục của người khác.
	 */
	public static function decide( $intent, $p, $trusted, $claims, $now ) {
		if ( 'unlink' === $intent ) {
			if ( ! isset( $claims[ $p['id'] ] ) ) return array( 'nothing', $claims );
			unset( $claims[ $p['id'] ] ); return array( 'unlinked', $claims );
		}
		if ( ! in_array( $p['id'], $trusted, true ) ) return array( 'refused', $claims );
		$claims[ $p['id'] ] = array( 'login' => $p['login'], 'at' => (int) $now );
		ksort( $claims );
		return array( 'claimed', $claims );
	}

	// ── dữ liệu ───────────────────────────────────────────────────────────────────────────────
	public static function claims() { $c = get_option( self::OPTION, array() ); return is_array( $c ) ? $c : array(); }
	/** Hồ sơ đã nhận của một mã, đã kiểm lại khuôn. */
	public static function claim( $id ) {
		$c = self::claims();
		if ( ! isset( $c[ $id ] ) || ! is_array( $c[ $id ] ) || ! isset( $c[ $id ]['login'] ) || ! preg_match( self::LOGIN_RE, (string) $c[ $id ]['login'] ) ) return null;
		return array( 'login' => (string) $c[ $id ]['login'], 'at' => (int) $c[ $id ]['at'] );
	}
	public static function avatar( $id ) { return preg_match( '/^gh:([0-9]{1,12})$/D', $id, $m ) ? 'https://avatars.githubusercontent.com/u/' . $m[1] . '?s=96&v=4' : ''; }

	// ── luồng ─────────────────────────────────────────────────────────────────────────────────
	public static function register() {
		// [2026-12-14 07:10 PM Johnny Chu - Chu Hoàng Anh] HUB-I18N — luật không mở đầu bằng "^": plugin đa ngôn ngữ ghép tiền tố (zh-tw)/ vào trước, "^" giữa chuỗi làm luật không bao giờ khớp (WordPress tự neo).
		add_rewrite_rule( TOL_Projection::BASE . '/claim/callback/?$', 'index.php?tol_claim=callback', 'top' );
		add_rewrite_rule( TOL_Projection::BASE . '/claim/?$', 'index.php?tol_claim=start', 'top' );
		add_filter( 'query_vars', function ( $v ) { $v[] = 'tol_claim'; return $v; } );
		add_action( 'template_redirect', array( __CLASS__, 'route' ) );
	}

	private static function done( $result, $id = '' ) {
		$url = $id && preg_match( '/^gh:([0-9]{1,12})$/D', $id, $m ) ? home_url( '/' . TOL_Projection::BASE . '/contributors/' . $m[1] . '/' ) : home_url( '/' . TOL_Projection::BASE . '/' );
		wp_safe_redirect( add_query_arg( 'tol_claim', isset( self::RESULTS[ $result ] ) ? $result : 'error', $url ) );
		exit;
	}

	public static function route() {
		$step = get_query_var( 'tol_claim' );
		if ( ! in_array( $step, array( 'start', 'callback' ), true ) ) return;
		nocache_headers();
		header( 'Referrer-Policy: no-referrer' );
		if ( ! self::enabled() ) self::done( 'off' );
		if ( self::throttled() ) self::done( 'busy' );
		'start' === $step ? self::start() : self::callback();
	}

	/** Giới hạn tần suất riêng cho luồng nhận hồ sơ: 10 lần / phút / máy khách. */
	private static function throttled() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '';
		$k = 'tol_oar_' . substr( hash_hmac( 'sha256', TOL_Rest::client_bucket( $ip ), wp_salt( 'nonce' ) ), 0, 24 );
		$w = (int) floor( time() / 60 ); $n = get_transient( $k ); $n = is_array( $n ) && $n[0] === $w ? $n : array( $w, 0 );
		if ( $n[1] >= 10 ) return true;
		$n[1]++; set_transient( $k, $n, 120 ); return false;
	}

	private static function start() {
		$intent = isset( $_GET['intent'] ) && 'unlink' === $_GET['intent'] ? 'unlink' : 'claim'; // phpcs:ignore WordPress.Security.NonceVerification -- chỉ chọn một trong hai giá trị
		$state = bin2hex( random_bytes( 32 ) ); $verifier = self::b64url( random_bytes( 64 ) ); $cookie = bin2hex( random_bytes( 32 ) );
		set_transient( 'tol_oa_' . hash( 'sha256', $state ), array( 'v' => $verifier, 'i' => $intent, 'c' => hash( 'sha256', $cookie ), 'e' => time() + self::TTL ), self::TTL );
		setcookie( self::COOKIE, $cookie, array( 'expires' => time() + self::TTL, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
		$q = array( 'client_id' => self::client_id(), 'redirect_uri' => self::callback_url(), 'state' => $state, 'code_challenge' => self::challenge( $verifier ), 'code_challenge_method' => 'S256', 'allow_signup' => 'false' );
		wp_redirect( self::web() . '/login/oauth/authorize?' . http_build_query( $q, '', '&', PHP_QUERY_RFC3986 ) ); // phpcs:ignore WordPress.Security.SafeRedirect -- đích cố định từ cấu hình (github.com ở production)
		exit;
	}

	private static function callback() {
		$state = isset( $_GET['state'] ) && is_string( $_GET['state'] ) ? $_GET['state'] : ''; // phpcs:ignore WordPress.Security.NonceVerification -- state một lần + cookie là chốt CSRF
		if ( ! self::valid_state( $state ) ) self::done( 'expired' );
		$key = 'tol_oa_' . hash( 'sha256', $state ); $t = get_transient( $key ); delete_transient( $key ); // một lần: xoá trước khi làm gì khác
		$cookie = isset( $_COOKIE[ self::COOKIE ] ) && is_string( $_COOKIE[ self::COOKIE ] ) ? $_COOKIE[ self::COOKIE ] : '';
		setcookie( self::COOKIE, '', array( 'expires' => time() - 3600, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
		if ( ! is_array( $t ) || $t['e'] < time() || '' === $cookie || ! hash_equals( $t['c'], hash( 'sha256', $cookie ) ) ) self::done( 'expired' );
		// [2026-12-11 07:53 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — smoke: nhánh huỷ trên GitHub ra 'error' vì WP xoá $_GET['error']; sửa đọc QUERY_STRING
		// WP::parse_request() xoá $_GET['error'] (tham số dành riêng) ⇒ đọc thẳng QUERY_STRING để nhận ra người dùng huỷ trên GitHub.
		$qs = array(); parse_str( isset( $_SERVER['QUERY_STRING'] ) && is_string( $_SERVER['QUERY_STRING'] ) ? $_SERVER['QUERY_STRING'] : '', $qs );
		if ( isset( $qs['error'] ) ) self::done( 'denied' );
		$code = isset( $_GET['code'] ) && is_string( $_GET['code'] ) ? $_GET['code'] : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! self::valid_code( $code ) ) self::done( 'error' );
		$p = self::exchange( $code, $t['v'] );
		if ( ! $p ) self::done( 'error' );
		$trusted = TOL_Projection::trusted_people( TOL_Store::live_events() );
		list( $res, $claims ) = self::decide( $t['i'], $p, $trusted, self::claims(), time() );
		if ( in_array( $res, array( 'claimed', 'unlinked' ), true ) ) {
			update_option( self::OPTION, $claims, false );
			TOL_Store::log_moderation( 0, 0, $res . ':' . $p['id'] );
		}
		self::done( $res, in_array( $res, array( 'claimed', 'unlinked' ), true ) ? $p['id'] : '' ); // chỉ người có trang mới quay về trang của mình
	}

	/** code ⇒ token ⇒ hồ sơ ⇒ thu hồi token. Token chỉ sống trong biến cục bộ này. */
	private static function exchange( $code, $verifier ) {
		$http = array( 'timeout' => 10, 'redirection' => 0, 'limit_response_size' => 65536, 'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'tracking-open-library' ) );
		$r = wp_remote_post( self::web() . '/login/oauth/access_token', $http + array( 'body' => array( 'client_id' => self::client_id(), 'client_secret' => self::client_secret(), 'code' => $code, 'redirect_uri' => self::callback_url(), 'code_verifier' => $verifier ) ) );
		if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) return null;
		$j = json_decode( wp_remote_retrieve_body( $r ), true, 8 );
		$token = is_array( $j ) && isset( $j['access_token'] ) ? $j['access_token'] : '';
		if ( ! self::valid_token( $token ) ) return null;
		$u = wp_remote_get( self::api() . '/user', array( 'headers' => $http['headers'] + array( 'Authorization' => 'Bearer ' . $token ) ) + $http );
		$p = is_wp_error( $u ) || 200 !== (int) wp_remote_retrieve_response_code( $u ) ? null : self::profile( json_decode( wp_remote_retrieve_body( $u ), true, 8 ) );
		// thu hồi (cố gắng; lỗi không đổi kết quả): DELETE /applications/{client_id}/token, xác thực bằng client id + secret
		wp_remote_request( self::api() . '/applications/' . rawurlencode( self::client_id() ) . '/token', array( 'method' => 'DELETE', 'timeout' => 5, 'redirection' => 0,
			'headers' => array( 'Accept' => 'application/vnd.github+json', 'User-Agent' => 'tracking-open-library', 'Authorization' => 'Basic ' . base64_encode( self::client_id() . ':' . self::client_secret() ), 'Content-Type' => 'application/json' ),
			'body' => wp_json_encode( array( 'access_token' => $token ) ) ) );
		$token = null;
		return $p;
	}
}
