<?php

/**
 * Creator (artist) post type, creator categories and category colours.
 */

// If this file is called directly, abort.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register the creator post type and its category taxonomy.
 */
function art_routes_register_creator_types()
{
    $singular = art_routes_label('creator', false);
    $plural = art_routes_label('creator', true);

    /* translators: %s: creator label (e.g., "Artist") */
    $add_new_item = sprintf(__('Add New %s', 'art-routes'), $singular);
    /* translators: %s: creator label (e.g., "Artist") */
    $edit_item = sprintf(__('Edit %s', 'art-routes'), $singular);
    /* translators: %s: creator label (e.g., "Artist") */
    $view_item = sprintf(__('View %s', 'art-routes'), $singular);
    /* translators: %s: plural creator label (e.g., "Artists") */
    $search_items = sprintf(__('Search %s', 'art-routes'), $plural);
    /* translators: %s: plural creator label (e.g., "Artists") */
    $not_found = sprintf(__('No %s found', 'art-routes'), strtolower($plural));

    register_post_type('artro_creator', [
        'labels' => [
            'name' => $plural,
            'singular_name' => $singular,
            'add_new' => $add_new_item,
            'add_new_item' => $add_new_item,
            'edit_item' => $edit_item,
            'view_item' => $view_item,
            'search_items' => $search_items,
            'not_found' => $not_found,
        ],
        'public' => true,
        'has_archive' => false,
        'supports' => ['title', 'editor', 'excerpt', 'thumbnail'],
        'menu_icon' => 'dashicons-groups',
        'show_in_rest' => true,
        'rewrite' => ['slug' => 'artist'],
        'show_in_menu' => 'edit.php?post_type=artro_edition',
    ]);

    register_taxonomy('artro_creator_category', ['artro_creator'], [
        'labels' => [
            'name' => __('Categories', 'art-routes'),
            'singular_name' => __('Category', 'art-routes'),
            'search_items' => __('Search Categories', 'art-routes'),
            'all_items' => __('All Categories', 'art-routes'),
            'edit_item' => __('Edit Category', 'art-routes'),
            'update_item' => __('Update Category', 'art-routes'),
            'add_new_item' => __('Add New Category', 'art-routes'),
            'new_item_name' => __('New Category Name', 'art-routes'),
            'menu_name' => __('Categories', 'art-routes'),
        ],
        'hierarchical' => true,
        'public' => true,
        'show_ui' => true,
        'show_in_rest' => true,
        'show_admin_column' => true,
        'rewrite' => ['slug' => 'artist-category'],
    ]);
}
add_action('init', 'art_routes_register_creator_types');

/**
 * Get the colour of a creator category.
 *
 * @param int $term_id Term ID.
 * @return string Lowercase hex colour (e.g. "#e30f7c") or '' when none is set.
 */
function art_routes_get_creator_category_color($term_id)
{
    $color = get_term_meta((int) $term_id, '_artro_category_color', true);
    $color = is_string($color) ? sanitize_hex_color($color) : '';
    return $color ? strtolower($color) : '';
}

/**
 * Pick a readable text colour (black or white) for a background colour.
 *
 * Uses the WCAG relative luminance and returns the option with the higher contrast.
 *
 * @param string $hex Background colour as #rgb or #rrggbb.
 * @return string '#000000' or '#ffffff'; '' when the input is not a valid hex colour.
 */
function art_routes_contrast_text_color($hex)
{
    $hex = is_string($hex) ? sanitize_hex_color($hex) : '';
    if (!$hex) {
        return '';
    }
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    $channels = [];
    foreach ([0, 2, 4] as $offset) {
        $c = hexdec(substr($hex, $offset, 2)) / 255;
        $channels[] = $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
    }
    $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];

    // Contrast with black: (L + 0.05) / 0.05; with white: 1.05 / (L + 0.05).
    return ($luminance + 0.05) / 0.05 >= 1.05 / ($luminance + 0.05) ? '#000000' : '#ffffff';
}

/**
 * Save the colour of a creator category from the term form.
 *
 * @param int $term_id Term ID.
 * @return void
 */
