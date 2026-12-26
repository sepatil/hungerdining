<?php

namespace Hungerdining;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HD_Taxonomies {

    /**
     * Register all recipe taxonomies.
     */
    public function register_taxonomies() {

        $this->register_recipe_categories();

        $this->register_cuisine();

        $this->register_recipe_tags();
    }

    /**
     * Recipe Categories.
     */
    private function register_recipe_categories() {

        $labels = array(

            'name'              => __( 'Recipe Categories', 'hungerdining' ),

            'singular_name'     => __( 'Recipe Category', 'hungerdining' ),

            'search_items'      => __( 'Search Categories', 'hungerdining' ),

            'all_items'         => __( 'All Categories', 'hungerdining' ),

            'parent_item'       => __( 'Parent Category', 'hungerdining' ),

            'parent_item_colon' => __( 'Parent Category:', 'hungerdining' ),

            'edit_item'         => __( 'Edit Category', 'hungerdining' ),

            'update_item'       => __( 'Update Category', 'hungerdining' ),

            'add_new_item'      => __( 'Add New Category', 'hungerdining' ),

            'new_item_name'     => __( 'New Category Name', 'hungerdining' ),

            'menu_name'         => __( 'Categories', 'hungerdining' ),
        );

        register_taxonomy(
            'hd_recipe_category',
            array( 'hd_recipe' ),
            array(

                'labels'            => $labels,

                'hierarchical'      => true,

                'public'            => true,

                'show_ui'           => true,

                'show_admin_column' => true,

                'show_in_rest'      => true,

                'query_var'         => true,

                'rewrite'           => array(
                    'slug'         => 'recipe-category',
                    'hierarchical' => true,
                    'with_front'   => false,
                ),
            )
        );
    }

    /**
     * Cuisine taxonomy.
     */
    private function register_cuisine() {

        $labels = array(

            'name'          => __( 'Cuisines', 'hungerdining' ),

            'singular_name' => __( 'Cuisine', 'hungerdining' ),

            'search_items'  => __( 'Search Cuisines', 'hungerdining' ),

            'all_items'     => __( 'All Cuisines', 'hungerdining' ),

            'edit_item'     => __( 'Edit Cuisine', 'hungerdining' ),

            'update_item'   => __( 'Update Cuisine', 'hungerdining' ),

            'add_new_item'  => __( 'Add New Cuisine', 'hungerdining' ),

            'new_item_name' => __( 'New Cuisine Name', 'hungerdining' ),

            'menu_name'     => __( 'Cuisines', 'hungerdining' ),
        );

        register_taxonomy(
            'hd_cuisine',
            array( 'hd_recipe' ),
            array(

                'labels'            => $labels,

                'hierarchical'      => true,

                'public'            => true,

                'show_ui'           => true,

                'show_admin_column' => true,

                'show_in_rest'      => true,

                'query_var'         => true,

                'rewrite'           => array(
                    'slug'       => 'cuisine',
                    'with_front' => false,
                ),
            )
        );
    }

    /**
     * Recipe Tags.
     */
    private function register_recipe_tags() {

        $labels = array(

            'name'                       => __( 'Recipe Tags', 'hungerdining' ),

            'singular_name'              => __( 'Recipe Tag', 'hungerdining' ),

            'search_items'               => __( 'Search Tags', 'hungerdining' ),

            'popular_items'              => __( 'Popular Tags', 'hungerdining' ),

            'all_items'                  => __( 'All Tags', 'hungerdining' ),

            'edit_item'                  => __( 'Edit Tag', 'hungerdining' ),

            'update_item'                => __( 'Update Tag', 'hungerdining' ),

            'add_new_item'               => __( 'Add New Tag', 'hungerdining' ),

            'new_item_name'              => __( 'New Tag Name', 'hungerdining' ),

            'separate_items_with_commas' => __(
                'Separate tags with commas',
                'hungerdining'
            ),

            'add_or_remove_items'        => __(
                'Add or remove tags',
                'hungerdining'
            ),

            'choose_from_most_used'      => __(
                'Choose from the most used tags',
                'hungerdining'
            ),

            'menu_name'                  => __( 'Tags', 'hungerdining' ),
        );

        register_taxonomy(
            'hd_recipe_tag',
            array( 'hd_recipe' ),
            array(

                'labels'            => $labels,

                'hierarchical'      => false,

                'public'            => true,

                'show_ui'           => true,

                'show_admin_column' => true,

                'show_in_rest'      => true,

                'query_var'         => true,

                'rewrite'           => array(
                    'slug'       => 'recipe-tag',
                    'with_front' => false,
                ),
            )
        );
    }
}
