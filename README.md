# Barangay Certificate Request and Issuance System

A web-based system for **Barangay Bucandala IV, Imus City, Cavite**. Residents request barangay certificates online and track them. The clerk reviews, releases, reports and manages users. The Punong Barangay approves or rejects.

> This is a school project. The fees and accounts included are sample data.

**Repository:** <https://github.com/lance-molina/bcrs>

## Features

**Resident**
- Register and log in (the password rules are shown live on the form)
- Request a Barangay Clearance, Certificate of Residency or Certificate of Indigency, and see the fee before submitting
- Attach a proof file (JPG, PNG or PDF, up to 2 MB) to a request
- Request more copies of a certificate for different purposes (an open request with the same purpose is refused)
- Track the status of their own requests and read rejection remarks
- **Edit** a request while it is Pending (purpose and proof file) or **cancel** it
- **Delete** a Cancelled request
- **My Details:** change civil status, address and contact number

**Clerk**
- Dashboard: pending and approved counts, this month's releases and fees, and the latest activity
- Search the Pending and Approved lists by request number, resident or purpose
- Forward pending requests to the Punong Barangay, or reject them with remarks
- Print the certificate of an approved request
- Release a certificate and record the official receipt number, amount paid and claimant
- Release log with date and certificate type filters
- Monthly report of releases and fees per certificate type
- **Users:** residents and staff in two lists with search; open a resident to see their requests
- **Suspend or unsuspend** a resident account, or **delete** it (only when all of its requests are Cancelled)
- **Request details** page with the proof file and every decision
- **Activity log:** who added, changed or deleted what, and when, with search and a filter

**Punong Barangay (captain)**
- Approve forwarded requests, or reject them with remarks
- Open the proof file of a request

## Request status flow

```mermaid
flowchart LR
    S([Resident submits]) --> P[Pending]
    P -->|Resident edits| P
    P -->|Resident cancels| C[Cancelled]
    C -->|Resident deletes| X([Removed])
    P -->|Clerk rejects| R[Rejected]
    P -->|Clerk forwards| F[For Approval]
    F -->|Captain rejects| R
    F -->|Captain approves| A[Approved]
    A -->|Clerk releases| D[Released]
```

Cancelled, Rejected and Released are final. Decisions and releases are never edited or deleted.

## Built with

