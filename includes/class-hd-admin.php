<?php
/**
 * Hungerdining Admin Manager.
 *
 * @package Hungerdining
 */

namespace Hungerdining;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HD_Admin {

    /**
     * Dashboard page slug.
     */
    const DASHBOARD_SLUG = 'hd-recipe-dashboard';

    /**
     * Register admin hooks.
     */
    public function register_hooks() {

        add_action(
            'admin_menu',
            array( $this, 'register_admin_menu' )
        );

        add_action(
            'admin_enqueue_scripts',
            array( $this, 'enqueue_admin_assets' )
        );
    }

    /**
     * Register Hungerdining dashboard.
     */
    public function register_admin_menu() {

        add_submenu_page(
            'edit.php?post_type=hd_recipe',
            __( 'Hungerdining Dashboard', 'hungerdining' ),
            __( 'Dashboard', 'hungerdining' ),
            'edit_posts',
            self::DASHBOARD_SLUG,
            array( $this, 'render_dashboard' )
        );
    }

    /**
     * Get recipe post counts.
     *
     * @return object
     */
    private function get_recipe_counts() {

        $counts = wp_count_posts( 'hd_recipe' );

        if ( ! $counts ) {
            return (object) array();
        }

        return $counts;
    }

    /**
     * Get recipe taxonomy counts.
     *
     * @param string $taxonomy Taxonomy name.
     * @return int
     */
    private function get_taxonomy_count( $taxonomy ) {

        $count = wp_count_terms(
            array(
                'taxonomy'   => $taxonomy,
                'hide_empty' => false,
            )
        );

        if ( is_wp_error( $count ) ) {
            return 0;
        }

        return absint( $count );
    }

    /**
     * Get recent recipes.
     *
     * @return WP_Query
     */
    private function get_recent_recipes() {

        return new \WP_Query(
            array(
                'post_type'      => 'hd_recipe',
                'post_status'    => array(
                    'publish',
                    'draft',
                    'pending',
                    'private',
                ),
                'posts_per_page' => 5,
                'orderby'        => 'modified',
                'order'          => 'DESC',
                'no_found_rows'  => true,
            )
        );
    }

    /**
     * Render dashboard page.
     */
    public function render_dashboard() {

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_die(
                esc_html__(
                    'You do not have permission to access this page.',
                    'hungerdining'
                )
            );
        }

        $counts = $this->get_recipe_counts();

        $published = isset( $counts->publish )
            ? absint( $counts->publish )
            : 0;

        $draft = isset( $counts->draft )
            ? absint( $counts->draft )
            : 0;

        $pending = isset( $counts->pending )
            ? absint( $counts->pending )
            : 0;

        $private = isset( $counts->private )
            ? absint( $counts->private )
            : 0;

        $categories = $this->get_taxonomy_count(
            'hd_recipe_category'
        );

        $cuisines = $this->get_taxonomy_count(
            'hd_cuisine'
        );

        $tags = $this->get_taxonomy_count(
            'hd_recipe_tag'
        );

        $recent_recipes = $this->get_recent_recipes();

        $add_recipe_url = admin_url(
            'post-new.php?post_type=hd_recipe'
        );

        $all_recipes_url = admin_url(
            'edit.php?post_type=hd_recipe'
        );

        $category_url = admin_url(
            'edit-tags.php?taxonomy=hd_recipe_category&post_type=hd_recipe'
        );

        $cuisine_url = admin_url(
            'edit-tags.php?taxonomy=hd_cuisine&post_type=hd_recipe'
        );

        $tag_url = admin_url(
            'edit-tags.php?taxonomy=hd_recipe_tag&post_type=hd_recipe'
        );
        ?>

        <div class="wrap hd-dashboard-wrap">

            <div class="hd-dashboard-header">

                <div class="hd-dashboard-heading">

                    <span class="hd-dashboard-eyebrow">
                        <?php
                        esc_html_e(
                            'RECIPE MANAGEMENT',
                            'hungerdining'
                        );
                        ?>
                    </span>

                    <h1>
                        <?php
                        esc_html_e(
                            'Hungerdining Dashboard',
                            'hungerdining'
                        );
                        ?>
                    </h1>

                    <p>
                        <?php
                        esc_html_e(
                            'Manage recipes, ingredients, cooking instructions and nutrition information from one place.',
                            'hungerdining'
                        );
                        ?>
                    </p>

                </div>

                <div class="hd-dashboard-actions">

