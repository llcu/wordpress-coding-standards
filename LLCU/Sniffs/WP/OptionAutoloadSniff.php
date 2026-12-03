<?php

namespace LLCU\Sniffs\WP;

use PHPCSUtils\Utils\PassedParameters;
use WordPressCS\WordPress\AbstractFunctionParameterSniff;

/**
 * Reports `add_option()` and `update_option()` calls without an explicit autoload flag.
 *
 * @since 1.0.0
 */
final class OptionAutoloadSniff extends AbstractFunctionParameterSniff {

	/**
	 * The position of the autoload parameter in each function.
	 *
	 * @since 1.0.0
	 */
	private const array AUTOLOAD_POSITION = [
		'add_option'    => 4,
		'update_option' => 3,
	];

	/**
	 * The group name WPCS uses for this sniff's functions.
	 *
	 * @since 1.0.0
	 *
	 * @var string
	 */
	protected $group_name = 'option_autoload'; // phpcs:ignore SlevomatCodingStandard.TypeHints.PropertyTypeHint.MissingNativeTypeHint -- The parent declares it untyped.

	/**
	 * The functions this sniff checks.
	 *
	 * @since 1.0.0
	 *
	 * @var array<string, bool>
	 */
	protected $target_functions = [ // phpcs:ignore SlevomatCodingStandard.TypeHints.PropertyTypeHint.MissingNativeTypeHint -- The parent declares it untyped.
		'add_option'    => true,
		'update_option' => true,
	];

	/**
	 * Reports the call when it leaves out the autoload argument.
	 *
	 * @since 1.0.0
	 *
	 * @param int                                     $stack_ptr       The position of the function name.
	 * @param string                                  $group_name      The group the function belongs to.
	 * @param string                                  $matched_content The function name as written.
	 * @param array<int|string, array<string, mixed>> $parameters      The call's parameters.
	 *
	 * @return void
	 */
	#[\Override]
	public function process_parameters( $stack_ptr, $group_name, $matched_content, $parameters ): void {
		$function = strtolower( $matched_content );
		$autoload = PassedParameters::getParameterFromStack( $parameters, self::AUTOLOAD_POSITION[ $function ], 'autoload' );

		if ( false !== $autoload ) {
			return;
		}

		$this->phpcsFile->addError(
			'Pass the autoload flag to %s() explicitly: true for an option every request reads, false otherwise.',
			$stack_ptr,
			'Missing',
			[ $function ]
		);
	}
}
