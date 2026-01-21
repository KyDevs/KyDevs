<?php
/**
 * Plugin Name: Classified Ads Export System
 * Plugin URI: https://kydevs.com
 * Description: Complete system for managing classified ads with weekly exports to RTF format
 * Version: 1.0.0
 * Author: KyDevs
 * Author URI: https://kydevs.com
 * License: GPL v2 or later
 * Text Domain: classified-ads-export
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('CAE_VERSION', '1.0.0');
define('CAE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CAE_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CAE_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Include required files
require_once CAE_PLUGIN_DIR . 'includes/post-types.php';
require_once CAE_PLUGIN_DIR . 'includes/form-handler.php';
require_once CAE_PLUGIN_DIR . 'includes/admin-pages.php';
require_once CAE_PLUGIN_DIR . 'includes/export-handler.php';

// Activation hook
register_activation_hook(__FILE__, 'cae_activate_plugin');

function cae_activate_plugin() {
    // Register post types and taxonomies
    cae_register_post_types();
    cae_register_taxonomies();

    // Flush rewrite rules
    flush_rewrite_rules();

    // Schedule cron job for expiration check
    if (!wp_next_scheduled('cae_check_expired_ads')) {
        wp_schedule_event(time(), 'daily', 'cae_check_expired_ads');
    }

    // Create upload directory for exports
    $upload_dir = wp_upload_dir();
    $export_dir = $upload_dir['basedir'] . '/classified-exports/';
    if (!file_exists($export_dir)) {
        wp_mkdir_p($export_dir);
    }
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'cae_deactivate_plugin');

function cae_deactivate_plugin() {
    // Clear scheduled cron
    $timestamp = wp_next_scheduled('cae_check_expired_ads');
    if ($timestamp) {
        wp_unschedule_event($timestamp, 'cae_check_expired_ads');
    }

    // Flush rewrite rules
    flush_rewrite_rules();
}

// Enqueue admin assets
add_action('admin_enqueue_scripts', 'cae_enqueue_admin_assets');

function cae_enqueue_admin_assets($hook) {
    // Only load on our admin pages
    if (strpos($hook, 'classified-ads') === false && get_post_type() !== 'classified_ad') {
        return;
    }

    wp_enqueue_style(
        'cae-admin-styles',
        CAE_PLUGIN_URL . 'assets/css/admin-styles.css',
        [],
        CAE_VERSION
    );

    wp_enqueue_script(
        'cae-admin-scripts',
        CAE_PLUGIN_URL . 'assets/js/admin-scripts.js',
        ['jquery'],
        CAE_VERSION,
        true
    );

    // Localize script for AJAX
    wp_localize_script('cae-admin-scripts', 'caeAdmin', [
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('cae_admin_nonce')
    ]);
}

// Enqueue frontend assets
add_action('wp_enqueue_scripts', 'cae_enqueue_frontend_assets');

function cae_enqueue_frontend_assets() {
    wp_enqueue_script(
        'cae-frontend-scripts',
        CAE_PLUGIN_URL . 'assets/js/frontend-scripts.js',
        ['jquery'],
        CAE_VERSION,
        true
    );

    // Localize script for AJAX
    wp_localize_script('cae-frontend-scripts', 'caeFrontend', [
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('submit_classified_nonce')
    ]);
}

// Cron job handler for expiring ads
add_action('cae_check_expired_ads', 'cae_expire_old_classified_ads');

function cae_expire_old_classified_ads() {
    $today = current_time('Y-m-d');

    $args = [
        'post_type' => 'classified_ad',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'meta_query' => [
            'relation' => 'AND',
            [
                'key' => 'ad_end_date',
                'value' => $today,
                'compare' => '<',
                'type' => 'DATE'
            ],
            [
                'key' => 'ad_status',
                'value' => 'approved'
            ]
        ]
    ];

    $expired_ads = get_posts($args);

    foreach ($expired_ads as $ad) {
        update_post_meta($ad->ID, 'ad_status', 'expired');
        wp_update_post([
            'ID' => $ad->ID,
            'post_status' => 'draft'
        ]);
    }
}
