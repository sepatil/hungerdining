<?php
/**
 * Recipe Metadata and Admin Fields.
 *
 * @package Hungerdining
 */

namespace Hungerdining;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HD_Recipe_Meta {

    /**
     * Recipe metadata keys.
     */
    const META_PREP_TIME  = '_hd_prep_time';
    const META_COOK_TIME  = '_hd_cook_time';
    const META_SERVINGS   = '_hd_servings';
    const META_DIFFICULTY = '_hd_difficulty';

    /**
     * Register recipe metadata with WordPress.
     *
     * Registered fields are also available through the REST API.
     */
    public function register_meta_fields() {

        register_post_meta(
            'hd_recipe',
            self::META_PREP_TIME,
            array(
                'type'              => 'integer',
                'single'            => true,
                'default'           => 0,
                'sanitize_callback' => array( $this, 'sanitize_non_negative_integer' ),
                'auth_callback'     => array( $this, 'can_edit_recipe_meta' ),
                'show_in_rest'      => array(
                    'schema' => array(
                        'type'        => 'integer',
                        'default'     => 0,
                        'minimum'     => 0,
                        'description' => __( 'Recipe preparation time in minutes.', 'hungerdining' ),
                    ),
                ),
            )
        );

        register_post_meta(
            'hd_recipe',
            self::META_COOK_TIME,
            array(
                'type'              => 'integer',
                'single'            => true,
                'default'           => 0,
                'sanitize_callback' => array( $this, 'sanitize_non_negative_integer' ),
                'auth_callback'     => array( $this, 'can_edit_recipe_meta' ),
                'show_in_rest'      => array(
                    'schema' => array(
                        'type'        => 'integer',
                        'default'     => 0,
                        'minimum'     => 0,
                        'description' => __( 'Recipe cooking time in minutes.', 'hungerdining' ),
                    ),
                ),
            )
        );

        register_post_meta(
            'hd_recipe',
            self::META_SERVINGS,
            array(
                'type'              => 'integer',
                'single'            => true,
                'default'           => 1,
                'sanitize_callback' => array( $this, 'sanitize_servings' ),
                'auth_callback'     => array( $this, 'can_edit_recipe_meta' ),
                'show_in_rest'      => array(
                    'schema' => array(
                        'type'        => 'integer',
                        'default'     => 1,
                        'minimum'     => 1,
                        'description' => __( 'Number of recipe servings.', 'hungerdining' ),
                    ),
                ),
            )
        );

        register_post_meta(
            'hd_recipe',
            self::META_DIFFICULTY,
            array(
                'type'              => 'string',
                'single'            => true,
                'default'           => '',
                'sanitize_callback' => array( $this, 'sanitize_difficulty' ),
                'auth_callback'     => array( $this, 'can_edit_recipe_meta' ),
                'show_in_rest'      => array(
                    'schema' => array(
                        'type'        => 'string',
                        'default'     => '',
                        'enum'        => array( '', 'easy', 'medium', 'hard' ),
                        'description' => __( 'Recipe preparation difficulty.', 'hungerdining' ),
                    ),
                ),
            )
        );
    }

    /**
     * Check whether the current user can edit recipe metadata.
     *
     * @param bool   $allowed  Existing permission.
     * @param string $meta_key Metadata key.
     * @param int    $post_id  Recipe ID.
     * @param int    $user_id  User ID.
     * @param string $cap      Capability.
     * @param array  $caps     Capability mapping.
     * @return bool
     */
    public function can_edit_recipe_meta(
        $allowed,
        $meta_key,
        $post_id,
        $user_id = 0,
        $cap = '',
        $caps = array()
    ) {
        return current_user_can( 'edit_post', $post_id );
    }

    /**
     * Sanitize non-negative integer metadata.
     *
     * @param mixed $value Submitted value.
     * @return int
     */
    public function sanitize_non_negative_integer( $value ) {

        if ( ! is_numeric( $value ) ) {
            return 0;
        }

        return max( 0, (int) $value );
    }

    /**
     * Sanitize servings metadata.
     *
     * @param mixed $value Submitted value.
     * @return int
     */
    public function sanitize_servings( $value ) {

        if ( ! is_numeric( $value ) ) {
            return 1;
        }

        return max( 1, (int) $value );
    }

    /**
     * Sanitize difficulty metadata.
     *
     * @param mixed $value Submitted value.
     * @return string
     */
    public function sanitize_difficulty( $value ) {

        $value = sanitize_key( $value );

        $allowed_values = array(
            '',
            'easy',
            'medium',
            'hard',
        );

        if ( ! in_array( $value, $allowed_values, true ) ) {
            return '';
        }

        return $value;
    }

    /**
     * Add the Recipe Details metabox.
     */
    public function add_recipe_meta_box( $post = null ) {

        add_meta_box(
            'hd_recipe_details',
            __( 'Recipe Details', 'hungerdining' ),
            array( $this, 'render_meta_box' ),
            'hd_recipe',
            'normal',
            'high'
        );
    }

