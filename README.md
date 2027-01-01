# Nishtha Global — plain PHP + MySQL

No framework, no Node at runtime. Requires PHP 8.1+ with `pdo_mysql`, `curl`, `dom`, `mbstring`, Apache `mod_rewrite`
and MySQL/MariaDB (XAMPP works as is).

## Setup

1. Start Apache and MySQL in XAMPP.
2. `php database/install.php` — creates the **`nishtha`** database and all tables (`database/schema.sql`), loads the
   bundled content snapshot (`database/content.sql`) into an empty database, and creates the first admin account (the password is printed).
   - Use `--admin-email=you@example.com --admin-password=secret` to choose your own login.
   - `--reimport` replaces the content tables with a fresh copy of `database/content.sql`.
   - Alternatively import `database/schema.sql` then `database/content.sql` in phpMyAdmin (content snapshot, no accounts).
3. Local database settings are in `app/config.php` (`db`: host, name, user, pass).
   **Live server:** never edit `app/config.php` there, since a deploy overwrites it. Create `app/config.local.php`
   next to it; its values override `app/config.php`. It is in `.gitignore`, so keep your own copy of the login:
   ```php
   <?php
   return ['db' => ['host' => '127.0.0.1', 'name' => '…', 'user' => '…', 'pass' => '…']];
   ```
4. Open the site; sign in at `/auth`, dashboard at `/admin`.

## Layout

- `index.php` — front controller/router; `.htaccess` sends non-file requests to it.
- `app/db.php` — MySQL layer (PDO, prepared statements). `app/data.php` — catalogue/blog/SEO queries.
- `app/` — helpers, layout, pages; `app/admin/` — admin panel.
- `assets/` — compiled Tailwind CSS + vanilla JS (AJAX page navigation); `images/` — static photos; `uploads/` — media library files.
- `database/` — schema, content snapshot, installer.

## Data

Tables: `site_settings`, `product_categories`, `product_types`, `product_variants`, `content_faqs`, `blog_posts`,
`page_seo`, `slug_redirects`, `media_library`, `leads` (website enquiries), `tracked_events`, `admin_users`, `user_roles`, …
Enquiries from `/enquiry` go to `leads`; set `enquiry_email` in the config to also email them.

## Admin panel

Dashboard, enquiries, products & categories, mega menu, blog, SEO overrides + redirects, analytics integrations,
homepage / company settings, media library (local uploads) and admin users (create accounts, roles, passwords).
Only the `admin` role can save. Page sections are edited as JSON (no visual builder); no draft/publish step.

**Rebuilding CSS** after adding new Tailwind classes to PHP/JS: `npx @tailwindcss/cli -i build/tailwind.css -o assets/css/app.css --minify`
