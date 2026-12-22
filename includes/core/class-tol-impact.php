<?php
/**
 * [2026-12-12 02:43 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — tác động đo được và ma trận năng lực (bizcity-platform PHASE-005 · 35, R-LIM-1…9; chủ duyệt Q-LCL-24 / 26 / 27).
 * Phần THUẦN (tests/run.php T15, không cần WordPress): đọc library/_impact/summary.json (bizcity_library_impact@1) và library/_impact/<thư viện>/<bản>.json
 * (bizcity_capability_matrix@1) đã qua manifest; kiểm lại khuôn chặt VÀ tính lại số: ô, cổng, tổng phải khớp từng tuyên bố; tuyên bố PASS phải có test đạt từ một lượt
 * dùng được (cây mã sạch, chạy xong). Sai một chỗ ⇒ bỏ cả tệp, trang hiện "chưa có dữ liệu". Plugin không tự chấm PASS.
 * Ba chiều tin cậy (34 §3) tách nhau, không cộng thành điểm: guidance · verification · adoption.
 */
if ( ! defined( 'ABSPATH' ) && ! defined( 'TOL_CLI' ) ) exit;

final class TOL_Impact {
	const SUMMARY = 'bizcity_library_impact@1';
	const MATRIX  = 'bizcity_capability_matrix@1';
	const DIMS    = array( 'unit', 'db', 'security', 'idempotency', 'oracle', 'recovery' );
	const NEEDS   = array( 'required', 'conditional', 'not_applicable' );
	const STATES  = array( 'PASS', 'FAIL', 'PARTIAL', 'BLOCKED', 'UNKNOWN', 'STALE' );
	const KPI_STATES = array( 'MEASURED', 'STALE', 'UNKNOWN', 'BLOCKED' );
	const ID_RE   = '/^[a-z][a-z0-9]*(?:[.-][a-z0-9]+)*$/D';
	const CODE_RE = '/^[a-z][a-z_]{0,39}$/D';
	const RUN_RE  = '/^[0-9]{8}T[0-9]{9}Z-[0-9a-f]{16}$/D';
	const REL_RE  = '/^[0-9A-Za-z][0-9A-Za-z.+-]{0,59}$/D';

	// ── kiểm khuôn ──────────────────────────────────────────────────────────────────────────────
	private static function get( $a, $k ) { return is_array( $a ) && array_key_exists( $k, $a ) ? $a[ $k ] : null; }
	private static function str( $v, $re ) { return is_string( $v ) && (bool) preg_match( $re, $v ); }
	private static function text( $v, $max = 600 ) { return is_string( $v ) && '' !== trim( $v ) && strlen( $v ) <= $max && (bool) preg_match( '/^[^\x00-\x1f\x7f]+$/uD', $v ); }
	private static function bi( $v ) { return self::text( self::get( $v, 'en' ) ) && self::text( self::get( $v, 'vi' ) ); }
	private static function num( $v ) { return ( is_int( $v ) || is_float( $v ) ) && is_finite( (float) $v ); }
	private static function count( $v ) { return is_int( $v ) && $v >= 0; }
	private static function is_list( $v, $max ) { return is_array( $v ) && count( $v ) <= $max && ( ! $v || array_keys( $v ) === range( 0, count( $v ) - 1 ) ); }
	private static function decode( $json, $schema ) {
		if ( ! is_string( $json ) || '' === $json ) return null;
		$d = json_decode( $json, true, 32 );
		return is_array( $d ) && self::get( $d, 'schema_version' ) === $schema ? $d : null;
	}
	/** Tỷ lệ { numerator, denominator }; $n / $d khác null ⇒ phải đúng số đã tính lại. */
	private static function ratio( $r, $n = null, $d = null ) {
		return self::count( self::get( $r, 'numerator' ) ) && self::count( self::get( $r, 'denominator' ) ) && $r['numerator'] <= $r['denominator']
			&& ( null === $n || $r['numerator'] === $n ) && ( null === $d || $r['denominator'] === $d );
	}

