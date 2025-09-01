/**
 * College ERP System - Custom JavaScript
 * Version: 1.0.0
 */

(function($) {
    'use strict';
    
    // Global app object
    window.CollegeERP = {
        config: {
            baseUrl: window.APP?.baseUrl || '',
            csrfToken: window.APP?.csrfToken || '',
            user: window.APP?.user || null,
            debug: window.APP?.debug || false
        },
        
        // Utility functions
        utils: {
            // Show notification
            notify: function(message, type = 'info', duration = 5000) {
                const alertClass = {
                    'success': 'alert-success',
                    'error': 'alert-danger',
                    'warning': 'alert-warning',
                    'info': 'alert-info'
                };
                
                const icon = {
                    'success': 'fa-check-circle',
                    'error': 'fa-exclamation-circle',
                    'warning': 'fa-exclamation-triangle',
                    'info': 'fa-info-circle'
                };
                
                const alert = $(`
                    <div class="alert ${alertClass[type]} alert-dismissible fade show position-fixed" 
                         style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;" role="alert">
                        <i class="fas ${icon[type]} me-2"></i>
                        ${message}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                `);
                
                $('body').append(alert);
                
                setTimeout(function() {
                    alert.fadeOut(function() {
                        $(this).remove();
                    });
                }, duration);
            },
            
            // Confirm dialog
            confirm: function(message, callback) {
                if (window.confirm(message)) {
                    callback();
                }
            },
            
            // Loading state
            loading: function(element, state = true) {
                if (state) {
                    element.prop('disabled', true).addClass('loading');
                    const originalText = element.html();
                    element.data('original-text', originalText);
                    element.html('<i class="fas fa-spinner fa-spin me-2"></i>Loading...');
                } else {
                    element.prop('disabled', false).removeClass('loading');
                    element.html(element.data('original-text') || 'Submit');
                }
            },
            
            // Format currency
            formatCurrency: function(amount) {
                return '₹' + parseFloat(amount).toLocaleString('en-IN', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            },
            
            // Format date
            formatDate: function(date, format = 'DD/MM/YYYY') {
                return moment(date).format(format);
            },
            
            // Debounce function
            debounce: function(func, wait, immediate) {
                let timeout;
                return function executedFunction() {
                    const context = this;
                    const args = arguments;
                    const later = function() {
                        timeout = null;
                        if (!immediate) func.apply(context, args);
                    };
                    const callNow = immediate && !timeout;
                    clearTimeout(timeout);
                    timeout = setTimeout(later, wait);
                    if (callNow) func.apply(context, args);
                };
            },
            
            // Generate random color
            randomColor: function() {
                const colors = [
                    '#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4', '#FFEAA7',
                    '#DDA0DD', '#98D8C8', '#F7DC6F', '#BB8FCE', '#85C1E9'
                ];
                return colors[Math.floor(Math.random() * colors.length)];
            },
            
            // Copy to clipboard
            copyToClipboard: function(text) {
                navigator.clipboard.writeText(text).then(function() {
                    CollegeERP.utils.notify('Copied to clipboard', 'success', 2000);
                }).catch(function() {
                    CollegeERP.utils.notify('Failed to copy', 'error', 2000);
                });
            },
            
            // Validate form
            validateForm: function(form) {
                let isValid = true;
                
                form.find('[required]').each(function() {
                    const field = $(this);
                    const value = field.val().trim();
                    
                    if (!value) {
                        field.addClass('is-invalid');
                        isValid = false;
                    } else {
                        field.removeClass('is-invalid');
                    }
                });
                
                return isValid;
            }
        },
        
        // AJAX helpers
        ajax: {
            get: function(url, data = {}) {
                return $.get(url, data);
            },
            
            post: function(url, data = {}) {
                data._token = CollegeERP.config.csrfToken;
                return $.post(url, data);
            },
            
            put: function(url, data = {}) {
                data._token = CollegeERP.config.csrfToken;
                data._method = 'PUT';
                return $.post(url, data);
            },
            
            delete: function(url, data = {}) {
                data._token = CollegeERP.config.csrfToken;
                data._method = 'DELETE';
                return $.post(url, data);
            }
        },
        
        // UI components
        ui: {
            // Initialize DataTables
            initDataTable: function(selector, options = {}) {
                const defaultOptions = {
                    responsive: true,
                    pageLength: 25,
                    order: [[0, 'desc']],
                    language: {
                        search: "Search:",
                        lengthMenu: "Show _MENU_ entries",
                        info: "Showing _START_ to _END_ of _TOTAL_ entries",
                        paginate: {
                            first: "First",
                            last: "Last",
                            next: "Next",
                            previous: "Previous"
                        },
                        emptyTable: "No data available",
                        zeroRecords: "No matching records found"
                    },
                    dom: '<"row"<"col-sm-6"l><"col-sm-6"f>>rtip'
                };
                
                return $(selector).DataTable($.extend({}, defaultOptions, options));
            },
            
            // Initialize charts
            initChart: function(canvas, config) {
                return new Chart(canvas, config);
            },
            
            // Initialize select2
            initSelect2: function(selector, options = {}) {
                const defaultOptions = {
                    theme: 'bootstrap-5',
                    placeholder: 'Select an option',
                    allowClear: true
                };
                
                return $(selector).select2($.extend({}, defaultOptions, options));
            },
            
            // Initialize date picker
            initDatePicker: function(selector, options = {}) {
                const defaultOptions = {
                    format: 'dd/mm/yyyy',
                    autoclose: true,
                    todayHighlight: true
                };
                
                return $(selector).datepicker($.extend({}, defaultOptions, options));
            },
            
            // Initialize file upload
            initFileUpload: function(selector, options = {}) {
                const defaultOptions = {
                    url: '/upload',
                    acceptedFiles: '.jpg,.jpeg,.png,.pdf,.doc,.docx',
                    maxFilesize: 10, // MB
                    addRemoveLinks: true,
                    dictDefaultMessage: 'Drop files here or click to upload'
                };
                
                return new Dropzone(selector, $.extend({}, defaultOptions, options));
            }
        },
        
        // Form handling
        forms: {
            // Submit form via AJAX
            submitAjax: function(form, options = {}) {
                const formElement = $(form);
                const submitBtn = formElement.find('[type="submit"]');
                
                formElement.on('submit', function(e) {
                    e.preventDefault();
                    
                    if (!CollegeERP.utils.validateForm(formElement)) {
                        CollegeERP.utils.notify('Please fill all required fields', 'error');
                        return;
                    }
                    
                    CollegeERP.utils.loading(submitBtn, true);
                    
                    const formData = new FormData(this);
                    
                    $.ajax({
                        url: formElement.attr('action') || window.location.href,
                        method: formElement.attr('method') || 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            CollegeERP.utils.loading(submitBtn, false);
                            
                            if (response.success) {
                                CollegeERP.utils.notify(response.message || 'Success', 'success');
                                
                                if (options.onSuccess) {
                                    options.onSuccess(response);
                                } else if (response.redirect) {
                                    window.location.href = response.redirect;
                                } else {
                                    formElement[0].reset();
                                }
                            } else {
                                CollegeERP.utils.notify(response.message || 'An error occurred', 'error');
                                if (options.onError) options.onError(response);
                            }
                        },
                        error: function(xhr) {
                            CollegeERP.utils.loading(submitBtn, false);
                            
                            const response = xhr.responseJSON;
                            
                            if (response && response.errors) {
                                CollegeERP.forms.showValidationErrors(formElement, response.errors);
                            } else {
                                CollegeERP.utils.notify(response?.message || 'An error occurred', 'error');
                            }
                            
                            if (options.onError) options.onError(response);
                        }
                    });
                });
            },
            
            // Show validation errors
            showValidationErrors: function(form, errors) {
                form.find('.is-invalid').removeClass('is-invalid');
                form.find('.invalid-feedback').remove();
                
                $.each(errors, function(field, messages) {
                    const input = form.find(`[name="${field}"]`);
                    input.addClass('is-invalid');
                    
                    const errorHtml = `<div class="invalid-feedback d-block">${messages[0]}</div>`;
                    
                    if (input.closest('.input-group').length) {
                        input.closest('.input-group').after(errorHtml);
                    } else {
                        input.after(errorHtml);
                    }
                });
            },
            
            // Clear validation errors
            clearValidationErrors: function(form) {
                form.find('.is-invalid').removeClass('is-invalid');
                form.find('.invalid-feedback').remove();
            }
        },
        
        // Student specific functions
        student: {
            // Mark attendance
            markAttendance: function(studentId, status, date = null) {
                return CollegeERP.ajax.post('/api/attendance/mark', {
                    student_id: studentId,
                    status: status,
                    date: date || moment().format('YYYY-MM-DD')
                });
            },
            
            // Get attendance report
            getAttendanceReport: function(studentId, startDate, endDate) {
                return CollegeERP.ajax.get('/api/students/' + studentId + '/attendance', {
                    start_date: startDate,
                    end_date: endDate
                });
            }
        },
        
        // Faculty specific functions
        faculty: {
            // Get class students
            getClassStudents: function(classId) {
                return CollegeERP.ajax.get('/api/classes/' + classId + '/students');
            },
            
            // Submit marks
            submitMarks: function(examId, marks) {
                return CollegeERP.ajax.post('/api/exams/' + examId + '/marks', {
                    marks: marks
                });
            }
        },
        
        // Real-time features
        realtime: {
            // Initialize WebSocket connection
            init: function() {
                if (typeof io !== 'undefined') {
                    const socket = io(CollegeERP.config.baseUrl);
                    
                    socket.on('notification', function(data) {
                        CollegeERP.utils.notify(data.message, data.type);
                        CollegeERP.realtime.updateNotificationBadge();
                    });
                    
                    socket.on('attendance_update', function(data) {
                        CollegeERP.realtime.handleAttendanceUpdate(data);
                    });
                    
                    return socket;
                }
                
                return null;
            },
            
            // Update notification badge
            updateNotificationBadge: function() {
                CollegeERP.ajax.get('/api/notifications/unread-count').done(function(response) {
                    const badge = $('.notification-badge');
                    if (response.count > 0) {
                        badge.text(response.count).show();
                    } else {
                        badge.hide();
                    }
                });
            },
            
            // Handle attendance update
            handleAttendanceUpdate: function(data) {
                // Update attendance displays in real-time
                $(`.attendance-status[data-student-id="${data.student_id}"]`).text(data.status);
            }
        },
        
        // Initialize application
        init: function() {
            this.setupGlobalEventHandlers();
            this.initializeComponents();
            this.realtime.init();
        },
        
        setupGlobalEventHandlers: function() {
            // CSRF token setup
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': this.config.csrfToken
                }
            });
            
            // Global AJAX error handler
            $(document).ajaxError(function(event, xhr, settings) {
                if (xhr.status === 401) {
                    window.location.href = '/auth/login';
                } else if (xhr.status === 403) {
                    CollegeERP.utils.notify('Access denied', 'error');
                } else if (xhr.status === 419) {
                    CollegeERP.utils.notify('Page expired. Please refresh and try again.', 'error');
                    setTimeout(function() {
                        window.location.reload();
                    }, 2000);
                } else if (xhr.status === 429) {
                    CollegeERP.utils.notify('Too many requests. Please slow down.', 'warning');
                } else if (xhr.status >= 500) {
                    CollegeERP.utils.notify('Server error. Please try again later.', 'error');
                }
            });
            
            // Sidebar toggle
            $(document).on('click', '#sidebarToggle', function() {
                $('.sidebar').toggleClass('show');
            });
            
            // Delete confirmation
            $(document).on('click', '.btn-delete', function(e) {
                e.preventDefault();
                const form = $(this).closest('form');
                const message = $(this).data('confirm') || 'Are you sure you want to delete this item?';
                
                CollegeERP.utils.confirm(message, function() {
                    form.submit();
                });
            });
            
            // Auto-hide alerts
            setTimeout(function() {
                $('.alert:not(.alert-permanent)').fadeOut();
            }, 5000);
            
            // Form validation on input
            $(document).on('input', '.form-control', function() {
                const field = $(this);
                if (field.hasClass('is-invalid') && field.val().trim()) {
                    field.removeClass('is-invalid');
                    field.siblings('.invalid-feedback').remove();
                }
            });
            
            // Copy to clipboard
            $(document).on('click', '.btn-copy', function() {
                const text = $(this).data('copy') || $(this).closest('.input-group').find('input').val();
                CollegeERP.utils.copyToClipboard(text);
            });
            
            // Toggle password visibility
            $(document).on('click', '.btn-toggle-password', function() {
                const target = $($(this).data('target'));
                const icon = $(this).find('i');
                
                if (target.attr('type') === 'password') {
                    target.attr('type', 'text');
                    icon.removeClass('fa-eye').addClass('fa-eye-slash');
                } else {
                    target.attr('type', 'password');
                    icon.removeClass('fa-eye-slash').addClass('fa-eye');
                }
            });
            
            // File upload preview
            $(document).on('change', '.file-upload-preview', function() {
                const file = this.files[0];
                const preview = $($(this).data('preview'));
                
                if (file && file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        preview.attr('src', e.target.result).show();
                    };
                    reader.readAsDataURL(file);
                }
            });
        },
        
        initializeComponents: function() {
            // Initialize tooltips
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
            
            // Initialize popovers
            const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
            popoverTriggerList.map(function(popoverTriggerEl) {
                return new bootstrap.Popover(popoverTriggerEl);
            });
            
            // Initialize DataTables
            if ($.fn.DataTable) {
                $('.datatable').each(function() {
                    const table = $(this);
                    const options = table.data('options') || {};
                    CollegeERP.ui.initDataTable(table, options);
                });
            }
            
            // Initialize Select2
            if ($.fn.select2) {
                $('.select2').each(function() {
                    const select = $(this);
                    const options = select.data('options') || {};
                    CollegeERP.ui.initSelect2(select, options);
                });
            }
            
            // Initialize date pickers
            if ($.fn.datepicker) {
                $('.datepicker').each(function() {
                    const input = $(this);
                    const options = input.data('options') || {};
                    CollegeERP.ui.initDatePicker(input, options);
                });
            }
            
            // Initialize drag and drop upload areas
            $('.file-upload-area').on('dragover', function(e) {
                e.preventDefault();
                $(this).addClass('dragover');
            }).on('dragleave', function(e) {
                e.preventDefault();
                $(this).removeClass('dragover');
            }).on('drop', function(e) {
                e.preventDefault();
                $(this).removeClass('dragover');
                
                const files = e.originalEvent.dataTransfer.files;
                const input = $(this).find('input[type="file"]');
                input[0].files = files;
                input.trigger('change');
            });
        }
    };
    
    // Initialize when document is ready
    $(document).ready(function() {
        CollegeERP.init();
    });
    
    // Expose to global scope
    window.App = CollegeERP; // Alias for easier access
    
})(jQuery);