function art_routes_save_creator_category_color($term_id)
{
    $term_id = (int) $term_id;

    if (
        !isset($_POST['artro_category_color_nonce']) ||
        !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['artro_category_color_nonce'])), 'artro_save_category_color')
    ) {
        return;
    }

    if (!current_user_can('manage_categories')) {
        return;
    }

    if (!isset($_POST['artro_category_color'])) {
        return;
    }

    $color = sanitize_hex_color(sanitize_text_field(wp_unslash($_POST['artro_category_color'])));

    if ($color) {
        update_term_meta($term_id, '_artro_category_color', strtolower($color));
    } else {
        delete_term_meta($term_id, '_artro_category_color');
    }
}
add_action('created_artro_creator_category', 'art_routes_save_creator_category_color');
add_action('edited_artro_creator_category', 'art_routes_save_creator_category_color');

/**
 * Colour field on the "add category" form.
 */
function art_routes_creator_category_add_color_field()
{
    wp_nonce_field('artro_save_category_color', 'artro_category_color_nonce', false);
    ?>
    <div class="form-field term-color-wrap">
        <label for="artro-category-color"><?php esc_html_e('Colour', 'art-routes'); ?></label>
        <input type="text" name="artro_category_color" id="artro-category-color" class="artro-color-field" value="" />
        <p><?php esc_html_e('Colour used for this category on maps and listings. Leave empty for no colour.', 'art-routes'); ?></p>
    </div>
    <?php
}
add_action('artro_creator_category_add_form_fields', 'art_routes_creator_category_add_color_field');

/**
 * Colour field on the "edit category" form.
 *
 * @param WP_Term $term Term being edited.
 */
function art_routes_creator_category_edit_color_field($term)
{
    $color = art_routes_get_creator_category_color($term->term_id);
    wp_nonce_field('artro_save_category_color', 'artro_category_color_nonce', false);
    ?>
    <tr class="form-field term-color-wrap">
        <th scope="row"><label for="artro-category-color"><?php esc_html_e('Colour', 'art-routes'); ?></label></th>
        <td>
            <input type="text" name="artro_category_color" id="artro-category-color" class="artro-color-field" value="<?php echo esc_attr($color); ?>" />
            <p class="description"><?php esc_html_e('Colour used for this category on maps and listings. Leave empty for no colour.', 'art-routes'); ?></p>
        </td>
    </tr>
    <?php
}
add_action('artro_creator_category_edit_form_fields', 'art_routes_creator_category_edit_color_field');

/**
 * Load the colour picker on the creator category screens only.
 *
 * @param string $hook Current admin page hook.
 */
function art_routes_creator_category_enqueue_color_picker($hook)
{
    if ($hook !== 'edit-tags.php' && $hook !== 'term.php') {
        return;
    }

    $screen = get_current_screen();
    if (!$screen || $screen->taxonomy !== 'artro_creator_category') {
        return;
    }

    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('wp-color-picker');
    wp_add_inline_script(
        'wp-color-picker',
        'jQuery(function($){$(".artro-color-field").wpColorPicker();});'
    );
}
add_action('admin_enqueue_scripts', 'art_routes_creator_category_enqueue_color_picker');

/**
 * Add the creator categories screen to the Art Routes menu.
 *
 * The creator post type lives under the Editions menu, so WordPress does not
 * attach its taxonomy screen anywhere.
 */
function art_routes_add_creator_category_menu()
{
    $tax = get_taxonomy('artro_creator_category');
    if (!$tax) {
        return;
    }

    add_submenu_page(
        'edit.php?post_type=artro_edition',
        $tax->labels->name,
        $tax->labels->menu_name,
        $tax->cap->manage_terms,
        'edit-tags.php?taxonomy=artro_creator_category&post_type=artro_creator'
    );
}
add_action('admin_menu', 'art_routes_add_creator_category_menu');

/**
 * Keep the Art Routes menu open on the creator category screens.
 *
 * @param string $parent_file Current parent menu file.
 * @return string
 */
function art_routes_creator_category_parent_file($parent_file)
{
    global $current_screen;

    if ($current_screen && $current_screen->taxonomy === 'artro_creator_category') {
        return 'edit.php?post_type=artro_edition';
    }
    return $parent_file;
}
add_filter('parent_file', 'art_routes_creator_category_parent_file');

