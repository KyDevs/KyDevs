<?php
/**
 * Classified Ad Submission Form Template
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Get categories
$categories = get_terms([
    'taxonomy' => 'ad_category',
    'hide_empty' => false
]);
?>

<div class="classified-ad-form-wrapper">
    <form id="classified-ad-form" class="classified-ad-form">
        <div class="form-group">
            <label for="ad_title"><?php _e('Ad Title', 'classified-ads-export'); ?> <span class="required">*</span></label>
            <input type="text" id="ad_title" name="title" required maxlength="100" placeholder="<?php esc_attr_e('Enter a descriptive title', 'classified-ads-export'); ?>">
        </div>

        <div class="form-group">
            <label for="ad_content"><?php _e('Ad Copy', 'classified-ads-export'); ?> <span class="required">*</span></label>
            <textarea id="ad_content" name="content" required rows="6" maxlength="500" placeholder="<?php esc_attr_e('Describe your item or service...', 'classified-ads-export'); ?>"></textarea>
            <span class="char-counter">0/500</span>
        </div>

        <div class="form-group">
            <label for="ad_category"><?php _e('Category', 'classified-ads-export'); ?> <span class="required">*</span></label>
            <select id="ad_category" name="category" required>
                <option value=""><?php _e('Select a category', 'classified-ads-export'); ?></option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo esc_attr($category->slug); ?>">
                        <?php echo esc_html($category->name); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="ad_email"><?php _e('Contact Email', 'classified-ads-export'); ?> <span class="optional"><?php _e('(Optional)', 'classified-ads-export'); ?></span></label>
                <input type="email" id="ad_email" name="email" placeholder="<?php esc_attr_e('your@email.com', 'classified-ads-export'); ?>">
            </div>

            <div class="form-group">
                <label for="ad_website"><?php _e('Website', 'classified-ads-export'); ?> <span class="optional"><?php _e('(Optional)', 'classified-ads-export'); ?></span></label>
                <input type="url" id="ad_website" name="website" placeholder="<?php esc_attr_e('https://yourwebsite.com', 'classified-ads-export'); ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="ad_weeks"><?php _e('Number of Weeks', 'classified-ads-export'); ?> <span class="required">*</span></label>
            <input type="number" id="ad_weeks" name="weeks" value="1" min="1" max="20" required>
            <small><?php _e('$20 per week', 'classified-ads-export'); ?></small>
        </div>

        <div class="form-group formatting-options">
            <label><?php _e('Formatting Options', 'classified-ads-export'); ?></label>

            <div class="checkbox-group">
                <label>
                    <input type="checkbox" name="bold" value="1">
                    <strong><?php _e('Bold Text', 'classified-ads-export'); ?></strong>
                    <span class="price"><?php _e('(+$2)', 'classified-ads-export'); ?></span>
                </label>
            </div>

            <div class="checkbox-group">
                <label>
                    <input type="checkbox" name="border" value="1">
                    <strong><?php _e('Add Border', 'classified-ads-export'); ?></strong>
                    <span class="price"><?php _e('(+$3)', 'classified-ads-export'); ?></span>
                </label>
            </div>

            <div class="checkbox-group">
                <label>
                    <input type="checkbox" name="highlight" value="1" id="highlight_checkbox">
                    <strong><?php _e('Highlight Ad', 'classified-ads-export'); ?></strong>
                    <span class="price"><?php _e('(+$5)', 'classified-ads-export'); ?></span>
                </label>
            </div>

            <div class="highlight-color-group" style="display: none; margin-left: 30px;">
                <label for="highlight_color"><?php _e('Highlight Color:', 'classified-ads-export'); ?></label>
                <select id="highlight_color" name="highlight_color">
                    <option value="yellow"><?php _e('Yellow', 'classified-ads-export'); ?></option>
                    <option value="red"><?php _e('Red', 'classified-ads-export'); ?></option>
                    <option value="green"><?php _e('Green', 'classified-ads-export'); ?></option>
                    <option value="blue"><?php _e('Blue', 'classified-ads-export'); ?></option>
                </select>
            </div>
        </div>

        <div class="form-group cost-summary">
            <h3><?php _e('Total Cost:', 'classified-ads-export'); ?> <span id="total_cost">$20.00</span></h3>
        </div>

        <div class="form-group">
            <button type="submit" class="submit-button"><?php _e('Submit Ad', 'classified-ads-export'); ?></button>
        </div>

        <div id="form-messages"></div>
    </form>
</div>

<style>
.classified-ad-form-wrapper {
    max-width: 700px;
    margin: 0 auto;
    padding: 20px;
}

.classified-ad-form .form-group {
    margin-bottom: 20px;
}

.classified-ad-form label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
}

.classified-ad-form .required {
    color: #d00;
}

.classified-ad-form .optional {
    font-weight: normal;
    color: #666;
}

.classified-ad-form input[type="text"],
.classified-ad-form input[type="email"],
.classified-ad-form input[type="url"],
.classified-ad-form input[type="number"],
.classified-ad-form select,
.classified-ad-form textarea {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.classified-ad-form textarea {
    resize: vertical;
}

.classified-ad-form .char-counter {
    display: block;
    text-align: right;
    font-size: 12px;
    color: #666;
    margin-top: 5px;
}

.classified-ad-form .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.classified-ad-form .checkbox-group {
    margin-bottom: 10px;
}

.classified-ad-form .checkbox-group label {
    display: inline-block;
    font-weight: normal;
}

.classified-ad-form .price {
    color: #0066cc;
}

.classified-ad-form .cost-summary {
    background: #f5f5f5;
    padding: 15px;
    border-radius: 4px;
    text-align: center;
}

.classified-ad-form .cost-summary h3 {
    margin: 0;
    font-size: 24px;
}

.classified-ad-form .cost-summary #total_cost {
    color: #0066cc;
}

.classified-ad-form .submit-button {
    background: #0066cc;
    color: white;
    padding: 15px 30px;
    border: none;
    border-radius: 4px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    width: 100%;
}

.classified-ad-form .submit-button:hover {
    background: #0052a3;
}

#form-messages {
    margin-top: 15px;
    padding: 10px;
    border-radius: 4px;
}

#form-messages.success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

#form-messages.error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

@media (max-width: 600px) {
    .classified-ad-form .form-row {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // Character counter for textarea
    $('#ad_content').on('input', function() {
        var length = $(this).val().length;
        $('.char-counter').text(length + '/500');
    });

    // Show/hide highlight color dropdown
    $('#highlight_checkbox').on('change', function() {
        if ($(this).is(':checked')) {
            $('.highlight-color-group').slideDown();
        } else {
            $('.highlight-color-group').slideUp();
        }
    });

    // Calculate total cost
    function calculateCost() {
        var weeks = parseInt($('#ad_weeks').val()) || 1;
        var cost = weeks * 20;

        if ($('input[name="bold"]').is(':checked')) {
            cost += 2;
        }
        if ($('input[name="border"]').is(':checked')) {
            cost += 3;
        }
        if ($('input[name="highlight"]').is(':checked')) {
            cost += 5;
        }

        $('#total_cost').text('$' + cost.toFixed(2));
    }

    // Update cost on change
    $('#ad_weeks, input[type="checkbox"]').on('change', calculateCost);

    // Form submission
    $('#classified-ad-form').on('submit', function(e) {
        e.preventDefault();

        var formData = {
            action: 'submit_classified_ad',
            nonce: caeFrontend.nonce,
            title: $('#ad_title').val(),
            content: $('#ad_content').val(),
            email: $('#ad_email').val(),
            website: $('#ad_website').val(),
            category: $('#ad_category').val(),
            weeks: $('#ad_weeks').val(),
            bold: $('input[name="bold"]').is(':checked') ? '1' : '0',
            border: $('input[name="border"]').is(':checked') ? '1' : '0',
            highlight: $('input[name="highlight"]').is(':checked') ? '1' : '0',
            highlight_color: $('#highlight_color').val()
        };

        // Disable submit button
        $('.submit-button').prop('disabled', true).text('<?php _e('Submitting...', 'classified-ads-export'); ?>');

        $.ajax({
            url: caeFrontend.ajaxurl,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    $('#form-messages').removeClass('error').addClass('success').html(response.data.message);
                    $('#classified-ad-form')[0].reset();
                    calculateCost();
                } else {
                    $('#form-messages').removeClass('success').addClass('error').html(response.data.message);
                }
            },
            error: function() {
                $('#form-messages').removeClass('success').addClass('error').html('<?php _e('An error occurred. Please try again.', 'classified-ads-export'); ?>');
            },
            complete: function() {
                $('.submit-button').prop('disabled', false).text('<?php _e('Submit Ad', 'classified-ads-export'); ?>');
            }
        });
    });
});
</script>
