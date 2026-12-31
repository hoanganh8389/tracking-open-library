<?php
/**
 * [2026-12-25 09:11 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES bước 3 — trang nghiệp vụ Open BA từ library/_ba/ (open-ba docs/OPEN-BA-PAGE-v1.md, mockup đã duyệt 2026-12-25).
 * Lõi thuần PHP, không gọi WordPress: kiểm khuôn open_ba_pages_index@1 / open_ba_page@1 theo danh sách đóng, rồi dựng HTML từ các khối cho phép
 * (kpi, table, note, steps; ô bảng là chữ, nhãn hoặc nút không hành động). Mọi chữ được thoát; link chỉ là GitHub ghim commit (sources, Silk, đồng ý).
 * Tệp sai khuôn ⇒ null ⇒ trang báo "chưa đọc được", không vẽ nửa vời.
 */
if ( ! defined( 'ABSPATH' ) && ! defined( 'TOL_CLI' ) ) exit;

class TOL_Ba {
	const INDEX   = 'library/_ba/index.json';
	const ID_RE   = '/^[a-z0-9][a-z0-9-]{0,59}$/D';
	const DOM_RE  = '/^[a-z][a-z0-9-]{0,29}$/D';
	const REF_RE  = '#^([A-Za-z0-9-]{1,39})/([A-Za-z0-9._-]{1,100}):([a-z0-9][a-z0-9.-]{0,99})$#D';
	const CODE_RE = '#^[A-Za-z0-9-]{1,39}/[A-Za-z0-9._-]{1,100}:[\w./-]{1,300}$#D';
	const RULE_RE = '/^[A-Z]{1,3}\d{1,3}$/D';
	const TONES   = array( 'ok', 'warn', 'bad', 'info', 'mute' );
	const STATUS_TONE = array( 'VERIFIED' => 'ok', 'BUILT' => 'ok', 'SPEC' => 'info', 'CODE' => 'info', 'PLAN' => 'mute', 'UNKNOWN' => 'mute' );
	const GUIDE   = 'https://github.com/hoanganh8389/open-ba/blob/main/docs/OPEN-BA-PAGE-v1.md';

	const TEXT = array(
		'title'      => array( 'vi' => 'Open BA · Thư viện phân tích nghiệp vụ', 'en' => 'Open BA · Business analysis library' ),
		'lead'       => array( 'vi' => 'Mỗi trang nghiệp vụ dựng từ Silk đã công khai và nguồn trang trong repo open-ba: luồng, sổ sách, màn theo vai và tiến độ suy từ bằng chứng.', 'en' => 'Each business page is built from published Silks and a page source in the open-ba repo: flow, ledgers, screens by role and progress derived from evidence.' ),
		'count'      => array( 'vi' => '%1$d miền, %2$d chủ đề, %3$d trang.', 'en' => '%1$d domains, %2$d topics, %3$d pages.' ),
		'domains'    => array( 'vi' => 'Miền nghiệp vụ', 'en' => 'Business domains' ),
		'topics_n'   => array( 'vi' => '%d chủ đề', 'en' => '%d topics' ),
		'has_n'      => array( 'vi' => '%d có trang', 'en' => '%d with a page' ),
		'none'       => array( 'vi' => 'chưa có trang', 'en' => 'no page yet' ),
		'col_topic'  => array( 'vi' => 'Chủ đề', 'en' => 'Topic' ),
		'col_page'   => array( 'vi' => 'Trang nghiệp vụ', 'en' => 'Business page' ),
		'col_silk'   => array( 'vi' => 'Silk liên quan', 'en' => 'Related Silks' ),
		'has_page'   => array( 'vi' => 'Có trang', 'en' => 'Page' ),
		'has_silk'   => array( 'vi' => 'Chắt từ Silk', 'en' => 'From Silk' ), // [2026-12-25 10:28 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES chắt từ Silk
		'distilled'  => array( 'vi' => 'Trang chắt tự động từ Silk', 'en' => 'Distilled from Silk' ),
		'h_silkc'    => array( 'vi' => 'Nội dung từ Silk', 'en' => 'From the Silks' ),
		'silkc_none' => array( 'vi' => 'Chưa Silk nào của chủ đề này được công bố kèm đồng ý, nên trang chỉ có tên, vai và trạng thái.', 'en' => 'No Silk of this topic is published with consent yet, so the page shows names, roles and status only.' ),
		'silkc_src'  => array( 'vi' => 'Quy tắc, luồng, ví dụ và giới hạn lấy nguyên từ bản Silk có ký mà trang này đã đồng bộ.', 'en' => 'Rules, flow, example and limits come unchanged from the signed Silk this site has synced.' ),
		'no_page'    => array( 'vi' => 'Chưa có trang', 'en' => 'No page yet' ),
		'silk_n'     => array( 'vi' => '%1$d (%2$d công khai)', 'en' => '%1$d (%2$d public)' ),
		'sample'     => array( 'vi' => 'Số liệu minh hoạ', 'en' => 'Sample data' ),
		'h_silks'    => array( 'vi' => 'Silk làm nền', 'en' => 'Silks underneath' ),
		'public'     => array( 'vi' => 'Công khai', 'en' => 'Public' ),
		'private'    => array( 'vi' => 'Chưa công khai', 'en' => 'Not public' ),
		'stale'      => array( 'vi' => 'Bản thư viện %1$s cũ hơn nguồn %2$s', 'en' => 'Library copy %1$s is older than source %2$s' ),
		'why_priv'   => array( 'vi' => 'Silk chưa công khai: người được ghi công chưa đồng ý đưa nội dung ra thư viện chung. Trang chỉ hiện tên, repo và vai; mã quy tắc vẫn hiện để tra. Khi Silk được đồng ý công bố, lần dựng kế tiếp tự đưa nội dung lên.', 'en' => 'Not public: the credited contributors have not agreed to publish this Silk\'s content. The page shows only its name, repo and role; rule codes stay visible. Once they agree, the next build adds the content.' ),
		'h_flow'     => array( 'vi' => 'Luồng nghiệp vụ', 'en' => 'Business flow' ),
		'rule_priv'  => array( 'vi' => 'chưa công khai', 'en' => 'not public' ),
		'rule_none'  => array( 'vi' => 'chữ quy tắc chưa có trong thư viện đang dùng', 'en' => 'rule text not in the active library' ),
		'h_ledgers'  => array( 'vi' => 'Sổ sách', 'en' => 'Ledgers' ),
		'col_case'   => array( 'vi' => 'Trường hợp', 'en' => 'Case' ),
		'col_docs'   => array( 'vi' => 'Chứng từ', 'en' => 'Documents' ),
		'col_entry'  => array( 'vi' => 'Ghi sổ', 'en' => 'Entry' ),
		'col_basis'  => array( 'vi' => 'Căn cứ', 'en' => 'Basis' ),
		'h_screens'  => array( 'vi' => 'Màn theo vai', 'en' => 'Screens by role' ),
		'h_progress' => array( 'vi' => 'Tiến độ', 'en' => 'Progress' ),
		'col_item'   => array( 'vi' => 'Hạng mục', 'en' => 'Item' ),
		'col_detail' => array( 'vi' => 'Nội dung', 'en' => 'Detail' ),
		'col_status' => array( 'vi' => 'Trạng thái', 'en' => 'Status' ),
		'col_evid'   => array( 'vi' => 'Bằng chứng', 'en' => 'Evidence' ),
		'ev_plan'    => array( 'vi' => 'Kế hoạch', 'en' => 'Plan' ),
		'prog_note'  => array( 'vi' => 'Trạng thái suy từ bằng chứng khi dựng trang, không ai gõ tay.', 'en' => 'Status is derived from evidence when the page is built; nobody types it.' ),
		'h_next'     => array( 'vi' => 'Việc kế tiếp', 'en' => 'Next' ),
		'foot_data'  => array( 'vi' => 'Số liệu, tên đơn vị và số phiếu trên trang là mẫu. Màn "có trên phần mềm" chỉ khi Silk chứng minh.', 'en' => 'Figures, unit names and document numbers on this page are samples. A screen is marked as in the software only when a Silk proves it.' ),
		'foot_src'   => array( 'vi' => 'Nguồn', 'en' => 'Sources' ),
		'foot_built' => array( 'vi' => 'Dựng từ', 'en' => 'Built from' ),
		'foot_lib'   => array( 'vi' => 'Thế hệ thư viện %1$d @ %2$s, %3$s', 'en' => 'Library generation %1$d @ %2$s, %3$s' ),
		'foot_index' => array( 'vi' => 'Trạng thái suy từ bằng chứng, không gõ tay', 'en' => 'Status derived from evidence, not typed' ),
		'contribute' => array( 'vi' => 'Cách viết một trang', 'en' => 'How to write a page' ),
		'missing'    => array( 'vi' => 'Chưa có trang nghiệp vụ', 'en' => 'No business page yet' ),
		'missing_p'  => array( 'vi' => 'Chủ đề này đã có trong bản đồ nghiệp vụ nhưng chưa ai viết nguồn trang. Trang không bịa luồng hay trạng thái khi chưa có nguồn.', 'en' => 'This topic is on the business map, but nobody has written its page source yet. The page does not invent a flow or a status without a source.' ),
		'broken'     => array( 'vi' => 'Trang chưa đọc được', 'en' => 'Page could not be read' ),
		'broken_p'   => array( 'vi' => 'Thế hệ thư viện đang dùng có tệp trang này nhưng tệp không đúng khuôn open_ba_page@1, nên không hiện gì.', 'en' => 'The active library generation lists this page, but its file does not match open_ba_page@1, so nothing is shown.' ),
		'en_note'    => array( 'vi' => '', 'en' => 'The page content is written in Vietnamese; an English source is not available yet. Labels are in English.' ),
		'no_data'    => array( 'vi' => 'Chưa có dữ liệu Open BA: thế hệ thư viện đang dùng không có library/_ba/. Plugin đọc open-ba từ bản 0.22.0.', 'en' => 'No Open BA data yet: the active library generation has no library/_ba/. The plugin reads open-ba from version 0.22.0.' ),
	);