                    <a
                        href="<?php echo esc_url( $add_recipe_url ); ?>"
                        class="button hd-button-primary"
                    >
                        <span class="dashicons dashicons-plus-alt2"></span>

                        <?php
                        esc_html_e(
                            'Add New Recipe',
                            'hungerdining'
                        );
                        ?>
                    </a>

                    <a
                        href="<?php echo esc_url( $all_recipes_url ); ?>"
                        class="button hd-button-secondary"
                    >
                        <?php
                        esc_html_e(
                            'View All Recipes',
                            'hungerdining'
                        );
                        ?>
                    </a>

                </div>

            </div>

            <!-- Recipe statistics -->

            <div class="hd-dashboard-section">

                <div class="hd-section-heading">

                    <div>
                        <h2>
                            <?php
                            esc_html_e(
                                'Recipe Overview',
                                'hungerdining'
                            );
                            ?>
                        </h2>

                        <p>
                            <?php
                            esc_html_e(
                                'Current recipe publishing status.',
                                'hungerdining'
                            );
                            ?>
                        </p>
                    </div>

                </div>

                <div class="hd-stat-grid">

                    <?php
                    $statistics = array(
                        array(
                            'label' => __( 'Published Recipes', 'hungerdining' ),
                            'count' => $published,
                            'icon'  => 'dashicons-yes-alt',
                            'class' => 'published',
                            'url'   => add_query_arg(
                                'post_status',
                                'publish',
                                $all_recipes_url
                            ),
                        ),

                        array(
                            'label' => __( 'Draft Recipes', 'hungerdining' ),
                            'count' => $draft,
                            'icon'  => 'dashicons-edit',
                            'class' => 'draft',
                            'url'   => add_query_arg(
                                'post_status',
                                'draft',
                                $all_recipes_url
                            ),
                        ),

                        array(
                            'label' => __( 'Pending Review', 'hungerdining' ),
                            'count' => $pending,
                            'icon'  => 'dashicons-clock',
                            'class' => 'pending',
                            'url'   => add_query_arg(
                                'post_status',
                                'pending',
                                $all_recipes_url
                            ),
                        ),

                        array(
                            'label' => __( 'Private Recipes', 'hungerdining' ),
                            'count' => $private,
                            'icon'  => 'dashicons-lock',
                            'class' => 'private',
                            'url'   => add_query_arg(
                                'post_status',
                                'private',
                                $all_recipes_url
                            ),
                        ),
                    );
                    ?>

                    <?php foreach ( $statistics as $stat ) : ?>

                        <a
                            href="<?php echo esc_url( $stat['url'] ); ?>"
                            class="hd-stat-card <?php echo esc_attr( $stat['class'] ); ?>"
                        >

                            <div class="hd-stat-icon">
                                <span class="dashicons <?php echo esc_attr( $stat['icon'] ); ?>"></span>
                            </div>

                            <div class="hd-stat-content">

                                <span class="hd-stat-label">
                                    <?php echo esc_html( $stat['label'] ); ?>
                                </span>

                                <strong class="hd-stat-count">
                                    <?php echo esc_html( number_format_i18n( $stat['count'] ) ); ?>
                                </strong>

                            </div>

                            <span class="dashicons dashicons-arrow-right-alt2 hd-stat-arrow"></span>

                        </a>

                    <?php endforeach; ?>

                </div>

            </div>

            <!-- Taxonomy overview -->

            <div class="hd-dashboard-section">

                <div class="hd-section-heading">

                    <div>
                        <h2>
                            <?php
                            esc_html_e(
                                'Recipe Organization',
                                'hungerdining'
                            );
                            ?>
                        </h2>

                        <p>
                            <?php
                            esc_html_e(
                                'Organize recipes using categories, cuisines and tags.',
                                'hungerdining'
                            );
                            ?>
                        </p>
                    </div>

                </div>

                <div class="hd-taxonomy-grid">

                    <a
                        href="<?php echo esc_url( $category_url ); ?>"
                        class="hd-taxonomy-card"
                    >

                        <span class="dashicons dashicons-category"></span>

                        <div>
                            <strong>
                                <?php esc_html_e( 'Recipe Categories', 'hungerdining' ); ?>
                            </strong>

                            <span>
                                <?php
                                echo esc_html(
                                    sprintf(
                                        _n(
                                            '%s category',
                                            '%s categories',
                                            $categories,
                                            'hungerdining'
                                        ),
                                        number_format_i18n( $categories )
                                    )
                                );
                                ?>
                            </span>
                        </div>

                        <span class="dashicons dashicons-arrow-right-alt2"></span>

