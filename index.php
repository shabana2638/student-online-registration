<?php
/**
 * Student Online Application & Registration Form
 * File: index.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
startSecureSession();

// Allow starting a fresh application explicitly
if (isset($_GET['new']) && $_GET['new'] === '1') {
    unset($_SESSION['form_errors'], $_SESSION['form_old'], $_SESSION['flash_notice']);
    header('Location: index.php');
    exit;
}

// Retrieve and clear flashed validation errors / previous input / notices
$errors = $_SESSION['form_errors'] ?? [];
$old    = $_SESSION['form_old'] ?? [];
$notice = $_SESSION['flash_notice'] ?? null;

unset($_SESSION['form_errors'], $_SESSION['form_old'], $_SESSION['flash_notice']);

$csrfToken = getCsrfToken();

// Helper to fetch repopulated value safely
function oldValue(array $old, string $key, string $default = ''): string
{
    return isset($old[$key]) ? e((string)$old[$key]) : e($default);
}

// Helper to print inline server-side error for a specific field
function renderFieldError(array $errors, string $field): string
{
    if (!empty($errors[$field])) {
        return '<div class="field-error is-visible" id="error-' . e($field) . '" role="alert">' . e($errors[$field]) . '</div>';
    }
    return '<div class="field-error" id="error-' . e($field) . '" role="alert"></div>';
}

function invalidClass(array $errors, string $field): string
{
    return !empty($errors[$field]) ? ' is-invalid' : '';
}

$maxDobDate = date('Y-m-d', strtotime('-' . MIN_APPLICANT_AGE . ' years'));
$minDobDate = date('Y-m-d', strtotime('-' . MAX_APPLICANT_AGE . ' years'));
$selectedScoreType = $old['score_type'] ?? 'percentage';
$selectedGender = $old['gender'] ?? '';
$declarationChecked = !empty($old['declaration']);
$hasUploadRepopulateWarning = !empty($errors) && empty($errors['general_post']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Online Registration Form | <?php echo e(PORTAL_NAME); ?></title>
    <meta name="description" content="Official Student Online Application and Registration Portal for <?php echo e(PORTAL_NAME); ?>.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Merriweather:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <!-- Top Utility Bar -->
    <div class="portal-topbar">
        <div class="portal-topbar-inner">
            <div class="topbar-meta">
                <span class="topbar-badge">&#9733; Admissions Open 2026–2027</span>
                <span>Helpline: <?php echo e(PORTAL_PHONE); ?></span>
            </div>
            <div>
                <span>Support: <?php echo e(PORTAL_EMAIL); ?></span>
            </div>
        </div>
    </div>

    <!-- Main Academic Header -->
    <header class="portal-header">
        <div class="portal-header-inner">
            <div class="brand-block">
                <div class="brand-crest">
                    <?php echo renderUniversityCrest(); ?>
                </div>
                <div class="brand-text">
                    <h1><?php echo e(PORTAL_NAME); ?></h1>
                    <p class="brand-subtitle"><?php echo e(PORTAL_TAGLINE); ?></p>
                </div>
            </div>
            <div class="header-session-pill">
                <span class="dot" aria-hidden="true"></span>
                <span>Online Application Active</span>
            </div>
        </div>
    </header>

    <main class="page-container">

        <!-- Section Navigation / Progress Indicator -->
        <nav class="section-progress" aria-label="Application sections">
            <a href="#section-personal" class="progress-step is-active" data-section="personal">
                <span class="step-badge">A</span>
                <span class="step-text">
                    <span class="step-label">Section A</span>
                    <span class="step-title">Personal Info</span>
                </span>
            </a>
            <a href="#section-contact" class="progress-step" data-section="contact">
                <span class="step-badge">B</span>
                <span class="step-text">
                    <span class="step-label">Section B</span>
                    <span class="step-title">Contact Info</span>
                </span>
            </a>
            <a href="#section-academic" class="progress-step" data-section="academic">
                <span class="step-badge">C</span>
                <span class="step-text">
                    <span class="step-label">Section C</span>
                    <span class="step-title">Academic Info</span>
                </span>
            </a>
            <a href="#section-uploads" class="progress-step" data-section="uploads">
                <span class="step-badge">D</span>
                <span class="step-text">
                    <span class="step-label">Section D</span>
                    <span class="step-title">Documents</span>
                </span>
            </a>
        </nav>

        <!-- Flash Notice (e.g., redirected from success.php without submission) -->
        <?php if (!empty($notice)): ?>
            <div class="alert alert-info" role="status">
                <svg class="alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>
                </svg>
                <div class="alert-body">
                    <h2 class="alert-title">Notice</h2>
                    <p><?php echo e($notice); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Server-Side Validation Summary -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" id="server-error-summary" role="alert">
                <svg class="alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/><path d="M15 9l-6 6"/><path d="M9 9l6 6"/>
                </svg>
                <div class="alert-body">
                    <h2 class="alert-title">Submission could not be completed</h2>
                    <p>Please review and fix the following <?php echo count($errors) === 1 ? 'issue' : count($errors) . ' issues'; ?> before submitting again:</p>
                    <ul class="alert-list">
                        <?php foreach ($errors as $msg): ?>
                            <li><?php echo e($msg); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <!-- Client-Side Validation Summary (controlled by JS/jQuery) -->
        <div class="alert alert-error client-error-summary" id="client-error-summary" role="alert" aria-live="polite">
            <svg class="alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
            <div class="alert-body">
                <h2 class="alert-title">Please correct the highlighted fields</h2>
                <p id="client-error-text">Some required information is missing or invalid.</p>
                <ul class="alert-list" id="client-error-list"></ul>
            </div>
        </div>

        <!-- Intro Header Card -->
        <div class="form-intro">
            <div>
                <h2>Student Application &amp; Registration Form</h2>
                <p>Complete all four sections accurately. After submission, your official confirmation slip with registration number will be generated.</p>
            </div>
            <div class="required-note">Fields marked <span class="required-mark">*</span> are required</div>
        </div>

        <!-- Registration Form -->
        <form id="registration-form" action="process.php" method="POST" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="MAX_FILE_SIZE" value="<?php echo (int)MAX_CERT_SIZE; ?>">

            <!-- ==========================================================
                 SECTION A: Personal Information
                 ========================================================== -->
            <section class="form-card" id="section-personal" aria-labelledby="heading-personal">
                <div class="form-card-header">
                    <span class="section-letter" aria-hidden="true">A</span>
                    <div>
                        <h3 id="heading-personal">Personal Information</h3>
                        <p>Enter your legal name and basic personal details exactly as on official academic records.</p>
                    </div>
                </div>
                <div class="form-card-body">
                    <div class="form-grid">
                        <!-- Full Name -->
                        <div class="field-group col-span-2">
                            <label class="field-label" for="full_name">
                                <span>Full Name <span class="required-mark">*</span></span>
                            </label>
                            <input
                                type="text"
                                id="full_name"
                                name="full_name"
                                class="form-control<?php echo invalidClass($errors, 'full_name'); ?>"
                                placeholder="e.g., Aarav Sharma"
                                value="<?php echo oldValue($old, 'full_name'); ?>"
                                maxlength="100"
                                autocomplete="name"
                                required
                                data-section="personal"
                            >
                            <div class="field-hint">
                                <span>Letters, spaces, periods, apostrophes, and hyphens allowed.</span>
                            </div>
                            <?php echo renderFieldError($errors, 'full_name'); ?>
                        </div>

                        <!-- Date of Birth -->
                        <div class="field-group">
                            <label class="field-label" for="dob">
                                <span>Date of Birth <span class="required-mark">*</span></span>
                            </label>
                            <input
                                type="date"
                                id="dob"
                                name="dob"
                                class="form-control<?php echo invalidClass($errors, 'dob'); ?>"
                                value="<?php echo oldValue($old, 'dob'); ?>"
                                min="<?php echo e($minDobDate); ?>"
                                max="<?php echo e($maxDobDate); ?>"
                                required
                                data-section="personal"
                            >
                            <div class="field-hint">
                                <span>Applicant must be between <?php echo MIN_APPLICANT_AGE; ?> and <?php echo MAX_APPLICANT_AGE; ?> years old.</span>
                            </div>
                            <?php echo renderFieldError($errors, 'dob'); ?>
                        </div>

                        <!-- Blood Group (Optional) -->
                        <div class="field-group">
                            <label class="field-label" for="blood_group">
                                <span>Blood Group</span>
                                <span class="optional-tag">Optional</span>
                            </label>
                            <select
                                id="blood_group"
                                name="blood_group"
                                class="form-control<?php echo invalidClass($errors, 'blood_group'); ?>"
                                data-section="personal"
                            >
                                <option value="">-- Select Blood Group --</option>
                                <?php foreach (BLOOD_GROUP_OPTIONS as $bg): ?>
                                    <option value="<?php echo e($bg); ?>" <?php echo (($old['blood_group'] ?? '') === $bg) ? 'selected' : ''; ?>>
                                        <?php echo e($bg); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php echo renderFieldError($errors, 'blood_group'); ?>
                        </div>

                        <!-- Gender -->
                        <div class="field-group col-span-2">
                            <span class="field-label" id="gender-label">
                                <span>Gender <span class="required-mark">*</span></span>
                            </span>
                            <div class="radio-group<?php echo invalidClass($errors, 'gender'); ?>" role="radiogroup" aria-labelledby="gender-label">
                                <?php foreach (GENDER_OPTIONS as $idx => $gOption): ?>
                                    <?php $isChecked = ($selectedGender === $gOption); ?>
                                    <label class="radio-card<?php echo $isChecked ? ' is-selected' : ''; ?>" for="gender_<?php echo $idx; ?>">
                                        <input
                                            type="radio"
                                            id="gender_<?php echo $idx; ?>"
                                            name="gender"
                                            value="<?php echo e($gOption); ?>"
                                            <?php echo $isChecked ? 'checked' : ''; ?>
                                            required
                                            data-section="personal"
                                        >
                                        <span><?php echo e($gOption); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <?php echo renderFieldError($errors, 'gender'); ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ==========================================================
                 SECTION B: Contact Information
                 ========================================================== -->
            <section class="form-card" id="section-contact" aria-labelledby="heading-contact">
                <div class="form-card-header">
                    <span class="section-letter" aria-hidden="true">B</span>
                    <div>
                        <h3 id="heading-contact">Contact Information</h3>
                        <p>Provide a valid email address, mobile number, and complete residential address.</p>
                    </div>
                </div>
                <div class="form-card-body">
                    <div class="form-grid form-grid-3">
                        <!-- Email Address -->
                        <div class="field-group col-span-2">
                            <label class="field-label" for="email">
                                <span>Email Address <span class="required-mark">*</span></span>
                            </label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control<?php echo invalidClass($errors, 'email'); ?>"
                                placeholder="e.g., aarav.sharma@example.com"
                                value="<?php echo oldValue($old, 'email'); ?>"
                                maxlength="120"
                                autocomplete="email"
                                required
                                data-section="contact"
                            >
                            <?php echo renderFieldError($errors, 'email'); ?>
                        </div>

                        <!-- Mobile Number -->
                        <div class="field-group">
                            <label class="field-label" for="mobile">
                                <span>Mobile Number <span class="required-mark">*</span></span>
                            </label>
                            <input
                                type="tel"
                                id="mobile"
                                name="mobile"
                                class="form-control<?php echo invalidClass($errors, 'mobile'); ?>"
                                placeholder="e.g., 9876543210"
                                value="<?php echo oldValue($old, 'mobile'); ?>"
                                maxlength="10"
                                inputmode="numeric"
                                autocomplete="tel"
                                required
                                data-section="contact"
                            >
                            <div class="field-hint"><span>10 digits only (no spaces or +91).</span></div>
                            <?php echo renderFieldError($errors, 'mobile'); ?>
                        </div>

                        <!-- Complete Address -->
                        <div class="field-group col-span-3">
                            <label class="field-label" for="address">
                                <span>Complete Address <span class="required-mark">*</span></span>
                                <span class="optional-tag" id="address-count">0 / 300</span>
                            </label>
                            <textarea
                                id="address"
                                name="address"
                                class="form-control<?php echo invalidClass($errors, 'address'); ?>"
                                placeholder="House / Flat No., Street Name, Locality, Landmark"
                                maxlength="300"
                                rows="3"
                                autocomplete="street-address"
                                required
                                data-section="contact"
                            ><?php echo oldValue($old, 'address'); ?></textarea>
                            <?php echo renderFieldError($errors, 'address'); ?>
                        </div>

                        <!-- City -->
                        <div class="field-group">
                            <label class="field-label" for="city">
                                <span>City <span class="required-mark">*</span></span>
                            </label>
                            <input
                                type="text"
                                id="city"
                                name="city"
                                class="form-control<?php echo invalidClass($errors, 'city'); ?>"
                                placeholder="e.g., Bengaluru"
                                value="<?php echo oldValue($old, 'city'); ?>"
                                maxlength="80"
                                autocomplete="address-level2"
                                required
                                data-section="contact"
                            >
                            <?php echo renderFieldError($errors, 'city'); ?>
                        </div>

                        <!-- State -->
                        <div class="field-group">
                            <label class="field-label" for="state">
                                <span>State / UT <span class="required-mark">*</span></span>
                            </label>
                            <select
                                id="state"
                                name="state"
                                class="form-control<?php echo invalidClass($errors, 'state'); ?>"
                                required
                                data-section="contact"
                            >
                                <option value="">-- Select State / UT --</option>
                                <?php foreach (STATE_OPTIONS as $st): ?>
                                    <option value="<?php echo e($st); ?>" <?php echo (($old['state'] ?? '') === $st) ? 'selected' : ''; ?>>
                                        <?php echo e($st); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php echo renderFieldError($errors, 'state'); ?>
                        </div>

                        <!-- PIN Code -->
                        <div class="field-group">
                            <label class="field-label" for="pin_code">
                                <span>PIN Code <span class="required-mark">*</span></span>
                            </label>
                            <input
                                type="text"
                                id="pin_code"
                                name="pin_code"
                                class="form-control<?php echo invalidClass($errors, 'pin_code'); ?>"
                                placeholder="e.g., 560001"
                                value="<?php echo oldValue($old, 'pin_code'); ?>"
                                maxlength="6"
                                inputmode="numeric"
                                autocomplete="postal-code"
                                required
                                data-section="contact"
                            >
                            <div class="field-hint"><span>6-digit postal code.</span></div>
                            <?php echo renderFieldError($errors, 'pin_code'); ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ==========================================================
                 SECTION C: Academic Information
                 ========================================================== -->
            <section class="form-card" id="section-academic" aria-labelledby="heading-academic">
                <div class="form-card-header">
                    <span class="section-letter" aria-hidden="true">C</span>
                    <div>
                        <h3 id="heading-academic">Academic Information</h3>
                        <p>Enter your most recent qualification and the programme you are applying for.</p>
                    </div>
                </div>
                <div class="form-card-body">
                    <div class="form-grid">
                        <!-- Previous Qualification -->
                        <div class="field-group">
                            <label class="field-label" for="qualification">
                                <span>Previous Qualification <span class="required-mark">*</span></span>
                            </label>
                            <select
                                id="qualification"
                                name="qualification"
                                class="form-control<?php echo invalidClass($errors, 'qualification'); ?>"
                                required
                                data-section="academic"
                            >
                                <option value="">-- Select Qualification --</option>
                                <?php foreach (QUALIFICATION_OPTIONS as $q): ?>
                                    <option value="<?php echo e($q); ?>" <?php echo (($old['qualification'] ?? '') === $q) ? 'selected' : ''; ?>>
                                        <?php echo e($q); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php echo renderFieldError($errors, 'qualification'); ?>
                        </div>

                        <!-- Percentage / CGPA -->
                        <div class="field-group">
                            <label class="field-label" for="score">
                                <span>Percentage / CGPA <span class="required-mark">*</span></span>
                            </label>
                            <div class="input-group">
                                <input
                                    type="number"
                                    id="score"
                                    name="score"
                                    class="form-control<?php echo invalidClass($errors, 'score'); ?>"
                                    placeholder="e.g., 88.5"
                                    value="<?php echo oldValue($old, 'score'); ?>"
                                    step="0.01"
                                    min="0"
                                    max="100"
                                    required
                                    data-section="academic"
                                >
                                <select
                                    id="score_type"
                                    name="score_type"
                                    class="form-control<?php echo invalidClass($errors, 'score_type'); ?>"
                                    aria-label="Score scale"
                                    data-section="academic"
                                >
                                    <?php foreach (SCORE_TYPE_OPTIONS as $val => $label): ?>
                                        <option value="<?php echo e($val); ?>" <?php echo ($selectedScoreType === $val) ? 'selected' : ''; ?>>
                                            <?php echo e($label); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field-hint" id="score-hint"><span>Enter percentage between 0 and 100.</span></div>
                            <?php echo renderFieldError($errors, 'score'); ?>
                        </div>

                        <!-- Institution Name -->
                        <div class="field-group col-span-2">
                            <label class="field-label" for="institution">
                                <span>Institution / School / College Name <span class="required-mark">*</span></span>
                            </label>
                            <input
                                type="text"
                                id="institution"
                                name="institution"
                                class="form-control<?php echo invalidClass($errors, 'institution'); ?>"
                                placeholder="e.g., National Public Senior Secondary School, Bengaluru"
                                value="<?php echo oldValue($old, 'institution'); ?>"
                                maxlength="150"
                                required
                                data-section="academic"
                            >
                            <?php echo renderFieldError($errors, 'institution'); ?>
                        </div>

                        <!-- Course Applying For -->
                        <div class="field-group">
                            <label class="field-label" for="course">
                                <span>Course Applying For <span class="required-mark">*</span></span>
                            </label>
                            <select
                                id="course"
                                name="course"
                                class="form-control<?php echo invalidClass($errors, 'course'); ?>"
                                required
                                data-section="academic"
                            >
                                <option value="">-- Select Course --</option>
                                <?php foreach (COURSE_OPTIONS as $c): ?>
                                    <option value="<?php echo e($c); ?>" <?php echo (($old['course'] ?? '') === $c) ? 'selected' : ''; ?>>
                                        <?php echo e($c); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php echo renderFieldError($errors, 'course'); ?>
                        </div>

                        <!-- Department -->
                        <div class="field-group">
                            <label class="field-label" for="department">
                                <span>Department <span class="required-mark">*</span></span>
                            </label>
                            <select
                                id="department"
                                name="department"
                                class="form-control<?php echo invalidClass($errors, 'department'); ?>"
                                required
                                data-section="academic"
                                data-selected="<?php echo oldValue($old, 'department'); ?>"
                            >
                                <option value="">-- Select Department --</option>
                                <?php foreach (DEPARTMENT_OPTIONS as $d): ?>
                                    <option value="<?php echo e($d); ?>" <?php echo (($old['department'] ?? '') === $d) ? 'selected' : ''; ?>>
                                        <?php echo e($d); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="field-hint" id="department-hint"><span>Recommended departments appear first when a course is selected.</span></div>
                            <?php echo renderFieldError($errors, 'department'); ?>
                        </div>

                        <!-- Academic Year -->
                        <div class="field-group">
                            <label class="field-label" for="academic_year">
                                <span>Academic Year <span class="required-mark">*</span></span>
                            </label>
                            <select
                                id="academic_year"
                                name="academic_year"
                                class="form-control<?php echo invalidClass($errors, 'academic_year'); ?>"
                                required
                                data-section="academic"
                            >
                                <option value="">-- Select Academic Year --</option>
                                <?php foreach (ACADEMIC_YEAR_OPTIONS as $yr): ?>
                                    <option value="<?php echo e($yr); ?>" <?php echo (($old['academic_year'] ?? '2026-2027') === $yr) ? 'selected' : ''; ?>>
                                        <?php echo e($yr); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php echo renderFieldError($errors, 'academic_year'); ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ==========================================================
                 SECTION D: Image Upload Section
                 ========================================================== -->
            <section class="form-card" id="section-uploads" aria-labelledby="heading-uploads">
                <div class="form-card-header">
                    <span class="section-letter" aria-hidden="true">D</span>
                    <div>
                        <h3 id="heading-uploads">Document &amp; Image Uploads</h3>
                        <p>Upload clear scans in JPG, JPEG, or PNG format. Instant previews appear before submission.</p>
                    </div>
                </div>
                <div class="form-card-body">
                    <?php if ($hasUploadRepopulateWarning): ?>
                        <div class="reupload-note" style="margin-bottom: 1rem;">
                            For browser security, please re-select your photograph and marks card / certificate images before resubmitting.
                        </div>
                    <?php endif; ?>

                    <div class="upload-grid">
                        <!-- Passport-size Photograph -->
                        <div class="upload-card">
                            <div class="upload-card-head">
                                <div>
                                    <h4 class="upload-card-title">Passport-Size Photograph <span class="required-mark">*</span></h4>
                                    <p class="upload-card-specs">Recent front-facing color photograph on a plain background.</p>
                                </div>
                                <span class="spec-pill">Max 2 MB</span>
                            </div>

                            <div class="upload-dropzone<?php echo invalidClass($errors, 'photo'); ?>" id="dropzone-photo" data-input="photo">
                                <input
                                    type="file"
                                    id="photo"
                                    name="photo"
                                    class="upload-input"
                                    accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                    required
                                    data-section="uploads"
                                    data-max-size="<?php echo (int)MAX_PHOTO_SIZE; ?>"
                                    data-label="Passport-size photograph"
                                >
                                <div class="upload-placeholder" id="placeholder-photo">
                                    <div class="upload-icon-wrap" aria-hidden="true">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <rect x="3" y="3" width="18" height="18" rx="3"/>
                                            <circle cx="12" cy="10" r="3"/>
                                            <path d="M6.5 18.5c1.5-2.6 3.5-3.8 5.5-3.8s4 1.2 5.5 3.8"/>
                                        </svg>
                                    </div>
                                    <strong>Click to browse or drag &amp; drop</strong>
                                    <span>JPG, JPEG, or PNG &bull; Up to 2 MB</span>
                                </div>
                                <div class="upload-preview" id="preview-photo">
                                    <div class="preview-image-frame is-passport">
                                        <img src="" alt="Passport photograph preview" id="preview-img-photo">
                                    </div>
                                    <div class="preview-meta" id="preview-meta-photo"></div>
                                    <div class="preview-actions">
                                        <button type="button" class="btn-chip js-change-file" data-target="photo">Change Photo</button>
                                        <button type="button" class="btn-chip btn-chip-danger js-remove-file" data-target="photo">Remove</button>
                                    </div>
                                </div>
                            </div>
                            <?php echo renderFieldError($errors, 'photo'); ?>
                        </div>

                        <!-- Marks Card / Academic Certificate -->
                        <div class="upload-card">
                            <div class="upload-card-head">
                                <div>
                                    <h4 class="upload-card-title">Marks Card / Certificate <span class="required-mark">*</span></h4>
                                    <p class="upload-card-specs">Clear image of your latest marks card or passing certificate.</p>
                                </div>
                                <span class="spec-pill">Max 3 MB</span>
                            </div>

                            <div class="upload-dropzone<?php echo invalidClass($errors, 'certificate'); ?>" id="dropzone-certificate" data-input="certificate">
                                <input
                                    type="file"
                                    id="certificate"
                                    name="certificate"
                                    class="upload-input"
                                    accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                    required
                                    data-section="uploads"
                                    data-max-size="<?php echo (int)MAX_CERT_SIZE; ?>"
                                    data-label="Marks card / academic certificate"
                                >
                                <div class="upload-placeholder" id="placeholder-certificate">
                                    <div class="upload-icon-wrap" aria-hidden="true">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                            <polyline points="14 2 14 8 20 8"/>
                                            <line x1="8" y1="13" x2="16" y2="13"/>
                                            <line x1="8" y1="17" x2="13" y2="17"/>
                                        </svg>
                                    </div>
                                    <strong>Click to browse or drag &amp; drop</strong>
                                    <span>JPG, JPEG, or PNG &bull; Up to 3 MB</span>
                                </div>
                                <div class="upload-preview" id="preview-certificate">
                                    <div class="preview-image-frame">
                                        <img src="" alt="Marks card or certificate preview" id="preview-img-certificate">
                                    </div>
                                    <div class="preview-meta" id="preview-meta-certificate"></div>
                                    <div class="preview-actions">
                                        <button type="button" class="btn-chip js-change-file" data-target="certificate">Change Image</button>
                                        <button type="button" class="btn-chip btn-chip-danger js-remove-file" data-target="certificate">Remove</button>
                                    </div>
                                </div>
                            </div>
                            <?php echo renderFieldError($errors, 'certificate'); ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Declaration -->
            <div class="declaration-box">
                <label class="checkbox-label" for="declaration">
                    <input
                        type="checkbox"
                        id="declaration"
                        name="declaration"
                        value="1"
                        <?php echo $declarationChecked ? 'checked' : ''; ?>
                        required
                    >
                    <span>
                        <strong>Applicant Declaration <span class="required-mark">*</span>:</strong>
                        I hereby declare that all personal, contact, academic details, and uploaded documents provided in this application are true, complete, and accurate to the best of my knowledge.
                    </span>
                </label>
                <?php echo renderFieldError($errors, 'declaration'); ?>
            </div>

            <!-- Form Actions -->
            <div class="form-actions">
                <button type="reset" class="btn btn-secondary" id="btn-reset">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>
                    </svg>
                    Reset Form
                </button>
                <div class="form-actions-right">
                    <button type="submit" class="btn btn-primary" id="btn-submit">
                        <span class="btn-spinner" aria-hidden="true"></span>
                        <span class="btn-label">Submit Application</span>
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>
                        </svg>
                    </button>
                </div>
            </div>
        </form>
    </main>

    <!-- Footer -->
    <footer class="portal-footer">
        <div class="portal-footer-inner">
            <div>&copy; <?php echo date('Y'); ?> <strong><?php echo e(PORTAL_NAME); ?></strong> &bull; Office of Admissions</div>
            <div>Secure PHP Session-Based Registration Portal</div>
        </div>
    </footer>

    <!-- Pass dynamic config safely to JS -->
    <script>
        window.PORTAL_CONFIG = <?php echo json_encode([
            'courseDepartmentMap' => COURSE_DEPARTMENT_MAP,
            'allDepartments'      => DEPARTMENT_OPTIONS,
            'maxPhotoSize'        => MAX_PHOTO_SIZE,
            'maxCertSize'         => MAX_CERT_SIZE,
            'minAge'              => MIN_APPLICANT_AGE,
            'maxAge'              => MAX_APPLICANT_AGE,
            'allowedExtensions'   => ALLOWED_EXTENSIONS,
        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    </script>

    <!-- jQuery 3.7.1 CDN -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <script src="js/script.js"></script>
</body>
</html>
