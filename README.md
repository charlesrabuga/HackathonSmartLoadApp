# GRC Teacher Load Management System
### Global Reciprocal Colleges — v2.0 (CSV Import + One-Click Assign)

---

## How It Works — 4 Steps

```
[1] Import teachers.csv  →  [2] Import subjects.csv  →  [3] Click Auto-Assign  →  [4] View Report
```

No manual data entry. No CRUD forms. Just upload CSVs and let the algorithm do the work.

---

## Installation

**Requirements:** PHP 7.4+, MySQL 5.7+ / MariaDB 10.3+, Apache/Nginx (XAMPP/WAMP works)

### 1. Deploy
Copy the `grc-tms/` folder into your web server root:
- XAMPP: `C:/xampp/htdocs/grc-tms/`
- WAMP: `C:/wamp/www/grc-tms/`
- Linux: `/var/www/html/grc-tms/`

### 2. Install database
Open: `http://localhost/grc-tms/install.php`

Enter database credentials and click **Install System**.
This creates the database, all 6 tables, views, and an admin account.

### 3. Login
Open: `http://localhost/grc-tms/login.php`
- Username: `admin`
- Password: `admin123`

---

## The 4-Step Workflow

### Step 1 — Import Teachers (`import.php`)
Upload `sample_teachers.csv` (included) or create your own.

**Required columns:** `employee_id`, `full_name`
**Recommended:** `expertise` (pipe-separated), `available_days` (pipe-separated)

```csv
employee_id,full_name,email,department,position,max_units,expertise,available_days,time_start,time_end
GRC-001,Dr. Maria Santos,msantos@grc.edu.ph,Computer Studies,Professor,21,Computer Science|IT,Monday|Wednesday|Friday,07:00,20:00
```

- **expertise** — pipe-separated subject areas: `Computer Science|Mathematics`
- **available_days** — pipe-separated days: `Monday|Tuesday|Wednesday|Thursday|Friday`
- **time_start / time_end** — 24-hour format: `07:00` and `20:00`

### Step 2 — Import Subjects & Schedules (`import.php`)
Upload `sample_subjects.csv` (included) or create your own.

Each row = one subject section (same subject code can appear multiple times for multiple sections).

```csv
subject_code,subject_name,units,subject_area,year_level,semester,section,days,time_start,time_end,room,prerequisites
CS101,Introduction to Computing,3,Computer Science,1st Year,1st Semester,CS1A,MWF,08:00,09:00,Room 101,None
CS101,Introduction to Computing,3,Computer Science,1st Year,1st Semester,CS1B,TTh,09:00,10:30,Room 102,None
```

**Day patterns supported:** `MWF`, `TTh`, `MW`, `WF`, `MTWThF`, `Sat`, `TF`

### Step 3 — Auto-Assign (`assign.php`)
Click the big **▶ Auto-Assign** button. Done.

The algorithm:
1. **Expertise match** — teacher's area matches subject area (+50 pts)
2. **Load balance** — prefers teacher with more remaining capacity (+30 pts)
3. **Availability check** — teacher available on all schedule days & within time window
4. **Conflict check** — no double-booking for same time slot
5. **Unassigned** — flagged if no eligible teacher found

### Step 4 — View Report (`report.php`)
- Per-teacher load breakdown with rationale for each assignment
- Overload flags (> 21 units default policy)
- Print to PDF via browser
- Export to Excel-ready CSV

---

## File Structure

```
grc-tms/
├── install.php           — One-time database setup wizard
├── login.php             — Authentication
├── logout.php
├── index.php             — Dashboard with workflow progress
├── import.php            — CSV upload (teachers + subjects)
├── assign.php            — Auto-assignment engine + results
├── report.php            — Load assignment report (printable)
├── teachers.php          — Read-only teacher roster view
├── subjects.php          — Read-only schedule view
├── export.php            — CSV download handler
├── config.php            — DB config + helper functions
├── functions.php         — Import logic + algorithm + reports
├── includes/
│   ├── header.php        — Sidebar, topbar, session
│   └── footer.php
├── assets/
│   ├── css/style.css     — Complete design system (white/red theme)
│   └── js/app.js         — Drag-drop, search, load bars
├── grc_tms_schema.sql    — Standalone SQL schema + views
├── sample_teachers.csv   — 8 sample faculty records
└── sample_subjects.csv   — 20 sample sections across 12 subjects
```

---

## Database Tables

| Table | Purpose |
|-------|---------|
| `users` | Login accounts |
| `teachers` | Faculty roster |
| `teacher_expertise` | Subject areas per teacher |
| `teacher_availability` | Day/time availability windows |
| `subjects` | Subject catalog |
| `schedules` | Class sections (subject + time + room) |
| `assignments` | Teacher-to-section links with rationale |

## Database Views

| View | Purpose |
|------|---------|
| `v_teacher_load` | Live unit total + load status per teacher |
| `v_assignment_report` | Full joined report for all assignments |
| `v_unassigned` | All sections without a teacher |
| `v_match_quality` | Expertise match % statistics |

---

## Assignment Rationale Codes

| Code | Meaning |
|------|---------|
| `expertise_match` | Teacher's expertise area matched the subject area |
| `availability_only` | No expertise match; assigned by best available + load |
| `manual_override` | Program Chair overrode the algorithm (reason recorded) |

---

## Load Policy

| Threshold | Status |
|-----------|--------|
| ≤ 21 units | Normal |
| 22–27 units | Over Policy (flagged) |
| > 27 units | Overload (flagged in red) |

*Configurable in `config.php` via `POLICY_MAX_UNITS` and `POLICY_OVERLOAD`.*

---

*Global Reciprocal Colleges · Academic Year 2024-2025*
