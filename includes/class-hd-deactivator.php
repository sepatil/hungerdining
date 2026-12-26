<?php

namespace Hungerdining;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HD_Deactivator {

    /**
     * Deactivate plugin.
     */
    public static function deactivate() {

        // Remove Hungerdining rewrite rules.
        flush_rewrite_rules();

        // Keep recipes, taxonomies and settings intact.
    }
}
