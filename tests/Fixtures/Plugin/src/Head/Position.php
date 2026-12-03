<?php

namespace LLCU\Example\Head;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where a tag goes in the head.
 *
 * @since 1.0.0
 */
enum Position: string {

	/**
	 * At the top of the head.
	 *
	 * @since 1.0.0
	 */
	case Top = 'top';

	/**
	 * At the bottom of the head.
	 *
	 * @since 1.0.0
	 */
	case Bottom = 'bottom';

	/**
	 * Resolves a stored value, falling back to the bottom for anything unknown.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value The stored value.
	 *
	 * @return self
	 */
	public static function from_value( mixed $value ): self {
		if ( ! is_string( $value ) ) {
			return self::Bottom;
		}

		return self::tryFrom( $value ) ?? self::Bottom;
	}
}
