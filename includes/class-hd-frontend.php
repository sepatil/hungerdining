<?php
/**
 * Frontend controller.
 *
 * @package Hungerdining
 */

namespace Hungerdining;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HD_Frontend {

    /**
     * Register frontend hooks.
     *
     * @return void
     */
    public function register_hooks() {

        add_filter(
            'template_include',
            array( $this, 'load_recipe_template' ),
            99
        );

        add_action(
            'wp_enqueue_scripts',
            array( $this, 'enqueue_frontend_assets' )
        );

        add_action(
            'pre_get_posts',
            array( $this, 'modify_recipe_archive_query' )
        );
    }

    /**
     * Load Hungerdining templates.
     *
     * Theme overrides are supported in:
     * your-theme/hungerdining/
     *
     * @param string $template Current template.
     * @return string
     */
    public function load_recipe_template( $template ) {

        if ( is_singular( 'hd_recipe' ) ) {
            return $this->locate_recipe_template( 'single-hd_recipe.php' );
        }

        if ( is_post_type_archive( 'hd_recipe' ) ) {
            return $this->locate_recipe_template( 'archive-hd_recipe.php' );
        }

        if (
            is_tax(
                array(
                    'hd_recipe_category',
                    'hd_cuisine',
                    'hd_recipe_tag',
                )
            )
        ) {

            $term = get_queried_object();

            if ( isset( $term->taxonomy ) ) {

                $taxonomy_template = 'taxonomy-' .
                    sanitize_file_name( $term->taxonomy ) .
                    '.php';

                $located = $this->locate_recipe_template( $taxonomy_template );

                if ( $located ) {
                    return $located;
                }
            }

            return $this->locate_recipe_template( 'archive-hd_recipe.php' );
        }

        return $template;
    }

    /**
     * Find a theme override or plugin template.
     *
     * @param string $template_name Template filename.
     * @return string|false
     */
    private function locate_recipe_template( $template_name ) {

        $theme_template = locate_template(
            array(
                'hungerdining/' . $template_name,
            ),
            false,
            false
        );

        if ( ! empty( $theme_template ) ) {
            return $theme_template;
        }

        $plugin_template = HUNGERDINING_PATH .
            'templates/' .
            $template_name;

        if ( file_exists( $plugin_template ) ) {
            return $plugin_template;
        }

        return false;
    }

    /**
     * Load frontend stylesheet on recipe pages only.
     *
     * @return void
     */

/**
 * Load frontend stylesheet on recipe pages,
 * shortcode pages and recipe block pages.
 *
 * @return void
 */
public function enqueue_frontend_assets() {

    /*
     * Existing recipe archive and single templates.
     */
    $is_recipe_page = (
        is_singular( 'hd_recipe' ) ||
        is_post_type_archive( 'hd_recipe' ) ||
        is_tax(
            array(
                'hd_recipe_category',
                'hd_cuisine',
                'hd_recipe_tag',
            )
        )
    );

    /*
     * Detect recipe shortcodes and blocks inside
     * normal WordPress pages and posts.
     */
    $has_recipe_embed = false;

    if ( is_singular() ) {

        $current_post = get_queried_object();

        if ( $current_post instanceof \WP_Post ) {

            /*
             * Shortcodes.
             */
            $shortcodes = array(
                'hd_recipes',
                'hd_recipe',
                'hd_recipe_categories',
            );

            foreach ( $shortcodes as $shortcode ) {

                if (
                    has_shortcode(
                        $current_post->post_content,
                        $shortcode
                    )
                ) {
                    $has_recipe_embed = true;
                    break;
                }
            }

            /*
             * Gutenberg blocks.
             */
            if ( ! $has_recipe_embed ) {

                $blocks = array(
                    'hungerdining/recipe-grid',
                    'hungerdining/recipe-card',
                    'hungerdining/recipe-categories',
                );

                foreach ( $blocks as $block_name ) {

                    if (
                        has_block(
                            $block_name,
                            $current_post
                        )
                    ) {
                        $has_recipe_embed = true;
                        break;
                    }
                }
            }
        }
    }

    /*
     * Do not load CSS on unrelated pages.
     */
    if ( ! $is_recipe_page && ! $has_recipe_embed ) {
        return;
    }

    wp_enqueue_style(
        'hd-frontend',
        HUNGERDINING_URL . 'assets/css/hd-frontend.css',
        array(),
        HUNGERDINING_VERSION
    );
}


    /**
     * Set the number of recipes shown per archive page.
     *
     * @param WP_Query $query Query instance.
     * @return void
     */
    public function modify_recipe_archive_query( $query ) {

        if ( is_admin() || ! $query->is_main_query() ) {
            return;
        }

        $is_recipe_archive = (
            $query->is_post_type_archive( 'hd_recipe' ) ||
            $query->is_tax(
                array(
                    'hd_recipe_category',
                    'hd_cuisine',
                    'hd_recipe_tag',
                )
            )
        );

        if ( $is_recipe_archive ) {
            $query->set( 'posts_per_page', 9 );
        }
    }
}
