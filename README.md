# GateSentry – Gated Community Visitor Management System
## Installation Guide (XAMPP / Local PHP Server)

---

### Requirements
- XAMPP (PHP 8.0+, MySQL 5.7+ or MariaDB 10.4+)
- Web browser with camera support (for QR scanning)

---

### Step 1 – Copy Files
Place the entire `gated_community` folder in:
```
C:\xampp\htdocs\gated_community\
```

---

### Step 2 – Import Database
1. Start **Apache** and **MySQL** in XAMPP Control Panel
2. Open **phpMyAdmin**: http://localhost/phpmyadmin
3. Click **Import** tab
4. Choose file → select `database.sql`
5. Click **Go**

---

### Step 3 – Configure Database (if needed)
Edit `includes/config.php`:
```php
define('DB_HOST',   'localhost');
define('DB_NAME',   'gated_community');
define('DB_USER',   'root');
define('DB_PASS',   '');          // your MySQL root password
define('APP_URL',   'http://localhost/gated_community');
```

---

### Step 4 – Create Default Accounts
Open in browser (run once only):
```
http://localhost/gated_community/setup_defaults.php
```
This creates the Admin and Guard accounts and deletes itself.

---

### Step 5 – Login
Open: **http://localhost/gated_community/**

| Role  | Email                  | Password   |
|-------|------------------------|------------|
| Admin | admin@gated.local      | Admin@1234 |
| Guard | guard@gated.local      | Guard@1234 |

---

### Workflow
1. **Admin** logs in → Creates Owner accounts (name, phone, house/unit number)
2. **Owner** logs in → Adds visitors (name, phone, car plate, visit times) → Generates QR
3. **Owner** sends QR image to visitor (WhatsApp / email) — QR valid for 2 hours
4. **Guard** presses "Check-In Scan" → scans visitor QR → reviews details → clicks **Approve**
5. **Guard** presses "Check-Out Scan" → scans same QR when visitor leaves → records checkout time
6. Status dots on Guard dashboard:
   - 🟢 Green = Checked out
   - 🟡 Yellow = Currently inside
   - 🔴 Red (flashing) = Overstay (exceeded planned duration)

---

### Modules Summary
| Module | Path |
|--------|------|
| Login | `/login.php` |
| Admin Dashboard | `/admin/dashboard.php` |
| Manage Owners | `/admin/owners.php` |
| Manage Guards | `/admin/guards.php` |
| Owner Dashboard | `/owner/dashboard.php` |
| Manage Visitors & QR | `/owner/visitors.php` |
| Guard Dashboard + Scanner | `/guard/dashboard.php` |
| History & Audit Log | `/history/index.php` |
| Chat | `/chat/index.php` |

---

### QR Code Notes
- QR payload is a JSON string stored in the `visitors.qr_token` column
- It contains: owner name, house number, visitor name, phone, car plate, planned times
- QR expires 2 hours from creation (configurable in `config.php` via `QR_VALID_MINUTES`)
- Once a visitor checks in, the QR **cannot be used again for re-entry**
- Checkout uses the same QR but from the "Check-Out Scan" mode

---

### Chat
- Guards and Owners can message each other directly
- Real-time polling every 4 seconds
- Unread message count shown in sidebar

---

### Security Notes
- All inputs are sanitised with `htmlspecialchars()` and PDO prepared statements
- Passwords hashed with `password_hash()` (bcrypt)
- Role-based access control on every page
- Delete `generate_hash.php` and `setup_defaults.php` after first use
