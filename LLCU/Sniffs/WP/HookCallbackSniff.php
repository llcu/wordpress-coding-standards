<?php

namespace LLCU\Sniffs\WP;

use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\PassedParameters;
use WordPressCS\WordPress\AbstractFunctionParameterSniff;

/**
 * Reports hook callbacks passed as string or array callables.
 *
 * `add_action()` and `add_filter()` take a first-class callable
 * (`$this->organize_head( ... )`) or a closure. The fixer rewrites the plain
 * shapes: `'function_name'`, `[ $this, 'method' ]`, `[ $object, 'method' ]`,
 * `[ self::class, 'method' ]`, `[ static::class, 'method' ]` and
 * `[ __CLASS__, 'method' ]`.
 *
 * @since 1.0.0
 */
final class HookCallbackSniff extends AbstractFunctionParameterSniff {

	/**
	 * Matches a quoted function or method name.
	 *
	 * @since 1.0.0
	 */
	private const string NAME_PATTERN = '/^([\'"])([A-Za-z_][A-Za-z0-9_]*)\1$/';

	/**
	 * Static receivers of an array callable, mapped to the call prefix that replaces them.
	 *
	 * @since 1.0.0
	 */
	private const array STATIC_PREFIXES = [
		'self::class'   => 'self::',
		'static::class' => 'static::',
		'__CLASS__'     => 'self::',
	];

	/**
	 * Tokens a string callable is built from, besides constant names.
	 *
	 * @since 1.0.0
	 */
	private const array STRING_PARTS = [
		T_CONSTANT_ENCAPSED_STRING => true,
		T_DOUBLE_QUOTED_STRING     => true,
		T_STRING_CONCAT            => true,
		T_NS_C                     => true,
		T_CLASS_C                  => true,
		T_NS_SEPARATOR             => true,
		T_DOUBLE_COLON             => true,
	];

	/**
	 * The group name WPCS uses for this sniff's functions.
	 *
	 * @since 1.0.0
	 *
	 * @var string
	 */
	protected $group_name = 'hook_callback'; // phpcs:ignore SlevomatCodingStandard.TypeHints.PropertyTypeHint.MissingNativeTypeHint -- The parent declares it untyped.

	/**
	 * The functions whose callback this sniff checks.
	 *
	 * @since 1.0.0
	 *
	 * @var array<string, bool>
	 */
	protected $target_functions = [ // phpcs:ignore SlevomatCodingStandard.TypeHints.PropertyTypeHint.MissingNativeTypeHint -- The parent declares it untyped.
		'add_action' => true,
		'add_filter' => true,
	];

