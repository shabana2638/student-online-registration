<?php
/**
 * Server-Side Form Validation & File Upload Processor
 * File: process.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
startSecureSession();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash_notice'] = 'Please complete and submit the registration form below.';
    header('Location: index.php');
    exit;
}

// Detect when PHP dropped $_POST / $_FILES because request exceeded post_max_size
$contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
$postMaxBytes  = parseIniBytes((string)ini_get('post_max_size'));
if (empty($_POST) && empty($_FILES) && $contentLength > 0 && $postMaxBytes > 0 && $contentLength > $postMaxBytes) {
    $_SESSION['form_errors'] = [
        'general_post' => sprintf(
            'The total upload size (%s) exceeds the server limit (%s). Please upload smaller JPG or PNG images (Photo max 2 MB, Marks Card max 3 MB).',
            formatFileSize($contentLength),
            formatFileSize($postMaxBytes)
        ),
    ];
    header('Location: index.php');
    exit;
}

/**
 * Helper to clean single-line text input.
 */
function cleanInput(string $key, bool $multiline = false): string
{
    $raw = $_POST[$key] ?? '';
    if (!is_string($raw)) {
        return '';
    }
    $value = str_replace("\0", '', trim($raw));
    if (!$multiline) {
        $value = preg_replace('/\s+/', ' ', $value) ?? '';
    } else {
        $value = str_replace(["\r\n", "\r"], "\n", $value);
    }
    return $value;
}

/**
 * Delete any temporary files uploaded during this request if validation fails.
 */
function cleanupUploadedFiles(array $files): void
{
    foreach ($files as $path) {
        if (is_string($path) && is_file($path)) {
            @unlink($path);
        }
    }
}

/**
 * Validate and securely store an uploaded image file.
 *
 * @return array{ok: bool, error?: string, file?: array}
 */
