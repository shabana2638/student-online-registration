/**
 * Student Online Application & Registration System
 * Client-Side Validation (JavaScript + jQuery) & Interactive Image Previews
 * File: js/script.js
 */

/* ==========================================================================
   1. Basic Validation Helpers (Vanilla JavaScript)
   ========================================================================== */
var PortalValidator = (function () {
    'use strict';

    var cfg = window.PORTAL_CONFIG || {
        maxPhotoSize: 2 * 1024 * 1024,
        maxCertSize: 3 * 1024 * 1024,
        minAge: 14,
        maxAge: 80,
        allowedExtensions: ['jpg', 'jpeg', 'png'],
        courseDepartmentMap: {},
        allDepartments: []
    };

    function formatBytes(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function isValidEmail(email) {
        var re = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
        return re.test(email) && email.length <= 120;
    }

    function isValidMobile(mobile) {
        return /^\d{10}$/.test(mobile) && !/^0{10}$/.test(mobile);
    }

    function isValidPinCode(pin) {
        return /^\d{6}$/.test(pin);
    }

    function isValidName(value) {
        return /^[A-Za-z\s.'-]+$/.test(value);
    }

    function calculateAge(dateStr) {
        var parts = dateStr.split('-');
        if (parts.length !== 3) return null;
        var y = parseInt(parts[0], 10);
        var m = parseInt(parts[1], 10) - 1;
        var d = parseInt(parts[2], 10);
        var dob = new Date(y, m, d);
        if (dob.getFullYear() !== y || dob.getMonth() !== m || dob.getDate() !== d) {
            return null;
        }
        var today = new Date();
        today.setHours(0, 0, 0, 0);
        if (dob > today) return -1;
        var age = today.getFullYear() - dob.getFullYear();
        var monthDiff = today.getMonth() - dob.getMonth();
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
            age--;
        }
        return age;
    }

    function validateScore(raw, scale) {
        if (raw === '') return 'Percentage / CGPA is required.';
        var num = Number(raw);
        if (Number.isNaN(num)) return 'Percentage / CGPA must be a valid number.';
        if (scale === 'cgpa_10') {
            if (num < 0 || num > 10) return 'CGPA (10-point scale) must be between 0 and 10.';
        } else if (scale === 'cgpa_4') {
            if (num < 0 || num > 4) return 'CGPA (4-point scale) must be between 0 and 4.';
        } else {
            if (num < 0 || num > 100) return 'Percentage must be between 0 and 100.';
        }
        return '';
    }

    function validateImageFile(file, label, maxSize) {
        if (!file) {
            return 'Please upload your ' + label + ' (JPG, JPEG, or PNG).';
        }
        var nameParts = file.name.split('.');
        var ext = nameParts.length > 1 ? nameParts.pop().toLowerCase() : '';
        var allowedExts = cfg.allowedExtensions || ['jpg', 'jpeg', 'png'];
        var allowedMimes = ['image/jpeg', 'image/png'];

        if (allowedExts.indexOf(ext) === -1) {
            return 'Invalid format for ' + label + '. Only JPG, JPEG, and PNG files are allowed.';
        }
        if (file.type && allowedMimes.indexOf(file.type) === -1) {
            return 'The selected file for ' + label + ' is not a valid JPG or PNG image.';
        }
        if (file.size <= 0) {
            return 'The selected ' + label + ' file is empty.';
        }
        if (file.size > maxSize) {
            return label + ' (' + formatBytes(file.size) + ') exceeds the maximum limit of ' + formatBytes(maxSize) + '.';
        }
        return '';
    }

    function validateFieldById(id) {
        var el = document.getElementById(id);
        if (!el) return '';
        var val = (el.value || '').trim();

        switch (id) {
            case 'full_name':
                if (!val) return 'Full Name is required.';
                if (val.length < 3 || val.length > 100) return 'Full Name must be between 3 and 100 characters.';
                if (!isValidName(val)) return 'Full Name may contain only letters, spaces, periods, apostrophes, and hyphens.';
                return '';
            case 'dob':
                if (!val) return 'Date of Birth is required.';
                var age = calculateAge(val);
                if (age === null) return 'Please enter a valid Date of Birth.';
                if (age < 0) return 'Date of Birth cannot be in the future.';
                if (age < cfg.minAge || age > cfg.maxAge) {
                    return 'Applicant age must be between ' + cfg.minAge + ' and ' + cfg.maxAge + ' years.';
                }
                return '';
            case 'email':
                if (!val) return 'Email Address is required.';
                if (!isValidEmail(val)) return 'Please enter a valid email address (e.g., name@example.com).';
                return '';
            case 'mobile':
                if (!val) return 'Mobile Number is required.';
                if (!isValidMobile(val)) return 'Mobile Number must be exactly 10 digits.';
                return '';
            case 'address':
                if (!val) return 'Complete Address is required.';
                if (val.length < 10) return 'Please enter a complete address (at least 10 characters).';
                if (val.length > 300) return 'Address must not exceed 300 characters.';
                return '';
            case 'city':
                if (!val) return 'City is required.';
                if (val.length < 2 || val.length > 80) return 'City name must be between 2 and 80 characters.';
                if (!isValidName(val)) return 'City name may contain only letters, spaces, periods, apostrophes, and hyphens.';
                return '';
            case 'state':
                return val ? '' : 'Please select your State / Union Territory.';
            case 'pin_code':
                if (!val) return 'PIN Code is required.';
                if (!isValidPinCode(val)) return 'PIN Code must be exactly 6 digits.';
                return '';
            case 'qualification':
                return val ? '' : 'Please select your previous qualification.';
            case 'institution':
                if (!val) return 'Institution Name is required.';
                if (val.length < 3 || val.length > 150) return 'Institution Name must be between 3 and 150 characters.';
                return '';
            case 'score':
                var scaleEl = document.getElementById('score_type');
                return validateScore(val, scaleEl ? scaleEl.value : 'percentage');
            case 'course':
                return val ? '' : 'Please select the course you are applying for.';
            case 'department':
                return val ? '' : 'Please select a department.';
            case 'academic_year':
                return val ? '' : 'Please select an academic year.';
            case 'photo':
                var photoFile = el.files && el.files[0] ? el.files[0] : null;
                return validateImageFile(photoFile, 'passport-size photograph', cfg.maxPhotoSize);
            case 'certificate':
                var certFile = el.files && el.files[0] ? el.files[0] : null;
                return validateImageFile(certFile, 'marks card / academic certificate', cfg.maxCertSize);
            case 'declaration':
                return el.checked ? '' : 'You must accept the applicant declaration before submitting.';
            default:
                return '';
        }
    }

    function showToast(message) {
        var toast = document.getElementById('toast');
        if (!toast) return;
        toast.textContent = message;
        toast.classList.add('is-visible');
        window.clearTimeout(toast._timer);
        toast._timer = window.setTimeout(function () {
            toast.classList.remove('is-visible');
        }, 2600);
    }

    return {
        config: cfg,
        formatBytes: formatBytes,
        validateFieldById: validateFieldById,
        validateImageFile: validateImageFile,
        showToast: showToast
    };
})();

/* ==========================================================================
   2. Vanilla JS Listeners (Confirmation Page Print/Copy + Fallback Submit)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
    // Print Registration Details button (works even without jQuery CDN)
    var printBtn = document.getElementById('btn-print');
    if (printBtn) {
        printBtn.addEventListener('click', function () {
            window.print();
        });
    }

    // Copy Registration Number button
    var copyBtn = document.getElementById('btn-copy-reg');
    var regText = document.getElementById('reg-number-text');
    if (copyBtn && regText) {
        copyBtn.addEventListener('click', function () {
            var value = (regText.textContent || '').trim();
            if (!value) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(value).then(function () {
                    copyBtn.textContent = 'Copied!';
                    PortalValidator.showToast('Registration number ' + value + ' copied.');
                    window.setTimeout(function () { copyBtn.textContent = 'Copy'; }, 2000);
                }).catch(function () {
                    fallbackCopy(value);
                });
            } else {
                fallbackCopy(value);
            }
        });
    }

    function fallbackCopy(text) {
        var temp = document.createElement('textarea');
        temp.value = text;
        temp.style.position = 'fixed';
        temp.style.opacity = '0';
        document.body.appendChild(temp);
        temp.select();
        try {
            document.execCommand('copy');
            copyBtn.textContent = 'Copied!';
            PortalValidator.showToast('Registration number copied.');
            window.setTimeout(function () { copyBtn.textContent = 'Copy'; }, 2000);
        } catch (err) {
            PortalValidator.showToast('Select and copy: ' + text);
        }
        document.body.removeChild(temp);
    }

    // Lightbox modal on confirmation page
    var lightbox = document.getElementById('image-lightbox');
    var lightboxImg = document.getElementById('lightbox-image');
    var lightboxCap = document.getElementById('lightbox-caption');
    var lightboxClose = document.getElementById('lightbox-close');

    if (lightbox && lightboxImg) {
        var triggers = document.querySelectorAll('.js-lightbox-trigger');
        triggers.forEach(function (img) {
            img.addEventListener('click', function () {
                lightboxImg.src = img.src;
                lightboxImg.alt = img.alt;
                if (lightboxCap) {
                    lightboxCap.textContent = img.getAttribute('data-caption') || 'Document Preview';
                }
                lightbox.classList.add('is-open');
            });
        });

        function closeLightbox() {
            lightbox.classList.remove('is-open');
            lightboxImg.src = '';
        }

        if (lightboxClose) {
            lightboxClose.addEventListener('click', closeLightbox);
        }
        lightbox.addEventListener('click', function (evt) {
            if (evt.target === lightbox) closeLightbox();
        });
        document.addEventListener('keydown', function (evt) {
            if (evt.key === 'Escape' && lightbox.classList.contains('is-open')) {
                closeLightbox();
            }
        });
    }

    // Vanilla JS fallback validation if jQuery failed to load (e.g., offline)
    if (typeof window.jQuery === 'undefined') {
        var fallbackForm = document.getElementById('registration-form');
        if (fallbackForm) {
            fallbackForm.addEventListener('submit', function (evt) {
                var ids = [
                    'full_name', 'dob', 'email', 'mobile', 'address', 'city',
                    'state', 'pin_code', 'qualification', 'institution',
                    'score', 'course', 'department', 'academic_year',
                    'photo', 'certificate', 'declaration'
                ];
                var firstError = null;
                var genderChecked = fallbackForm.querySelector('input[name="gender"]:checked');
                if (!genderChecked) {
                    var gErr = document.getElementById('error-gender');
                    if (gErr) {
                        gErr.textContent = 'Please select your gender.';
                        gErr.classList.add('is-visible');
                    }
                    firstError = gErr;
                }
                ids.forEach(function (id) {
                    var msg = PortalValidator.validateFieldById(id);
                    var errEl = document.getElementById('error-' + id);
                    if (errEl) {
                        errEl.textContent = msg;
                        errEl.classList.toggle('is-visible', !!msg);
                    }
                    if (msg && !firstError) {
                        firstError = document.getElementById(id);
                    }
                });
                if (firstError) {
                    evt.preventDefault();
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        }
    }
});

/* ==========================================================================
   3. Interactive Validation, Previews & UX (jQuery)
   ========================================================================== */
if (typeof window.jQuery !== 'undefined') {
    (function ($) {
        'use strict';

        $(function () {
            var $form = $('#registration-form');
            if (!$form.length) return;

            var cfg = PortalValidator.config;
            var fieldOrder = [
                'full_name', 'dob', 'gender', 'email', 'mobile',
                'address', 'city', 'state', 'pin_code',
                'qualification', 'score', 'institution', 'course',
                'department', 'academic_year', 'photo', 'certificate',
                'declaration'
            ];

            var sectionFields = {
                personal: ['full_name', 'dob', 'gender'],
                contact:  ['email', 'mobile', 'address', 'city', 'state', 'pin_code'],
                academic: ['qualification', 'score', 'institution', 'course', 'department', 'academic_year'],
                uploads:  ['photo', 'certificate']
            };

            // Display or clear error UI for a single field
            function setFieldState(fieldId, errorMsg, markValid) {
                var $err = $('#error-' + fieldId);
                if (fieldId === 'gender') {
                    var $group = $('.radio-group');
                    $group.toggleClass('is-invalid', !!errorMsg);
                } else if (fieldId === 'photo' || fieldId === 'certificate') {
                    var $zone = $('#dropzone-' + fieldId);
                    $zone.toggleClass('is-invalid', !!errorMsg);
                    $zone.toggleClass('is-valid', !errorMsg && !!markValid);
                } else if (fieldId !== 'declaration') {
                    var $input = $('#' + fieldId);
                    $input.toggleClass('is-invalid', !!errorMsg);
                    $input.toggleClass('is-valid', !errorMsg && !!markValid);
                }

                if (errorMsg) {
                    $err.text(errorMsg).addClass('is-visible');
                } else {
                    $err.text('').removeClass('is-visible');
                }
            }

            // Validate gender radio group
            function validateGender() {
                return $('input[name="gender"]:checked').length ? '' : 'Please select a valid gender option.';
            }

            function validateSingleField(fieldId, markValid) {
                var msg = fieldId === 'gender'
                    ? validateGender()
                    : PortalValidator.validateFieldById(fieldId);
                setFieldState(fieldId, msg, markValid !== false);
                updateSectionProgress();
                return msg;
            }

            // Update Section A/B/C/D step progress indicator
            function updateSectionProgress() {
                $.each(sectionFields, function (sectionKey, fields) {
                    var $step = $('.progress-step[data-section="' + sectionKey + '"]');
                    var hasError = false;
                    var allFilled = true;

                    $.each(fields, function (_, fId) {
                        var msg = fId === 'gender' ? validateGender() : PortalValidator.validateFieldById(fId);
                        if ($('#error-' + fId).hasClass('is-visible')) {
                            hasError = true;
                        }
                        if (msg) {
                            allFilled = false;
                        }
                    });

                    $step.toggleClass('is-error', hasError);
                    $step.toggleClass('is-complete', !hasError && allFilled);
                });
            }

            // Address character counter
            function updateAddressCounter() {
                var len = ($('#address').val() || '').length;
                $('#address-count').text(len + ' / 300');
            }
            updateAddressCounter();
            $('#address').on('input', updateAddressCounter);

            // Restrict mobile and PIN inputs to digits only while typing
            $('#mobile, #pin_code').on('input', function () {
                var cleaned = this.value.replace(/\D/g, '');
                if (this.value !== cleaned) {
                    this.value = cleaned;
                }
            });

            // Score scale helper text & dynamic max
            function updateScoreScaleUI() {
                var scale = $('#score_type').val();
                var $score = $('#score');
                var $hint = $('#score-hint span');

                if (scale === 'cgpa_10') {
                    $score.attr({ min: '0', max: '10', placeholder: 'e.g., 8.6' });
                    $hint.text('Enter CGPA between 0 and 10.');
                } else if (scale === 'cgpa_4') {
                    $score.attr({ min: '0', max: '4', placeholder: 'e.g., 3.7' });
                    $hint.text('Enter CGPA between 0 and 4.');
                } else {
                    $score.attr({ min: '0', max: '100', placeholder: 'e.g., 88.5' });
                    $hint.text('Enter percentage between 0 and 100.');
                }

                if (($score.val() || '').trim() !== '') {
                    validateSingleField('score', true);
                }
            }
            updateScoreScaleUI();
            $('#score_type').on('change', updateScoreScaleUI);

            // Group recommended departments when a course is selected
            function populateDepartmentsForCourse(courseVal, preserveValue) {
                var $dept = $('#department');
                var currentVal = preserveValue !== undefined ? preserveValue : ($dept.val() || $dept.attr('data-selected') || '');
                var recommended = (cfg.courseDepartmentMap && cfg.courseDepartmentMap[courseVal]) || [];
                var allDepts = cfg.allDepartments || [];

                $dept.empty().append($('<option>', { value: '', text: '-- Select Department --' }));

                if (recommended.length > 0) {
                    var $recGroup = $('<optgroup>', { label: 'Recommended for selected course' });
                    $.each(recommended, function (_, name) {
                        $recGroup.append($('<option>', { value: name, text: name }));
                    });
                    $dept.append($recGroup);

                    var others = allDepts.filter(function (name) {
                        return recommended.indexOf(name) === -1;
                    });
                    if (others.length > 0) {
                        var $otherGroup = $('<optgroup>', { label: 'Other Departments' });
                        $.each(others, function (_, name) {
                            $otherGroup.append($('<option>', { value: name, text: name }));
                        });
                        $dept.append($otherGroup);
                    }
                    $('#department-hint span').text('Showing recommended departments for your selected course.');
                } else {
                    $.each(allDepts, function (_, name) {
                        $dept.append($('<option>', { value: name, text: name }));
                    });
                    $('#department-hint span').text('Recommended departments appear first when a course is selected.');
                }

                if (currentVal && allDepts.indexOf(currentVal) !== -1) {
                    $dept.val(currentVal);
                }
            }

            if ($('#course').val()) {
                populateDepartmentsForCourse($('#course').val(), $('#department').attr('data-selected') || $('#department').val());
            }
            $('#course').on('change', function () {
                var currentDept = $('#department').val();
                populateDepartmentsForCourse($(this).val(), currentDept);
                validateSingleField('course', true);
            });

            // Highlight selected Gender radio card
            $('input[name="gender"]').on('change', function () {
                $('.radio-card').removeClass('is-selected');
                $(this).closest('.radio-card').addClass('is-selected');
                validateSingleField('gender', true);
            });

            // Real-time interactive validation on blur / change / input
            $('#full_name, #dob, #email, #mobile, #address, #city, #pin_code, #institution, #score')
                .on('blur', function () {
                    validateSingleField(this.id, true);
                })
                .on('input', function () {
                    if ($('#error-' + this.id).hasClass('is-visible')) {
                        validateSingleField(this.id, true);
                    }
                });

            $('#state, #qualification, #department, #academic_year').on('change', function () {
                validateSingleField(this.id, true);
            });

            $('#declaration').on('change', function () {
                validateSingleField('declaration', true);
            });

            // Smooth active state for section progress links
            $('.progress-step').on('click', function () {
                $('.progress-step').removeClass('is-active');
                $(this).addClass('is-active');
            });

            // Image Upload Preview & Validation (FileReader API + Drag & Drop)
            function resetFilePreview(fieldId) {
                var $input = $('#' + fieldId);
                $input.val('');
                $('#preview-img-' + fieldId).attr('src', '');
                $('#preview-meta-' + fieldId).empty();
                $('#preview-' + fieldId).removeClass('is-visible');
                $('#placeholder-' + fieldId).show();
                $('#dropzone-' + fieldId).removeClass('is-valid');
            }

            function handleFileSelection(fieldId) {
                var input = document.getElementById(fieldId);
                var file = input && input.files && input.files[0] ? input.files[0] : null;
                var $input = $(input);
                var maxSize = parseInt($input.attr('data-max-size'), 10) || cfg.maxPhotoSize;
                var label = $input.attr('data-label') || 'image';

                if (!file) {
                    resetFilePreview(fieldId);
                    setFieldState(fieldId, '', false);
                    updateSectionProgress();
                    return;
                }

                var error = PortalValidator.validateImageFile(file, label, maxSize);
                if (error) {
                    resetFilePreview(fieldId);
                    setFieldState(fieldId, error, false);
                    updateSectionProgress();
                    return;
                }

                // Read and preview valid image
                var reader = new FileReader();
                reader.onload = function (evt) {
                    var dataUrl = evt.target.result;
                    var imgCheck = new Image();
                    imgCheck.onload = function () {
                        $('#preview-img-' + fieldId).attr('src', dataUrl);
                        var $meta = $('#preview-meta-' + fieldId).empty();
                        $meta.append($('<strong>').text(file.name));
                        $meta.append($('<span>').text(
                            PortalValidator.formatBytes(file.size) + ' • ' + imgCheck.naturalWidth + ' × ' + imgCheck.naturalHeight + ' px'
                        ));
                        $('#placeholder-' + fieldId).hide();
                        $('#preview-' + fieldId).addClass('is-visible');
                        setFieldState(fieldId, '', true);
                        updateSectionProgress();
                    };
                    imgCheck.onerror = function () {
                        resetFilePreview(fieldId);
                        setFieldState(fieldId, 'The selected file is corrupted or cannot be decoded as an image.', false);
                        updateSectionProgress();
                    };
                    imgCheck.src = dataUrl;
                };
                reader.onerror = function () {
                    resetFilePreview(fieldId);
                    setFieldState(fieldId, 'Could not read the selected file. Please try again.', false);
                    updateSectionProgress();
                };
                reader.readAsDataURL(file);
            }

            $('#photo, #certificate').on('change', function () {
                handleFileSelection(this.id);
            });

            // Change / Remove buttons inside preview card
            $(document).on('click', '.js-change-file', function (evt) {
                evt.preventDefault();
                evt.stopPropagation();
                var target = $(this).attr('data-target');
                var el = document.getElementById(target);
                if (el) el.click();
            });

            $(document).on('click', '.js-remove-file', function (evt) {
                evt.preventDefault();
                evt.stopPropagation();
                var target = $(this).attr('data-target');
                resetFilePreview(target);
                setFieldState(target, 'Please upload your ' + ($('#' + target).attr('data-label') || 'image') + '.', false);
                updateSectionProgress();
            });

            // Drag-and-drop highlight & file drop handling
            $('.upload-dropzone').on('dragover dragenter', function (evt) {
                evt.preventDefault();
                evt.stopPropagation();
                $(this).addClass('is-dragover');
            }).on('dragleave dragend', function (evt) {
                evt.preventDefault();
                evt.stopPropagation();
                $(this).removeClass('is-dragover');
            }).on('drop', function (evt) {
                evt.preventDefault();
                evt.stopPropagation();
                $(this).removeClass('is-dragover');

                var fieldId = $(this).attr('data-input');
                var files = evt.originalEvent.dataTransfer && evt.originalEvent.dataTransfer.files;
                if (files && files.length > 0) {
                    var input = document.getElementById(fieldId);
                    try {
                        var dt = new DataTransfer();
                        dt.items.add(files[0]);
                        input.files = dt.files;
                        handleFileSelection(fieldId);
                    } catch (err) {
                        PortalValidator.showToast('Please click the box to select your file.');
                    }
                }
            });

            // Form Submit Validation
            $form.on('submit', function (evt) {
                var errors = [];
                var firstInvalidId = null;

                $.each(fieldOrder, function (_, fieldId) {
                    var msg = validateSingleField(fieldId, true);
                    if (msg) {
                        errors.push({ id: fieldId, message: msg });
                        if (!firstInvalidId) {
                            firstInvalidId = fieldId;
                        }
                    }
                });

                var $summary = $('#client-error-summary');
                var $list = $('#client-error-list').empty();

                if (errors.length > 0) {
                    evt.preventDefault();
                    $('#client-error-text').text(
                        errors.length === 1
                            ? 'Please fix the following issue before submitting:'
                            : 'Please fix the following ' + errors.length + ' issues before submitting:'
                    );
                    $.each(errors, function (_, item) {
                        $list.append($('<li>').text(item.message));
                    });
                    $summary.addClass('is-visible');
                    $('#server-error-summary').hide();

                    // Scroll smoothly to summary or first invalid field
                    var $target = $summary.length ? $summary : $('#' + firstInvalidId);
                    $('html, body').animate({ scrollTop: Math.max(0, $target.offset().top - 24) }, 320);

                    if (firstInvalidId && firstInvalidId !== 'gender') {
                        var focusEl = document.getElementById(firstInvalidId);
                        if (focusEl && firstInvalidId !== 'photo' && firstInvalidId !== 'certificate') {
                            window.setTimeout(function () { focusEl.focus(); }, 350);
                        }
                    }
                    return false;
                }

                // Disable submit button with loading spinner to prevent double submission
                $summary.removeClass('is-visible');
                var $btn = $('#btn-submit');
                $btn.prop('disabled', true).addClass('is-loading');
                $btn.find('.btn-label').text('Submitting Application...');
                return true;
            });

            // Reset Form Handler (also clears repopulated server-side values)
            $form.on('reset', function (evt) {
                evt.preventDefault();
                $form.find('input[type="text"], input[type="email"], input[type="tel"], input[type="date"], input[type="number"], textarea').val('');
                $form.find('select').not('#score_type, #academic_year').prop('selectedIndex', 0);
                $('#score_type').val('percentage');
                $('#academic_year').val('2026-2027');
                $form.find('input[type="radio"], input[type="checkbox"]').prop('checked', false);
                resetFilePreview('photo');
                resetFilePreview('certificate');
                $('.form-control, .upload-dropzone, .radio-group').removeClass('is-invalid is-valid');
                $('.field-error').text('').removeClass('is-visible');
                $('.radio-card').removeClass('is-selected');
                $('#client-error-summary, #server-error-summary').removeClass('is-visible').hide();
                $('.reupload-note').hide();
                $('.progress-step').removeClass('is-complete is-error');
                populateDepartmentsForCourse('', '');
                updateScoreScaleUI();
                updateAddressCounter();
                PortalValidator.showToast('Form cleared.');
            });

            // Scroll to server-side error summary automatically if present on page load
            if ($('#server-error-summary').length) {
                updateSectionProgress();
                $('html, body').animate({ scrollTop: Math.max(0, $('#server-error-summary').offset().top - 24) }, 300);
            }
        });
    })(window.jQuery);
}