    /**
     * Render the Recipe Details metabox.
     *
     * @param \WP_Post $post Current recipe.
     */
    public function render_meta_box( $post ) {

        wp_nonce_field(
            'hd_save_recipe_details',
            'hd_recipe_meta_nonce'
        );

        $prep_time = get_post_meta(
            $post->ID,
            self::META_PREP_TIME,
            true
        );

        $cook_time = get_post_meta(
            $post->ID,
            self::META_COOK_TIME,
            true
        );

        $servings = get_post_meta(
            $post->ID,
            self::META_SERVINGS,
            true
        );

        $difficulty = get_post_meta(
            $post->ID,
            self::META_DIFFICULTY,
            true
        );

        /*
         * Calculate total time for display.
         * Total time is not stored separately.
         */
        if ( '' === $prep_time && '' === $cook_time ) {
            $total_time = '';
        } else {
            $total_time = absint( $prep_time ) + absint( $cook_time );
        }
        ?>

        <div class="hd-recipe-meta">

            <table class="form-table" role="presentation">

                <tbody>

                    <tr>
                        <th scope="row">
                            <label for="hd_prep_time">
                                <?php esc_html_e( 'Preparation Time', 'hungerdining' ); ?>
                            </label>
                        </th>

                        <td>
                            <input
                                type="number"
                                id="hd_prep_time"
                                name="hd_prep_time"
                                class="small-text"
                                min="0"
                                max="10080"
                                step="1"
                                value="<?php echo esc_attr( $prep_time ); ?>"
                            />

                            <span class="description">
                                <?php esc_html_e( 'Minutes required to prepare the ingredients.', 'hungerdining' ); ?>
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="hd_cook_time">
                                <?php esc_html_e( 'Cooking Time', 'hungerdining' ); ?>
                            </label>
                        </th>

                        <td>
                            <input
                                type="number"
                                id="hd_cook_time"
                                name="hd_cook_time"
                                class="small-text"
                                min="0"
                                max="10080"
                                step="1"
                                value="<?php echo esc_attr( $cook_time ); ?>"
                            />

                            <span class="description">
                                <?php esc_html_e( 'Minutes required to cook the recipe.', 'hungerdining' ); ?>
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="hd_total_time">
                                <?php esc_html_e( 'Total Time', 'hungerdining' ); ?>
                            </label>
                        </th>

                        <td>
                            <input
                                type="number"
                                id="hd_total_time"
                                class="small-text"
                                value="<?php echo esc_attr( $total_time ); ?>"
                                readonly
                            />

                            <span class="description">
                                <?php esc_html_e( 'Automatically calculated from preparation and cooking time.', 'hungerdining' ); ?>
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="hd_servings">
                                <?php esc_html_e( 'Servings', 'hungerdining' ); ?>
                            </label>
                        </th>

                        <td>
                            <input
                                type="number"
                                id="hd_servings"
                                name="hd_servings"
                                class="small-text"
                                min="1"
                                max="1000"
                                step="1"
                                value="<?php echo esc_attr( $servings ); ?>"
                            />

                            <span class="description">
                                <?php esc_html_e( 'Number of people this recipe serves.', 'hungerdining' ); ?>
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="hd_difficulty">
                                <?php esc_html_e( 'Difficulty Level', 'hungerdining' ); ?>
                            </label>
                        </th>

                        <td>
                            <select
                                id="hd_difficulty"
                                name="hd_difficulty"
                            >
                                <option value="">
                                    <?php esc_html_e( 'Select Difficulty', 'hungerdining' ); ?>
                                </option>

                                <option value="easy" <?php selected( $difficulty, 'easy' ); ?>>
                                    <?php esc_html_e( 'Easy', 'hungerdining' ); ?>
                                </option>

                                <option value="medium" <?php selected( $difficulty, 'medium' ); ?>>
                                    <?php esc_html_e( 'Medium', 'hungerdining' ); ?>
                                </option>

                                <option value="hard" <?php selected( $difficulty, 'hard' ); ?>>
                                    <?php esc_html_e( 'Hard', 'hungerdining' ); ?>
                                </option>
                            </select>
                        </td>
                    </tr>

                </tbody>

            </table>

        </div>

        <?php
    }

    /**
     * Save recipe metadata.
     *
     * @param int      $post_id Recipe ID.
     * @param \WP_Post $post    Recipe object.
     */
    public function save_recipe_meta( $post_id, $post ) {

        // Confirm that the submitted nonce exists.
        if ( ! isset( $_POST['hd_recipe_meta_nonce'] ) ) {
            return;
        }

        // Verify the nonce.
        $nonce = sanitize_text_field(
            wp_unslash( $_POST['hd_recipe_meta_nonce'] )
        );

        if ( ! wp_verify_nonce( $nonce, 'hd_save_recipe_details' ) ) {
            return;
        }

        // Prevent saving during autosave.
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        // Ignore revisions and autosave revisions.
        if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
            return;
        }

