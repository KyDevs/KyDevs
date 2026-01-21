<?php
/**
 * Plugin Name: Classified Ads Export
 * Plugin URI: https://example.com/classified-ads-export
 * Description: Export classified ads to RTF format with custom fields and formatting
 * Version: 1.0.0
 * Author: KyDevs
 * Author URI: https://example.com
 * License: GPL2
 * Text Domain: classified-ads-export
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Classified_Ads_Export {

    /**
     * Constructor
     */
    public function __construct() {
        // Add admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));

        // Register custom fields for posts
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_meta_boxes'));

        // Handle export download
        add_action('admin_init', array($this, 'handle_export_download'));

        // Enqueue admin scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('Ads Export', 'classified-ads-export'),
            __('Ads Export', 'classified-ads-export'),
            'manage_options',
            'classified-ads-export',
            array($this, 'render_admin_page'),
            'dashicons-download',
            30
        );
    }

    /**
     * Add meta boxes for custom fields
     */
    public function add_meta_boxes() {
        add_meta_box(
            'classified_ads_fields',
            __('Classified Ad Details', 'classified-ads-export'),
            array($this, 'render_meta_box'),
            'post',
            'normal',
            'high'
        );
    }

    /**
     * Render meta box content
     */
    public function render_meta_box($post) {
        // Add nonce for security
        wp_nonce_field('classified_ads_meta_box', 'classified_ads_meta_box_nonce');

        // Get existing values
        $ad_total_price = get_post_meta($post->ID, 'ad_total_price', true);
        $ad_email = get_post_meta($post->ID, 'ad_email', true);
        $ad_website = get_post_meta($post->ID, 'ad_website', true);
        $ad_categories = get_post_meta($post->ID, 'ad_categories', true);
        $ad_options = get_post_meta($post->ID, 'ad_options', true);

        if (!is_array($ad_options)) {
            $ad_options = array();
        }
        ?>
        <style>
            .classified-ads-field {
                margin-bottom: 15px;
            }
            .classified-ads-field label {
                display: block;
                font-weight: bold;
                margin-bottom: 5px;
            }
            .classified-ads-field input[type="text"],
            .classified-ads-field input[type="email"],
            .classified-ads-field input[type="url"],
            .classified-ads-field input[type="number"] {
                width: 100%;
                max-width: 400px;
            }
            .classified-ads-options {
                display: flex;
                gap: 15px;
            }
            .classified-ads-options label {
                font-weight: normal;
                display: inline-flex;
                align-items: center;
                gap: 5px;
            }
        </style>

        <div class="classified-ads-field">
            <label for="ad_total_price"><?php _e('Total Price', 'classified-ads-export'); ?></label>
            <input type="number" id="ad_total_price" name="ad_total_price" value="<?php echo esc_attr($ad_total_price); ?>" step="0.01" />
        </div>

        <div class="classified-ads-field">
            <label for="ad_email"><?php _e('Email', 'classified-ads-export'); ?></label>
            <input type="email" id="ad_email" name="ad_email" value="<?php echo esc_attr($ad_email); ?>" />
        </div>

        <div class="classified-ads-field">
            <label for="ad_website"><?php _e('Website', 'classified-ads-export'); ?></label>
            <input type="url" id="ad_website" name="ad_website" value="<?php echo esc_attr($ad_website); ?>" />
        </div>

        <div class="classified-ads-field">
            <label for="ad_categories"><?php _e('Ad Categories', 'classified-ads-export'); ?></label>
            <input type="text" id="ad_categories" name="ad_categories" value="<?php echo esc_attr($ad_categories); ?>" placeholder="e.g., Electronics, Furniture" />
        </div>

        <div class="classified-ads-field">
            <label><?php _e('Ad Options', 'classified-ads-export'); ?></label>
            <div class="classified-ads-options">
                <label>
                    <input type="checkbox" name="ad_options[]" value="Bold" <?php checked(in_array('Bold', $ad_options), true); ?> />
                    <?php _e('Bold', 'classified-ads-export'); ?>
                </label>
                <label>
                    <input type="checkbox" name="ad_options[]" value="Border" <?php checked(in_array('Border', $ad_options), true); ?> />
                    <?php _e('Border', 'classified-ads-export'); ?>
                </label>
                <label>
                    <input type="checkbox" name="ad_options[]" value="Color" <?php checked(in_array('Color', $ad_options), true); ?> />
                    <?php _e('Color', 'classified-ads-export'); ?>
                </label>
            </div>
        </div>
        <?php
    }

    /**
     * Save meta box data
     */
    public function save_meta_boxes($post_id) {
        // Check nonce
        if (!isset($_POST['classified_ads_meta_box_nonce']) ||
            !wp_verify_nonce($_POST['classified_ads_meta_box_nonce'], 'classified_ads_meta_box')) {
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

        // Save fields
        if (isset($_POST['ad_total_price'])) {
            update_post_meta($post_id, 'ad_total_price', sanitize_text_field($_POST['ad_total_price']));
        }

        if (isset($_POST['ad_email'])) {
            update_post_meta($post_id, 'ad_email', sanitize_email($_POST['ad_email']));
        }

        if (isset($_POST['ad_website'])) {
            update_post_meta($post_id, 'ad_website', esc_url_raw($_POST['ad_website']));
        }

        if (isset($_POST['ad_categories'])) {
            update_post_meta($post_id, 'ad_categories', sanitize_text_field($_POST['ad_categories']));
        }

        // Save ad options
        if (isset($_POST['ad_options']) && is_array($_POST['ad_options'])) {
            $ad_options = array_map('sanitize_text_field', $_POST['ad_options']);
            update_post_meta($post_id, 'ad_options', $ad_options);
        } else {
            update_post_meta($post_id, 'ad_options', array());
        }
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        // Only load on our plugin page
        if ($hook !== 'toplevel_page_classified-ads-export') {
            return;
        }

        // Enqueue jQuery UI Datepicker
        wp_enqueue_script('jquery-ui-datepicker');
        wp_enqueue_style('jquery-ui-css', 'https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css');
    }

    /**
     * Render admin page
     */
    public function render_admin_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Export Classified Ads', 'classified-ads-export'); ?></h1>

            <form method="post" action="">
                <?php wp_nonce_field('classified_ads_export', 'classified_ads_export_nonce'); ?>
                <input type="hidden" name="action" value="export_classified_ads" />

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="start_date"><?php _e('Start Date', 'classified-ads-export'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="start_date" name="start_date" class="datepicker" placeholder="YYYY-MM-DD" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="end_date"><?php _e('End Date', 'classified-ads-export'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="end_date" name="end_date" class="datepicker" placeholder="YYYY-MM-DD" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="category"><?php _e('Category', 'classified-ads-export'); ?></label>
                        </th>
                        <td>
                            <?php
                            $categories = get_categories(array(
                                'hide_empty' => false,
                                'orderby' => 'name',
                                'order' => 'ASC'
                            ));
                            ?>
                            <select id="category" name="category">
                                <option value=""><?php _e('All Categories', 'classified-ads-export'); ?></option>
                                <?php foreach ($categories as $category) : ?>
                                    <option value="<?php echo esc_attr($category->term_id); ?>">
                                        <?php echo esc_html($category->name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                </table>

                <p class="submit">
                    <button type="submit" class="button button-primary">
                        <?php _e('Download RTF Export', 'classified-ads-export'); ?>
                    </button>
                </p>
            </form>
        </div>

        <script>
        jQuery(document).ready(function($) {
            $('.datepicker').datepicker({
                dateFormat: 'yy-mm-dd',
                changeMonth: true,
                changeYear: true
            });
        });
        </script>

        <style>
            .form-table th {
                width: 200px;
            }
            .form-table input[type="text"],
            .form-table select {
                width: 300px;
            }
        </style>
        <?php
    }

    /**
     * Handle export download
     */
    public function handle_export_download() {
        // Check if export action is requested
        if (!isset($_POST['action']) || $_POST['action'] !== 'export_classified_ads') {
            return;
        }

        // Check nonce
        if (!isset($_POST['classified_ads_export_nonce']) ||
            !wp_verify_nonce($_POST['classified_ads_export_nonce'], 'classified_ads_export')) {
            wp_die(__('Security check failed', 'classified-ads-export'));
        }

        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to export ads', 'classified-ads-export'));
        }

        // Get filter parameters
        $start_date = isset($_POST['start_date']) ? sanitize_text_field($_POST['start_date']) : '';
        $end_date = isset($_POST['end_date']) ? sanitize_text_field($_POST['end_date']) : '';
        $category_id = isset($_POST['category']) ? intval($_POST['category']) : 0;

        // Build query arguments
        $args = array(
            'post_type' => 'post',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'date',
            'order' => 'DESC'
        );

        // Add date range filter
        if (!empty($start_date) || !empty($end_date)) {
            $date_query = array();

            if (!empty($start_date)) {
                $date_query['after'] = $start_date;
            }

            if (!empty($end_date)) {
                $date_query['before'] = $end_date;
                $date_query['inclusive'] = true;
            }

            $args['date_query'] = array($date_query);
        }

        // Add category filter
        if ($category_id > 0) {
            $args['cat'] = $category_id;
        }

        // Get posts
        $posts = get_posts($args);

        // Generate RTF content
        $rtf_content = $this->generate_rtf($posts);

        // Send file to browser
        header('Content-Type: application/rtf');
        header('Content-Disposition: attachment; filename="classified-ads-export-' . date('Y-m-d-His') . '.rtf"');
        header('Content-Length: ' . strlen($rtf_content));
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo $rtf_content;
        exit;
    }

    /**
     * Generate RTF content
     */
    private function generate_rtf($posts) {
        // RTF header
        $rtf = '{\\rtf1\\ansi\\deff0' . "\n";
        $rtf .= '{\\fonttbl{\\f0 Arial;}}' . "\n";
        $rtf .= '{\\colortbl;\\red0\\green0\\blue0;\\red255\\green0\\blue0;}' . "\n";
        $rtf .= '\\f0\\fs24' . "\n\n";

        // Add title
        $rtf .= '{\\b\\fs32 Classified Ads Export}\\par\\par' . "\n";
        $rtf .= 'Generated: ' . date('Y-m-d H:i:s') . '\\par' . "\n";
        $rtf .= 'Total Ads: ' . count($posts) . '\\par\\par' . "\n";
        $rtf .= '\\line\\par' . "\n\n";

        // Process each post
        foreach ($posts as $post) {
            $rtf .= $this->format_post_as_rtf($post);
        }

        // RTF footer
        $rtf .= '}';

        return $rtf;
    }

    /**
     * Format single post as RTF
     */
    private function format_post_as_rtf($post) {
        $rtf = '';

        // Get custom fields
        $ad_total_price = get_post_meta($post->ID, 'ad_total_price', true);
        $ad_email = get_post_meta($post->ID, 'ad_email', true);
        $ad_website = get_post_meta($post->ID, 'ad_website', true);
        $ad_categories = get_post_meta($post->ID, 'ad_categories', true);
        $ad_options = get_post_meta($post->ID, 'ad_options', true);

        if (!is_array($ad_options)) {
            $ad_options = array();
        }

        // Get WordPress categories
        $wp_categories = wp_get_post_categories($post->ID, array('fields' => 'names'));
        $category_list = !empty($wp_categories) ? implode(', ', $wp_categories) : 'Uncategorized';

        // Check formatting options
        $is_bold = in_array('Bold', $ad_options);
        $has_border = in_array('Border', $ad_options);
        $has_color = in_array('Color', $ad_options);

        // Add border marker if needed
        if ($has_border) {
            $rtf .= '\\'.'df' . ' '; // ß symbol for border (using RTF hex code)
        }

        // Add color marker if needed
        if ($has_color) {
            $rtf .= '<c> ';
        }

        // Start bold if needed
        if ($is_bold) {
            $rtf .= '{\\b ';
        }

        // Post title
        $title = $this->escape_rtf_text($post->post_title);
        $rtf .= '{\\b\\fs28 ' . $title . '}';

        // Close bold if it was opened for title
        if ($is_bold) {
            $rtf .= '}';
        }

        $rtf .= '\\par' . "\n";

        // Post date
        $rtf .= '{\\i Date: ' . get_the_date('Y-m-d', $post) . '}\\par' . "\n";

        // Categories
        $rtf .= '{\\b Categories:} ' . $this->escape_rtf_text($category_list) . '\\par' . "\n";

        // Custom fields
        if (!empty($ad_total_price)) {
            $rtf .= '{\\b Price:} $' . $this->escape_rtf_text($ad_total_price) . '\\par' . "\n";
        }

        if (!empty($ad_email)) {
            $rtf .= '{\\b Email:} ' . $this->escape_rtf_text($ad_email) . '\\par' . "\n";
        }

        if (!empty($ad_website)) {
            $rtf .= '{\\b Website:} ' . $this->escape_rtf_text($ad_website) . '\\par' . "\n";
        }

        if (!empty($ad_categories)) {
            $rtf .= '{\\b Ad Categories:} ' . $this->escape_rtf_text($ad_categories) . '\\par' . "\n";
        }

        // Ad options
        if (!empty($ad_options)) {
            $rtf .= '{\\b Options:} ' . $this->escape_rtf_text(implode(', ', $ad_options)) . '\\par' . "\n";
        }

        // Post content
        if (!empty($post->post_content)) {
            $content = strip_tags($post->post_content);
            $content = $this->escape_rtf_text($content);
            $rtf .= '\\par{\\b Content:}\\par' . "\n";
            $rtf .= $content . '\\par' . "\n";
        }

        // Separator
        $rtf .= '\\par\\line\\par\\par' . "\n";

        return $rtf;
    }

    /**
     * Escape text for RTF format
     */
    private function escape_rtf_text($text) {
        // Replace special RTF characters
        $text = str_replace('\\', '\\\\', $text);
        $text = str_replace('{', '\\{', $text);
        $text = str_replace('}', '\\}', $text);
        $text = str_replace("\n", '\\par ', $text);
        $text = str_replace("\r", '', $text);

        // Handle non-ASCII characters
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');

        return $text;
    }
}

// Initialize the plugin
new Classified_Ads_Export();
