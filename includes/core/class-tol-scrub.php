<?php
/**
 * [2026-12-31 11:42 PM Johnny Chu - Chu Hoàng Anh] CONG-KHAI — lọc trang HTML cho khách: bỏ liên kết tới tài liệu nội bộ (phase, nghiệm thu, ADR) và mã phiếu trong chữ.
 * Chỉ sửa chữ nằm giữa thẻ; thuộc tính, script, style, pre, textarea giữ nguyên.
 */
class TOL_Scrub {
	const DOC  = 'docs/(?:phases|nghiem-thu|adr)/';
	const CODE = '(?:NT-[A-Z]{1,6}-\d+[a-z]?|PHASE-\d+|ADR-\d+)';

	public static function html( $h ) {
		if ( ! preg_match( '~' . self::DOC . '|' . self::CODE . '~', $h ) ) return $h;
		$a = '<a\b[^>]*href="[^"]*' . self::DOC . '[^"]*"[^>]*>(?:(?!</a>).)*</a>';
		$h = preg_replace( '~<code>\s*' . $a . '\s*</code>(?:\s*<br\s*/?>)?~s', '', $h );
		$h = preg_replace( '~' . $a . '~s', '', $h );
		$h = preg_replace( '~<code>\s*' . self::DOC . '[^<]*</code>(?:\s*<br\s*/?>)?~', '', $h );
		$parts = preg_split( '~(<(?:script|style|pre|textarea)\b.*?</(?:script|style|pre|textarea)>|<[^>]*>)~is', $h, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( false === $parts ) return $h;
		foreach ( $parts as $i => $p ) {
			if ( $i % 2 || ! preg_match( '~' . self::CODE . '~', $p ) ) continue;
			$p = preg_replace( '~\s*\(\s*' . self::CODE . '(?:\s*[,/]\s*' . self::CODE . ')*\s*\)~u', '', $p );
			$parts[ $i ] = preg_replace( '~' . self::CODE . '(?:\s+mức\s+\d+)?\s*[:—-]?\s*~u', '', $p );
		}
		return implode( '', $parts );
	}
}
