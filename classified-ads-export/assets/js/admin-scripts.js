/**
 * Admin Scripts for Classified Ads Export System
 */

(function($) {
    'use strict';

    $(document).ready(function() {

        /**
         * Approve Ad Functionality
         */
        $('.approve-ad').on('click', function(e) {
            e.preventDefault();

            var $button = $(this);
            var postId = $button.data('id');
            var $row = $button.closest('tr');

            // Confirm approval
            if (!confirm('Are you sure you want to approve this ad?')) {
                return;
            }

            // Disable button
            $button.prop('disabled', true).text('Approving...');

            $.ajax({
                url: caeAdmin.ajaxurl,
                type: 'POST',
                data: {
                    action: 'cae_approve_classified_ad',
                    post_id: postId,
                    nonce: caeAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        // Show success notification
                        showNotification('Ad approved successfully!', 'success');

                        // Remove row with animation
                        $row.fadeOut(400, function() {
                            $(this).remove();

                            // Check if table is now empty
                            if ($('.wp-list-table tbody tr').length === 0) {
                                location.reload();
                            }
                        });
                    } else {
                        showNotification(response.data.message || 'Error approving ad', 'error');
                        $button.prop('disabled', false).text('Approve');
                    }
                },
                error: function() {
                    showNotification('An error occurred. Please try again.', 'error');
                    $button.prop('disabled', false).text('Approve');
                }
            });
        });

        /**
         * Preview Ad Functionality
         */
        $('.preview-ad').on('click', function(e) {
            e.preventDefault();

            var postId = $(this).data('id');

            $.ajax({
                url: caeAdmin.ajaxurl,
                type: 'POST',
                data: {
                    action: 'cae_preview_ad',
                    post_id: postId,
                    nonce: caeAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        $('#ad-preview-body').html(response.data.html);
                        $('#ad-preview-modal').fadeIn(200);
                    } else {
                        alert(response.data.message || 'Error loading preview');
                    }
                },
                error: function() {
                    alert('An error occurred while loading the preview.');
                }
            });
        });

        /**
         * Close Preview Modal
         */
        $('.ad-preview-close, .ad-preview-overlay').on('click', function() {
            $('#ad-preview-modal').fadeOut(200);
        });

        /**
         * Auto-calculate end date based on start date and weeks
         */
        $('#ad_start_date, #ad_weeks_purchased').on('change', function() {
            var startDate = $('#ad_start_date').val();
            var weeks = parseInt($('#ad_weeks_purchased').val()) || 1;

            if (startDate) {
                var date = new Date(startDate);
                date.setDate(date.getDate() + (weeks * 7));

                var year = date.getFullYear();
                var month = String(date.getMonth() + 1).padStart(2, '0');
                var day = String(date.getDate()).padStart(2, '0');

                $('#ad_end_date').val(year + '-' + month + '-' + day);

                // Update cost
                updateAdCost();
            }
        });

        /**
         * Update cost calculation in meta box
         */
        function updateAdCost() {
            var weeks = parseInt($('#ad_weeks_purchased').val()) || 1;
            var cost = weeks * 20;

            if ($('input[name="ad_bold"]').is(':checked')) {
                cost += 2;
            }
            if ($('input[name="ad_border"]').is(':checked')) {
                cost += 3;
            }
            if ($('input[name="ad_highlight"]').is(':checked')) {
                cost += 5;
            }

            $('#ad_total_cost').val('$' + cost.toFixed(2));
        }

        // Update cost on checkbox change
        $('input[name="ad_bold"], input[name="ad_border"], input[name="ad_highlight"]').on('change', updateAdCost);

        /**
         * Show notification message
         */
        function showNotification(message, type) {
            var $notification = $('<div class="cae-notification ' + type + '">' + message + '</div>');
            $('body').append($notification);

            setTimeout(function() {
                $notification.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 3000);
        }

        /**
         * Export form validation
         */
        $('.export-form').on('submit', function(e) {
            var issueDate = $('#issue_date').val();
            var category = $('#category').val();

            if (!issueDate || !category) {
                e.preventDefault();
                alert('Please fill in all required fields.');
                return false;
            }

            // Show loading state
            $(this).find('.button-primary').prop('disabled', true).html(
                '<span class="dashicons dashicons-update dashicons-spin"></span> Generating Export...'
            );
        });

        /**
         * Keyboard shortcuts
         */
        $(document).on('keydown', function(e) {
            // Escape key closes modal
            if (e.key === 'Escape' || e.keyCode === 27) {
                if ($('#ad-preview-modal').is(':visible')) {
                    $('#ad-preview-modal').fadeOut(200);
                }
            }
        });

    });

})(jQuery);
