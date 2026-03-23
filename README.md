# BimmerTech Firmware Download — Symfony App

A Symfony 7.4 application that reimplements the CarPlay / Android Auto MMI firmware download page and its API, with an admin panel for managing software versions.

---

## System Requirements

- PHP 8.1 or higher (tested on 8.3)
- Composer 2.x
- SQLite 3 (included with most PHP installations — no separate database server needed)

---

## Installation

### 1. Install dependencies

```bash
cd /path/to/bimmer-tech
composer install
```

### 2. Configure the environment

Copy `.env` to `.env.local` if you want to override any settings (optional for local development — defaults work out of the box):

```bash
cp .env .env.local
```

The app uses **SQLite** by default. No database server setup is required.

### 3. Create the database and run migrations

```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

### 4. Load the firmware version data

This imports all existing firmware versions from `data/softwareversions.json`:

```bash
php bin/console doctrine:fixtures:load --no-interaction
```

> **Warning:** This command clears the `software_version` table before loading. Only run it on a fresh installation.

Alternatively, you can use the raw SQL seed file (does not purge existing data):

```bash
sqlite3 var/data_dev.db < data/seed.sql
```

---

## Running the App

Use the Symfony CLI (recommended):

```bash
symfony server:start
```

Or the PHP built-in server:

```bash
php -S 127.0.0.1:8000 -t public/
```

The app will be available at **http://localhost:8000** (or the port shown in your terminal).

---

## Pages and URLs

| URL | Description |
|-----|-------------|
| `/carplay/software-download` | Customer firmware download page |
| `/api2/carplay/software/version` | Firmware version check API (POST) |
| `/admin` | Admin panel (login required) |
| `/admin/login` | Admin login page |

---

## Managing Software Versions (Admin Panel)

### Logging in

Go to **http://localhost:8000/admin**. You will be redirected to the login page.

Default credentials:
- **Username:** `admin`
- **Password:** `admin123`

> To change the password, generate a new hash and update `ADMIN_PASSWORD_HASH` in `.env.local`:
> ```bash
> php bin/console security:hash-password your-new-password
> ```

---

### Adding a New Firmware Version

1. Log in to the admin panel.
2. Click **Software Versions** in the left menu.
3. Click **Add New Firmware Version** (top right).
4. Fill in the fields:

| Field | What to enter | Example |
|-------|--------------|---------|
| **Variant Name** | The hardware variant. LCI variants **must** start with `LCI`. | `MMI Prime CIC` |
| **Software Version** | The full version string including the leading `v`. | `v3.3.8.mmipri.c` |
| **Version (without leading v)** | Auto-filled when you save — do not change unless necessary. | `3.3.8.mmipri.c` |
| **General Download Link** | The main Google Drive folder link for the update package. | `https://drive.google.com/...` |
| **ST Hardware Download Link** | Download link for ST-chip devices. Leave empty if not applicable. | `https://drive.google.com/...` |
| **GD Hardware Download Link** | Download link for GD-chip devices. Leave empty if not applicable. | `https://drive.google.com/...` |
| **Is Latest Version** | Check this **only** if this is the most recent firmware for this variant. Customers on this version will see "Your system is up to date!" | ✓ or ✗ |

5. Click **Save changes**.

---

### Marking a New Version as Latest

When you release a new firmware version:

1. Add the new version entry with **Is Latest Version** checked.
2. Find the previous latest version for the same variant and **uncheck Is Latest Version**.

This ensures customers on the old version are correctly shown the download link.

---

### Editing or Deleting a Version

- Click **Software Versions** in the left menu.
- Use the search box to find the version.
- Click the **Edit** (pencil) or **Delete** (trash) icon on the row.

---

## How the Version Matching Works

Customers enter:
- **Software Version** — their current firmware version (e.g. `3.3.6.mmipri.c`)
- **HW Version** — their hardware version string (e.g. `CPAA_2020.01.15`)

The app identifies the hardware family from the HW version pattern:

| HW Version Pattern | Hardware Family |
|--------------------|----------------|
| `CPAA_YYYY.MM.DD` | Standard, ST chip |
| `CPAA_G_YYYY.MM.DD` | Standard, GD chip |
| `B_C_YYYY.MM.DD` | LCI, CIC type |
| `B_N_G_YYYY.MM.DD` | LCI, NBT type |
| `B_E_G_YYYY.MM.DD` | LCI, EVO type |

The software version is then looked up in the database. Only entries matching the correct hardware family and LCI type are considered. The appropriate ST or GD download link is returned based on the hardware.

---

## Architecture Overview

```
src/
├── Controller/
│   ├── Api/SoftwareController.php         # POST /api2/carplay/software/version
│   ├── SoftwareDownloadController.php     # GET /carplay/software-download
│   └── Admin/
│       ├── DashboardController.php        # EasyAdmin dashboard
│       ├── SoftwareVersionCrudController.php  # CRUD for firmware versions
│       └── SecurityController.php         # Login/logout
├── DTO/
│   └── SoftwareCheckRequest.php           # Validated input DTO
├── Entity/
│   └── SoftwareVersion.php                # Doctrine entity
├── Repository/
│   └── SoftwareVersionRepository.php      # Case-insensitive version query
├── Service/
│   └── SoftwareVersionChecker.php         # Core matching logic (reusable)
├── Traits/
│   └── HwVersionPatternTrait.php          # HW version regex patterns (reusable)
└── DataFixtures/
    └── SoftwareVersionFixture.php         # Seed data loader
```

Controllers are thin — all business logic lives in `SoftwareVersionChecker`.
