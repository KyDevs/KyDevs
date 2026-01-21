<?php
/**
 * Handle Frontend Form Submissions
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handle classified ad submission via AJAX
 */
add_action('wp_ajax_nopriv_submit_classified_ad', 'cae_handle_classified_submission');
add_action('wp_ajax_submit_classified_ad', 'cae_handle_classified_submission');

function cae_handle_classified_submission() {
    // Verify nonce
    if (!check_ajax_referer('submit_classified_nonce', 'nonce', false)) {
        wp_send_json_error(['message' => __('Security check failed', 'classified-ads-export')]);
        return;
    }

    // Sanitize inputs
    $title = sanitize_text_field($_POST['title'] ?? '');
    $content = sanitize_textarea_field($_POST['content'] ?? '');
    $email = sanitize_email($_POST['email'] ?? '');
    $website = esc_url_raw($_POST['website'] ?? '');
    $category = sanitize_text_field($_POST['category'] ?? '');

    // Validate required fields
    if (empty($title) || empty($content) || empty($category)) {
        wp_send_json_error(['message' => __('Please fill in all required fields', 'classified-ads-export')]);
        return;
    }

    // Formatting options
    $bold = isset($_POST['bold']) && $_POST['bold'] == '1';
    $border = isset($_POST['border']) && $_POST['border'] == '1';
    $highlight = isset($_POST['highlight']) && $_POST['highlight'] == '1';
    $highlight_color = sanitize_text_field($_POST['highlight_color'] ?? '');

    // Weeks
    $weeks = isset($_POST['weeks']) ? intval($_POST['weeks']) : 1;
    $weeks = max(1, min(20, $weeks)); // Ensure between 1-20

    // Calculate dates
    $start_date = current_time('Y-m-d');
    $end_date = date('Y-m-d', strtotime($start_date . " + {$weeks} weeks"));

    // Calculate cost
    $cost = ($weeks * 20); // Base: $20/week
    if ($bold) $cost += 2;
    if ($border) $cost += 3;
    if ($highlight) $cost += 5;

    // Create post
    $post_id = wp_insert_post([
        'post_title' => $title,
        'post_content' => $content,
        'post_type' => 'classified_ad',
        'post_status' => 'pending', // Needs approval
    ]);

    if (is_wp_error($post_id)) {
        wp_send_json_error(['message' => __('Failed to create ad. Please try again.', 'classified-ads-export')]);
        return;
    }

    // Add category
    wp_set_object_terms($post_id, $category, 'ad_category');

    // Add meta
    update_post_meta($post_id, 'ad_email', $email);
    update_post_meta($post_id, 'ad_website', $website);
    update_post_meta($post_id, 'ad_bold', $bold ? 1 : 0);
    update_post_meta($post_id, 'ad_border', $border ? 1 : 0);
    update_post_meta($post_id, 'ad_highlight', $highlight ? 1 : 0);
    update_post_meta($post_id, 'ad_highlight_color', $highlight_color);
    update_post_meta($post_id, 'ad_weeks_purchased', $weeks);
    update_post_meta($post_id, 'ad_start_date', $start_date);
    update_post_meta($post_id, 'ad_end_date', $end_date);
    update_post_meta($post_id, 'ad_status', 'pending');
    update_post_meta($post_id, 'ad_payment_status', 'pending'); // Update after payment
    update_post_meta($post_id, 'ad_total_cost', $cost);

    // Send notification email to admin
    $admin_email = get_option('admin_email');
    $subject = __('New Classified Ad Submitted', 'classified-ads-export');
    $message = sprintf(
        __('A new classified ad has been submitted and is pending approval.

Title: %s
Category: %s
Cost: $%s
Weeks: %d

View and approve: %s', 'classified-ads-export'),
        $title,
        $category,
        $cost,
        $weeks,
        admin_url('admin.php?page=classified-ads')
    );

    wp_mail($admin_email, $subject, $message);

    wp_send_json_success([
        'post_id' => $post_id,
        'cost' => $cost,
        'message' => __('Your ad has been submitted successfully! It will be reviewed and published soon.', 'classified-ads-export')
    ]);
}

/**
 * Shortcode to display submission form
 */
add_shortcode('classified_ad_form', 'cae_submission_form_shortcode');

function cae_submission_form_shortcode($atts) {
    ob_start();
    include CAE_PLUGIN_DIR . 'templates/submission-form.php';
    return ob_get_clean();
}