	public static function t( $k, $l ) { return isset( self::TEXT[ $k ][ $l ] ) ? self::TEXT[ $k ][ $l ] : $k; }
	public static function e( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ); }
	public static function path( $domain, $slug ) { return '/open-ba/' . $domain . '/' . $slug . '/'; }
	public static function file_of( $topic ) { return 'library/_ba/' . $topic . '.json'; }

	// ── kiểm khuôn ───────────────────────────────────────────────────────────────────────────────
	private static function str( $v, $max = 2000 ) {
		return is_string( $v ) && '' !== $v && strlen( $v ) <= $max * 4 && ! preg_match( '/[\x00-\x1f\x7f<>]/', $v ) && preg_match( '//u', $v );
	}
	private static function arr( $v, $max, $min = 0 ) { return is_array( $v ) && count( $v ) <= $max && count( $v ) >= $min && ( array() === $v || array_keys( $v ) === range( 0, count( $v ) - 1 ) ); }
	/** Khoá của $o đúng bằng $need cộng một phần của $opt. */
	private static function keys( $o, $need, $opt = array() ) {
		if ( ! is_array( $o ) || ( $o && array_keys( $o ) === range( 0, count( $o ) - 1 ) ) ) return false;
		foreach ( $need as $k ) if ( ! array_key_exists( $k, $o ) ) return false;
		foreach ( array_keys( $o ) as $k ) if ( ! in_array( $k, $need, true ) && ! in_array( $k, $opt, true ) ) return false;
		return true;
	}
	private static function re( $re, $v ) { return is_string( $v ) && 1 === preg_match( $re, $v ); }
	private static function url( $v ) { return self::re( '#^https://github\.com/[\w.-]+/[\w.-]+/(blob|tree)/[0-9a-f]{40}/[\w./-]+$#D', $v ) && false === strpos( $v, '..' ); }
	private static function vien( $v, $max = 200 ) { return self::keys( $v, array( 'vi', 'en' ) ) && self::str( $v['vi'], $max ) && self::str( $v['en'], $max ); }
	private static function texts( $v, $max, $len ) { if ( ! self::arr( $v, $max ) ) return false; foreach ( $v as $x ) if ( ! self::str( $x, $len ) ) return false; return true; }
	private static function rules_ok( $v ) {
		if ( ! self::arr( $v, 12 ) ) return false;
		foreach ( $v as $r ) if ( ! self::keys( $r, array( 'ref', 'rule', 'public' ) ) || ! self::re( self::REF_RE, $r['ref'] ) || ! self::re( self::RULE_RE, $r['rule'] ) || ! is_bool( $r['public'] ) ) return false;
		return true;
	}
	private static function cell_ok( $c ) {
		if ( is_string( $c ) ) return '' === $c || self::str( $c, 120 );
		if ( self::keys( $c, array( 'badge', 'tone' ) ) ) return self::str( $c['badge'], 60 ) && in_array( $c['tone'], self::TONES, true );
		return self::keys( $c, array( 'button' ) ) && self::str( $c['button'], 40 );
	}
	private static function block_ok( $b ) {
		if ( ! is_array( $b ) || ! isset( $b['type'] ) || ( isset( $b['title'] ) && ! self::str( $b['title'], 120 ) ) ) return false;
		switch ( $b['type'] ) {
			case 'kpi':
				if ( ! self::keys( $b, array( 'type', 'items' ), array( 'title' ) ) || ! self::arr( $b['items'], 8, 1 ) ) return false;
				foreach ( $b['items'] as $i ) if ( ! self::keys( $i, array( 'value', 'label' ), array( 'tone' ) ) || ! self::str( $i['value'], 40 ) || ! self::str( $i['label'], 120 ) || ( isset( $i['tone'] ) && ! in_array( $i['tone'], self::TONES, true ) ) ) return false;
				return true;
			case 'table':
				if ( ! self::keys( $b, array( 'type', 'columns', 'rows' ), array( 'title' ) ) || ! self::texts( $b['columns'], 10, 40 ) || ! $b['columns'] || ! self::arr( $b['rows'], 40 ) ) return false;
				foreach ( $b['rows'] as $r ) { if ( ! self::arr( $r, 10 ) || count( $r ) !== count( $b['columns'] ) ) return false; foreach ( $r as $c ) if ( ! self::cell_ok( $c ) ) return false; }
				return true;
			case 'note':  return self::keys( $b, array( 'type', 'text' ), array( 'title' ) ) && self::str( $b['text'], 600 );
			case 'steps': return self::keys( $b, array( 'type', 'items' ), array( 'title' ) ) && self::texts( $b['items'], 20, 300 ) && $b['items'];
		}
		return false;
	}

	/** Mục lục ⇒ array( 'domains' => [ {id, vi, en, topics: [ {topic, slug, vi, en, page: bool} ]} ], 'topics', 'pages' ), hoặc null. */
	public static function parse_index( $json ) {
		$d = is_string( $json ) ? json_decode( $json, true ) : null;
		if ( ! self::keys( $d, array( 'schema', 'pages', 'topics', 'domains' ) ) || 'open_ba_pages_index@1' !== $d['schema'] || ! self::arr( $d['domains'], 60, 1 ) ) return null;
		$out = array(); $seen = array(); $nt = 0; $np = 0;
		foreach ( $d['domains'] as $x ) {
			if ( ! self::keys( $x, array( 'id', 'vi', 'en', 'topics' ) ) || ! self::re( self::DOM_RE, $x['id'] ) || ! self::str( $x['vi'], 120 ) || ! self::str( $x['en'], 120 ) || ! self::arr( $x['topics'], 60 ) ) return null;
			$ts = array();
			foreach ( $x['topics'] as $t ) {
				if ( ! self::keys( $t, array( 'topic', 'vi', 'en', 'page' ) ) || ! self::str( $t['vi'], 200 ) || ! self::str( $t['en'], 200 ) ) return null;
				$p = explode( '.', (string) $t['topic'] );
				if ( 2 !== count( $p ) || $p[0] !== $x['id'] || ! self::re( self::ID_RE, $p[1] ) || isset( $seen[ $t['topic'] ] ) ) return null;
				if ( null !== $t['page'] && self::path( $p[0], $p[1] ) !== $t['page'] ) return null;
				$seen[ $t['topic'] ] = 1; $nt++; if ( null !== $t['page'] ) $np++;
				$ts[] = array( 'topic' => $t['topic'], 'slug' => $p[1], 'vi' => $t['vi'], 'en' => $t['en'], 'page' => null !== $t['page'] );
			}
			$out[] = array( 'id' => $x['id'], 'vi' => $x['vi'], 'en' => $x['en'], 'topics' => $ts );
		}
		if ( $d['topics'] !== $nt || $d['pages'] !== $np ) return null;
		return array( 'domains' => $out, 'topics' => $nt, 'pages' => $np );
	}

	/** Một trang ⇒ mảng đã kiểm, hoặc null. $topic: mã chủ đề mong đợi (tệp phải đúng chủ đề của đường dẫn). */
	public static function parse_page( $json, $topic ) {
		$p = is_string( $json ) ? json_decode( $json, true ) : null;
		$keys = array( 'schema', 'topic', 'path', 'language', 'domain', 'topic_title', 'title', 'summary', 'sample_data', 'silks', 'flow', 'ledgers', 'screens', 'progress', 'next', 'sources', 'built_from' );
		// [2026-12-25 10:28 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES chắt từ Silk — origin: thiếu = "source" (trang viết tay); "silk" = trang chắt: luồng được rỗng, nguồn là catalog/silk-map.tsv
		if ( ! self::keys( $p, $keys, array( 'origin' ) ) || ( isset( $p['origin'] ) && ! in_array( $p['origin'], array( 'source', 'silk' ), true ) ) ) return null;
		$silk = isset( $p['origin'] ) && 'silk' === $p['origin'];
		if ( 'open_ba_page@1' !== $p['schema'] || $topic !== $p['topic'] || ! in_array( $p['language'], array( 'vi', 'en' ), true ) || true !== $p['sample_data'] ) return null;
		$tp = explode( '.', $topic );
		if ( 2 !== count( $tp ) || self::path( $tp[0], $tp[1] ) !== $p['path'] ) return null;
		if ( ! self::keys( $p['domain'], array( 'id', 'vi', 'en' ) ) || $tp[0] !== $p['domain']['id'] || ! self::str( $p['domain']['vi'], 120 ) || ! self::str( $p['domain']['en'], 120 ) || ! self::vien( $p['topic_title'] ) ) return null;
		if ( ! self::str( $p['title'], 120 ) || ! self::str( $p['summary'], 400 ) || ! self::texts( $p['next'], 20, 400 ) ) return null;
		if ( ! self::arr( $p['silks'], 20, 1 ) ) return null;
		foreach ( $p['silks'] as $s ) {
			$pub = array( 'title', 'intent', 'version_published', 'url', 'consent', 'stale' );
			if ( ! is_array( $s ) || ! isset( $s['public'] ) || ! is_bool( $s['public'] ) ) return null;
			if ( ! self::keys( $s, array_merge( array( 'ref', 'repo', 'id', 'role', 'public', 'version_source' ), $s['public'] ? $pub : array() ) ) ) return null;
			if ( ! self::re( self::REF_RE, $s['ref'] ) || $s['ref'] !== $s['repo'] . ':' . $s['id'] || ! self::str( $s['role'], 200 ) || ( null !== $s['version_source'] && ! self::str( $s['version_source'], 40 ) ) ) return null;
			if ( $s['public'] ) {
				if ( ! self::str( $s['title'], 200 ) || ! self::str( $s['intent'], 1000 ) || ! self::str( $s['version_published'], 40 ) || ! self::url( $s['url'] ) || ! is_bool( $s['stale'] ) || ! self::arr( $s['consent'], 5 ) ) return null;
				foreach ( $s['consent'] as $u ) if ( ! self::url( $u ) ) return null;
			}
		}
		if ( ! self::arr( $p['flow'], 30, $silk ? 0 : 1 ) ) return null;
		foreach ( $p['flow'] as $f ) if ( ! self::keys( $f, array( 'id', 'actor', 'action', 'result', 'rules' ) ) || ! self::re( self::ID_RE, $f['id'] ) || ! self::str( $f['actor'], 80 ) || ! self::str( $f['action'], 400 ) || ! self::str( $f['result'], 400 ) || ! self::rules_ok( $f['rules'] ) ) return null;
		if ( ! self::arr( $p['ledgers'], 10 ) ) return null;
		foreach ( $p['ledgers'] as $g ) {
			if ( ! self::keys( $g, array( 'id', 'title', 'rows' ) ) || ! self::re( self::ID_RE, $g['id'] ) || ! self::str( $g['title'], 120 ) || ! self::arr( $g['rows'], 40, 1 ) ) return null;
			foreach ( $g['rows'] as $r ) if ( ! self::keys( $r, array( 'case', 'documents', 'entry', 'basis', 'basis_label', 'rules' ) ) || ! self::str( $r['case'], 300 ) || ! self::str( $r['documents'], 300 ) || ! self::str( $r['entry'], 600 ) || ! in_array( $r['basis'], array( 'silk', 'template' ), true ) || ! self::vien( $r['basis_label'], 60 ) || ! self::rules_ok( $r['rules'] ) ) return null;
		}
		if ( ! self::arr( $p['screens'], 20 ) ) return null;
		foreach ( $p['screens'] as $s ) {
			if ( ! self::keys( $s, array( 'id', 'role', 'title', 'kind', 'kind_label', 'evidence', 'blocks' ) ) || ! self::re( self::ID_RE, $s['id'] ) || ! self::str( $s['role'], 80 ) || ! self::str( $s['title'], 120 ) || ! self::vien( $s['kind_label'], 60 ) || ! self::arr( $s['blocks'], 10, 1 ) ) return null;
			if ( 'existing' === $s['kind'] ) { if ( ! self::re( self::REF_RE, $s['evidence'] ) ) return null; } elseif ( 'proposed' !== $s['kind'] || ( null !== $s['evidence'] && ! self::re( self::REF_RE, $s['evidence'] ) ) ) return null;
			foreach ( $s['blocks'] as $b ) if ( ! self::block_ok( $b ) ) return null;
		}
		if ( ! self::arr( $p['progress'], 40 ) ) return null;
		foreach ( $p['progress'] as $g ) {
			if ( ! self::keys( $g, array( 'id', 'item', 'detail', 'evidence', 'status', 'status_label', 'why' ) ) || ! self::re( self::ID_RE, $g['id'] ) || ! self::str( $g['item'], 200 ) || ! self::str( $g['detail'], 400 ) || ! isset( self::STATUS_TONE[ $g['status'] ] ) || ! self::vien( $g['status_label'], 60 ) || ! self::str( $g['why'], 300 ) ) return null;
			$e = $g['evidence'];
			$ok = ( self::keys( $e, array( 'silk' ) ) && self::re( self::REF_RE, $e['silk'] ) ) || ( self::keys( $e, array( 'code' ) ) && self::re( self::CODE_RE, $e['code'] ) && false === strpos( $e['code'], '..' ) ) || ( self::keys( $e, array( 'plan' ) ) && true === $e['plan'] );
			if ( ! $ok ) return null;
		}
		if ( ! self::arr( $p['sources'], 20 ) ) return null;
		foreach ( $p['sources'] as $s ) if ( ! self::keys( $s, array( 'label', 'url' ) ) || ! self::str( $s['label'], 200 ) || ! self::url( $s['url'] ) ) return null;
		$b = $p['built_from'];
		if ( ! self::keys( $b, array( 'page_source', 'page_source_sha256', 'snapshot_generated_at', 'publisher', 'sources' ) ) || ( $silk ? 'catalog/silk-map.tsv' !== $b['page_source'] : ! self::re( '#^trang/[a-z0-9.-]{1,100}\.json$#D', $b['page_source'] ) ) || ! self::re( '/^[0-9a-f]{64}$/D', $b['page_source_sha256'] ) || ! self::str( $b['snapshot_generated_at'], 40 ) ) return null;
		$pb = $b['publisher'];
		if ( ! self::keys( $pb, array( 'repo', 'commit', 'generation', 'signature_state' ) ) || ! self::re( '#^[A-Za-z0-9-]{1,39}/[A-Za-z0-9._-]{1,100}$#D', $pb['repo'] ) || ! self::re( '/^[0-9a-f]{40}$/D', $pb['commit'] ) || ! is_int( $pb['generation'] ) || ! self::re( '/^[A-Z_]{1,30}$/D', $pb['signature_state'] ) || ! self::arr( $b['sources'], 20 ) ) return null;
		foreach ( $b['sources'] as $s ) if ( ! self::keys( $s, array( 'repo', 'commit' ) ) || ! self::re( '#^[A-Za-z0-9-]{1,39}/[A-Za-z0-9._-]{1,100}$#D', $s['repo'] ) || ! self::re( '/^[0-9a-f]{40}$/D', $s['commit'] ) ) return null;
		$p['origin'] = $silk ? 'silk' : 'source';
		return $p;
	}

	/** Tìm chủ đề theo đường: array( miền, chủ đề ) hoặc null (mã không có trong mục lục ⇒ 404). */
	public static function find( $idx, $domain, $slug ) {
		if ( ! $idx ) return null;
		foreach ( $idx['domains'] as $d ) if ( $d['id'] === $domain ) foreach ( $d['topics'] as $t ) if ( $t['slug'] === $slug ) return array( $d, $t );
		return null;
	}

	// ── dựng HTML ────────────────────────────────────────────────────────────────────────────────
	public static function css() {
		return '<style>.bol-ba{--b-accent:#c8102e;--b-line:#e5e7eb;--b-soft:#4b5563;--b-ok:#1f7a45;--b-okbg:#e6f4ec;--b-warn:#8a5a00;--b-warnbg:#fdf3dc;--b-bad:#a3221b;--b-badbg:#fbe7e5;--b-info:#1f4f9f;--b-infobg:#e7effb;--b-mutebg:#eef0f3;color-scheme:light;color:#111;background:#fff}'
			. '.bol-ba h1{font-size:26px;margin:0 0 6px}.bol-ba h2{font-size:19px;margin:28px 0 10px;border-left:4px solid var(--b-accent);padding-left:8px}.bol-ba h3{font-size:15px;margin:14px 0 8px}.bol-ba a{color:var(--b-accent)}'
			. '.bol-ba .b-lead{color:var(--b-soft);max-width:760px}.bol-ba .b-soft{color:var(--b-soft);font-size:13px}.bol-ba .b-crumb{font-size:13px;color:var(--b-soft);margin:0 0 6px}'
			. '.bol-ba .b-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,230px),1fr));gap:12px}.bol-ba .b-card{background:#fff;border:1px solid var(--b-line);border-radius:8px;padding:12px 14px}.bol-ba .b-card h3{margin:0 0 6px}'
			. '.bol-ba .b-badge{display:inline-block;font-size:12px;padding:1px 8px;border-radius:10px;font-weight:600;white-space:nowrap}.bol-ba .t-ok{background:var(--b-okbg);color:var(--b-ok)}.bol-ba .t-warn{background:var(--b-warnbg);color:var(--b-warn)}'
			. '.bol-ba .t-bad{background:var(--b-badbg);color:var(--b-bad)}.bol-ba .t-info{background:var(--b-infobg);color:var(--b-info)}.bol-ba .t-mute{background:var(--b-mutebg);color:var(--b-soft)}'
			. '.bol-ba .b-btn{display:inline-block;font-size:12px;padding:2px 10px;border:1px solid var(--b-accent);color:var(--b-accent);border-radius:4px;background:#fff;cursor:default}'
			. '.bol-ba .b-tw{overflow-x:auto;-webkit-overflow-scrolling:touch;border:1px solid var(--b-line);border-radius:8px;margin:8px 0 14px}.bol-ba table{width:100%;border-collapse:collapse;font-size:14px;margin:0}'
			. '.bol-ba th,.bol-ba td{text-align:left;padding:7px 9px;border:0;border-bottom:1px solid var(--b-line);vertical-align:top;background:#fff;color:#111}.bol-ba thead th{background:#f3f4f6;font-size:13px}'
			. '.bol-ba ol.b-flow{counter-reset:s;list-style:none;padding:0;margin:0;display:grid;gap:8px}.bol-ba ol.b-flow>li{border:1px solid var(--b-line);border-radius:8px;padding:10px 12px 10px 44px;position:relative;margin:0}'
			. '.bol-ba ol.b-flow>li::before{counter-increment:s;content:counter(s);position:absolute;left:12px;top:10px;width:22px;height:22px;border-radius:50%;background:var(--b-accent);color:#fff;font-size:12px;text-align:center;line-height:22px}'
			. '.bol-ba .b-actor{font-weight:600}.bol-ba .b-rule{font-family:ui-monospace,Consolas,monospace;font-size:12px;color:var(--b-soft)}.bol-ba details.b-rule{display:inline-block;margin:2px 6px 0 0}.bol-ba details.b-rule[open]{display:block}.bol-ba details.b-rule summary{cursor:pointer;color:var(--b-accent)}.bol-ba details.b-rule p{font-family:inherit;font-size:13px;color:#111;margin:4px 0}'
			. '.bol-ba .b-silk{display:flex;gap:10px;align-items:flex-start;padding:10px 0;border-bottom:1px solid var(--b-line)}.bol-ba .b-silk:last-child{border-bottom:0}'
			. '.bol-ba .b-screen{border:1px solid var(--b-line);border-radius:8px;padding:12px 14px;margin:0 0 14px}.bol-ba .b-shead{display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 10px}'
			. '.bol-ba .b-kpis{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,170px),1fr));gap:8px;margin:0 0 10px}.bol-ba .b-kpi{border:1px solid var(--b-line);border-radius:6px;padding:8px 10px}.bol-ba .b-kpi b{font-size:18px;display:block}'
			. '.bol-ba .b-kpi.t-warn,.bol-ba .b-kpi.t-bad,.bol-ba .b-kpi.t-info,.bol-ba .b-kpi.t-ok{background:#fff;color:#111;border-left-width:4px}.bol-ba .b-kpi.t-warn{border-left-color:var(--b-warn)}.bol-ba .b-kpi.t-bad{border-left-color:var(--b-bad)}.bol-ba .b-kpi.t-info{border-left-color:var(--b-info)}.bol-ba .b-kpi.t-ok{border-left-color:var(--b-ok)}'
			. '.bol-ba .b-note{font-size:13px;color:var(--b-soft);background:#f8f9fb;border-left:3px solid var(--b-line);padding:6px 10px;margin:6px 0}.bol-ba .b-empty{text-align:center;padding:32px 16px;border:1px dashed var(--b-line);border-radius:8px}'
			. '.bol-ba .b-foot{font-size:13px;color:var(--b-soft);border-top:1px solid var(--b-line);margin-top:28px;padding-top:12px}.wp-prose:has(.bol-ba),.entry-content:has(.bol-ba){max-width:none}'
			// [2026-12-25 09:39 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES bố cục — mọi bảng chủ đề cùng bề rộng cột (table-layout fixed), chủ đề có trang nổi bật, chủ đề chưa có trang chữ thường; bảng sổ có cột cố định
			. '.bol-ba table.b-topics,.bol-ba table.b-ledger{table-layout:fixed}.bol-ba .b-topics .c1{width:62%}.bol-ba .b-topics .c2{width:20%}.bol-ba .b-topics .c3{width:18%}.bol-ba .b-topics td{vertical-align:middle}'
			. '.bol-ba .b-topics tr.b-none a{font-weight:400;color:#111;text-decoration:none}.bol-ba .b-topics tr.b-none a:hover{color:var(--b-accent);text-decoration:underline}.bol-ba .b-topics tr.b-has a{font-weight:600;color:var(--b-accent)}.bol-ba .b-topics tr.b-has td{background:#fffafa}'
			. '.bol-ba table.b-rules{table-layout:fixed}.bol-ba .b-rules th:first-child,.bol-ba .b-rules td:first-child{width:64px}.bol-ba .b-silkc h3{margin:14px 0 6px;font-size:14px}.bol-ba .b-silkc p,.bol-ba .b-silkc ol li{font-size:15px;line-height:1.6;margin:2px 0 6px}.bol-ba .b-ledger .c1{width:20%}.bol-ba .b-ledger .c2{width:22%}.bol-ba .b-ledger .c3{width:44%}.bol-ba .b-ledger .c4{width:14%}.bol-ba .b-ledger td{word-break:normal;overflow-wrap:anywhere}'
			. '@media(max-width:640px){.bol-ba table.b-topics,.bol-ba table.b-ledger{table-layout:auto}.bol-ba .b-topics col,.bol-ba .b-ledger col{width:auto}.bol-ba .b-topics th:nth-child(3),.bol-ba .b-topics td:nth-child(3){display:none}}</style>';
	}

	private static function badge( $text, $tone ) { return '<span class="b-badge t-' . self::e( in_array( $tone, self::TONES, true ) ? $tone : 'mute' ) . '">' . self::e( $text ) . '</span>'; }
	private static function a( $href, $text ) { return '<a href="' . self::e( $href ) . '">' . self::e( $text ) . '</a>'; }
	private static function ext( $href, $text ) { return '<a href="' . self::e( $href ) . '" rel="noopener">' . self::e( $text ) . '</a>'; }
	private static function wrap( $l, $inner ) { return self::css() . '<div class="bol bol-ba' . ( 'en' === $l ? ' no_translate' : '' ) . '" lang="' . self::e( $l ) . '">' . $inner . '</div>'; }
	private static function short( $id ) { $p = strpos( $id, '.' ); return false === $p ? $id : substr( $id, $p + 1 ); }
	private static function vi_block( $l ) { return 'en' === $l ? ' lang="vi"' : ''; }

	/**
	 * Trang /open-ba/. $stats: [ topic => array( silks, public ) ] cho chủ đề có trang đọc được; $url( $domain, $slug ) ⇒ đường trang;
	 * $gen: array( generation, sha, repo ) của thế hệ đang dùng, hoặc null.
	 */
	public static function render_landing( $idx, $stats, $l, $url, $gen ) {
		if ( ! $idx ) return self::wrap( $l, '<h1>' . self::e( self::t( 'title', $l ) ) . '</h1><p class="b-empty">' . self::e( self::t( 'no_data', $l ) ) . '</p>' );
		$h = '<h1>' . self::e( self::t( 'title', $l ) ) . '</h1><p class="b-lead">' . self::e( self::t( 'lead', $l ) ) . ' ' . self::e( sprintf( self::t( 'count', $l ), count( $idx['domains'] ), $idx['topics'], $idx['pages'] ) ) . '</p>';
		$h .= '<h2>' . self::e( self::t( 'domains', $l ) ) . '</h2><div class="b-grid">';
		// miền có trang lên trước; cùng số trang giữ thứ tự của mục lục (usort của PHP 7.4 không ổn định ⇒ so thêm vị trí)
		$doms = array(); foreach ( $idx['domains'] as $i => $d ) $doms[] = array( count( array_filter( $d['topics'], function ( $t ) { return $t['page']; } ) ), $i, $d );
		usort( $doms, function ( $a, $b ) { return $b[0] - $a[0] ?: $a[1] - $b[1]; } );
		$doms = array_map( function ( $x ) { return $x[2]; }, $doms );
		foreach ( $doms as $d ) {
			$n = count( array_filter( $d['topics'], function ( $t ) { return $t['page']; } ) );
			$h .= '<div class="b-card"><h3>' . self::a( '#ba-' . $d['id'], $d[ $l ] ) . '</h3><div class="b-soft">' . self::e( sprintf( self::t( 'topics_n', $l ), count( $d['topics'] ) ) ) . ' · '
				. ( $n ? self::badge( sprintf( self::t( 'has_n', $l ), $n ), 'ok' ) : self::badge( self::t( 'none', $l ), 'mute' ) ) . '</div></div>';
		}
		$h .= '</div>';
		foreach ( $doms as $d ) {
			$h .= '<h2 id="ba-' . self::e( $d['id'] ) . '">' . self::e( $d[ $l ] ) . '</h2><div class="b-tw"><table class="b-topics"><colgroup><col class="c1"><col class="c2"><col class="c3"></colgroup><thead><tr><th scope="col">' . self::e( self::t( 'col_topic', $l ) ) . '</th><th scope="col">' . self::e( self::t( 'col_page', $l ) ) . '</th><th scope="col">' . self::e( self::t( 'col_silk', $l ) ) . '</th></tr></thead><tbody>';
			foreach ( $d['topics'] as $t ) {
				$s = isset( $stats[ $t['topic'] ] ) ? $stats[ $t['topic'] ] : null;
				$h .= '<tr class="' . ( $t['page'] ? 'b-has' : 'b-none' ) . '"><td>' . self::a( $url( $d['id'], $t['slug'] ), $t[ $l ] ) . '</td><td>' . ( $t['page'] ? ( $s && 'silk' === $s[2] ? self::badge( self::t( 'has_silk', $l ), 'info' ) : self::badge( self::t( 'has_page', $l ), 'ok' ) ) : '<span class="b-soft">' . self::e( self::t( 'no_page', $l ) ) . '</span>' ) . '</td><td>'
					. ( $s ? self::e( sprintf( self::t( 'silk_n', $l ), $s[0], $s[1] ) ) : '—' ) . '</td></tr>';
			}
			$h .= '</tbody></table></div>';
		}
		$h .= '<div class="b-foot">' . ( $gen ? self::e( sprintf( self::t( 'foot_lib', $l ), $gen[0], substr( $gen[1], 0, 8 ), $gen[2] ) ) . ' · ' : '' ) . self::e( self::t( 'foot_index', $l ) ) . ' · ' . self::ext( self::GUIDE, self::t( 'contribute', $l ) ) . '</div>';
		return self::wrap( $l, $h );
	}

	/** [2026-12-30 06:14 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-SEO — mô tả một chủ đề: lấy mục đích của Silk đã công khai; trang viết tay giữ summary. Không bao giờ dùng Silk chưa công khai. */
	public static function meta_desc( $p, $d, $t, $l ) {
		if ( ! $p ) return $t[ $l ] . ' — ' . $d[ $l ] . '. ' . self::t( 'lead', $l );
		$s = $p['summary'];
		if ( 'silk' === $p['origin'] ) foreach ( $p['silks'] as $x ) if ( $x['public'] ) { $s = $p['title'] . ': ' . $x['intent']; break; }
		$s = trim( preg_replace( '/\s+/u', ' ', $s ) );
		return mb_strlen( $s ) > 158 ? rtrim( preg_replace( '/\s+\S*$/u', '', mb_substr( $s, 0, 157 ) ), ' ,;:.' ) . '…' : $s;
	}
	/** JSON-LD: breadcrumb Open BA › chủ đề, và TechArticle khi trang có nội dung. */
	public static function schema( $p, $t, $l, $home, $url, $desc ) {
		$name = $p ? $p['title'] : $t[ $l ];
		$g = array( array( '@type' => 'BreadcrumbList', 'itemListElement' => array( array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Open BA', 'item' => $home ), array( '@type' => 'ListItem', 'position' => 2, 'name' => $name, 'item' => $url ) ) ) );
		if ( $p ) $g[] = array( '@type' => 'TechArticle', 'headline' => $name, 'description' => $desc, 'url' => $url, 'inLanguage' => $p['language'], 'dateModified' => substr( $p['built_from']['snapshot_generated_at'], 0, 10 ), 'publisher' => array( '@type' => 'Organization', 'name' => 'BizCity' ) );
		return array( '@context' => 'https://schema.org', '@graph' => $g );
	}

	private static function crumb( $l, $home, $d, $t ) { return '<p class="b-crumb">' . self::a( $home, 'Open BA' ) . ' › ' . self::e( $d[ $l ] ) . ' › ' . self::e( $t[ $l ] ) . '</p>'; }

	/** Chủ đề có trong mục lục nhưng chưa có trang (hoặc tệp sai khuôn khi $broken). Trả 200: chủ đề có thật. */
	public static function render_missing( $d, $t, $l, $home, $broken = false ) {
		$h = self::crumb( $l, $home, $d, $t ) . '<h1>' . self::e( $t[ $l ] ) . '</h1><div class="b-empty"><p>' . self::badge( self::t( $broken ? 'broken' : 'missing', $l ), $broken ? 'warn' : 'mute' ) . '</p><p>' . self::e( self::t( $broken ? 'broken_p' : 'missing_p', $l ) ) . '</p>'
			. '<p>' . self::ext( self::GUIDE, self::t( 'contribute', $l ) ) . ' · <code>trang/' . self::e( $t['topic'] ) . '.json</code></p></div>';
		return self::wrap( $l, $h );
	}

	/** Chữ quy tắc của Silk công khai, từ bản Silk có ký đã đồng bộ. $silk_items: danh sách của TOL_Silk. */
	private static function rule_text( $silk_items, $ref, $rule ) {
		if ( ! preg_match( self::REF_RE, $ref, $m ) ) return null;
		foreach ( $silk_items as $it ) {
			if ( $it['owner'] !== $m[1] || $it['repo'] !== $m[2] || $it['id'] !== $m[3] || empty( $it['content']['rules'] ) ) continue;
			foreach ( $it['content']['rules'] as $r ) if ( $r['id'] === $rule ) return $r['text'];
		}
		return null;
	}
	private static function rules( $rules, $l, $silk_items ) {
		$h = '';
		foreach ( $rules as $r ) {
			$code = self::short( substr( $r['ref'], strpos( $r['ref'], ':' ) + 1 ) ) . '#' . $r['rule'];
			if ( ! $r['public'] ) { $h .= ' <span class="b-rule">' . self::e( $code . ' (' . self::t( 'rule_priv', $l ) . ')' ) . '</span>'; continue; }
			$txt = self::rule_text( $silk_items, $r['ref'], $r['rule'] );
			$h .= ' <details class="b-rule"><summary>' . self::e( $code ) . '</summary><p' . self::vi_block( $l ) . '>' . self::e( null === $txt ? self::t( 'rule_none', $l ) : $txt ) . '</p></details>';
		}
		return $h;
	}
	private static function cell( $c ) {
		if ( is_string( $c ) ) return self::e( $c );
		if ( isset( $c['badge'] ) ) return self::badge( $c['badge'], $c['tone'] );
		return '<span class="b-btn">' . self::e( $c['button'] ) . '</span>';
	}
	private static function block( $b ) {
		$h = isset( $b['title'] ) ? '<h3>' . self::e( $b['title'] ) . '</h3>' : '';
		if ( 'kpi' === $b['type'] ) {
			$h .= '<div class="b-kpis">';
			foreach ( $b['items'] as $i ) $h .= '<div class="b-kpi' . ( isset( $i['tone'] ) ? ' t-' . self::e( $i['tone'] ) : '' ) . '"><b>' . self::e( $i['value'] ) . '</b>' . self::e( $i['label'] ) . '</div>';
			return $h . '</div>';
		}
		if ( 'table' === $b['type'] ) {
			$h .= '<div class="b-tw"><table><thead><tr>';
			foreach ( $b['columns'] as $c ) $h .= '<th scope="col">' . self::e( $c ) . '</th>';
			$h .= '</tr></thead><tbody>';
			foreach ( $b['rows'] as $r ) { $h .= '<tr>'; foreach ( $r as $c ) $h .= '<td>' . self::cell( $c ) . '</td>'; $h .= '</tr>'; }
			return $h . '</tbody></table></div>';
		}
		if ( 'note' === $b['type'] ) return $h . '<p class="b-note">' . self::e( $b['text'] ) . '</p>';
		$h .= '<ol>'; foreach ( $b['items'] as $i ) $h .= '<li>' . self::e( $i ) . '</li>'; return $h . '</ol>';
	}

	/** [2026-12-25 10:28 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES chắt từ Silk — trang chắt: nội dung của từng Silk công khai, đọc từ bản Silk có ký đã đồng bộ (không từ mô hình trang). */
	private static function silk_content( $p, $l, $silk_items ) {
		$vb = self::vi_block( $l ); $h = '<h2>' . self::e( self::t( 'h_silkc', $l ) ) . '</h2>'; $any = false;
		foreach ( $p['silks'] as $s ) {
			if ( ! $s['public'] || ! preg_match( self::REF_RE, $s['ref'], $m ) ) continue;
			$it = null; foreach ( $silk_items as $x ) if ( $x['owner'] === $m[1] && $x['repo'] === $m[2] && $x['id'] === $m[3] ) $it = $x;
			$any = true;
			$h .= '<div class="b-screen b-silkc"><div class="b-shead"><div' . $vb . '><b>' . self::e( $s['title'] ) . '</b> <span class="b-soft">· ' . self::e( $s['id'] ) . ' · ' . self::e( $s['version_published'] ) . '</span></div></div>';
			if ( ! $it || empty( $it['content'] ) ) { $h .= '<p class="b-note">' . self::e( TOL_Silk::t( 'card_only', $l ) ) . '</p></div>'; continue; }
			$c = $it['content'];
			if ( $c['flow'] ) { $h .= '<h3>' . self::e( TOL_Silk::t( 'flow', $l ) ) . '</h3><ol' . $vb . '>'; foreach ( $c['flow'] as $f ) $h .= '<li>' . self::e( $f['text'] ) . ( $f['rules'] ? ' <span class="b-rule">' . self::e( implode( ', ', $f['rules'] ) ) . '</span>' : '' ) . '</li>'; $h .= '</ol>'; }
			if ( $c['rules'] ) {
				$h .= '<h3>' . self::e( TOL_Silk::t( 'rules', $l ) ) . '</h3><div class="b-tw"><table class="b-rules"><thead><tr><th scope="col">ID</th><th scope="col">' . self::e( TOL_Silk::t( 'rule', $l ) ) . '</th></tr></thead><tbody>';
				foreach ( $c['rules'] as $r ) $h .= '<tr><td><code>' . self::e( $r['id'] ) . '</code></td><td' . $vb . '>' . self::e( $r['text'] ) . '</td></tr>';
				$h .= '</tbody></table></div>';
			}
			if ( $c['example'] ) {
				$h .= '<h3>' . self::e( TOL_Silk::t( 'example', $l ) ) . '</h3><p class="b-soft">' . self::e( TOL_Silk::t( 'example_note', $l ) ) . '</p><div class="b-tw"><table><thead><tr>'; foreach ( $c['example']['columns'] as $col ) $h .= '<th scope="col">' . self::e( $col ) . '</th>';
				$h .= '</tr></thead><tbody>'; foreach ( $c['example']['rows'] as $row ) { $h .= '<tr' . $vb . '>'; foreach ( $row as $v ) $h .= '<td>' . self::e( $v ) . '</td>'; $h .= '</tr>'; } $h .= '</tbody></table></div>';
			}
			foreach ( array_merge( $c['warnings'] ? array( array( 'key' => 'warnings', 'text' => $c['warnings'] ) ) : array(), TOL_Silk::shown( $c['sections'] ) ) as $sec ) {
				$h .= '<h3>' . self::e( TOL_Silk::t( $sec['key'], $l ) ) . '</h3>'; foreach ( $sec['text'] as $t ) $h .= '<p' . $vb . '>' . self::e( $t ) . '</p>';
			}
			$h .= '</div>';
		}
		return $h . '<p class="b-soft">' . self::e( self::t( $any ? 'silkc_src' : 'silkc_none', $l ) ) . '</p>';
	}

	/**
	 * Một trang nghiệp vụ. $silk_items: Silk đã đồng bộ (chữ quy tắc, link trang Silk); $silk_url( item ) ⇒ đường trang Silk trên site, hoặc null;
	 * $home: đường /open-ba/; $other: array( ngôn ngữ, đường ) của bản kia; $gen: array( generation, sha, repo ) hoặc null.
	 */
	public static function render_page( $p, $d, $t, $l, $home, $silk_items, $silk_url, $other, $gen ) {
		$vb = self::vi_block( $l );
		$h = self::crumb( $l, $home, $d, $t ) . '<h1' . $vb . '>' . self::e( $p['title'] ) . '</h1><p>' . ( 'silk' === $p['origin'] ? self::badge( self::t( 'distilled', $l ), 'info' ) : self::badge( self::t( 'sample', $l ), 'warn' ) ) . '</p>'
			. ( 'en' === $l && 'vi' === $p['language'] ? '<p class="b-note">' . self::e( self::t( 'en_note', $l ) ) . '</p>' : '' )
			. '<p class="b-lead"' . $vb . '>' . self::e( $p['summary'] ) . '</p>';

		$h .= '<h2>' . self::e( self::t( 'h_silks', $l ) ) . '</h2><div class="b-card">'; $priv = false;
		foreach ( $p['silks'] as $s ) {
			$repo = substr( $s['repo'], strpos( $s['repo'], '/' ) + 1 );
			if ( $s['public'] ) {
				preg_match( self::REF_RE, $s['ref'], $m ); $it = null;
				foreach ( $silk_items as $x ) if ( $x['owner'] === $m[1] && $x['repo'] === $m[2] && $x['id'] === $m[3] ) $it = $x;
				$href = $it && $silk_url ? call_user_func( $silk_url, $it ) : $s['url'];
				$h .= '<div class="b-silk">' . self::badge( self::t( 'public', $l ), 'ok' ) . '<div><b>' . self::a( $href, $s['id'] ) . '</b> · ' . self::e( $s['version_published'] ) . ' · ' . self::e( $repo )
					. ( $s['stale'] ? ' ' . self::badge( sprintf( self::t( 'stale', $l ), $s['version_published'], (string) $s['version_source'] ), 'warn' ) : '' )
					. '<br><span class="b-soft"' . $vb . '>' . self::e( $s['role'] ) . '</span><br><span class="b-soft"' . $vb . '>' . self::e( $s['intent'] ) . '</span></div></div>';
			} else {
				$priv = true;
				$h .= '<div class="b-silk">' . self::badge( self::t( 'private', $l ), 'mute' ) . '<div><b>' . self::e( $s['id'] ) . '</b> · ' . self::e( $repo ) . '<br><span class="b-soft"' . $vb . '>' . self::e( $s['role'] ) . '</span></div></div>';
			}
		}
		$h .= '</div>' . ( $priv ? '<p class="b-note">' . self::e( self::t( 'why_priv', $l ) ) . '</p>' : '' );

		if ( $p['flow'] ) {
			$h .= '<h2>' . self::e( self::t( 'h_flow', $l ) ) . '</h2><ol class="b-flow">';
			foreach ( $p['flow'] as $f ) $h .= '<li' . $vb . '><span class="b-actor">' . self::e( $f['actor'] ) . '</span>: ' . self::e( $f['action'] ) . '<br>→ ' . self::e( $f['result'] ) . self::rules( $f['rules'], $l, $silk_items ) . '</li>';
			$h .= '</ol>';
		}
		if ( 'silk' === $p['origin'] ) $h .= self::silk_content( $p, $l, $silk_items ); // [2026-12-25 10:28 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES chắt từ Silk

		if ( $p['ledgers'] ) {
			$h .= '<h2>' . self::e( self::t( 'h_ledgers', $l ) ) . '</h2>';
			foreach ( $p['ledgers'] as $g ) {
				$h .= '<h3' . $vb . '>' . self::e( $g['title'] ) . '</h3><div class="b-tw"><table class="b-ledger"><colgroup><col class="c1"><col class="c2"><col class="c3"><col class="c4"></colgroup><thead><tr>';
				foreach ( array( 'col_case', 'col_docs', 'col_entry', 'col_basis' ) as $c ) $h .= '<th scope="col">' . self::e( self::t( $c, $l ) ) . '</th>';
				$h .= '</tr></thead><tbody>';
				foreach ( $g['rows'] as $r ) $h .= '<tr' . $vb . '><td>' . self::e( $r['case'] ) . '</td><td>' . self::e( $r['documents'] ) . '</td><td>' . self::e( $r['entry'] ) . self::rules( $r['rules'], $l, $silk_items ) . '</td><td>' . self::badge( $r['basis_label'][ $l ], 'silk' === $r['basis'] ? 'info' : 'mute' ) . '</td></tr>';
				$h .= '</tbody></table></div>';
			}
		}

		if ( $p['screens'] ) {
			$h .= '<h2>' . self::e( self::t( 'h_screens', $l ) ) . '</h2>';
			foreach ( $p['screens'] as $s ) {
				$h .= '<div class="b-screen"><div class="b-shead"><div' . $vb . '><b>' . self::e( $s['title'] ) . '</b> <span class="b-soft">· ' . self::e( $s['role'] ) . '</span></div>' . self::badge( $s['kind_label'][ $l ], 'existing' === $s['kind'] ? 'ok' : 'warn' ) . '</div><div' . $vb . '>';
				foreach ( $s['blocks'] as $b ) $h .= self::block( $b );
				$h .= '</div></div>';
			}
		}

		if ( $p['progress'] ) {
			$h .= '<h2>' . self::e( self::t( 'h_progress', $l ) ) . '</h2><div class="b-tw"><table><thead><tr>';
			foreach ( array( 'col_item', 'col_detail', 'col_status', 'col_evid' ) as $c ) $h .= '<th scope="col">' . self::e( self::t( $c, $l ) ) . '</th>';
			$h .= '</tr></thead><tbody>';
			foreach ( $p['progress'] as $g ) {
				$e = $g['evidence'];
				if ( isset( $e['silk'] ) ) { $id = substr( $e['silk'], strpos( $e['silk'], ':' ) + 1 ); $ev = 'Silk ' . self::short( $id ); }
				elseif ( isset( $e['code'] ) ) { $x = explode( ':', $e['code'], 2 ); $ev = substr( $x[0], strpos( $x[0], '/' ) + 1 ) . ' · ' . basename( $x[1] ); }
				else $ev = '—';
				$h .= '<tr><td' . $vb . '>' . self::e( $g['item'] ) . '</td><td' . $vb . '>' . self::e( $g['detail'] ) . '</td><td>' . self::badge( $g['status_label'][ $l ], self::STATUS_TONE[ $g['status'] ] ) . '<br><span class="b-soft"' . $vb . '>' . self::e( $g['why'] ) . '</span></td><td>' . self::e( $ev ) . '</td></tr>';
			}
			$h .= '</tbody></table></div><p class="b-soft">' . self::e( self::t( 'prog_note', $l ) ) . '</p>';
		}

		if ( $p['next'] ) {
			$h .= '<h2>' . self::e( self::t( 'h_next', $l ) ) . '</h2><ul' . $vb . '>';
			foreach ( $p['next'] as $n ) $h .= '<li>' . self::e( $n ) . '</li>';
			$h .= '</ul>';
		}

		$src = array(); foreach ( $p['sources'] as $s ) $src[] = self::ext( $s['url'], $s['label'] );
		$h .= '<div class="b-foot">' . self::e( self::t( 'foot_data', $l ) ) . '<br>'
			. ( $src ? self::e( self::t( 'foot_src', $l ) ) . ': ' . implode( ' · ', $src ) . '<br>' : '' )
			. self::e( self::t( 'foot_built', $l ) ) . ' <code>' . self::e( $p['built_from']['page_source'] ) . '</code> · open_ba_page@1'
			. ( $gen ? ' · ' . self::e( sprintf( self::t( 'foot_lib', $l ), $gen[0], substr( $gen[1], 0, 8 ), $gen[2] ) ) : '' )
			. ( $other ? ' · <a href="' . self::e( $other[1] ) . '" hreflang="' . self::e( $other[0] ) . '" lang="' . self::e( $other[0] ) . '">' . ( 'en' === $other[0] ? 'English' : 'Tiếng Việt' ) . '</a>' : '' ) . '</div>';
		return self::wrap( $l, $h );
	}
}
