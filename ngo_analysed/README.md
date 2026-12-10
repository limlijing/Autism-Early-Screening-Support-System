# NGO Dashboard & Analytics Module (Module 4)

PHP + MySQL + Bootstrap code for the NGO Administrator side of AESS.
Every page has comments written for beginners: read each file from top to bottom.

## 1. What each file does (and which DFD process it is)

| DFD process | File | What it does |
|---|---|---|
| Account Management (tab 1) | `accounts.php`, `account_view.php` | List of parents and children with their role, search by name or Child ID, View details (view only) |
| 6.2 Filter Screening Records | `records.php` | Filter screening records by date and risk level |
| 6.3 Review Screening History | `history.php` | Choose a child, see the screenings, then the answers |
| 6.4 Monitor and Analyse Screening Data (tab 2: Statistics) | `dashboard.php` | Number cards, charts, high-risk children, activity statistics |
| 6.5 Generate Report | `report.php`, `report_view.php`, `report_export.php`, `includes/report_data.php` | Choose type / format / dates, save the report record, show it (PDF) or download it (Excel) |
| 6.6 Send Recommendation Note | `notes.php`, `parent_side/show_recommendation_notes.php` | Write a note for a parent; the parent sees it after the M-CHAT-R result |
| Shared | `includes/db.php`, `auth.php`, `functions.php`, `header.php`, `footer.php`, `assets/ngo.css` | Database connection, login check, helper functions, page layout, colours |
| Database | `sql/module4_setup.sql`, `sql/module4_sample_data.sql` | Tables and example data |

## 1b. Pages of the NGO dashboard (same as the Figma)

* **Report Management** has two tabs: **Account Management** (`accounts.php`) and **Statistics** (`dashboard.php`).
* The left menu also has Screening Records, Screening History, Reports and Recommendation Notes.
* The screening questions can no longer be modified from the NGO pages.

## 2. How to set it up (Laragon)

1. Copy the whole `ngo` folder into `C:\laragon\www\Autism-Early-Screening-Support-System\`.
   You may rename the folder (for example `ngo_analysed`). All links are relative, so the name does not matter.
   Keep the sub-folders `includes`, `assets`, `sql` and `parent_side` exactly as they are.
2. Start Laragon (Start All).
3. Open phpMyAdmin or HeidiSQL and import `sql/module4_setup.sql`, then `sql/module4_sample_data.sql`.
   (The sample data is only for testing. Do not import it when your team already has real data.)
   The sample data uses the 20 official M-CHAT-R questions. The NGO pages do not edit the questions any more:
   they are changed only in the database (for example with `sql/update_questions_to_mchat_r.sql`).
4. Open `includes/db.php` and check the 4 settings (database name, user, password).
5. Open `http://localhost/Autism-Early-Screening-Support-System/ngo/dev_login.php`.
   It logs in as `admin1` and opens the dashboard.

Do NOT open `ngo.css` in the browser: a browser always shows a CSS file as plain text.
Open `dashboard.php` instead. The page loads the CSS by itself.

## 3. Connect your real admin login

`includes/auth.php` only checks one thing: `$_SESSION['Ausername']` must exist.
In your real `auth/admin_login.php`, after the password is correct, write:

```php
session_start();
$_SESSION['Ausername'] = $username;      // the administrator's username
header('Location: ../ngo/dashboard.php');
```

Then change `LOGIN_PAGE` in `includes/auth.php` and the redirect in `logout.php` to `../auth/admin_login.php`,
and delete `dev_login.php`.

## 4. Show the notes to the parent (Business Rule 16)

In the page that shows the M-CHAT-R result, after the risk result, add:

```php
require_once '../ngo/parent_side/show_recommendation_notes.php';
showRecommendationNotes($pdo, $screeningId, $_SESSION['Pemail']);
```

(`$screeningId` is the screening being shown and `$_SESSION['Pemail']` is the logged-in parent's email.
Use the names your own pages use.) The note status changes from Sent to Read.

## 5. If your teammates' tables or columns have other names

This module uses the names from the Local ERD:
`Parent(Pemail, Pname)`, `Child(ChildID, Cname, CPemail)`, `Screening(ScreeningID, SChildID, SscreeningDate)`,
`Screening_Result(SRScreeningID, SRscore, SRriskLevel)`, `Screening_Answer(SAScreeningID, SAQuestionID, SAanswerValue)`,
`Activity_Progress(ActivityStatus, UpdateDateTime)`.
If the real names are different, use "Find in files" (Ctrl + Shift + F in VS Code) and replace the names in the SQL queries.
All queries are written in plain SQL near the top of each page, so they are easy to find.
Table names are case sensitive on some servers, so keep the capital letters exactly as written.

## 6. The same 4 steps in every page

1. `require` the shared files (login check, database, helpers).
2. If a form was sent (`$_SERVER['REQUEST_METHOD'] === 'POST'`): check the CSRF token, validate the data, save it with a prepared SQL statement, then redirect.
3. Run the SELECT queries that the page needs.
4. Include `header.php`, print the HTML with the data, include `footer.php`.

## 7. Business rules in the code

| Rule | Where |
|---|---|
| 1 Administrator must log in | `includes/auth.php` |
| 9 Parent and child records are view only (MyKid hidden except the last 4 digits) | `accounts.php`, `account_view.php` |
| 8 Records are view only | `records.php`, `history.php` have no edit or delete code |
| 11 Start date not later than end date | `dashboard.php`, `records.php`, `report.php` |
| 12, 13 Report type, format, dates, one administrator | `report.php` |
| 14 Answers shown only in a child's history | `history.php` |
| 15, 17 Note to one parent, linked to one screening | `notes.php` |
| 18 Delivery status recorded | `notes.php` (Sent), `parent_side/...` (Read) |

## 7b. M-CHAT-R scoring rule (important for the Screening module)

An answer counts as **at risk** when it is **No** for every question except questions **2, 5 and 12**, where **Yes** is at risk.
The total number of at-risk answers is the score: Low 0 to 2, Moderate 3 to 7, High 8 to 20.
The sample answers in `module4_sample_data.sql` follow this rule.

## 8. Things to know

* **PDF:** the report page opens a clean page and the browser's print window. Choose "Save as PDF". No extra library is needed.
* **Excel:** the file is a `.csv`, which Excel opens directly. A real `.xlsx` needs the PhpSpreadsheet library.
* **Charts and design:** Bootstrap and Chart.js load from the internet (CDN), so the computer needs internet.
* **Question wording:** the history page shows the current question text. If you edit a question after screenings were completed, old histories show the new wording. To avoid this, save a copy of the text in `Screening_Answer`.
* **Delivery status Failed:** notes are saved inside the system, so the status is Sent or Read. Failed is kept for the ERD and can be used if you add real email later.

## 9. Testing done

The code was run on PHP 8.3 and MariaDB 10.11 with 26 automatic checks (login, every page, adding / editing / deleting questions, the business rules, notes, PDF page, CSV download and the parent-side note). All passed.
