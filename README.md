# EduConnect — Installation & Setup Guide
### Student–Faculty Collaboration Portal | PHP + MySQL

---

## What is This Project?

EduConnect is a web-based college portal where:
- **Students** can submit assignments, view grades, raise queries, and get notifications
- **Faculty** can manage courses, grade work, mark attendance, and post announcements
- **Admins** can manage all users, courses, and view system reports

---

## What You Need to Install

### ✅ Only ONE software — XAMPP

XAMPP gives you everything: **Apache** (web server) + **PHP** + **MySQL** (database) — all in one free installer.

| Download Link | Version |
|---|---|
| https://www.apachefriends.org/download.html | 8.2+ (latest) |

> You do **NOT** need to install PHP, Apache, or MySQL separately.  
> You do **NOT** need Composer, Node.js, or any other tools.

---

## Step-by-Step Installation

---

### STEP 1 — Download and Install XAMPP

1. Go to 👉 **https://www.apachefriends.org/download.html**
2. Click **Download** for Windows (64-bit)
3. Run the downloaded `.exe` installer
4. When asked to select components, make sure these are **checked**:
   - ✅ Apache
   - ✅ MySQL
   - ✅ PHP
   - ✅ phpMyAdmin
5. When asked for the install folder:
   - **Default:** `C:\xampp`
   - **If C: drive is low on space:** Change to `D:\xampp`
6. Click Next and finish the installation

> ⚠️ If Windows Defender / Antivirus shows a warning during install, click **"Allow Access"** — this is normal for XAMPP.

---

### STEP 2 — Copy the Project Into XAMPP

You need to place the `educonnect` folder inside XAMPP's web root folder.

**If XAMPP is installed on C: drive:**
```
Copy the "educonnect" folder  →  C:\xampp\htdocs\educonnect\
```

**If XAMPP is installed on D: drive:**
```
Copy the "educonnect" folder  →  D:\xampp\htdocs\educonnect\
```

**How to copy (two options):**

**Option A — File Explorer (easiest):**
1. Open File Explorer
2. Find the `educonnect` folder (wherever you downloaded/received it)
3. Copy it (`Ctrl+C`)
4. Navigate to `C:\xampp\htdocs\` (or `D:\xampp\htdocs\`)
5. Paste it (`Ctrl+V`)

**Option B — Command Prompt / PowerShell:**
```
xcopy "path\to\educonnect" "C:\xampp\htdocs\educonnect\" /E /I /H
```
Replace `path\to\educonnect` with the actual location of the folder.

After this step, you should have:
```
C:\xampp\htdocs\educonnect\index.php       ✅
C:\xampp\htdocs\educonnect\setup.php       ✅
C:\xampp\htdocs\educonnect\config\         ✅
C:\xampp\htdocs\educonnect\student\        ✅
... (and so on)
```

---

### STEP 3 — Start XAMPP (Apache + MySQL)

1. Open the **XAMPP Control Panel**
   - Search "XAMPP" in the Windows Start Menu
   - Or go to `C:\xampp\xampp-control.exe`

2. In the Control Panel, click **"Start"** next to **Apache**
3. Click **"Start"** next to **MySQL**
4. Both should turn **green** and show "Running"

![XAMPP Both Running]

> ❌ **If Apache fails to start** — something else is using Port 80 (like Skype or IIS).
> Fix: In the XAMPP Control Panel, click **Apache → Config → httpd.conf**, find the line `Listen 80`, change it to `Listen 8080`, save, then restart Apache.
> Then use `http://localhost:8080/educonnect/` everywhere below instead of `http://localhost/educonnect/`.

> ❌ **If MySQL fails to start** — something else is using Port 3306.
> Fix: Open **Task Manager → Services**, find "MySQL" and stop it, then start MySQL in XAMPP again.

---

### STEP 4 — Set Up the Database (Run Once)

1. Open your browser (Chrome, Firefox, or Edge)
2. Type this in the address bar and press Enter:
   ```
   http://localhost/educonnect/setup.php
   ```
3. You will see a setup page that automatically:
   - Creates the `educonnect_db` database
   - Creates all 10 tables
   - Creates demo accounts for student, faculty, and admin
   - Seeds sample courses, assignments, and notifications

