<?php
/**
 * Admin Pages and Interfaces
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register admin menu pages
 */
add_action('admin_menu', 'cae_admin_menu');

function cae_admin_menu() {
    // Main menu page - Approval Queue
    add_menu_page(
        __('Classified Ads', 'classified-ads-export'),
        __('Classified Ads', 'classified-ads-export'),
        'manage_options',
        'classified-ads',
        'cae_approval_queue_page',
        'dashicons-list-view',
        20
    );

    // All Ads submenu
    add_submenu_page(
        'classified-ads',
        __('All Ads', 'classified-ads-export'),
        __('All Ads', 'classified-ads-export'),
        'manage_options',
        'edit.php?post_type=classified_ad'
    );

    // Categories submenu
    add_submenu_page(
        'classified-ads',
        __('Categories', 'classified-ads-export'),
        __('Categories', 'classified-ads-export'),
        'manage_options',
        'edit-tags.php?taxonomy=ad_category&post_type=classified_ad'
    );

    // Export submenu
    add_submenu_page(
        'classified-ads',
        __('Export Ads', 'classified-ads-export'),
        __('Export Ads', 'classified-ads-export'),
        'manage_options',
        'export-classified-ads',
        'cae_export_page'
    );
}

/**
 * Approval Queue Page
 */
function cae_approval_queue_page() {
    // Get pending ads
    $pending_ads = get_posts([
        'post_type' => 'classified_ad',
        'post_status' => 'pending',
        'posts_per_page' => -1,
        'meta_query' => [
            [
                'key' => 'ad_status',
                'value' => 'pending'
            ]
        ],
        'orderby' => 'date',
        'order' => 'DESC'
    ]);

    ?>
    <div class="wrap">
        <h1><?php _e('Classified Ads - Pending Approval', 'classified-ads-export'); ?></h1>

        <?php if (empty($pending_ads)): ?>
            <div class="notice notice-info">
                <p><?php _e('No ads pending approval.', 'classified-ads-export'); ?></p>
            </div>
        <?php else: ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th width="25%"><?php _e('Title', 'classified-ads-export'); ?></th>
                        <th width="15%"><?php _e('Category', 'classified-ads-export'); ?></th>
                        <th width="10%"><?php _e('Cost', 'classified-ads-export'); ?></th>
                        <th width="10%"><?php _e('Weeks', 'classified-ads-export'); ?></th>
                        <th width="20%"><?php _e('Dates', 'classified-ads-export'); ?></th>
                        <th width="10%"><?php _e('Payment', 'classified-ads-export'); ?></th>
                        <th width="10%"><?php _e('Actions', 'classified-ads-export'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending_ads as $ad):
                        $categories = wp_get_object_terms($ad->ID, 'ad_category');
                        $category_name = !empty($categories) ? $categories[0]->name : __('N/A', 'classified-ads-export');
                        $cost = get_post_meta($ad->ID, 'ad_total_cost', true);
                        $weeks = get_post_meta($ad->ID, 'ad_weeks_purchased', true);
                        $start_date = get_post_meta($ad->ID, 'ad_start_date', true);
                        $end_date = get_post_meta($ad->ID, 'ad_end_date', true);
                        $payment_status = get_post_meta($ad->ID, 'ad_payment_status', true);
                    ?>
                        <tr data-ad-id="<?php echo esc_attr($ad->ID); ?>">
                            <td>
                                <strong><?php echo esc_html($ad->post_title); ?></strong>
                                <div class="row-actions">
                                    <span><a href="#" class="preview-ad" data-id="<?php echo $ad->ID; ?>"><?php _e('Preview', 'classified-ads-export'); ?></a></span>
                                </div>
                            </td>
                            <td><?php echo esc_html($category_name); ?></td>
                            <td><strong>$<?php echo esc_html($cost); ?></strong></td>
                            <td><?php echo esc_html($weeks); ?> <?php _e('weeks', 'classified-ads-export'); ?></td>
                            <td>
                                <small>
                                    <?php echo esc_html($start_date); ?><br>
                                    <?php _e('to', 'classified-ads-export'); ?> <?php echo esc_html($end_date); ?>
                                </small>
                            </td>
                            <td>
                                <span class="payment-status payment-<?php echo esc_attr($payment_status); ?>">
                                    <?php echo esc_html(ucfirst($payment_status)); ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?php echo admin_url('post.php?post=' . $ad->ID . '&action=edit'); ?>"
                                   class="button button-small"><?php _e('Edit', 'classified-ads-export'); ?></a>
                                <button class="button button-primary button-small approve-ad"
                                        data-id="<?php echo $ad->ID; ?>">
                                    <?php _e('Approve', 'classified-ads-export'); ?>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Preview Modal -->
    <div id="ad-preview-modal" style="display:none;">
        <div class="ad-preview-overlay"></div>
        <div class="ad-preview-content">
            <span class="ad-preview-close">&times;</span>
            <div id="ad-preview-body"></div>
        </div>
    </div>
    <?php
}