/**
 * Highlight the Categories submenu item on the creator category screens.
 *
 * @param string|null $submenu_file Current submenu file.
 * @return string|null
 */
function art_routes_creator_category_submenu_file($submenu_file)
{
    global $current_screen;

    if ($current_screen && $current_screen->taxonomy === 'artro_creator_category') {
        return 'edit-tags.php?taxonomy=artro_creator_category&post_type=artro_creator';
    }
    return $submenu_file;
}
add_filter('submenu_file', 'art_routes_creator_category_submenu_file');

/**
 * Register the multi-edition meta for creators.
 *
 * Creators use their own key (not _edition_id) because one creator can belong
 * to several editions: one meta row per edition.
 */
function art_routes_register_creator_edition_meta()
{
    register_post_meta('artro_creator', '_artro_creator_edition', [
        'type' => 'integer',
        'single' => false,
        'show_in_rest' => true,
        'sanitize_callback' => 'absint',
        'auth_callback' => function () {
            return current_user_can('edit_posts');
        },
    ]);
}
add_action('init', 'art_routes_register_creator_edition_meta');

/**
 * Get the editions a creator belongs to.
 *
 * @param int $creator_id Creator post ID.
 * @return int[] Edition IDs, sorted ascending.
 */
function art_routes_get_creator_editions($creator_id)
{
    $ids = array_map('intval', (array) get_post_meta((int) $creator_id, '_artro_creator_edition', false));
    $ids = array_values(array_unique(array_filter($ids)));
    sort($ids);
    return $ids;
}

/**
 * Replace the editions a creator belongs to.
 *
 * Only IDs of existing edition posts are kept; duplicates are dropped.
 *
 * @param int   $creator_id  Creator post ID.
 * @param int[] $edition_ids Edition IDs.
 * @return void
 */
function art_routes_set_creator_editions($creator_id, array $edition_ids)
{
    $creator_id = (int) $creator_id;
    $valid = [];
    foreach ($edition_ids as $edition_id) {
        $edition_id = absint($edition_id);
        if ($edition_id && get_post_type($edition_id) === 'artro_edition') {
            $valid[$edition_id] = $edition_id;
        }
    }
    $valid = array_values($valid);
    sort($valid);

    delete_post_meta($creator_id, '_artro_creator_edition');
    foreach ($valid as $edition_id) {
        add_post_meta($creator_id, '_artro_creator_edition', $edition_id, false);
    }
}

/**
 * Remove an edition from every creator that belongs to it.
 *
 * @param int $edition_id Edition post ID.
 * @return int Number of meta rows removed.
 */
function art_routes_remove_edition_from_creators($edition_id)
{
    global $wpdb;

    $edition_id = (int) $edition_id;
    if (!$edition_id) {
        return 0;
    }

    $creator_ids = $wpdb->get_col($wpdb->prepare(
        "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s",
        '_artro_creator_edition',
        (string) $edition_id
    ));

    foreach ($creator_ids as $creator_id) {
        delete_post_meta((int) $creator_id, '_artro_creator_edition', $edition_id);
    }

    return count($creator_ids);
}

/**
 * Clean creator rows when an edition is permanently deleted.
 *
 * @param int          $post_id Post ID.
 * @param WP_Post|null $post    Post object.
 */
function art_routes_creators_on_edition_delete($post_id, $post = null)
{
    $type = $post ? $post->post_type : get_post_type($post_id);
    if ($type === 'artro_edition') {
        art_routes_remove_edition_from_creators($post_id);
    }
}
add_action('before_delete_post', 'art_routes_creators_on_edition_delete', 10, 2);

/**
 * Add the editions meta box to the creator editor.
 */
function art_routes_add_creator_editions_box()
{
    add_meta_box(
        'artro_creator_editions',
        __('Editions', 'art-routes'),
        'art_routes_render_creator_editions_box',
        'artro_creator',
        'side',
        'default'
    );
}
add_action('add_meta_boxes_artro_creator', 'art_routes_add_creator_editions_box');

/**
 * Render the editions checkbox list.
 *
 * @param WP_Post $post Creator being edited.
 */
