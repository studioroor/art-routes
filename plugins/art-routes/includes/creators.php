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
