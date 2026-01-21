<?php
/**
 * Register Custom Post Types and Taxonomies
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Register post type and taxonomy
add_action('init', 'cae_register_post_types');
add_action('init', 'cae_register_taxonomies');
add_action('init', 'cae_create_default_categories');

/**
 * Register Classified Ad Custom Post Type
 */
function cae_register_post_types() {
    $labels = [
        'name' => __('Classified Ads', 'classified-ads-export'),
        'singular_name' => __('Classified Ad', 'classified-ads-export'),
        'add_new' => __('Add New', 'classified-ads-export'),
        'add_new_item' => __('Add New Classified Ad', 'classified-ads-export'),
        'edit_item' => __('Edit Classified Ad', 'classified-ads-export'),
        'new_item' => __('New Classified Ad', 'classified-ads-export'),
        'view_item' => __('View Classified Ad', 'classified-ads-export'),
        'search_items' => __('Search Classified Ads', 'classified-ads-export'),
        'not_found' => __('No classified ads found', 'classified-ads-export'),
        'not_found_in_trash' => __('No classified ads found in Trash', 'classified-ads-export'),
        'all_items' => __('All Classified Ads', 'classified-ads-export'),
        'menu_name' => __('Classified Ads', 'classified-ads-export'),
    ];

    $args = [
        'labels' => $labels,
        'public' => true,
        'publicly_queryable' => true,
        'show_ui' => true,
        'show_in_menu' => false, // We'll add custom menu
        'query_var' => true,
        'rewrite' => ['slug' => 'classified-ad'],
        'capability_type' => 'post',
        'has_archive' => true,
        'hierarchical' => false,
        'menu_position' => 20,
        'menu_icon' => 'dashicons-list-view',
        'supports' => ['title', 'editor'],
        'show_in_rest' => true,
    ];

    register_post_type('classified_ad', $args);
}

/**
 * Register Ad Category Taxonomy
 */
function cae_register_taxonomies() {
    $labels = [
        'name' => __('Ad Categories', 'classified-ads-export'),
        'singular_name' => __('Ad Category', 'classified-ads-export'),
        'search_items' => __('Search Ad Categories', 'classified-ads-export'),
        'all_items' => __('All Ad Categories', 'classified-ads-export'),
        'edit_item' => __('Edit Ad Category', 'classified-ads-export'),
        'update_item' => __('Update Ad Category', 'classified-ads-export'),
        'add_new_item' => __('Add New Ad Category', 'classified-ads-export'),
        'new_item_name' => __('New Ad Category Name', 'classified-ads-export'),
        'menu_name' => __('Ad Categories', 'classified-ads-export'),
    ];

    $args = [
        'labels' => $labels,
        'hierarchical' => false,
        'show_ui' => true,
        'show_admin_column' => true,
        'query_var' => true,
        'rewrite' => ['slug' => 'ad-category'],
        'show_in_rest' => true,
    ];

    register_taxonomy('ad_category', ['classified_ad'], $args);
}

/**
 * Create default ad categories on activation
 */
function cae_create_default_categories() {
    // Only run once
    if (get_option('cae_default_categories_created')) {
        return;
    }

    $categories = [
        '4-Footers, Feed, Fowl & Farm',
        'Deals On Wheels',
        'Garage Sales',
        'Help Wanted',
        'Homes, Parcels & Property',
        'Miscellaneous',
        'Rentals',
        'Services',
        'Sports & Recreation',
        'Tools & Equipment'
    ];

    foreach ($categories as $category) {
        if (!term_exists($category, 'ad_category')) {
            wp_insert_term($category, 'ad_category');
        }
    }

    update_option('cae_default_categories_created', true);
}

/**
 * Add custom meta boxes for classified ad
 */
add_action('add_meta_boxes', 'cae_add_meta_boxes');

function cae_add_meta_boxes() {
    add_meta_box(
        'cae_ad_details',
        __('Ad Details', 'classified-ads-export'),
        'cae_ad_details_metabox',
        'classified_ad',
        'normal',
        'high'
    );

    add_meta_box(
        'cae_ad_formatting',
        __('Formatting Options', 'classified-ads-export'),
        'cae_ad_formatting_metabox',
        'classified_ad',
        'side',
        'default'
    );

    add_meta_box(
        'cae_ad_status',
        __('Ad Status', 'classified-ads-export'),
        'cae_ad_status_metabox',
        'classified_ad',
        'side',
        'default'
    );
}

/**
 * Render Ad Details Meta Box
 */
