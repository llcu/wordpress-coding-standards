<?php

$one     = $a ? 'b' : 'c';
$two     = $a ? 'b' : ( $c ? 'd' : 'e' ); // error
$three   = $a ? ( $b ? 'c' : 'd' ) : 'e'; // error
$four    = ( $a ? 'b' : 'c' ) ? 'd' : 'e'; // error
$elvis   = $a ?: 'b';
$chain   = $a ?: $b ?: 'c';
$mixed   = $a ? ( $b ?: 'c' ) : 'd';
$calls   = foo( $a ? 'b' : 'c', $d ? 'e' : 'f' );
$list    = [ $a ? 'b' : 'c', $d ? 'e' : 'f' ];
$map     = [ 'a' => $a ? 'b' : 'c' ];
$closure = $a ? static fn( $x ) => $x : null;
$inner   = $a ? 'b' : array_map( static function ( $x ) {
	return $x ? 1 : 2;
}, $list );

echo $a ? 'b' : 'c';

if ( $a ? $b : $c ) {
	return $d ? 'e' : ( $f ? 'g' : 'h' ); // error
}

$multi = $a
	? 'b' // error
	: ( $c ? 'd' : 'e' );

$arrow = $a ? array_map( static fn( $x ) => $x ? 1 : 2, $list ) : [];
$match = $a ? match ( $b ) { 1 => $c ? 1 : 2, default => 3 } : 4; // error
