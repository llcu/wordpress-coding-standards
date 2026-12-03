<?php

namespace LLCU\Sniffs\Commenting;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Reports `phpcs:ignore` and `phpcs:disable` annotations without sniff codes or without a reason.
 *
 * The expected form is `// phpcs:ignore Exact.Sniff.Code -- Reason.`
 *
 * PHPCS silences every sniff on a line that holds only an annotation, so the
 * error lands on the next line of code. An annotation without sniff codes
 * silences that line too, so its error lands on the file's first line, or on
 * the annotation itself when it sits on line 1. Both messages name the
 * annotation's line.
 *
 * @since 1.0.0
 */
final class PhpcsIgnoreReasonSniff implements Sniff {

	/**
	 * Splits an annotation into its sniff codes and its reason.
	 *
	 * @since 1.0.0
	 */
	private const string PATTERN = '/phpcs:(?<type>ignore|disable)\b(?<codes>[^-]*)(?:--(?<reason>.*))?/i';

	/**
	 * Returns the tokens this sniff listens for.
	 *
	 * @since 1.0.0
	 *
	 * @return array<int|string>
	 */
	#[\Override]
	public function register(): array {
		return [ T_PHPCS_IGNORE, T_PHPCS_DISABLE ];
	}

	/**
	 * Reports the annotation when it names no sniff or gives no reason.
	 *
	 * @since 1.0.0
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $stack_ptr  The position of the annotation.
	 *
	 * @return void
	 */
	#[\Override]
	public function process( File $phpcs_file, $stack_ptr ): void {
		$token = $phpcs_file->getTokens()[ $stack_ptr ];

		if ( 1 !== preg_match( self::PATTERN, $token['content'], $matches ) ) {
			return;
		}

		$type = strtolower( $matches['type'] );

		if ( '' === trim( $matches['codes'] ) ) {
			$phpcs_file->addError(
				'The phpcs:%s on line %d names no sniff, so it silences every sniff. Name the exact sniff: phpcs:%s Exact.Sniff.Code -- Reason.',
				1 === $token['line'] ? $stack_ptr : 0,
				'MissingSniffCode',
				[ $type, $token['line'], $type ]
			);

			return;
		}

		if ( '' !== trim( $matches['reason'] ?? '', " \t\n\r\0\x0B*/" ) ) {
			return;
		}

		$phpcs_file->addError(
			'The phpcs:%s on line %d gives no reason. Add one after the sniff codes: phpcs:%s Exact.Sniff.Code -- Reason.',
			$this->find_report_position( $phpcs_file, $stack_ptr ),
			'MissingReason',
			[ $type, $token['line'], $type ]
		);
	}

	/**
	 * Returns where an error about the annotation stays visible.
	 *
	 * A trailing annotation shares its line with code, which PHPCS still checks.
	 * An annotation on its own line silences that line, so the error goes on
	 * the next line of code.
	 *
	 * @since 1.0.0
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $stack_ptr  The position of the annotation.
	 *
	 * @return int
	 */
	private function find_report_position( File $phpcs_file, int $stack_ptr ): int {
		$tokens = $phpcs_file->getTokens();
		$line   = $tokens[ $stack_ptr ]['line'];
		$skip   = Tokens::$emptyTokens + [ T_OPEN_TAG => T_OPEN_TAG ];
		$before = $phpcs_file->findPrevious( $skip, $stack_ptr - 1, null, true );

		if ( false !== $before && $tokens[ $before ]['line'] === $line ) {
			return $stack_ptr;
		}

		for ( $ptr = $stack_ptr + 1; isset( $tokens[ $ptr ] ); $ptr++ ) {
			if ( $tokens[ $ptr ]['line'] > $line && ! isset( Tokens::$emptyTokens[ $tokens[ $ptr ]['code'] ] ) ) {
				return $ptr;
			}
		}

		return $stack_ptr;
	}
}
