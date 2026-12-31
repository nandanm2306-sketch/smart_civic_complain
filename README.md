# Davangere Smart Civic System
**Smart Civic Complaint Management System (DSCS)**

A complete, responsive, multi-role civic complaint management web application built with **HTML5, CSS3, Vanilla JavaScript, Core PHP (PDO), and MySQL**, designed for **Davangere City Corporation (MCC)**.

---

## 1. Key Features & Modules

- **Public Website**
  - Home page with high-resolution Davangere smart-city hero banner, live MySQL statistics snapshot, inline complaint tracker, About section, 6 Civic Issue service cards, 5-step process workflow, 4-role governance architecture, Department directory, Advantages, FAQ accordion, and Footer.
  - Dedicated `about.php`, `services.php`, `track-complaint.php` (public lookup by Complaint ID with 6-stage stepper, history timeline, and Leaflet map), and `contact.php` (saves real inquiries into MySQL).
- **Secure Authentication & RBAC**
  - Public registration for **Citizens**, **Department Officers**, and **Field Officers** (officer accounts require Administrator approval).
  - **No public Administrator registration** — initial admin is seeded via SQL or created through the CLI-only setup script `database/setup_admin.php`.
  - Security: `password_hash()` / `password_verify()`, PDO prepared statements, CSRF token protection, `session_regenerate_id(true)`, idle timeout, XSS output escaping (`e()`), strict image upload verification (`finfo` + `getimagesize()` + randomized names + `.htaccess` execution block), and server-side role & ownership enforcement.
- **Citizen Portal (`citizen/`)**
  - Overview KPIs, Register Complaint (interactive Leaflet/OpenStreetMap pin picker + GPS detection + secure photo upload + unique `DVG-YYYY-NNNN` code), My Complaints, Completed Complaints, Complaint Details (status stepper, history, photos, map, feedback), Feedback portal, and Profile/Password management.
- **Administrator Console (`admin/`)**
  - 6 live MySQL KPI cards + **4 Chart.js analytics charts** (Category Distribution, Monthly Trends, Department-wise Distribution, Status Distribution).
  - Citizen Management (approve/reject/activate/deactivate), Complaint Management (search + category/department/status filters + assign + status transitions), Department CRUD (with safe deletion guards), Officer Management (approve/reject/create authorized officers), Assignments queue, Evidence Repository, Filterable Reports with **CSV export & Print view**, and System Settings / Contact Messages / Activity Logs.
- **Department Officer Portal (`department/`)**
  - Strictly scoped to the officer's own department.
  - Priority Management, Allocate Field Tasks (only to approved field officers in the same department), Field Officers workload list, Evidence Review (approve proof & mark resolved, or return task for rework), and Profile.
- **Field Officer Portal (`field/`)**
  - Mobile-friendly task board strictly scoped to the officer's own assigned tasks.
  - Accept task, View site photos & OpenStreetMap location (plus Google Maps direction link), Update progress (slider + remarks + optional photo), Submit Completion Evidence (after-work photo + description), Completed Tasks, and Profile.

---

## 2. Database Schema (`davangere_smart_civic`)

15 normalized InnoDB tables with primary keys, foreign keys, unique constraints, indexes, and timestamps:
1. `departments`
2. `complaint_categories`
3. `users`
4. `citizens`
5. `password_resets`
6. `complaints`
7. `complaint_assignments`
8. `field_tasks`
9. `complaint_evidence`
10. `complaint_status_history`
11. `feedback`
12. `notifications`
13. `activity_logs`
14. `system_settings`
15. `contact_messages`

---

## 3. Installation Instructions (XAMPP / WAMP)

1. **Copy Project into Web Root**
   - Place this folder inside:
     - XAMPP: `C:\xampp\htdocs\smart_civic_complain` (or rename to `davangere-smart-civic`)
     - WAMP: `C:\wamp64\www\smart_civic_complain`
   - All URLs auto-detect `BASE_URL` dynamically, so any folder name works.

2. **Start Apache & MySQL**
   - Open XAMPP/WAMP Control Panel and start **Apache** and **MySQL**.

3. **Import Database**
   - Open phpMyAdmin: `http://localhost/phpmyadmin`
   - Go to **Import**, select `database/database.sql`, and click **Import**.
   - *(Alternative CLI)*:
     ```bash
     mysql -u root -p < database/database.sql
     ```

4. **Configure Database Connection (if needed)**
   - Edit `config/database.php` if your MySQL server uses a non-empty password, custom port, or username:
     - Default host: `127.0.0.1`
     - Default port: `3306`
     - Default database: `davangere_smart_civic`
     - Default user: `root`
     - Default password: *(empty string)*

5. **Open Application in Browser**
   - Visit: `http://localhost/smart_civic_complain/`

---

## 4. Administrator Setup & Demo Accounts

### Secure CLI Administrator Setup / Reset
To create or reset an administrator account securely from the terminal:
```bash
php database/setup_admin.php "System Administrator" "admin@davangerecivic.gov.in" "YourStrongPass@123"
```

### Seeded Demo Accounts (Imported from `database/database.sql`)

