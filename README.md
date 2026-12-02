# EventPass QR — Event Registration & QR Attendance System

A lightweight, zero-framework **PHP + SQLite** event registration and QR-code attendance management system. Students can register online to get a printable digital entry pass, while event admins can verify attendance at the gate via camera, QR image upload, or manual token entry and export reports to Excel/CSV.

---

## Features

- **Event Registration & Duplicate Protection (`index.php`)**
  - Displays active event details (title, date, venue).
  - Validates student name, student ID, and email address.
  - Prevents duplicate registrations per event; existing registrants can retrieve their pass only when both **Student ID** and **registered Email** match.
- **Digital Boarding-Pass QR Ticket (`ticket.php`)**
  - Generates a unique 12-character hex QR token per attendee.
  - Shows masked pass reference (`Pass Ref: ••••••••XXXX`) on the pass instead of exposing the full token text.
  - Displays live check-in status (`Pending Check-in` / `Present`) and includes print-ready `@media print` styling for saving as PDF or printing.
- **Admin-Only QR Check-in Console (`scan.php` & `verify.php`)**
  - Supports **Webcam scanning**, **QR image upload**, and **Manual token verification**.
  - Built-in scan cooldown (`4s`) and atomic database updates prevent duplicate frame spam and race conditions.
  - Audio feedback (beep) and instant status banners (`Success`, `Already Marked Present`, `Invalid Pass`).
- **Attendance Analytics Dashboard (`dashboard.php`)**
  - Live KPI cards: Total Registered, Present, Absent, and Attendance Rate progress bar.
  - Real-time search (by name, student ID, or email) and status filtering (`All`, `Present Only`, `Absent Only`).
- **CSV / Excel Export (`export.php`)**
  - One-click download of attendance records as UTF-8 CSV (with BOM for Excel compatibility).
  - Neutralizes CSV formula injection (`=`, `+`, `-`, `@`, tab, CR).
- **Dynamic Multi-Admin Management (`admins.php`, `login.php`, `logout.php`)**
  - Database-backed admin accounts with bcrypt password hashing (`password_hash` / `password_verify`) and CSRF protection.
  - Add new admins, update passwords, or remove admins directly from the UI (with safeguards against deleting your own active session or the last remaining admin, plus immediate session revocation on deletion).

---

## Tech Stack

- **Backend:** PHP 8+ (Procedural Page-Controller architecture + JSON API endpoint)
- **Database:** SQLite via PDO (`pdo_sqlite`) — zero external database server required
- **Frontend:** HTML5, CSS3 (`style.css` — Daylight Editorial & Emerald theme), Vanilla JavaScript
- **Libraries / APIs:**
  - [`html5-qrcode`](https://unpkg.com/html5-qrcode) (CDN) for webcam & QR image file scanning
  - [`goQR.me` API](https://api.qrserver.com/) for live QR code image rendering

---

## Project Structure

```text
QR-Attendance-System/
├── db.php          # SQLite PDO setup, schema auto-migration, session, CSRF & auth helpers
├── index.php       # Public event registration page
├── ticket.php      # Printable digital QR event pass
├── scan.php        # Admin-protected QR scanner & manual check-in console
├── verify.php      # Admin-protected JSON API for atomic attendance verification
├── dashboard.php   # Admin-protected attendance analytics, search & filter table
├── export.php      # Admin-protected CSV/Excel export endpoint
├── admins.php      # Admin-protected multi-admin management (add, password reset, remove)
├── login.php       # Admin login page
├── logout.php      # Session destroy & logout handler
├── style.css       # Shared stylesheet and print rules
└── .gitignore      # Excludes local attendance.db and editor/OS files
```

---

## Getting Started

### Prerequisites

- **PHP 8.0+** with `pdo_sqlite` and `sqlite3` extensions enabled (included by default in XAMPP, Laragon, or PHP CLI).

### Run Locally

1. **Clone the repository:**
   ```bash
   git clone https://github.com/Simanto220/QR-Attendance-System.git
   cd QR-Attendance-System
   ```

2. **Start the PHP built-in development server:**
   ```bash
   php -S localhost:8000
   ```

3. **Open in your browser:**
   - **Registration Page:** `http://localhost:8000`
   - **Admin Dashboard:** `http://localhost:8000/dashboard.php`
   - **QR Scanner:** `http://localhost:8000/scan.php`

> **Note on Database Auto-Setup:** On first load, `db.php` automatically creates `attendance.db`, initializes the `events`, `attendees`, and `admins` tables, seeds a default event, and creates the initial admin account.

---

## Default Admin Credentials

On initial setup (when the `admins` table is empty), the following default account is seeded:

- **Username:** `admin`
- **Password:** `admin123`

> **Security Tip:** After signing in for the first time, go to **Manage Admins** (`admins.php`) to change the default password or add additional admin accounts. You can also override the initial seed credentials via environment variables (`QR_ADMIN_USER` and `QR_ADMIN_PASS_HASH`).

---

## Security & Operational Notes

- **Webcam Access:** Browsers require a secure context (`https://` or `http://localhost`) to access the camera in `scan.php`. When testing from another device on a LAN (`http://192.168.x.x`), use HTTPS or the built-in image upload / manual check-in options.
- **Internet Requirement:** QR image generation (`ticket.php`) and the camera scanner library (`scan.php`) rely on external URLs (`api.qrserver.com` and `unpkg.com`). Manual token verification continues to work offline.
- **Gate Verification:** For physical events using printed/PDF passes, volunteers should match the **Student Name** and **Student ID** displayed on `scan.php` after scanning against the attendee's physical university/organization ID card.
