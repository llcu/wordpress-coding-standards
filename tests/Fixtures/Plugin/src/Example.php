<?php

namespace LLCU\Example;

use LLCU\Example\Head\Hooks;
use LLCU\Example\Head\Organizer;
use LLCU\Example\Head\WpOptions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Composition root: builds every module and wires its hooks.
 *
 * @since 1.0.0
 */
final class Example {

	/**
	 * Builds each module and registers its hooks.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function hooks(): void {
		$options = new WpOptions();

		new Hooks( new Organizer( $options ), $options )->hooks();
	}
}
