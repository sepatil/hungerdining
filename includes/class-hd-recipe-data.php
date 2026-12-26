<?php
/**
 * Recipe data helper.
 *
 * @package Hungerdining
 */

namespace Hungerdining;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HD_Recipe_Data {

    /**
     * Possible metadata keys for individual recipe fields.
     *
     * Adjust these arrays to match the exact keys used in Stages 3–6.
     *
     * @var array
     */
    private static $detail_keys = array(
        'prep_time' => array(
            '_hd_prep_time',
            '_hd_prep_time_minutes',
            'hd_prep_time',
            'prep_time',
        ),
        'cook_time' => array(
            '_hd_cook_time',
            '_hd_cook_time_minutes',
            'hd_cook_time',
            'cook_time',
        ),
        'total_time' => array(
            '_hd_total_time',
            '_hd_total_time_minutes',
            'hd_total_time',
            'total_time',
        ),
        'servings' => array(
            '_hd_servings',
            '_hd_recipe_servings',
            'hd_servings',
            'servings',
        ),
        'difficulty' => array(
            '_hd_difficulty',
            '_hd_recipe_difficulty',
            'hd_difficulty',
            'difficulty',
        ),
    );

    /**
     * Get a recipe detail.
     *
     * Checks common grouped metadata keys first, then individual keys.
     *
     * @param int    $post_id Recipe ID.
     * @param string $field   Detail field.
     * @return mixed
     */
    public static function get_detail( $post_id, $field ) {

        $post_id = absint( $post_id );

        if ( ! $post_id || ! isset( self::$detail_keys[ $field ] ) ) {
            return '';
        }

        $grouped_keys = array(
            '_hd_recipe_details',
            'hd_recipe_details',
            '_hd_recipe_meta',
        );

        foreach ( $grouped_keys as $grouped_key ) {

            $details = get_post_meta( $post_id, $grouped_key, true );

            if ( is_array( $details ) && array_key_exists( $field, $details ) ) {
                return $details[ $field ];
            }
        }

        foreach ( self::$detail_keys[ $field ] as $meta_key ) {

            $value = get_post_meta( $post_id, $meta_key, true );

            if ( '' !== $value && null !== $value && false !== $value ) {
                return $value;
            }
        }

        return '';
    }

    /**
     * Get the first non-empty value from a list of metadata keys.
     *
     * @param int   $post_id Recipe ID.
     * @param array $keys    Metadata keys.
     * @return mixed
     */
    private static function get_first_meta( $post_id, $keys ) {

        foreach ( $keys as $key ) {

            $value = get_post_meta( $post_id, $key, true );

            if ( is_array( $value ) ) {
                return $value;
            }

            if ( '' !== $value && null !== $value && false !== $value ) {
                return $value;
            }
        }

        return array();
    }

    /**
     * Get ingredient groups.
     *
     * Returns a consistent structure:
     * [
     *     [
     *         'title' => 'Main ingredients',
     *         'items' => []
     *     ]
     * ]
     *
     * @param int $post_id Recipe ID.
     * @return array
     */
    public static function get_ingredients( $post_id ) {

        $raw = self::get_first_meta(
            absint( $post_id ),
            array(
                '_hd_ingredients',
                '_hd_recipe_ingredients',
                '_hd_ingredient_groups',
                'hd_ingredients',
                'recipe_ingredients',
            )
        );

        if ( ! is_array( $raw ) || empty( $raw ) ) {
            return array();
        }

        if ( isset( $raw['groups'] ) && is_array( $raw['groups'] ) ) {
            $raw = $raw['groups'];
        }

        if ( self::is_ingredient_item( $raw ) ) {
            return array(
                array(
                    'title' => '',
                    'items' => array( $raw ),
                ),
            );
        }

        if ( isset( $raw['items'] ) && is_array( $raw['items'] ) ) {
            return array(
                array(
                    'title' => isset( $raw['title'] ) ? $raw['title'] : '',
                    'items' => $raw['items'],
                ),
            );
        }

        if ( isset( $raw['ingredients'] ) && is_array( $raw['ingredients'] ) ) {
            return array(
                array(
                    'title' => isset( $raw['title'] ) ? $raw['title'] : '',
                    'items' => $raw['ingredients'],
                ),
            );
        }

        /*
         * A plain indexed array is treated as one ingredient group.
         */
        if ( self::is_list( $raw ) ) {
            return array(
                array(
                    'title' => '',
                    'items' => $raw,
                ),
            );
        }

        /*
         * An associative array may represent named groups.
         */
        $groups = array();

        foreach ( $raw as $group_name => $group_data ) {

            if ( ! is_array( $group_data ) ) {
                continue;
            }

            if ( isset( $group_data['items'] ) && is_array( $group_data['items'] ) ) {
                $items = $group_data['items'];
                $title = isset( $group_data['title'] )
                    ? $group_data['title']
                    : $group_name;
            } else {
                $items = $group_data;
                $title = is_string( $group_name ) ? $group_name : '';
            }

            $groups[] = array(
                'title' => $title,
                'items' => $items,
            );
        }

        return $groups;
    }

