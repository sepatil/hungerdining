<?php
/**
 * Recipe Cooking Steps Manager.
 *
 * @package Hungerdining
 */

namespace Hungerdining;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HD_Recipe_Steps {

    /**
     * Recipe steps metadata key.
     */
    const META_RECIPE_STEPS = '_hd_recipe_steps';

    /**
     * Maximum number of steps per recipe.
     */
    const MAX_STEPS = 50;

    /**
     * Maximum instruction length.
     */
    const MAX_DESCRIPTION_LENGTH = 5000;

    /**
     * Register recipe steps metadata.
     *
     * Enables REST API support.
     */
    public function register_meta_fields() {

        $step_schema = array(
            'type'                 => 'object',

            'properties'           => array(

                'title' => array(
                    'type'      => 'string',
                    'maxLength' => 200,
                ),

                'description' => array(
                    'type'      => 'string',
                    'maxLength' => self::MAX_DESCRIPTION_LENGTH,
                ),

                'image_id' => array(
                    'type'    => 'integer',
                    'minimum' => 0,
                ),

                'timer_minutes' => array(
                    'type'    => 'integer',
                    'minimum' => 0,
                    'maximum' => 10080,
                ),
            ),

            'required' => array(
                'title',
                'description',
                'image_id',
                'timer_minutes',
            ),

            'additionalProperties' => false,
        );

        register_post_meta(
            'hd_recipe',
            self::META_RECIPE_STEPS,
            array(
                'type'              => 'array',
                'single'            => true,
                'default'           => array(),

                'sanitize_callback' => array(
                    $this,
                    'sanitize_recipe_steps',
                ),

                'auth_callback' => array(
                    $this,
                    'can_edit_recipe_meta',
                ),

                'show_in_rest' => array(
                    'schema' => array(
                        'type'     => 'array',
                        'default'  => array(),
                        'maxItems' => self::MAX_STEPS,
                        'items'    => $step_schema,
                    ),
                ),
            )
        );
    }

    /**
     * Check whether the current user can edit recipe metadata.
     *
     * @param bool   $allowed   Existing permission.
     * @param string $meta_key  Metadata key.
     * @param int    $post_id   Recipe ID.
     * @param int    $user_id   User ID.
     * @param string $cap       Capability.
     * @param array  $caps      Capability mapping.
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
     * Sanitize a text value and limit its length.
     *
     * @param mixed $value Submitted value.
     * @param int   $limit Maximum length.
     * @return string
     */
    private function sanitize_limited_text( $value, $limit ) {

        if ( ! is_scalar( $value ) ) {
            return '';
        }

        $value = sanitize_text_field( (string) $value );

        return wp_html_excerpt( $value, $limit, '' );
    }

    /**
     * Sanitize a cooking instruction.
     *
     * Preserves line breaks.
     *
     * @param mixed $value Submitted description.
     * @return string
     */
    private function sanitize_description( $value ) {

        if ( ! is_scalar( $value ) ) {
            return '';
        }

        $description = sanitize_textarea_field(
            (string) $value
        );

        if ( function_exists( 'mb_substr' ) ) {
            return mb_substr(
                $description,
                0,
                self::MAX_DESCRIPTION_LENGTH
            );
        }

        return substr(
            $description,
            0,
            self::MAX_DESCRIPTION_LENGTH
        );
    }


    /**
     * Validate a WordPress image attachment ID.
     *
     * @param mixed $value Attachment ID.
     * @return int
     */
    private function sanitize_image_id( $value ) {

        if ( ! is_scalar( $value ) ) {
            return 0;
        }

        $image_id = absint( $value );

        if ( ! $image_id ) {
            return 0;
        }

        if ( 'attachment' !== get_post_type( $image_id ) ) {
            return 0;
        }

        if ( ! wp_attachment_is_image( $image_id ) ) {
            return 0;
        }

        return $image_id;
    }


    /**
     * Validate and sanitize a timer value.
     *
     * @param mixed $value Timer in minutes.
     * @return int
     */
    private function sanitize_timer( $value ) {

        if ( ! is_scalar( $value ) ) {
            return 0;
        }

        $value = trim( (string) $value );

        if ( '' === $value || ! preg_match( '/^\d+$/', $value ) ) {
            return 0;
        }

        $value = (int) $value;

        if ( $value > 10080 ) {
            return 0;
        }

        return max( 0, $value );
    }

