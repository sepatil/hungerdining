<?php
/**
 * Recipe Nutrition Manager.
 *
 * @package Hungerdining
 */

namespace Hungerdining;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HD_Recipe_Nutrition {

    /**
     * Nutrition metadata key.
     */
    const META_NUTRITION = '_hd_nutrition';

    /**
     * Return nutrition field configuration.
     *
     * Values are stored per serving.
     *
     * @return array
     */
    private function get_nutrition_fields() {

        return array(
            'calories' => array(
                'label'       => __( 'Calories', 'hungerdining' ),
                'unit'        => 'kcal',
                'max'         => 10000,
                'description' => __( 'Energy per serving.', 'hungerdining' ),
            ),

            'protein' => array(
                'label'       => __( 'Protein', 'hungerdining' ),
                'unit'        => 'g',
                'max'         => 1000,
                'description' => __( 'Protein per serving.', 'hungerdining' ),
            ),

            'carbohydrates' => array(
                'label'       => __( 'Carbohydrates', 'hungerdining' ),
                'unit'        => 'g',
                'max'         => 1000,
                'description' => __( 'Total carbohydrates per serving.', 'hungerdining' ),
            ),

            'total_fat' => array(
                'label'       => __( 'Total Fat', 'hungerdining' ),
                'unit'        => 'g',
                'max'         => 1000,
                'description' => __( 'Total fat per serving.', 'hungerdining' ),
            ),

            'saturated_fat' => array(
                'label'       => __( 'Saturated Fat', 'hungerdining' ),
                'unit'        => 'g',
                'max'         => 1000,
                'description' => __( 'Saturated fat per serving.', 'hungerdining' ),
            ),

            'fiber' => array(
                'label'       => __( 'Fiber', 'hungerdining' ),
                'unit'        => 'g',
                'max'         => 1000,
                'description' => __( 'Dietary fiber per serving.', 'hungerdining' ),
            ),

            'sugar' => array(
                'label'       => __( 'Sugar', 'hungerdining' ),
                'unit'        => 'g',
                'max'         => 1000,
                'description' => __( 'Sugar per serving.', 'hungerdining' ),
            ),

            'sodium' => array(
                'label'       => __( 'Sodium', 'hungerdining' ),
                'unit'        => 'mg',
                'max'         => 100000,
                'description' => __( 'Sodium per serving.', 'hungerdining' ),
            ),

            'cholesterol' => array(
                'label'       => __( 'Cholesterol', 'hungerdining' ),
                'unit'        => 'mg',
                'max'         => 10000,
                'description' => __( 'Cholesterol per serving.', 'hungerdining' ),
            ),
        );
    }

    /**
     * Register nutrition metadata with WordPress.
     *
     * Supports the REST API.
     */
    public function register_meta_fields() {

        $fields = $this->get_nutrition_fields();

        $properties = array();

        foreach ( $fields as $key => $field ) {

            $properties[ $key ] = array(
                'type'        => 'number',
                'minimum'     => 0,
                'maximum'     => $field['max'],
                'description' => $field['description'],
            );
        }

        register_post_meta(
            'hd_recipe',
            self::META_NUTRITION,
            array(
                'type'              => 'object',
                'single'            => true,
                'default'           => array(),

                'sanitize_callback' => array(
                    $this,
                    'sanitize_nutrition',
                ),

                'auth_callback' => array(
                    $this,
                    'can_edit_nutrition_meta',
                ),

                'show_in_rest' => array(
                    'schema' => array(
                        'type'                 => 'object',
                        'properties'           => $properties,
                        'additionalProperties' => false,
                    ),
                ),
            )
        );
    }

    /**
     * Check whether the current user can edit nutrition metadata.
     *
     * @param bool   $allowed  Existing permission.
     * @param string $meta_key Metadata key.
     * @param int    $post_id  Recipe ID.
     * @return bool
     */
    public function can_edit_nutrition_meta(
        $allowed,
        $meta_key,
        $post_id
    ) {
        return current_user_can( 'edit_post', $post_id );
    }

    /**
     * Sanitize nutrition values.
     *
     * Blank fields are omitted from the stored object.
     *
     * @param mixed $value Submitted nutrition data.
     * @return array
     */
    public function sanitize_nutrition( $value ) {

        if ( ! is_array( $value ) ) {
            return array();
        }

        $fields = $this->get_nutrition_fields();

        $clean_nutrition = array();

        foreach ( $fields as $key => $field ) {

            if ( ! array_key_exists( $key, $value ) ) {
                continue;
            }

            // Reject arrays and objects.
            if ( ! is_scalar( $value[ $key ] ) ) {
                continue;
            }

            $raw_value = trim(
                (string) $value[ $key ]
            );

            // Keep blank fields out of the database.
            if ( '' === $raw_value ) {
                continue;
            }

            /*
             * Accept non-negative numbers with up to
             * two decimal places.
             *
             * Examples:
             * 100
             * 100.5
             * 100.50
             * .5
             */
            if (
                ! preg_match(
                    '/^(?:\d+|\d*\.\d{1,2})$/D',
                    $raw_value
                )
            ) {
                continue;
            }

            $numeric_value = (float) $raw_value;

            // Reject invalid or out-of-range values.
            if (
                $numeric_value < 0 ||
                $numeric_value > $field['max']
            ) {
                continue;
            }

            $clean_nutrition[ $key ] = round(
                $numeric_value,
                2
            );
        }

        return $clean_nutrition;
    }

