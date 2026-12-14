# ICT Equipment Allocation and Tracking System

Web-based system for ICT inventory, equipment allocation, fault reporting, repairs and preventive maintenance.

Stack: HTML, CSS, JavaScript, Bootstrap 5, PHP, MySQL (XAMPP).

## Setup (XAMPP)

1. Copy this folder into `C:\xampp\htdocs\ict-amms` (or keep it in your current project folder and open it through Apache).
2. Start **Apache** and **MySQL** in XAMPP.
3. Open phpMyAdmin and import, in order:
   - `database/schema.sql`
   - `database/seed.sql`
4. If MySQL is not on the default root account with an empty password, edit `config/database.php`.
5. Browse to `http://localhost/ict-amms/` (adjust the folder name to match).

## Demo accounts

All seeded accounts use password `Admin@123`.

| Role | Email |
| --- | --- |
| Administrator | admin@ict.local |
| ICT Manager | manager@ict.local |
| Technician | tech@ict.local |
| Staff member | staff@ict.local |
| Procurement officer | procurement@ict.local |

## Modules

- User registration and role management
- Asset categories, departments and locations
- Asset registration with unique tags and serial numbers
- Assignment and transfer history
- Fault reporting and technician assignment
- Repair / maintenance history and costs
- Preventive maintenance schedules (overdue highlighted)
- Warranty tracking
- Dashboard, reports and audit trail
- Optional QR labels on the asset detail page
- Explainable AI decision support for allocations, fault classification, maintenance priority, usage, idle assets, repeat faults, redistribution and replacement review
- Staff can request category-based troubleshooting checks while drafting a fault report

AI recommendations and troubleshooting use transparent, local rules; they are advisory, require staff review, and do not use a trained model or automatically change asset records.

## Testing notes

The proposal test cases map to:

- Register asset / duplicate tag: Assets page
- Assign / return: Assignments page
- Transfer history: Transfers page
- Fault + technician: Fault reports and fault detail
- Complete repair: Fault detail “Complete repair”
- Role denial: sign in as staff and open `users.php`
- Overdue maintenance: Dashboard and Reports
