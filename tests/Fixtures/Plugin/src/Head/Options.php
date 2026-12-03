<?php

namespace LLCU\Example\Head;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes the plugin's options.
 *
 * @since 1.0.0
 */
interface Options {

	/**
	 * Returns the stored value of an option, or null when it is missing.
	 *
	 * @since 1.0.0
	 *
	 * @param string $name The option name.
	 *
	 * @return mixed
	 */
	public function get( string $name ): mixed;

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
	public function set( string $name, mixed $value ): void;
}