	/** Lượt dùng làm bằng chứng được (R-LIM-3): cây mã sạch và chạy xong. */
	public static function usable( $run ) { return ! $run['dirty'] && in_array( $run['status'], array( 'PASS', 'FAIL' ), true ); }

	/** Lượt kiểm ⇒ run_id ⇒ lượt, hoặc null khi một lượt sai khuôn / trùng / đo commit khác. */
	private static function runs( $list, $head ) {
		if ( ! self::is_list( $list, 200 ) ) return null;
		$out = array();
		foreach ( $list as $r ) {
			$c = self::get( $r, 'counts' ); $id = self::get( $r, 'run_id' );
			if ( ! self::str( $id, self::RUN_RE ) || isset( $out[ $id ] ) || self::get( $r, 'commit' ) !== $head || ! is_bool( self::get( $r, 'dirty' ) ) || ! self::str( self::get( $r, 'status' ), '/^[A-Z_]{2,20}$/D' )
				|| ! self::str( self::get( $r, 'started_at' ), '/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9:.]{8,15}Z$/D' ) || ! self::count( self::get( $r, 'duration_ms' ) ) || ! self::text( self::get( $r, 'runner' ), 80 ) ) return null;
			foreach ( array( 'total', 'passed', 'failed', 'skipped' ) as $k ) if ( ! self::count( self::get( $c, $k ) ) ) return null;
			if ( $c['passed'] > $c['total'] ) return null;
			$env = array();
			foreach ( array( 'os', 'arch', 'runtime', 'db_engine' ) as $k ) { $v = self::get( self::get( $r, 'environment' ), $k ); if ( self::text( $v, 60 ) ) $env[] = $v; }
			$out[ $id ] = array( 'run_id' => $id, 'status' => $r['status'], 'dirty' => $r['dirty'], 'started_at' => $r['started_at'], 'duration_ms' => $r['duration_ms'], 'runner' => $r['runner'], 'env' => implode( ' · ', $env ), 'counts' => $c );
		}
		return $out;
	}

	private static function claim( $x, $cap, $runs ) {
		$cell = self::get( $x, 'cell' ); $id = self::get( $x, 'id' ); $state = self::get( $x, 'state' ); $tests = self::get( $x, 'tests' );
		if ( ! in_array( $cell, self::DIMS, true ) || ! self::str( $id, self::ID_RE ) || 0 !== strpos( $id, "$cap.$cell." ) || ! self::bi( $x ) || ! in_array( $state, self::STATES, true ) || ! self::is_list( $tests, 50 ) ) return null;
		$reason = self::get( $x, 'reason' );
		if ( null !== $reason && ! self::str( $reason, self::CODE_RE ) ) return null;
		$pass = (bool) $tests; $rows = array();
		foreach ( $tests as $t ) {
			$run = self::get( $t, 'run_id' ); $ts = self::get( $t, 'state' ); $f = self::get( $t, 'file' );
			// [2026-12-22 08:29 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-UX — bản mới chưa có lượt chạy: Platform ghi bằng chứng cũ (STALE, `evidence_release`) không kèm `state`/`run_id` của từng test; vẫn nhận, không bao giờ tính là PASS.
			if ( null === $ts && 'STALE' === $state ) $ts = 'STALE';
			if ( ! self::str( $f, TOL_Reference::PATH_RE ) || false !== strpos( $f, '..' ) || ! self::text( self::get( $t, 'name' ), 300 ) || ! in_array( $ts, self::STATES, true ) ) return null;
			if ( null !== $run && ! self::str( $run, self::RUN_RE ) ) return null;
			if ( 'PASS' !== $ts || null === $run || ! isset( $runs[ $run ] ) || ! self::usable( $runs[ $run ] ) ) $pass = false;
			$rows[] = array( 'file' => $f, 'name' => $t['name'], 'state' => $ts, 'run_id' => $run );
		}
		if ( 'PASS' === $state && ! $pass ) return null; // PASS không có bằng chứng ⇒ bỏ cả tệp
		return array( 'id' => $id, 'cell' => $cell, 'en' => $x['en'], 'vi' => $x['vi'], 'state' => $state, 'reason' => $reason, 'tests' => $rows );
	}