	/**
	 * Reports the callback when it is a string or an array callable.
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
		$callback = PassedParameters::getParameterFromStack( $parameters, 2, 'callback' );

		if ( false === $callback ) {
			return;
		}

		$first = $this->phpcsFile->findNext( Tokens::$emptyTokens, $callback['start'], $callback['end'] + 1, true );

		if ( false === $first ) {
			return;
		}

		$code = $this->tokens[ $first ]['code'];

		if ( T_OPEN_SHORT_ARRAY === $code || T_ARRAY === $code ) {
			$this->report( $callback, $first, 'array' );
			return;
		}

		if ( ! $this->is_string_callable( $callback, $first ) ) {
			return;
		}

		$this->report( $callback, $first, 'string' );
	}

	/**
	 * Tells whether the callback is a string: a quoted name or a concatenation such as `__NAMESPACE__ . '\boot'`.
	 *
	 * Every token must be a string, a concatenation, a magic constant or a constant name, so closures and
	 * calls that concatenate inside are not strings.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $callback The callback parameter.
	 * @param int                  $first    The position of the callback's first token.
	 *
	 * @return bool
	 */
	private function is_string_callable( array $callback, int $first ): bool {
		for ( $ptr = $first; $ptr <= $callback['end']; $ptr++ ) {
			if ( ! $this->is_string_part( $ptr ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Tells whether the token at `$ptr` can be part of a string callable.
	 *
	 * @since 1.0.0
	 *
	 * @param int $ptr The position of the token.
	 *
	 * @return bool
	 */
	private function is_string_part( int $ptr ): bool {
		$code = $this->tokens[ $ptr ]['code'];

		if ( isset( self::STRING_PARTS[ $code ] ) || isset( Tokens::$emptyTokens[ $code ] ) ) {
			return true;
		}

		if ( T_STRING !== $code ) {
			return false;
		}

		$next = $this->phpcsFile->findNext( Tokens::$emptyTokens, $ptr + 1, null, true );

		return false === $next || T_OPEN_PARENTHESIS !== $this->tokens[ $next ]['code'];
	}

	/**
	 * Adds the error, and fixes the callback when a replacement is known.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $callback The callback parameter.
	 * @param int                  $first    The position of the callback's first token.
	 * @param string               $shape    The callable's shape: string or array.
	 *
	 * @return void
	 */
	private function report( array $callback, int $first, string $shape ): void {
		$message     = 'Pass the hook callback as a first-class callable (such as $this->method( ... )) or a closure, not as a %s callable.';
		$code        = ucfirst( $shape ) . 'Callable';
		$replacement = 'array' === $shape ? $this->build_array_replacement( $first ) : $this->build_string_replacement( $callback );

		if ( null === $replacement ) {
			$this->phpcsFile->addError( $message, $first, $code, [ $shape ] );
			return;
		}

		$fix = $this->phpcsFile->addFixableError( $message, $first, $code, [ $shape ] );

		if ( ! $fix ) {
			return;
		}

		$last = $this->phpcsFile->findPrevious( Tokens::$emptyTokens, $callback['end'], $first, true );

		$this->phpcsFile->fixer->beginChangeset();
		$this->phpcsFile->fixer->replaceToken( $first, $replacement );

		for ( $ptr = $first + 1; $ptr <= $last; $ptr++ ) {
			$this->phpcsFile->fixer->replaceToken( $ptr, '' );
		}

		$this->phpcsFile->fixer->endChangeset();
	}

	/**
	 * Returns the first-class callable for a quoted function name, or null for any other string.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $callback The callback parameter.
	 *
	 * @return string|null
	 */
	private function build_string_replacement( array $callback ): ?string {
		if ( 1 !== preg_match( self::NAME_PATTERN, $callback['clean'], $matches ) ) {
			return null;
		}

		return $matches[2] . '( ... )';
	}

	/**
	 * Returns the first-class callable for a `[ receiver, 'method' ]` array, or null for any other array.
	 *
	 * @since 1.0.0
	 *
	 * @param int $opener The position of the array opener.
	 *
	 * @return string|null
	 */
	private function build_array_replacement( int $opener ): ?string {
		$items = PassedParameters::getParameters( $this->phpcsFile, $opener );

		if ( 2 !== count( $items ) || ! isset( $items[1], $items[2] ) ) {
			return null;
		}

		if ( 1 !== preg_match( self::NAME_PATTERN, $items[2]['clean'], $matches ) ) {
			return null;
		}

		$prefix = $this->find_call_prefix( $items[1]['clean'] );

		return null === $prefix ? null : $prefix . $matches[2] . '( ... )';
	}

	/**
	 * Returns the call prefix (`$this->`, `self::`) for an array callable's receiver, or null when it is not a plain one.
	 *
	 * @since 1.0.0
	 *
	 * @param string $receiver The receiver as written.
	 *
	 * @return string|null
	 */
	private function find_call_prefix( string $receiver ): ?string {
		if ( 1 === preg_match( '/^\$[A-Za-z_][A-Za-z0-9_]*$/', $receiver ) ) {
			return $receiver . '->';
		}

		return self::STATIC_PREFIXES[ $receiver ] ?? null;
	}
}
