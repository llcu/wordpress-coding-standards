<?php

namespace LLCU\Sniffs\ControlStructures;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * Reports `else` and `elseif`: the exceptional case returns early instead.
 *
 * Templates may branch with the alternative syntax (`else :`), so it is allowed.
 *
 * @since 1.0.0
 */
final class DisallowElseSniff implements Sniff {

	/**
	 * Returns the tokens this sniff listens for.
	 *
	 * @since 1.0.0
	 *
	 * @return array<int|string>
	 */
	#[\Override]
	public function register(): array {
		return [ T_ELSE, T_ELSEIF ];
	}

	/**
	 * Reports an `else` or `elseif` written with braces or without any.
	 *
	 * @since 1.0.0
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $stack_ptr  The position of the `else` or `elseif` token.
	 *
	 * @return void
	 */
	#[\Override]
	public function process( File $phpcs_file, $stack_ptr ): void {
		$tokens = $phpcs_file->getTokens();
		$opener = $tokens[ $stack_ptr ]['scope_opener'] ?? null;

		if ( null !== $opener && T_COLON === $tokens[ $opener ]['code'] ) {
			return;
		}

		$phpcs_file->addError(
			'Use a guard clause instead of "%s": handle the exceptional case first and return early.',
			$stack_ptr,
			'Found',
			[ $tokens[ $stack_ptr ]['content'] ]
		);
	}
}