	private static function capability( $c, $runs ) {
		$id = self::get( $c, 'id' ); $assets = self::get( $c, 'assets' ); $claims = self::get( $c, 'claims' ); $cells = self::get( $c, 'cells' ); $note = self::get( $c, 'note' );
		if ( ! self::str( $id, self::ID_RE ) || ! self::bi( self::get( $c, 'name' ) ) || ! self::is_list( $assets, 200 ) || ! self::is_list( $claims, 200 ) || ! is_array( $cells ) || count( $cells ) !== count( self::DIMS ) || ( null !== $note && ! self::bi( $note ) ) ) return null;
		foreach ( $assets as $a ) if ( ! self::str( $a, TOL_Runtime::ASSET_RE ) ) return null;
		$out = array( 'id' => $id, 'name' => $c['name'], 'note' => $note, 'assets' => $assets, 'cells' => array(), 'claims' => array(), 'closed' => array(), 'gates' => 0 );
		$n = array_fill_keys( self::DIMS, 0 ); $ok = $n;
		foreach ( $claims as $x ) {
			$r = self::claim( $x, $id, $runs );
			if ( ! $r || isset( $out['claims'][ $r['id'] ] ) ) return null;
			$out['claims'][ $r['id'] ] = $r; $n[ $r['cell'] ]++;
			if ( 'PASS' === $r['state'] ) $ok[ $r['cell'] ]++;
		}
		foreach ( self::DIMS as $d ) {
			$x = self::get( $cells, $d ); $need = self::get( $x, 'need' ); $st = self::get( $x, 'state' ); $why = self::get( $x, 'reason' ); $crit = true === self::get( $x, 'critical' );
			if ( ! in_array( $need, self::NEEDS, true ) || ( null !== $why && ! self::bi( $why ) ) ) return null;
			$na = 'not_applicable' === $need;
			if ( $na ? ( 'NA' !== $st || $crit || $n[ $d ] || ! $why ) : ( ! in_array( $st, self::STATES, true ) || ! $n[ $d ] ) ) return null;
			if ( self::get( $x, 'claims' ) !== $n[ $d ] || self::get( $x, 'verified' ) !== $ok[ $d ] || ( ! $na && ( 'PASS' === $st ) !== ( $ok[ $d ] === $n[ $d ] ) ) ) return null;
			if ( $crit ) { $out['gates']++; if ( 'PASS' !== $st ) $out['closed'][] = $d; }
			$out['cells'][ $d ] = array( 'need' => $need, 'state' => $st, 'critical' => $crit, 'reason' => $why, 'claims' => $n[ $d ], 'verified' => $ok[ $d ] );
		}
		$g = self::get( $c, 'gate' );
		if ( self::get( $g, 'total' ) !== $out['gates'] || self::get( $g, 'closed' ) !== $out['closed'] ) return null;
		$out['claims'] = array_values( $out['claims'] );
		return $out;
	}

