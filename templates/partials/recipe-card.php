
<?php
/**
 * Recipe Card Template Part.
 *
 * @package Hungerdining
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$recipe_id = get_the_ID();

if ( ! $recipe_id ) {
    return;
}

/*
 * Recipe image.
 */
$thumbnail = get_the_post_thumbnail_url(
    $recipe_id,
    'large'
);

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

/*
 * Recipe category.
 */
$categories = get_the_terms(
    $recipe_id,
    'hd_recipe_category'
);

?>

<article <?php post_class( 'hd-recipe-card', $recipe_id ); ?>>

    <!-- Recipe Image -->
    <div class="hd-recipe-card__image">

        <a
            href="<?php echo esc_url( get_permalink( $recipe_id ) ); ?>"
            aria-label="<?php echo esc_attr( get_the_title( $recipe_id ) ); ?>"
        >

            <?php if ( $thumbnail ) : ?>

                <img
                    src="<?php echo esc_url( $thumbnail ); ?>"
                    alt="<?php echo esc_attr( get_the_title( $recipe_id ) ); ?>"
                    loading="lazy"
                />

            <?php else : ?>

                <div class="hd-recipe-card__placeholder">
                    <span>
                        <?php esc_html_e( 'Recipe image', 'hungerdining' ); ?>
                    </span>
                </div>

            <?php endif; ?>

        </a>

    </div>

    <!-- Recipe Content -->
    <div class="hd-recipe-card__content">

        <!-- Category -->
        <?php if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) : ?>

            <?php
            $category = $categories[0];
            $category_link = get_term_link( $category );
            ?>

            <?php if ( ! is_wp_error( $category_link ) ) : ?>

                <div class="hd-recipe-card__category">

                    <a href="<?php echo esc_url( $category_link ); ?>">
                        <?php echo esc_html( $category->name ); ?>
                    </a>

                </div>

            <?php endif; ?>

        <?php endif; ?>

        <!-- Recipe Title -->
        <h2 class="hd-recipe-card__title">

            <a href="<?php echo esc_url( get_permalink( $recipe_id ) ); ?>">
                <?php echo esc_html( get_the_title( $recipe_id ) ); ?>
            </a>

        </h2>

        <!-- Recipe Excerpt -->
        <div class="hd-recipe-card__excerpt">

            <?php
            echo esc_html(
                wp_trim_words(
                    get_the_excerpt( $recipe_id ),
                    20
                )
            );
            ?>

        </div>

        <!-- Recipe Meta -->
        <div class="hd-recipe-card__meta">

            <?php if ( is_scalar( $prep_time ) && '' !== (string) $prep_time ) : ?>

                <span>

                    <strong>
                        <?php esc_html_e( 'Prep:', 'hungerdining' ); ?>
                    </strong>

                    <?php echo esc_html( $prep_time ); ?>

                    <?php esc_html_e( 'min', 'hungerdining' ); ?>

                </span>

            <?php endif; ?>

            <?php if ( is_scalar( $cook_time ) && '' !== (string) $cook_time ) : ?>

                <span>

                    <strong>
                        <?php esc_html_e( 'Cook:', 'hungerdining' ); ?>
                    </strong>

                    <?php echo esc_html( $cook_time ); ?>

                    <?php esc_html_e( 'min', 'hungerdining' ); ?>

                </span>

            <?php endif; ?>

        </div>

        <!-- View Recipe -->
        <a
            class="hd-recipe-card__link"
            href="<?php echo esc_url( get_permalink( $recipe_id ) ); ?>"
        >

            <?php esc_html_e( 'View Recipe', 'hungerdining' ); ?>

            <span aria-hidden="true">&rarr;</span>

        </a>

    </div>

</article>
