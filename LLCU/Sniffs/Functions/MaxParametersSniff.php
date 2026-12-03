<?php

namespace LLCU\Sniffs\Functions;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Reports functions with more parameters than allowed.
 *
 * More parameters belong in a value object the caller builds. A constructor
 * may take more, because it receives the class's dependencies. A method with
 * `#[\Override]` is skipped: its parent decides the signature.
 *
 * @since 1.0.0
 */
final class MaxParametersSniff implements Sniff {

	/**
	 * The most parameters a function, method or closure may take.
	 *
	 * @since 1.0.0
	 *
	 * @var int
	 */
	public int $max_parameters = 3;

	/**
	 * The most parameters a constructor may take.
	 *
	 * @since 1.0.0
	 *
	 * @var int
	 */
	public int $max_constructor_parameters = 5;

	/**
	 * Returns the tokens this sniff listens for.
	 *
	 * @since 1.0.0
	 *
	 * @return array<int|string>
	 */
	#[\Override]
	public function register(): array {
		return [ T_FUNCTION, T_CLOSURE, T_FN ];
	}

	/**
	 * Reports the function when it declares more parameters than allowed.
	 *
	 * @since 1.0.0
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $stack_ptr  The position of the function keyword.
	 *
	 * @return void
	 */
	#[\Override]
	public function process( File $phpcs_file, $stack_ptr ): void {
		if ( $this->has_override_attribute( $phpcs_file, $stack_ptr ) ) {
			return;
		}

		$count = count( $phpcs_file->getMethodParameters( $stack_ptr ) );
		$limit = $this->find_limit( $phpcs_file, $stack_ptr );

		if ( $count <= $limit ) {
			return;
		}

		$phpcs_file->addError(
			'This function takes %d parameters; the limit is %d. Group them in a value object the caller builds.',
			$stack_ptr,
			'TooMany',
			[ $count, $limit ]
		);
	}

	/**
	 * Returns the parameter limit for the function at `$stack_ptr`.
	 *
	 * @since 1.0.0
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $stack_ptr  The position of the function keyword.
	 *
	 * @return int
	 */
	private function find_limit( File $phpcs_file, int $stack_ptr ): int {
		if ( T_FUNCTION !== $phpcs_file->getTokens()[ $stack_ptr ]['code'] ) {
			return $this->max_parameters;
		}

		$name = $phpcs_file->getDeclarationName( $stack_ptr );

		return '__construct' === strtolower( (string) $name )
			? $this->max_constructor_parameters
			: $this->max_parameters;
	}

	/**
	 * Tells whether the function carries the `#[\Override]` attribute.
	 *
	 * @since 1.0.0
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $stack_ptr  The position of the function keyword.
	 *
	 * @return bool
	 */
	private function has_override_attribute( File $phpcs_file, int $stack_ptr ): bool {
		$tokens = $phpcs_file->getTokens();
		$skip   = Tokens::$emptyTokens + Tokens::$methodPrefixes;
		$ptr    = $phpcs_file->findPrevious( $skip, $stack_ptr - 1, null, true );

		while ( false !== $ptr && T_ATTRIBUTE_END === $tokens[ $ptr ]['code'] ) {
			$opener = $tokens[ $ptr ]['attribute_opener'];

			if ( $this->names_override( $tokens, $opener, $ptr ) ) {
				return true;
			}

			$ptr = $phpcs_file->findPrevious( $skip, $opener - 1, null, true );
		}

		return false;
	}

	/**
	 * Tells whether one of the attributes in the group between `$opener` and `$closer` is `Override`.
	 *
	 * Only attribute names count: `#[Foo( Override::class )]` is not an override.
	 *
	 * @since 1.0.0
	 *
	 * @param array<int, array<string, mixed>> $tokens The file's tokens.
	 * @param int                              $opener The position of `#[`.
	 * @param int                              $closer The position of `]`.
	 *
	 * @return bool
	 */
	private function names_override( array $tokens, int $opener, int $closer ): bool {
		$expects_name = true;

		for ( $ptr = $opener + 1; $ptr < $closer; $ptr++ ) {
			$code = $tokens[ $ptr ]['code'];

			if ( T_OPEN_PARENTHESIS === $code && isset( $tokens[ $ptr ]['parenthesis_closer'] ) ) {
				$ptr = $tokens[ $ptr ]['parenthesis_closer'];
				continue;
			}

			if ( T_COMMA === $code ) {
				$expects_name = true;
				continue;
			}

			if ( ! $expects_name || T_NS_SEPARATOR === $code || isset( Tokens::$emptyTokens[ $code ] ) ) {
				continue;
			}

			if ( 'override' === strtolower( $tokens[ $ptr ]['content'] ) ) {
				return true;
			}

			$expects_name = false;
		}

		return false;
	}
}