function art_routes_render_creator_editions_box($post)
{
    $editions = get_posts([
        'post_type' => 'artro_edition',
        'post_status' => ['publish', 'draft', 'future', 'pending', 'private'],
        'posts_per_page' => -1,
        'orderby' => 'date',
        'order' => 'DESC',
    ]);
    $selected = art_routes_get_creator_editions($post->ID);

    wp_nonce_field('artro_save_creator_editions', 'artro_creator_editions_nonce');

    if (empty($editions)) {
        echo '<p>' . esc_html__('No editions found.', 'art-routes') . '</p>';
        return;
    }

    echo '<ul style="margin:0">';
    foreach ($editions as $edition) {
        // Do not disclose editions the current user may not read (e.g. private ones).
        if (!current_user_can('read_post', $edition->ID)) {
            continue;
        }
        printf(
            '<li><label><input type="checkbox" name="artro_creator_editions[]" value="%d"%s /> %s</label></li>',
            (int) $edition->ID,
            checked(in_array((int) $edition->ID, $selected, true), true, false),
            esc_html(get_the_title($edition))
        );
    }
    echo '</ul>';
}

/**
 * Save the editions selected in the meta box.
 *
 * @param int $post_id Creator post ID.
 */
function art_routes_save_creator_editions($post_id)
{
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }
    if (
        !isset($_POST['artro_creator_editions_nonce']) ||
        !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['artro_creator_editions_nonce'])), 'artro_save_creator_editions')
    ) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $ids = isset($_POST['artro_creator_editions'])
        ? array_map('absint', (array) wp_unslash($_POST['artro_creator_editions']))
        : [];

    // Editions offered as a checkbox: those the current user may read.
    $offered = [];
    $candidates = get_posts([
        'post_type' => 'artro_edition',
        'post_status' => ['publish', 'draft', 'future', 'pending', 'private'],
        'posts_per_page' => -1,
        'fields' => 'ids',
    ]);
    foreach ($candidates as $candidate_id) {
        if (current_user_can('read_post', $candidate_id)) {
            $offered[] = (int) $candidate_id;
        }
    }

    // Accept only posted IDs the user could actually see.
    $ids = array_values(array_intersect($ids, $offered));

    // Keep stored links to editions that were not offered as a checkbox.
    foreach (art_routes_get_creator_editions($post_id) as $stored_id) {
        if (!in_array($stored_id, $offered, true)) {
            $ids[] = $stored_id;
        }
    }

    art_routes_set_creator_editions($post_id, $ids);
}
add_action('save_post_artro_creator', 'art_routes_save_creator_editions');

/**
 * Add an "Editions" column to the creator list.
 *
 * @param array $columns Columns.
 * @return array
 */
function art_routes_creator_editions_column($columns)
{
    $columns['artro_editions'] = __('Editions', 'art-routes');
    return $columns;
}
add_filter('manage_artro_creator_posts_columns', 'art_routes_creator_editions_column');

/**
 * Output the "Editions" column.
 *
 * @param string $column  Column key.
 * @param int    $post_id Creator post ID.
 */
function art_routes_creator_editions_column_content($column, $post_id)
{
    if ($column !== 'artro_editions') {
        return;
    }
    $titles = [];
    foreach (art_routes_get_creator_editions($post_id) as $edition_id) {
        $titles[] = get_the_title($edition_id);
    }
    echo esc_html(implode(', ', $titles));
}
add_action('manage_artro_creator_posts_custom_column', 'art_routes_creator_editions_column_content', 10, 2);

/**
 * Get the locations that list a creator, grouped per edition.
 *
 * Editions are ordered by title; locations without an edition are collected
 * in a trailing group with edition_id 0.
 *
 * @param int  $creator_id          Creator post ID.
 * @param bool $include_unpublished Include drafts etc. (admin use). Default false.
 * @return array[] Groups: edition_id, edition_title, locations (id, title, permalink, edit_link).
 */
