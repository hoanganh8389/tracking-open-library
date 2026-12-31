<?php
/**
 * [2026-12-14 12:28 AM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — đọc index Silk (bizcity_silk_library@1) của bizcity-platform: khuôn đóng, một dòng sai ⇒ bỏ cả tệp.
 * Cùng luật và cùng vector với tools/lib/silk-content.mjs (schema/silk-library/silk-library.vectors.json). Thuần PHP, không cần WordPress.
 */
if ( ! defined( 'ABSPATH' ) && ! defined( 'TOL_CLI' ) ) exit;

class TOL_Silk {
	const URL_RE    = '#^https://github\.com/[\w.-]+/[\w.-]+/(blob|tree)/[0-9a-f]{40}/[\w./-]+$#D';
	const SILK_RE   = '#^https://github\.com/([\w.-]+)/([\w.-]+)/blob/[0-9a-f]{40}/[\w./-]+\.silk\.md$#D';
	const FILE_RE   = '#^library/_silk/[a-z][a-z0-9-]{0,49}\.json$#D';
	// [2026-12-14 05:03 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — người được ghi công nằm ở tệp riêng "_people-<repo>.json" (bên đọc 0.12.0 không đọc).
	// [2026-12-14 05:40 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — Silk của repo cộng đồng (chủ repo khai share.silk) nằm ở thư mục riêng, hiện kèm nhãn "chưa kiểm".
	const COMMUNITY_RE = '#^library/_silk_community/[0-9]{1,20}\.json$#D';
	const PEOPLE_RE = '#^library/_silk/_people-[a-z][a-z0-9-]{0,49}\.json$#D';
	const LOGIN_RE  = '/^[A-Za-z0-9](?:[A-Za-z0-9-]{0,38})$/D';
	const RULE_RE   = '/^[A-Z]{1,3}\d{1,3}$/D';
	const SECTIONS  = array( 'tests', 'acceptance', 'reuse', 'limits', 'applicability' );
	/** [2026-12-31 05:41 PM Johnny Chu - Chu Hoàng Anh] CONG-KHAI — mục không in ra cho khách; lớp WP đặt, mặc định in đủ. */
	public static $hide = array();
	public static function shown( $sections ) { return array_values( array_filter( $sections, function ( $x ) { return ! in_array( $x['key'], self::$hide, true ); } ) ); }

