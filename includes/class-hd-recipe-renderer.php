<?php
/**
 * Shared frontend recipe renderer.
 *
 * @package Hungerdining
 */

namespace Hungerdining;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HD_Recipe_Renderer {

    /**
     * Render a recipe grid.
     *
     * @param array $attributes Display settings.
     * @param array $recipe_ids Optional recipe IDs.
     * @return string
     */
    public static function render_grid( $attributes = array(), $recipe_ids = array() ) {

        $defaults = array(
            'limit'    => 6,
            'columns'  => 3,
            'category' => '',
            'cuisine'  => '',
            'tag'      => '',
            'orderby'  => 'date',
            'order'    => 'DESC',
        );

        $attributes = wp_parse_args( $attributes, $defaults );

        $limit = absint( $attributes['limit'] );
        $limit = max( 1, min( 24, $limit ) );

        $columns = absint( $attributes['columns'] );
        $columns = max( 1, min( 4, $columns ) );

        /*
         * Allowed sorting options.
         */
        $allowed_orderby = array(
            'date',
            'title',
            'modified',
            'menu_order',
            'rand',
        );

        $orderby = sanitize_key( $attributes['orderby'] );

        if ( ! in_array( $orderby, $allowed_orderby, true ) ) {
            $orderby = 'date';
        }

        $order = strtoupper( sanitize_text_field( $attributes['order'] ) );

        if ( ! in_array( $order, array( 'ASC', 'DESC' ), true ) ) {
            $order = 'DESC';
        }

        /*
         * Build taxonomy filters.
         */
        $tax_query = array();

        $taxonomy_filters = array(
            'category' => 'hd_recipe_category',
            'cuisine'  => 'hd_cuisine',
            'tag'      => 'hd_recipe_tag',
        );

        foreach ( $taxonomy_filters as $attribute => $taxonomy ) {

            if ( empty( $attributes[ $attribute ] ) ) {
                continue;
            }

            $raw_terms = explode(
                ',',
                (string) $attributes[ $attribute ]
            );

            $terms = array();

            foreach ( $raw_terms as $raw_term ) {

                $slug = sanitize_title( trim( $raw_term ) );

                if ( '' !== $slug ) {
                    $terms[] = $slug;
                }
            }

            if ( empty( $terms ) ) {
                continue;
            }

            $tax_query[] = array(
                'taxonomy' => $taxonomy,
                'field'    => 'slug',
                'terms'    => $terms,
                'operator' => 'IN',
            );
        }

        if ( count( $tax_query ) > 1 ) {
            $tax_query['relation'] = 'AND';
        }

        /*
         * Base WordPress query.
         */
        $query_args = array(
            'post_type'           => 'hd_recipe',
            'post_status'         => 'publish',
            'posts_per_page'      => $limit,
            'orderby'             => $orderby,
            'order'               => $order,
            'ignore_sticky_posts' => true,
            'no_found_rows'       => true,
        );

        if ( ! empty( $tax_query ) ) {
            $query_args['tax_query'] = $tax_query;
        }

        /*
         * If recipe IDs are supplied, display only those recipes.
         */
        if ( ! empty( $recipe_ids ) ) {

            $recipe_ids = array_filter(
                array_map( 'absint', $recipe_ids )
            );

            $recipe_ids = array_values( array_unique( $recipe_ids ) );

            if ( empty( $recipe_ids ) ) {
                return '';
            }

            $query_args['post__in'] = $recipe_ids;
            $query_args['posts_per_page'] = min(
                $limit,
                count( $recipe_ids )
            );
            $query_args['orderby'] = 'post__in';

            unset( $query_args['order'] );
            unset( $query_args['tax_query'] );
        }

        $recipes = new \WP_Query( $query_args );

        if ( ! $recipes->have_posts() ) {

            return sprintf(
                '<p class="hd-recipe-empty">%s</p>',
                esc_html__(
                    'No recipes found.',
                    'hungerdining'
                )
            );
        }

        ob_start();
        ?>

        <div class="hd-recipe-grid hd-recipe-grid--columns-<?php echo esc_attr( $columns ); ?>">

            <?php
            while ( $recipes->have_posts() ) :

                $recipes->the_post();

                include HUNGERDINING_PATH .
                    'templates/partials/recipe-card.php';

            endwhile;
            ?>

        </div>

        <?php
        wp_reset_postdata();

        return ob_get_clean();
    }

    /**
     * Render one recipe card.
     *
     * @param int $recipe_id Recipe ID.
     * @return string
     */
    public static function render_recipe_card( $recipe_id ) {

        $recipe_id = absint( $recipe_id );

        if ( ! $recipe_id ) {
            return '';
        }

        $recipe = get_post( $recipe_id );

        if (
            ! $recipe ||
            'hd_recipe' !== $recipe->post_type ||
            'publish' !== $recipe->post_status
        ) {
            return '';
        }

        return self::render_grid(
            array(
                'limit'   => 1,
                'columns' => 1,
            ),
            array( $recipe_id )
        );
    }

    /**
     * Render recipe taxonomy links.
     *
     * Supported taxonomies:
     * - hd_recipe_category
     * - hd_cuisine
     * - hd_recipe_tag
     *
     * @param array $attributes Display settings.
     * @return string
     */
    public static function render_categories( $attributes = array() ) {

        $defaults = array(
            'taxonomy'   => 'hd_recipe_category',
            'hide_empty' => true,
            'show_count' => false,
        );

        $attributes = wp_parse_args( $attributes, $defaults );

        $allowed_taxonomies = array(
            'hd_recipe_category',
            'hd_cuisine',
            'hd_recipe_tag',
        );

        $taxonomy = sanitize_key( $attributes['taxonomy'] );

        if ( ! in_array( $taxonomy, $allowed_taxonomies, true ) ) {
            return '';
        }

        $hide_empty = wp_validate_boolean(
            $attributes['hide_empty']
        );

        $show_count = wp_validate_boolean(
            $attributes['show_count']
        );

        $terms = get_terms(
            array(
                'taxonomy'   => $taxonomy,
                'hide_empty' => $hide_empty,
                'orderby'    => 'name',
                'order'      => 'ASC',
            )
        );

        if ( is_wp_error( $terms ) || empty( $terms ) ) {

            return sprintf(
                '<p class="hd-recipe-empty">%s</p>',
                esc_html__(
                    'No recipe categories found.',
                    'hungerdining'
                )
            );
        }

        ob_start();
        ?>

        <ul class="hd-recipe-taxonomy-list">

            <?php foreach ( $terms as $term ) : ?>

                <?php
                $term_link = get_term_link( $term );

                if ( is_wp_error( $term_link ) ) {
                    continue;
                }
                ?>

                <li>

                    <a href="<?php echo esc_url( $term_link ); ?>">

                        <span>
                            <?php echo esc_html( $term->name ); ?>
                        </span>

                        <?php if ( $show_count ) : ?>

                            <span class="hd-recipe-taxonomy-count">
                                <?php echo esc_html( number_format_i18n( $term->count ) ); ?>
                            </span>

                        <?php endif; ?>

                    </a>

                </li>

            <?php endforeach; ?>

        </ul>

        <?php

        return ob_get_clean();
    }
}
