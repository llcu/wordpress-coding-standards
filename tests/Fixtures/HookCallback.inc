<?php

add_action( 'init', 'register_things' ); // error
add_action( 'init', [ $this, 'register' ] ); // error
add_filter( 'the_title', array( $this, 'filter_title' ), 20, 2 ); // error
add_filter( 'the_title', [ self::class, 'filter' ] ); // error
add_filter( 'the_title', [ static::class, 'filter' ] ); // error
add_filter( 'the_title', [ __CLASS__, 'filter' ] ); // error
add_action( 'init', [ $registry, 'boot' ] ); // error
add_filter( 'show_admin_bar', '__return_false' ); // error
add_action( 'init', __NAMESPACE__ . '\\boot' ); // error
add_action( 'init', [ $this->registry(), 'boot' ] ); // error
add_action( callback: 'boot', hook_name: 'init' ); // error

add_action( 'init', $this->register( ... ) );
add_action( 'init', register_things( ... ) );
add_action( 'init', static function () {} );
add_action( 'init', static fn() => null );
add_action( 'init', $callback );
$object->add_action( 'init', 'boot' );
remove_action( 'init', 'boot' );
add_filter( 'the_title', static fn( $title ) => $title . ' suffix' );
add_action( 'init', static function () { echo 'a' . 'b'; } );
add_action( 'init', $this->callback_for( 'a' . $b ) );
add_action( 'init', Plugin::PREFIX . 'boot' ); // error