	/** Chữ giao diện; chữ của sợi giữ nguyên ngôn ngữ nguồn. */
	const TEXT = array(
		'community'      => array( 'en' => 'Community — not reviewed', 'vi' => 'Cộng đồng — chưa kiểm' ),
		'community_note' => array( 'en' => 'Published by the owner of this repository. Bizcity has not reviewed it.', 'vi' => 'Do chủ repo này tự đăng. Bizcity chưa kiểm.' ),
		'title'        => array( 'en' => 'Silk Threads', 'vi' => 'Sợi nghiệp vụ (Silk)' ),
		'lead'         => array( 'en' => 'Business capabilities captured with their rules, sources and honest status. Find one before rebuilding it.', 'vi' => 'Năng lực nghiệp vụ được giữ lại cùng quy tắc, nguồn và trạng thái thật. Tìm trước khi làm lại.' ),
		'scope'        => array( 'en' => 'Status is declared by the source repository. This library does not certify it.', 'vi' => 'Trạng thái do repo nguồn khai. Thư viện không chứng nhận.' ),
		'empty'        => array( 'en' => 'No Silk Thread has been published yet.', 'vi' => 'Chưa có sợi nào được công bố.' ),
		'none_match'   => array( 'en' => 'Nothing matches this search.', 'vi' => 'Không có sợi khớp.' ),
		'search'       => array( 'en' => 'Search intent or keyword', 'vi' => 'Tìm theo ý định hoặc từ khoá' ),
		'go'           => array( 'en' => 'Search', 'vi' => 'Tìm' ),
		'spec'         => array( 'en' => 'Specification', 'vi' => 'Đặc tả' ),
		'impl'         => array( 'en' => 'Implementation', 'vi' => 'Mã' ),
		'verif'        => array( 'en' => 'Verification', 'vi' => 'Kiểm chứng' ),
		'accept'       => array( 'en' => 'Business acceptance', 'vi' => 'Nghiệm thu' ),
		'reuse_count'  => array( 'en' => 'Reuse with a test receipt', 'vi' => 'Dùng lại có phiếu test' ),
		'reuse_note'   => array( 'en' => 'Declared by the repository that reuses it. The library checked that the receipt exists and says PASS; it did not rerun the test.', 'vi' => 'Do repo dùng lại tự khai. Thư viện kiểm phiếu có thật và ghi PASS, không chạy lại test.' ),
		'same_owner'   => array( 'en' => 'same owner', 'vi' => 'cùng chủ' ),
		'receipt'      => array( 'en' => 'test receipt', 'vi' => 'phiếu test' ),
		'value'        => array( 'en' => 'Measured business value', 'vi' => 'Giá trị nghiệp vụ đo được' ),
		'not_measured' => array( 'en' => 'Not measured', 'vi' => 'Chưa đo' ),
		'unknown'      => array( 'en' => 'Unknown', 'vi' => 'Chưa biết' ),
		'warnings'     => array( 'en' => 'Known limitations', 'vi' => 'Giới hạn đã biết' ),
		'intent'       => array( 'en' => 'Intent', 'vi' => 'Ý định' ),
		'rules'        => array( 'en' => 'Business rules', 'vi' => 'Quy tắc nghiệp vụ' ),
		'rule'         => array( 'en' => 'Rule', 'vi' => 'Quy tắc' ),
		'source'       => array( 'en' => 'Source', 'vi' => 'Nguồn' ),
		'flow'         => array( 'en' => 'Business flow', 'vi' => 'Luồng nghiệp vụ' ),
		'example'      => array( 'en' => 'Hypothetical example', 'vi' => 'Ví dụ giả định' ),
		'example_note' => array( 'en' => 'Illustrative data written for this thread, not real records.', 'vi' => 'Dữ liệu minh hoạ viết cho sợi này, không phải số liệu thật.' ),
		'tests'        => array( 'en' => 'Tests', 'vi' => 'Test' ),
		'acceptance'   => array( 'en' => 'Acceptance notes', 'vi' => 'Ghi chú nghiệm thu' ),
		'reuse'        => array( 'en' => 'Reuse notes', 'vi' => 'Ghi chú dùng lại' ),
		'limits'       => array( 'en' => 'Limits and open conflicts', 'vi' => 'Giới hạn và điểm chưa giải' ),
		'applicability' => array( 'en' => 'Applicability', 'vi' => 'Phạm vi áp dụng' ),
		'card_only'    => array( 'en' => 'This page shows the card only. The rules are in the source file; they are published here once the contributors consent to publishing the content.', 'vi' => 'Trang này chỉ hiện thẻ. Quy tắc nằm trong tệp nguồn; thư viện hiện chúng khi contributor đồng ý công bố nội dung.' ),
		'credits'      => array( 'en' => 'Credits', 'vi' => 'Ghi công' ),
		'open_source'  => array( 'en' => 'Open the source file (pinned commit)', 'vi' => 'Mở tệp nguồn (ghim commit)' ),
		'consent'      => array( 'en' => 'Consent record', 'vi' => 'Tệp đồng ý' ),
		'use'          => array( 'en' => 'Reuse it', 'vi' => 'Dùng lại' ),
		'use_note'     => array( 'en' => 'Apply the rules in your own app, then declare where they came from in your Silk file:', 'vi' => 'Áp quy tắc vào app của bạn, rồi khai nguồn trong sợi của mình:' ),
		'keywords'     => array( 'en' => 'Keywords', 'vi' => 'Từ khoá' ),
		'portfolio'    => array( 'en' => 'Portfolio', 'vi' => 'Portfolio' ),
		'repo_page'    => array( 'en' => 'Repository portfolio', 'vi' => 'Portfolio của repo' ),
		'contributors' => array( 'en' => 'Contributors', 'vi' => 'Người đóng góp' ),
		'silks_n'      => array( 'en' => 'Published Silk Threads', 'vi' => 'Sợi đã công bố' ),
		'credit_note'  => array( 'en' => 'Credits are declared in the Silk files of the source repository. A thread credited to several people counts once for each; credit is not split. This is not a ranking.', 'vi' => 'Ghi công do sợi ở repo nguồn khai. Sợi có nhiều người thì mỗi người được tính một, không chia phần. Đây không phải bảng xếp hạng.' ),
		'github'       => array( 'en' => 'GitHub profile', 'vi' => 'Trang GitHub' ),
		'repository'   => array( 'en' => 'Source repository', 'vi' => 'Repo nguồn' ),
		'other'        => array( 'en' => 'Tiếng Việt', 'vi' => 'English' ),
	);

	/** Nhãn trạng thái: giá trị lạ giữ nguyên chữ, không đoán. */
	const STATUS = array(
		'proposed'     => array( 'en' => 'proposed', 'vi' => 'đề xuất' ),
		'decided'      => array( 'en' => 'decided', 'vi' => 'đã quyết' ),
		'mixed'        => array( 'en' => 'partly decided', 'vi' => 'một phần' ),
		'spec-only'    => array( 'en' => 'no code yet', 'vi' => 'chưa có mã' ),
		'partial'      => array( 'en' => 'partial', 'vi' => 'làm một phần' ),
		'implemented'  => array( 'en' => 'implemented', 'vi' => 'đã có mã' ),
		'none'         => array( 'en' => 'not verified', 'vi' => 'chưa kiểm' ),
		'reported'     => array( 'en' => 'reported', 'vi' => 'được báo lại' ),
		'run'          => array( 'en' => 'tests run', 'vi' => 'đã chạy test' ),
		'not-recorded' => array( 'en' => 'not recorded', 'vi' => 'chưa ghi' ),
		'pending'      => array( 'en' => 'pending', 'vi' => 'đang chờ' ),
		'accepted'     => array( 'en' => 'accepted', 'vi' => 'đã nghiệm thu' ),
	);

	public static function t( $k, $l ) { return isset( self::TEXT[ $k ][ $l ] ) ? self::TEXT[ $k ][ $l ] : $k; }
	public static function status( $v, $l, $field ) {
		if ( 'accept' === $field && 'mixed' === $v ) return 'vi' === $l ? 'một phần' : 'partly accepted';
		return isset( self::STATUS[ $v ][ $l ] ) ? self::STATUS[ $v ][ $l ] : $v;
	}

