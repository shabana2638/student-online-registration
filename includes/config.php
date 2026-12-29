<?php
/**
 * Shared Configuration, Constants, Validation Lists & Helper Functions
 * Crestview University — Student Online Application & Registration System
 * Compatible with PHP 7.4+ / 8.x on Render (Docker + Apache) without a database.
 */

declare(strict_types=1);

// Prevent direct browser access to this include file
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(403);
    exit('Direct access to this file is not permitted.');
}

// Application Metadata
define('PORTAL_NAME', 'Crestview University');
define('PORTAL_TAGLINE', 'Online Admissions & Student Registration Portal');
define('PORTAL_EMAIL', 'admissions@crestview.edu');
define('PORTAL_PHONE', '+91 80 4120 7890');

// Default timezone (change as needed for your institution)
date_default_timezone_set('Asia/Kolkata');

// Upload Configuration
define('UPLOAD_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR);
define('UPLOAD_URL_PREFIX', 'uploads/');
define('MAX_PHOTO_SIZE', 2 * 1024 * 1024);       // 2 MB
define('MAX_CERT_SIZE', 3 * 1024 * 1024);        // 3 MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png']);
define('ALLOWED_MIME_TYPES', ['image/jpeg', 'image/png']);
define('ALLOWED_IMAGE_TYPES', [IMAGETYPE_JPEG, IMAGETYPE_PNG]);

// Age limits for applicants
define('MIN_APPLICANT_AGE', 14);
define('MAX_APPLICANT_AGE', 80);

// Dropdown Option Allowlists (used for both form rendering and server-side validation)
const GENDER_OPTIONS = [
    'Male',
    'Female',
    'Non-Binary',
    'Prefer not to say',
];

const BLOOD_GROUP_OPTIONS = [
    'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-',
];

const STATE_OPTIONS = [
    'Andhra Pradesh',
    'Arunachal Pradesh',
    'Assam',
    'Bihar',
    'Chhattisgarh',
    'Goa',
    'Gujarat',
    'Haryana',
    'Himachal Pradesh',
    'Jharkhand',
    'Karnataka',
    'Kerala',
    'Madhya Pradesh',
    'Maharashtra',
    'Manipur',
    'Meghalaya',
    'Mizoram',
    'Nagaland',
    'Odisha',
    'Punjab',
    'Rajasthan',
    'Sikkim',
    'Tamil Nadu',
    'Telangana',
    'Tripura',
    'Uttar Pradesh',
    'Uttarakhand',
    'West Bengal',
    'Andaman and Nicobar Islands',
    'Chandigarh',
    'Dadra and Nagar Haveli and Daman and Diu',
    'Delhi',
    'Jammu and Kashmir',
    'Ladakh',
    'Lakshadweep',
    'Puducherry',
    'Other / International',
];

const QUALIFICATION_OPTIONS = [
    '10th / SSLC',
    '12th / PUC / Higher Secondary',
    'Diploma',
    "Bachelor's Degree",
    "Master's Degree",
];

const SCORE_TYPE_OPTIONS = [
    'percentage' => 'Percentage (%)',
    'cgpa_10'    => 'CGPA (out of 10)',
    'cgpa_4'     => 'CGPA (out of 4)',
];

const COURSE_OPTIONS = [
    'B.Tech (Bachelor of Technology)',
    'B.Sc (Bachelor of Science)',
    'BCA (Bachelor of Computer Applications)',
    'B.Com (Bachelor of Commerce)',
    'BBA (Bachelor of Business Administration)',
    'M.Tech (Master of Technology)',
    'M.Sc (Master of Science)',
    'MCA (Master of Computer Applications)',
    'MBA (Master of Business Administration)',
];

const DEPARTMENT_OPTIONS = [
    'Computer Science & Engineering',
    'Information Technology',
    'Data Science & Artificial Intelligence',
    'Electronics & Communication',
    'Mechanical Engineering',
    'Civil Engineering',
    'Mathematics & Statistics',
    'Physics',
    'Commerce & Finance',
    'Business Administration',
];

// Suggested course-to-department mapping for interactive highlighting
const COURSE_DEPARTMENT_MAP = [
    'B.Tech (Bachelor of Technology)' => [
        'Computer Science & Engineering',
        'Information Technology',
        'Data Science & Artificial Intelligence',
        'Electronics & Communication',
        'Mechanical Engineering',
        'Civil Engineering',
    ],
    'M.Tech (Master of Technology)' => [
        'Computer Science & Engineering',
        'Data Science & Artificial Intelligence',
        'Electronics & Communication',
        'Mechanical Engineering',
        'Civil Engineering',
    ],
    'B.Sc (Bachelor of Science)' => [
        'Data Science & Artificial Intelligence',
        'Mathematics & Statistics',
        'Physics',
        'Computer Science & Engineering',
    ],
    'M.Sc (Master of Science)' => [
        'Data Science & Artificial Intelligence',
        'Mathematics & Statistics',
        'Physics',
    ],
    'BCA (Bachelor of Computer Applications)' => [
        'Computer Science & Engineering',
        'Information Technology',
        'Data Science & Artificial Intelligence',
    ],
    'MCA (Master of Computer Applications)' => [
        'Computer Science & Engineering',
        'Information Technology',
        'Data Science & Artificial Intelligence',
    ],
    'B.Com (Bachelor of Commerce)' => [
        'Commerce & Finance',
        'Business Administration',
    ],
    'BBA (Bachelor of Business Administration)' => [
        'Business Administration',
        'Commerce & Finance',
    ],
    'MBA (Master of Business Administration)' => [
        'Business Administration',
        'Commerce & Finance',
        'Data Science & Artificial Intelligence',
    ],
];

const ACADEMIC_YEAR_OPTIONS = [
    '2026-2027',
    '2027-2028',
    '2028-2029',
];

/**
 * Start a PHP session safely (works behind Render's HTTPS proxy and on local HTTP).
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $forwardedProto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? null) == 443)
            || ($forwardedProto === 'https');

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }
}

/**
 * Escape user-provided content safely for HTML output (XSS protection).
 */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Get or generate a CSRF token stored in the session.
 */
function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify a submitted CSRF token against the session token.
 */
function verifyCsrfToken(string $token): bool
{
    if (empty($_SESSION['csrf_token']) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Format bytes into human-readable file size.
 */
function formatFileSize(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1024 * 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return number_format($bytes / (1024 * 1024), 2) . ' MB';
}

/**
 * Convert php.ini size notation (e.g., "8M", "2G") into bytes.
 */
function parseIniBytes(string $size): int
{
    $size = trim($size);
    if ($size === '') {
        return 0;
    }
    $unit = strtolower(substr($size, -1));
    $value = (float)$size;
    switch ($unit) {
        case 'g':
            $value *= 1024;
            // fall through
        case 'm':
            $value *= 1024;
            // fall through
        case 'k':
            $value *= 1024;
            break;
    }
    return (int)$value;
}

/**
 * Generate a unique, readable registration number (e.g., REG-2026-K7M4P9).
 */
function generateRegistrationNumber(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $length = strlen($alphabet);
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $alphabet[random_int(0, $length - 1)];
    }
    return sprintf('REG-%s-%s', date('Y'), $code);
}

/**
 * UTF-8 safe string length helper (works even if mbstring is unavailable).
 */
function portalStrLen(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

/**
 * Format score value with unit label for clean display.
 */
function formatScore(string $value, string $type): string
{
    $clean = rtrim(rtrim(number_format((float)$value, 2, '.', ''), '0'), '.');
    switch ($type) {
        case 'cgpa_10':
            return $clean . ' / 10 CGPA';
        case 'cgpa_4':
            return $clean . ' / 4 CGPA';
        case 'percentage':
        default:
            return $clean . '%';
    }
}

/**
 * Render the inline SVG crest logo so no external image asset is needed.
 */
function renderUniversityCrest(): string
{
    return '<svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
        . '<path d="M32 6L10 14V30C10 43.8 19.6 54.4 32 58C44.4 54.4 54 43.8 54 30V14L32 6Z" fill="#0F2444" stroke="#C89B3C" stroke-width="2.5"/>'
        . '<path d="M32 12L16 18V29.5C16 40 22.8 48.2 32 51.3C41.2 48.2 48 40 48 29.5V18L32 12Z" fill="#1E4175" stroke="#E5C878" stroke-width="1"/>'
        . '<path d="M21 26L32 20L43 26L32 32L21 26Z" fill="#F6E0A2"/>'
        . '<path d="M25 29.5V36.5C25 38.5 28.2 40.5 32 40.5C35.8 40.5 39 38.5 39 36.5V29.5L32 33.4L25 29.5Z" fill="#FFFFFF" fill-opacity="0.92"/>'
        . '<line x1="43" y1="26" x2="43" y2="35" stroke="#F6E0A2" stroke-width="1.8" stroke-linecap="round"/>'
        . '<circle cx="43" cy="36.2" r="1.6" fill="#F6E0A2"/>'
        . '<circle cx="32" cy="45" r="2" fill="#C89B3C"/>'
        . '</svg>';
}
