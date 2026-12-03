<?php

namespace LLCU\Example\Head;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Orders the tags printed in the head.
 *
 * @since 1.0.0
 */
final class Organizer {

	/**
	 * The option that holds the position of must-have tags.
	 *
	 * @since 1.0.0
	 */
	public const string OPTION = 'llcu_example_position';

	/**
	 * Builds the organizer.
	 *
	 * @since 1.0.0
	 *
	 * @param Options $options The plugin's options.
	 */
	public function __construct(
		private readonly Options $options,
	) {}

	/**
	 * Moves the must-have tags to the stored position.
	 *
	 * @since 1.0.0
	 *
	 * @param list<string> $tags The tags in their printed order.
	 *
	 * @return list<string>
	 */
	public function organize( array $tags ): array {
		if ( [] === $tags ) {
			return $tags;
		}

		$must_have = array_values( array_filter( $tags, static fn( string $tag ): bool => str_contains( $tag, 'charset' ) ) );
		$others    = array_values( array_diff( $tags, $must_have ) );
		$position  = Position::from_value( $this->options->get( self::OPTION ) );

		return match ( $position ) {
			Position::Top    => [ ...$must_have, ...$others ],
			Position::Bottom => [ ...$others, ...$must_have ],
		};
	}

	/**
	 * Returns the label of the stored position, or a fallback when none is stored.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function label(): string {
		$stored = $this->options->get( self::OPTION );

		return is_string( $stored ) && '' !== $stored ? $stored : __( 'Bottom', 'llcu-example' );
	}

	/**
	 * Finds the first tag that mentions a name.
	 *
	 * @since 1.0.0
	 *
	 * @param list<string> $tags The tags.
	 * @param string       $name The name to look for.
	 *
	 * @return string
	 */
	public function find( array $tags, string $name ): string {
		return array_find( $tags, static fn( string $tag ): bool => str_contains( $tag, $name ) ) ?: '';
	}
}
