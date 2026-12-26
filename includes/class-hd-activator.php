<?php

namespace Hungerdining;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HD_Activator {

    /**
     * Activate Hungerdining.
     */
    public static function activate() {

        // Register the recipe post type.
        $recipe = new HD_Post_Type();

        $recipe->register_post_type();

        // Register recipe taxonomies.
        $taxonomies = new HD_Taxonomies();

        $taxonomies->register_taxonomies();

        // Save plugin version.
        add_option(
            'hungerdining_version',
            HUNGERDINING_VERSION
        );

        // Save database version.
        add_option(
            'hungerdining_db_version',
            '1.0.0'
        );

        // Generate rewrite rules.
        flush_rewrite_rules();
    }
}