	/** Ma trận một bản ⇒ mảng đã kiểm, hoặc null. $repo / $release: nội dung phải đúng tệp đã xin. */
	public static function parse_matrix( $json, $repo, $release ) {
		$d = self::decode( $json, self::MATRIX ); $head = self::get( $d, 'head_sha' );
		if ( ! $d || self::get( $d, 'repo' ) !== $repo || self::get( $d, 'release' ) !== $release || ! self::str( $head, '/^[0-9a-f]{40}$/D' )
			|| ! in_array( self::get( $d, 'profile_status' ), array( 'proposed', 'approved' ), true ) || ! self::str( self::get( $d, 'profile_decision' ), '/^Q-[A-Z]{2,5}-[0-9]{1,4}$/D' ) || ! self::is_list( self::get( $d, 'capabilities' ), 100 ) ) return null;
		$runs = self::runs( self::get( $d, 'runs' ), $head );
		if ( null === $runs ) return null;
		$caps = array(); $rc = 0; $rv = 0; $cells = 0; $pass = 0; $g = 0; $open = 0;
		foreach ( $d['capabilities'] as $c ) {
			$x = self::capability( $c, $runs );
			if ( ! $x || isset( $caps[ $x['id'] ] ) ) return null;
			$caps[ $x['id'] ] = $x; $g += $x['gates']; $open += $x['gates'] - count( $x['closed'] );
			foreach ( $x['cells'] as $q ) if ( 'required' === $q['need'] ) { $cells++; $rc += $q['claims']; $rv += $q['verified']; if ( 'PASS' === $q['state'] ) $pass++; }
		}
		$t = self::get( $d, 'totals' );
		if ( ! self::ratio( self::get( $t, 'required_claims_verified' ), $rv, $rc ) || ! self::ratio( self::get( $t, 'required_cells_verified' ), $pass, $cells ) || ! self::ratio( self::get( $t, 'critical_gates_met' ), $open, $g ) ) return null;
		return array( 'repo' => $repo, 'release' => $release, 'head_sha' => $head, 'profile_status' => $d['profile_status'], 'profile_decision' => $d['profile_decision'], 'runs' => array_values( $runs ),
			'totals' => array( 'claims' => array( $rv, $rc ), 'cells' => array( $pass, $cells ), 'gates' => array( $open, $g ) ), 'capabilities' => array_values( $caps ) );
	}

	private static function kpi( $k ) {
		if ( ! self::str( self::get( $k, 'id' ), self::ID_RE ) || ! self::bi( $k ) || ! in_array( self::get( $k, 'status' ), self::KPI_STATES, true ) || ! self::is_list( self::get( $k, 'metrics' ), 10 ) ) return null;
		foreach ( $k['metrics'] as $m ) if ( ! self::str( $m, '/^[A-Z]{2}[0-9]{2}$/D' ) ) return null;
		$o = array( 'id' => $k['id'], 'en' => $k['en'], 'vi' => $k['vi'], 'status' => $k['status'], 'metrics' => $k['metrics'], 'reason' => null, 'release' => null, 'n' => null, 'fraction' => null, 'percent' => null, 'value' => null, 'baseline' => null );
		foreach ( array( 'reason' => self::CODE_RE, 'release' => self::REL_RE ) as $f => $re ) if ( null !== self::get( $k, $f ) ) { if ( ! self::str( $k[ $f ], $re ) ) return null; $o[ $f ] = $k[ $f ]; }
		foreach ( array( 'percent', 'value', 'baseline' ) as $f ) if ( null !== self::get( $k, $f ) ) { if ( ! self::num( $k[ $f ] ) ) return null; $o[ $f ] = $k[ $f ]; }
		if ( null !== self::get( $k, 'n' ) ) { if ( ! self::count( $k['n'] ) ) return null; $o['n'] = $k['n']; }
		if ( null !== self::get( $k, 'numerator' ) ) { if ( ! self::ratio( $k ) ) return null; $o['fraction'] = array( $k['numerator'], $k['denominator'] ); $o['n'] = $k['denominator']; }
		$has = null !== $o['percent'] || null !== $o['value'];
		// đã đo ⇒ có số, có bản, có cỡ mẫu; chưa đo ⇒ có lý do và KHÔNG có số
		if ( in_array( $o['status'], array( 'MEASURED', 'STALE' ), true ) ? ( ! $has || null === $o['release'] || null === $o['n'] ) : ( $has || null === $o['reason'] ) ) return null;
		return $o;
	}

