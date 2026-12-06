<?php
/**
 * Single Creator Template
 *
 * Template for displaying individual creator (artist) posts.
 * Override by copying to {theme}/art-routes/single-creator.php.
 *
 * @package Art_Routes
 */

// Don't allow direct access to the template
if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>

<div class="art-routes-single-artwork art-routes-single-creator">
    <?php while (have_posts()) : the_post(); ?>
        <?php
        $creator_id = get_the_ID();
        $terms = get_the_terms($creator_id, 'artro_creator_category');
        $location_groups = art_routes_get_creator_locations($creator_id);
        ?>
        <article id="post-<?php the_ID(); ?>" <?php post_class('artwork-single creator-single'); ?>>

            <header class="artwork-header">
                <h1 class="artwork-title"><?php echo esc_html(get_the_title()); ?></h1>

                <?php if (!empty($terms) && !is_wp_error($terms)) : ?>
                    <ul class="creator-categories">
                        <?php foreach ($terms as $term) :
                            $color = art_routes_get_creator_category_color($term->term_id);
                            $text_color = art_routes_contrast_text_color($color);
                            ?>
                            <li class="creator-category"<?php echo $color ? ' style="border-color:' . esc_attr($color) . ';background-color:' . esc_attr($color) . ';color:' . esc_attr($text_color) . '"' : ''; ?>>
                                <?php echo esc_html($term->name); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </header>

            <?php if (has_post_thumbnail()) : ?>
                <div class="artwork-featured-image">
                    <?php the_post_thumbnail('large', ['class' => 'artwork-image']); ?>
                </div>
            <?php endif; ?>

            <div class="artwork-content">
                <?php the_content(); ?>
            </div>

            <?php if (!empty($location_groups)) : ?>
                <div class="artwork-artists creator-locations">
                    <h3 class="artists-heading"><?php echo esc_html(art_routes_label('location', true)); ?></h3>

                    <?php foreach ($location_groups as $group) : ?>
                        <?php if ($group['edition_id']) : ?>
                            <h4 class="creator-edition-heading"><?php echo esc_html($group['edition_title']); ?></h4>
                        <?php elseif (count($location_groups) > 1) : ?>
                            <h4 class="creator-edition-heading"><?php esc_html_e('Other', 'art-routes'); ?></h4>
                        <?php endif; ?>
                        <ul class="artists-list">
                            <?php foreach ($group['locations'] as $location) : ?>
                                <li class="artist-item">
                                    <a href="<?php echo esc_url($location['permalink']); ?>" class="artist-link">
                                        <?php echo esc_html($location['title']); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </article>
    <?php endwhile; ?>
</div>

<?php get_footer(); ?>