/**
 * Export Page
 */
function cae_export_page() {
    // Get all categories
    $categories = get_terms([
        'taxonomy' => 'ad_category',
        'hide_empty' => false,
        'orderby' => 'name',
        'order' => 'ASC'
    ]);

    // Get past exports
    $export_history = get_option('cae_export_history', []);

    ?>
    <div class="wrap">
        <h1><?php _e('Export Classified Ads', 'classified-ads-export'); ?></h1>

        <div class="export-form-section">
            <h2><?php _e('Generate New Export', 'classified-ads-export'); ?></h2>

            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" class="export-form">
                <input type="hidden" name="action" value="cae_export_classifieds">
                <?php wp_nonce_field('cae_export_classifieds_nonce', 'cae_export_nonce'); ?>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="issue_date"><?php _e('Issue Date', 'classified-ads-export'); ?></label>
                        </th>
                        <td>
                            <input type="date" id="issue_date" name="issue_date"
                                   value="<?php echo esc_attr(current_time('Y-m-d')); ?>" required>
                            <p class="description">
                                <?php _e('Select the date for this issue. Only ads active on this date will be included.', 'classified-ads-export'); ?>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="category"><?php _e('Category', 'classified-ads-export'); ?></label>
                        </th>
                        <td>
                            <select id="category" name="category" required>
                                <option value="all"><?php _e('All Categories', 'classified-ads-export'); ?></option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo esc_attr($cat->slug); ?>">
                                        <?php echo esc_html($cat->name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">
                                <?php _e('Select which category to export, or "All Categories" for a complete export.', 'classified-ads-export'); ?>
                            </p>
                        </td>
                    </tr>
                </table>

                <p class="submit">
                    <button type="submit" class="button button-primary button-large">
                        <span class="dashicons dashicons-download"></span>
                        <?php _e('Generate & Download RTF Export', 'classified-ads-export'); ?>
                    </button>
                </p>
            </form>
        </div>

        <hr>

        <div class="export-history-section">
            <h2><?php _e('Export History', 'classified-ads-export'); ?></h2>

            <?php if (!empty($export_history)): ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th width="20%"><?php _e('Date Exported', 'classified-ads-export'); ?></th>
                            <th width="20%"><?php _e('Issue Date', 'classified-ads-export'); ?></th>
                            <th width="25%"><?php _e('Category', 'classified-ads-export'); ?></th>
                            <th width="15%"><?php _e('Ads Count', 'classified-ads-export'); ?></th>
                            <th width="20%"><?php _e('Download', 'classified-ads-export'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_reverse($export_history) as $export): ?>
                            <tr>
                                <td><?php echo esc_html($export['exported_at']); ?></td>
                                <td><?php echo esc_html($export['issue_date']); ?></td>
                                <td><?php echo esc_html($export['category_name']); ?></td>
                                <td><?php echo esc_html($export['ad_count']); ?> <?php _e('ads', 'classified-ads-export'); ?></td>
                                <td>
                                    <a href="<?php echo esc_url($export['file_url']); ?>"
                                       class="button button-small" download>
                                        <span class="dashicons dashicons-download"></span>
                                        <?php _e('Download RTF', 'classified-ads-export'); ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="notice notice-info">
                    <p><?php _e('No exports have been generated yet.', 'classified-ads-export'); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

/**
 * AJAX Handler: Approve Ad
 */
add_action('wp_ajax_cae_approve_classified_ad', 'cae_approve_classified_ad_handler');

function cae_approve_classified_ad_handler() {
    // Check nonce
    if (!check_ajax_referer('cae_admin_nonce', 'nonce', false)) {
        wp_send_json_error(['message' => __('Security check failed', 'classified-ads-export')]);
        return;
    }

    // Check permissions
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Unauthorized', 'classified-ads-export')]);
        return;
    }

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;

    if (!$post_id) {
        wp_send_json_error(['message' => __('Invalid post ID', 'classified-ads-export')]);
        return;
    }

    // Update status
    update_post_meta($post_id, 'ad_status', 'approved');
    wp_update_post([
        'ID' => $post_id,
        'post_status' => 'publish'
    ]);

    wp_send_json_success(['message' => __('Ad approved successfully', 'classified-ads-export')]);
}

/**
 * AJAX Handler: Preview Ad
 */
add_action('wp_ajax_cae_preview_ad', 'cae_preview_ad_handler');

function cae_preview_ad_handler() {
    // Check nonce
    if (!check_ajax_referer('cae_admin_nonce', 'nonce', false)) {
        wp_send_json_error(['message' => __('Security check failed', 'classified-ads-export')]);
        return;
    }

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;

    if (!$post_id) {
        wp_send_json_error(['message' => __('Invalid post ID', 'classified-ads-export')]);
        return;
    }

    $ad = get_post($post_id);
    if (!$ad) {
        wp_send_json_error(['message' => __('Ad not found', 'classified-ads-export')]);
        return;
    }

    // Get meta data
    $email = get_post_meta($post_id, 'ad_email', true);
    $website = get_post_meta($post_id, 'ad_website', true);
    $bold = get_post_meta($post_id, 'ad_bold', true);
    $border = get_post_meta($post_id, 'ad_border', true);
    $highlight = get_post_meta($post_id, 'ad_highlight', true);
    $highlight_color = get_post_meta($post_id, 'ad_highlight_color', true);

    // Get categories
    $categories = wp_get_object_terms($post_id, 'ad_category');
    $category_name = !empty($categories) ? $categories[0]->name : __('N/A', 'classified-ads-export');

    // Build preview HTML
    ob_start();
    ?>
    <h2><?php echo esc_html($ad->post_title); ?></h2>
    <p><strong><?php _e('Category:', 'classified-ads-export'); ?></strong> <?php echo esc_html($category_name); ?></p>

    <div class="ad-preview-content-wrapper" style="
        <?php if ($bold): ?>font-weight: bold;<?php endif; ?>
        <?php if ($border): ?>border: 2px solid #000; padding: 10px;<?php endif; ?>
        <?php if ($highlight && $highlight_color): ?>background-color: <?php echo esc_attr($highlight_color); ?>;<?php endif; ?>
    ">
        <p><?php echo nl2br(esc_html($ad->post_content)); ?></p>

        <?php if ($email): ?>
            <p><strong><?php _e('Email:', 'classified-ads-export'); ?></strong> <?php echo esc_html($email); ?></p>
        <?php endif; ?>

        <?php if ($website): ?>
            <p><strong><?php _e('Website:', 'classified-ads-export'); ?></strong> <a href="<?php echo esc_url($website); ?>" target="_blank"><?php echo esc_html($website); ?></a></p>
        <?php endif; ?>
    </div>

    <div style="margin-top: 20px;">
        <p><strong><?php _e('Formatting Options:', 'classified-ads-export'); ?></strong></p>
        <ul>
            <li><?php _e('Bold:', 'classified-ads-export'); ?> <?php echo $bold ? __('Yes', 'classified-ads-export') : __('No', 'classified-ads-export'); ?></li>
            <li><?php _e('Border:', 'classified-ads-export'); ?> <?php echo $border ? __('Yes', 'classified-ads-export') : __('No', 'classified-ads-export'); ?></li>
            <li><?php _e('Highlight:', 'classified-ads-export'); ?> <?php echo $highlight ? __('Yes', 'classified-ads-export') . ' (' . $highlight_color . ')' : __('No', 'classified-ads-export'); ?></li>
        </ul>
    </div>
    <?php
    $html = ob_get_clean();

    wp_send_json_success(['html' => $html]);
}
