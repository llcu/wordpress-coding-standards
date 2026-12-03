<?php

function three( $a, $b, $c ) {}

function four( $a, $b, $c, $d ) {} // error

$closure = static function ( $a, $b, $c, $d ) {}; // error

$arrow = static fn( $a, $b, $c, $d ) => $a; // error

final class Example extends Base {

	public function __construct( $a, $b, $c, $d, $e ) {}

	public function method( $a, $b, $c, $d ) {} // error

	#[\Override]
	public function inherited( $a, $b, $c, $d ) {}

	#[Override]
	final public static function also_inherited( $a, $b, $c, $d ) {}

	#[Deprecated]
	public function deprecated( $a, $b, $c, $d ) {} // error

	#[Foo( Override::class )]
	public function argument_only( $a, $b, $c, $d ) {} // error

	#[Foo, \Override]
	public function in_a_group( $a, $b, $c, $d ) {}
}

final class Big {

	public function __construct( $a, $b, $c, $d, $e, $f ) {} // error
}