	/** Bảng tổng hợp ⇒ array( libraries: lib ⇒ {latest, releases[], kpis[]}, experiments[] ) hoặc null. */
	public static function parse_summary( $json ) {
		$d = self::decode( $json, self::SUMMARY ); $libs = self::get( $d, 'libraries' ); $ex = self::get( $d, 'experiments' );
		if ( ! $d || ! is_array( $libs ) || count( $libs ) > 50 || ! self::is_list( $ex, 50 ) ) return null;
		$out = array( 'libraries' => array(), 'experiments' => array() );
		foreach ( $ex as $x ) {
			if ( ! self::text( self::get( $x, 'id' ), 80 ) || ! in_array( self::get( $x, 'status' ), array( 'BLOCKED', 'RUNNING', 'INSUFFICIENT_DATA', 'PUBLISHED' ), true ) || ! self::bi( self::get( $x, 'reason' ) ) ) return null;
			$out['experiments'][] = array( 'id' => $x['id'], 'status' => $x['status'], 'reason' => $x['reason'] );
		}
		foreach ( $libs as $lib => $l ) {
			if ( ! TOL_Reference::valid_lib( (string) $lib ) || ! self::str( self::get( $l, 'latest' ), self::REL_RE ) || ! self::is_list( self::get( $l, 'releases' ), 500 ) || ! in_array( $l['latest'], $l['releases'], true ) || ! self::is_list( self::get( $l, 'kpis' ), 200 ) ) return null;
			foreach ( $l['releases'] as $r ) if ( ! self::str( $r, self::REL_RE ) || false !== strpos( $r, '..' ) ) return null;
			$ks = array();
			foreach ( $l['kpis'] as $k ) { $k = self::kpi( $k ); if ( ! $k ) return null; $ks[] = $k; }
			$out['libraries'][ (string) $lib ] = array( 'latest' => $l['latest'], 'releases' => $l['releases'], 'kpis' => $ks );
		}
		ksort( $out['libraries'] );
		return $out;
	}

	/** [2026-12-12 03:10 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — trạng thái gọn cho giao diện khác (menu, trang chủ) Chỉ số đã qua bộ kiểm; thiếu ma trận ⇒ null, không trả 0. */
	public static function status( $summary, $matrix ) {
		if ( ! $summary || ! $matrix || ! isset( $summary['libraries'][ $matrix['repo'] ] ) || $summary['libraries'][ $matrix['repo'] ]['latest'] !== $matrix['release'] ) return null;
		return array( 'library' => $matrix['repo'], 'release' => $matrix['release'], 'claims' => $matrix['totals']['claims'], 'gates' => $matrix['totals']['gates'] );
	}

	// ── ba chiều tin cậy của một tài sản ────────────────────────────────────────────────────────
	/** Năng lực trong ma trận có chứa tài sản: [ {id, name, verified, claims, proven, closed[]} ] (chỉ đếm ô bắt buộc). */
	public static function asset_capabilities( $matrix, $id ) {
		$out = array();
		foreach ( is_array( $matrix ) ? $matrix['capabilities'] : array() as $c ) {
			if ( ! in_array( $id, $c['assets'], true ) ) continue;
			$n = 0; $v = 0; $all = true;
			foreach ( $c['cells'] as $x ) if ( 'required' === $x['need'] ) { $n += $x['claims']; $v += $x['verified']; if ( 'PASS' !== $x['state'] ) $all = false; }
			$out[] = array( 'id' => $c['id'], 'name' => $c['name'], 'claims' => $n, 'verified' => $v, 'proven' => $all && $n > 0, 'closed' => $c['closed'] );
		}
		return $out;
	}
	/** $row: dòng TOL_Reference::row. Chữ ký chỉ bắt buộc với hàm. Mức "guided" cần "khi nào dùng" + ví dụ: thư viện chưa trích (ASSET-2) ⇒ chưa bao giờ trả về. */
	public static function guidance( $row ) {
		$miss = array();
		foreach ( array( 'summary', 'role', 'layer' ) as $k ) if ( empty( $row[ $k ] ) ) $miss[] = $k;
		if ( 'function' === $row['kind'] && '' === $row['signature'] ) $miss[] = 'signature';
		return array( 'state' => $miss ? 'declared' : 'described', 'missing' => $miss );
	}
	public static function verification( $caps ) {
		$v = 0; $all = (bool) $caps;
		foreach ( $caps as $c ) { $v += $c['verified']; if ( ! $c['proven'] ) $all = false; }
		return $all ? 'proven' : ( $v ? 'partial' : 'unknown' );
	}
	/** Repo khác (≠ $owner) có import tĩnh ĐÃ XÁC MINH tới $id, từ sổ sự kiện còn hiệu lực. Chỉ quan sát thì không tính. */
	public static function adopters( $live, $id, $owner ) {
		$s = array();
		foreach ( $live as $e ) if ( 'asset.reused' === $e->event_type && 'verified' === $e->verification_state && $e->repo_slug !== $owner && in_array( $id, $e->asset_ids, true ) ) $s[ $e->repo_slug ] = true;
		$s = array_keys( $s ); sort( $s, SORT_STRING );
		return $s;
	}
	public static function adoption( $repos ) { $n = count( $repos ); return $n > 1 ? 'widely_reused' : ( $n ? 'reused' : 'none_known' ); }