                    </a>

                    <a
                        href="<?php echo esc_url( $cuisine_url ); ?>"
                        class="hd-taxonomy-card"
                    >

                        <span class="dashicons dashicons-food"></span>

                        <div>
                            <strong>
                                <?php esc_html_e( 'Cuisines', 'hungerdining' ); ?>
                            </strong>

                            <span>
                                <?php
                                echo esc_html(
                                    sprintf(
                                        _n(
                                            '%s cuisine',
                                            '%s cuisines',
                                            $cuisines,
                                            'hungerdining'
                                        ),
                                        number_format_i18n( $cuisines )
                                    )
                                );
                                ?>
                            </span>
                        </div>

                        <span class="dashicons dashicons-arrow-right-alt2"></span>

                    </a>

                    <a
                        href="<?php echo esc_url( $tag_url ); ?>"
                        class="hd-taxonomy-card"
                    >

                        <span class="dashicons dashicons-tag"></span>

                        <div>
                            <strong>
                                <?php esc_html_e( 'Recipe Tags', 'hungerdining' ); ?>
                            </strong>

                            <span>
                                <?php
                                echo esc_html(
                                    sprintf(
                                        _n(
                                            '%s tag',
                                            '%s tags',
                                            $tags,
                                            'hungerdining'
                                        ),
                                        number_format_i18n( $tags )
                                    )
                                );
                                ?>
                            </span>
                        </div>

                        <span class="dashicons dashicons-arrow-right-alt2"></span>

                    </a>

                </div>

            </div>

            <!-- Recent recipes -->

            <div class="hd-dashboard-section">

                <div class="hd-section-heading hd-recent-heading">

                    <div>
                        <h2>
                            <?php
                            esc_html_e(
                                'Recently Updated Recipes',
                                'hungerdining'
                            );
                            ?>
                        </h2>

                        <p>
                            <?php
                            esc_html_e(
                                'Your latest recipe content.',
                                'hungerdining'
                            );
                            ?>
                        </p>
                    </div>

                    <a
                        href="<?php echo esc_url( $all_recipes_url ); ?>"
                        class="hd-text-link"
                    >
                        <?php
                        esc_html_e(
                            'View all recipes',
                            'hungerdining'
                        );
                        ?>
                        <span class="dashicons dashicons-arrow-right-alt2"></span>
                    </a>

                </div>

                <div class="hd-recent-recipes-card">

                    <?php if ( $recent_recipes->have_posts() ) : ?>

                        <div class="hd-dashboard-search">

                            <label for="hd-recipe-dashboard-search">
                                <?php esc_html_e( 'Search recent recipes', 'hungerdining' ); ?>
                            </label>

                            <input
                                type="search"
                                id="hd-recipe-dashboard-search"
                                placeholder="<?php esc_attr_e( 'Type a recipe name...', 'hungerdining' ); ?>"
                            />

                        </div>

                        <table class="widefat striped hd-recent-table">

                            <thead>
                                <tr>
                                    <th>
                                        <?php esc_html_e( 'Recipe', 'hungerdining' ); ?>
                                    </th>

                                    <th>
                                        <?php esc_html_e( 'Status', 'hungerdining' ); ?>
                                    </th>

                                    <th>
                                        <?php esc_html_e( 'Last Updated', 'hungerdining' ); ?>
                                    </th>

                                    <th>
                                        <?php esc_html_e( 'Action', 'hungerdining' ); ?>
                                    </th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php while ( $recent_recipes->have_posts() ) : ?>

                                    <?php
                                    $recent_recipes->the_post();

                                    $recipe_id = get_the_ID();

                                    $status = get_post_status(
                                        $recipe_id
                                    );

                                    $edit_url = get_edit_post_link(
                                        $recipe_id,
                                        ''
                                    );
                                    ?>

                                    <tr>

                                        <td>

                                            <div class="hd-recent-recipe">

                                                <?php if ( has_post_thumbnail( $recipe_id ) ) : ?>

                                                    <?php
                                                    echo get_the_post_thumbnail(
                                                        $recipe_id,
                                                        array( 48, 48 ),
                                                        array(
                                                            'class' => 'hd-recent-thumb',
                                                        )
                                                    );
                                                    ?>

                                                <?php else : ?>

                                                    <span class="hd-recent-placeholder">
                                                        <span class="dashicons dashicons-food"></span>
                                                    </span>

                                                <?php endif; ?>

                                                <strong>
                                                    <?php the_title(); ?>
                                                </strong>

                                            </div>

                                        </td>

