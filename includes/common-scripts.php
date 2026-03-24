<script>
// MyMediQ Standard Select2 Configuration
// Ensures all dropdowns are searchable by default

// Standard configuration with searchable enabled
const SELECT2_STANDARD = {
    width: '100%',
    placeholder: function() {
        return $(this).data('placeholder') || 'Search and select...';
    },
    allowClear: true,
    minimumResultsForSearch: 0, // CRITICAL: Always enable search
    language: {
        noResults: function() {
            return "No results found";
        },
        searching: function() {
            return "Searching...";
        }
    }
};

// Common Select2 initialization functions
$(document).ready(function() {
    // Initialize basic Select2 for all select elements with .select2 class
    $('.select2').each(function() {
        if (!$(this).hasClass('select2-hidden-accessible')) {
            $(this).select2(SELECT2_STANDARD);
        }
    });
    
    // Initialize Select2 for department dropdowns
    $('.department-select, .select2-department').each(function() {
        if (!$(this).hasClass('select2-hidden-accessible')) {
            $(this).select2({
                ...SELECT2_STANDARD,
                placeholder: 'Search and select department'
            });
        }
    });
    
    // Initialize Select2 for service dropdowns
    $('.service-select, .select2-service').each(function() {
        if (!$(this).hasClass('select2-hidden-accessible')) {
            $(this).select2({
                ...SELECT2_STANDARD,
                placeholder: 'Search and select service'
            });
        }
    });
    
    // Initialize Select2 for user dropdowns
    $('.select2-user, .select2-users').each(function() {
        if (!$(this).hasClass('select2-hidden-accessible')) {
            $(this).select2({
                ...SELECT2_STANDARD,
                placeholder: 'Search and select user'
            });
        }
    });
    
    // Initialize Select2 for company dropdowns
    $('.select2-company').each(function() {
        if (!$(this).hasClass('select2-hidden-accessible')) {
            $(this).select2({
                ...SELECT2_STANDARD,
                placeholder: 'Search and select company'
            });
        }
    });
});

// Function to initialize Select2 with AJAX for services
function initServiceSelect2(selector, ajaxUrl, placeholder) {
    $(selector).select2({
        ...SELECT2_STANDARD,
        placeholder: placeholder || 'Search and select a service',
        ajax: {
            url: ajaxUrl || '../services/get_services.php',
            dataType: 'json',
            delay: 250,
            minimumInputLength: 0,
            data: function (params) {
                return {
                    q: params.term,
                    page: params.page || 1
                };
            },
            processResults: function (data, params) {
                params.page = params.page || 1;
                return {
                    results: data.results,
                    pagination: {
                        more: data.pagination.more
                    }
                };
            },
            cache: true
        },
        templateResult: function(service) {
            if (service.loading) return service.text;
            
            return $('<div>' +
                '<div><strong>' + service.name + '</strong> <span class="badge badge-primary">' + service.service_code + '</span></div>' +
                '<div><small class="text-muted">' + (service.description || 'No description') + '</small></div>' +
                '</div>');
        },
        templateSelection: function(service) {
            return service.name || service.text;
        }
    });
}

// Function to load services for static Select2 dropdowns
function loadServicesForSelect(selector, ajaxUrl, placeholder) {
    $.ajax({
        url: ajaxUrl || '../services/get_services.php',
        dataType: 'json',
        data: { load_all: 1 },
        success: function(data) {
            var $select = $(selector);
            $select.empty();
            $select.append('<option value="">' + (placeholder || 'Search and select a service') + '</option>');
            
            if (data.results && data.results.length > 0) {
                $.each(data.results, function(index, service) {
                    var optionText = service.name + ' (' + service.service_code + ')';
                    if (service.description) {
                        optionText += ' - ' + service.description.substring(0, 50);
                    }
                    var option = new Option(optionText, service.id, false, false);
                    $select.append(option);
                });
                $select.trigger('change');
            }
        },
        error: function() {
            console.log('Error loading services for ' + selector);
            var $select = $(selector);
            $select.empty();
            $select.append('<option value="">Unable to load services</option>');
        }
    });
}

// Common notification functions
function showSuccess(message) {
    $.notify({
        message: message
    }, {
        type: 'success',
        placement: {
            from: "top",
            align: "right"
        },
        time: 3000,
    });
}

function showError(message) {
    $.notify({
        message: message
    }, {
        type: 'danger',
        placement: {
            from: "top",
            align: "right"
        },
        time: 3000,
    });
}

// Common SweetAlert confirmation
function confirmDelete(title, text, callback) {
    swal({
        title: "Are you sure?",
        text: text || "This action cannot be undone!",
        type: "warning",
        buttons: {
            cancel: {
                text: "Cancel",
                value: null,
                visible: true,
                className: "btn btn-default",
                closeModal: true,
            },
            confirm: {
                text: "Yes, delete it!",
                value: true,
                visible: true,
                className: "btn btn-danger",
                closeModal: true
            }
        }
    }).then((willDelete) => {
        if (willDelete && callback) {
            callback();
        }
    });
}
</script>
