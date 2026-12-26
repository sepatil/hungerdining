<?php
/**
 * Plugin Name: Hungerdining
 * Plugin URI: https://example.com/hungerdining
 * Description: An advanced recipe management and food blogging plugin for WordPress.
 * Version: 1.0.0
 * Author: Hungerdining
 * Text Domain: hungerdining
 * Domain Path: /languages
 * Requires at least: 6.4
 * Requires PHP: 7.4
 */

namespace Hungerdining;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'HUNGERDINING_VERSION', '1.0.0' );
define( 'HUNGERDINING_PATH', plugin_dir_path( __FILE__ ) );
define( 'HUNGERDINING_URL', plugin_dir_url( __FILE__ ) );
define( 'HUNGERDINING_FILE', __FILE__ );

// Core classes.
require_once HUNGERDINING_PATH . 'includes/class-hd-loader.php';
require_once HUNGERDINING_PATH . 'includes/class-hd-plugin.php';
require_once HUNGERDINING_PATH . 'includes/class-hd-activator.php';
require_once HUNGERDINING_PATH . 'includes/class-hd-deactivator.php';

// Recipe management classes.
require_once HUNGERDINING_PATH . 'includes/class-hd-post-type.php';
require_once HUNGERDINING_PATH . 'includes/class-hd-taxonomies.php';
require_once HUNGERDINING_PATH . 'includes/class-hd-recipe-meta.php';

require_once HUNGERDINING_PATH . 'includes/class-hd-recipe-ingredients.php';
require_once HUNGERDINING_PATH . 'includes/class-hd-recipe-steps.php';
require_once HUNGERDINING_PATH . 'includes/class-hd-recipe-nutrition.php';

require_once HUNGERDINING_PATH . 'includes/class-hd-admin.php';

require_once HUNGERDINING_PATH . 'includes/class-hd-recipe-data.php';
require_once HUNGERDINING_PATH . 'includes/class-hd-frontend.php';

require_once HUNGERDINING_PATH . 'includes/class-hd-recipe-renderer.php';
require_once HUNGERDINING_PATH . 'includes/class-hd-shortcodes.php';
require_once HUNGERDINING_PATH . 'includes/class-hd-blocks.php';


// Activation.
register_activation_hook(
    __FILE__,
    array( HD_Activator::class, 'activate' )
);

// Deactivation.
register_deactivation_hook(
    __FILE__,
    array( HD_Deactivator::class, 'deactivate' )
);

// Initialize plugin.
function hungerdining_run() {

    $plugin = new HD_Plugin();

    $plugin->run();
}

hungerdining_run();
