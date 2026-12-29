# Student Online Application and Registration System

A complete, responsive, and secure **Student Online Application and Registration Portal** built with **HTML5, CSS3, JavaScript, jQuery, and PHP**. Configured for **Render** using **Docker** and the official `php:8.2-apache` image — **no database and no XAMPP required**.

---

## Features

- **Structured Multi-Section Registration Form (`index.php`)**
  - **Section A — Personal Information:** Full Name, Date of Birth (age check 14–80), Gender (radio cards), Blood Group (optional)
  - **Section B — Contact Information:** Email Address, Mobile Number (10 digits), Complete Address (live character count), City, State / UT, PIN Code (6 digits)
  - **Section C — Academic Information:** Previous Qualification, Percentage / CGPA (`%`, 10-point CGPA, or 4-point CGPA), Institution Name, Course Applying For, Department (recommended departments grouped dynamically per course), Academic Year
  - **Section D — Image Uploads:** Passport-size photograph (max **2 MB**) and Marks Card / Academic Certificate (max **3 MB**) with drag-and-drop, instant `FileReader` previews, dimension/size display, Change and Remove buttons
  - **Live Section Progress Bar:** Automatically highlights completion or error status across Sections A–D
- **Three-Layer Validation**
  - **Vanilla JavaScript** validation helpers (`PortalValidator`) + offline fallback
  - **jQuery** interactive real-time validation, dynamic department grouping, score-scale switching, drag-and-drop image previews, and animated error summaries
  - **PHP** server-side validation, CSRF token verification, `post_max_size` handling, allowlist checks, and repopulation of valid inputs on failure
- **Secure Image Upload Handling (`process.php`)**
  - `POST` with `multipart/form-data`
  - Strict extension allowlist (`.jpg`, `.jpeg`, `.png`)
  - Server-side MIME inspection (`finfo` / `mime_content_type`) and image header verification (`getimagesize()`)
  - Verifies file extension matches actual image format
  - Stores uploads in `uploads/` with cryptographically random unique filenames
  - Cleans up partially saved files automatically if any other validation check fails
  - Protected by both `docker/apache.conf` and `uploads/.htaccess` (no script execution, no directory listing)
- **Official Registration Confirmation Slip (`success.php`)**
  - Auto-generated unique Registration Number (e.g., `REG-2026-K7M4P9`) with one-click Copy button
  - Displays all submitted personal, contact, and academic details in cleanly aligned bordered tables
  - Renders both uploaded images directly as real `<img>` elements (with click-to-enlarge lightbox viewer)
  - Submission date/time, declaration block, and signature lines
  - Dedicated **Print Registration Details** button with optimized `@media print` A4 stylesheet
  - All user input escaped via `htmlspecialchars()` (`e()`) to prevent XSS

---

## Project Structure

```text
online-registration-form/
├── Dockerfile                  # Official php:8.2-apache image configured for Render
├── .dockerignore               # Excludes git/config/docs/local uploads from webroot
├── .gitignore                  # Prevents committing test uploads & OS junk
├── .gitattributes              # Enforces LF line endings for Linux Docker builds
├── docker/
│   ├── apache.conf             # Apache AllowOverride, /includes deny & upload security
│   ├── docker-entrypoint.sh    # Binds Apache to Render's $PORT & fixes permissions
│   └── php.ini                 # PHP upload limits (5M/10M), sessions & stderr logging
├── includes/
│   └── config.php              # Shared constants, allowlists, CSRF, escaping & helpers
├── css/
│   └── style.css               # Academic portal theme, responsive layout & print styles
├── js/
│   └── script.js               # Vanilla JS validators + jQuery previews & live UX
├── uploads/
│   ├── .htaccess               # Disables script execution & directory indexing
│   └── index.html              # Fallback 403 page
├── index.php                   # Main registration form
├── process.php                 # Server-side validation & secure image upload handler
├── success.php                 # Printable registration confirmation slip
└── README.md                   # Deployment, configuration & testing guide
```

---

## Render Docker Configuration Summary

- **Base image:** `php:8.2-apache` (official PHP Apache image with `fileinfo`, `session`, `mbstring`, and `getimagesize` built in; `mod_headers` enabled).
- **Dynamic Port Binding:** `docker/docker-entrypoint.sh` reads Render's `PORT` environment variable (defaulting to `10000`) and updates Apache's `ports.conf` and `000-default.conf` at container startup before running `exec apache2-foreground`.
- **PHP Upload Limits (`docker/php.ini`):**
  - `file_uploads = On`
  - `upload_max_filesize = 5M` (supports both 2 MB photo and 3 MB certificate)
  - `post_max_size = 10M` (supports both images + form fields in a single POST request)
- **Sessions:** Stored in `/var/lib/php/sessions` (owned by `www-data:www-data`, mode `700`), with `HttpOnly`, `SameSite=Lax`, and proxy-aware `Secure` cookies via `X-Forwarded-Proto`.
- **Permissions:** App code is owned by `root:www-data` (`755` dirs / `644` files); `uploads/` is writable by `www-data` (`755`). `includes/` and dotfiles are blocked from direct HTTP access.
- **Logs & Timezone:** PHP errors log to `/dev/stderr` so they appear directly in Render Logs (`display_errors = Off`). Default timezone is `Asia/Kolkata` (edit both `docker/php.ini` and `includes/config.php` if you change it).