    /**
     * Get cooking steps.
     *
     * @param int $post_id Recipe ID.
     * @return array
     */
    public static function get_steps( $post_id ) {

        $raw = self::get_first_meta(
            absint( $post_id ),
            array(
                '_hd_steps',
                '_hd_recipe_steps',
                '_hd_cooking_steps',
                'hd_recipe_steps',
                'recipe_steps',
            )
        );

        if ( ! is_array( $raw ) || empty( $raw ) ) {
            return array();
        }

        if ( isset( $raw['steps'] ) && is_array( $raw['steps'] ) ) {
            $raw = $raw['steps'];
        } elseif ( isset( $raw['instructions'] ) && is_array( $raw['instructions'] ) ) {
            $raw = $raw['instructions'];
        }

        if ( self::is_step_item( $raw ) ) {
            return array( $raw );
        }

        return array_values( $raw );
    }

    /**
     * Get nutrition information.
     *
     * @param int $post_id Recipe ID.
     * @return array
     */
    public static function get_nutrition( $post_id ) {

        $raw = self::get_first_meta(
            absint( $post_id ),
            array(
                '_hd_nutrition',
                '_hd_recipe_nutrition',
                'hd_nutrition',
                'recipe_nutrition',
            )
        );

        if ( ! is_array( $raw ) ) {
            return array();
        }

        if ( isset( $raw['nutrition'] ) && is_array( $raw['nutrition'] ) ) {
            $raw = $raw['nutrition'];
        }

        return $raw;
    }

    /**
     * Get a value from an ingredient or step array.
     *
     * @param mixed $item         Data item.
     * @param array $possible_keys Possible field names.
     * @return string
     */
    public static function get_array_value( $item, $possible_keys ) {

    if ( ! is_array( $item ) ) {

        if ( ! is_scalar( $item ) ) {
            return '';
        }

        $primary_key = isset( $possible_keys[0] )
            ? $possible_keys[0]
            : '';

        $scalar_fields = array(
            'name',
            'ingredient',
            'item',
            'description',
            'instruction',
            'step',
            'text',
        );

        return in_array( $primary_key, $scalar_fields, true )
            ? (string) $item
            : '';
    }

    foreach ( $possible_keys as $key ) {

        if ( isset( $item[ $key ] ) && is_scalar( $item[ $key ] ) ) {
            return (string) $item[ $key ];
        }
    }

    return '';
}

    /**
     * Check if an array is a plain indexed list.
     *
     * Compatible with PHP 7.4.
     *
     * @param array $array Input array.
     * @return bool
     */
    private static function is_list( $array ) {

        if ( empty( $array ) ) {
            return true;
        }

        return array_keys( $array ) === range( 0, count( $array ) - 1 );
    }

    /**
     * Check whether an array resembles an ingredient item.
     *
     * @param array $item Input array.
     * @return bool
     */
    private static function is_ingredient_item( $item ) {

        if ( ! is_array( $item ) ) {
            return false;
        }

        $keys = array(
            'name',
            'ingredient',
            'item',
            'quantity',
            'amount',
            'qty',
        );

        foreach ( $keys as $key ) {
            if ( array_key_exists( $key, $item ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether an array resembles a cooking step.
     *
     * @param array $step Input array.
     * @return bool
     */
    private static function is_step_item( $step ) {

        if ( ! is_array( $step ) ) {
            return false;
        }

        $keys = array(
            'description',
            'instruction',
            'content',
            'step',
            'text',
        );

        foreach ( $keys as $key ) {
            if ( array_key_exists( $key, $step ) ) {
                return true;
            }
        }

        return false;
    }
}
