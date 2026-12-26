<?php
/**
 * Main Plugin Class.
 *
 * @package Hungerdining
 */

namespace Hungerdining;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HD_Plugin {

    protected $loader;

    protected $post_type;

    protected $taxonomies;

    protected $recipe_meta;

    protected $recipe_ingredients;

    protected $recipe_steps;

    protected $recipe_nutrition;

    protected $admin;

    protected $frontend;

    protected $shortcodes;

    protected $blocks;

    /**
     * Initialize the plugin.
     */
    public function __construct() {

        $this->loader             = new HD_Loader();
        $this->post_type          = new HD_Post_Type();
        $this->taxonomies         = new HD_Taxonomies();
        $this->recipe_meta        = new HD_Recipe_Meta();
        $this->recipe_ingredients = new HD_Recipe_Ingredients();
        $this->recipe_steps       = new HD_Recipe_Steps();
        $this->recipe_nutrition   = new HD_Recipe_Nutrition();
        $this->admin = new HD_Admin();
          // Register admin menu and admin assets.
        $this->admin->register_hooks();

        $this->define_common_hooks();
        $this->define_recipe_hooks();
        $this->define_taxonomy_hooks();
        $this->define_admin_hooks();
        $this->define_recipe_meta_hooks();
        $this->define_ingredient_hooks();
        $this->define_recipe_steps_hooks();
        $this->define_nutrition_hooks();

        $this->frontend = new HD_Frontend();
        $this->frontend->register_hooks();

        /*
        * Stage 9: Shortcodes.
        */
        $this->shortcodes = new HD_Shortcodes();
        $this->shortcodes->register_hooks();

        /*
        * Stage 9: Gutenberg blocks.
        */
        $this->blocks = new HD_Blocks();
        $this->blocks->register_hooks();


    }

    /**
     * Register common hooks.
     */
    private function define_common_hooks() {

        $this->loader->add_action(
            'init',
            $this,
            'load_textdomain'
        );
    }

    /**
     * Register recipe post type hooks.
     */
    private function define_recipe_hooks() {

        $this->loader->add_action(
            'init',
            $this->post_type,
            'register_post_type'
        );

        $this->loader->add_filter(
            'manage_hd_recipe_posts_columns',
            $this->post_type,
            'set_custom_columns'
        );

        $this->loader->add_action(
            'manage_hd_recipe_posts_custom_column',
            $this->post_type,
            'render_custom_columns',
            10,
            2
        );
    }

    /**
     * Register taxonomy hooks.
     */
    private function define_taxonomy_hooks() {

        $this->loader->add_action(
            'init',
            $this->taxonomies,
            'register_taxonomies'
        );
    }

    /**
     * Register admin filtering hooks.
     */
    private function define_admin_hooks() {

        $this->loader->add_action(
            'restrict_manage_posts',
            $this->post_type,
            'render_admin_filters',
            10,
            2
        );

        $this->loader->add_action(
            'pre_get_posts',
            $this->post_type,
            'filter_admin_recipes'
        );
    }

    /**
     * Register Stage 3 recipe metadata hooks.
     */
    private function define_recipe_meta_hooks() {

        $this->loader->add_action(
            'init',
            $this->recipe_meta,
            'register_meta_fields'
        );

        $this->loader->add_action(
            'add_meta_boxes_hd_recipe',
            $this->recipe_meta,
            'add_recipe_meta_box'
        );

        $this->loader->add_action(
            'save_post_hd_recipe',
            $this->recipe_meta,
            'save_recipe_meta',
            10,
            2
        );

        $this->loader->add_action(
            'admin_enqueue_scripts',
            $this->recipe_meta,
            'enqueue_admin_assets'
        );
    }

    /**
     * Register Stage 4 ingredient hooks.
     */
    private function define_ingredient_hooks() {

        $this->loader->add_action(
            'init',
            $this->recipe_ingredients,
            'register_meta_fields'
        );

        $this->loader->add_action(
            'add_meta_boxes_hd_recipe',
            $this->recipe_ingredients,
            'add_ingredients_meta_box'
        );

        $this->loader->add_action(
            'save_post_hd_recipe',
            $this->recipe_ingredients,
            'save_ingredients',
            10,
            2
        );

        $this->loader->add_action(
            'admin_enqueue_scripts',
            $this->recipe_ingredients,
            'enqueue_admin_assets'
        );
    }

    /**
     * Register Stage 5 cooking steps hooks.
     */
    private function define_recipe_steps_hooks() {

        $this->loader->add_action(
            'init',
            $this->recipe_steps,
            'register_meta_fields'
        );

        $this->loader->add_action(
            'add_meta_boxes_hd_recipe',
            $this->recipe_steps,
            'add_recipe_steps_meta_box'
        );

        $this->loader->add_action(
            'save_post_hd_recipe',
            $this->recipe_steps,
            'save_recipe_steps',
            10,
            2
        );

        $this->loader->add_action(
            'admin_enqueue_scripts',
            $this->recipe_steps,
            'enqueue_admin_assets'
        );
    }

    /**
     * Register Stage 6 nutrition hooks.
     */
    private function define_nutrition_hooks() {

        // Register nutrition metadata and REST API schema.
        $this->loader->add_action(
            'init',
            $this->recipe_nutrition,
            'register_meta_fields'
        );

        // Display Nutrition Information metabox.
        $this->loader->add_action(
            'add_meta_boxes_hd_recipe',
            $this->recipe_nutrition,
            'add_nutrition_meta_box'
        );

        // Save recipe nutrition information.
        $this->loader->add_action(
            'save_post_hd_recipe',
            $this->recipe_nutrition,
            'save_nutrition',
            10,
            2
        );

        // Load admin styling.
        $this->loader->add_action(
            'admin_enqueue_scripts',
            $this->recipe_nutrition,
            'enqueue_admin_assets'
        );
    }

    /**
     * Load plugin translations.
     */
    public function load_textdomain() {

        load_plugin_textdomain(
            'hungerdining',
            false,
            dirname( plugin_basename( HUNGERDINING_FILE ) ) . '/languages'
        );
    }

    /**
     * Run registered plugin hooks.
     */
    public function run() {

        $this->loader->run();
    }
}
