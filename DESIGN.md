# BCRS Final Exam Design Specification

## Product Goal

The Barangay Certificate Request and Issuance System (BCRS) is a local PHP/XAMPP application for requesting, reviewing, approving, printing and releasing barangay certificates for Barangay Bucandala IV, City of Imus, Cavite.

The exam demo must be reliable, easy to operate, formal, and understandable in 8 to 10 minutes. It is a portfolio-quality refinement of the existing feature set, not a redesign with new major features.

## Changes from the Project Handoff

| Handoff | Now | Reason |
|---|---|---|
| R8: no new request of the same certificate type while one is Pending, For Approval or Approved | Blocked only when the **purpose is also the same** | A resident may need several copies for different purposes |
| No libraries | Font Awesome Free icons and three open-licence fonts, all saved inside the project | Requested for the design. Nothing is loaded from the internet |
| Login demo box lists the credentials as text | Each demo account is a button that fills in the log in form; the person still presses Log In | Faster demo. Nothing is bypassed |
| Pending and For Approval lists have no marker | The first row is tagged "Oldest" (clerk) or "Waiting longest" (captain) when there is more than one request | Shows what to handle first |
| Reject box always visible in every row | A **Reject…** button opens the same reason box (a native `<details>`) | Quieter rows. The form, its fields and the server checks are unchanged |
| Two seals and the full title in the header, a green-and-blue menu bar with arch tabs | One sticky bar: barangay seal, "Barangay Bucandala IV" and the system name, the menu, the user. The Lungsod ng Imus seal and the City of Imus logo moved to the footer | Calmer, always the same height |

Everything else in the handoff still applies. The database schema is unchanged.

## Users and Roles

| Role | Main responsibility | Demo account |
|---|---|---|
| Resident | Create and cancel requests; track status | `resident@bucandala4.test` |
| Clerk | Forward or reject requests, print certificates, record releases, view reports | `clerk@bucandala4.test` |
| Captain (Punong Barangay) | Approve or reject forwarded requests | `captain@bucandala4.test` |

The student and the Professor share these three accounts. Normal authentication remains in place. The credentials are for local demo use only.

## Core Workflow

1. A resident logs in and opens **My Requests**.
2. The resident submits a request with a certificate type and a purpose.
3. The request becomes **Pending**. The resident may cancel it while it is Pending (**Cancelled**).
4. The clerk reviews it:
   - Forward it to the captain, or
   - Reject it with remarks.
5. A forwarded request becomes **For Approval**.
6. The captain approves or rejects it:
   - Approval changes it to **Approved**.
   - Rejection changes it to **Rejected** with remarks.
7. The clerk opens the certificate of the Approved request and **prints** it.
8. The clerk **records the release**: OR number, amount paid and claimant name.
9. The request becomes **Released**.

Print comes before release: the certificate view opens only while a request is Approved.

The final demo shows the complete successful path and at least one visible rejection.

## Duplicate Requests

- A resident may have several open requests for the same certificate type when the purposes differ.
- A request is refused when one with the **same type and the same purpose** is Pending, For Approval or Approved.
- Capital letters, extra spaces and line breaks do not make a purpose different.
- After a request is Released, Rejected or Cancelled, the same type and purpose may be requested again.

## Seed Demo Data

`database/reset_demo.sql` puts the database back to a known state without changing the schema. It **deletes all existing data** first (with `DELETE`, so it also works in phpMyAdmin with foreign key checks on). Dates are counted back from the moment it runs, so "this month" is never empty.

| Records | Contents |
|---|---|
| Pending | 3 |
| For Approval | 2 |
| Approved | 2 |
| Released | 3 (2 this month, 1 last month) |
| Rejected | 2 (1 by the clerk, 1 by the captain) |
| Cancelled | 1 |
| Residents | Juan Dela Cruz (`resident@…`), Maria Santos (`maria@bucandala4.test`, same password) |
| Staff | Barangay Clerk, Sample Captain |

All people and addresses are fictional.

## Information Architecture

### Shared

- Full system title
- Barangay branding in the header; the Lungsod ng Imus seal and the City of Imus logo in the footer
- Role-specific navigation with the current page marked
- Session name and role
- Log out
- Flash success and error messages

