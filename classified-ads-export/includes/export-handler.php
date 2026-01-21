<?php
/**
 * Export Handler - Generate RTF Exports
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handle export request
 */
add_action('admin_post_cae_export_classifieds', 'cae_handle_export_classifieds');

function cae_handle_export_classifieds() {
    // Security check
    if (!isset($_POST['cae_export_nonce']) || !wp_verify_nonce($_POST['cae_export_nonce'], 'cae_export_classifieds_nonce')) {
        wp_die(__('Security check failed', 'classified-ads-export'));
    }

    // Check permissions
    if (!current_user_can('manage_options')) {
        wp_die(__('Unauthorized', 'classified-ads-export'));
    }

    // Get parameters
    $issue_date = isset($_POST['issue_date']) ? sanitize_text_field($_POST['issue_date']) : current_time('Y-m-d');
    $category = isset($_POST['category']) ? sanitize_text_field($_POST['category']) : 'all';

    // Get ads for this issue
    $ads = cae_get_ads_for_export($issue_date, $category);

    if (empty($ads)) {
        wp_die(__('No ads found for the selected date and category.', 'classified-ads-export'));
    }

    // Get category name for filename
    $category_name = 'all-categories';
    if ($category !== 'all') {
        $term = get_term_by('slug', $category, 'ad_category');
        if ($term) {
            $category_name = sanitize_title($term->name);
        }
    }

    // Generate RTF
    $rtf_content = cae_generate_rtf_export($ads);

    // Save to uploads directory for archive
    $upload_dir = wp_upload_dir();
    $export_dir = $upload_dir['basedir'] . '/classified-exports/';

    if (!file_exists($export_dir)) {
        wp_mkdir_p($export_dir);
    }

    $filename = date('Y-m-d', strtotime($issue_date)) . '_' . $category_name . '_export.rtf';
    $filepath = $export_dir . $filename;
    file_put_contents($filepath, $rtf_content);

    // Save to export history
    $export_history = get_option('cae_export_history', []);
    $export_history[] = [
        'exported_at' => current_time('Y-m-d H:i:s'),
        'issue_date' => $issue_date,
        'category' => $category,
        'category_name' => $category === 'all' ? __('All Categories', 'classified-ads-export') : $term->name,
        'ad_count' => count($ads),
        'file_url' => $upload_dir['baseurl'] . '/classified-exports/' . $filename,
        'filename' => $filename
    ];
    update_option('cae_export_history', $export_history);

    // Download file
    header('Content-Type: application/rtf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($rtf_content));
    echo $rtf_content;
    exit;
}

/**
 * Get ads for export
 *
 * @param string $issue_date The issue date
 * @param string $category The category slug or 'all'
 * @return array Array of WP_Post objects
 */
function cae_get_ads_for_export($issue_date, $category = 'all') {
    $args = [
        'post_type' => 'classified_ad',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'orderby' => 'rand', // Randomize ads
        'meta_query' => [
            'relation' => 'AND',
            [
                'key' => 'ad_status',
                'value' => 'approved'
            ],
            [
                'key' => 'ad_payment_status',
                'value' => 'paid'
            ],
            [
                'key' => 'ad_start_date',
                'value' => $issue_date,
                'compare' => '<=',
                'type' => 'DATE'
            ],
            [
                'key' => 'ad_end_date',
                'value' => $issue_date,
                'compare' => '>=',
                'type' => 'DATE'
            ]
        ]
    ];

    // Add category filter if not "all"
    if ($category !== 'all') {
        $args['tax_query'] = [
            [
                'taxonomy' => 'ad_category',
                'field' => 'slug',
                'terms' => $category
            ]
        ];
    }

    return get_posts($args);
}

/**
 * Generate RTF content from ads
 *
 * @param array $ads Array of WP_Post objects
 * @return string RTF formatted content
 */
function cae_generate_rtf_export($ads) {
    // RTF Header
    $rtf = "{\\rtf1\\ansi\\ansicpg1252\\deff0\\nouicompat\\deflang1033{\\fonttbl{\\f0\\fnil\\fcharset0 Times New Roman;}}\n";
    $rtf .= "{\\*\\generator Classified Ads Export System}\n";
    $rtf .= "\\viewkind4\\uc1\n";
    $rtf .= "\\pard\\sa200\\sl276\\slmult1\\f0\\fs22\n\n";

    foreach ($ads as $ad) {
        // Get data
        $title = strtoupper(get_the_title($ad->ID));
        $content = $ad->post_content;

        // Add email/website to content
        $email = get_post_meta($ad->ID, 'ad_email', true);
        $website = get_post_meta($ad->ID, 'ad_website', true);

        if ($email) {
            $content .= ' Email: ' . $email . '.';
        }
        if ($website) {
            $content .= ' Website: ' . $website . '.';
        }

        // Get formatting options
        $bold = get_post_meta($ad->ID, 'ad_bold', true);
        $border = get_post_meta($ad->ID, 'ad_border', true);
        $highlight = get_post_meta($ad->ID, 'ad_highlight', true);
        $highlight_color = get_post_meta($ad->ID, 'ad_highlight_color', true);

        // Escape RTF special characters
        $title = cae_escape_rtf($title);
        $content = cae_escape_rtf($content);

        // Build ad line
        $ad_line = '';

        // Apply bold if needed (bold entire ad)
        if ($bold) {
            $ad_line .= "\\b ";
        }

        // Add title and content
        $ad_line .= $title . ": " . $content;

        // Close bold
        if ($bold) {
            $ad_line .= "\\b0";
        }

        // Add formatting codes at end
        if ($border) {
            // Add ß character (Unicode 223) for border marker
            $ad_line .= " \\u223?";
        }

        if ($highlight) {
            $ad_line .= " <c>";
            if ($highlight_color) {
                $ad_line .= " " . $highlight_color;
            }
        }

        // Add line break
        $ad_line .= "\\par\n";

        $rtf .= $ad_line;
    }

    // RTF Footer
    $rtf .= "}";

    return $rtf;
}

/**
 * Escape special RTF characters
 *
 * @param string $text Text to escape
 * @return string Escaped text
 */
function cae_escape_rtf($text) {
    // Replace special RTF characters
    $text = str_replace('\\', '\\\\', $text);
    $text = str_replace('{', '\\{', $text);
    $text = str_replace('}', '\\}', $text);

    // Convert line breaks to RTF line breaks
    $text = str_replace("\r\n", ' ', $text);
    $text = str_replace("\n", ' ', $text);
    $text = str_replace("\r", ' ', $text);

    return $text;
}

/**
 * Add export button to admin bar (optional quick access)
 */
add_action('admin_bar_menu', 'cae_admin_bar_export_link', 999);

function cae_admin_bar_export_link($wp_admin_bar) {
    if (!current_user_can('manage_options')) {
        return;
    }

    $args = [
        'id' => 'cae-export',
        'title' => '<span class="ab-icon dashicons dashicons-download"></span> ' . __('Export Ads', 'classified-ads-export'),
        'href' => admin_url('admin.php?page=export-classified-ads'),
    ];

    $wp_admin_bar->add_node($args);
}