function processImageUpload(string $field, string $prefix, string $label, int $maxSize): array
{
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
        return ['ok' => false, 'error' => "Please upload your {$label}."];
    }

    $upload = $_FILES[$field];
    $errCode = (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($errCode !== UPLOAD_ERR_OK) {
        switch ($errCode) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return [
                    'ok'    => false,
                    'error' => "{$label} exceeds the maximum allowed size of " . formatFileSize($maxSize) . '.',
                ];
            case UPLOAD_ERR_PARTIAL:
                return ['ok' => false, 'error' => "{$label} was only partially uploaded. Please try again."];
            case UPLOAD_ERR_NO_FILE:
                return ['ok' => false, 'error' => "Please upload your {$label} (JPG, JPEG, or PNG)."];
            case UPLOAD_ERR_NO_TMP_DIR:
            case UPLOAD_ERR_CANT_WRITE:
            case UPLOAD_ERR_EXTENSION:
            default:
                return ['ok' => false, 'error' => "Server error while uploading {$label}. Please try again."];
        }
    }

    $tmpName  = (string)($upload['tmp_name'] ?? '');
    $origName = basename((string)($upload['name'] ?? ''));
    $size     = (int)($upload['size'] ?? 0);

    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['ok' => false, 'error' => "Invalid upload detected for {$label}."];
    }

    if ($size <= 0) {
        return ['ok' => false, 'error' => "The uploaded {$label} file is empty."];
    }

    if ($size > $maxSize) {
        return [
            'ok'    => false,
            'error' => "{$label} (" . formatFileSize($size) . ') exceeds the maximum limit of ' . formatFileSize($maxSize) . '.',
        ];
    }

    // 1. Validate file extension
    $extension = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($extension, ALLOWED_EXTENSIONS, true)) {
        return [
            'ok'    => false,
            'error' => "Invalid format for {$label}. Only JPG, JPEG, and PNG images are accepted.",
        ];
    }

    // 2. Validate actual MIME type from file contents
    $detectedMime = '';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string)$finfo->file($tmpName);
    } elseif (function_exists('mime_content_type')) {
        $detectedMime = (string)mime_content_type($tmpName);
    }

    if ($detectedMime !== '' && !in_array($detectedMime, ALLOWED_MIME_TYPES, true)) {
        return [
            'ok'    => false,
            'error' => "The uploaded {$label} is not a valid JPG or PNG image file.",
        ];
    }

    // 3. Verify image header & dimensions using getimagesize()
    $imageInfo = @getimagesize($tmpName);
    if ($imageInfo === false || !isset($imageInfo[2]) || !in_array($imageInfo[2], ALLOWED_IMAGE_TYPES, true)) {
        return [
            'ok'    => false,
            'error' => "The uploaded {$label} appears corrupted or is not a valid JPG/PNG image.",
        ];
    }

    // Ensure MIME and extension agree (avoid e.g. PNG disguised as .jpg)
    $safeExtension = ($imageInfo[2] === IMAGETYPE_PNG) ? 'png' : 'jpg';
    if ($imageInfo[2] === IMAGETYPE_PNG && $extension !== 'png') {
        return [
            'ok'    => false,
            'error' => "File extension does not match image contents for {$label}. Please upload a valid .png file.",
        ];
    }
    if ($imageInfo[2] === IMAGETYPE_JPEG && !in_array($extension, ['jpg', 'jpeg'], true)) {
        return [
            'ok'    => false,
            'error' => "File extension does not match image contents for {$label}. Please upload a valid .jpg or .jpeg file.",
        ];
    }

    // 4. Ensure uploads directory exists and is writable
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
        return [
            'ok'    => false,
            'error' => 'Upload directory could not be created on the server. Please check folder permissions.',
        ];
    }

    if (!is_writable(UPLOAD_DIR)) {
        return [
            'ok'    => false,
            'error' => 'Upload directory is not writable on the server. Please set folder permission to 755.',
        ];
    }

    // 5. Generate unique, safe filename (never trust user filename)
    $uniqueFilename = sprintf(
        '%s_%s_%s.%s',
        $prefix,
        date('Ymd_His'),
        bin2hex(random_bytes(8)),
        $safeExtension
    );

    $destinationPath = UPLOAD_DIR . $uniqueFilename;

    if (!move_uploaded_file($tmpName, $destinationPath)) {
        return ['ok' => false, 'error' => "Failed to save {$label} on the server. Please try again."];
    }

    // Set safe non-executable file permissions
    @chmod($destinationPath, 0644);

    return [
        'ok'   => true,
        'file' => [
            'filename'      => $uniqueFilename,
            'original_name' => $origName !== '' ? $origName : $uniqueFilename,
            'url'           => UPLOAD_URL_PREFIX . $uniqueFilename,
            'size_bytes'    => $size,
            'size_formatted'=> formatFileSize($size),
            'width'         => (int)$imageInfo[0],
            'height'        => (int)$imageInfo[1],
            'mime'          => $imageInfo['mime'] ?? $detectedMime,
            'disk_path'     => $destinationPath,
        ],
    ];
}

// ============================================================================
// Collect & Validate Inputs
// ============================================================================
$errors = [];

// CSRF Verification
$submittedToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (!verifyCsrfToken($submittedToken)) {
    $_SESSION['form_errors'] = [
        'csrf' => 'Your session token expired or was invalid. Please submit the form again.',
    ];
    header('Location: index.php');
    exit;
}

$data = [
    'full_name'     => cleanInput('full_name'),
    'dob'           => cleanInput('dob'),
    'gender'        => cleanInput('gender'),
    'blood_group'   => cleanInput('blood_group'),
    'email'         => cleanInput('email'),
    'mobile'        => cleanInput('mobile'),
    'address'       => cleanInput('address', true),
    'city'          => cleanInput('city'),
    'state'         => cleanInput('state'),
    'pin_code'      => cleanInput('pin_code'),
    'qualification' => cleanInput('qualification'),
    'institution'   => cleanInput('institution'),
    'score'         => cleanInput('score'),
    'score_type'    => cleanInput('score_type'),
    'course'        => cleanInput('course'),
    'department'    => cleanInput('department'),
    'academic_year' => cleanInput('academic_year'),
    'declaration'   => !empty($_POST['declaration']) ? '1' : '',
];

// A. Personal Information
if ($data['full_name'] === '') {
    $errors['full_name'] = 'Full Name is required.';
} elseif (portalStrLen($data['full_name']) < 3 || portalStrLen($data['full_name']) > 100) {
    $errors['full_name'] = 'Full Name must be between 3 and 100 characters.';
} elseif (!preg_match("/^[a-zA-Z\s.'-]+$/u", $data['full_name'])) {
    $errors['full_name'] = 'Full Name may contain only letters, spaces, periods, apostrophes, and hyphens.';
}