        // Confirm the correct post type.
        if ( ! $post || 'hd_recipe' !== $post->post_type ) {
            return;
        }

        // Check the current user's editing permission.
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        /*
         * Save preparation time.
         * Minimum: 0 minutes.
         * Maximum: 10,080 minutes.
         */
        if ( isset( $_POST['hd_prep_time'] ) ) {
            $this->save_integer_meta(
                $post_id,
                self::META_PREP_TIME,
                $_POST['hd_prep_time'],
                0,
                10080
            );
        }

        /*
         * Save cooking time.
         */
        if ( isset( $_POST['hd_cook_time'] ) ) {
            $this->save_integer_meta(
                $post_id,
                self::META_COOK_TIME,
                $_POST['hd_cook_time'],
                0,
                10080
            );
        }

        /*
         * Save servings.
         * Minimum: 1.
         * Maximum: 1,000.
         */
        if ( isset( $_POST['hd_servings'] ) ) {
            $this->save_integer_meta(
                $post_id,
                self::META_SERVINGS,
                $_POST['hd_servings'],
                1,
                1000
            );
        }

        // Save difficulty.
        if ( isset( $_POST['hd_difficulty'] ) ) {

            $difficulty = sanitize_key(
                wp_unslash( $_POST['hd_difficulty'] )
            );

            $allowed_values = array(
                'easy',
                'medium',
                'hard',
            );

            if ( '' === $difficulty ) {
                delete_post_meta(
                    $post_id,
                    self::META_DIFFICULTY
                );
            } elseif ( in_array( $difficulty, $allowed_values, true ) ) {
                update_post_meta(
                    $post_id,
                    self::META_DIFFICULTY,
                    $difficulty
                );
            }
        }
    }

    /**
     * Validate and save an integer metadata field.
     *
     * @param int    $post_id  Recipe ID.
     * @param string $meta_key Metadata key.
     * @param mixed  $raw      Submitted value.
     * @param int    $minimum  Minimum permitted value.
     * @param int    $maximum  Maximum permitted value.
     */
    private function save_integer_meta(
        $post_id,
        $meta_key,
        $raw,
        $minimum,
        $maximum
    ) {

        // Reject arrays and objects.
        if ( ! is_scalar( $raw ) ) {
            return;
        }

        $value = trim( (string) wp_unslash( $raw ) );

        // Delete metadata when the field is intentionally empty.
        if ( '' === $value ) {
            delete_post_meta( $post_id, $meta_key );
            return;
        }

        // Only accept whole non-negative numbers.
        if ( ! preg_match( '/^\d+$/', $value ) ) {
            return;
        }

        $value = (int) $value;

        // Reject values outside the permitted range.
        if ( $value < $minimum || $value > $maximum ) {
            return;
        }

        update_post_meta(
            $post_id,
            $meta_key,
            $value
        );
    }

    /**
     * Return all recipe details in a consistent structure.
     *
     * @param int $post_id Recipe ID.
     * @return array
     */
    public function get_recipe_details( $post_id ) {

        $prep_time = get_post_meta(
            $post_id,
            self::META_PREP_TIME,
            true
        );

        $cook_time = get_post_meta(
            $post_id,
            self::META_COOK_TIME,
            true
        );

        $servings = get_post_meta(
            $post_id,
            self::META_SERVINGS,
            true
        );

        $difficulty = get_post_meta(
            $post_id,
            self::META_DIFFICULTY,
            true
        );

        $prep_time = '' === $prep_time ? null : absint( $prep_time );
        $cook_time = '' === $cook_time ? null : absint( $cook_time );

        $total_time = null;

        if ( null !== $prep_time || null !== $cook_time ) {
            $total_time = ( $prep_time ?? 0 ) + ( $cook_time ?? 0 );
        }

        return array(
            'prep_time'  => $prep_time,
            'cook_time'  => $cook_time,
            'total_time' => $total_time,
            'servings'   => '' === $servings ? null : absint( $servings ),
            'difficulty' => $difficulty,
        );
    }

    /**
     * Load the recipe metadata JavaScript only on recipe edit screens.
     *
     * @param string $hook_suffix Current admin page.
     */
    public function enqueue_admin_assets( $hook_suffix ) {

        if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
            return;
        }

        $screen = get_current_screen();

        if ( ! $screen || 'hd_recipe' !== $screen->post_type ) {
            return;
        }

        wp_enqueue_script(
            'hd-recipe-meta',
            HUNGERDINING_URL . 'assets/js/hd-recipe-meta.js',
            array(),
            HUNGERDINING_VERSION,
            true
        );
    }
}
