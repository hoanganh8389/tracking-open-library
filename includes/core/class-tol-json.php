<?php
/**
 * [2026-12-11 05:19 PM Johnny Chu - Chu Hoàng Anh] LCL-C03 — JSON chuẩn hoá + bộ kiểm JSON Schema tối thiểu, port 1-1 từ bizcity-platform
 * (tools/code-quality-check.mjs `canon`, tools/lib/json-schema.mjs `validate`). Không phụ thuộc WordPress.
 *
 * Dữ liệu JSON giữ dạng json_decode( $s ) (object = stdClass, mảng = list) để phân biệt {} với [] — băm phải khớp bản Node.
 *
 * @package TrackingOpenLibrary
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'TOL_CLI' ) ) exit;

final class TOL_Json {
	const FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_LINE_TERMINATORS;

	/** Giải mã JSON giữ object là stdClass. Lỗi ⇒ null kèm $ok = false. */
	public static function decode( $text, &$ok = null ) {
		$v  = json_decode( $text, false, 64 );
		$ok = JSON_ERROR_NONE === json_last_error();
		return $ok ? $v : null;
	}

	/** canon(v): khoá object xếp theo chuỗi, không khoảng trắng — giống hệt `canon` của bizcity-platform. */
	public static function canon( $v ) {
		if ( is_array( $v ) ) {
			return '[' . implode( ',', array_map( array( __CLASS__, 'canon' ), $v ) ) . ']';
		}
		if ( $v instanceof stdClass ) {
			$keys = array_map( 'strval', array_keys( get_object_vars( $v ) ) );
			usort( $keys, 'strcmp' );
			$parts = array();
			foreach ( $keys as $k ) $parts[] = json_encode( $k, self::FLAGS ) . ':' . self::canon( $v->{$k} );
			return '{' . implode( ',', $parts ) . '}';
		}
		return json_encode( $v, self::FLAGS );
	}

	public static function sha256( $s ) { return hash( 'sha256', $s ); }

	/** Độ dài như String.length của JS (đơn vị UTF-16). */
	public static function js_len( $s ) {
		return (int) ( strlen( mb_convert_encoding( $s, 'UTF-16LE', 'UTF-8' ) ) / 2 );
	}

	/** Bản sao sâu (stdClass / mảng). */
	public static function copy( $v ) { return self::decode( json_encode( $v, self::FLAGS ) ); }

	/** Mảng kết hợp PHP ⇒ stdClass đệ quy (mảng list giữ nguyên). */
	public static function obj( $a ) {
		if ( is_array( $a ) && ( array() === $a || array_keys( $a ) === range( 0, count( $a ) - 1 ) ) ) return array_map( array( __CLASS__, 'obj' ), $a );
		if ( is_array( $a ) ) { $o = new stdClass(); foreach ( $a as $k => $x ) $o->{$k} = self::obj( $x ); return $o; }
		return $a;
	}

	// ── JSON Schema tối thiểu (cùng tập từ khoá với tools/lib/json-schema.mjs) ──────────────────────
	private static function type_of( $v ) {
		if ( null === $v ) return 'null';
		if ( is_array( $v ) ) return 'array';
		if ( is_int( $v ) ) return 'integer';
		if ( is_float( $v ) ) return floor( $v ) == $v && is_finite( $v ) ? 'integer' : 'number';
		if ( is_bool( $v ) ) return 'boolean';
		if ( is_string( $v ) ) return 'string';
		return 'object';
	}
	private static function deref( $root, $ref ) {
		$node = $root;
		foreach ( explode( '/', substr( $ref, 2 ) ) as $k ) $node = $node->{$k};
		return $node;
	}
	public static function re( $pattern ) { return '~' . str_replace( '~', '\~', $pattern ) . '~uD'; } // [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — D: "$" không khớp trước \n cuối (giống RegExp của JS / bộ kiểm Node)

	/** Trả mảng lỗi (rỗng = hợp lệ). $root là schema gốc (stdClass) để giải $ref. */
	public static function validate( $root, $schema, $value, $path = '$', &$errs = array() ) {
		if ( isset( $schema->{'$ref'} ) ) return self::validate( $root, self::deref( $root, $schema->{'$ref'} ), $value, $path, $errs );
		$t = self::type_of( $value );
		if ( isset( $schema->type ) ) {
			$ok = false;
			foreach ( (array) $schema->type as $x ) if ( $x === $t || ( 'number' === $x && 'integer' === $t ) ) $ok = true;
			if ( ! $ok ) { $errs[] = "$path: kiểu $t"; return $errs; }
		}
		if ( property_exists( $schema, 'const' ) && $value !== $schema->const ) $errs[] = "$path: phải là " . json_encode( $schema->const, self::FLAGS );
		if ( isset( $schema->enum ) && ! in_array( $value, $schema->enum, true ) ) $errs[] = "$path: không trong enum";
		if ( 'string' === $t ) {
			if ( isset( $schema->pattern ) && ! preg_match( self::re( $schema->pattern ), $value ) ) $errs[] = "$path: không khớp mẫu";
			$len = self::js_len( $value );
			if ( isset( $schema->minLength ) && $len < $schema->minLength ) $errs[] = "$path: ngắn hơn {$schema->minLength}";
			if ( isset( $schema->maxLength ) && $len > $schema->maxLength ) $errs[] = "$path: dài hơn {$schema->maxLength}";
		}
		if ( 'integer' === $t || 'number' === $t ) {
			if ( isset( $schema->minimum ) && $value < $schema->minimum ) $errs[] = "$path: nhỏ hơn {$schema->minimum}";
			if ( isset( $schema->maximum ) && $value > $schema->maximum ) $errs[] = "$path: lớn hơn {$schema->maximum}";
		}
		if ( 'array' === $t ) {
			if ( isset( $schema->minItems ) && count( $value ) < $schema->minItems ) $errs[] = "$path: ít phần tử";
			if ( isset( $schema->maxItems ) && count( $value ) > $schema->maxItems ) $errs[] = "$path: nhiều phần tử";
			if ( ! empty( $schema->uniqueItems ) && count( array_unique( array_map( array( __CLASS__, 'canon' ), $value ) ) ) !== count( $value ) ) $errs[] = "$path: có phần tử trùng";
			if ( isset( $schema->items ) ) foreach ( $value as $i => $x ) self::validate( $root, $schema->items, $x, "{$path}[{$i}]", $errs );
		}
		if ( 'object' === $t ) {
			foreach ( isset( $schema->required ) ? $schema->required : array() as $k ) if ( ! property_exists( $value, $k ) ) $errs[] = "$path: thiếu \"$k\"";
			$props = isset( $schema->properties ) ? $schema->properties : new stdClass();
			foreach ( get_object_vars( $props ) as $k => $sub ) if ( property_exists( $value, $k ) ) self::validate( $root, $sub, $value->{$k}, "$path.$k", $errs );
			if ( property_exists( $schema, 'additionalProperties' ) ) {
				$ap = $schema->additionalProperties;
				foreach ( get_object_vars( $value ) as $k => $x ) {
					if ( property_exists( $props, (string) $k ) ) continue;
					if ( false === $ap ) $errs[] = "$path: thuộc tính lạ \"$k\"";
					elseif ( $ap instanceof stdClass ) self::validate( $root, $ap, $x, "$path.$k", $errs );
				}
			}
		}
		if ( isset( $schema->allOf ) ) foreach ( $schema->allOf as $s ) self::validate( $root, $s, $value, $path, $errs );
		if ( isset( $schema->anyOf ) ) {
			$any = false;
			foreach ( $schema->anyOf as $s ) { $e = array(); if ( ! self::validate( $root, $s, $value, $path, $e ) ) $any = true; }
			if ( ! $any ) $errs[] = "$path: không thoả anyOf";
		}
		return $errs;
	}
}