> **Important Note on Ephemeral Storage (Render):**
> Render's default container filesystem is ephemeral. Uploaded images and PHP session files work normally while the container is running (submit → redirect to `success.php` → view/print), but they are cleared when the service redeploys or spins down after inactivity on the free tier. If you ever need permanent uploaded file storage without a database, you can attach a **Render Persistent Disk** mounted at `/var/www/html/uploads` on a paid instance (`docker-entrypoint.sh` automatically sets its ownership and permissions on startup).

---

## How to Deploy on Render (via GitHub)

### Step 1: Push the project to GitHub

1. Create a new empty repository on [GitHub](https://github.com/new) (e.g., `student-registration-portal`). Do **not** initialize it with a README.
2. In your project folder, run:

```powershell
cd C:\Users\ADMIN\OneDrive\Desktop\online-registration-form
git init
git add .
git commit -m "Configure student registration portal for Render Docker deployment"
git branch -M main
git remote add origin https://github.com/<your-username>/<your-repo-name>.git
git push -u origin main
```

### Step 2: Create a Web Service on Render

1. Sign in to the [Render Dashboard](https://dashboard.render.com/).
2. Click **New +** → **Web Service**.
3. Connect your GitHub account and select your repository.
4. Configure the service settings:
   - **Name:** `student-registration-portal` (or your preferred name)
   - **Region:** Choose the region closest to your users
   - **Branch:** `main`
   - **Root Directory:** *(leave blank — `Dockerfile` is in the project root)*
   - **Runtime / Environment:** **Docker** (Render auto-detects `Dockerfile`)
   - **Instance Type:** **Free** (or Starter if you want always-on / Persistent Disk)
5. Environment Variables: **None required.** Render automatically sets `PORT`, and `docker-entrypoint.sh` configures Apache to listen on it.
6. Click **Create Web Service** and wait for the Docker build & deploy to finish.
7. Open the generated `https://<your-service-name>.onrender.com` URL.

*(Tip: Do **not** hardcode `PORT` unless you want to override Render's default. Leave it unset so Render manages it automatically.)*

---

## Running Locally with Docker (Optional)

If you have Docker Desktop installed locally:

```powershell
cd C:\Users\ADMIN\OneDrive\Desktop\online-registration-form
docker build -t student-registration-portal .
docker run --rm -p 10000:10000 -e PORT=10000 student-registration-portal
```

Then open `http://localhost:10000` in your browser.

---

## Validation Rules

| Field | Rule |
| --- | --- |
| Full Name | Required, 3–100 chars, letters/spaces/`.`/`'`/`-` |
| Date of Birth | Required, valid date, not future, age 14–80 |
| Gender | Required, must match allowlist |
| Blood Group | Optional, allowlist if provided |
| Email Address | Required, valid email format, max 120 chars |
| Mobile Number | Required, exactly 10 digits (not all zeros) |
| Complete Address | Required, 10–300 chars |
| City | Required, 2–80 chars, letters/spaces/`.`/`'`/`-` |
| State / UT | Required, allowlist |
| PIN Code | Required, exactly 6 digits |
| Previous Qualification | Required, allowlist |
| Institution Name | Required, 3–150 chars |
| Percentage / CGPA | Required numeric: `0–100` (`%`), `0–10` (CGPA/10), or `0–4` (CGPA/4) |
| Course / Department / Year | Required, allowlist |
| Passport-Size Photograph | Required, JPG/JPEG/PNG only, max **2 MB** |
| Marks Card / Certificate | Required, JPG/JPEG/PNG only, max **3 MB** |
| Applicant Declaration | Required checkbox |

---

## Post-Deployment Testing Checklist

Once deployed on Render (or running inside Docker locally), test all of the following:

- [ ] **Valid submission:** Fill all required fields, upload valid JPG/PNG photo (≤ 2 MB) and certificate (≤ 3 MB), check declaration, submit → redirects to `success.php` showing all entered data, generated `REG-YYYY-XXXXXX`, submission date, and both images.
- [ ] **Missing required fields:** Submit empty or partially filled form → blocked by JS/jQuery and also rejected by `process.php` if JS is disabled.
- [ ] **Invalid email & mobile:** Test `abc@invalid`, `12345`, `98765abcde`, `0000000000` → rejected with clear field errors.
- [ ] **Invalid image format:** Select a `.pdf`, `.txt`, `.gif`, or renamed `.php` → rejected with format error message; no file saved in `uploads/`.
- [ ] **Oversized image:** Select a JPG/PNG > 2 MB for Photo or > 3 MB for Certificate → rejected with exact size limit error.
- [ ] **Direct access protection:** Visit `/success.php`, `/process.php`, `/includes/config.php`, or `/uploads/` directly → redirects or returns `403 Forbidden`.
- [ ] **XSS safety:** Enter `<script>alert(1)</script>` in Address or Institution → rendered harmlessly as escaped text on `success.php`.
- [ ] **Image lightbox & Copy Reg No:** Click either uploaded image on `success.php` to enlarge; click **Copy** to copy the registration number.
- [ ] **Print functionality:** Click **Print Registration Details** → opens print preview with clean A4 layout, toolbars/footer hidden, borders preserved, and both images visible.
- [ ] **Mobile responsiveness:** Test at ~390px wide → single-column stacked form and stacked detail table on confirmation page.

---

## License

Provided for educational and academic portal use.