    /**
     * Sanitize all cooking steps.
     *
     * @param mixed $value Raw steps.
     * @return array
     */
    public function sanitize_recipe_steps( $value ) {

        if ( ! is_array( $value ) ) {
            return array();
        }

        $clean_steps = array();

        $steps = array_slice(
            $value,
            0,
            self::MAX_STEPS
        );

        foreach ( $steps as $step ) {

            if ( ! is_array( $step ) ) {
                continue;
            }

            $title = $this->sanitize_limited_text(
                $step['title'] ?? '',
                200
            );

            $description = $this->sanitize_description(
                $step['description'] ?? ''
            );

            $image_id = $this->sanitize_image_id(
                $step['image_id'] ?? 0
            );

            $timer_minutes = $this->sanitize_timer(
                $step['timer_minutes'] ?? 0
            );

            /*
             * Do not save completely empty step rows.
             * An image or timer alone does not make a valid step.
             */
            if ( '' === $title && '' === trim( $description ) ) {
                continue;
            }

            $clean_steps[] = array(
                'title'         => $title,
                'description'   => $description,
                'image_id'      => $image_id,
                'timer_minutes' => $timer_minutes,
            );
        }

        return $clean_steps;
    }

    /**
     * Add the Cooking Steps metabox.
     *
     * @param \WP_Post $post Current recipe.
     */
    public function add_recipe_steps_meta_box( $post ) {

        add_meta_box(
            'hd_recipe_steps',
            __( 'Cooking Instructions', 'hungerdining' ),
            array( $this, 'render_recipe_steps_meta_box' ),
            'hd_recipe',
            'normal',
            'default'
        );
    }

    /**
     * Render the Cooking Instructions metabox.
     *
     * @param \WP_Post $post Current recipe.
     */
    public function render_recipe_steps_meta_box( $post ) {

        wp_nonce_field(
            'hd_save_recipe_steps',
            'hd_recipe_steps_nonce'
        );

        $steps = $this->get_recipe_steps(
            $post->ID
        );

        /*
         * Display one blank step when creating
         * the first recipe instructions.
         */
        if ( empty( $steps ) ) {

            $steps = array(
                array(
                    'title'         => '',
                    'description'   => '',
                    'image_id'      => 0,
                    'timer_minutes' => 0,
                ),
            );
        }
        ?>

        <div
            id="hd-recipe-steps-editor"
            class="hd-recipe-steps-editor"
        >

            <input
                type="hidden"
                name="hd_recipe_steps_present"
                value="1"
            />

            <p class="description">
                <?php
                esc_html_e(
                    'Add cooking instructions in the order they should be performed. Each step can have an image and an optional timer.',
                    'hungerdining'
                );
                ?>
            </p>

            <div
                class="hd-recipe-steps-list"
                data-steps
            >

                <?php foreach ( $steps as $step_index => $step ) : ?>

                    <?php
                    $this->render_step(
                        $step_index,
                        $step
                    );
                    ?>

                <?php endforeach; ?>

            </div>

            <p>
                <button
                    type="button"
                    class="button button-primary"
                    data-action="add-step"
                >
                    + <?php esc_html_e( 'Add Cooking Step', 'hungerdining' ); ?>
                </button>
            </p>

        </div>

        <!-- New cooking step template -->
        <template id="hd-recipe-step-template">

            <section class="hd-recipe-step">

                <div class="hd-recipe-step-header">

                    <div class="hd-recipe-step-heading">

                        <span
                            class="hd-recipe-step-number"
                            data-step-number
                        >
                            <?php esc_html_e( 'Step', 'hungerdining' ); ?>
                        </span>

                        <input
                            type="text"
                            data-field="title"
                            placeholder="<?php esc_attr_e( 'Step title (optional)', 'hungerdining' ); ?>"
                            maxlength="200"
                            aria-label="<?php esc_attr_e( 'Step title', 'hungerdining' ); ?>"
                        />

                    </div>

                    <div class="hd-recipe-step-actions">

                        <button
                            type="button"
                            class="button button-small"
                            data-action="move-step-up"
                            aria-label="<?php esc_attr_e( 'Move step up', 'hungerdining' ); ?>"
                        >
                            ↑
                        </button>

                        <button
                            type="button"
                            class="button button-small"
                            data-action="move-step-down"
                            aria-label="<?php esc_attr_e( 'Move step down', 'hungerdining' ); ?>"
                        >
                            ↓
                        </button>

                        <button
                            type="button"
                            class="button button-small"
                            data-action="remove-step"
                        >
                            <?php esc_html_e( 'Remove Step', 'hungerdining' ); ?>
                        </button>

                    </div>

                </div>

                <div class="hd-recipe-step-body">

                    <div class="hd-recipe-step-instructions">

                        <label>
                            <?php esc_html_e( 'Instructions', 'hungerdining' ); ?>
                        </label>

                        <textarea
                            data-field="description"
                            rows="4"
                            maxlength="<?php echo esc_attr( self::MAX_DESCRIPTION_LENGTH ); ?>"
                            placeholder="<?php esc_attr_e( 'Describe what needs to be done in this step...', 'hungerdining' ); ?>"
                        ></textarea>

                    </div>

                    <div class="hd-recipe-step-options">

                        <div class="hd-recipe-step-image">

                            <label>
                                <?php esc_html_e( 'Step Image', 'hungerdining' ); ?>
                            </label>

                            <div
                                class="hd-step-image-preview"
                                data-image-container
                            >

                                <img
                                    src=""
                                    alt=""
                                    data-image-preview
                                    hidden
                                />

                                <span data-image-placeholder>
                                    <?php esc_html_e( 'No image selected', 'hungerdining' ); ?>
                                </span>

                            </div>

                            <input
                                type="hidden"
                                data-field="image_id"
                                value="0"
                            />

                            <div class="hd-step-image-actions">

                                <button
                                    type="button"
                                    class="button"
                                    data-action="choose-image"
                                >
                                    <?php esc_html_e( 'Choose Image', 'hungerdining' ); ?>
                                </button>

                                <button
                                    type="button"
                                    class="button"
                                    data-action="remove-image"
                                >
                                    <?php esc_html_e( 'Remove Image', 'hungerdining' ); ?>
                                </button>

                            </div>

                        </div>

                        <div class="hd-recipe-step-timer">

                            <label>
                                <?php esc_html_e( 'Timer (Minutes)', 'hungerdining' ); ?>
                            </label>

                            <input
                                type="number"
                                data-field="timer_minutes"
                                min="0"
                                max="10080"
                                step="1"
                                value="0"
                            />

                            <p class="description">
                                <?php
                                esc_html_e(
                                    'Optional. Enter 0 when this step does not need a timer.',
                                    'hungerdining'
                                );
                                ?>
                            </p>

                        </div>

                    </div>

                </div>

            </section>

        </template>

        <?php
    }