// Additional utility functions

// Format numbers with Indian numbering system
function formatIndianNumber(num) {
    const x = num.toString();
    const lastThree = x.substring(x.length - 3);
    const otherNumbers = x.substring(0, x.length - 3);
    
    if (otherNumbers !== '') {
        return otherNumbers.replace(/\B(?=(\d{2})+(?!\d))/g, ",") + "," + lastThree;
    } else {
        return lastThree;
    }
}

// Get academic year from date
function getAcademicYear(date = null) {
    const currentDate = date ? new Date(date) : new Date();
    const year = currentDate.getFullYear();
    const month = currentDate.getMonth() + 1; // JavaScript months are 0-indexed
    
    if (month >= 7) {
        return year + '-' + (year + 1);
    } else {
        return (year - 1) + '-' + year;
    }
}

// Get semester from date
function getSemester(date = null) {
    const currentDate = date ? new Date(date) : new Date();
    const month = currentDate.getMonth() + 1;
    
    // July to December = Semester 1, January to June = Semester 2
    return month >= 7 ? 1 : 2;
}

// Generate avatar from name
function generateAvatar(name, size = 40) {
    const initials = name.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 2);
    const colors = ['#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4', '#FFEAA7', '#DDA0DD'];
    const color = colors[name.charCodeAt(0) % colors.length];
    
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = color;
    ctx.fillRect(0, 0, size, size);
    
    ctx.fillStyle = '#fff';
    ctx.font = `${size * 0.4}px Arial`;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(initials, size / 2, size / 2);
    
    return canvas.toDataURL();
}

