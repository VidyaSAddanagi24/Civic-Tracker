# Civic Tracker

Community civic issue reporting and tracking system.
Stack: PHP 8 (PDO) + MySQL + Bootstrap 5 + Leaflet.js + vanilla JS. No frameworks, no Composer.

## Features
- Citizen and admin roles with session login
- Report issues with category, description, photo (max 2MB) and a map pin
- Public feed and map with live search, filters, sort and upvotes (AJAX)
- Admin dashboard: stats, status updates, resolution note, "after" photo
- Dark mode, toasts, details popup

## Setup (XAMPP / WAMP / MAMP)
1. Start Apache and MySQL
2. Copy this folder into `htdocs` (xampp) or `www` (wamp)
3. phpMyAdmin > Import `database.sql`, then optionally `seed.sql` (demo data)
4. Check DB creds in `config/db.php` (xampp default: root, empty password)
5. Open `http://localhost/civic-tracker/login.php`

## Logins
| Role    | Email             | Password   |
|---------|-------------------|------------|
| Admin   | admin@civic.local | Admin@123  |
| Citizen | asha@demo.com     | Pass@1234  |

(citizen demo accounts exist only if you imported `seed.sql`)

## Project structure
```
config/db.php        settings, PDO, helpers, card renderer
includes/            header.php, footer.php
api/                 upvote.php, filter_issues.php (JSON)
assets/js/           app.js (feed), report.js, admin.js, ui.js
uploads/             user photos (script execution blocked)
```

## Security
- PDO prepared statements everywhere
- password_hash / password_verify, session id regenerated on login
- All output escaped with htmlspecialchars (e())
- CSRF tokens on forms and the upvote API
- Uploads: size limit, real MIME check, random filenames, no PHP execution in /uploads
- Registration can never create admins (admins are added in the DB)

## 3 minute demo script
1. Feed: show the map pins, search "pothole", filter by status, sort by most upvoted
2. Click a card for details, upvote it, click a pin then "Jump to card"
3. Log in as a citizen, Report Issue: fill the form, drop a pin, attach a photo, submit
4. Log in as admin: dashboard counters, search, Manage the new issue
5. Set In Progress, add a note, upload an "after" photo, save
6. Back on the feed: the card shows the authority update. Toggle dark mode to finish

## Ideas for later
Email/SMS updates, comments on issues, pagination, issue priority score from upvotes, mobile app wrapper
