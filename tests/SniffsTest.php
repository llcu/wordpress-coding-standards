<?php

namespace LLCU\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Runs PHPCS on the fixtures and compares what it reports with the `// error` markers.
 */
final class SniffsTest extends TestCase {

	private const string BIN      = __DIR__ . '/../vendor/bin/';
	private const string FIXTURES = __DIR__ . '/Fixtures/';

	/**
	 * Each custom sniff, keyed by its fixture name.
	 *
	 * @return array<string, array{string}>
	 */
	public static function sniffs(): array {
		return [
			'DisallowElse'          => [ 'LLCU.ControlStructures.DisallowElse' ],
			'DisallowNestedTernary' => [ 'LLCU.Operators.DisallowNestedTernary' ],
			'MaxParameters'         => [ 'LLCU.Functions.MaxParameters' ],
			'HookCallback'          => [ 'LLCU.WP.HookCallback' ],
			'OptionAutoload'        => [ 'LLCU.WP.OptionAutoload' ],
			'PhpcsIgnoreReason'     => [ 'LLCU.Commenting.PhpcsIgnoreReason' ],
		];
	}

	#[DataProvider( 'sniffs' )]
	public function test_it_reports_exactly_the_lines_marked_as_errors( string $sniff ): void {
		$fixture = self::FIXTURES . self::fixture_name( $sniff ) . '.inc';

		$this->assertSame( self::marked_lines( $fixture ), self::reported_lines( $sniff, $fixture ) );
	}

	public function test_the_hook_callback_fixer_rewrites_plain_callables(): void {
		$base = tempnam( sys_get_temp_dir(), 'llcu' );
		$copy = $base . '.inc';

		copy( self::FIXTURES . 'HookCallback.inc', $copy );
		self::run_command( 'phpcbf', [ '-q', '--standard=LLCU', '--sniffs=LLCU.WP.HookCallback', $copy ] );

		try {
			$this->assertFileEquals( self::FIXTURES . 'HookCallback.inc.fixed', $copy );
		} finally {
			unlink( $base );
			unlink( $copy );
		}
	}

	public function test_the_full_standard_accepts_a_plugin_written_in_house_style(): void {
		$plugin = self::FIXTURES . 'Plugin';
		$output = self::run_command( 'phpcs', [ '-q', '--report=emacs', '--standard=' . $plugin . '/phpcs.xml.dist', $plugin ] );

		$this->assertSame( '', $output );
	}

	/**
	 * Returns the fixture name of a sniff code: its last part.
	 */
	private static function fixture_name( string $sniff ): string {
		$parts = explode( '.', $sniff );

		return end( $parts );
	}

	/**
	 * Returns the lines marked with `// error`, or with `// error-below` on the line above.
	 *
	 * @return list<int>
	 */
	private static function marked_lines( string $fixture ): array {
		$marked = [];

		foreach ( file( $fixture ) as $index => $line ) {
			$below = str_contains( $line, '// error-below' );

			if ( ! $below && ! str_contains( $line, '// error' ) ) {
				continue;
			}

			$marked[] = $below ? $index + 2 : $index + 1;
		}

		return $marked;
	}

	/**
	 * Returns the lines PHPCS reports an error on when only `$sniff` runs.
	 *
	 * @return list<int>
	 */
	private static function reported_lines( string $sniff, string $fixture ): array {
		$output = self::run_command( 'phpcs', [ '-q', '--report=json', '--standard=LLCU', '--sniffs=' . $sniff, $fixture ] );
		$report = json_decode( $output, true, flags: JSON_THROW_ON_ERROR );
		$file   = reset( $report['files'] );
		$lines  = array_unique( array_column( $file['messages'], 'line' ) );

		sort( $lines );

		return $lines;
	}

	/**
	 * Runs a PHPCS binary and returns what it prints.
	 *
	 * @param list<string> $arguments The command's arguments.
	 */
	private static function run_command( string $binary, array $arguments ): string {
		$command = escapeshellarg( self::BIN . $binary ) . ' ' . implode( ' ', array_map( escapeshellarg( ... ), $arguments ) );

		return (string) shell_exec( $command . ' 2>&1' ); // phpcs:ignore Generic.PHP.ForbiddenFunctions.Found -- The suite runs the PHPCS binaries.
	}
}
