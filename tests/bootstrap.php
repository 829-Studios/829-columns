<?php
/**
 * Unit test bootstrap. The converter is plain PHP, so no WordPress is loaded.
 */
define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__ ) . '/vendor/autoload.php';
require dirname( __DIR__ ) . '/includes/class-converter.php';
require dirname( __DIR__ ) . '/includes/class-updates.php';
require dirname( __DIR__ ) . '/includes/class-theme-check.php';