	private static function str( $v, $max = 2000 ) {
		return is_string( $v ) && '' !== $v && strlen( $v ) <= $max * 4 && ! preg_match( '/[\x00-\x1f\x7f]/', $v ) && preg_match( '//u', $v );
	}
	private static function arr( $v, $max ) { return is_array( $v ) && count( $v ) <= $max && ( array() === $v || array_keys( $v ) === range( 0, count( $v ) - 1 ) ); }
	private static function texts( $v, $max, $len = 2000 ) { if ( ! self::arr( $v, $max ) ) return false; foreach ( $v as $x ) if ( ! self::str( $x, $len ) ) return false; return true; }
	private static function keys( $o, $want ) {
		if ( ! is_array( $o ) ) return false;
		$k = array_keys( $o ); sort( $k ); sort( $want );
		return $k === $want;
	}
	private static function re( $re, $v ) { return is_string( $v ) && (bool) preg_match( $re, $v ); }
	private static function url( $v ) { return self::re( self::URL_RE, $v ) && false === strpos( $v, '..' ); }

	private static function content_ok( $c ) {
		if ( ! self::keys( $c, array( 'commit', 'intent', 'warnings', 'rules', 'flow', 'example', 'sections' ) ) ) return false;
		if ( ! self::re( '/^[0-9a-f]{7,40}$/D', $c['commit'] ) || ! self::texts( $c['intent'], 20 ) || ! self::texts( $c['warnings'], 10 ) ) return false;
		if ( ! self::arr( $c['rules'], 60 ) || ! self::arr( $c['flow'], 20 ) || ! self::arr( $c['sections'], 10 ) ) return false;
		foreach ( $c['rules'] as $r ) {
			if ( ! self::keys( $r, array( 'id', 'type', 'text', 'sources' ) ) || ! self::re( self::RULE_RE, $r['id'] ) || ( null !== $r['type'] && ! self::str( $r['type'], 40 ) ) || ! self::str( $r['text'] ) || ! self::arr( $r['sources'], 6 ) ) return false;
			foreach ( $r['sources'] as $s ) if ( ! self::keys( $s, array( 'label', 'url' ) ) || ! self::str( $s['label'], 300 ) || ( null !== $s['url'] && ! self::url( $s['url'] ) ) ) return false;
		}
		foreach ( $c['flow'] as $f ) {
			if ( ! self::keys( $f, array( 'text', 'rules' ) ) || ! self::str( $f['text'] ) || ! self::arr( $f['rules'], 10 ) ) return false;
			foreach ( $f['rules'] as $x ) if ( ! self::re( self::RULE_RE, $x ) ) return false;
		}
		$x = $c['example'];
		if ( null !== $x ) {
			if ( ! self::keys( $x, array( 'columns', 'rows' ) ) || ! self::texts( $x['columns'], 8 ) || ! $x['columns'] || ! self::arr( $x['rows'], 20 ) ) return false;
			foreach ( $x['rows'] as $r ) {
				if ( ! self::arr( $r, 8 ) || count( $r ) !== count( $x['columns'] ) ) return false;
				foreach ( $r as $v ) if ( ! is_string( $v ) || strlen( $v ) > 1200 ) return false;
			}
		}
		foreach ( $c['sections'] as $s ) if ( ! self::keys( $s, array( 'key', 'text' ) ) || ! in_array( $s['key'], self::SECTIONS, true ) || ! self::texts( $s['text'], 20 ) ) return false;
		return true;
	}

	/** Một mục ⇒ true khi đúng khuôn. */
	private static function item_ok( $it ) {
		$base = array( 'id', 'title', 'intent', 'keywords', 'version', 'language', 'spec', 'implementation', 'verification', 'acceptance', 'credits', 'url', 'consent' );
		if ( ! is_array( $it ) || ! self::keys( $it, isset( $it['content'] ) ? array_merge( $base, array( 'content' ) ) : $base ) ) return false;
		if ( ! self::re( '/^[a-z0-9][a-z0-9.-]{0,99}$/D', $it['id'] ) || ! self::re( self::SILK_RE, $it['url'] ) ) return false;
		foreach ( array( 'title', 'intent', 'version', 'language', 'spec', 'implementation', 'verification', 'acceptance' ) as $k ) if ( ! self::str( $it[ $k ] ) ) return false;
		if ( null !== $it['credits'] && ! self::str( $it['credits'] ) ) return false;
		if ( ! self::texts( $it['keywords'], 30, 80 ) || ! self::arr( $it['consent'], 5 ) || ! $it['consent'] ) return false;
		foreach ( $it['consent'] as $u ) if ( ! self::re( self::URL_RE, $u ) ) return false;
		return ! isset( $it['content'] ) || self::content_ok( $it['content'] );
	}

	/** Chuỗi JSON của một index ⇒ danh sách mục (thêm owner, repo), hoặc null khi tệp sai khuôn. */
	public static function parse( $json ) {
		$d = is_string( $json ) ? json_decode( $json, true ) : null;
		if ( ! is_array( $d ) || ! isset( $d['schema_version'], $d['items'] ) || 'bizcity_silk_library@1' !== $d['schema_version'] || ! self::arr( $d['items'], 500 ) ) return null;
		$out = array();
		foreach ( $d['items'] as $it ) {
			if ( ! self::item_ok( $it ) ) return null;
			preg_match( self::SILK_RE, $it['url'], $m );
			$key = "$m[1]/$m[2]:{$it['id']}";
			if ( isset( $out[ $key ] ) ) return null;
			$out[ $key ] = array_merge( $it, array( 'owner' => $m[1], 'repo' => $m[2] ) );
		}
		return array_values( $out );
	}