    /**
     * Add the Nutrition Information metabox.
     *
     * @param \WP_Post $post Current recipe.
     */
    public function add_nutrition_meta_box( $post ) {

        add_meta_box(
            'hd_recipe_nutrition',
            __( 'Nutrition Information', 'hungerdining' ),
            array( $this, 'render_nutrition_meta_box' ),
            'hd_recipe',
            'normal',
            'default'
        );
    }

    /**
     * Render the nutrition metabox.
     *
     * @param \WP_Post $post Current recipe.
     */
    public function render_nutrition_meta_box( $post ) {

        wp_nonce_field(
            'hd_save_recipe_nutrition',
            'hd_nutrition_nonce'
        );

        $nutrition = $this->get_nutrition(
            $post->ID
        );

        $fields = $this->get_nutrition_fields();
        ?>

        <div class="hd-nutrition-editor">

            <input
                type="hidden"
                name="hd_nutrition_present"
                value="1"
            />

            <p class="description">
                <?php
                esc_html_e(
                    'Enter nutritional values for one serving. Leave fields blank when a value is unavailable.',
                    'hungerdining'
                );
                ?>
            </p>

            <table class="form-table hd-nutrition-table" role="presentation">

                <tbody>

                    <?php foreach ( $fields as $key => $field ) : ?>

                        <?php
                        $current_value = array_key_exists( $key, $nutrition )
                            ? $nutrition[ $key ]
                            : '';
                        ?>

                        <tr>

                            <th scope="row">

                                <label for="hd_nutrition_<?php echo esc_attr( $key ); ?>">
                                    <?php echo esc_html( $field['label'] ); ?>
                                </label>

                            </th>

                            <td>

                                <div class="hd-nutrition-input">

                                    <input
                                        type="number"
                                        id="hd_nutrition_<?php echo esc_attr( $key ); ?>"
                                        name="hd_nutrition[<?php echo esc_attr( $key ); ?>]"
                                        min="0"
                                        max="<?php echo esc_attr( $field['max'] ); ?>"
                                        step="0.01"
                                        value="<?php echo esc_attr( $current_value ); ?>"
                                        class="small-text"
                                        inputmode="decimal"
                                    />

                                    <span class="hd-nutrition-unit">
                                        <?php echo esc_html( $field['unit'] ); ?>
                                    </span>

                                </div>

                                <p class="description">
                                    <?php echo esc_html( $field['description'] ); ?>
                                </p>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

            <p class="description">
                <?php
                esc_html_e(
                    'Nutrition values are manually entered and are not calculated automatically from ingredients.',
                    'hungerdining'
                );
                ?>
            </p>

        </div>

        <?php
    }

    /**
     * Save recipe nutrition metadata.
     *
     * @param int      $post_id Recipe ID.
     * @param \WP_Post $post    Recipe object.
     */
    public function save_nutrition( $post_id, $post ) {

        // Verify the metabox was submitted.
        if (
            ! isset( $_POST['hd_nutrition_nonce'] ) ||
            ! is_string( $_POST['hd_nutrition_nonce'] ) ||
            ! isset( $_POST['hd_nutrition_present'] )
        ) {
            return;
        }

        // Verify nonce.
        $nonce = sanitize_text_field(
            wp_unslash( $_POST['hd_nutrition_nonce'] )
        );

        if (
            ! wp_verify_nonce(
                $nonce,
                'hd_save_recipe_nutrition'
            )
        ) {
            return;
        }

        // Prevent autosave.
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        // Ignore revisions and autosave revisions.
        if (
            wp_is_post_revision( $post_id ) ||
            wp_is_post_autosave( $post_id )
        ) {
            return;
        }

        // Confirm the correct post type.
        if ( ! $post || 'hd_recipe' !== $post->post_type ) {
            return;
        }

        // Check user permission.
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // Read submitted nutrition fields.
        $raw_nutrition = array();

        if (
            isset( $_POST['hd_nutrition'] ) &&
            is_array( $_POST['hd_nutrition'] )
        ) {
            $raw_nutrition = wp_unslash(
                $_POST['hd_nutrition']
            );
        }

        // Sanitize the submitted values.
        $nutrition = $this->sanitize_nutrition(
            $raw_nutrition
        );

        // Remove empty nutrition metadata.
        if ( empty( $nutrition ) ) {

            delete_post_meta(
                $post_id,
                self::META_NUTRITION
            );

            return;
        }

        // Save the complete nutrition object.
        update_post_meta(
            $post_id,
            self::META_NUTRITION,
            $nutrition
        );
    }

    /**
     * Retrieve nutrition information for a recipe.
     *
     * @param int $post_id Recipe ID.
     * @return array
     */
    public function get_nutrition( $post_id ) {

        $nutrition = get_post_meta(
            $post_id,
            self::META_NUTRITION,
            true
        );

        if ( ! is_array( $nutrition ) ) {
            return array();
        }

        return $this->sanitize_nutrition(
            $nutrition
        );
    }

    /**
     * Load admin stylesheet on recipe editor screens.
     *
     * @param string $hook_suffix Current admin page.
     */
    public function enqueue_admin_assets( $hook_suffix ) {

        if (
            ! in_array(
                $hook_suffix,
                array( 'post.php', 'post-new.php' ),
                true
            )
        ) {
            return;
        }

        $screen = get_current_screen();

        if ( ! $screen || 'hd_recipe' !== $screen->post_type ) {
            return;
        }

        wp_enqueue_style(
            'hd-admin',
            HUNGERDINING_URL . 'assets/css/hd-admin.css',
            array(),
            HUNGERDINING_VERSION
        );
    }
}