if ($data['dob'] === '') {
    $errors['dob'] = 'Date of Birth is required.';
} else {
    $dobObj = DateTime::createFromFormat('Y-m-d', $data['dob']);
    $dobErrors = DateTime::getLastErrors();
    $invalidDate = ($dobObj === false)
        || ($dobObj->format('Y-m-d') !== $data['dob'])
        || (is_array($dobErrors) && ($dobErrors['warning_count'] > 0 || $dobErrors['error_count'] > 0));

    if ($invalidDate) {
        $errors['dob'] = 'Please enter a valid Date of Birth.';
    } else {
        $today = new DateTime('today');
        if ($dobObj > $today) {
            $errors['dob'] = 'Date of Birth cannot be in the future.';
        } else {
            $age = $dobObj->diff($today)->y;
            if ($age < MIN_APPLICANT_AGE || $age > MAX_APPLICANT_AGE) {
                $errors['dob'] = sprintf('Applicant age must be between %d and %d years.', MIN_APPLICANT_AGE, MAX_APPLICANT_AGE);
            }
        }
    }
}

if ($data['gender'] === '' || !in_array($data['gender'], GENDER_OPTIONS, true)) {
    $errors['gender'] = 'Please select a valid gender option.';
}

if ($data['blood_group'] !== '' && !in_array($data['blood_group'], BLOOD_GROUP_OPTIONS, true)) {
    $errors['blood_group'] = 'Please select a valid blood group.';
}

// B. Contact Information
if ($data['email'] === '') {
    $errors['email'] = 'Email Address is required.';
} elseif (portalStrLen($data['email']) > 120 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address (e.g., name@example.com).';
}

if ($data['mobile'] === '') {
    $errors['mobile'] = 'Mobile Number is required.';
} elseif (!preg_match('/^\d{10}$/', $data['mobile'])) {
    $errors['mobile'] = 'Mobile Number must be exactly 10 digits.';
} elseif (preg_match('/^0{10}$/', $data['mobile'])) {
    $errors['mobile'] = 'Please enter a valid 10-digit mobile number.';
}

if ($data['address'] === '') {
    $errors['address'] = 'Complete Address is required.';
} elseif (portalStrLen($data['address']) < 10) {
    $errors['address'] = 'Please enter a complete address (at least 10 characters).';
} elseif (portalStrLen($data['address']) > 300) {
    $errors['address'] = 'Address must not exceed 300 characters.';
}

if ($data['city'] === '') {
    $errors['city'] = 'City is required.';
} elseif (portalStrLen($data['city']) < 2 || portalStrLen($data['city']) > 80) {
    $errors['city'] = 'City name must be between 2 and 80 characters.';
} elseif (!preg_match("/^[a-zA-Z\s.'-]+$/u", $data['city'])) {
    $errors['city'] = 'City name may contain only letters, spaces, periods, apostrophes, and hyphens.';
}

if ($data['state'] === '' || !in_array($data['state'], STATE_OPTIONS, true)) {
    $errors['state'] = 'Please select your State / Union Territory.';
}

if ($data['pin_code'] === '') {
    $errors['pin_code'] = 'PIN Code is required.';
} elseif (!preg_match('/^\d{6}$/', $data['pin_code'])) {
    $errors['pin_code'] = 'PIN Code must be exactly 6 digits.';
}

// C. Academic Information
if ($data['qualification'] === '' || !in_array($data['qualification'], QUALIFICATION_OPTIONS, true)) {
    $errors['qualification'] = 'Please select your previous qualification.';
}

if ($data['institution'] === '') {
    $errors['institution'] = 'Institution Name is required.';
} elseif (portalStrLen($data['institution']) < 3 || portalStrLen($data['institution']) > 150) {
    $errors['institution'] = 'Institution Name must be between 3 and 150 characters.';
}

if (!array_key_exists($data['score_type'], SCORE_TYPE_OPTIONS)) {
    $errors['score_type'] = 'Please select a valid score scale.';
}

