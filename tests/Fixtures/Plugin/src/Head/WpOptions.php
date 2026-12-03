<?php

namespace LLCU\Example\Head;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Options stored with the WordPress options API.
 *
 * @since 1.0.0
 */
final class WpOptions implements Options {

	/**
	 * Returns the stored value of an option, or null when it is missing.
	 *
	 * @since 1.0.0
	 *
	 * @param string $name The option name.
	 *
	 * @return mixed
	 */
	#[\Override]
	public function get( string $name ): mixed {
		return get_option( $name, null );
	}

	/**
	 * Stores an option that is not autoloaded.
	 *
	 * @since 1.0.0
	 *
	 * @param string $name  The option name.
	 * @param mixed  $value The value to store.
	 *
	 * @return void
	 */
	#[\Override]
	public function set( string $name, mixed $value ): void {
		update_option( $name, $value, false );
	}
}