    /**
     * Render an existing cooking step.
     *
     * @param int   $step_index Step index.
     * @param array $step       Step data.
     */
    private function render_step( $step_index, $step ) {

        $title = $step['title'] ?? '';

        $description = $step['description'] ?? '';

        $image_id = absint( $step['image_id'] ?? 0 );

        $timer_minutes = absint(
            $step['timer_minutes'] ?? 0
        );

        $image_url = $image_id
            ? wp_get_attachment_image_url( $image_id, 'thumbnail' )
            : false;
        ?>

        <section class="hd-recipe-step">

            <div class="hd-recipe-step-header">

                <div class="hd-recipe-step-heading">

                    <span
                        class="hd-recipe-step-number"
                        data-step-number
                    >
                        <?php
                        echo esc_html(
                            sprintf(
                                __( 'Step %d', 'hungerdining' ),
                                $step_index + 1
                            )
                        );
                        ?>
                    </span>

                    <input
                        type="text"
                        data-field="title"
                        name="hd_recipe_steps[<?php echo esc_attr( $step_index ); ?>][title]"
                        value="<?php echo esc_attr( $title ); ?>"
                        placeholder="<?php esc_attr_e( 'Step title (optional)', 'hungerdining' ); ?>"
                        maxlength="200"
                        aria-label="<?php esc_attr_e( 'Step title', 'hungerdining' ); ?>"
                    />

                </div>

                <div class="hd-recipe-step-actions">

                    <button
                        type="button"
                        class="button button-small"
                        data-action="move-step-up"
                        aria-label="<?php esc_attr_e( 'Move step up', 'hungerdining' ); ?>"
                    >
                        ↑
                    </button>

                    <button
                        type="button"
                        class="button button-small"
                        data-action="move-step-down"
                        aria-label="<?php esc_attr_e( 'Move step down', 'hungerdining' ); ?>"
                    >
                        ↓
                    </button>

                    <button
                        type="button"
                        class="button button-small"
                        data-action="remove-step"
                    >
                        <?php esc_html_e( 'Remove Step', 'hungerdining' ); ?>
                    </button>

                </div>

            </div>

            <div class="hd-recipe-step-body">

                <div class="hd-recipe-step-instructions">

                    <label>
                        <?php esc_html_e( 'Instructions', 'hungerdining' ); ?>
                    </label>

                    <textarea
                        data-field="description"
                        name="hd_recipe_steps[<?php echo esc_attr( $step_index ); ?>][description]"
                        rows="4"
                        maxlength="<?php echo esc_attr( self::MAX_DESCRIPTION_LENGTH ); ?>"
                        placeholder="<?php esc_attr_e( 'Describe what needs to be done in this step...', 'hungerdining' ); ?>"
                    ><?php echo esc_textarea( $description ); ?></textarea>

                </div>

                <div class="hd-recipe-step-options">

                    <div class="hd-recipe-step-image">

                        <label>
                            <?php esc_html_e( 'Step Image', 'hungerdining' ); ?>
                        </label>

                        <div
                            class="hd-step-image-preview"
                            data-image-container
                        >

                            <?php if ( $image_url ) : ?>

                                <img
                                    src="<?php echo esc_url( $image_url ); ?>"
                                    alt=""
                                    data-image-preview
                                />

                                <span data-image-placeholder hidden>
                                    <?php esc_html_e( 'No image selected', 'hungerdining' ); ?>
                                </span>

                            <?php else : ?>

                                <img
                                    src=""
                                    alt=""
                                    data-image-preview
                                    hidden
                                />

                                <span data-image-placeholder>
                                    <?php esc_html_e( 'No image selected', 'hungerdining' ); ?>
                                </span>

                            <?php endif; ?>

                        </div>

                        <input
                            type="hidden"
                            data-field="image_id"
                            name="hd_recipe_steps[<?php echo esc_attr( $step_index ); ?>][image_id]"
                            value="<?php echo esc_attr( $image_id ); ?>"
                        />

                        <div class="hd-step-image-actions">

                            <button
                                type="button"
                                class="button"
                                data-action="choose-image"
                            >
                                <?php esc_html_e( 'Choose Image', 'hungerdining' ); ?>
                            </button>

                            <button
                                type="button"
                                class="button"
                                data-action="remove-image"
                            >
                                <?php esc_html_e( 'Remove Image', 'hungerdining' ); ?>
                            </button>

                        </div>

                    </div>

                    <div class="hd-recipe-step-timer">

                        <label>
                            <?php esc_html_e( 'Timer (Minutes)', 'hungerdining' ); ?>
                        </label>

                        <input
                            type="number"
                            data-field="timer_minutes"
                            name="hd_recipe_steps[<?php echo esc_attr( $step_index ); ?>][timer_minutes]"
                            min="0"
                            max="10080"
                            step="1"
                            value="<?php echo esc_attr( $timer_minutes ); ?>"
                        />

                        <p class="description">
                            <?php
                            esc_html_e(
                                'Optional. Enter 0 when this step does not need a timer.',
                                'hungerdining'
                            );
                            ?>
                        </p>

                    </div>

                </div>

            </div>

        </section>

        <?php
    }