if ($data['score'] === '') {
    $errors['score'] = 'Percentage / CGPA is required.';
} elseif (!is_numeric($data['score'])) {
    $errors['score'] = 'Percentage / CGPA must be a valid number.';
} else {
    $scoreNum = (float)$data['score'];
    if ($data['score_type'] === 'cgpa_10' && ($scoreNum < 0 || $scoreNum > 10)) {
        $errors['score'] = 'CGPA (10-point scale) must be between 0 and 10.';
    } elseif ($data['score_type'] === 'cgpa_4' && ($scoreNum < 0 || $scoreNum > 4)) {
        $errors['score'] = 'CGPA (4-point scale) must be between 0 and 4.';
    } elseif ($data['score_type'] === 'percentage' && ($scoreNum < 0 || $scoreNum > 100)) {
        $errors['score'] = 'Percentage must be between 0 and 100.';
    }
}

if ($data['course'] === '' || !in_array($data['course'], COURSE_OPTIONS, true)) {
    $errors['course'] = 'Please select the course you are applying for.';
}

if ($data['department'] === '' || !in_array($data['department'], DEPARTMENT_OPTIONS, true)) {
    $errors['department'] = 'Please select a valid department.';
}

if ($data['academic_year'] === '' || !in_array($data['academic_year'], ACADEMIC_YEAR_OPTIONS, true)) {
    $errors['academic_year'] = 'Please select an academic year.';
}

// Declaration
if ($data['declaration'] !== '1') {
    $errors['declaration'] = 'You must accept the applicant declaration before submitting.';
}

// D. Image Upload Validation & Processing
// (Always validate uploads so the user gets all errors at once; clean up files if anything fails)
$savedDiskPaths = [];

$photoResult = processImageUpload('photo', 'photo', 'Passport-size photograph', MAX_PHOTO_SIZE);
if (!$photoResult['ok']) {
    $errors['photo'] = $photoResult['error'];
} else {
    $savedDiskPaths[] = $photoResult['file']['disk_path'];
}

$certResult = processImageUpload('certificate', 'cert', 'Marks card / academic certificate', MAX_CERT_SIZE);
if (!$certResult['ok']) {
    $errors['certificate'] = $certResult['error'];
} else {
    $savedDiskPaths[] = $certResult['file']['disk_path'];
}

// If ANY validation or upload failed, discard saved files & redirect back with errors
if (!empty($errors)) {
    cleanupUploadedFiles($savedDiskPaths);
    $_SESSION['form_errors'] = $errors;
    $_SESSION['form_old']    = $data;
    header('Location: index.php');
    exit;
}

// Remove internal disk_path before storing in session
$photoRecord = $photoResult['file'];
$certRecord  = $certResult['file'];
unset($photoRecord['disk_path'], $certRecord['disk_path']);

// Format DOB nicely & compute age
$dobFormatted = $data['dob'];
$ageYears = null;
$dobObj = DateTime::createFromFormat('Y-m-d', $data['dob']);
if ($dobObj !== false) {
    $dobFormatted = $dobObj->format('d F Y');
    $ageYears = $dobObj->diff(new DateTime('today'))->y;
}

// Build complete verified registration record
$registrationRecord = [
    'registration_no' => generateRegistrationNumber(),
    'submitted_at'    => date('d F Y, h:i A T'),
    'submitted_date'  => date('d F Y'),
    'status'          => 'Submitted — Pending Verification',
    'personal'        => [
        'full_name'     => $data['full_name'],
        'dob'           => $data['dob'],
        'dob_formatted' => $dobFormatted,
        'age'           => $ageYears,
        'gender'        => $data['gender'],
        'blood_group'   => $data['blood_group'] !== '' ? $data['blood_group'] : 'Not Provided',
    ],
    'contact' => [
        'email'    => $data['email'],
        'mobile'   => $data['mobile'],
        'address'  => $data['address'],
        'city'     => $data['city'],
        'state'    => $data['state'],
        'pin_code' => $data['pin_code'],
    ],
    'academic' => [
        'qualification'   => $data['qualification'],
        'institution'     => $data['institution'],
        'score_raw'       => $data['score'],
        'score_type'      => $data['score_type'],
        'score_formatted' => formatScore($data['score'], $data['score_type']),
        'course'          => $data['course'],
        'department'      => $data['department'],
        'academic_year'   => $data['academic_year'],
    ],
    'documents' => [
        'photo'       => $photoRecord,
        'certificate' => $certRecord,
    ],
];

// Save in session and regenerate CSRF token to avoid accidental duplicate submissions
$_SESSION['registration'] = $registrationRecord;
unset($_SESSION['form_errors'], $_SESSION['form_old'], $_SESSION['csrf_token']);

header('Location: success.php');
exit;
