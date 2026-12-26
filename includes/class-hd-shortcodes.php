<?php
/**
 * Hungerdining shortcodes.
 *
 * @package Hungerdining
 */

namespace Hungerdining;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HD_Shortcodes {

    /**
     * Register shortcode hooks.
     *
     * @return void
     */
    public function register_hooks() {

        add_action(
            'init',
            array( $this, 'register_shortcodes' )
        );
    }

    /**
     * Register all shortcodes.
     *
     * @return void
     */
    public function register_shortcodes() {

        add_shortcode(
            'hd_recipes',
            array( $this, 'render_recipes' )
        );

        add_shortcode(
            'hd_recipe',
            array( $this, 'render_recipe' )
        );

        add_shortcode(
            'hd_recipe_categories',
            array( $this, 'render_categories' )
        );
    }

    /**
     * Display recipe grid.
     *
     * Example:
     * [hd_recipes limit="6" columns="3"]
     *
     * @param array $attributes Shortcode attributes.
     * @return string
     */
    public function render_recipes( $attributes ) {

        $attributes = shortcode_atts(
            array(
                'limit'    => 6,
                'columns'  => 3,
                'category' => '',
                'cuisine'  => '',
                'tag'      => '',
                'orderby'  => 'date',
                'order'    => 'DESC',
            ),
            $attributes,
            'hd_recipes'
        );

        return HD_Recipe_Renderer::render_grid( $attributes );
    }

    /**
     * Display one recipe card.
     *
     * Example:
     * [hd_recipe id="123"]
     *
     * @param array $attributes Shortcode attributes.
     * @return string
     */
    public function render_recipe( $attributes ) {

        $attributes = shortcode_atts(
            array(
                'id' => 0,
            ),
            $attributes,
            'hd_recipe'
        );

        $recipe_id = absint( $attributes['id'] );

        if ( ! $recipe_id ) {
            return '';
        }

        return HD_Recipe_Renderer::render_recipe_card(
            $recipe_id
        );
    }

    /**
     * Display recipe taxonomy links.
     *
     * Example:
     * [hd_recipe_categories taxonomy="hd_recipe_category"]
     *
     * @param array $attributes Shortcode attributes.
     * @return string
     */
    public function render_categories( $attributes ) {

        $attributes = shortcode_atts(
            array(
                'taxonomy'   => 'hd_recipe_category',
                'hide_empty' => '1',
                'show_count' => '0',
            ),
            $attributes,
            'hd_recipe_categories'
        );

        return HD_Recipe_Renderer::render_categories(
            $attributes
        );
    }
}