	/** [2026-12-14 05:03 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — tệp người ⇒ danh sách { repo, login, silks }, hoặc null khi sai khuôn. */
	public static function parse_people( $json ) {
		$d = is_string( $json ) ? json_decode( $json, true ) : null;
		if ( ! self::keys( $d, array( 'schema_version', 'source_sha', 'repo', 'people' ) ) || 'bizcity_silk_people@1' !== $d['schema_version'] ) return null;
		if ( ! self::re( '/^[0-9a-f]{40}$/D', $d['source_sha'] ) || ! self::re( '#^[\w.-]+/[\w.-]+$#D', $d['repo'] ) || ! self::arr( $d['people'], 200 ) ) return null;
		$out = array(); $seen = array();
		foreach ( $d['people'] as $p ) {
			if ( ! self::keys( $p, array( 'login', 'silks' ) ) || ! self::re( self::LOGIN_RE, $p['login'] ) || isset( $seen[ strtolower( $p['login'] ) ] ) ) return null;
			if ( ! self::arr( $p['silks'], 500 ) || ! $p['silks'] || count( array_unique( $p['silks'], SORT_REGULAR ) ) !== count( $p['silks'] ) ) return null;
			foreach ( $p['silks'] as $x ) if ( ! self::re( '/^[a-z0-9][a-z0-9.-]{0,99}$/D', $x ) ) return null;
			$seen[ strtolower( $p['login'] ) ] = true;
			$out[] = array( 'repo' => $d['repo'], 'login' => $p['login'], 'silks' => $p['silks'] );
		}
		return $out;
	}

	/** Gộp theo người (không phân biệt hoa thường); chỉ giữ sợi đang được công bố, người không còn sợi nào thì không có trang. */
	public static function people( $lists, $items ) {
		$have = array(); foreach ( $items as $it ) $have[ "{$it['owner']}/{$it['repo']}:{$it['id']}" ] = true;
		$out = array();
		foreach ( $lists as $l ) foreach ( (array) $l as $p ) foreach ( $p['silks'] as $id ) {
			$key = "{$p['repo']}:$id"; if ( ! isset( $have[ $key ] ) ) continue;
			$who = strtolower( $p['login'] );
			if ( ! isset( $out[ $who ] ) ) $out[ $who ] = array( 'login' => $p['login'], 'keys' => array() );
			$out[ $who ]['keys'][ $key ] = true;
		}
		ksort( $out );
		return $out;
	}
	public static function of_person( $items, $person ) { return array_values( array_filter( $items, function ( $it ) use ( $person ) { return isset( $person['keys'][ "{$it['owner']}/{$it['repo']}:{$it['id']}" ] ); } ) ); }
	public static function of_repo( $items, $owner, $repo ) { return array_values( array_filter( $items, function ( $it ) use ( $owner, $repo ) { return $it['owner'] === $owner && $it['repo'] === $repo; } ) ); }
	/** Người có ghi công ở ít nhất một sợi trong danh sách. */
	public static function who( $people, $items ) { return array_values( array_filter( $people, function ( $p ) use ( $items ) { return (bool) self::of_person( $items, $p ); } ) ); }

	/** Đánh dấu sợi đến từ repo cộng đồng (null = tệp sai khuôn thì giữ null). */
	public static function community( $items ) { return null === $items ? null : array_map( function ( $it ) { $it['community'] = true; return $it; }, $items ); }

	// [2026-12-14 07:18 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — Gate E: lượt dùng lại kèm phiếu test (cùng luật với checkReuse ở platform).
	const REUSE_RE = '#^library/_silk(_community)?/_reuse-[a-z0-9][a-z0-9-]{0,49}\.json$#D';

	public static function parse_reuse( $json ) {
		$d = is_string( $json ) ? json_decode( $json, true ) : null;
		if ( ! self::keys( $d, array( 'schema_version', 'source_sha', 'repo', 'edges' ) ) || 'bizcity_silk_reuse@1' !== $d['schema_version'] ) return null;
		if ( ! self::re( '/^[0-9a-f]{40}$/D', $d['source_sha'] ) || ! self::re( '#^[\w.-]+/[\w.-]+$#D', $d['repo'] ) || ! self::arr( $d['edges'], 500 ) ) return null;
		$out = array(); $seen = array(); $base = 'https://github.com/' . $d['repo'] . '/blob/';
		$pinned = function ( $u ) use ( $base ) { return is_string( $u ) && 0 === strpos( $u, $base ) && preg_match( '#/blob/[0-9a-f]{40}/[\w./-]+$#D', $u ) && false === strpos( $u, '..' ); };
		foreach ( $d['edges'] as $x ) {
			if ( ! self::keys( $x, array( 'source', 'consumer', 'run_id', 'run_url', 'silk_url' ) ) || ! self::re( '#^[\w.-]+/[\w.-]+:[a-z0-9][a-z0-9.-]{0,99}$#D', $x['source'] ) ) return null;
			if ( ! self::re( '/^[a-z0-9][a-z0-9.-]{0,99}$/D', $x['consumer'] ) || $x['source'] === $d['repo'] . ':' . $x['consumer'] || ! self::re( '/^[A-Za-z0-9-]{8,80}$/D', $x['run_id'] ) ) return null;
			$k = $x['source'] . ' ' . $x['consumer'];
			if ( isset( $seen[ $k ] ) || ! $pinned( $x['run_url'] ) || ! $pinned( $x['silk_url'] ) ) return null;
			$seen[ $k ] = true; $out[] = array_merge( $x, array( 'repo' => $d['repo'] ) );
		}
		return $out;
	}

