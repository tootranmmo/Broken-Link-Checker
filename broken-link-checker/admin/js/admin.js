/**
 * Admin JavaScript for Broken Link Checker
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        // Select all checkbox
        $('#blc-select-all').on('change', function() {
            $('.blc-link-checkbox').prop('checked', $(this).prop('checked'));
        });

        // Check individual checkboxes
        $('.blc-link-checkbox').on('change', function() {
            var allChecked = $('.blc-link-checkbox:checked').length === $('.blc-link-checkbox').length;
            $('#blc-select-all').prop('checked', allChecked);
        });

        // Bulk actions
        $('#blc-apply-bulk').on('click', function() {
            var action = $('#blc-bulk-action').val();
            var linkIds = [];

            $('.blc-link-checkbox:checked').each(function() {
                linkIds.push($(this).val());
            });

            if (!action) {
                alert('Please select an action.');
                return;
            }

            if (linkIds.length === 0) {
                alert('Please select at least one link.');
                return;
            }

            if (action === 'delete' && !confirm('Are you sure you want to delete the selected links?')) {
                return;
            }

            var button = $(this);
            button.prop('disabled', true).text('Processing...');

            $.ajax({
                url: blcAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'blc_bulk_action',
                    nonce: blcAdmin.nonce,
                    bulk_action: action,
                    link_ids: linkIds
                },
                success: function(response) {
                    if (response.success) {
                        alert(response.data.message);
                        location.reload();
                    } else {
                        alert('Error: ' + response.data.message);
                    }
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                },
                complete: function() {
                    button.prop('disabled', false).text('Apply');
                }
            });
        });

        // Check link
        $('.blc-check-link').on('click', function() {
            var linkId = $(this).data('link-id');
            var button = $(this);
            var row = button.closest('tr');

            button.prop('disabled', true).addClass('loading').text(blcAdmin.strings.checking);

            $.ajax({
                url: blcAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'blc_check_link',
                    nonce: blcAdmin.nonce,
                    link_id: linkId
                },
                success: function(response) {
                    if (response.success) {
                        // Update the status in the UI
                        var link = response.data.link;
                        var statusCell = row.find('.blc-status-column');
                        var statusClass = link.broken ? 'blc-status-broken' : 'blc-status-ok';
                        var statusText = link.broken ? 'Broken (' + link.http_code + ')' : 'OK (' + link.http_code + ')';

                        statusCell.html('<span class="blc-status ' + statusClass + '">' + statusText + '</span>');

                        alert('Link checked: ' + statusText);
                    } else {
                        alert('Error: ' + response.data.message);
                    }
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                },
                complete: function() {
                    button.prop('disabled', false).removeClass('loading').text(blcAdmin.strings.check_now);
                }
            });
        });

        // Edit link modal
        var editModal = $('#blc-edit-modal');
        var editLinkId = $('#blc-edit-link-id');
        var newUrlInput = $('#blc-new-url');

        $('.blc-edit-link').on('click', function() {
            var linkId = $(this).data('link-id');
            var currentUrl = $(this).closest('tr').find('.blc-url').text().trim();

            editLinkId.val(linkId);
            newUrlInput.val(currentUrl);
            editModal.show();
        });

        $('.blc-modal-close, #blc-cancel-edit').on('click', function() {
            editModal.hide();
        });

        $(window).on('click', function(e) {
            if ($(e.target).is('#blc-edit-modal')) {
                editModal.hide();
            }
        });

        $('#blc-save-link').on('click', function() {
            var linkId = editLinkId.val();
            var newUrl = newUrlInput.val().trim();

            if (!newUrl) {
                alert('Please enter a valid URL.');
                return;
            }

            var button = $(this);
            button.prop('disabled', true).text('Saving...');

            $.ajax({
                url: blcAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'blc_edit_link',
                    nonce: blcAdmin.nonce,
                    link_id: linkId,
                    new_url: newUrl
                },
                success: function(response) {
                    if (response.success) {
                        alert(response.data.message);
                        location.reload();
                    } else {
                        alert('Error: ' + response.data.message);
                    }
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                },
                complete: function() {
                    button.prop('disabled', false).text('Save');
                    editModal.hide();
                }
            });
        });

        // Unlink
        $('.blc-unlink').on('click', function() {
            if (!confirm(blcAdmin.strings.confirm_unlink)) {
                return;
            }

            var linkId = $(this).data('link-id');
            var button = $(this);

            button.prop('disabled', true).text('Unlinking...');

            $.ajax({
                url: blcAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'blc_unlink',
                    nonce: blcAdmin.nonce,
                    link_id: linkId
                },
                success: function(response) {
                    if (response.success) {
                        alert(response.data.message);
                        location.reload();
                    } else {
                        alert('Error: ' + response.data.message);
                    }
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                },
                complete: function() {
                    button.prop('disabled', false).text('Unlink');
                }
            });
        });

        // Dismiss link
        $('.blc-dismiss').on('click', function() {
            var linkId = $(this).data('link-id');
            var button = $(this);
            var row = button.closest('tr');

            button.prop('disabled', true).text('Dismissing...');

            $.ajax({
                url: blcAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'blc_dismiss',
                    nonce: blcAdmin.nonce,
                    link_id: linkId
                },
                success: function(response) {
                    if (response.success) {
                        row.fadeOut(function() {
                            $(this).remove();
                        });
                    } else {
                        alert('Error: ' + response.data.message);
                    }
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                },
                complete: function() {
                    button.prop('disabled', false).text('Dismiss');
                }
            });
        });

        // Undismiss link
        $('.blc-undismiss').on('click', function() {
            var linkId = $(this).data('link-id');
            var button = $(this);
            var row = button.closest('tr');

            button.prop('disabled', true).text('Restoring...');

            $.ajax({
                url: blcAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'blc_undismiss',
                    nonce: blcAdmin.nonce,
                    link_id: linkId
                },
                success: function(response) {
                    if (response.success) {
                        row.fadeOut(function() {
                            $(this).remove();
                        });
                    } else {
                        alert('Error: ' + response.data.message);
                    }
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                },
                complete: function() {
                    button.prop('disabled', false).text('Restore');
                }
            });
        });
    });

})(jQuery);