### Resident

- My Requests
- New Request
- Cancel a Pending request

### Clerk

- Dashboard
- Pending Requests
- Approved Requests
- Printed Certificate
- Release Certificate
- Release Log
- Monthly Report

### Captain

- For Approval (one page, which is also the captain's home page)

## Screen Requirements

### Login and Register

- No menu and no header bar on these two pages: one white card centred on the page, 420 px wide (Register 480 px), with the barangay seal, the title and a short grey line
- Fields are 44 px high and the button spans the card
- Under the Log In card, a **demo tray** (a `<details>`, closed until opened) shows the resident, clerk and captain accounts
- Each account in the tray is a button. It copies the email and password into the form and puts the cursor in the password field. Nothing is sent until the person presses Log In, and the server checks the password as usual.
- `SHOW_DEMO_LOGINS` at the top of `login.php` hides the tray and its small script; set it to `false` before any real use
- Clear error and flash messages
- No role-impersonation shortcut or special login bypass
- The demo tray starts **closed** (one slim bar); the seal is 84 px and the heading 2.1 rem
- **Register password help** (`assets/js/password-checklist.js`): under Password, three rules (8 or more characters, an uppercase letter, a lowercase letter) each with an icon and the same words: grey empty circle before typing, then a green check (`#0a5e2e`) or a red x (`#9b1c1c`). Under them a 4-bar strength meter and a word: Weak (red, a rule is missing), Fair (amber, all three rules), Good (green, plus a digit or a symbol), Strong (dark green, plus a second extra: digit, symbol or 12 or more characters). Under Confirm password: "Passwords match" or "Passwords do not match yet". State is always icon + words, never colour alone. The same rule is checked on the server (`password_problem()`); without JavaScript a plain hint shows.

### Dashboard

- The clerk dashboard keeps four summary cards in two groups:
  - Waiting for action: Pending requests, Approved waiting for release
  - This month: Released this month, Fees collected this month
- Each card is a link to its page (Pending, Approved, Release Log, Monthly Report). It shows the name of the figure in small capitals, the figure in large type, a small icon in a round well and an arrow in the corner. On hover the card rises 2 px and the arrow moves.
- Every page starts with the same heading block: the title and one grey line on the left, the main action (for example **+ New Request**) on the right
- The captain list shows the request forwarded the longest ago first
- The resident list shows the resident's own requests and current status

### Resident Request Form

- **Purpose is a drop-down** that lists the purposes of the chosen certificate type (for example Employment, Business permit for a Barangay Clearance). **Others** is the last choice of every list and the only one that opens a "Describe your purpose" box (200 characters). The server checks that the choice belongs to the chosen type, so a hand-made request cannot skip the list. The saved purpose is the chosen text, so the duplicate rule (same type and same purpose) is unchanged. The lists are in `resident/request_new.php`.

- Certificate type, with its fee
- Purpose
- A checkbox before Submit: "I confirm that the details I gave are true. I understand that a false request may be rejected." Required on the server.
- Field guidance and server-side validation, including the duplicate rule above
- Confirmation message and return to My Requests after success

### Review and Approval

- **Confirmation box** (`assets/js/confirm.js`, a native `<dialog>`) before Cancel (resident), Forward (clerk), Approve (captain) and Release Certificate (clerk). It names the request, the focus starts on **Go back** so Enter never confirms by accident, Escape or a click outside goes back, and the red or navy button repeats the action name. The forms are unchanged and submit normally after Yes; without JavaScript they submit at once. Reject needs a reason, so it has no box.
- Pending and Approved lists start with a **search box** (label "Search pending requests", Search and Clear buttons). It looks in the request number, the resident's name and the purpose (`LIKE`), uses GET (`q`) and shows how many requests match, or an empty message.
- The clerk can forward or reject directly from the pending table
- The captain can approve or reject directly from the approval table
- **Reject…** is a small red-outlined button in each row. It opens the reason box, which has a visible label: "Reason (required to reject)". It works with the keyboard (Enter or Space on the button).
- When a rejection fails validation, the page comes back with that row's box already open and the message beside it
- Rejection remarks are required and limited to 200 characters
- No pop-up windows are needed to change a status
- When a list holds more than one request, its first row has an amber edge and a tag: "Oldest" on Pending Requests, "Waiting longest" on the captain's list (forwarded the longest ago). One request alone is not tagged.
- The resident sees the reason under the Rejected badge, in a very light red note with a thin outline

### Release and Certificate

- Only Approved requests open for printing and release
- Release records the OR number, amount paid and claimant name
- A Released request cannot be released twice
- The certificate prints on one A4 portrait page
- On screen it is a white A4-shaped sheet with a shadow on the grey page, with the Print and Back buttons centred above it
- It shows both seals, the official heading, "Certificate No." (the request number), the resident's name and address, the purpose, the issue date and one signature line for the Punong Barangay, inside a double navy frame
- It carries the line "SAMPLE: school demonstration only. Not an official document."
- Buttons and navigation are hidden when printing

### Reports

- **Activity** (`clerk/activity.php`, a button on the Release Log page): a table of who submitted, forwarded, approved, rejected or released a request, and when, newest first, latest 200. Read only. Cancelled requests are not listed.
- The Release Log filters by date range and certificate type, oldest first
- The printed Release Log states the date range and type, and leaves out the filter form and buttons
- The Monthly Report has one row per certificate type, including zero values
- Totals use the recorded amounts paid
- Clear empty states and print-friendly tables
- The Release Log and Monthly Report print on A4 portrait with 14 mm margins, and every table ends with a line. The how-to line under their titles is not printed. The certificate sets its own margins.

## Visual Direction

A calm, formal barangay-government look. The page is a neutral white and slate canvas. The blue and green of the City of Imus appear only where they mean something: **navy** for actions and for the page you are on, **emerald** for "done" and for the "this month" figures.

- Plain CSS in `assets/css/style.css`; no Bootstrap, Tailwind or JavaScript framework
- Font Awesome Free 7 (solid style) in `assets/vendor/fontawesome/`, and three fonts in `assets/fonts/`, so everything works offline
- Laptop-first layout that also works at phone width
- Hairlines before shadows: cards have a 1 px line; a soft shadow appears only when something lifts (hover) or is the main thing on the page (login card, certificate sheet)
- **Wave background**, taken from the reference landing page and green only: three layers `#1EBC61`, `#009C41`, `#007C21` on cream `#F0EBD9`. `assets/images/waves.svg` is the full picture behind Log In and Register (`body.is-auth`, fixed, cover; the demo tray is a solid white surface with a solid border and 0.875 rem text so it stays readable). `assets/images/waves-corner.svg` is a small top-right corner of the same three greens behind every other page (`body:not(.is-auth)::before`), hidden when printing. The pages inside keep the neutral canvas so tables stay calm.
- Motion: one strong ease-out curve (`--ease`), buttons press to 0.97 on `:active`, hover lifts only for mouse users (`hover: hover`), and `prefers-reduced-motion`, `prefers-reduced-transparency` and `prefers-contrast` are respected
- The earlier **arch** shape and the light-green surfaces are retired

### Palette

| Name | Value | Use |
|---|---|---|
| Canvas | `#f8f9fb` | Page background |
| Surface | `#ffffff` | Cards, tables, header |
| Subtle | `#f2f4f7` | Table headings, hover on the menu |
| Ink primary | `#0f172a` | Body text, headings |
| Ink secondary | `#475569` | Labels, menu links |
| Ink muted | `#64748b` | Hints (never on the Subtle grey) |
| Hairline | `rgba(15,23,42,.08)` | Card and table lines |
| Strong line | `rgba(15,23,42,.16)` | Input and button borders |
| Navy | `#11186b` (hover `#1b2594`, soft `#eef0fd`) | Main buttons, active menu link, focus ring |
| Emerald | `#0d8a43` (text `#0a5e2e`, soft `#ecfdf3`) | Approved, success, "this month" icons |
| Danger | `#c62828` (text `#9b1c1c`, soft `#fef2f2`) | Errors, Reject, Cancel |
| Warning text | `#8a4b00` on `#fffbeb` | Pending progress mark, "Oldest" tag |

All colours are variables at the top of the stylesheet.

### Type

Self-hosted from `assets/fonts/`. Each has its licence file beside it (SIL Open Font Licence 1.1).

| Font | Used for |
|---|---|
| Inclusive Sans | Text and buttons (15 px, line height 1.55) |
| Bricolage Grotesque | Headings and the large dashboard figures |
| IBM Plex Mono | Request numbers, dates, amounts and OR numbers, so digits line up |
| Cambria, then Georgia | Only the printed certificate (fonts that come with Windows) |

The peso sign comes from IBM Plex Mono in tables and from Bricolage Grotesque in headings and text (Inclusive Sans does not have it).

### Branding

| File | Where |
|---|---|
| `assets/images/Bucandala_IV_Logo.png` | Header (34 px), login card (84 px), certificate, browser tab |
| `assets/images/Flag_of_Imus_Cavite_Logo.png` (the "Lungsod ng Imus" seal) | Footer (28 px), certificate |
| `assets/images/City_of_Imus_Logo.png` | Footer (40 px; the logo is tall and narrow) |

Logos sit on white, small, never as large backgrounds. The two seals are cropped alike and shown at the same size on the certificate. The barangay seal reads "BUKANDALA IV" and is used as supplied; the system text says "Bucandala IV".

The header is one bar, 64 px high: seal and two-line name on the left ("Barangay Bucandala IV" over the system name), the menu in the middle, the signed-in person and Log out on the right. The footer is one quiet row.

### Status Badges

The word is the signal, in dark ink, so it is readable on any background. There is no fill, no pill and no icon. The four steps of a request each get a small progress mark (four short bars) in front of the word, because those statuses really are a sequence. The two endings are drawn differently, because they are not steps.

| Status | Treatment |
|---|---|
| Pending | Word + 1 of 4 bars filled (amber) |
| For Approval | Word + 2 of 4 bars filled (navy) |
| Approved | Word + 3 of 4 bars filled (green) |
| Released | Word + 4 of 4 bars filled (dark green) |
| Rejected | Outlined "stamp": monospace word, red text, 1.5 px red border, 3 px corners. No bars. |
| Cancelled | Plain grey word, medium weight. No bars. |

Markup: `<span class="badge badge-pending"><span class="steps" data-step="1" aria-hidden="true"><i></i>x4</span>Pending</span>`. Rejected and Cancelled have no `.steps`. The bars are hidden from screen readers; the word carries the meaning.

Why: the earlier pastel pill with a coloured icon said the same thing four times (fill, border, icon, word), used a pill shape found nowhere else in the interface, and gave six unrelated hues equal weight, so nothing looked like a stage of a process. The new badge uses one signal per fact: the bars show where the request is, the stamp shows it was refused, grey shows it is closed.

## Responsive Behavior

- The scroll bar is always shown (`html { overflow-y: scroll }`), so the header and content never shift sideways between short and long pages and there is no blank strip at the right edge
- Login and forms stack on narrow screens
- From 1280 px up the header is one 64 px bar and stays at the top while you scroll. Between 769 and 1279 px the menu moves to a second row of the same bar (the clerk has five links). Up to 768 px the header is three short rows (name, the person and Log out, the menu as small rounded buttons that wrap); it scrolls away with the page. Every link stays visible.
- The header has the same height on every page of a role at every width, so it never moves when you change pages
- The resident's request list becomes one block per request on phones, each line a label and its value in two columns
- Clerk and captain tables scroll sideways inside their own box
- Buttons and form controls do not clip
- The certificate and reports use print CSS

## Accessibility

- Show/hide eye button inside every password field (`assets/js/password-toggle.js`): a real button with a name ("Show password" / "Hide password"), reachable with Tab, keeps the typed text and the cursor
- Visible labels for every input
- No placeholder-only instructions
- Keyboard-accessible links and buttons
- A table box that can scroll sideways is reached with Tab, is named (for example "Pending requests") and shows a focus outline
- Clear focus: buttons and links get a navy outline; fields get a navy border with a soft halo (and a transparent outline for Windows high contrast)
- Required and invalid fields identified in words; a field with an error message also gets a red border
- Text contrast checked with axe (WCAG 2.2 AA): no violations on any page at laptop and phone width
- No information given only by icon or color
- Hover movement (a card rising, the arrow moving, colour fades) is switched off for people who ask their computer for reduced motion

## Security and Reliability

Preserve existing behavior:

- Server-side validation
- PDO prepared statements
- CSRF protection
- Strict session settings
- Role-based page protection
- Log out by POST
- Friendly database and application errors
- Philippine time zone in MySQL and the existing PHP naming conventions

Do not bypass authentication or role checks for demo convenience.

## Scope Boundary

Do not add:

- Public tracking
- Push, email or SMS notifications
- Mobile applications
- Extra roles or permissions
- Online payment
- PDF generation libraries
- Framework migration
- New database tables or schema changes
- New major reports or exports

## Acceptance Criteria

- The three demo accounts log in as resident, clerk and captain
- The seeded database has records for every status
- The full workflow can be completed with no page or role blocked
- A second copy for a different purpose is accepted; the same purpose is refused
- Rejection remarks are visible to the resident
- Release totals agree with the Monthly Report
- The Monthly Report lists every certificate type
- A certificate prints on one A4 portrait page
- Navigation is clear for each role
- Status colors, icons and words are the same on every page
- The login and core pages work at laptop and phone widths
- A demo account button fills the form but does not log in by itself
- **Reject…** opens the reason box with a mouse or the keyboard, and a failed rejection comes back with the box open
- The header does not change size or position when moving between pages
- The certificate prints inside the paper on one A4 page
- Every table box can be reached with the Tab key
- The printed Release Log and Monthly Report are A4 with margins; the Release Log leaves out the filter form
- The reset script restores the demo to a known state
- The PHP, XAMPP, MySQL and PDO architecture is unchanged

## Demo Script

Before starting: import `database/reset_demo.sql`.

1. Log in as the **resident** and open My Requests. Point out the Rejected request and its reason.
2. Submit a new request (tick the confirmation box). If asked, submit the same type again with another purpose, then repeat a purpose to show it is refused.
3. Log in as the **clerk**. Forward the new request. Reject another one with a reason.
4. Log in as the **captain**. Approve the forwarded request.
5. Log in as the **clerk**. Open Approved, open the certificate and show the print preview.
6. Record the release with an OR number, amount paid and claimant name.
7. Open the Release Log and the Monthly Report. The totals match the dashboard.
8. Log in as the **resident** again to see the Released status and the new rejection reason.

If the instructor asks about registration, create a new resident account from the Register page.


## Lesson-Feature Round (branch `lesson-features`, 6 Dec 2026)

The schema and the scope boundary above describe the frozen tag `v1.0-erd-stable`. On this branch the rules are relaxed (see BRANCH POLICY in the handoff). What was added:

- **Proof file** (R19): optional JPG, PNG or PDF up to 2 MB on New Request and Edit Request. Stored in `uploads/` under a random name; opened only through `proof.php`. `assets/js/proof-field.js` checks type and size in the browser first.
- **Edit and delete pages**: Edit on a Pending row (`resident/request_edit.php`), Delete on a Cancelled row (confirmation page `resident/request_delete.php`), My Details (`resident/profile.php`, a third resident menu link).
- **Clerk administration**: dashboard group **Administration** (Users, Activity). Users page (residents and staff apart, search), one resident with their requests, Suspend / Unsuspend and Delete on confirmation pages, request details page. Request numbers in Pending and Approved link to it.
- **Suspended accounts**: right password gives `suspended.php`; a logged-in suspended user is logged out on the next request (`require_login()` checks the database).
- **Activity log**: table `activity_logs`, written in the same transaction as every change. The Activity page has search and a kind filter (Added, Changed, Deleted).
- **Audit columns** and **text cleaning** (`trim` + `stripslashes`, never on passwords).

Look: detail pages use a two-column `dl.detail-list`; the Administration cards have an icon and a name but no number; the file input has a styled button. No other visual change.

Demo: the Administration cards and the Users and Activity pages are good places to show the lesson topics. `reset_demo.sql` also fills the activity log from the demo dates.
