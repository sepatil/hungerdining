<?php
/**
 * Hungerdining Gutenberg blocks.
 *
 * @package Hungerdining
 */

namespace Hungerdining;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HD_Blocks {

    /**
     * Register hooks.
     *
     * @return void
     */
    public function register_hooks() {

        add_action(
            'init',
            array( $this, 'register_blocks' )
        );
    }

    /**
     * Register JavaScript and Gutenberg blocks.
     *
     * @return void
     */
    public function register_blocks() {

        /*
         * Register block editor JavaScript.
         */
        wp_register_script(
            'hd-blocks',
            HUNGERDINING_URL . 'assets/js/hd-blocks.js',
            array(
                'wp-blocks',
                'wp-element',
                'wp-i18n',
                'wp-components',
                'wp-block-editor',
                'wp-server-side-render',
            ),
            HUNGERDINING_VERSION,
            true
        );

        /*
         * Block 1: Recipe Grid.
         */
        register_block_type(
            'hungerdining/recipe-grid',
            array(
                'api_version'   => 2,
                'editor_script' => 'hd-blocks',

                'attributes' => array(
                    'limit' => array(
                        'type'    => 'integer',
                        'default' => 6,
                    ),
                    'columns' => array(
                        'type'    => 'integer',
                        'default' => 3,
                    ),
                    'category' => array(
                        'type'    => 'string',
                        'default' => '',
                    ),
                    'cuisine' => array(
                        'type'    => 'string',
                        'default' => '',
                    ),
                    'tag' => array(
                        'type'    => 'string',
                        'default' => '',
                    ),
                    'orderby' => array(
                        'type'    => 'string',
                        'default' => 'date',
                    ),
                    'order' => array(
                        'type'    => 'string',
                        'default' => 'DESC',
                    ),
                ),

                'supports' => array(
                    'html'  => false,
                    'align' => array(
                        'wide',
                        'full',
                    ),
                ),

                'render_callback' => array(
                    $this,
                    'render_recipe_grid_block',
                ),
            )
        );

        /*
         * Block 2: Single Recipe Card.
         */
        register_block_type(
            'hungerdining/recipe-card',
            array(
                'api_version'   => 2,
                'editor_script' => 'hd-blocks',

                'attributes' => array(
                    'recipeId' => array(
                        'type'    => 'integer',
                        'default' => 0,
                    ),
                ),

                'supports' => array(
                    'html' => false,
                ),

                'render_callback' => array(
                    $this,
                    'render_recipe_card_block',
                ),
            )
        );

        /*
         * Block 3: Recipe Categories.
         */
        register_block_type(
            'hungerdining/recipe-categories',
            array(
                'api_version'   => 2,
                'editor_script' => 'hd-blocks',

                'attributes' => array(
                    'taxonomy' => array(
                        'type'    => 'string',
                        'default' => 'hd_recipe_category',
                    ),
                    'showCount' => array(
                        'type'    => 'boolean',
                        'default' => false,
                    ),
                    'hideEmpty' => array(
                        'type'    => 'boolean',
                        'default' => true,
                    ),
                ),

                'supports' => array(
                    'html' => false,
                ),

                'render_callback' => array(
                    $this,
                    'render_recipe_categories_block',
                ),
            )
        );
    }

    /**
     * Render recipe grid block.
     *
     * @param array $attributes Block attributes.
     * @param string $content Block content.
     * @param WP_Block|null $block Block instance.
     * @return string
     */
    public function render_recipe_grid_block(
        $attributes,
        $content = '',
        $block = null
    ) {

        $output = HD_Recipe_Renderer::render_grid(
            $attributes
        );

        return sprintf(
            '<div %1$s>%2$s</div>',
            get_block_wrapper_attributes(
                array(
                    'class' => 'hd-block-recipe-grid',
                )
            ),
            $output
        );
    }

    /**
     * Render single recipe card block.
     *
     * @param array $attributes Block attributes.
     * @param string $content Block content.
     * @param WP_Block|null $block Block instance.
     * @return string
     */
    public function render_recipe_card_block(
        $attributes,
        $content = '',
        $block = null
    ) {

        $recipe_id = isset( $attributes['recipeId'] )
            ? absint( $attributes['recipeId'] )
            : 0;

        if ( ! $recipe_id ) {
            return sprintf(
                '<p class="hd-recipe-empty">%s</p>',
                esc_html__(
                    'Select a recipe in the block settings.',
                    'hungerdining'
                )
            );
        }

        $output = HD_Recipe_Renderer::render_recipe_card(
            $recipe_id
        );

        if ( '' === $output ) {
            return sprintf(
                '<p class="hd-recipe-empty">%s</p>',
                esc_html__(
                    'The selected recipe could not be found or is not published.',
                    'hungerdining'
                )
            );
        }

        return sprintf(
            '<div %1$s>%2$s</div>',
            get_block_wrapper_attributes(
                array(
                    'class' => 'hd-block-recipe-card',
                )
            ),
            $output
        );
    }

    /**
     * Render recipe categories block.
     *
     * @param array $attributes Block attributes.
     * @param string $content Block content.
     * @param WP_Block|null $block Block instance.
     * @return string
     */
    public function render_recipe_categories_block(
        $attributes,
        $content = '',
        $block = null
    ) {

        $taxonomy = isset( $attributes['taxonomy'] )
            ? sanitize_key( $attributes['taxonomy'] )
            : 'hd_recipe_category';

        $show_count = isset( $attributes['showCount'] )
            ? (bool) $attributes['showCount']
            : false;

        $hide_empty = isset( $attributes['hideEmpty'] )
            ? (bool) $attributes['hideEmpty']
            : true;

        $output = HD_Recipe_Renderer::render_categories(
            array(
                'taxonomy'   => $taxonomy,
                'show_count' => $show_count,
                'hide_empty' => $hide_empty,
            )
        );

        return sprintf(
            '<div %1$s>%2$s</div>',
            get_block_wrapper_attributes(
                array(
                    'class' => 'hd-block-recipe-categories',
                )
            ),
            $output
        );
    }
}