// Time ago function
function timeAgo(date) {
    const now = new Date();
    const past = new Date(date);
    const diffInSeconds = Math.floor((now - past) / 1000);
    
    if (diffInSeconds < 60) return 'just now';
    if (diffInSeconds < 3600) return Math.floor(diffInSeconds / 60) + ' minutes ago';
    if (diffInSeconds < 86400) return Math.floor(diffInSeconds / 3600) + ' hours ago';
    if (diffInSeconds < 2592000) return Math.floor(diffInSeconds / 86400) + ' days ago';
    if (diffInSeconds < 31536000) return Math.floor(diffInSeconds / 2592000) + ' months ago';
    
    return Math.floor(diffInSeconds / 31536000) + ' years ago';
}

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl+/ or Cmd+/ for search
    if ((e.ctrlKey || e.metaKey) && e.key === '/') {
        e.preventDefault();
        const searchInput = document.querySelector('.dataTables_filter input, .search-input');
        if (searchInput) {
            searchInput.focus();
        }
    }
    
    // Escape to close modals
    if (e.key === 'Escape') {
        const openModal = document.querySelector('.modal.show');
        if (openModal) {
            bootstrap.Modal.getInstance(openModal).hide();
        }
    }
});

// Service Worker registration for PWA
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function() {
        navigator.serviceWorker.register('/sw.js').then(function(registration) {
            console.log('ServiceWorker registration successful');
        }).catch(function(error) {
            console.log('ServiceWorker registration failed');
        });
    });
}

// Performance monitoring
if (window.performance) {
    window.addEventListener('load', function() {
        setTimeout(function() {
            const perfData = window.performance.timing;
            const pageLoadTime = perfData.loadEventEnd - perfData.navigationStart;
            
            if (pageLoadTime > 3000) { // Log slow page loads
                console.warn('Slow page load detected:', pageLoadTime + 'ms');
            }
        }, 0);
    });
}