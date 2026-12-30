<?php
/**
 * [2026-12-12 06:52 PM Johnny Chu - Chu Hoàng Anh] MAT-10e — repo của cộng đồng có tệp đồng ý (bizcity-platform PHASE-007 · 22 §3–§4, khuôn bizcity_community_repos@1).
 * Phần THUẦN (tests/run.php T16). Chữ của repo do người lạ viết: kiểm khuôn, làm sạch, bỏ câu có chỉ dẫn nhúng; lớp trang thoát ký tự.
 * KHÔNG BAO GIỜ đưa dữ liệu này vào agent/* (AGENTS.md luật 11). Repo rút đồng ý ⇒ không có trong kết quả.
 */
if ( ! defined( 'ABSPATH' ) && ! defined( 'TOL_CLI' ) ) exit;

final class TOL_Repos {
	const SCHEMA   = 'bizcity_community_repos@1';
	const MAX      = 20000; // [2026-12-12 07:01 PM Johnny Chu - Chu Hoàng Anh] MAT-10h — giả lập: trần cũ 2.000 làm cả trang trống khi vượt
	const PER_PAGE = 30;
	const SLUG_RE  = '~^[A-Za-z0-9-]{1,39}/(?!\.{1,2}$)[A-Za-z0-9._-]{1,100}$~D';
	const TIME_RE  = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D';
	const TOPIC_RE = '/^[a-z0-9][a-z0-9-]{0,49}$/D';

	const TEXT = array(
		'title'       => array( 'en' => 'Community repositories', 'vi' => 'Repo của cộng đồng' ),
		'lead'        => array( 'en' => 'Public projects built on Open Backend whose owners chose to be listed here.', 'vi' => 'Các dự án công khai xây trên Open Backend, do chính chủ repo chọn liệt kê ở đây.' ),
		'scope'       => array( 'en' => 'Being listed is the owner\'s choice, not a certification: nobody here has reviewed this code. Descriptions come from GitHub.', 'vi' => 'Có tên ở đây là do chủ repo chọn, không phải chứng nhận: chưa ai ở đây kiểm mã của các repo này. Mô tả lấy từ GitHub.' ),
		'other'       => array( 'en' => 'Tiếng Việt', 'vi' => 'English' ),
		'empty'       => array( 'en' => 'No repository is listed yet.', 'vi' => 'Chưa có repo nào được liệt kê.' ),
		'no_desc'     => array( 'en' => 'No description', 'vi' => 'Chưa có mô tả' ),
		'fork'        => array( 'en' => 'Fork of', 'vi' => 'Fork từ' ),
		'updated'     => array( 'en' => 'Last push', 'vi' => 'Đẩy mã gần nhất' ),
		'since'       => array( 'en' => 'Listed since', 'vi' => 'Liệt kê từ' ),
		'unavailable' => array( 'en' => 'GitHub did not return this repository at the last check; the details may be out of date.', 'vi' => 'Lần kiểm gần nhất GitHub không trả về repo này; thông tin có thể đã cũ.' ),
		'how'         => array( 'en' => 'List your repository', 'vi' => 'Liệt kê repo của bạn' ),
		'how_1'       => array( 'en' => 'In your project, run open-agent share on. It writes .bizcity/open-agent.json.', 'vi' => 'Trong dự án, chạy open-agent share on. Lệnh này tạo tệp .bizcity/open-agent.json.' ),
		'how_2'       => array( 'en' => 'Commit that file to the default branch and add the topic opensilk on GitHub.', 'vi' => 'Commit tệp đó vào nhánh chính và gắn chủ đề opensilk trên GitHub.' ),
		'how_3'       => array( 'en' => 'To leave, run open-agent share off and commit. The repository disappears from this page after the next update.', 'vi' => 'Muốn rút, chạy open-agent share off rồi commit. Repo biến mất khỏi trang sau lần cập nhật kế tiếp.' ),
		'tool'        => array( 'en' => 'Get open-agent', 'vi' => 'Lấy công cụ open-agent' ),
	);
	public static function t( $k, $lang ) { return self::TEXT[ $k ][ 'vi' === $lang ? 'vi' : 'en' ]; }