- PHP 8, **core PHP only** (no framework, no Composer packages)
- MySQL / MariaDB through PDO
- HTML, CSS and a little plain JavaScript (no framework)
- [Font Awesome Free](https://fontawesome.com/) icons and three fonts (Inclusive Sans, Bricolage Grotesque, IBM Plex Mono), all included in the project, so everything works without internet

## Requirements

- [XAMPP](https://www.apachefriends.org/) with PHP 8.0 or newer (the `fileinfo` extension is on by default)
- [Git](https://git-scm.com/), only if you clone the project

## Installation

1. **Put the code in the XAMPP web folder.** The folder must be named `bcrs`. In Git Bash:

   ```bash
   cd /c/xampp/htdocs
   git clone https://github.com/lance-molina/bcrs.git bcrs
   ```

   Without Git: on GitHub choose **Code > Download ZIP**, extract it, rename the folder to `bcrs`, and move it into `C:\xampp\htdocs\`.

2. **Start the servers.** Open the XAMPP Control Panel and start **Apache** and **MySQL**.

3. **Create the database.** Open <http://localhost/phpmyadmin>, click **Import**, choose `database/schema.sql`, then click **Import** (or **Go**).

   > **Warning:** this script deletes any existing database named `bcrs` and creates a new one.

4. **Load the demo records** (recommended for a demonstration). In phpMyAdmin, click **Import**, choose `database/reset_demo.sql`, then click **Import** (or **Go**). Import this file again before each demo to start from the same state. It also fills the activity log from the demo dates.

   > **Warning:** this script erases all accounts, requests, reviews, releases and activity in `bcrs`.

5. **Check the settings** in `includes/config.php`. The defaults match XAMPP: user `root`, empty password, port `3306`. Change them only if yours are different.

6. **Check the `uploads/` folder.** Proof files are saved there, so Apache must be able to write to it (it can on a normal XAMPP install). Importing `reset_demo.sql` does not remove uploaded files; delete them by hand if you want a clean folder.

7. **Open the system** at <http://localhost/bcrs/>.

## Quick test (5 minutes)

After step 7 above:

1. Log in as the **resident**, open **New Request**, choose a certificate and a purpose, attach a small picture as proof, tick the confirmation box and submit.
2. Open **My Requests** and use **Edit** on that request to change the purpose.
3. Log in as the **clerk**, open **Pending** and forward that request.
4. Log in as the **captain** and approve it.
5. Log in as the **clerk** again: open **Approved**, print the certificate, then record the release.
6. Check the **Release Log**, the **Monthly Report** and the **Activity** page.
7. In **Users**, open a resident and try **Suspend account**. Then try to log in as that resident (you land on the suspended page). Unsuspend the account again.

## Demo accounts

| Role | Email | Password |
|---|---|---|
| Clerk | `clerk@bucandala4.test` | `Clerk@123` |
| Punong Barangay | `captain@bucandala4.test` | `Captain@123` |
| Resident | `resident@bucandala4.test` | `Resident@123` |

`reset_demo.sql` adds a second resident, `maria@bucandala4.test`, with the password `Resident@123`. New residents can also register.

The login page shows the first three accounts in a small tray under the form: choose one to fill in the form, then press Log In. These accounts are for local testing only. Before any real use, set `SHOW_DEMO_LOGINS` to `false` in `login.php` and change the passwords (the comments in `database/schema.sql` show how to make a password hash).

## Project structure

```text
bcrs/
├── index.php              sends each user to the right page
├── register.php           resident registration
├── login.php              log in (all roles)
├── logout.php             log out
├── suspended.php          shown to a suspended account
├── proof.php              sends a proof file to the people allowed to see it
├── uploads/               proof files (random names; the browser cannot open this folder)
├── assets/
│   ├── css/style.css      styles and colors
│   ├── fonts/             the three fonts and their licences
│   ├── js/                small scripts: password eye button, password checklist,
│   │                      confirmation box, proof file check
│   ├── images/            seals, logo and the green wave backgrounds
│   └── vendor/fontawesome/  icons
├── database/
│   ├── schema.sql         tables and starting data
│   └── reset_demo.sql     demo records (erases existing data)
├── includes/              settings, database, login, CSRF, purposes, helpers, layout
│                          (functions.php holds the business logic, documented function by function)
├── resident/              resident pages (requests, edit, delete, My Details)
├── clerk/                 clerk pages (review, release, reports, users, activity)
└── captain/               Punong Barangay pages
```

## Database

Seven tables: `users`, `residents`, `certificate_types`, `certificate_requests`, `request_reviews`, `releases` and `activity_logs`.

- `users` has `is_suspended`; `residents`, `users` and `certificate_requests` have `last_updated` and `last_updated_by`; `certificate_requests` also has `added_by`, `proof_file` and `proof_original`.
- `activity_logs` stores one row for every insert, update and delete, written in the same transaction as the change. The name and role of the person are copied into the row, so it stays readable after an account is deleted.

## Security

- Passwords are stored only as hashes (`password_hash` and `password_verify`)
- Queries that use input are PDO prepared statements
- Forms that change data are protected with a CSRF token
- Every protected page checks the user's role on the server, and residents can only open their own requests
- Output is escaped with `htmlspecialchars`; text input is cleaned with `trim` and `stripslashes` (passwords are never changed)
- Status changes run in database transactions with row locking
- Uploads: the upload error code, the size and the real file type are checked; files get random names, are kept in a folder the browser cannot open, and are sent only through `proof.php` after a role and ownership check
- Delete and suspend actions use a confirmation page, a POST request with a CSRF token, and a rule check on the server
- A suspended account is logged out on its next request

## Troubleshooting

| Problem | What to check |
|---|---|
| "Cannot connect to the database" | MySQL is running, and `includes/config.php` has the right port and password |
| "Sorry, something went wrong" | `database/schema.sql` was imported. The Apache and PHP error logs show the reason |
| Proof file will not upload | The file is JPG, PNG or PDF and at most 2 MB, and the `uploads/` folder is writable |
| Pages look old after an update | Press **Ctrl+F5** in the browser |
| Icons, fonts or seals are missing | The `assets/images`, `assets/fonts` and `assets/vendor` folders were copied |
| Pages have no style, or links show "Not Found" | The folder is named `bcrs`. If not, change `BASE_URL` in `includes/config.php` |

## Credits

- Icons: [Font Awesome Free](https://fontawesome.com/license/free) (icons CC BY 4.0, fonts SIL OFL 1.1, code MIT). The license is in `assets/vendor/fontawesome/LICENSE.txt`.
- Fonts: [Inclusive Sans](https://fonts.google.com/specimen/Inclusive+Sans), [Bricolage Grotesque](https://fonts.google.com/specimen/Bricolage+Grotesque) and [IBM Plex Mono](https://www.ibm.com/plex/), all under the SIL Open Font License 1.1. The license of each is in `assets/fonts/`.
- The seals and logo belong to Barangay Bucandala IV and the City of Imus. They are used here for a school project.
