# MAASIM

## Group Members:

Acejo, Kharl Kim

Cabusao, Anthony Carl

Cortez, Jerlyn Jyd

Dacay, Axcel

Grueso, Angel Mae

## Media Asset Approval Storage and Integration Manager

MAASIM is a Laravel application for a media agency to organize client artwork, review submissions, control brand access, and distribute approved files through a web interface and a token-protected API.

This project continues the group's existing Laravel, Breeze, Sanctum, Blade, and Tailwind foundation. It adds the working media workflow, administration pages, private file handling, version management, reports, API, demo data, and automated tests.

## What is included

- Laravel with Blade and Tailwind; a separate frontend application is not required.
- Registration, login, logout, profile management, and password reset.
- Agency administrator, account manager, lead designer, client representative, and API developer roles.
- A restricted Pending role for new registrations awaiting assignment.
- Client, brand, project, user, tag, and integration-token management.
- Searchable asset library, private previews/downloads, approval queue, version history, activity history, and reports.
- Validated image, PDF, and video uploads up to 50 MiB per file.
- A Sanctum API with brand restrictions and token abilities.
- Factories and batched demonstration data with 1,000 assets, 4,288 model records overall, and real sample files.
- PHPUnit tests for business rules and access boundaries.

The downloadable package includes PHP dependencies in **vendor/** and compiled frontend assets in **public/build/**. Composer and Node are needed when rebuilding dependencies or frontend source, rather than for the initial run of the prepared package.

## Requirements

- **PHP 8.4.1 or newer. PHP 8.5 was used for validation.**
- Common Laravel PHP extensions, including ctype, curl, DOM/XML, fileinfo, mbstring, OpenSSL, PDO, and tokenizer.
- **pdo_pgsql** for the Supabase PostgreSQL connection.
- A Supabase project, its database connection details, and an Internet connection.
- **pdo_sqlite** for the isolated automated tests or the optional offline demonstration.
- A current browser.

XAMPP, a local MySQL service, Composer, and Node are not needed to run the prepared package when compatible PHP and its extensions are already installed. Composer and Node are used when changing dependencies or rebuilding the frontend.

Check the PHP executable used by your terminal:

~~~bash
php -v
php -m
~~~

The original dependency lock includes Symfony 8.1 packages that require PHP 8.4.1 or newer. If several PHP installations exist, use the compatible executable in your terminal. Enable **pdo_pgsql** in that PHP installation, not in a different installation's configuration.

## Set up with Supabase

### 1. Prepare the application

Extract the ZIP and open a terminal inside the extracted **maasim** folder, where **artisan**, **setup.php**, and **serve.php** are located. For a new installation, copy **.env.supabase.example** to **.env**.

Windows PowerShell:

~~~powershell
Copy-Item .env.supabase.example .env
~~~

macOS or Linux:

~~~bash
cp .env.supabase.example .env
~~~

If you are upgrading an existing installation, keep its **.env** and **APP_KEY**. Update the database settings inside it instead of replacing the whole file.

### 2. Enter your project's database connection

Open your Supabase project, choose **Connect → Session pooler**, and copy its connection parameters into **.env**. Copy the host and username exactly from your own project. Use the **database password**; a Supabase publishable, anon, secret, or service-role API key is not a database password.

~~~dotenv
DB_CONNECTION=pgsql
DB_HOST=copy_the_session_pooler_host_from_your_project
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=copy_the_session_pooler_username_from_your_project
DB_PASSWORD="your_database_password"
DB_SCHEMA=maasim
DB_SSLMODE=require
DB_SSLROOTCERT=
~~~

These are placeholders. Keep the real values in your private **.env**. An existing **DB_URL** overrides the separate connection fields, so remove an old database URL when switching to the fields above.

Session mode works on IPv4 networks and supports prepared statements. Use the parameters from **Session pooler**, not Transaction pooler. The application uses Laravel's PostgreSQL driver directly, with encrypted connections. For certificate verification as well, set **DB_SSLMODE=verify-full** and **DB_SSLROOTCERT** to the certificate downloaded from your project's database settings.

The application uses a private **maasim** schema. Keep this schema out of Supabase's exposed Data API schemas. Laravel's controllers, Policies, and Sanctum API handle application access. This follows Supabase's [Laravel integration guide](https://supabase.com/docs/guides/getting-started/quickstarts/laravel) and [database connection guidance](https://supabase.com/docs/guides/database/connecting-to-postgres).

### 3. Create the tables, seed the sample data, then start the application

To see seeding progress separately, run each command in order:

~~~bash
php setup.php --no-seed
php artisan db:seed --force
php serve.php
~~~

The demo seed creates 1,000 assets with batched SQL inserts and outputs progress as each batch is written. It uses Laravel factories and relationship state generators, and provides 4,288 records across the application models. A seed is only marked complete after its transaction commits. If you interrupted an earlier seed and Supabase shows zero users and clients, you can run the seeder directly without rebuilding the tables. If the seed stops or reports an error, copy the terminal output before retrying.

**Do not run the seeder on top of a database containing your group's real accounts or work.** It deliberately skips databases that already contain users or clients.

Open [http://127.0.0.1:8000](http://127.0.0.1:8000) and sign in with a demonstration account below.

**setup.php** checks the connection, prepares the private schema, generates an application key only when needed, applies migrations, and loads demo data into an empty database. It preserves existing configuration and does not reset database records. The seeder skips a database that already contains users or clients. If connection details are missing, setup stops with instructions; it does not silently switch to SQLite.

**serve.php** starts the Laravel application's local web server. It does not create a Supabase project, configure credentials, or apply database migrations. Once setup has succeeded, **php serve.php** is the normal command to start the application on later runs.

In Supabase's Table Editor, select the **maasim** schema to inspect the saved users, projects, assets, versions, assignments, and other application tables. To check a saved manager assignment, inspect **maasim.projects.account_manager_id**.

Keep the server terminal open while using the application. Press **Ctrl+C** to stop it. To use another port:

~~~bash
php serve.php 8080
~~~

Open [http://127.0.0.1:8080](http://127.0.0.1:8080) for that example. The helper applies upload limits of 50 MiB and a 64 MiB request limit for local demonstrations.

### Existing installations and data

For an existing MAASIM database on the same connection, **php setup.php --no-seed** applies the new project-assignment migration without resetting records. Existing projects inherit their current active client manager once during the upgrade. Projects without a valid manager remain unassigned so an administrator can assign the correct person under Projects.

Changing from SQLite or MySQL to Supabase points Laravel to a different database. Setup creates the application schema there; it does **not** copy your old database's records or uploaded files. Keep the original database and **storage/app/private/** if they contain work you need to retain. The prepared ZIP contains source, dependencies, and sample fixtures, not your populated database or credentials.

### Optional offline demonstration

For a separate fresh extraction with no **.env**, an offline SQLite demonstration is available:

~~~bash
php setup.php --sqlite
php serve.php
~~~

This option is explicit. It does not overwrite an existing Supabase configuration. The main setup uses Supabase.

### Starting with an empty application

For an installation without demonstration records:

~~~bash
php setup.php --no-seed
php artisan maasim:create-admin
~~~

The administrator command interactively asks for a name, unique email address, password, and password confirmation. Password entry is hidden. The password must have at least 12 characters and include uppercase/lowercase letters, a number, and a symbol.

The command creates the first active administrator and refuses to run while an active administrator already exists. Use the People page to create additional administrators. It also refuses noninteractive execution so passwords are not supplied through command-line arguments.

Public registration produces a Pending account. An administrator assigns roles and access through People; registration cannot grant administrative privileges or brand access.

Password changes rotate remembered-login credentials, revoke existing API tokens, and sign out other sessions while preserving the current login under a new session ID. Password resets revoke all previous sessions and API tokens for that account. Deactivated accounts are also blocked from authenticated password and verification routes.

Accounts with administrative responsibilities, client/project assignments, or upload/approval history must be deactivated through People instead of deleted. Profile shows the appropriate action for the account's current responsibilities.

## Demonstration accounts

A fresh demo database generates a strong random password for its sample accounts. The seeder prints it once, after the database transaction commits. Save it privately and use it with the accounts below. There is no fixed default password.

To choose your own private password before the first seed, set **DEMO_PASSWORD** in your local **.env** and run **php artisan config:clear**. Use at least 12 characters with uppercase/lowercase letters, a number, and a symbol, up to 72 bytes. The previous public sample password is rejected. Never commit this value or paste it into a public terminal log.

Seeding an existing database still skips all account changes. Installing this update does not change existing sample-account passwords. Change their passwords or deactivate unused sample accounts in **People & access** before making the site publicly accessible.

| Email | Role | Main use |
|---|---|---|
| admin@maasim.test | Agency Administrator | Users, client structure, assignments, reports, and integration administration |
| manager@maasim.test | Account Manager | Assigned projects and their assets, review, and approvals |
| designer@maasim.test | Lead Designer | Upload into assigned projects, edit owned assets, submit work, and upload revisions |
| client@maasim.test | Client Representative | Current approved files for Northstar Studio |
| developer@maasim.test | API Developer | Tokens and API access for Northstar Studio |
| pending@maasim.test | Pending | Demonstrates a newly registered account awaiting access |

The demo account manager is assigned to **30 projects containing 300 assets**. The first client includes **Northstar Studio** and **Northstar Events**. The demonstration client representative and integration account are assigned only to Northstar Studio, which makes brand isolation easy to demonstrate.

Use separate browser profiles or private windows when demonstrating different roles. For an actual deployment, create your own accounts and credentials.

### Demo data

The seeder creates:

| Records | Count |
|---|---:|
| Clients | 10 |
| Brands | 20 |
| Users | 50 |
| Projects | 100 |
| Logical assets | 1,000 |
| Image assets | 600 |
| PDF assets | 200 |
| Video assets | 200 |
| Asset versions | 1,034 |
| Asset activities | 2,034 |
| Tags | 40 |
| **Total model records** | **4,288** |
| Asset-tag pivot links | 3,000 (additional relationship records) |

Assets include drafts, pending submissions, approved files, rejected submissions, expired rights, and pending replacements with a previous approved version still published. PDF examples include both approved and rejected files across the brands, so the demo client can try a permitted PDF download immediately.

Original demonstration artwork is supplied in **database/seed-assets/**: PNG campaign artwork, two PDFs, and a short MP4. The seeder copies those fixtures into private storage. Multiple demo records intentionally reuse sample files to keep the package compact.

## Pages and responsibilities

| Section | Function |
|---|---|
| Dashboard | Staff/client summaries; API developers get an integration dashboard with tokens, assigned brands, and endpoint examples |
| Asset Library | Search and role-appropriate filters; client representatives have no Status or Brand controls |
| Upload Asset | Create a draft or submit directly for review |
| Asset Details | Metadata, permitted preview, download, versions, and internal activity history |
| Edit Asset | Metadata changes and correction of an owned latest draft |
| Approvals | Account-manager review, approval, and rejection with feedback |
| Clients | Client accounts and their primary manager/contact |
| Brands | Brands belonging to each client |
| Projects | Client/brand projects, a project account manager, and designer assignments |
| People | Roles, active status, and client/integration brand assignments |
| Tags | Shared category vocabulary |
| Reports | Production totals grouped by client, designer, and project |
| API Access | Issue, inspect, and revoke integration tokens |
| Profile | Account details and password |

Administrators manage the agency and assign account managers to individual projects. Account managers see the projects assigned to them, those projects' assets and approvals, and scoped reports. Being a client's primary manager does not grant access to another manager's projects. Designers work on assigned projects and edit assets they own. Client representatives receive approved files through the web library; API developers use the integration dashboard and token-protected API, with no web Asset Library or asset-page access.

### Assign a project to an account manager

1. Sign in as an administrator and open **Projects**.
2. Choose **Edit project** on the relevant row, or fill in the new-project form.
3. Select an active user in **Project account manager** and save.
4. Sign in as that manager. The project appears in Projects, its assets appear in the Asset Library, and its pending submissions appear in Approvals.

The assignment is stored in **projects.account_manager_id**, with a foreign key to **users**. Reloading the page, logging out, or using another browser does not remove it. Reassignment updates access immediately; the previous manager loses access to the project and its assets. Managers cannot reassign projects themselves. Deactivating a manager or changing their role removes their manager assignments.

The primary manager on Clients manages client and brand details. Administrators create projects and assign their reviewing account manager and designers. Project assignments are separate from the client's primary contact.

Users, roles, brand permissions, project memberships, manager assignments, asset metadata, versions, tags, review decisions, hashed API tokens, and sessions are stored in the database. Alpine manages temporary screen interactions such as dropdown selection and menu visibility; saved decisions are submitted to Laravel and persisted in the database.

Approval is an account-manager responsibility. Administrator access does not bypass the approval process.

## Suggested demonstration

1. Sign in as the designer and open an assigned project in Upload Asset.
2. Upload a PNG, JPG, WEBP, GIF, PDF, MP4, or MOV; enter a title, tags, usage rights, and optional expiry.
3. Submit for review.
4. Sign in as the assigned account manager and preview the submission in Approvals.
5. Approve it, or return it with a useful rejection reason.
6. Sign in as the client representative and locate the newly approved asset.
7. Download the file.
8. Upload a replacement as the designer. The client continues receiving the existing approved file while the replacement is reviewed.
9. Approve the replacement and show that client/API downloads now receive that version.
10. Demonstrate a different brand, expired file, revoked token, or unauthorized approval request being blocked.
11. Show Reports, the seeded scale, and the automated test results.

## Version and usage-rights rules

An **Asset** is the logical item, such as a brand logo. **AssetVersion** records hold each uploaded file, its review status, usage rights, and expiry.

- A new asset begins as a draft or pending submission.
- Only an assigned account manager can approve a pending latest version.
- A reviewer cannot approve their own upload.
- A stale version cannot replace a newer revision.
- An approved version becomes the asset's **current_version_id**.
- Uploading a replacement does not immediately change current publication.
- Rejection preserves the prior approved publication and records the feedback.
- Clients and integrations receive only the current approved, unexpired version.
- Expiry is checked when access occurs. No scheduled job is required to block an expired file.
- Expiry dates are interpreted through the application's configured timezone, at the end of the selected date.
- Archiving stops external distribution. Restoring still applies approval and expiry checks.
- The owning designer can correct the latest draft's file and rights, including recovering an expired draft. Pending and approved file versions cannot be edited in place.

Internal reviewers can preview submissions and historical versions that their project assignments permit. Client previews are limited to the current distributable version. Integrations receive current distributable files through API downloads.

## Private file handling

Uploaded file metadata, storage paths, and access rules are stored in Supabase PostgreSQL. The binary PNG, PDF, and video files are stored through Laravel Storage on the private **local** disk, as required by the project specification. Access goes through controllers and Policies. The application checks role, assignments, approval, current version, expiry, and archive status before external file delivery.

Uploads validate actual file type, filename extension, extension/content agreement, and size. SVG and executable uploads are not accepted. Download and preview responses include private/no-store cache headers.

When replacing a draft file, cleanup preserves a file still referenced by another asset or version. This also protects the shared demo fixtures.

## API use

### Create a token

1. An administrator creates an API Developer account in People and assigns permitted brands.
2. Open API Access as that developer, or as an administrator managing the integration.
3. Choose a token name, abilities, and expiry from 1 to 365 days.
4. Copy the token immediately. Its plaintext value is displayed only at creation.
5. Revoke it from API Access when it is no longer needed.

A developer can manage their own tokens. Administrators can manage integration tokens. Changing a user's access revokes existing tokens.

### Endpoints

| Method and endpoint | Ability | Response |
|---|---|---|
| GET /api/assets | assets:read | Paginated JSON metadata |
| GET /api/assets/{asset} | assets:read | JSON metadata for one permitted asset |
| GET /api/assets/{asset}/download | assets:download | Binary file download |

Example:

~~~bash
curl -H "Authorization: Bearer YOUR_TOKEN" -H "Accept: application/json" "http://127.0.0.1:8000/api/assets?type=image&per_page=10"
~~~

For Windows PowerShell, use **curl.exe** if **curl** is mapped to a PowerShell command.

The list endpoint accepts **q**, **client_id**, **brand_id**, **project_id**, **tag_id**, **type**, **per_page**, and **page**. Type is image, pdf, or video. Page size defaults to 20 and is limited to 50. Filters always remain within the integration account's brand permissions.

Metadata includes the asset, client, brand, project, tags, current version details, usage rights, expiry, and download URL. Storage paths, staff email addresses, pending versions, and internal history are omitted.

The API accepts a real Sanctum bearer token belonging to an active API Developer. Browser session authentication alone does not satisfy the integration-token requirement. API requests are limited to 120 per minute; token management routes have a separate limit of 30 per minute.

| Status | Meaning |
|---|---|
| 200 | Request succeeded |
| 401 | Missing, invalid, expired, or revoked token |
| 403 | Inactive account, wrong role, or insufficient token ability |
| 404 | Asset is outside the allowed/distributable collection, or its stored file is unavailable |
| 422 | Invalid request/filter values |
| 429 | Request limit reached |

## The eight technical requirements

| Requirement | Implementation and files to show |
|---|---|
| Multiple roles and authorization | **app/Enums/Role.php**, **app/Policies/**, and Gates in **app/Providers/AppServiceProvider.php**; web/API actions enforce permission checks |
| Complete authentication | Breeze controllers under **app/Http/Controllers/Auth/**, **app/Http/Requests/Auth/LoginRequest.php**, **routes/auth.php**, and active-account middleware |
| Advanced relationships | **Asset::tags()** uses **asset_tag**; **Client::assets()** is a true Has-Many-Through through **Project** |
| At least 1,000 seeded records | **database/seeders/DatabaseSeeder.php** and **database/factories/** use factories, relationship states, and batched inserts; a fresh demo includes 4,288 model records (1,000 assets) |
| File upload and download | **StoreAssetRequest**, **UploadVersionRequest**, **AssetWorkflow**, **Web/AssetController**, **Web/AssetVersionController**, and private Storage |
| Token API | **routes/api.php**, **Api/AssetController**, **AssetResource**, **RequireIntegrationToken**, and Sanctum |
| Unit and feature tests | **tests/Unit/** and **tests/Feature/** cover isolated helpers, authorization, uploads, workflow, API structures, and seeding |
| MVC and frontend choice | Separate **app/Http/Controllers/Web/** and **Api/**, **routes/web.php**, **routes/api.php**, and Blade views under **resources/views/** |

### Why the through relationship uses projects

The original proposal linked Client → Designer → Asset. A designer can work for multiple clients, so that path alone can mix ownership.

MAASIM uses **Client → Project → Asset** for the Has-Many-Through relationship. Each asset still records its designer, and designers are assigned to projects through **project_user**. Client reports therefore stay correct when a designer works across client accounts.

The existing migrations are retained. The governance/version migration introduces brands, assignments, dedicated versions, current publication, and activity records. A separate project-manager migration adds the project account manager and backfills valid assignments without resetting existing records.

When upgrading the original starter database, use Projects to assign account managers; the original data did not contain those assignments. The original uploaded archive also contained placeholder media records without their actual file binaries. An upgrade preserves those records but cannot recover files that were never supplied. A fresh demonstration installation includes the real sample media described above.

## Project documentation

- **docs/DATABASE.md**: entity-relationship diagram, the Many-to-Many and Has-Many-Through relationships, and asset visibility by role.
- **CONTRIBUTING.md**: branch, commit, and testing workflow for group members.
- **CHANGELOG.md**: what has been added or changed.
- **.github/workflows/tests.yml**: GitHub Actions builds the assets and runs the test suite on every push and pull request.

## Email through Brevo

Password-reset and verification emails can be delivered through Brevo's transactional email API. `app/Mail/Transports/BrevoTransport.php` is registered as the `brevo` mailer in `AppServiceProvider`.

1. In Brevo, open **SMTP & API > API Keys** and create a key.
2. In Brevo, open **Senders, Domains & Dedicated IPs** and verify the address you send from.
3. Add these to **.env** (never commit the key):

~~~dotenv
MAIL_MAILER=brevo
BREVO_API_KEY=your_brevo_api_key
MAIL_FROM_ADDRESS=your_verified_sender@example.com
MAIL_FROM_NAME=MAASIM
~~~

4. Run `php artisan config:clear`, then use **Forgot password** to test. With `MAIL_MAILER=log` emails are only written to `storage/logs/laravel.log`.

## Tests and development

Run the automated suite:

~~~bash
php artisan config:clear
php artisan test --compact
~~~

The December 3 UI update was checked with PHP 8.4.27 and isolated SQLite databases. The test suite covers authentication, project assignments, approval rules, uploads, version history, API permissions, reports, and demonstration data. Tests force an in-memory database and fake storage; clear cached configuration before running them.

The workspace now uses larger type, a consistent green palette, clearer forms, and role-specific overview panels. The asset library has grid/list views, active filter chips, and a separate **Ready to share** filter for the current published file. An asset can remain available while its newest version is under review.

Project creation and team assignments are administrator tasks. Project deletion is also administrator-only and requires typing the current project name; account managers can archive assets instead. Designers can save a draft without a reviewer, but submissions need an active project account manager. Approval counts and the queue use the latest pending version only. Reports count uploaded versions separately from new assets, so revisions appear under the person who uploaded them.

Changing your profile email requires your current password. Password and email changes invalidate old reset links; email changes also revoke integration tokens and other database sessions. Password-reset and verification emails use **APP_URL**, so set it to the actual HTTPS address when hosting through Tailscale. Public account endpoints are rate limited, and password-recovery responses do not disclose whether an account exists.

UI changes do not need a database reset or another seed. When updating an existing installation, keep your `.env` and `storage/` files, rebuild the frontend with `npm run build`, and clear compiled views with `php artisan view:clear`.

The current validation uses a local test database, not your shared Supabase project. The database configuration and private file storage behavior remain the same.

### Requested changes — 12 November 2026

- Supabase PostgreSQL is the default setup, with a private application schema and encrypted connection settings. SQLite is available only as an explicit offline option for new installations.
- Admins can save a manager on each project. Project, asset, approval, and report access follows that saved assignment.
- The migration preserves existing records and carries valid client-manager assignments onto their existing projects.
- Account-manager project and asset pages are populated from assigned records. Reassigning a project moves its access to the new manager.
- Client representatives no longer have Status or Brand filters; old URLs containing those removed filters do not hide otherwise available files.
- API developers receive an API-focused dashboard and token tools, with no Asset Library navigation or web asset access. The Sanctum API remains available with valid tokens.

### Review fixes — 12 November 2026

- Expiry controls now submit calendar dates matching the server's validation; expiry still applies at the end of the selected date in the application timezone.
- Inline management forms reopen the correct edited record after validation errors and keep their values separate from the creation form.
- Internal asset activity history is now visible, with user-provided text escaped and external accounts excluded.
- Searches for the literal value **0** work correctly. Malformed page numbers, nonpositive filter IDs, and invalid tag/password input types return validation errors.
- Password changes/resets invalidate old access. Administrator email changes clear verification, remembered logins are rotated, and token pages prohibit caching.
- Profile deletion controls match the backend's rules for staff responsibilities and asset history.
- Cancelled outer database transactions clean up newly uploaded files while preserving existing published media.
- SQLite migration rollbacks remove dependent indexes in the correct order; the testing configuration protects the application's database from accidental test resets.

### Reinstall PHP dependencies

If **vendor/** is absent, or you are working from a source-only checkout:

~~~bash
composer install
php setup.php
~~~

Use Composer with a PHP version compatible with the lock file.

### Rebuild the frontend

Node is optional for running the prepared ZIP. For UI source changes, use Node 22.12 or newer (the locked Vite version also supports Node 20.19) and run:

~~~bash
npm ci
npm run build
~~~

For development with Vite, keep **npm run dev** in another terminal while the PHP server runs. For a packaged build, run **npm run build** before distributing the code.

### Useful commands

~~~bash
php artisan route:list --except-vendor
php artisan migrate:status
php artisan optimize:clear
php vendor/bin/pint app database routes tests
~~~

## Password reset and email

Development uses Laravel's **log** mailer. Password-reset requests generate messages in **storage/logs/laravel.log**; they do not send external email in that configuration.

To deliver email, configure a real mail provider in **.env**, set the correct application URL, and clear cached configuration. The supplied project does not include live SMTP credentials.

## Hosting and scope

This package supplies application code and local run instructions. Hosting has not been performed.

For an actual server, point the web root at **public/**, configure the Supabase PostgreSQL connection, use a unique application key and real account credentials, set the correct application URL and timezone, disable debug output, and configure HTTPS and email as needed. Keep uploaded files and environment configuration outside the public document root.

The local **serve.php** helper is for development and demonstrations. Server upload/request limits must be configured to match the application's 50 MiB file limit when using Apache, Nginx, or PHP-FPM.

MAASIM provides asset storage, governance, reports, and distribution. It does not edit images/videos, purchase advertisements, or automatically remove copies of files that a recipient has already downloaded.

## Shared media files (Supabase Storage)

By default files are stored on the local private disk, so each laptop only has its own files.
To share files with the whole team:

1. `composer update league/flysystem-aws-s3-v3` (adds the S3 driver and refreshes `composer.lock`).
2. In Supabase, create a **private** bucket and generate S3 credentials (Project Settings > Storage).
3. In `.env` set `MEDIA_DISK=supabase` and the `SUPABASE_STORAGE_*` values (see `.env.supabase.example`).
4. Run `php artisan migrate:fresh --seed`, or, on a database that is already seeded,
   `php artisan maasim:restore-demo-files` to upload any missing sample files.

For local-only use, keep `MEDIA_DISK=local` and run `php artisan maasim:restore-demo-files` once per machine.

## Accessibility

MAASIM is built with an inclusive-UI baseline:

- Skip links on the app and sign-in layouts, and a labelled `main` landmark.
- `lang` set on every page; labelled form fields with `aria-describedby` hints and `aria-invalid` errors.
- Success and error messages use `role="status"` / `role="alert"` so they are announced.
- Visible `:focus-visible` outlines, keyboard-operable upload drop zone, 44px touch targets.
- Optional **alt text** on every asset, used for image previews and cards (falls back to the title).
- `prefers-reduced-motion`, `prefers-contrast`, and `forced-colors` (Windows High Contrast) styles.
- Charts carry text labels so they are not colour-only.
- Automated checks live in `tests/Feature/InclusiveUiTest.php`. Still do a keyboard-only pass and run Lighthouse or axe before demos.

## Settings

Every signed-in role (including accounts still waiting for a role) has **Settings** in the account menu at the top right and in the sidebar. It lets people choose text size, density, high contrast, and reduced motion. Choices are saved in the browser (`localStorage`) and apply on the next page load. After pulling CSS or JS changes, run `npm run build` and hard-refresh the browser so the new styles load.

## Password reset emails

By default `MAIL_MAILER=log`, so no email is sent: the reset link is written to `storage/logs/laravel.log`
(open it and copy the newest `/reset-password/...` URL). To send real email, set the `MAIL_*` SMTP values shown in
`.env.example`, then run `php artisan config:clear`. With a remote Supabase database, pages that touch the session,
cache, and password-reset tables make several network round trips, so they are slower than on a local database.

Mail settings tips: use `MAIL_SCHEME=smtp` (or leave it out) for port 587, and `MAIL_SCHEME=smtps` for port 465; `tls` is not a valid value.
Put a Gmail App Password in quotes (it contains spaces), then run `php artisan config:clear`. If sending fails, the page shows a friendly
error and the real reason is in `storage/logs/laravel.log`.