	private static function text( $s, $max ) {
		if ( ! is_string( $s ) ) return null;
		$t = TOL_Agent::clean( $s, $max );
		return ! is_string( $t ) || '' === $t || TOL_Agent::suspicious( $t ) ? null : $t;
	}
	private static function slug( $s ) { return is_string( $s ) && preg_match( self::SLUG_RE, $s ) ? $s : null; }
	private static function day( $s ) { return is_string( $s ) && preg_match( self::TIME_RE, $s ) ? substr( $s, 0, 10 ) : null; }

	/** Tệp ⇒ danh sách repo được hiện (mới đẩy mã trước), hoặc null khi tệp thiếu / sai khuôn. Dòng sai ⇒ bỏ cả tệp, không hiện nửa vời. */
	public static function parse( $json ) {
		$d = is_string( $json ) ? json_decode( $json, true ) : null;
		if ( ! is_array( $d ) || ! isset( $d['schema_version'], $d['repos'] ) || self::SCHEMA !== $d['schema_version'] || ! is_array( $d['repos'] ) ) return null;
		$out = array(); $ids = array();
		foreach ( $d['repos'] as $r ) {
			if ( ! is_array( $r ) || ! isset( $r['repo_id'], $r['state'] ) || ! is_int( $r['repo_id'] ) || isset( $ids[ $r['repo_id'] ] ) ) return null;
			$ids[ $r['repo_id'] ] = true;
			if ( 'withdrawn' === $r['state'] ) continue;
			$slug = self::slug( isset( $r['slug'] ) ? $r['slug'] : null ); $since = self::day( isset( $r['since'] ) ? $r['since'] : null );
			if ( ! in_array( $r['state'], array( 'listed', 'unavailable' ), true ) || ! $slug || ! $since || ! isset( $r['consent_sha'] ) || ! is_string( $r['consent_sha'] ) || ! preg_match( '/^[0-9a-f]{40}$/D', $r['consent_sha'] ) ) return null;
			$topics = array();
			foreach ( isset( $r['topics'] ) && is_array( $r['topics'] ) ? $r['topics'] : array() as $x ) if ( is_string( $x ) && preg_match( self::TOPIC_RE, $x ) && 'opensilk' !== $x ) $topics[] = $x;
			$out[] = array(
				'slug' => $slug, 'available' => 'listed' === $r['state'], 'since' => $since, 'consent_sha' => $r['consent_sha'],
				'fork_of' => self::slug( isset( $r['fork_of'] ) ? $r['fork_of'] : null ), 'pushed' => self::day( isset( $r['pushed_at'] ) ? $r['pushed_at'] : null ),
				'description' => self::text( isset( $r['description'] ) ? $r['description'] : null, 200 ), 'license' => self::text( isset( $r['license'] ) ? $r['license'] : null, 40 ), 'language' => self::text( isset( $r['language'] ) ? $r['language'] : null, 30 ),
				'topics' => array_slice( $topics, 0, 8 ),
			);
		}
		usort( $out, function ( $a, $b ) { return strcmp( (string) $b['pushed'], (string) $a['pushed'] ) ?: strcmp( $a['slug'], $b['slug'] ); } );
		return array_slice( $out, 0, self::MAX ); // [2026-12-12 07:01 PM Johnny Chu - Chu Hoàng Anh] MAT-10h — vượt trần thì cắt bớt repo cũ nhất, không bỏ cả tệp
	}

	/** [2026-12-12 07:01 PM Johnny Chu - Chu Hoàng Anh] MAT-10h — array( các dòng của trang, trang đang xem, số trang ); số trang ngoài khoảng ⇒ kéo về đầu / cuối. */
	public static function page( $rows, $page ) {
		$pages = max( 1, (int) ceil( count( $rows ) / self::PER_PAGE ) );
		$page  = min( $pages, max( 1, (int) $page ) );
		return array( array_slice( $rows, ( $page - 1 ) * self::PER_PAGE, self::PER_PAGE ), $page, $pages );
	}
}