| Role | Email | Password | Status |
|---|---|---|---|
| **Administrator** | `admin@davangerecivic.gov.in` | `Admin@12345` | Approved / Active |
| **Citizen** | `ananya.citizen@example.com` | `Demo@12345` | Approved / Active |
| **Citizen (Pending)** | `sharath.pending@example.com` | `Demo@12345` | Pending Approval |
| **Department Officer (Roads)** | `roads.officer@davangerecivic.gov.in` | `Demo@12345` | Approved / Active |
| **Department Officer (Water)** | `water.officer@davangerecivic.gov.in` | `Demo@12345` | Approved / Active |
| **Department Officer (Pending)** | `pending.dept@davangerecivic.gov.in` | `Demo@12345` | Pending Approval |
| **Field Officer (Roads)** | `kiran.field@davangerecivic.gov.in` | `Demo@12345` | Approved / Active |
| **Field Officer (Sanitation)** | `naveen.field@davangerecivic.gov.in` | `Demo@12345` | Approved / Active |
| **Field Officer (Pending)** | `pending.field@davangerecivic.gov.in` | `Demo@12345` | Pending Approval |

> **Security Note:** Change all default demo passwords before deploying to a live public server.

---

## 5. End-to-End Testing Checklist (All 4 Roles)

1. **Citizen Workflow**
   - Register a new citizen or log in as `ananya.citizen@example.com`.
   - Register a complaint with category, description, map pin, and JPG/PNG photo.
   - Verify unique Complaint ID (e.g. `DVG-2026-0013`) is generated and visible on `track-complaint.php`.
   - Open a Resolved complaint and submit a star rating + comment under Feedback.
2. **Administrator Workflow**
   - Log in as `admin@davangerecivic.gov.in`.
   - Verify all 4 Chart.js charts render live MySQL counts.
   - Approve a pending citizen or officer account under Citizen Management / Officer Management.
   - Open the newly submitted complaint and assign it to the appropriate department.
   - Export a filtered CSV report under Reports & Analytics.
3. **Department Officer Workflow**
   - Log in as the assigned department officer (e.g. `roads.officer@davangerecivic.gov.in`).
   - Confirm only that department's complaints appear.
   - Prioritize the complaint and allocate a field task to an approved field officer in the same department.
4. **Field Officer Workflow**
   - Log in as the allocated field officer (e.g. `kiran.field@davangerecivic.gov.in`).
   - Confirm only their own tasks appear (attempting another task ID in URL shows access denied).
   - Accept the task, log progress (%), and upload a completion photograph.
5. **Final Verification & Closure**
   - Log back in as Department Officer -> **Evidence Review** -> approve the completion proof (complaint moves to **Resolved**).
   - Log in as Administrator -> mark complaint **Closed** (or as Citizen -> view completion proof & submit feedback).

---

## 6. External Configuration Notes

- **CDN Assets:** Google Fonts (Inter/Poppins), Font Awesome 6, Chart.js 4, Leaflet.js 1.9, OpenStreetMap tiles, and SweetAlert2 load from public CDNs (internet connection required for maps/icons/fonts).
- **Email Delivery:** `forgot-password.php` securely generates hashed tokens in the `password_resets` table. Outbound email delivery requires configuring SMTP/PHPMailer credentials on your host server.

---

## 7. Folder Structure

```text
smart_civic_complain/
├── index.php
├── about.php
├── services.php
├── contact.php
├── track-complaint.php
├── login.php
├── register.php
├── forgot-password.php
├── logout.php
├── .htaccess
├── config/database.php
├── includes/
│   ├── auth.php
│   ├── functions.php
│   ├── header.php
│   ├── navbar.php
│   ├── footer.php
│   ├── dash_header.php
│   └── dash_footer.php
├── api/
│   ├── notifications.php
│   └── stats.php
├── citizen/
│   ├── dashboard.php
│   ├── register-complaint.php
│   ├── my-complaints.php
│   ├── complaint-details.php
│   ├── feedback.php
│   └── profile.php
├── admin/
│   ├── dashboard.php
│   ├── complaints.php
│   ├── complaint-details.php
│   ├── citizens.php
│   ├── departments.php
│   ├── officers.php
│   ├── assignments.php
│   ├── evidence.php
│   ├── reports.php
│   └── settings.php
├── department/
│   ├── dashboard.php
│   ├── complaints.php
│   ├── allocate-task.php
│   ├── field-officers.php
│   ├── evidence.php
│   └── profile.php
├── field/
│   ├── dashboard.php
│   ├── my-tasks.php
│   ├── task-details.php
│   ├── update-progress.php
│   ├── submit-evidence.php
│   └── profile.php
├── assets/
│   ├── css/ (style.css, dashboard.css)
│   ├── js/ (app.js, maps.js)
│   └── images/ (hero-davangere.jpg, about-smart-city.jpg)
├── uploads/
│   ├── .htaccess
│   ├── complaint-evidence/
│   ├── completion-evidence/
│   └── profiles/
└── database/
    ├── database.sql
    └── setup_admin.php
```