    /**
     * Save recipe cooking steps.
     *
     * @param int      $post_id Recipe ID.
     * @param \WP_Post $post    Recipe object.
     */
    public function save_recipe_steps( $post_id, $post ) {

        // Verify that the metabox was submitted.
        if (
            ! isset( $_POST['hd_recipe_steps_nonce'] ) ||
            ! is_string( $_POST['hd_recipe_steps_nonce'] ) ||
            ! isset( $_POST['hd_recipe_steps_present'] )
        ) {
            return;
        }

        // Verify nonce.
        $nonce = sanitize_text_field(
            wp_unslash( $_POST['hd_recipe_steps_nonce'] )
        );

        if (
            ! wp_verify_nonce(
                $nonce,
                'hd_save_recipe_steps'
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

        // Confirm the post type.
        if ( ! $post || 'hd_recipe' !== $post->post_type ) {
            return;
        }

        // Confirm editing permission.
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // Read submitted steps.
        $raw_steps = array();

        if (
            isset( $_POST['hd_recipe_steps'] ) &&
            is_array( $_POST['hd_recipe_steps'] )
        ) {
            $raw_steps = wp_unslash(
                $_POST['hd_recipe_steps']
            );
        }

        // Sanitize the steps.
        $steps = $this->sanitize_recipe_steps(
            $raw_steps
        );

        // Delete the metadata when there are no valid steps.
        if ( empty( $steps ) ) {

            delete_post_meta(
                $post_id,
                self::META_RECIPE_STEPS
            );

            return;
        }

        // Save all steps in one metadata value.
        update_post_meta(
            $post_id,
            self::META_RECIPE_STEPS,
            $steps
        );
    }

    /**
     * Retrieve recipe steps.
     *
     * @param int $post_id Recipe ID.
     * @return array
     */
    public function get_recipe_steps( $post_id ) {

        $steps = get_post_meta(
            $post_id,
            self::META_RECIPE_STEPS,
            true
        );

        if ( ! is_array( $steps ) ) {
            return array();
        }

        return $this->sanitize_recipe_steps( $steps );
    }

    /**
     * Load scripts and styles for recipe editing.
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

        // Load the WordPress Media Library.
        wp_enqueue_media();

        // Load the step editor JavaScript.
        wp_enqueue_script(
            'hd-recipe-steps',
            HUNGERDINING_URL . 'assets/js/hd-recipe-steps.js',
            array(),
            HUNGERDINING_VERSION,
            true
        );

        // Reuse the Stage 4 admin stylesheet.
        wp_enqueue_style(
            'hd-admin',
            HUNGERDINING_URL . 'assets/css/hd-admin.css',
            array(),
            HUNGERDINING_VERSION
        );
    }
}
