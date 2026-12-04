# Barangay Certificate Request and Issuance System

A web-based system for **Barangay Bucandala IV, Imus City, Cavite**. Residents request barangay certificates online and track them. The clerk reviews, releases and reports. The Punong Barangay approves or rejects.

> This is a school project. The fees and accounts included are sample data.

## Features

**Resident**
- Register and log in
- Request a Barangay Clearance, Certificate of Residency or Certificate of Indigency, and see the fee before submitting
- Request more copies of a certificate for different purposes (an open request with the same purpose is refused)
- Track the status of their own requests and read rejection remarks
- Cancel a request while it is still Pending

**Clerk**
- Dashboard showing pending requests, approved requests, and this month's releases and fees
- Forward pending requests to the Punong Barangay, or reject them with remarks
- Print the certificate of an approved request
- Release a certificate and record the official receipt number, amount paid and claimant
- Release log with date and certificate type filters
- Monthly report of releases and fees per certificate type

**Punong Barangay (captain)**
- Approve forwarded requests, or reject them with remarks

## Request status flow

```mermaid
flowchart LR
    S([Resident submits]) --> P[Pending]
    P -->|Resident cancels| C[Cancelled]
    P -->|Clerk rejects| R[Rejected]
    P -->|Clerk forwards| F[For Approval]
    F -->|Captain rejects| R
    F -->|Captain approves| A[Approved]
    A -->|Clerk releases| D[Released]
```

Cancelled, Rejected and Released are final.

## Built with

- PHP 8 (no framework)
- MySQL / MariaDB through PDO
- HTML, CSS and a little JavaScript (no framework)
- [Font Awesome Free](https://fontawesome.com/) icons and three fonts (Inclusive Sans, Bricolage Grotesque, IBM Plex Mono), all included in the project, so everything works without internet

## Requirements

- [XAMPP](https://www.apachefriends.org/) with PHP 8.0 or newer
- [Git](https://git-scm.com/), only if you clone the project

## Installation

1. **Put the code in the XAMPP web folder.** The folder must be named `bcrs`. In Git Bash:

   ```bash
   cd /c/xampp/htdocs
   git clone <repository-url> bcrs
   ```

   Without Git: on GitHub choose **Code > Download ZIP**, extract it, rename the folder to `bcrs`, and move it into `C:\xampp\htdocs\`.

2. **Start the servers.** Open the XAMPP Control Panel and start **Apache** and **MySQL**.

3. **Create the database.** Open <http://localhost/phpmyadmin>, click **Import**, choose `database/schema.sql`, then click **Import** (or **Go**).

   > **Warning:** this script deletes any existing database named `bcrs` and creates a new one.

4. **Load the demo records** (recommended for a demonstration). In phpMyAdmin, click **Import**, choose `database/reset_demo.sql`, then click **Import** (or **Go**). Import this file again before each demo to start from the same state.

   > **Warning:** this script erases all accounts, requests, reviews and releases in `bcrs`.

5. **Check the settings** in `includes/config.php`. The defaults match XAMPP: user `root`, empty password, port `3306`. Change them only if yours are different.

6. **Open the system** at <http://localhost/bcrs/>.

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
├── assets/
│   ├── css/style.css      styles and colors
│   ├── fonts/             the three fonts and their licences
│   ├── js/                password-toggle.js (the eye button on password fields)
│   ├── images/            seals, logo and the green wave backgrounds (waves.svg, waves-corner.svg)
│   └── vendor/fontawesome/  icons
├── database/
│   ├── schema.sql         tables and starting data
│   └── reset_demo.sql     demo records (erases existing data)
├── includes/              settings, database, login, CSRF, helpers, layout
├── resident/              resident pages
├── clerk/                 clerk pages
└── captain/               Punong Barangay pages
```

The design decisions and the demo script are in [DESIGN.md](DESIGN.md).

## Database

Six tables: `users`, `residents`, `certificate_types`, `certificate_requests`, `request_reviews` and `releases`.

## Security

- Passwords are stored only as hashes (`password_hash` and `password_verify`)
- Queries that use input are PDO prepared statements
- Forms that change data are protected with a CSRF token
- Every protected page checks the user's role on the server
- Output is escaped with `htmlspecialchars`
- Status changes run in database transactions with row locking

## Troubleshooting

| Problem | What to check |
|---|---|
| "Cannot connect to the database" | MySQL is running, and `includes/config.php` has the right port and password |
| "Sorry, something went wrong" | `database/schema.sql` was imported. The Apache and PHP error logs show the reason |
| Pages look old after an update | Press **Ctrl+F5** in the browser |
| Icons, fonts or seals are missing | The `assets/images`, `assets/fonts` and `assets/vendor` folders were copied |
| Pages have no style, or links show "Not Found" | The folder is named `bcrs`. If not, change `BASE_URL` in `includes/config.php` |

## Credits

- Icons: [Font Awesome Free](https://fontawesome.com/license/free) (icons CC BY 4.0, fonts SIL OFL 1.1, code MIT). The license is in `assets/vendor/fontawesome/LICENSE.txt`.
- Fonts: [Inclusive Sans](https://fonts.google.com/specimen/Inclusive+Sans), [Bricolage Grotesque](https://fonts.google.com/specimen/Bricolage+Grotesque) and [IBM Plex Mono](https://www.ibm.com/plex/), all under the SIL Open Font License 1.1. The license of each is in `assets/fonts/`.
- The seals and logo belong to Barangay Bucandala IV and the City of Imus. They are used here for a school project.