function cae_ad_details_metabox($post) {
    wp_nonce_field('cae_save_ad_meta', 'cae_ad_meta_nonce');

    $email = get_post_meta($post->ID, 'ad_email', true);
    $website = get_post_meta($post->ID, 'ad_website', true);
    $weeks = get_post_meta($post->ID, 'ad_weeks_purchased', true) ?: 1;
    $start_date = get_post_meta($post->ID, 'ad_start_date', true) ?: current_time('Y-m-d');
    $end_date = get_post_meta($post->ID, 'ad_end_date', true);
    $total_cost = get_post_meta($post->ID, 'ad_total_cost', true) ?: 0;
    ?>
    <table class="form-table">
        <tr>
            <th><label for="ad_email"><?php _e('Contact Email', 'classified-ads-export'); ?></label></th>
            <td>
                <input type="email" id="ad_email" name="ad_email" value="<?php echo esc_attr($email); ?>" class="regular-text">
                <p class="description"><?php _e('Optional contact email for the ad', 'classified-ads-export'); ?></p>
            </td>
        </tr>
        <tr>
            <th><label for="ad_website"><?php _e('Website', 'classified-ads-export'); ?></label></th>
            <td>
                <input type="url" id="ad_website" name="ad_website" value="<?php echo esc_attr($website); ?>" class="regular-text">
                <p class="description"><?php _e('Optional website URL', 'classified-ads-export'); ?></p>
            </td>
        </tr>
        <tr>
            <th><label for="ad_weeks_purchased"><?php _e('Weeks Purchased', 'classified-ads-export'); ?></label></th>
            <td>
                <input type="number" id="ad_weeks_purchased" name="ad_weeks_purchased" value="<?php echo esc_attr($weeks); ?>" min="1" max="20" class="small-text">
                <p class="description"><?php _e('Number of weeks to run this ad (1-20)', 'classified-ads-export'); ?></p>
            </td>
        </tr>
        <tr>
            <th><label for="ad_start_date"><?php _e('Start Date', 'classified-ads-export'); ?></label></th>
            <td>
                <input type="date" id="ad_start_date" name="ad_start_date" value="<?php echo esc_attr($start_date); ?>">
                <p class="description"><?php _e('Date when ad should start running', 'classified-ads-export'); ?></p>
            </td>
        </tr>
        <tr>
            <th><label for="ad_end_date"><?php _e('End Date', 'classified-ads-export'); ?></label></th>
            <td>
                <input type="date" id="ad_end_date" name="ad_end_date" value="<?php echo esc_attr($end_date); ?>" readonly>
                <p class="description"><?php _e('Automatically calculated based on start date + weeks', 'classified-ads-export'); ?></p>
            </td>
        </tr>
        <tr>
            <th><label for="ad_total_cost"><?php _e('Total Cost', 'classified-ads-export'); ?></label></th>
            <td>
                <input type="text" id="ad_total_cost" name="ad_total_cost" value="$<?php echo esc_attr($total_cost); ?>" readonly class="regular-text">
                <p class="description"><?php _e('Automatically calculated based on weeks and formatting options', 'classified-ads-export'); ?></p>
            </td>
        </tr>
    </table>
    <?php
}

/**
 * Render Formatting Options Meta Box
 */
function cae_ad_formatting_metabox($post) {
    $bold = get_post_meta($post->ID, 'ad_bold', true);
    $border = get_post_meta($post->ID, 'ad_border', true);
    $highlight = get_post_meta($post->ID, 'ad_highlight', true);
    $highlight_color = get_post_meta($post->ID, 'ad_highlight_color', true);
    ?>
    <p>
        <label>
            <input type="checkbox" name="ad_bold" value="1" <?php checked($bold, 1); ?>>
            <?php _e('Bold Text (+$2)', 'classified-ads-export'); ?>
        </label>
    </p>
    <p>
        <label>
            <input type="checkbox" name="ad_border" value="1" <?php checked($border, 1); ?>>
            <?php _e('Add Border (+$3)', 'classified-ads-export'); ?>
        </label>
    </p>
    <p>
        <label>
            <input type="checkbox" name="ad_highlight" value="1" <?php checked($highlight, 1); ?>>
            <?php _e('Highlight Ad (+$5)', 'classified-ads-export'); ?>
        </label>
    </p>
    <p>
        <label for="ad_highlight_color"><?php _e('Highlight Color:', 'classified-ads-export'); ?></label><br>
        <select id="ad_highlight_color" name="ad_highlight_color">
            <option value=""><?php _e('Default', 'classified-ads-export'); ?></option>
            <option value="yellow" <?php selected($highlight_color, 'yellow'); ?>><?php _e('Yellow', 'classified-ads-export'); ?></option>
            <option value="red" <?php selected($highlight_color, 'red'); ?>><?php _e('Red', 'classified-ads-export'); ?></option>
            <option value="green" <?php selected($highlight_color, 'green'); ?>><?php _e('Green', 'classified-ads-export'); ?></option>
            <option value="blue" <?php selected($highlight_color, 'blue'); ?>><?php _e('Blue', 'classified-ads-export'); ?></option>
        </select>
    </p>
    <?php
}

