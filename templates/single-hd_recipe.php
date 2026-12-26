
<?php
/**
 * Single Recipe Template.
 *
 * @package Hungerdining
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();
?>

<main id="primary" class="hd-single-recipe">

    <div class="hd-container">

        <?php
        while ( have_posts() ) :
            the_post();

            $recipe_id = get_the_ID();

            /*
             * Recipe details.
             */
            $prep_time = \Hungerdining\HD_Recipe_Data::get_detail(
                $recipe_id,
                'prep_time'
            );

            $cook_time = \Hungerdining\HD_Recipe_Data::get_detail(
                $recipe_id,
                'cook_time'
            );

            $total_time = \Hungerdining\HD_Recipe_Data::get_detail(
                $recipe_id,
                'total_time'
            );

            $servings = \Hungerdining\HD_Recipe_Data::get_detail(
                $recipe_id,
                'servings'
            );

            $difficulty = \Hungerdining\HD_Recipe_Data::get_detail(
                $recipe_id,
                'difficulty'
            );

            /*
             * Advanced recipe data.
             */
            $ingredients = \Hungerdining\HD_Recipe_Data::get_ingredients(
                $recipe_id
            );

            $steps = \Hungerdining\HD_Recipe_Data::get_steps(
                $recipe_id
            );

            $nutrition = \Hungerdining\HD_Recipe_Data::get_nutrition(
                $recipe_id
            );

            /*
             * Recipe taxonomies.
             */
            $categories = get_the_terms(
                $recipe_id,
                'hd_recipe_category'
            );

            $cuisines = get_the_terms(
                $recipe_id,
                'hd_cuisine'
            );

            $tags = get_the_terms(
                $recipe_id,
                'hd_recipe_tag'
            );

            $thumbnail = get_the_post_thumbnail_url(
                $recipe_id,
                'full'
            );
            ?>

            <article <?php post_class( 'hd-recipe-detail' ); ?>>

                <!-- Breadcrumb -->
                <nav
                    class="hd-breadcrumb"
                    aria-label="<?php esc_attr_e( 'Breadcrumb', 'hungerdining' ); ?>"
                >

                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>">
                        <?php esc_html_e( 'Home', 'hungerdining' ); ?>
                    </a>

                    <span aria-hidden="true">/</span>

                    <a href="<?php echo esc_url( get_post_type_archive_link( 'hd_recipe' ) ); ?>">
                        <?php esc_html_e( 'Recipes', 'hungerdining' ); ?>
                    </a>

                    <span aria-hidden="true">/</span>

                    <span aria-current="page">
                        <?php the_title(); ?>
                    </span>

                </nav>

                <!-- Recipe Header -->
                <header class="hd-recipe-header">

                    <?php if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) : ?>

                        <div class="hd-recipe-categories">

                            <?php foreach ( $categories as $category ) : ?>

                                <?php
                                $category_link = get_term_link( $category );
                                ?>

                                <?php if ( ! is_wp_error( $category_link ) ) : ?>

                                    <a href="<?php echo esc_url( $category_link ); ?>">
                                        <?php echo esc_html( $category->name ); ?>
                                    </a>

                                <?php endif; ?>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                    <h1 class="hd-recipe-title">
                        <?php the_title(); ?>
                    </h1>

                    <?php if ( has_excerpt() ) : ?>

                        <div class="hd-recipe-excerpt">
                            <?php the_excerpt(); ?>
                        </div>

                    <?php endif; ?>

                    <div class="hd-recipe-author">

                        <span>
                            <?php esc_html_e( 'By', 'hungerdining' ); ?>
                            <?php the_author(); ?>
                        </span>

                        <span aria-hidden="true">•</span>

                        <time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>">
                            <?php echo esc_html( get_the_date() ); ?>
                        </time>

                    </div>

                </header>

                <!-- Featured Image -->
                <div class="hd-recipe-featured-image">

                    <?php if ( $thumbnail ) : ?>

                        <img
                            src="<?php echo esc_url( $thumbnail ); ?>"
                            alt="<?php echo esc_attr( get_the_title() ); ?>"
                            loading="eager"
                        />

                    <?php else : ?>

                        <div class="hd-recipe-card__placeholder">
                            <?php esc_html_e( 'Recipe image', 'hungerdining' ); ?>
                        </div>

                    <?php endif; ?>

                </div>

                <!-- Recipe Summary -->
                <section
                    class="hd-recipe-summary"
                    aria-label="<?php esc_attr_e( 'Recipe information', 'hungerdining' ); ?>"
                >

                    <?php
                    $summary_items = array(
                        array(
                            'label'  => __( 'Prep Time', 'hungerdining' ),
                            'value'  => $prep_time,
                            'suffix' => __( 'min', 'hungerdining' ),
                        ),
                        array(
                            'label'  => __( 'Cook Time', 'hungerdining' ),
                            'value'  => $cook_time,
                            'suffix' => __( 'min', 'hungerdining' ),
                        ),
                        array(
                            'label'  => __( 'Total Time', 'hungerdining' ),
                            'value'  => $total_time,
                            'suffix' => __( 'min', 'hungerdining' ),
                        ),
                        array(
                            'label'  => __( 'Servings', 'hungerdining' ),
                            'value'  => $servings,
                            'suffix' => '',
                        ),
                        array(
                            'label'  => __( 'Difficulty', 'hungerdining' ),
                            'value'  => $difficulty,
                            'suffix' => '',
                        ),
                    );
                    ?>

                    <div class="hd-recipe-summary-grid">

                        <?php foreach ( $summary_items as $item ) : ?>

                            <?php
                            $value = $item['value'];

                            if (
                                ! is_scalar( $value ) ||
                                '' === (string) $value
                            ) {
                                continue;
                            }
                            ?>

                            <div class="hd-recipe-summary-item">

                                <span class="hd-recipe-summary-item__label">
                                    <?php echo esc_html( $item['label'] ); ?>
                                </span>

                                <strong class="hd-recipe-summary-item__value">
                                    <?php echo esc_html( $value ); ?>
                                    <?php echo esc_html( $item['suffix'] ); ?>
                                </strong>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </section>

                <!-- Recipe Description -->
                <?php if ( trim( get_the_content() ) ) : ?>

                    <section class="hd-recipe-description">

                        <h2>
                            <?php esc_html_e( 'About This Recipe', 'hungerdining' ); ?>
                        </h2>

                        <div class="hd-recipe-description__content">
                            <?php the_content(); ?>
                        </div>

                    </section>

                <?php endif; ?>

                <!-- Ingredients and Instructions -->
                <div class="hd-recipe-body">

                    <!-- Ingredients -->
                    <section class="hd-recipe-ingredients">

                        <div class="hd-section-heading">

                            <span class="hd-eyebrow">
                                <?php esc_html_e( 'What You Need', 'hungerdining' ); ?>
                            </span>

                            <h2>
                                <?php esc_html_e( 'Ingredients', 'hungerdining' ); ?>
                            </h2>

                        </div>

                        <?php if ( ! empty( $ingredients ) ) : ?>

                            <?php foreach ( $ingredients as $group ) : ?>

                                <?php
                                $group_title = \Hungerdining\HD_Recipe_Data::get_array_value(
                                    $group,
                                    array( 'title', 'name', 'group_name' )
                                );

                                $group_items = (
                                    is_array( $group ) &&
                                    isset( $group['items'] ) &&
                                    is_array( $group['items'] )
                                ) ? $group['items'] : array();
                                ?>

                                <div class="hd-ingredient-group">

                                    <?php if ( $group_title ) : ?>

                                        <h3>
                                            <?php echo esc_html( $group_title ); ?>
                                        </h3>

                                    <?php endif; ?>

                                    <?php if ( ! empty( $group_items ) ) : ?>

                                        <ul class="hd-ingredient-list">

                                            <?php foreach ( $group_items as $ingredient ) : ?>

                                                <?php
                                                $name = \Hungerdining\HD_Recipe_Data::get_array_value(
                                                    $ingredient,
                                                    array(
                                                        'name',
                                                        'ingredient',
                                                        'item',
                                                        'title',
                                                    )
                                                );

                                                $quantity = \Hungerdining\HD_Recipe_Data::get_array_value(
                                                    $ingredient,
                                                    array(
                                                        'quantity',
                                                        'amount',
                                                        'qty',
                                                    )
                                                );

                                                $unit = \Hungerdining\HD_Recipe_Data::get_array_value(
                                                    $ingredient,
                                                    array(
                                                        'unit',
                                                        'measurement',
                                                    )
                                                );

                                                $notes = \Hungerdining\HD_Recipe_Data::get_array_value(
                                                    $ingredient,
                                                    array(
                                                        'notes',
                                                        'note',
                                                    )
                                                );

                                                if ( '' === $name ) {
                                                    continue;
                                                }
                                                ?>

                                                <li>

                                                    <span class="hd-ingredient-list__name">
                                                        <?php echo esc_html( $name ); ?>
                                                    </span>

                                                    <?php if ( $quantity || $unit ) : ?>

                                                        <span class="hd-ingredient-list__quantity">
                                                            <?php
                                                            echo esc_html(
                                                                trim( $quantity . ' ' . $unit )
                                                            );
                                                            ?>
                                                        </span>

                                                    <?php endif; ?>

                                                    <?php if ( $notes ) : ?>

                                                        <small class="hd-ingredient-list__notes">
                                                            <?php echo esc_html( $notes ); ?>
                                                        </small>

                                                    <?php endif; ?>

                                                </li>

                                            <?php endforeach; ?>

                                        </ul>

                                    <?php endif; ?>

                                </div>

                            <?php endforeach; ?>

                        <?php else : ?>

                            <p class="hd-recipe-notice">
                                <?php esc_html_e( 'Ingredients have not been added to this recipe yet.', 'hungerdining' ); ?>
                            </p>

                        <?php endif; ?>

                    </section>

                    <!-- Cooking Instructions -->
                    <section class="hd-recipe-instructions">

                        <div class="hd-section-heading">

                            <span class="hd-eyebrow">
                                <?php esc_html_e( 'Let’s Get Cooking', 'hungerdining' ); ?>
                            </span>

                            <h2>
                                <?php esc_html_e( 'Cooking Instructions', 'hungerdining' ); ?>
                            </h2>

                        </div>

                        <?php if ( ! empty( $steps ) ) : ?>

                            <ol class="hd-recipe-steps">

                                <?php foreach ( $steps as $index => $step ) : ?>

                                    <?php
                                    $step_title = \Hungerdining\HD_Recipe_Data::get_array_value(
                                        $step,
                                        array(
                                            'title',
                                            'step_title',
                                            'heading',
                                        )
                                    );

                                    $step_description = \Hungerdining\HD_Recipe_Data::get_array_value(
                                        $step,
                                        array(
                                            'description',
                                            'step_description',
                                            'instruction',
                                            'instruction_text',
                                            'content',
                                            'step',
                                            'text',
                                        )
                                    );

                                    $step_timer = \Hungerdining\HD_Recipe_Data::get_array_value(
                                        $step,
                                        array(
                                            'timer',
                                            'time',
                                            'duration',
                                        )
                                    );

                                    if (
                                        '' === $step_description &&
                                        '' === $step_title
                                    ) {
                                        continue;
                                    }
                                    ?>

                                    <li class="hd-recipe-step">

                                        <span class="hd-recipe-step__number">
                                            <?php echo esc_html( $index + 1 ); ?>
                                        </span>

                                        <div class="hd-recipe-step__content">

                                            <?php if ( $step_title ) : ?>

                                                <h3>
                                                    <?php echo esc_html( $step_title ); ?>
                                                </h3>

                                            <?php endif; ?>

                                            <?php if ( $step_description ) : ?>

                                                <p>
                                                    <?php echo esc_html( $step_description ); ?>
                                                </p>

                                            <?php endif; ?>

                                            <?php if ( $step_timer ) : ?>

                                                <span class="hd-recipe-step__timer">

                                                    <?php
                                                    printf(
                                                        /* translators: %s: Step duration. */
                                                        esc_html__(
                                                            'Suggested time: %s',
                                                            'hungerdining'
                                                        ),
                                                        esc_html( $step_timer )
                                                    );
                                                    ?>

                                                </span>

                                            <?php endif; ?>

                                        </div>

                                    </li>

                                <?php endforeach; ?>

                            </ol>

                        <?php else : ?>

                            <p class="hd-recipe-notice">
                                <?php esc_html_e( 'Cooking instructions have not been added yet.', 'hungerdining' ); ?>
                            </p>

                        <?php endif; ?>

                    </section>

                </div>

                <!-- Nutrition Information -->
                <?php if ( ! empty( $nutrition ) && is_array( $nutrition ) ) : ?>

                    <?php
                    $nutrition_fields = array(
                        array(
                            'label'  => __( 'Calories', 'hungerdining' ),
                            'keys'   => array( 'calories', 'energy' ),
                            'suffix' => 'kcal',
                        ),
                        array(
                            'label'  => __( 'Protein', 'hungerdining' ),
                            'keys'   => array( 'protein' ),
                            'suffix' => 'g',
                        ),
                        array(
                            'label'  => __( 'Carbohydrates', 'hungerdining' ),
                            'keys'   => array( 'carbs', 'carbohydrates' ),
                            'suffix' => 'g',
                        ),
                        array(
                            'label'  => __( 'Total Fat', 'hungerdining' ),
                            'keys'   => array( 'fat', 'total_fat' ),
                            'suffix' => 'g',
                        ),
                        array(
                            'label'  => __( 'Saturated Fat', 'hungerdining' ),
                            'keys'   => array( 'saturated_fat' ),
                            'suffix' => 'g',
                        ),
                        array(
                            'label'  => __( 'Fiber', 'hungerdining' ),
                            'keys'   => array( 'fiber', 'fibre' ),
                            'suffix' => 'g',
                        ),
                        array(
                            'label'  => __( 'Sugar', 'hungerdining' ),
                            'keys'   => array( 'sugar' ),
                            'suffix' => 'g',
                        ),
                        array(
                            'label'  => __( 'Sodium', 'hungerdining' ),
                            'keys'   => array( 'sodium' ),
                            'suffix' => 'mg',
                        ),
                        array(
                            'label'  => __( 'Cholesterol', 'hungerdining' ),
                            'keys'   => array( 'cholesterol' ),
                            'suffix' => 'mg',
                        ),
                    );

                    $has_nutrition_values = false;

                    foreach ( $nutrition_fields as $nutrition_field ) {

                        foreach ( $nutrition_field['keys'] as $nutrition_key ) {

                            if (
                                isset( $nutrition[ $nutrition_key ] ) &&
                                is_scalar( $nutrition[ $nutrition_key ] ) &&
                                '' !== (string) $nutrition[ $nutrition_key ]
                            ) {
                                $has_nutrition_values = true;
                                break 2;
                            }
                        }
                    }
                    ?>

                    <?php if ( $has_nutrition_values ) : ?>

                        <section class="hd-recipe-nutrition">

                            <div class="hd-section-heading">

                                <span class="hd-eyebrow">
                                    <?php esc_html_e( 'Know What You Eat', 'hungerdining' ); ?>
                                </span>

                                <h2>
                                    <?php esc_html_e( 'Nutrition Information', 'hungerdining' ); ?>
                                </h2>

                                <p>
                                    <?php esc_html_e( 'Nutrition values are based on the recipe information provided.', 'hungerdining' ); ?>
                                </p>

                            </div>

                            <div class="hd-nutrition-grid">

                                <?php foreach ( $nutrition_fields as $nutrition_field ) : ?>

                                    <?php
                                    $nutrition_value = '';

                                    foreach ( $nutrition_field['keys'] as $nutrition_key ) {

                                        if (
                                            isset( $nutrition[ $nutrition_key ] ) &&
                                            is_scalar( $nutrition[ $nutrition_key ] ) &&
                                            '' !== (string) $nutrition[ $nutrition_key ]
                                        ) {
                                            $nutrition_value = $nutrition[ $nutrition_key ];
                                            break;
                                        }
                                    }

                                    if ( '' === $nutrition_value ) {
                                        continue;
                                    }
                                    ?>

                                    <div class="hd-nutrition-item">

                                        <span class="hd-nutrition-item__label">
                                            <?php echo esc_html( $nutrition_field['label'] ); ?>
                                        </span>

                                        <strong class="hd-nutrition-item__value">
                                            <?php echo esc_html( $nutrition_value ); ?>
                                            <?php echo esc_html( $nutrition_field['suffix'] ); ?>
                                        </strong>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        </section>

                    <?php endif; ?>

                <?php endif; ?>

                <!-- Recipe Taxonomy Information -->
                <footer class="hd-recipe-footer">

                    <?php if ( ! empty( $cuisines ) && ! is_wp_error( $cuisines ) ) : ?>

                        <div class="hd-recipe-footer__group">

                            <strong>
                                <?php esc_html_e( 'Cuisine:', 'hungerdining' ); ?>
                            </strong>

                            <?php foreach ( $cuisines as $cuisine ) : ?>

                                <?php
                                $cuisine_link = get_term_link( $cuisine );
                                ?>

                                <?php if ( ! is_wp_error( $cuisine_link ) ) : ?>

                                    <a href="<?php echo esc_url( $cuisine_link ); ?>">
                                        <?php echo esc_html( $cuisine->name ); ?>
                                    </a>

                                <?php endif; ?>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                    <?php if ( ! empty( $tags ) && ! is_wp_error( $tags ) ) : ?>

                        <div class="hd-recipe-footer__group">

                            <strong>
                                <?php esc_html_e( 'Tags:', 'hungerdining' ); ?>
                            </strong>

                            <?php foreach ( $tags as $tag ) : ?>

                                <?php
                                $tag_link = get_term_link( $tag );
                                ?>

                                <?php if ( ! is_wp_error( $tag_link ) ) : ?>

                                    <a href="<?php echo esc_url( $tag_link ); ?>">
                                        <?php echo esc_html( $tag->name ); ?>
                                    </a>

                                <?php endif; ?>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </footer>

            </article>

            <!-- Related Recipes -->
            <?php
            $related_term_ids = array();

            if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
                $related_term_ids = wp_list_pluck(
                    $categories,
                    'term_id'
                );
            }

            if ( ! empty( $related_term_ids ) ) :

                $related_recipes = new \WP_Query(
                    array(
                        'post_type'           => 'hd_recipe',
                        'post_status'         => 'publish',
                        'posts_per_page'      => 3,
                        'post__not_in'        => array( $recipe_id ),
                        'ignore_sticky_posts' => true,
                        'no_found_rows'       => true,
                        'tax_query'           => array(
                            array(
                                'taxonomy' => 'hd_recipe_category',
                                'field'    => 'term_id',
                                'terms'    => $related_term_ids,
                            ),
                        ),
                    )
                );
                ?>

                <?php if ( $related_recipes->have_posts() ) : ?>

                    <section class="hd-related-recipes">

                        <div class="hd-section-heading">

                            <span class="hd-eyebrow">
                                <?php esc_html_e( 'More to Explore', 'hungerdining' ); ?>
                            </span>

                            <h2>
                                <?php esc_html_e( 'Related Recipes', 'hungerdining' ); ?>
                            </h2>

                        </div>

                        <div class="hd-recipe-grid">

                            <?php
                            while ( $related_recipes->have_posts() ) :
                                $related_recipes->the_post();

                                include HUNGERDINING_PATH .
                                    'templates/partials/recipe-card.php';

                            endwhile;
                            ?>

                        </div>

                    </section>

                <?php endif; ?>

                <?php
                wp_reset_postdata();

            endif;
            ?>

        <?php endwhile; ?>

    </div>

</main>

<?php
get_footer();
