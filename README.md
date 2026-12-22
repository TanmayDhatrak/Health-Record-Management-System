# Health Record Management System

A web application for running a hospital's records: patients, medical records, prescriptions, laboratory, surgery, pharmacy stock, staff and payroll. Written in plain PHP and MySQL with no framework and nothing to download, so it runs on a standard XAMPP installation.

## What it does

- **Patients:** register, search, discharge, transfer to another hospital, start a new visit. Each visit is kept, and allergies are shown wherever care is given.
- **Clinical work:** medical records, vitals, laboratory requests and results, surgery schedule.
- **Prescriptions and pharmacy:** a doctor prescribes, a pharmacist dispenses, and stock goes down in the same step. Low stock is flagged.
- **Administration:** staff accounts, departments, equipment, vendors, accounts, payroll and payslips.
- **Every list** can be searched, printed and exported as CSV.
- **Audit log:** who opened or changed which file, and when.

## Roles

| Role | Can work with |
|---|---|
| Admin | Everything |
| Doctor | Patients, records, prescriptions, vitals, lab requests, surgery |
| Nurse | Patients and vitals; reads records, prescriptions, lab and surgery |
| Lab technician | Lab results and vitals |
| Pharmacist | Dispensing, medicines and categories |
| Accountant | Accounts, payroll, vendors |

Everyone sees their own profile and payslips. Change the table in `config/permissions.php`.

## Install with XAMPP

Tested with XAMPP 8.2 (PHP 8.2, MariaDB 10.4). PHP 8.1 is the minimum.

1. Copy this folder to `C:\xampp\htdocs\HRMS`.
2. Start Apache and MySQL in the XAMPP control panel.
3. If your database has a password, copy `.env.example` to `.env` and fill it in.
4. In the project folder, run one of these:

   ```
   C:\xampp\php\php.exe database\install.php --demo
   C:\xampp\php\php.exe database\install.php --admin=you@example.com
   ```

   The first adds made-up data and demo accounts. The second makes an empty system with one administrator.
5. Open <http://localhost/HRMS/>.

You can also create an empty database called `hrms` in phpMyAdmin and import `database/schema.sql`, then `database/demo.sql`.

### Demo accounts

All use the password `Password@123`. Never use demo data on a real installation.

| Sign in with | Role |
|---|---|
| `admin@mail.com` | Admin |
| `YDS7L` | Doctor |
| `N4RSE` | Nurse |
| `BKTWQ` | Lab technician |
| `PH4RM` | Pharmacist |
| `5VIFT` | Accountant |

## How the code is organised

```
public/      the only folder the browser needs: index.php, CSS, JS
app/Core/    routing, sign-in, permissions, database, forms, lists
app/Controllers/  one class per area
app/Views/   HTML templates
config/      routes, permissions, and definitions of the simple tables
database/    schema, demo data, installer
storage/     logs and uploaded photos
tests/       end-to-end tests
```

Every request enters through `public/index.php`. `App\Core\App` checks the route, sign-in, permission and form token before any page code runs, so a new page cannot forget them. A route with no permission does not work.

To add a simple table with list, add, edit and delete pages, describe it in `config/resources.php`.

## Tests

```
C:\xampp\php\php.exe tests\run.php
```

This starts the app on two spare ports with two temporary databases and tries every route with every role, plus the main workflows. MySQL must be running. Your own data is not used.

## Before using it with real patients

This is a learning project. It has not had an independent security review and makes no claim to meet health-data law such as HIPAA or GDPR. At the least, a real installation would need HTTPS, a database user with a password, `public/` as the web root, backups, and legal advice.
