<?php
/**
 * Registration Confirmation Page
 * File: success.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
startSecureSession();

// Require a valid submitted registration record in session
if (empty($_SESSION['registration']) || !is_array($_SESSION['registration'])) {
    $_SESSION['flash_notice'] = 'No submitted registration record was found. Please complete the application form first.';
    header('Location: index.php');
    exit;
}

$record   = $_SESSION['registration'];
$personal = $record['personal'] ?? [];
$contact  = $record['contact'] ?? [];
$academic = $record['academic'] ?? [];
$docs     = $record['documents'] ?? [];
$photo    = $docs['photo'] ?? [];
$cert     = $docs['certificate'] ?? [];

$photoFile = basename((string)($photo['filename'] ?? ''));
$certFile  = basename((string)($cert['filename'] ?? ''));
$photoUrl  = ($photoFile !== '' && is_file(UPLOAD_DIR . $photoFile)) ? UPLOAD_URL_PREFIX . $photoFile : '';
$certUrl   = ($certFile !== '' && is_file(UPLOAD_DIR . $certFile)) ? UPLOAD_URL_PREFIX . $certFile : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Confirmation — <?php echo e($record['registration_no'] ?? ''); ?> | <?php echo e(PORTAL_NAME); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Merriweather:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <!-- Top Utility Bar -->
    <div class="portal-topbar no-print">
        <div class="portal-topbar-inner">
            <div class="topbar-meta">
                <span class="topbar-badge">&#10003; Application Received</span>
                <span>Helpline: <?php echo e(PORTAL_PHONE); ?></span>
            </div>
            <div>
                <span>Support: <?php echo e(PORTAL_EMAIL); ?></span>
            </div>
        </div>
    </div>

    <!-- Portal Header -->
    <header class="portal-header no-print">
        <div class="portal-header-inner">
            <div class="brand-block">
                <div class="brand-crest">
                    <?php echo renderUniversityCrest(); ?>
                </div>
                <div class="brand-text">
                    <h1><?php echo e(PORTAL_NAME); ?></h1>
                    <p class="brand-subtitle">Registration Confirmation &amp; Admission Record</p>
                </div>
            </div>
            <div class="header-session-pill">
                <span class="dot" aria-hidden="true"></span>
                <span>Ref: <?php echo e($record['registration_no'] ?? ''); ?></span>
            </div>
        </div>
    </header>

    <main class="page-container">

        <!-- Action Toolbar (Hidden when printing) -->
        <div class="confirmation-toolbar no-print">
            <div class="toolbar-status">
                <div class="status-circle" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                </div>
                <div>
                    <strong>Application Submitted Successfully!</strong>
                    <span>Please save or print this confirmation slip for your records.</span>
                </div>
            </div>
            <div class="toolbar-actions">
                <button type="button" class="btn btn-gold" id="btn-print">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                        <polyline points="6 9 6 2 18 2 18 9"/>
                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                        <rect x="6" y="14" width="12" height="8"/>
                    </svg>
                    Print Registration Details
                </button>
                <a href="index.php?new=1" class="btn btn-secondary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    New Registration
                </a>
            </div>
        </div>

        <!-- Official Printable Registration Confirmation Sheet -->
        <article class="record-sheet" id="registration-record">

            <!-- Sheet Header Banner -->
            <div class="sheet-banner">
                <div class="sheet-brand">
                    <div class="brand-crest">
                        <?php echo renderUniversityCrest(); ?>
                    </div>
                    <div>
                        <h2><?php echo e(PORTAL_NAME); ?></h2>
                        <p>Official Student Registration Confirmation Slip &bull; <?php echo e($academic['academic_year'] ?? ''); ?></p>
                    </div>
                </div>
                <div class="sheet-reg-box">
                    <div class="sheet-reg-label">Registration Number</div>
                    <div class="sheet-reg-number-row">
                        <span class="sheet-reg-number" id="reg-number-text"><?php echo e($record['registration_no'] ?? ''); ?></span>
                        <button type="button" class="btn-copy-reg no-print" id="btn-copy-reg" title="Copy registration number">Copy</button>
                    </div>
                </div>
            </div>

            <div class="sheet-body">

                <!-- Applicant Summary Hero with Passport Photograph -->
                <div class="applicant-hero">
                    <div>
                        <div class="hero-badges">
                            <span class="badge-status">&#10003; <?php echo e($record['status'] ?? 'Submitted'); ?></span>
                            <span class="badge-year">Academic Year: <?php echo e($academic['academic_year'] ?? ''); ?></span>
                        </div>
                        <h3 class="hero-name"><?php echo e($personal['full_name'] ?? ''); ?></h3>
                        <p class="hero-course">
                            <?php echo e($academic['course'] ?? ''); ?> &mdash; <?php echo e($academic['department'] ?? ''); ?>
                        </p>
                        <div class="hero-meta-grid">
                            <div class="hero-meta-item">
                                <span>Registration Number</span>
                                <strong><?php echo e($record['registration_no'] ?? ''); ?></strong>
                            </div>
                            <div class="hero-meta-item">
                                <span>Submission Date &amp; Time</span>
                                <strong><?php echo e($record['submitted_at'] ?? ''); ?></strong>
                            </div>
                            <div class="hero-meta-item">
                                <span>Email Address</span>
                                <strong><?php echo e($contact['email'] ?? ''); ?></strong>
                            </div>
                            <div class="hero-meta-item">
                                <span>Mobile Number</span>
                                <strong><?php echo e($contact['mobile'] ?? ''); ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="passport-photo-box">
                        <?php if ($photoUrl !== ''): ?>
                            <img
                                src="<?php echo e($photoUrl); ?>"
                                alt="Passport photograph of <?php echo e($personal['full_name'] ?? 'applicant'); ?>"
                                class="js-lightbox-trigger"
                                data-caption="Passport-Size Photograph — <?php echo e($personal['full_name'] ?? ''); ?>"
                            >
                        <?php endif; ?>
                        <div class="passport-photo-caption">Applicant Photo</div>
                    </div>
                </div>

                <!-- Section A: Personal Details -->
                <section class="record-section">
                    <h4 class="record-section-title">
                        <span class="sec-tag" aria-hidden="true">A</span>
                        Personal Information
                    </h4>
                    <table class="detail-table">
                        <tbody>
                            <tr>
                                <th>Full Name</th>
                                <td><?php echo e($personal['full_name'] ?? ''); ?></td>
                                <th>Date of Birth</th>
                                <td>
                                    <?php echo e($personal['dob_formatted'] ?? ''); ?>
                                    <?php if (isset($personal['age']) && $personal['age'] !== null): ?>
                                        <span style="color: var(--text-muted); font-weight: 400;">(<?php echo (int)$personal['age']; ?> years)</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Gender</th>
                                <td><?php echo e($personal['gender'] ?? ''); ?></td>
                                <th>Blood Group</th>
                                <td><?php echo e($personal['blood_group'] ?? 'Not Provided'); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <!-- Section B: Contact Details -->
                <section class="record-section">
                    <h4 class="record-section-title">
                        <span class="sec-tag" aria-hidden="true">B</span>
                        Contact Information
                    </h4>
                    <table class="detail-table">
                        <tbody>
                            <tr>
                                <th>Email Address</th>
                                <td><?php echo e($contact['email'] ?? ''); ?></td>
                                <th>Mobile Number</th>
                                <td><?php echo e($contact['mobile'] ?? ''); ?></td>
                            </tr>
                            <tr>
                                <th>Complete Address</th>
                                <td colspan="3"><?php echo nl2br(e($contact['address'] ?? '')); ?></td>
                            </tr>
                            <tr>
                                <th>City</th>
                                <td><?php echo e($contact['city'] ?? ''); ?></td>
                                <th>State / UT</th>
                                <td><?php echo e($contact['state'] ?? ''); ?></td>
                            </tr>
                            <tr>
                                <th>PIN Code</th>
                                <td><?php echo e($contact['pin_code'] ?? ''); ?></td>
                                <th>Submission Date</th>
                                <td><?php echo e($record['submitted_date'] ?? ''); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <!-- Section C: Academic Details -->
                <section class="record-section">
                    <h4 class="record-section-title">
                        <span class="sec-tag" aria-hidden="true">C</span>
                        Academic Information &amp; Programme Selection
                    </h4>
                    <table class="detail-table">
                        <tbody>
                            <tr>
                                <th>Previous Qualification</th>
                                <td><?php echo e($academic['qualification'] ?? ''); ?></td>
                                <th>Percentage / CGPA</th>
                                <td><?php echo e($academic['score_formatted'] ?? ''); ?></td>
                            </tr>
                            <tr>
                                <th>Institution Name</th>
                                <td colspan="3"><?php echo e($academic['institution'] ?? ''); ?></td>
                            </tr>
                            <tr>
                                <th>Course Applying For</th>
                                <td><?php echo e($academic['course'] ?? ''); ?></td>
                                <th>Department</th>
                                <td><?php echo e($academic['department'] ?? ''); ?></td>
                            </tr>
                            <tr>
                                <th>Academic Year</th>
                                <td><?php echo e($academic['academic_year'] ?? ''); ?></td>
                                <th>Application Status</th>
                                <td style="color: var(--success-700); font-weight: 700;"><?php echo e($record['status'] ?? ''); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <!-- Section D: Uploaded Documents -->
                <section class="record-section">
                    <h4 class="record-section-title">
                        <span class="sec-tag" aria-hidden="true">D</span>
                        Uploaded Documents &amp; Images
                    </h4>
                    <div class="docs-grid">
                        <!-- Photograph Card -->
                        <div class="doc-card">
                            <div class="doc-card-head">
                                <strong>Passport Photograph</strong>
                                <span>Verified Upload</span>
                            </div>
                            <div class="doc-card-img-wrap">
                                <?php if ($photoUrl !== ''): ?>
                                    <img
                                        src="<?php echo e($photoUrl); ?>"
                                        alt="Uploaded passport-size photograph of <?php echo e($personal['full_name'] ?? 'applicant'); ?>"
                                        class="js-lightbox-trigger"
                                        data-caption="Passport-Size Photograph (<?php echo e($photo['width'] ?? 0); ?> × <?php echo e($photo['height'] ?? 0); ?> px)"
                                    >
                                <?php else: ?>
                                    <p>Photograph not available.</p>
                                <?php endif; ?>
                            </div>
                            <div class="doc-card-foot">
                                <span><?php echo e($photo['size_formatted'] ?? ''); ?></span>
                                <span><?php echo (int)($photo['width'] ?? 0); ?> &times; <?php echo (int)($photo['height'] ?? 0); ?> px</span>
                            </div>
                        </div>

                        <!-- Marks Card / Certificate Card -->
                        <div class="doc-card">
                            <div class="doc-card-head">
                                <strong>Marks Card / Academic Certificate</strong>
                                <span>Click image to enlarge</span>
                            </div>
                            <div class="doc-card-img-wrap is-cert">
                                <?php if ($certUrl !== ''): ?>
                                    <img
                                        src="<?php echo e($certUrl); ?>"
                                        alt="Uploaded marks card or academic certificate for <?php echo e($personal['full_name'] ?? 'applicant'); ?>"
                                        class="js-lightbox-trigger"
                                        data-caption="Marks Card / Academic Certificate (<?php echo e($cert['width'] ?? 0); ?> × <?php echo e($cert['height'] ?? 0); ?> px)"
                                    >
                                <?php else: ?>
                                    <p>Certificate image not available.</p>
                                <?php endif; ?>
                            </div>
                            <div class="doc-card-foot">
                                <span><?php echo e($cert['size_formatted'] ?? ''); ?></span>
                                <span><?php echo (int)($cert['width'] ?? 0); ?> &times; <?php echo (int)($cert['height'] ?? 0); ?> px</span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Declaration & Signature Lines -->
                <div class="sheet-declaration">
                    <strong>Applicant Declaration:</strong>
                    I, <?php echo e($personal['full_name'] ?? ''); ?>, hereby confirm that all information entered above and the attached supporting images are accurate and authentic. I understand that any false or misleading details may result in cancellation of this application.
                </div>

                <div class="sheet-signatures">
                    <div class="sig-box">
                        <strong>Applicant Signature</strong>
                        <span>Date: <?php echo e($record['submitted_date'] ?? ''); ?></span>
                    </div>
                    <div class="sig-box">
                        <strong>Admissions Officer</strong>
                        <span>Stamp &amp; Verification</span>
                    </div>
                </div>

                <p class="sheet-footer-note">
                    This is a computer-generated confirmation slip from <?php echo e(PORTAL_NAME); ?> Online Admissions Portal.
                    Reference No: <strong><?php echo e($record['registration_no'] ?? ''); ?></strong> &bull;
                    For queries contact <?php echo e(PORTAL_EMAIL); ?> or <?php echo e(PORTAL_PHONE); ?>.
                </p>
            </div>
        </article>
    </main>

    <!-- Lightbox Modal for Enlarging Uploaded Images -->
    <div class="lightbox no-print" id="image-lightbox" role="dialog" aria-modal="true" aria-label="Document image viewer">
        <div class="lightbox-bar">
            <span id="lightbox-caption">Document Preview</span>
            <button type="button" class="lightbox-close" id="lightbox-close">&times; Close</button>
        </div>
        <img src="" alt="" id="lightbox-image">
    </div>

    <!-- Toast Notification -->
    <div class="toast no-print" id="toast" role="status" aria-live="polite"></div>

    <!-- Footer -->
    <footer class="portal-footer no-print">
        <div class="portal-footer-inner">
            <div>&copy; <?php echo date('Y'); ?> <strong><?php echo e(PORTAL_NAME); ?></strong> &bull; Office of Admissions</div>
            <div>Keep your Registration Number safe for future correspondence.</div>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <script src="js/script.js"></script>
</body>
</html>
