<?php

namespace LLCU\Sniffs\Operators;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Reports a ternary that holds another ternary: one level only.
 *
 * Short ternaries (the Elvis operator `?:`) are not counted, so
 * `$a ?: $b ?: $c` stays allowed. A ternary inside a closure, an arrow
 * function or an anonymous class belongs to that function, not to the
 * expression around it; one inside a `match` arm is nested.
 *
 * @since 1.0.0
 */
final class DisallowNestedTernarySniff implements Sniff {

	/**
	 * Tokens whose body is its own scope, skipped when looking for nested ternaries.
	 *
	 * @since 1.0.0
	 */
	private const array OWN_SCOPES = [
		T_CLOSURE    => true,
		T_FN         => true,
		T_ANON_CLASS => true,
	];

	/**
	 * Tokens that end the expression when walking back from the `?`.
	 *
	 * @since 1.0.0
	 */
	private const array EXPRESSION_START_TOKENS = [
		T_SEMICOLON           => true,
		T_COMMA               => true,
		T_COLON               => true,
		T_DOUBLE_ARROW        => true,
		T_FN_ARROW            => true,
		T_OPEN_TAG            => true,
		T_OPEN_TAG_WITH_ECHO  => true,
		T_RETURN              => true,
		T_ECHO                => true,
		T_PRINT               => true,
		T_YIELD               => true,
		T_YIELD_FROM          => true,
		T_THROW               => true,
		T_CASE                => true,
		T_INLINE_THEN         => true,
		T_INLINE_ELSE         => true,
		T_OPEN_PARENTHESIS    => true,
		T_OPEN_SQUARE_BRACKET => true,
		T_OPEN_SHORT_ARRAY    => true,
		T_OPEN_CURLY_BRACKET  => true,
		T_CLOSE_CURLY_BRACKET => true,
	];

	/**
	 * Tokens that end the expression when walking forward from the `?`.
	 *
	 * @since 1.0.0
	 */
	private const array EXPRESSION_END_TOKENS = [
		T_SEMICOLON            => true,
		T_COMMA                => true,
		T_COLON                => true,
		T_DOUBLE_ARROW         => true,
		T_CLOSE_TAG            => true,
		T_CLOSE_PARENTHESIS    => true,
		T_CLOSE_SQUARE_BRACKET => true,
		T_CLOSE_SHORT_ARRAY    => true,
		T_CLOSE_CURLY_BRACKET  => true,
	];

	/**
	 * Returns the tokens this sniff listens for.
	 *
	 * @since 1.0.0
	 *
	 * @return array<int|string>
	 */
	#[\Override]
	public function register(): array {
		return [ T_INLINE_THEN ];
	}

	/**
	 * Reports the ternary when its expression holds another full ternary.
	 *
	 * @since 1.0.0
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $stack_ptr  The position of the `?` token.
	 *
	 * @return void
	 */
	#[\Override]
	public function process( File $phpcs_file, $stack_ptr ): void {
		if ( $this->is_short_ternary( $phpcs_file, $stack_ptr ) ) {
			return;
		}

		$tokens = $phpcs_file->getTokens();
		$start  = $this->find_start( $tokens, $stack_ptr );
		$end    = $this->find_end( $tokens, $stack_ptr );

		for ( $ptr = $start + 1; $ptr < $end; $ptr++ ) {
			if ( isset( self::OWN_SCOPES[ $tokens[ $ptr ]['code'] ], $tokens[ $ptr ]['scope_closer'] ) ) {
				$ptr = $tokens[ $ptr ]['scope_closer'];
				continue;
			}

			if ( ! $this->is_nested_ternary( $phpcs_file, $stack_ptr, $ptr ) ) {
				continue;
			}

			$phpcs_file->addError(
				'Nested ternary found. Keep ternaries one level deep; use guard clauses, match or a lookup table.',
				$stack_ptr,
				'Found'
			);

			return;
		}
	}

	/**
	 * Tells whether the token at `$ptr` is a full ternary other than the outer one.
	 *
	 * @since 1.0.0
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $outer      The position of the outer `?` token.
	 * @param int  $ptr        The position of the token to check.
	 *
	 * @return bool
	 */
	private function is_nested_ternary( File $phpcs_file, int $outer, int $ptr ): bool {
		$tokens = $phpcs_file->getTokens();

		if ( $ptr === $outer || T_INLINE_THEN !== $tokens[ $ptr ]['code'] ) {
			return false;
		}

		return ! $this->is_short_ternary( $phpcs_file, $ptr );
	}

	/**
	 * Tells whether the `?` at `$ptr` opens a short ternary (`?:`).
	 *
	 * @since 1.0.0
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $ptr        The position of the `?` token.
	 *
	 * @return bool
	 */
	private function is_short_ternary( File $phpcs_file, int $ptr ): bool {
		$next = $phpcs_file->findNext( Tokens::$emptyTokens, $ptr + 1, null, true );

		return false !== $next && T_INLINE_ELSE === $phpcs_file->getTokens()[ $next ]['code'];
	}

	/**
	 * Finds the token just before the expression that holds the `?`.
	 *
	 * Parenthesized and bracketed groups belong to the expression, so the walk jumps over them.
	 *
	 * @since 1.0.0
	 *
	 * @param array<int, array<string, mixed>> $tokens    The file's tokens.
	 * @param int                              $stack_ptr The position of the `?` token.
	 *
	 * @return int
	 */
	private function find_start( array $tokens, int $stack_ptr ): int {
		for ( $ptr = $stack_ptr - 1; $ptr > 0; $ptr-- ) {
			$code = $tokens[ $ptr ]['code'];

			if ( T_CLOSE_PARENTHESIS === $code && isset( $tokens[ $ptr ]['parenthesis_opener'] ) ) {
				$ptr = $tokens[ $ptr ]['parenthesis_opener'];
				continue;
			}

			if ( ( T_CLOSE_SQUARE_BRACKET === $code || T_CLOSE_SHORT_ARRAY === $code ) && isset( $tokens[ $ptr ]['bracket_opener'] ) ) {
				$ptr = $tokens[ $ptr ]['bracket_opener'];
				continue;
			}

			if ( isset( self::EXPRESSION_START_TOKENS[ $code ] ) || isset( Tokens::$assignmentTokens[ $code ] ) ) {
				return $ptr;
			}
		}

		return 0;
	}

	/**
	 * Finds the token just after the expression that holds the `?`.
	 *
	 * @since 1.0.0
	 *
	 * @param array<int, array<string, mixed>> $tokens    The file's tokens.
	 * @param int                              $stack_ptr The position of the `?` token.
	 *
	 * @return int
	 */
	private function find_end( array $tokens, int $stack_ptr ): int {
		$count = count( $tokens );

		for ( $ptr = $stack_ptr + 1; $ptr < $count; $ptr++ ) {
			$closer = $tokens[ $ptr ]['parenthesis_closer'] ?? $tokens[ $ptr ]['bracket_closer'] ?? null;

			if ( null !== $closer && $closer > $ptr ) {
				$ptr = $closer;
				continue;
			}

			if ( isset( self::EXPRESSION_END_TOKENS[ $tokens[ $ptr ]['code'] ] ) ) {
				return $ptr;
			}
		}

		return $count;
	}
}
