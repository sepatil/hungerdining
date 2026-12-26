<?php
/**
 * Recipe Ingredients Manager.
 *
 * @package Hungerdining
 */

namespace Hungerdining;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HD_Recipe_Ingredients {

    /**
     * Ingredient groups metadata key.
     */
    const META_INGREDIENT_GROUPS = '_hd_ingredient_groups';

    /**
     * Maximum number of groups per recipe.
     */
    const MAX_GROUPS = 20;

    /**
     * Maximum number of ingredients in each group.
     */
    const MAX_INGREDIENTS = 50;

    /**
     * Register ingredient metadata with WordPress.
     *
     * Supports the REST API.
     */
    public function register_meta_fields() {

        $ingredient_schema = array(
            'type'                 => 'object',
            'properties'           => array(
                'name' => array(
                    'type'      => 'string',
                    'maxLength' => 200,
                ),
                'quantity' => array(
                    'type'      => 'string',
                    'maxLength' => 50,
                ),
                'unit' => array(
                    'type'      => 'string',
                    'maxLength' => 50,
                ),
                'notes' => array(
                    'type'      => 'string',
                    'maxLength' => 255,
                ),
            ),
            'required'             => array( 'name' ),
            'additionalProperties' => false,
        );

        $group_schema = array(
            'type'                 => 'object',
            'properties'           => array(
                'group_name' => array(
                    'type'      => 'string',
                    'maxLength' => 100,
                ),
                'ingredients' => array(
                    'type'     => 'array',
                    'maxItems' => self::MAX_INGREDIENTS,
                    'items'    => $ingredient_schema,
                ),
            ),
            'required'             => array(
                'group_name',
                'ingredients',
            ),
            'additionalProperties' => false,
        );

        register_post_meta(
            'hd_recipe',
            self::META_INGREDIENT_GROUPS,
            array(
                'type'              => 'array',
                'single'            => true,
                'default'           => array(),
                'sanitize_callback' => array(
                    $this,
                    'sanitize_ingredient_groups',
                ),
                'auth_callback'     => array(
                    $this,
                    'can_edit_ingredient_meta',
                ),
                'show_in_rest'      => array(
                    'schema' => array(
                        'type'     => 'array',
                        'default'  => array(),
                        'maxItems' => self::MAX_GROUPS,
                        'items'    => $group_schema,
                    ),
                ),
            )
        );
    }