function art_routes_get_creator_locations($creator_id, $include_unpublished = false)
{
    $creator_id = (int) $creator_id;
    if ($creator_id <= 0) {
        return [];
    }

    $posts = get_posts([
        'post_type' => 'artro_artwork',
        'post_status' => $include_unpublished ? ['publish', 'draft', 'pending', 'future', 'private'] : 'publish',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
        // The artist IDs are a serialized array: match integer and string entries.
        'meta_query' => [
            'relation' => 'OR',
            [
                'key' => '_artwork_artist_ids',
                'value' => 'i:' . $creator_id . ';',
                'compare' => 'LIKE',
            ],
            [
                'key' => '_artwork_artist_ids',
                'value' => '"' . $creator_id . '"',
                'compare' => 'LIKE',
            ],
        ],
    ]);

    $by_edition = [];
    foreach ($posts as $post) {
        $artist_ids = get_post_meta($post->ID, '_artwork_artist_ids', true);
        if (!is_array($artist_ids) || !in_array($creator_id, array_map('intval', $artist_ids), true)) {
            continue;
        }

        $edition_id = (int) get_post_meta($post->ID, '_edition_id', true);
        if ($edition_id && get_post_type($edition_id) !== 'artro_edition') {
            $edition_id = 0;
        }
        // Do not expose unpublished edition titles on the public page.
        if ($edition_id && !$include_unpublished && get_post_status($edition_id) !== 'publish') {
            $edition_id = 0;
        }

        $by_edition[$edition_id][] = [
            'id' => (int) $post->ID,
            'title' => get_the_title($post),
            'permalink' => (string) get_permalink($post),
            'edit_link' => (string) get_edit_post_link($post->ID, 'raw'),
        ];
    }

    $groups = [];
    foreach ($by_edition as $edition_id => $locations) {
        if ($edition_id === 0) {
            continue;
        }
        $groups[] = [
            'edition_id' => (int) $edition_id,
            'edition_title' => get_the_title($edition_id),
            'locations' => $locations,
        ];
    }
    usort($groups, function ($a, $b) {
        return strcasecmp($a['edition_title'], $b['edition_title']);
    });

    if (!empty($by_edition[0])) {
        $groups[] = [
            'edition_id' => 0,
            'edition_title' => '',
            'locations' => $by_edition[0],
        ];
    }

    return $groups;
}

/**
 * Add the read-only locations meta box to the creator editor.
 */
function art_routes_add_creator_locations_box()
{
    add_meta_box(
        'artro_creator_locations',
        __('Locations', 'art-routes'),
        'art_routes_render_creator_locations_box',
        'artro_creator',
        'side',
        'default'
    );
}
add_action('add_meta_boxes_artro_creator', 'art_routes_add_creator_locations_box');

/**
 * Render the locations of a creator, grouped per edition.
 *
 * @param WP_Post $post Creator being edited.
 */
function art_routes_render_creator_locations_box($post)
{
    $groups = art_routes_get_creator_locations($post->ID, true);

    if (empty($groups)) {
        echo '<p>' . esc_html__('Not linked to any locations yet.', 'art-routes') . '</p>';
        return;
    }

    foreach ($groups as $group) {
        $heading = $group['edition_id'] ? $group['edition_title'] : __('Other', 'art-routes');
        echo '<p><strong>' . esc_html($heading) . '</strong></p><ul style="margin:0 0 1em 1em;list-style:disc">';
        foreach ($group['locations'] as $location) {
            echo '<li>';
            if ($location['edit_link']) {
                echo '<a href="' . esc_url($location['edit_link']) . '">' . esc_html($location['title']) . '</a>';
            } else {
                echo esc_html($location['title']);
            }
            echo '</li>';
        }
        echo '</ul>';
    }
}

/**
 * Use the creator template for single creator pages.
 *
 * A theme can override it with art-routes/single-creator.php.
 *
 * @param string $template Template path.
 * @return string
 */
function art_routes_single_creator_template($template)
{
    if (is_singular('artro_creator')) {
        $located = locate_template('art-routes/single-creator.php');

        if (empty($located)) {
            $located = ART_ROUTES_PLUGIN_DIR . 'templates/single-creator.php';
        }

        if (file_exists($located)) {
            return $located;
        }
    }

    return $template;
}
add_filter('template_include', 'art_routes_single_creator_template', 99);