/**
 * Render Status Meta Box
 */
function cae_ad_status_metabox($post) {
    $ad_status = get_post_meta($post->ID, 'ad_status', true) ?: 'pending';
    $payment_status = get_post_meta($post->ID, 'ad_payment_status', true) ?: 'pending';
    ?>
    <p>
        <strong><?php _e('Ad Status:', 'classified-ads-export'); ?></strong><br>
        <select name="ad_status" style="width: 100%;">
            <option value="pending" <?php selected($ad_status, 'pending'); ?>><?php _e('Pending', 'classified-ads-export'); ?></option>
            <option value="approved" <?php selected($ad_status, 'approved'); ?>><?php _e('Approved', 'classified-ads-export'); ?></option>
            <option value="expired" <?php selected($ad_status, 'expired'); ?>><?php _e('Expired', 'classified-ads-export'); ?></option>
        </select>
    </p>
    <p>
        <strong><?php _e('Payment Status:', 'classified-ads-export'); ?></strong><br>
        <select name="ad_payment_status" style="width: 100%;">
            <option value="pending" <?php selected($payment_status, 'pending'); ?>><?php _e('Pending', 'classified-ads-export'); ?></option>
            <option value="paid" <?php selected($payment_status, 'paid'); ?>><?php _e('Paid', 'classified-ads-export'); ?></option>
        </select>
    </p>
    <?php
}

/**
 * Save meta box data
 */
add_action('save_post_classified_ad', 'cae_save_ad_meta', 10, 2);

function cae_save_ad_meta($post_id, $post) {
    // Check nonce
    if (!isset($_POST['cae_ad_meta_nonce']) || !wp_verify_nonce($_POST['cae_ad_meta_nonce'], 'cae_save_ad_meta')) {
        return;
    }

    // Check autosave
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    // Check permissions
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    // Save contact info
    if (isset($_POST['ad_email'])) {
        update_post_meta($post_id, 'ad_email', sanitize_email($_POST['ad_email']));
    }

    if (isset($_POST['ad_website'])) {
        update_post_meta($post_id, 'ad_website', esc_url_raw($_POST['ad_website']));
    }

    // Save formatting options
    update_post_meta($post_id, 'ad_bold', isset($_POST['ad_bold']) ? 1 : 0);
    update_post_meta($post_id, 'ad_border', isset($_POST['ad_border']) ? 1 : 0);
    update_post_meta($post_id, 'ad_highlight', isset($_POST['ad_highlight']) ? 1 : 0);

    if (isset($_POST['ad_highlight_color'])) {
        update_post_meta($post_id, 'ad_highlight_color', sanitize_text_field($_POST['ad_highlight_color']));
    }

    // Save scheduling
    $weeks = isset($_POST['ad_weeks_purchased']) ? intval($_POST['ad_weeks_purchased']) : 1;
    $weeks = max(1, min(20, $weeks)); // Ensure between 1-20
    update_post_meta($post_id, 'ad_weeks_purchased', $weeks);

    if (isset($_POST['ad_start_date'])) {
        $start_date = sanitize_text_field($_POST['ad_start_date']);
        update_post_meta($post_id, 'ad_start_date', $start_date);

        // Calculate end date
        $end_date = date('Y-m-d', strtotime($start_date . " + {$weeks} weeks"));
        update_post_meta($post_id, 'ad_end_date', $end_date);
    }

    // Calculate total cost
    $cost = $weeks * 20; // Base: $20/week
    if (isset($_POST['ad_bold']) && $_POST['ad_bold']) {
        $cost += 2;
    }
    if (isset($_POST['ad_border']) && $_POST['ad_border']) {
        $cost += 3;
    }
    if (isset($_POST['ad_highlight']) && $_POST['ad_highlight']) {
        $cost += 5;
    }
    update_post_meta($post_id, 'ad_total_cost', $cost);

    // Save status fields
    if (isset($_POST['ad_status'])) {
        update_post_meta($post_id, 'ad_status', sanitize_text_field($_POST['ad_status']));
    }

    if (isset($_POST['ad_payment_status'])) {
        update_post_meta($post_id, 'ad_payment_status', sanitize_text_field($_POST['ad_payment_status']));
    }
}
