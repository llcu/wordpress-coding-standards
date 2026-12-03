<?php

if ( $a ) {
	echo 1;
} else { // error
	echo 2;
}

if ( $a ) {
	echo 1;
} elseif ( $b ) { // error
	echo 2;
}

if ( $a ) {
	echo 1;
} else if ( $b ) { // error
	echo 2;
}

if ( $a ) echo 1; else echo 2; // error

if ( $a ) :
	echo 1;
elseif ( $b ) :
	echo 2;
else :
	echo 3;
endif;

if ( $a ) {
	return;
}

echo 4;
