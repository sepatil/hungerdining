<?php
/**
 * Recipe archive template.
 *
 * @package Hungerdining
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$queried_object = get_queried_object();

if ( is_tax() && isset( $queried_object->name ) ) {
    $page_title = $queried_object->name;
    $description = term_description( $queried_object );
} else {
    $page_title = post_type_archive_title( '', false );

    if ( empty( $page_title ) ) {
        $page_title = __( 'Explore Recipes', 'hungerdining' );
    }

    $description = '';
}
?>

<main id="primary" class="hd-archive-page">

    <div class="hd-container">

        <header class="hd-archive-header">

            <span class="hd-eyebrow">
                <?php esc_html_e( 'Discover something delicious', 'hungerdining' ); ?>
            </span>

            <h1 class="hd-archive-title">
                <?php echo esc_html( $page_title ); ?>
            </h1>

            <?php if ( ! empty( $description ) ) : ?>
                <div class="hd-archive-description">
                    <?php echo wp_kses_post( $description ); ?>
                </div>
            <?php else : ?>
                <p class="hd-archive-description">
                    <?php esc_html_e( 'Discover recipes, explore new flavours and find inspiration for your next meal.', 'hungerdining' ); ?>
                </p>
            <?php endif; ?>

        </header>

        <?php if ( have_posts() ) : ?>

            <div class="hd-recipe-grid">

                <?php
                while ( have_posts() ) :
                    the_post();

                    include HUNGERDINING_PATH . 'templates/partials/recipe-card.php';

                endwhile;
                ?>

            </div>

            <nav class="hd-pagination" aria-label="<?php esc_attr_e( 'Recipe pagination', 'hungerdining' ); ?>">

                <?php
                the_posts_pagination(
                    array(
                        'mid_size'  => 1,
                        'prev_text' => __( 'Previous', 'hungerdining' ),
                        'next_text' => __( 'Next', 'hungerdining' ),
                    )
                );
                ?>

            </nav>

        <?php else : ?>

            <div class="hd-empty-state">

                <h2>
                    <?php esc_html_e( 'No recipes found', 'hungerdining' ); ?>
                </h2>

                <p>
                    <?php esc_html_e( 'There are no recipes to display here yet. Please check back soon.', 'hungerdining' ); ?>
                </p>

                <a class="hd-button" href="<?php echo esc_url( home_url( '/' ) ); ?>">
                    <?php esc_html_e( 'Return to homepage', 'hungerdining' ); ?>
                </a>

            </div>

        <?php endif; ?>

    </div>

</main>

<?php
get_footer();