                                        <td>
                                            <span class="hd-status-badge hd-status-<?php echo esc_attr( $status ); ?>">
                                                <?php
                                                echo esc_html(
                                                    ucfirst( $status )
                                                );
                                                ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?php
                                            echo esc_html(
                                                get_the_modified_date(
                                                    get_option( 'date_format' )
                                                )
                                            );
                                            ?>
                                        </td>

                                        <td>

                                            <?php if ( $edit_url ) : ?>

                                                <a href="<?php echo esc_url( $edit_url ); ?>">
                                                    <?php esc_html_e( 'Edit', 'hungerdining' ); ?>
                                                </a>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            </tbody>

                        </table>

                    <?php else : ?>

                        <div class="hd-empty-state">

                            <span class="dashicons dashicons-food"></span>

                            <h3>
                                <?php
                                esc_html_e(
                                    'No recipes yet',
                                    'hungerdining'
                                );
                                ?>
                            </h3>

                            <p>
                                <?php
                                esc_html_e(
                                    'Create your first recipe to start building your recipe library.',
                                    'hungerdining'
                                );
                                ?>
                            </p>

                            <a
                                href="<?php echo esc_url( $add_recipe_url ); ?>"
                                class="button hd-button-primary"
                            >
                                <?php
                                esc_html_e(
                                    'Create First Recipe',
                                    'hungerdining'
                                );
                                ?>
                            </a>

                        </div>

                    <?php endif; ?>

                    <?php wp_reset_postdata(); ?>

                </div>

            </div>

            <!-- Quick actions -->

            <div class="hd-dashboard-section">

                <div class="hd-section-heading">
                    <div>
                        <h2>
                            <?php
                            esc_html_e(
                                'Quick Actions',
                                'hungerdining'
                            );
                            ?>
                        </h2>
                    </div>
                </div>

                <div class="hd-quick-actions">

                    <a href="<?php echo esc_url( $add_recipe_url ); ?>">
                        <span class="dashicons dashicons-plus-alt2"></span>
                        <?php esc_html_e( 'Add Recipe', 'hungerdining' ); ?>
                    </a>

                    <a href="<?php echo esc_url( $category_url ); ?>">
                        <span class="dashicons dashicons-category"></span>
                        <?php esc_html_e( 'Manage Categories', 'hungerdining' ); ?>
                    </a>

                    <a href="<?php echo esc_url( $cuisine_url ); ?>">
                        <span class="dashicons dashicons-food"></span>
                        <?php esc_html_e( 'Manage Cuisines', 'hungerdining' ); ?>
                    </a>

                    <a href="<?php echo esc_url( $tag_url ); ?>">
                        <span class="dashicons dashicons-tag"></span>
                        <?php esc_html_e( 'Manage Tags', 'hungerdining' ); ?>
                    </a>

                </div>

            </div>

            <div class="hd-dashboard-footer">
                <?php
                printf(
                    /* translators: %s: plugin version */
                    esc_html__( 'Hungerdining Recipe Manager · Version %s', 'hungerdining' ),
                    esc_html( HUNGERDINING_VERSION )
                );
                ?>
            </div>

        </div>

        <?php
    }

    /**
     * Load admin assets on Hungerdining screens.
     *
     * @param string $hook_suffix Current admin screen hook.
     */
    public function enqueue_admin_assets( $hook_suffix ) {

        $screen = get_current_screen();

        if ( ! $screen ) {
            return;
        }

        $is_recipe_editor = (
            in_array(
                $hook_suffix,
                array( 'post.php', 'post-new.php' ),
                true
            ) &&
            'hd_recipe' === $screen->post_type
        );

        $is_dashboard = (
            'hd_recipe_page_' . self::DASHBOARD_SLUG === $hook_suffix
        );

        if ( ! $is_recipe_editor && ! $is_dashboard ) {
            return;
        }

        wp_enqueue_style(
            'hd-admin',
            HUNGERDINING_URL . 'assets/css/hd-admin.css',
            array(),
            HUNGERDINING_VERSION
        );

        wp_enqueue_script(
            'hd-admin',
            HUNGERDINING_URL . 'assets/js/hd-admin.js',
            array(),
            HUNGERDINING_VERSION,
            true
        );

        wp_localize_script(
            'hd-admin',
            'hdAdmin',
            array(
                'dashboardUrl' => admin_url(
                    'edit.php?post_type=hd_recipe&page=' . self::DASHBOARD_SLUG
                ),
                'postType' => 'hd_recipe',
            )
        );
    }
}
