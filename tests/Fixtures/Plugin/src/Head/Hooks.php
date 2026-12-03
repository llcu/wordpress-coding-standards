<?php

namespace LLCU\Example\Head;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires the head module into WordPress.
 *
 * @since 1.0.0
 */
final class Hooks {

	/**
	 * Builds the hooks.
	 *
	 * @since 1.0.0
	 *
	 * @param Organizer $organizer Orders the head's tags.
	 * @param Options   $options   The plugin's options.
	 */
	public function __construct(
		private readonly Organizer $organizer,
		private readonly Options $options,
	) {}

	/**
	 * Registers the module's hooks.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function hooks(): void {
		add_filter( 'llcu_example_head_tags', $this->organizer->organize( ... ) );
		add_action( 'wp_head', $this->print_label( ... ), 1 );
		add_action( 'llcu_example_reset', $this->reset( ... ) );
	}

	/**
	 * Prints the stored position as an HTML comment, on singular pages only.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function print_label(): void {
		if ( ! is_singular() ) {
			return;
		}

		printf( "<!-- %s -->\n", esc_html( $this->organizer->label() ) );
	}

	/**
	 * Resets the stored position.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function reset(): void {
		$this->options->set( Organizer::OPTION, Position::Bottom->value );
	}
}