    /**
     * Check whether the current user can edit the recipe metadata.
     *
     * @param bool   $allowed  Existing permission.
     * @param string $meta_key Metadata key.
     * @param int    $post_id  Recipe ID.
     * @return bool
     */
    public function can_edit_ingredient_meta(
        $allowed,
        $meta_key,
        $post_id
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
     * Sanitize the complete ingredient groups array.
     *
     * @param mixed $value Ingredient groups.
     * @return array
     */
    public function sanitize_ingredient_groups( $value ) {

        if ( ! is_array( $value ) ) {
            return array();
        }

        $clean_groups = array();

        $groups = array_slice(
            $value,
            0,
            self::MAX_GROUPS
        );

        foreach ( $groups as $group ) {

            if ( ! is_array( $group ) ) {
                continue;
            }

            $group_name = $this->sanitize_limited_text(
                $group['group_name'] ?? '',
                100
            );

            $raw_ingredients = $group['ingredients'] ?? array();

            if ( ! is_array( $raw_ingredients ) ) {
                continue;
            }

            $clean_ingredients = array();

            $ingredients = array_slice(
                $raw_ingredients,
                0,
                self::MAX_INGREDIENTS
            );

            foreach ( $ingredients as $ingredient ) {

                if ( ! is_array( $ingredient ) ) {
                    continue;
                }

                $name = $this->sanitize_limited_text(
                    $ingredient['name'] ?? '',
                    200
                );

                // Ingredient name is required.
                if ( '' === $name ) {
                    continue;
                }

                $quantity = $this->sanitize_limited_text(
                    $ingredient['quantity'] ?? '',
                    50
                );

                $unit = $this->sanitize_limited_text(
                    $ingredient['unit'] ?? '',
                    50
                );

                $notes = $this->sanitize_limited_text(
                    $ingredient['notes'] ?? '',
                    255
                );

                $clean_ingredients[] = array(
                    'name'     => $name,
                    'quantity' => $quantity,
                    'unit'     => $unit,
                    'notes'    => $notes,
                );
            }

            // Do not store empty groups.
            if ( empty( $clean_ingredients ) ) {
                continue;
            }

            if ( '' === $group_name ) {
                $group_name = __( 'Ingredients', 'hungerdining' );
            }

            $clean_groups[] = array(
                'group_name'  => $group_name,
                'ingredients' => $clean_ingredients,
            );
        }

        return $clean_groups;
    }

    /**
     * Add the Ingredients metabox.
     *
     * @param \WP_Post $post Current recipe.
     */
    public function add_ingredients_meta_box( $post ) {

        add_meta_box(
            'hd_recipe_ingredients',
            __( 'Recipe Ingredients', 'hungerdining' ),
            array( $this, 'render_ingredients_meta_box' ),
            'hd_recipe',
            'normal',
            'high'
        );
    }

    /**
     * Render the ingredients metabox.
     *
     * @param \WP_Post $post Current recipe.
     */
    public function render_ingredients_meta_box( $post ) {

        wp_nonce_field(
            'hd_save_recipe_ingredients',
            'hd_ingredients_nonce'
        );

        $groups = $this->get_ingredient_groups( $post->ID );

        /*
         * Show an initial empty group on new recipes.
         * Empty rows are ignored when the recipe is saved.
         */
        if ( empty( $groups ) ) {
            $groups = array(
                array(
                    'group_name'  => '',
                    'ingredients' => array(
                        array(
                            'name'     => '',
                            'quantity' => '',
                            'unit'     => '',
                            'notes'    => '',
                        ),
                    ),
                ),
            );
        }
        ?>

        <div
            id="hd-ingredients-editor"
            class="hd-ingredients-editor"
        >

            <input
                type="hidden"
                name="hd_ingredients_present"
                value="1"
            />

            <p class="description">
                <?php
                esc_html_e(
                    'Organize ingredients into groups. You can add, remove and reorder groups and ingredients.',
                    'hungerdining'
                );
                ?>
            </p>

            <div
                class="hd-ingredient-groups"
                data-groups
            >

                <?php foreach ( $groups as $group_index => $group ) : ?>

                    <?php
                    $this->render_ingredient_group(
                        $group_index,
                        $group
                    );
                    ?>

                <?php endforeach; ?>

            </div>

            <p>
                <button
                    type="button"
                    class="button button-primary"
                    data-action="add-group"
                >
                    + <?php esc_html_e( 'Add Ingredient Group', 'hungerdining' ); ?>
                </button>
            </p>

        </div>

        <!-- New group template -->
        <template id="hd-ingredient-group-template">

            <section class="hd-ingredient-group">

                <div class="hd-ingredient-group-header">

                    <div class="hd-ingredient-group-title">
                        <label class="screen-reader-text">
                            <?php esc_html_e( 'Group Name', 'hungerdining' ); ?>
                        </label>

                        <input
                            type="text"
                            data-field="group_name"
                            placeholder="<?php esc_attr_e( 'e.g. For the gravy', 'hungerdining' ); ?>"
                            maxlength="100"
                        />
                    </div>

                    <div class="hd-ingredient-actions">

                        <button
                            type="button"
                            class="button button-small"
                            data-action="move-group-up"
                        >
                            ↑
                        </button>

                        <button
                            type="button"
                            class="button button-small"
                            data-action="move-group-down"
                        >
                            ↓
                        </button>

                        <button
                            type="button"
                            class="button button-small"
                            data-action="remove-group"
                        >
                            <?php esc_html_e( 'Remove Group', 'hungerdining' ); ?>
                        </button>

                    </div>

                </div>

                <div
                    class="hd-ingredient-rows"
                    data-ingredient-rows
                ></div>

                <button
                    type="button"
                    class="button"
                    data-action="add-ingredient"
                >
                    + <?php esc_html_e( 'Add Ingredient', 'hungerdining' ); ?>
                </button>

            </section>

        </template>

        <!-- New ingredient row template -->
        <template id="hd-ingredient-row-template">

            <div class="hd-ingredient-row">

                <input
                    type="text"
                    data-field="name"
                    placeholder="<?php esc_attr_e( 'Ingredient name', 'hungerdining' ); ?>"
                    maxlength="200"
                    aria-label="<?php esc_attr_e( 'Ingredient name', 'hungerdining' ); ?>"
                />

                <input
                    type="text"
                    data-field="quantity"
                    placeholder="<?php esc_attr_e( 'e.g. 250 or 1/2', 'hungerdining' ); ?>"
                    maxlength="50"
                    aria-label="<?php esc_attr_e( 'Ingredient quantity', 'hungerdining' ); ?>"
                />

                <input
                    type="text"
                    data-field="unit"
                    placeholder="<?php esc_attr_e( 'e.g. g, ml, tbsp', 'hungerdining' ); ?>"
                    maxlength="50"
                    aria-label="<?php esc_attr_e( 'Ingredient unit', 'hungerdining' ); ?>"
                />

                <input
                    type="text"
                    data-field="notes"
                    placeholder="<?php esc_attr_e( 'Notes', 'hungerdining' ); ?>"
                    maxlength="255"
                    aria-label="<?php esc_attr_e( 'Ingredient notes', 'hungerdining' ); ?>"
                />

                <div class="hd-ingredient-row-actions">

                    <button
                        type="button"
                        class="button button-small"
                        data-action="move-ingredient-up"
                        aria-label="<?php esc_attr_e( 'Move ingredient up', 'hungerdining' ); ?>"
                    >
                        ↑
                    </button>

                    <button
                        type="button"
                        class="button button-small"
                        data-action="move-ingredient-down"
                        aria-label="<?php esc_attr_e( 'Move ingredient down', 'hungerdining' ); ?>"
                    >
                        ↓
                    </button>

                    <button
                        type="button"
                        class="button button-small"
                        data-action="remove-ingredient"
                    >
                        <?php esc_html_e( 'Remove', 'hungerdining' ); ?>
                    </button>

                </div>

            </div>

        </template>

        <?php
    }

    /**
     * Render one ingredient group.
     *
     * @param int   $group_index Group index.
     * @param array $group       Group data.
     */
    private function render_ingredient_group( $group_index, $group ) {

        $group_name = isset( $group['group_name'] )
            ? $group['group_name']
            : '';

        $ingredients = isset( $group['ingredients'] )
            && is_array( $group['ingredients'] )
                ? $group['ingredients']
                : array();
        ?>

        <section class="hd-ingredient-group">

            <div class="hd-ingredient-group-header">

                <div class="hd-ingredient-group-title">

                    <label class="screen-reader-text">
                        <?php esc_html_e( 'Group Name', 'hungerdining' ); ?>
                    </label>

                    <input
                        type="text"
                        data-field="group_name"
                        name="hd_ingredient_groups[<?php echo esc_attr( $group_index ); ?>][group_name]"
                        value="<?php echo esc_attr( $group_name ); ?>"
                        placeholder="<?php esc_attr_e( 'e.g. For the gravy', 'hungerdining' ); ?>"
                        maxlength="100"
                    />

                </div>

                <div class="hd-ingredient-actions">

                    <button
                        type="button"
                        class="button button-small"
                        data-action="move-group-up"
                    >
                        ↑
                    </button>

                    <button
                        type="button"
                        class="button button-small"
                        data-action="move-group-down"
                    >
                        ↓
                    </button>

                    <button
                        type="button"
                        class="button button-small"
                        data-action="remove-group"
                    >
                        <?php esc_html_e( 'Remove Group', 'hungerdining' ); ?>
                    </button>

                </div>

            </div>

            <div
                class="hd-ingredient-rows"
                data-ingredient-rows
            >

                <?php foreach ( $ingredients as $ingredient_index => $ingredient ) : ?>

                    <?php
                    $this->render_ingredient_row(
                        $group_index,
                        $ingredient_index,
                        $ingredient
                    );
                    ?>

                <?php endforeach; ?>

            </div>

            <button
                type="button"
                class="button"
                data-action="add-ingredient"
            >
                + <?php esc_html_e( 'Add Ingredient', 'hungerdining' ); ?>
            </button>

        </section>

        <?php
    }

    /**
     * Render one ingredient row.
     *
     * @param int   $group_index      Group index.
     * @param int   $ingredient_index Ingredient index.
     * @param array $ingredient       Ingredient data.
     */
    private function render_ingredient_row(
        $group_index,
        $ingredient_index,
        $ingredient
    ) {

        $fields = array(
            'name',
            'quantity',
            'unit',
            'notes',
        );
        ?>

        <div class="hd-ingredient-row">

            <?php foreach ( $fields as $field ) : ?>

                <input
                    type="text"
                    data-field="<?php echo esc_attr( $field ); ?>"
                    name="hd_ingredient_groups[<?php echo esc_attr( $group_index ); ?>][ingredients][<?php echo esc_attr( $ingredient_index ); ?>][<?php echo esc_attr( $field ); ?>]"
                    value="<?php echo esc_attr( $ingredient[ $field ] ?? '' ); ?>"
                    maxlength="<?php echo 'name' === $field ? '200' : ( 'notes' === $field ? '255' : '50' ); ?>"
                    placeholder="<?php
                        echo esc_attr(
                            $this->get_field_placeholder( $field )
                        );
                    ?>"
                    aria-label="<?php
                        echo esc_attr(
                            $this->get_field_label( $field )
                        );
                    ?>"
                />

            <?php endforeach; ?>

            <div class="hd-ingredient-row-actions">

                <button
                    type="button"
                    class="button button-small"
                    data-action="move-ingredient-up"
                    aria-label="<?php esc_attr_e( 'Move ingredient up', 'hungerdining' ); ?>"
                >
                    ↑
                </button>

                <button
                    type="button"
                    class="button button-small"
                    data-action="move-ingredient-down"
                    aria-label="<?php esc_attr_e( 'Move ingredient down', 'hungerdining' ); ?>"
                >
                    ↓
                </button>

                <button
                    type="button"
                    class="button button-small"
                    data-action="remove-ingredient"
                >
                    <?php esc_html_e( 'Remove', 'hungerdining' ); ?>
                </button>

            </div>

        </div>

        <?php
    }

    /**
     * Return a field placeholder.
     *
     * @param string $field Field key.
     * @return string
     */
    private function get_field_placeholder( $field ) {

        $placeholders = array(
            'name'     => __( 'Ingredient name', 'hungerdining' ),
            'quantity' => __( 'e.g. 250 or 1/2', 'hungerdining' ),
            'unit'     => __( 'e.g. g, ml, tbsp', 'hungerdining' ),
            'notes'    => __( 'Notes', 'hungerdining' ),
        );

        return $placeholders[ $field ] ?? '';
    }

    /**
     * Return an accessible field label.
     *
     * @param string $field Field key.
     * @return string
     */
    private function get_field_label( $field ) {

        $labels = array(
            'name'     => __( 'Ingredient name', 'hungerdining' ),
            'quantity' => __( 'Ingredient quantity', 'hungerdining' ),
            'unit'     => __( 'Ingredient unit', 'hungerdining' ),
            'notes'    => __( 'Ingredient notes', 'hungerdining' ),
        );

        return $labels[ $field ] ?? '';
    }

    /**
     * Save recipe ingredient groups.
     *
     * @param int      $post_id Recipe ID.
     * @param \WP_Post $post    Recipe object.
     */
    public function save_ingredients( $post_id, $post ) {

        // Confirm the metabox submitted its nonce and marker.
        if (
            ! isset( $_POST['hd_ingredients_nonce'] ) ||
            ! isset( $_POST['hd_ingredients_present'] )
        ) {
            return;
        }

        $nonce = sanitize_text_field(
            wp_unslash( $_POST['hd_ingredients_nonce'] )
        );

        if (
            ! wp_verify_nonce(
                $nonce,
                'hd_save_recipe_ingredients'
            )
        ) {
            return;
        }

        // Prevent saving during autosave.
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

        // Check the current user's permission.
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $raw_groups = array();

        if (
            isset( $_POST['hd_ingredient_groups'] ) &&
            is_array( $_POST['hd_ingredient_groups'] )
        ) {
            $raw_groups = wp_unslash(
                $_POST['hd_ingredient_groups']
            );
        }

        $groups = $this->sanitize_ingredient_groups(
            $raw_groups
        );

        if ( empty( $groups ) ) {

            delete_post_meta(
                $post_id,
                self::META_INGREDIENT_GROUPS
            );

            return;
        }

        update_post_meta(
            $post_id,
            self::META_INGREDIENT_GROUPS,
            $groups
        );
    }

    /**
     * Retrieve ingredient groups for a recipe.
     *
     * @param int $post_id Recipe ID.
     * @return array
     */
    public function get_ingredient_groups( $post_id ) {

        $groups = get_post_meta(
            $post_id,
            self::META_INGREDIENT_GROUPS,
            true
        );

        if ( ! is_array( $groups ) ) {
            return array();
        }

        return $this->sanitize_ingredient_groups( $groups );
    }

    /**
     * Load ingredient editor assets.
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

        wp_enqueue_script(
            'hd-ingredients',
            HUNGERDINING_URL . 'assets/js/hd-ingredients.js',
            array(),
            HUNGERDINING_VERSION,
            true
        );

        wp_enqueue_style(
            'hd-admin',
            HUNGERDINING_URL . 'assets/css/hd-admin.css',
            array(),
            HUNGERDINING_VERSION
        );
    }
}
