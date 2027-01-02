# Prescription workspace and template studio

## Workflow improvements

The prescription register shows all accessible copies, copies needing details, and saved/locked copies. Counts and results use the same staff permission scope. Search accepts a non-identifying original reference, `RX-000012`, `Bill 12` or a numeric copy/bill ID. Percent, underscore and exclamation marks are literal characters, not search wildcards. Filters persist across pagination. Patient names, prescribers and clinical fields are not decrypted for search or totals.

The entry page retains its original server validation and verification workflow. Four step links, a completion meter and per-medicine inclusion/count indicators help review the form. A completion indicator does not validate a diagnosis, dose or original prescription. Blank medicine directions remain excluded; changing entries clears the original confirmation. Existing encrypted records, immutable copies and saved template snapshots are unchanged.

Template studio is available directly in authorized managers' navigation. Five existing bilingual presets remain available. The saved library adds active/archived counts, name search, status filters and 24-per-page pagination. Built-in styles are layout inspiration, not authorization to impersonate any practitioner or clinic.

The editor separates preview from saving. Design edits immediately mark the previous preview stale and invalidate in-flight older responses. Preview requests have a timeout and actionable errors. A login redirect, JSON response or HTML page without the preview document marker cannot be installed into the preview frame. Password and identity-confirmation fields never enter preview requests. If the session expires, sign in using the recovery link in another tab, then select Refresh preview. Only the CSRF token is refreshed; the unsaved design and optimistic version are retained. Saving stays blocked while a known expired session awaits recovery. Leaving an edited template triggers the browser's unsaved-change warning, except on intentional submission.

There is no localStorage/sessionStorage draft. Closing the browser, discarding the warning, crashes or forcibly refreshing can lose unsaved entries. A preview is not a saved revision. Template changes still require manager authorization/password and cannot overwrite a newer revision silently.

## Update and run on Windows

Stop the previous local server using Ctrl+C. Back up the database and matching `.env` privately before any live upgrade. Do not regenerate an existing APP_KEY: existing clinical records depend on it.

From your existing project folder:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\setup\update.ps1 -ProjectPath (Get-Location).Path -Port 5000
```

The updater defaults to its own repository location, verifies origin/main and a clean working tree, rejects an occupied port before replacing files, and only fast-forwards. It never resets changes or terminates unrelated processes. Startup checks PHP 8.2+ and required extensions before dependencies or database changes. GD remains optional for startup but necessary for logo uploads. Start MySQL first. Existing setup, credentials and manager accounts are preserved. These scripts do not create backups for you.

Open `http://127.0.0.1:5000`. This is a loopback development server, not production deployment.

## Verification

`php tests/workspace-quality.php` imports the existing isolated prescription/ERP test chain, then checks access-scoped counts, reference and ID searching, literal wildcard escaping, draft/verified filters, active/archived filters, rejected malformed queries, pagination and no-store headers. The inherited guard uses in-memory SQLite by default; never change it to use a live database.

`tests/workspace-quality.cjs` uses Playwright and the strictly guarded fictional `tests/ui-fixture.php` database. It checks manager navigation, preview credential exclusion, simulated session expiry and recovery, malformed/login HTML rejection, unsaved warnings, successful template and prescription saves, live medicine/readiness feedback, server-rendered filtering with JavaScript disabled, and 320/390/768-pixel layouts. Screenshots and logs are uploaded by the Workspace quality verification workflow. Existing ERP, UI, prescription and multi-page A4/A5 template test workflows remain in place.

The Windows scripts are syntax-parsed in the ERP workflow; Windows device configuration, MySQL credentials, actual installed printer fonts and physical printer output still need checking on the deployment PC. Automated checks do not establish clinical, accounting, privacy or regulatory certification.