	// ── chữ ─────────────────────────────────────────────────────────────────────────────────────
	const DIM_LABEL = array(
		'unit'        => array( 'en' => 'Unit', 'vi' => 'Đơn vị mã' ),
		'db'          => array( 'en' => 'Database', 'vi' => 'CSDL' ),
		'security'    => array( 'en' => 'Security', 'vi' => 'Bảo mật' ),
		'idempotency' => array( 'en' => 'Idempotency', 'vi' => 'Gửi lại' ),
		'oracle'      => array( 'en' => 'Business oracle', 'vi' => 'Đối chiếu nghiệp vụ' ),
		'recovery'    => array( 'en' => 'Recovery', 'vi' => 'Khôi phục' ),
	);
	const TEXT = array(
		'title'       => array( 'en' => 'Impact and verification', 'vi' => 'Tác động và kiểm chứng' ),
		'lead'        => array( 'en' => 'What the library has proven, on which release, and which test run proves it. Anything nobody has measured says so; it is never shown as zero.', 'vi' => 'Thư viện đã chứng minh được gì, ở bản nào, và lượt kiểm nào chứng minh. Điều chưa ai đo thì ghi là chưa đo, không ghi 0.' ),
		'other'       => array( 'en' => 'Tiếng Việt', 'vi' => 'English' ),
		'empty'       => array( 'en' => 'The current library snapshot has no verified impact data.', 'vi' => 'Thế hệ thư viện đang dùng chưa có dữ liệu tác động đã kiểm.' ),
		'bad_matrix'  => array( 'en' => 'The capability matrix of this release is missing or failed its checks, so none of it is shown.', 'vi' => 'Ma trận năng lực của bản này thiếu hoặc không qua bộ kiểm, nên không hiện phần nào.' ),
		'synced'      => array( 'en' => 'Last successful sync', 'vi' => 'Đồng bộ thành công lần cuối' ),
		'generation'  => array( 'en' => 'library generation', 'vi' => 'thế hệ thư viện' ),
		'signed'      => array( 'en' => 'signature verified', 'vi' => 'chữ ký đã kiểm' ),
		'unsigned'    => array( 'en' => 'not signed, integrity checked only', 'vi' => 'chưa ký, chỉ kiểm nguyên vẹn' ),
		'stale'       => array( 'en' => 'STALE: showing the last good copy', 'vi' => 'STALE: đang hiện bản tốt gần nhất' ),
		'release'     => array( 'en' => 'Release', 'vi' => 'Bản' ),
		'releases'    => array( 'en' => 'Releases with a matrix', 'vi' => 'Các bản có ma trận' ),
		'old'         => array( 'en' => 'You are viewing an older release. Latest:', 'vi' => 'Bạn đang xem bản cũ. Bản mới nhất:' ),
		'f_claims'    => array( 'en' => 'required claims with proof', 'vi' => 'tuyên bố bắt buộc có bằng chứng' ),
		'f_cells'     => array( 'en' => 'required checks complete', 'vi' => 'ô bắt buộc đã đủ' ),
		'f_gates'     => array( 'en' => 'critical gates met', 'vi' => 'cổng trọng yếu đạt' ),
		'required'    => array( 'en' => 'What must be proven', 'vi' => 'Điều phải chứng minh' ),
		'required_n'  => array( 'en' => 'This is the requirement, not the result.', 'vi' => 'Đây là yêu cầu, không phải kết quả.' ),
		'approved'    => array( 'en' => 'Approved by the project owner', 'vi' => 'Chủ dự án đã duyệt' ),
		'proposed'    => array( 'en' => 'Proposed, not approved yet', 'vi' => 'Đang đề xuất, chưa duyệt' ),
		'actual'      => array( 'en' => 'What is proven today', 'vi' => 'Điều đã chứng minh' ),
		'actual_n'    => array( 'en' => 'Claims proven out of claims made, for this release only.', 'vi' => 'Số tuyên bố có bằng chứng trên tổng số, chỉ tính cho bản này.' ),
		'capability'  => array( 'en' => 'Capability', 'vi' => 'Năng lực' ),
		'need_required'       => array( 'en' => 'required', 'vi' => 'bắt buộc' ),
		'need_conditional'    => array( 'en' => 'conditional', 'vi' => 'có điều kiện' ),
		'need_not_applicable' => array( 'en' => 'not applicable', 'vi' => 'không áp dụng' ),
		'gate'        => array( 'en' => 'critical gate', 'vi' => 'cổng trọng yếu' ),
		'gate_closed' => array( 'en' => 'gate closed', 'vi' => 'cổng còn đóng' ),
		'PASS'        => array( 'en' => 'proven', 'vi' => 'có bằng chứng' ),
		'FAIL'        => array( 'en' => 'failed', 'vi' => 'không đạt' ),
		'PARTIAL'     => array( 'en' => 'partly proven', 'vi' => 'mới một phần' ),
		'BLOCKED'     => array( 'en' => 'blocked', 'vi' => 'bị chặn' ),
		'UNKNOWN'     => array( 'en' => 'not measured', 'vi' => 'chưa đo' ),
		'STALE'       => array( 'en' => 'out of date', 'vi' => 'đã cũ' ),
		'MEASURED'    => array( 'en' => 'measured', 'vi' => 'đã đo' ),
		'INSUFFICIENT_DATA' => array( 'en' => 'not enough data', 'vi' => 'chưa đủ dữ liệu' ),
		'RUNNING'     => array( 'en' => 'running', 'vi' => 'đang chạy' ),
		'PUBLISHED'   => array( 'en' => 'published', 'vi' => 'đã công bố' ),
		'claims'      => array( 'en' => 'Every claim and the tests behind it', 'vi' => 'Từng tuyên bố và test đứng sau' ),
		'functions'   => array( 'en' => 'Functions and types in this capability', 'vi' => 'Hàm và kiểu thuộc năng lực này' ),
		'claim'       => array( 'en' => 'Claim', 'vi' => 'Tuyên bố' ),
		'check'       => array( 'en' => 'Check', 'vi' => 'Chiều' ),
		'state'       => array( 'en' => 'State', 'vi' => 'Trạng thái' ),
		'tests'       => array( 'en' => 'Tests and run', 'vi' => 'Test và lượt chạy' ),
		'runs'        => array( 'en' => 'Test runs', 'vi' => 'Các lượt kiểm' ),
		'runs_n'      => array( 'en' => 'Every imported run is kept, including the ones that cannot be used as proof.', 'vi' => 'Mọi lượt đã nhập đều được giữ, kể cả lượt không dùng làm bằng chứng được.' ),
		'no_runs'     => array( 'en' => 'No test run has been imported for this release.', 'vi' => 'Chưa nhập lượt kiểm nào cho bản này.' ),
		'r_id'        => array( 'en' => 'Run', 'vi' => 'Lượt' ),
		'r_result'    => array( 'en' => 'Tests passed', 'vi' => 'Test đạt' ),
		'r_env'       => array( 'en' => 'Environment', 'vi' => 'Môi trường' ),
		'r_time'      => array( 'en' => 'Started (UTC)', 'vi' => 'Bắt đầu (UTC)' ),
		'r_use'       => array( 'en' => 'Used as proof', 'vi' => 'Dùng làm bằng chứng' ),
		'r_yes'       => array( 'en' => 'yes', 'vi' => 'có' ),
		'r_dirty'     => array( 'en' => 'no: the source tree had uncommitted changes', 'vi' => 'không: cây mã có thay đổi chưa commit' ),
		'r_bad'       => array( 'en' => 'no: the run did not finish', 'vi' => 'không: lượt chưa chạy xong' ),
		'minutes'     => array( 'en' => 'min', 'vi' => 'phút' ),
		'kpis'        => array( 'en' => 'Indicators', 'vi' => 'Chỉ số' ),
		'k_value'     => array( 'en' => 'Value', 'vi' => 'Giá trị' ),
		'k_base'      => array( 'en' => 'Baseline', 'vi' => 'Đối chứng' ),
		'k_n'         => array( 'en' => 'Sample', 'vi' => 'Cỡ mẫu' ),
		'experiments' => array( 'en' => 'Experiments', 'vi' => 'Thí nghiệm' ),
		'experiments_n' => array( 'en' => 'Whether the library makes work faster or cheaper is tested separately, against a control group. No figure appears here until a run is published.', 'vi' => 'Việc thư viện có giúp làm nhanh hơn hay rẻ hơn không được thử riêng, có nhóm đối chứng. Chưa có lượt công bố thì ở đây chưa có số.' ),
		'scope'       => array( 'en' => '"Proven" covers only the claim next to it, on that release. It is not a certificate for the whole system.', 'vi' => '"Có bằng chứng" chỉ nói về tuyên bố đứng cạnh nó, ở bản đó. Đây không phải chứng nhận cho cả hệ thống.' ),
		'source'      => array( 'en' => 'Source data', 'vi' => 'Dữ liệu nguồn' ),
		'why_no_test' => array( 'en' => 'no test exists yet', 'vi' => 'chưa có test' ),
		'why_no_imported_run'  => array( 'en' => 'the tests live in another repository and no run has been imported', 'vi' => 'test nằm ở kho mã khác, chưa nhập lượt nào' ),
		'why_no_benchmark_run' => array( 'en' => 'no benchmark run yet', 'vi' => 'chưa có lượt đo' ),
		'why_no_published_run' => array( 'en' => 'no published benchmark run', 'vi' => 'chưa có lượt đo công bố' ),
		'why_not_collected'    => array( 'en' => 'nobody collects this yet', 'vi' => 'chưa ai thu thập số này' ),
	);
	public static function t( $k, $lang ) { return isset( self::TEXT[ $k ] ) ? self::TEXT[ $k ][ 'vi' === $lang ? 'vi' : 'en' ] : $k; }
	/** Mã lý do ⇒ câu; mã lạ ⇒ hiện chính mã (đã kiểm khuôn), không đoán nghĩa. */
	public static function why( $code, $lang ) { return null === $code ? '' : ( isset( self::TEXT[ 'why_' . $code ] ) ? self::t( 'why_' . $code, $lang ) : $code ); }
	/** Số theo ngôn ngữ trang: vi dùng phẩy thập phân, chấm hàng nghìn. */
	public static function n( $v, $lang ) {
		$dec = 0;
		if ( is_float( $v ) ) { $s = rtrim( rtrim( number_format( $v, 3, '.', '' ), '0' ), '.' ); $p = strpos( $s, '.' ); $dec = false === $p ? 0 : strlen( $s ) - $p - 1; }
		return 'vi' === $lang ? number_format( (float) $v, $dec, ',', '.' ) : number_format( (float) $v, $dec, '.', ',' );
	}
	public static function kpi_value( $k, $lang ) {
		if ( null !== $k['fraction'] ) return self::n( $k['fraction'][0], $lang ) . ' / ' . self::n( $k['fraction'][1], $lang ) . ( null !== $k['percent'] ? ' (' . self::n( $k['percent'], $lang ) . '%)' : '' );
		if ( null !== $k['percent'] ) return self::n( $k['percent'], $lang ) . '%';
		return null !== $k['value'] ? self::n( $k['value'], $lang ) : '—';
	}
}