	/** Gắn 'reused_by' vào sợi gốc đang công bố. Cạnh trỏ sợi không có trong thư viện ⇒ bỏ. */
	public static function attach_reuse( $items, $lists ) {
		$by = array(); $seen = array();
		foreach ( $lists as $l ) foreach ( (array) $l as $x ) { $k = "{$x['source']} {$x['repo']}:{$x['consumer']}"; if ( ! isset( $seen[ $k ] ) ) { $seen[ $k ] = true; $by[ $x['source'] ][] = $x; } }
		return array_map( function ( $it ) use ( $by ) { $k = "{$it['owner']}/{$it['repo']}:{$it['id']}"; if ( isset( $by[ $k ] ) ) $it['reused_by'] = $by[ $k ]; return $it; }, $items );
	}

	/** Gộp nhiều tệp; trùng owner/repo:id giữ bản đầu. */
	public static function merge( $lists ) {
		$out = array();
		foreach ( $lists as $l ) foreach ( (array) $l as $it ) { $k = "{$it['owner']}/{$it['repo']}:{$it['id']}"; if ( ! isset( $out[ $k ] ) ) $out[ $k ] = $it; }
		ksort( $out );
		return array_values( $out );
	}

	public static function find( $items, $owner, $repo, $id ) {
		foreach ( $items as $it ) if ( $it['owner'] === $owner && $it['repo'] === $repo && $it['id'] === $id ) return $it;
		return null;
	}

	/**
	 * Tra theo ý định — cùng luật với `find` của bizcity-platform (tools/silk.mjs), để agent tra trên bizcity.vn ra đúng như tra tại chỗ:
	 * bỏ dấu (đ → d), tách từ theo chữ số / chữ cái, bỏ từ 1 ký tự; từ khớp id / tiêu đề / từ khoá được 2 điểm, khớp ý định được 1;
	 * giữ sợi khớp ít nhất một nửa số từ; xếp theo điểm, cùng điểm giữ thứ tự cũ.
	 * // [2026-12-16 03:15 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-C10 — trước đây đòi đủ mọi từ, so nguyên dấu: tra không dấu ("chon lo het han truoc") ra rỗng trên bizcity.vn dù Node tra được
	 */
	public static function search( $items, $q ) {
		$words = array_values( array_unique( array_filter( self::tokens( $q ), function ( $w ) { return strlen( $w ) > 1; } ) ) );
		if ( ! $words ) return $items;
		$hits = array();
		foreach ( array_values( $items ) as $i => $it ) {
			$strong = array_flip( self::tokens( implode( ' ', array_merge( array( $it['id'], $it['title'] ), (array) $it['keywords'] ) ) ) );
			$weak   = array_flip( self::tokens( $it['intent'] ) );
			$hit = 0; $score = 0;
			foreach ( $words as $w ) { if ( isset( $strong[ $w ] ) ) { $hit++; $score += 2; } elseif ( isset( $weak[ $w ] ) ) { $hit++; $score += 1; } }
			if ( $hit && $hit * 2 >= count( $words ) ) $hits[] = array( $score, $i, $it );
		}
		usort( $hits, function ( $a, $b ) { return $b[0] <=> $a[0] ?: $a[1] <=> $b[1]; } );
		return array_map( function ( $h ) { return $h[2]; }, $hits );
	}

