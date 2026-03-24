/**
 * MyMediQ Standard Select2 Configuration
 * Ensures all Select2 dropdowns are searchable by default
 * Based on production patterns analysis
 */

// Standard Select2 configuration
const SELECT2_DEFAULTS = {
    width: '100%',
    placeholder: function() {
        return $(this).data('placeholder') || 'Select an option';
    },
    allowClear: true,
    minimumResultsForSearch: 0, // CRITICAL: Always enable search
    theme: 'default',
    language: {
        noResults: function() {
            return "No results found";
        },
        searching: function() {
            return "Searching...";
        }
    }
};

// AJAX configuration for large datasets
const SELECT2_AJAX_CONFIG = {
    ...SELECT2_DEFAULTS,
    ajax: {
        dataType: 'json',
        delay: 250,
        cache: true,
        data: function (params) {
            return {
                search: params.term || '',
                page: params.page || 1
            };
        },
        processResults: function (data) {
            return {
                results: data.results || data.items || data,
                pagination: {
                    more: data.more || false
                }
            };
        }
    },
    minimumInputLength: 0 // Allow search from first character
};

// Initialize Standard Select2
function initializeStandardSelect2() {
    // Basic Select2 for all .select2 elements
    $('.select2').each(function() {
        if (!$(this).hasClass('select2-hidden-accessible')) {
            $(this).select2(SELECT2_DEFAULTS);
        }
    });
    
    // Department-specific dropdowns
    $('.department-select, .select2-department').each(function() {
        if (!$(this).hasClass('select2-hidden-accessible')) {
            $(this).select2({
                ...SELECT2_DEFAULTS,
                placeholder: 'Search and select department'
            });
        }
    });
    
    // Service-specific dropdowns
    $('.service-select, .select2-service').each(function() {
        if (!$(this).hasClass('select2-hidden-accessible')) {
            $(this).select2({
                ...SELECT2_DEFAULTS,
                placeholder: 'Search and select service'
            });
        }
    });
    
    // User dropdowns
    $('.select2-user, .select2-users').each(function() {
        if (!$(this).hasClass('select2-hidden-accessible')) {
            $(this).select2({
                ...SELECT2_DEFAULTS,
                placeholder: 'Search and select user'
            });
        }
    });
    
    // Company dropdowns
    $('.select2-company').each(function() {
        if (!$(this).hasClass('select2-hidden-accessible')) {
            $(this).select2({
                ...SELECT2_DEFAULTS,
                placeholder: 'Search and select company'
            });
        }
    });
    
    // Multiple selection dropdowns
    $('.select2-multiple').each(function() {
        if (!$(this).hasClass('select2-hidden-accessible')) {
            $(this).select2({
                ...SELECT2_DEFAULTS,
                placeholder: 'Select multiple options'
            });
        }
    });
    
    // Tags dropdowns
    $('.select2-tags').each(function() {
        if (!$(this).hasClass('select2-hidden-accessible')) {
            $(this).select2({
                ...SELECT2_DEFAULTS,
                tags: true,
                tokenSeparators: [',', ' '],
                placeholder: 'Type tags or select options'
            });
        }
    });
}

// AJAX Select2 for large datasets
function initializeAjaxSelect2(selector, ajaxUrl, options = {}) {
    $(selector).each(function() {
        if (!$(this).hasClass('select2-hidden-accessible')) {
            $(this).select2({
                ...SELECT2_AJAX_CONFIG,
                ajax: {
                    ...SELECT2_AJAX_CONFIG.ajax,
                    url: ajaxUrl,
                    ...options.ajax
                },
                placeholder: options.placeholder || 'Type to search...',
                ...options
            });
        }
    });
}

// Cascading Select2 function
function initializeCascadingSelect2(parentSelector, childSelector, ajaxUrl, options = {}) {
    $(parentSelector).on('change', function() {
        const parentValue = $(this).val();
        const $childSelect = $(childSelector);
        
        // Clear and disable child
        $childSelect.val('').trigger('change');
        $childSelect.prop('disabled', !parentValue);
        
        if (parentValue) {
            // Destroy and reinitialize with AJAX
            $childSelect.select2('destroy');
            $childSelect.select2({
                ...SELECT2_AJAX_CONFIG,
                ajax: {
                    ...SELECT2_AJAX_CONFIG.ajax,
                    url: ajaxUrl,
                    data: function (params) {
                        return {
                            search: params.term || '',
                            parent_id: parentValue,
                            page: params.page || 1
                        };
                    },
                    ...options.ajax
                },
                placeholder: options.placeholder || 'Select option',
                ...options
            });
        } else {
            // Reset to basic Select2 when parent is cleared
            $childSelect.select2('destroy');
            $childSelect.select2({
                ...SELECT2_DEFAULTS,
                placeholder: options.emptyPlaceholder || 'Select parent first'
            });
        }
    });
}

// Modal-compatible Select2
function initializeModalSelect2(modalSelector) {
    $(document).on('shown.bs.modal', modalSelector, function() {
        const $modal = $(this);
        $modal.find('.select2').each(function() {
            if (!$(this).hasClass('select2-hidden-accessible')) {
                $(this).select2({
                    ...SELECT2_DEFAULTS,
                    dropdownParent: $modal
                });
            }
        });
    });
}

// Auto-initialization on document ready
$(document).ready(function() {
    initializeStandardSelect2();
    
    // Initialize modal Select2 for all modals
    initializeModalSelect2('.modal');
    
    // Re-initialize when new content is loaded dynamically
    $(document).on('DOMNodeInserted', function(e) {
        if ($(e.target).find('.select2').length) {
            setTimeout(function() {
                initializeStandardSelect2();
            }, 100);
        }
    });
});

// Export functions for external use
window.MyMediQSelect2 = {
    defaults: SELECT2_DEFAULTS,
    ajaxConfig: SELECT2_AJAX_CONFIG,
    initialize: initializeStandardSelect2,
    initializeAjax: initializeAjaxSelect2,
    initializeCascading: initializeCascadingSelect2,
    initializeModal: initializeModalSelect2
};