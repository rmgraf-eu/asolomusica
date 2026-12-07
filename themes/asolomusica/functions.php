<?php
/**
 * Asolo Musica — functions
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'AM_VERSION', '1.3.3' );
define( 'AM_DIR', get_template_directory() );
define( 'AM_URI', get_template_directory_uri() );

require AM_DIR . '/am-config.php';
require AM_DIR . '/am-helpers.php';
require AM_DIR . '/am-setup.php';
require AM_DIR . '/am-events.php';
require AM_DIR . '/am-admin-meta.php';
require AM_DIR . '/am-customizer.php';
require AM_DIR . '/am-patterns.php';
require AM_DIR . '/am-calendar.php';