	/** Bỏ dấu tiếng Việt (và dấu kết hợp khác nếu có intl), chữ thường, tách theo ký tự không phải a-z0-9. */
	public static function fold( $s ) {
		$s = (string) $s;
		if ( class_exists( 'Normalizer' ) ) { $n = Normalizer::normalize( $s, Normalizer::FORM_D ); if ( false !== $n ) $s = preg_replace( '/[\x{0300}-\x{036f}]/u', '', $n ); }
		$s = strtr( $s, self::VI_FOLD );
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $s, 'UTF-8' ) : strtolower( $s );
	}
	private static function tokens( $s ) { return preg_split( '/[^a-z0-9]+/', self::fold( $s ), -1, PREG_SPLIT_NO_EMPTY ); }
	const VI_FOLD = array(
		'à' => 'a', 'á' => 'a', 'ả' => 'a', 'ã' => 'a', 'ạ' => 'a', 'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a', 'ặ' => 'a', 'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ậ' => 'a',
		'è' => 'e', 'é' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ẹ' => 'e', 'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ể' => 'e', 'ễ' => 'e', 'ệ' => 'e',
		'ì' => 'i', 'í' => 'i', 'ỉ' => 'i', 'ĩ' => 'i', 'ị' => 'i',
		'ò' => 'o', 'ó' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ọ' => 'o', 'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ộ' => 'o', 'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ở' => 'o', 'ỡ' => 'o', 'ợ' => 'o',
		'ù' => 'u', 'ú' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ụ' => 'u', 'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ử' => 'u', 'ữ' => 'u', 'ự' => 'u',
		'ỳ' => 'y', 'ý' => 'y', 'ỷ' => 'y', 'ỹ' => 'y', 'ỵ' => 'y', 'đ' => 'd',
		'À' => 'a', 'Á' => 'a', 'Ả' => 'a', 'Ã' => 'a', 'Ạ' => 'a', 'Ă' => 'a', 'Ằ' => 'a', 'Ắ' => 'a', 'Ẳ' => 'a', 'Ẵ' => 'a', 'Ặ' => 'a', 'Â' => 'a', 'Ầ' => 'a', 'Ấ' => 'a', 'Ẩ' => 'a', 'Ẫ' => 'a', 'Ậ' => 'a',
		'È' => 'e', 'É' => 'e', 'Ẻ' => 'e', 'Ẽ' => 'e', 'Ẹ' => 'e', 'Ê' => 'e', 'Ề' => 'e', 'Ế' => 'e', 'Ể' => 'e', 'Ễ' => 'e', 'Ệ' => 'e',
		'Ì' => 'i', 'Í' => 'i', 'Ỉ' => 'i', 'Ĩ' => 'i', 'Ị' => 'i',
		'Ò' => 'o', 'Ó' => 'o', 'Ỏ' => 'o', 'Õ' => 'o', 'Ọ' => 'o', 'Ô' => 'o', 'Ồ' => 'o', 'Ố' => 'o', 'Ổ' => 'o', 'Ỗ' => 'o', 'Ộ' => 'o', 'Ơ' => 'o', 'Ờ' => 'o', 'Ớ' => 'o', 'Ở' => 'o', 'Ỡ' => 'o', 'Ợ' => 'o',
		'Ù' => 'u', 'Ú' => 'u', 'Ủ' => 'u', 'Ũ' => 'u', 'Ụ' => 'u', 'Ư' => 'u', 'Ừ' => 'u', 'Ứ' => 'u', 'Ử' => 'u', 'Ữ' => 'u', 'Ự' => 'u',
		'Ỳ' => 'y', 'Ý' => 'y', 'Ỷ' => 'y', 'Ỹ' => 'y', 'Ỵ' => 'y', 'Đ' => 'd',
	);

	// ── dựng HTML (thuần, mọi chữ đi qua $e) ────────────────────────────────────
	public static function e( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ); }

	public static function css() {
		// [2026-12-14 05:40 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — chủ quyết 14/12/2026: nền trắng, chữ đen, nhấn đỏ; không chế độ tối; bỏ nền xám của theme ở mã nguồn.
		return '<style>.bol-silk{--s-accent:#c8102e;--s-line:#e5e7eb;--s-soft:#4b5563;--s-card:#fff;--s-warn:#fef2f2;color-scheme:light;color:#111;background:#fff}'
			. '.bol-silk h2,.bol-silk h3,.bol-silk th,.bol-silk td,.bol-silk p,.bol-silk li,.bol-silk dd,.bol-silk label{color:#111}.bol-silk a,.bol-silk a code{color:var(--s-accent)}'
			. '.bol-silk code{background:transparent;color:#111;padding:0;border:0}.bol-silk .s-soft,.bol-silk .s-soft a.s-tag,.bol-silk .s-grid dt{color:var(--s-soft)}.bol-silk .s-soft a{color:var(--s-accent)}'
			. '.bol-silk h2{font-size:18px;margin:28px 0 8px;border-left:4px solid var(--s-accent);padding-left:8px}.bol-silk .s-intent{font-size:18px;margin:8px 0}.bol-silk .s-soft{color:var(--s-soft);font-size:13px}'
			. '.bol-silk .s-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;margin:12px 0}.bol-silk .s-grid div{border:1px solid var(--s-line);border-radius:6px;padding:8px;background:var(--s-card)}'
			. '.bol-silk .s-grid dt{font-size:12px;color:var(--s-soft)}.bol-silk .s-grid dd{margin:2px 0 0;font-weight:600}'
			. '.bol-silk .s-warn{border:1px solid var(--s-accent);border-left-width:4px;background:var(--s-warn);border-radius:6px;padding:10px 12px;margin:12px 0}'
			. '.bol-silk .s-scroll{overflow-x:auto}.bol-silk table{border-collapse:collapse;width:100%;font-size:14px}.bol-silk th,.bol-silk td{border:1px solid var(--s-line);padding:6px 8px;text-align:left;vertical-align:top;background:var(--s-card)}'
			. '.bol-silk td code,.bol-silk pre{word-break:break-all;white-space:pre-wrap}.bol-silk pre{border:1px solid var(--s-line);border-radius:6px;padding:8px;background:var(--s-card)}'
			. '.bol-silk ol.s-flow{list-style:none;padding:0;margin:0;max-width:560px}.bol-silk ol.s-flow li{border:2px solid var(--s-accent);border-radius:8px;padding:8px 12px;margin:0 0 26px;background:var(--s-card);position:relative}'
			. '.bol-silk ol.s-flow li:not(:last-child)::after{content:"\2193";position:absolute;left:50%;bottom:-24px;color:var(--s-accent);font-size:18px}'
			. '.bol-silk ul.s-list{list-style:none;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr));gap:10px}.bol-silk ul.s-list li{border:1px solid var(--s-line);border-radius:8px;padding:12px;background:var(--s-card);margin:0}'
			. '.bol-silk ul.s-list h3{font-size:16px;margin:0 0 4px}.bol-silk .s-tag{display:inline-block;border:1px solid var(--s-line);border-radius:99px;padding:0 8px;font-size:12px;margin:2px 4px 2px 0}</style>';
	}

	private static function statuses( $it, $l ) {
		$h = '';
		foreach ( array( 'spec' => 'spec', 'impl' => 'implementation', 'verif' => 'verification', 'accept' => 'acceptance' ) as $label => $k ) $h .= '<div><dt>' . self::e( self::t( $label, $l ) ) . '</dt><dd>' . self::e( self::status( $it[ $k ], $l, $label ) ) . '</dd></div>';
		return $h;
	}

	/** Danh sách thẻ. $url: callable( item ) ⇒ đường của trang sợi. */
	public static function render_list( $items, $l, $q, $action, $url, $people = '' ) {
		$h = '<p class="s-intent">' . self::e( self::t( 'lead', $l ) ) . '</p><p class="s-soft">' . self::e( self::t( 'scope', $l ) ) . '</p>'
			. '<form method="get" action="' . self::e( $action ) . '" role="search"><label>' . self::e( self::t( 'search', $l ) ) . ' <input type="search" name="silk_q" maxlength="80" value="' . self::e( $q ) . '"></label> <button type="submit">' . self::e( self::t( 'go', $l ) ) . '</button></form>';
		if ( ! $items ) return $h . '<p>' . self::e( self::t( 'empty', $l ) ) . '</p>';
		$hits = self::search( $items, $q );
		if ( ! $hits ) return $h . '<p>' . self::e( self::t( 'none_match', $l ) ) . '</p>';
		$h .= $people . self::cards( $hits, $l, $url );
		return $h;
	}

	/** Lưới thẻ sợi. */
	public static function cards( $items, $l, $url ) {
		$h = '<ul class="s-list">';
		foreach ( $items as $it ) {
			$h .= '<li><h3><a href="' . self::e( call_user_func( $url, $it ) ) . '" lang="' . self::e( $it['language'] ) . '">' . self::e( $it['title'] ) . '</a></h3>'
				. '<p lang="' . self::e( $it['language'] ) . '">' . self::e( $it['intent'] ) . '</p>'
				. '<p class="s-soft">' . self::e( "{$it['owner']}/{$it['repo']} · v{$it['version']}" ) . '</p><p>';
			if ( ! empty( $it['community'] ) ) $h .= '<span class="s-tag">' . self::e( self::t( 'community', $l ) ) . '</span>';
			foreach ( array( 'impl' => 'implementation', 'verif' => 'verification', 'accept' => 'acceptance' ) as $label => $k ) $h .= '<span class="s-tag">' . self::e( self::t( $label, $l ) . ': ' . self::status( $it[ $k ], $l, $label ) ) . '</span>';
			$h .= '</p></li>';
		}
		return $h . '</ul>';
	}

	/** Dòng người đóng góp; $url: callable( login ) ⇒ đường portfolio. */
	public static function people_line( $people, $l, $url ) {
		if ( ! $people ) return '';
		$h = '<p class="s-soft">' . self::e( self::t( 'contributors', $l ) ) . ': ';
		foreach ( $people as $p ) $h .= '<a class="s-tag" href="' . self::e( call_user_func( $url, $p['login'] ) ) . '">@' . self::e( $p['login'] ) . '</a>';
		return $h . '</p>';
	}

	/** [2026-12-14 05:03 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — trang người / repo: số sợi theo trạng thái thật, không điểm, không hạng. */
	/** Số lượt có phiếu; chưa có lượt nào ⇒ "Chưa biết" (không ghi 0: chưa đo không phải là không có). */
	public static function reuse_total( $items, $l ) {
		$n = 0; foreach ( $items as $it ) $n += isset( $it['reused_by'] ) ? count( $it['reused_by'] ) : 0;
		return $n ? (string) $n : self::t( 'unknown', $l );
	}

	public static function render_portfolio( $items, $l, $url ) {
		$h = '<dl class="s-grid"><div><dt>' . self::e( self::t( 'silks_n', $l ) ) . '</dt><dd>' . count( $items ) . '</dd></div>'
			. '<div><dt>' . self::e( self::t( 'reuse_count', $l ) ) . '</dt><dd>' . self::e( self::reuse_total( $items, $l ) ) . '</dd></div></dl>';
		foreach ( array( 'impl' => 'implementation', 'verif' => 'verification', 'accept' => 'acceptance' ) as $label => $k ) {
			$n = array(); foreach ( $items as $it ) $n[ $it[ $k ] ] = isset( $n[ $it[ $k ] ] ) ? $n[ $it[ $k ] ] + 1 : 1;
			ksort( $n );
			$h .= '<p class="s-soft">' . self::e( self::t( $label, $l ) ) . ': ';
			foreach ( $n as $v => $c ) $h .= '<span class="s-tag">' . self::e( self::status( $v, $l, $label ) ) . ' ' . (int) $c . '</span>';
			$h .= '</p>';
		}
		return $h . self::cards( $items, $l, $url ) . '<p class="s-soft">' . self::e( self::t( 'scope', $l ) ) . '</p>';
	}

	public static function render_asset( $it, $l, $links = '' ) {
		$c = isset( $it['content'] ) ? $it['content'] : null; $lang = ' lang="' . self::e( $it['language'] ) . '"';
		$link = function ( $href, $text ) { return '<a href="' . self::e( $href ) . '" rel="ugc nofollow noopener">' . self::e( $text ) . '</a>'; };
		$h  = '<p class="s-intent"' . $lang . '>' . self::e( $it['intent'] ) . '</p>'
			. '<p class="s-soft">' . self::e( "{$it['owner']}/{$it['repo']} · {$it['id']} · v{$it['version']}" ) . '</p>';
		if ( ! empty( $it['community'] ) ) $h .= '<p class="s-warn" role="note">' . self::e( self::t( 'community_note', $l ) ) . '</p>';
		if ( $c && $c['warnings'] ) {
			$h .= '<div class="s-warn" role="note"><strong>' . self::e( self::t( 'warnings', $l ) ) . '</strong>';
			foreach ( $c['warnings'] as $w ) $h .= '<p' . $lang . '>' . self::e( $w ) . '</p>';
			$h .= '</div>';
		}
		$h .= '<dl class="s-grid">' . self::statuses( $it, $l )
			. '<div><dt>' . self::e( self::t( 'reuse_count', $l ) ) . '</dt><dd>' . self::e( self::reuse_total( array( $it ), $l ) ) . '</dd></div>'
			. '<div><dt>' . self::e( self::t( 'value', $l ) ) . '</dt><dd>' . self::e( self::t( 'not_measured', $l ) ) . '</dd></div></dl>'
			. '<p class="s-soft">' . self::e( self::t( 'scope', $l ) ) . '</p>';
		if ( ! empty( $it['reused_by'] ) ) {
			$h .= '<h2>' . self::e( self::t( 'reuse_count', $l ) ) . '</h2><p class="s-soft">' . self::e( self::t( 'reuse_note', $l ) ) . '</p><ul>';
			foreach ( $it['reused_by'] as $x ) $h .= '<li>' . $link( $x['silk_url'], $x['repo'] . ':' . $x['consumer'] ) . ' · ' . $link( $x['run_url'], self::t( 'receipt', $l ) )
				. ( 0 === strpos( $x['repo'], $it['owner'] . '/' ) ? ' <span class="s-tag">' . self::e( self::t( 'same_owner', $l ) ) . '</span>' : '' ) . '</li>';
			$h .= '</ul>';
		}

		if ( ! $c ) {
			$h .= '<p class="s-warn" role="note">' . self::e( self::t( 'card_only', $l ) ) . '</p>';
		} else {
			if ( $c['intent'] ) { $h .= '<h2>' . self::e( self::t( 'intent', $l ) ) . '</h2>'; foreach ( $c['intent'] as $p ) $h .= '<p' . $lang . '>' . self::e( $p ) . '</p>'; }
			if ( $c['flow'] ) {
				$h .= '<h2>' . self::e( self::t( 'flow', $l ) ) . '</h2><ol class="s-flow"' . $lang . '>';
				foreach ( $c['flow'] as $f ) $h .= '<li>' . self::e( $f['text'] ) . ( $f['rules'] ? ' <span class="s-soft">' . self::e( implode( ', ', $f['rules'] ) ) . '</span>' : '' ) . '</li>';
				$h .= '</ol>';
			}
			if ( $c['example'] ) {
				$h .= '<h2>' . self::e( self::t( 'example', $l ) ) . '</h2><p class="s-soft">' . self::e( self::t( 'example_note', $l ) ) . '</p><div class="s-scroll"><table' . $lang . '><thead><tr>';
				foreach ( $c['example']['columns'] as $x ) $h .= '<th scope="col">' . self::e( $x ) . '</th>';
				$h .= '</tr></thead><tbody>';
				foreach ( $c['example']['rows'] as $r ) { $h .= '<tr>'; foreach ( $r as $x ) $h .= '<td>' . self::e( $x ) . '</td>'; $h .= '</tr>'; }
				$h .= '</tbody></table></div>';
			}
			if ( $c['rules'] ) {
				$h .= '<h2>' . self::e( self::t( 'rules', $l ) ) . '</h2><div class="s-scroll"><table><thead><tr><th scope="col">ID</th><th scope="col">' . self::e( self::t( 'rule', $l ) ) . '</th><th scope="col">' . self::e( self::t( 'source', $l ) ) . '</th></tr></thead><tbody>';
				foreach ( $c['rules'] as $r ) {
					$src = array();
					foreach ( $r['sources'] as $s ) $src[] = null === $s['url'] ? '<code>' . self::e( $s['label'] ) . '</code>' : '<code>' . $link( $s['url'], $s['label'] ) . '</code>';
					$h .= '<tr><th scope="row">' . self::e( $r['id'] ) . '</th><td' . $lang . '>' . self::e( $r['text'] ) . ( $r['type'] ? ' <span class="s-tag">' . self::e( $r['type'] ) . '</span>' : '' ) . '</td><td>' . implode( '<br>', $src ) . '</td></tr>';
				}
				$h .= '</tbody></table></div>';
			}
			foreach ( self::shown( $c['sections'] ) as $s ) {
				$h .= '<h2>' . self::e( self::t( $s['key'], $l ) ) . '</h2>';
				foreach ( $s['text'] as $p ) $h .= '<p' . $lang . '>' . self::e( $p ) . '</p>';
			}
		}

		$h .= '<h2>' . self::e( self::t( 'use', $l ) ) . '</h2><p>' . self::e( self::t( 'use_note', $l ) ) . '</p>'
			. '<pre><code>' . self::e( "derived_from: [{$it['owner']}/{$it['repo']}:{$it['id']}]" ) . '</code></pre>'
			. '<p>' . $link( $it['url'], self::t( 'open_source', $l ) ) . ' · ' . $link( $it['consent'][0], self::t( 'consent', $l ) ) . '</p>';
		if ( $it['credits'] ) $h .= '<h2>' . self::e( self::t( 'credits', $l ) ) . '</h2><p' . $lang . '>' . self::e( $it['credits'] ) . '</p>';
		$h .= $links; // [2026-12-14 05:03 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 — link portfolio (đã thoát ở people_line)
		if ( $it['keywords'] ) { $h .= '<p class="s-soft">' . self::e( self::t( 'keywords', $l ) ) . ': '; foreach ( $it['keywords'] as $k ) $h .= '<span class="s-tag">' . self::e( $k ) . '</span>'; $h .= '</p>'; }
		return $h;
	}
}
