<?php

add_option( 'llcu_example', 1 ); // error
add_option( 'llcu_example', 1, '', false );
add_option( 'llcu_example', 1, autoload: true );
update_option( 'llcu_example', 1 ); // error
update_option( 'llcu_example', 1, false );
update_option( option: 'llcu_example', value: 1, autoload: false );
UPDATE_OPTION( 'llcu_example', 1 ); // error
$options->update_option( 'llcu_example', 1 );
get_option( 'llcu_example' );
