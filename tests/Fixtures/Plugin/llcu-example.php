<?php
/**
 * Plugin Name: LLCU Example
 * Description: Fixture plugin: house-style code the LLCU standard must accept.
 * Version:     1.0.0
 * Text Domain: llcu-example
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/vendor/autoload.php';

add_action(
	'plugins_loaded',
	static function (): void {
		new LLCU\Example\Example()->hooks();
	}
);
