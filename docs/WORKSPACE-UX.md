# Simple prescriptions and lightweight Template Studio

## Prescriptions

The entry screen starts with only the original doctor name, original issue date and dispensed medicine directions. The visit code is prepared automatically. Patient/clinical details and print-layout/code settings use collapsed native disclosures. A primary Save & print action opens the print view; Save copy remains available without printing. The old four-step navigation and separate completion meter are removed.

The issue date, prescriber and directions are never guessed. Original verification, encryption, permission checks, immutable saved copies and print snapshots remain unchanged. Directions left blank are excluded. Changing entries clears confirmation. Errors reveal the relevant collapsed group without clearing valid input, including ordinary HTML POST errors with JavaScript disabled. Review contents are built when the review is opened, not on every keystroke while it is closed.

The register still supports staff-scoped totals, literal reference/copy-ID/bill searches, status filters and pagination. Only use non-identifying references. Attaching a copy to an existing sale does not resell medicines or deduct stock again.

## Template Studio

Saved templates appear first, with compact status filters and search. Five starting styles remain available under Start with another style. Create template opens the prepared Classic style directly. Large stationery cards no longer occupy the library.

The editor is a compact form with a small live design sample. Identity, style, paper and font choices are visible. More design options contains collapsed groups for qualifications, sizes/colours, layout/logo, contact footer and availability. Manager confirmation/password and Save template remain visible. Server errors open the appropriate section. Existing active/archived/default behaviour, version locking and saved-copy snapshots remain unchanged.

The live sample updates text, fonts, colours, layout, margins, sidebar, logo and watermark directly in the browser. There is no preview HTTP request or iframe on editor load or while typing. It uses safe textContent updates and a single scheduled animation frame per batch of edits. Closing the small preview stops its edit rendering. The sample is scaled and illustrative, not proof of pagination.

Full print preview explicitly opens a bounded dialog. An iframe is created only after a valid preview response. Closing the dialog, including Escape, aborts the request and removes the embedded browsing context. A late response cannot recreate a closed preview. The dialog restores keyboard focus; it does not save anything. Full print preview remains the source of final page-break and overflow checks.

Preview requests have a timeout and reject login pages, malformed responses and unexpected document markers. Credentials are excluded. After session expiry, sign in in another tab and use Refresh preview; only the CSRF token changes, not the draft or optimistic version. A known expired session blocks saving until recovery. The browser warns before abandoning edited designs. No localStorage or sessionStorage draft is created; closing/crashing/discarding the warning can still lose unsaved work.

Without JavaScript, the form can still be saved; use Print saved pad afterward. Live editing is not autosave. New settings become a saved revision only after explicit authorization and Save template. Existing multipage text-conservation checks remain in the full print renderer.

## Local fonts

`php artisan rx:fonts` installs Vazirmatn, Lalezar and FarsiWeb Titr with pinned integrity checks and upstream licence notices. `php artisan rx:fonts --check` verifies existing assets without network access. Windows startup invokes the installer automatically. After installation, fonts are served from this application and need no font CDN. Downloaded files are ignored by Git. Failed/missing fonts are reported as substitutions, not as successful loading.

Vazirmatn v33.003 and the pinned Lalezar release use SIL OFL 1.1. Titr is the unmodified GPL-2.0-or-later FarsiWeb font distributed by Debian fonts-farsiweb, not Borna B Titr. The separate legacy B Titr option is retained so existing saved design snapshots are not silently changed. Original source URLs and licences accompany the downloaded assets.

Sources:
- https://github.com/rastikerdar/vazirmatn/tree/v33.003
- https://github.com/BornaIz/Lalezar/tree/238701c4241f207e92515f845a199be9131c1109
- https://sources.debian.org/src/fonts-farsiweb/0.4.dfsg-13/debian/copyright/

## Verification and Windows update

The original five Actions workflows remain enabled. A sixth verifies actual font installation, integrity, offline reuse, live font application and full print rendering. Workspace tests cover zero initial/typing full-preview requests, frame disposal, stale-response rejection, session recovery, collapsed validation, no-JavaScript saving and responsive 320/390/768px checks. Fixtures are synthetic and isolated; never run fixture scripts against a live database.

Stop the local server with Ctrl+C, start MySQL and privately back up the database plus matching .env. Do not regenerate APP_KEY. From the project folder:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\setup\update.ps1 -ProjectPath (Get-Location).Path -Port 5000
```

Open http://127.0.0.1:5000 after startup. The updater fast-forwards main only and refuses a dirty tree. It does not create backups or terminate unrelated processes. Windows configuration, database credentials and physical printer output still require verification on the actual PC. Automated tests are not a guarantee of clinical or regulatory compliance.
