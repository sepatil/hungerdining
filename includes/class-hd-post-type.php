<?php

namespace Hungerdining;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HD_Post_Type {

    /**
     * Register recipe post type.
     */
    public function register_post_type() {

        $labels = array(

            'name'                  => _x(
                'Recipes',
                'Post type general name',
                'hungerdining'
            ),

            'singular_name'         => _x(
                'Recipe',
                'Post type singular name',
                'hungerdining'
            ),

            'menu_name'             => __( 'Hungerdining', 'hungerdining' ),

            'name_admin_bar'        => __( 'Recipe', 'hungerdining' ),

            'add_new'               => __( 'Add New', 'hungerdining' ),

            'add_new_item'          => __( 'Add New Recipe', 'hungerdining' ),

            'new_item'              => __( 'New Recipe', 'hungerdining' ),

            'edit_item'             => __( 'Edit Recipe', 'hungerdining' ),

            'view_item'             => __( 'View Recipe', 'hungerdining' ),

            'all_items'             => __( 'All Recipes', 'hungerdining' ),

            'search_items'          => __( 'Search Recipes', 'hungerdining' ),

            'not_found'             => __( 'No recipes found.', 'hungerdining' ),

            'not_found_in_trash'    => __(
                'No recipes found in Trash.',
                'hungerdining'
            ),

            'featured_image'        => __( 'Recipe Image', 'hungerdining' ),

            'set_featured_image'    => __(
                'Set recipe image',
                'hungerdining'
            ),

            'remove_featured_image' => __(
                'Remove recipe image',
                'hungerdining'
            ),

            'use_featured_image'    => __(
                'Use as recipe image',
                'hungerdining'
            ),

            'archives'              => __( 'Recipe Archives', 'hungerdining' ),

            'insert_into_item'      => __(
                'Insert into recipe',
                'hungerdining'
            ),

            'uploaded_to_this_item' => __(
                'Uploaded to this recipe',
                'hungerdining'
            ),

            'filter_items_list'     => __(
                'Filter recipes list',
                'hungerdining'
            ),

            'items_list_navigation' => __(
                'Recipes list navigation',
                'hungerdining'
            ),

            'items_list'            => __( 'Recipes list', 'hungerdining' ),
        );

        $args = array(

            'labels'             => $labels,

            'public'             => true,

            'publicly_queryable' => true,

            'show_ui'            => true,

            'show_in_menu'       => true,

            'show_in_admin_bar'  => true,

            'show_in_nav_menus'  => true,

            'show_in_rest'       => true,

            'query_var'          => true,

            'has_archive'        => true,

            'hierarchical'       => false,

            'menu_position'      => 20,

            'menu_icon'          => 'dashicons-food',

            'capability_type'    => 'post',

            'map_meta_cap'       => true,

            'supports'           => array(
                'title',
                'editor',
                'excerpt',
                'thumbnail',
                'author',
                'revisions',
                'custom-fields',
                'comments',
            ),

            'rewrite' => array(
                'slug'       => 'recipes',
                'with_front' => false,
                'pages'      => true,
                'feeds'      => true,
            ),

        );

        register_post_type( 'hd_recipe', $args );
    }


/**
 * Customize recipe admin columns.
 */
public function set_custom_columns( $columns ) {

    $new_columns = array();

    $new_columns['cb'] = $columns['cb'];

    $new_columns['hd_recipe_image'] = __(
        'Image',
        'hungerdining'
    );

    $new_columns['title'] = __(
        'Recipe Name',
        'hungerdining'
    );

    $new_columns['hd_recipe_category'] = __(
        'Category',
        'hungerdining'
    );

    $new_columns['hd_cuisine'] = __(
        'Cuisine',
        'hungerdining'
    );

    $new_columns['date'] = __(
        'Date',
        'hungerdining'
    );

    return $new_columns;
}

/**
 * Render recipe admin column values.
 */
public function render_custom_columns( $column, $post_id ) {

    switch ( $column ) {

        case 'hd_recipe_image':

            if ( has_post_thumbnail( $post_id ) ) {

                echo get_the_post_thumbnail(
                    $post_id,
                    array( 60, 60 ),
                    array(
                        'style' => 'width:60px;height:60px;object-fit:cover;border-radius:6px;',
                    )
                );

            } else {

                echo '<span style="color:#999;">No Image</span>';
            }

            break;

        case 'hd_recipe_category':

            $terms = get_the_terms(
                $post_id,
                'hd_recipe_category'
            );

            if ( $terms && ! is_wp_error( $terms ) ) {

                $names = wp_list_pluck( $terms, 'name' );

                echo esc_html( implode( ', ', $names ) );

            } else {

                echo '—';
            }

            break;

        case 'hd_cuisine':

            $terms = get_the_terms(
                $post_id,
                'hd_cuisine'
            );

            if ( $terms && ! is_wp_error( $terms ) ) {

                $names = wp_list_pluck( $terms, 'name' );

                echo esc_html( implode( ', ', $names ) );

            } else {

                echo '—';
            }

            break;
    }
}


/**
 * Render category and cuisine dropdowns.
 */
public function render_admin_filters( $post_type, $which = '' ) {

    if ( 'hd_recipe' !== $post_type ) {
        return;
    }

    $taxonomies = array(
        'hd_recipe_category' => __( 'All Categories', 'hungerdining' ),
        'hd_cuisine'         => __( 'All Cuisines', 'hungerdining' ),
    );

    foreach ( $taxonomies as $taxonomy => $label ) {

        $selected = isset( $_GET[ $taxonomy ] )
            ? absint( wp_unslash( $_GET[ $taxonomy ] ) )
            : 0;

        wp_dropdown_categories(
            array(
                'show_option_all' => $label,
                'taxonomy'        => $taxonomy,
                'name'            => $taxonomy,
                'orderby'         => 'name',
                'selected'        => $selected,
                'hierarchical'    => true,
                'show_count'      => false,
                'hide_empty'      => false,
                'value_field'     => 'term_id',
            )
        );
    }
}


/**
 * Filter recipe admin list.
 */
public function filter_admin_recipes( $query ) {

    if ( ! is_admin() || ! $query->is_main_query() ) {
        return;
    }

    if ( 'hd_recipe' !== $query->get( 'post_type' ) ) {
        return;
    }

    $tax_query = (array) $query->get( 'tax_query' );


    $taxonomies = array(
        'hd_recipe_category',
        'hd_cuisine',
    );

    foreach ( $taxonomies as $taxonomy ) {

        if ( ! isset( $_GET[ $taxonomy ] ) ) {
            continue;
        }

        $term_id = absint(
            wp_unslash( $_GET[ $taxonomy ] )
        );

        if ( ! $term_id ) {
            continue;
        }

        $tax_query[] = array(
            'taxonomy' => $taxonomy,
            'field'    => 'term_id',
            'terms'    => $term_id,
        );
    }

    if ( ! empty( $tax_query ) ) {
        $query->set( 'tax_query', $tax_query );
    }

    }

}