4. Wait for all items to show a green ✔ checkmark

5. You will see a **credentials table** at the bottom — note these down:

   | Role    | Email                    | Password    |
   |---------|--------------------------|-------------|
   | Admin   | admin@educonnect.com     | Admin@123   |
   | Faculty | faculty@educonnect.com   | Faculty@123 |
   | Faculty | priya@educonnect.com     | Faculty@123 |
   | Student | student@educonnect.com   | Student@123 |
   | Student | sneha@educonnect.com     | Student@123 |
   | Student | rohan@educonnect.com     | Student@123 |

> ⚠️ **IMPORTANT — Security Step:**  
> After setup is complete, **delete the `setup.php` file** from the project.  
> Go to `C:\xampp\htdocs\educonnect\` and delete `setup.php`.  
> This prevents anyone from accidentally wiping and resetting your database.

---

### STEP 5 — Open the App

In your browser, go to:
```
http://localhost/educonnect/
```

You will see the **EduConnect login page**.

Log in using any of the demo credentials from Step 4.

---

## You're Done! 🎉

Here's a quick overview of what each role can do:

| Login As | What You Can Do |
|---|---|
| **Student** | View assignments, submit files, check grades, raise queries, see notifications |
| **Faculty** | Create assignments, grade submissions, mark attendance, post announcements |
| **Admin** | Manage all users, assign faculty to courses, view system reports |

---

## Useful Links (While XAMPP is Running)

| URL | Purpose |
|---|---|
| `http://localhost/educonnect/` | Main application |
| `http://localhost/phpmyadmin/` | View/manage the database directly |
| `http://localhost/educonnect/setup.php` | Re-run setup (only if needed, then delete again) |

---

## Stopping the Project

When you're done using the app:
1. Open **XAMPP Control Panel**
2. Click **Stop** next to Apache
3. Click **Stop** next to MySQL

To start again next time, just repeat Step 3 (start Apache + MySQL) and open the browser.

---

## Troubleshooting

### "This site can't be reached"
- XAMPP Apache is not running → Open XAMPP Control Panel and click Start on Apache

### "Database connection failed"
- XAMPP MySQL is not running → Open XAMPP Control Panel and click Start on MySQL

### "File upload not working"
- The `uploads` folder may be missing. Create it manually:
  - Go to `C:\xampp\htdocs\educonnect\assets\`
  - Create a folder called `uploads`
  - Inside `uploads`, create two folders: `submissions` and `assignments`

### "Page shows PHP code instead of a webpage"
- PHP is not running through XAMPP — make sure you are accessing via `http://localhost/...` and NOT by opening the `.php` file directly in a browser

### "I forgot the password for my account"
- Use phpMyAdmin (`http://localhost/phpmyadmin/`) → select `educonnect_db` → `users` table → edit the row and run `setup.php` again to reset to defaults

---

## Project Structure (For Reference)

```
educonnect/
├── index.php             ← Login page
├── setup.php             ← One-time installer (DELETE after use)
│
├── config/
│   ├── db.php            ← Database connection settings
│   └── constants.php     ← App-wide settings
│
├── auth/
│   ├── login.php         ← Handles login
│   ├── logout.php        ← Handles logout
│   └── forgot-password.php
│
├── student/              ← All student pages
├── faculty/              ← All faculty pages
├── admin/                ← Admin panel pages
├── api/                  ← Background data endpoints
│
├── includes/
│   ├── header.php        ← Shared page header + sidebar
│   ├── footer.php        ← Shared page footer
│   └── functions.php     ← All shared helper functions
│
├── assets/
│   ├── css/style.css     ← All styling
│   ├── js/main.js        ← All JavaScript
│   └── uploads/          ← Uploaded assignment files
│
└── sql/
    └── educonnect_db.sql ← Database schema (reference only)
```

---

## Need to Change Database Password?

If your MySQL has a password (not default XAMPP), edit `config/db.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'educonnect_db');
define('DB_USER', 'root');
define('DB_PASS', 'your_password_here');  // ← change this
```

---

*EduConnect — College Major Project | PHP 8.x + MySQL + Bootstrap 5*
