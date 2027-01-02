# Simple prescriptions and lightweight Template Studio

## Prescriptions

The entry screen now starts with only the original doctor name, original issue date and dispensed medicine directions. The visit code is prepared automatically. Patient/clinical details and print-layout/code settings use collapsed native disclosures. A single primary Save & print action opens the print view; Save copy remains available without printing. The old four-step navigation and separate completion meter are removed.

The issue date, prescriber and directions are never guessed. Original verification, encryption, permission checks, immutable saved copies and print snapshots remain unchanged. Directions left blank are excluded. Changing entries clears confirmation. Errors reveal the relevant collapsed group without clearing valid input, including ordinary HTML POST errors with JavaScript disabled. Review contents are built when the review is opened, not on every keystroke while it is closed.

The register still supports staff-scoped totals, literal reference/copy-ID/bill searches, status filters and pagination. Only use non-identifying references. Attaching a copy to an existing sale does not resell medicines or deduct stock again.

## Template Studio

Saved templates appear first, with compact status filters and search. Five starting styles remain available under Start with another style. Create template opens the prepared Classic style directly. No large stationery cards or automatic print previews occupy the library.

The editor is a single compact form. Basic identity, style and paper settings are visible. More design options contains collapsed groups for qualifications, fonts/colours, layout/logo, contact footer and availability. Manager confirmation/password and Save template remain visible. Server errors open the appropriate section. Existing active/archived/default behaviour, version locking and saved-copy snapshots are unchanged.

Preview design explicitly opens a bounded dialog. **There is no preview HTTP request or iframe on editor load or while typing.** An iframe is created only after a valid preview response. Closing the dialog, including Escape, aborts the request and removes the embedded browsing context, stopping its scripts and print-layout work. A late response cannot recreate a closed preview. The dialog restores keyboard focus; it does not save anything.

Preview requests have a timeout and reject login pages, malformed responses and unexpected document markers. Credentials are excluded. After session expiry, sign in in another tab and use Refresh preview; only the CSRF token changes, not the draft or optimistic version. A known expired session blocks saving until recovery. The browser warns before abandoning edited designs. No localStorage or sessionStorage draft is created; closing/crashing/discarding the warning can still lose unsaved work.

Without JavaScript, the form can still be saved; use Print saved pad afterward. Custom/local printing fonts must be installed appropriately; preview warns about substitutions. The real print renderer and multipage text-conservation checks are unchanged.

## Verification and Windows update

The existing five Actions workflows remain enabled. Prescription tests cover essential-fields-first entry, collapsed errors, saves, duplicate-submit prevention, access control, Unicode, and no-JavaScript behaviour. Template tests retain bilingual font, A4/A5, multipage-text and snapshot checks. Workspace tests add zero initial/typing preview requests, explicit preview, iframe disposal, stale-response rejection, session recovery, collapsed validation, no-JavaScript template saving and responsive 320/390/768px checks. Test fixtures are synthetic and isolated; never run fixture scripts against a live database.

Stop the local server with Ctrl+C, start MySQL and privately back up the database plus matching .env. Do not regenerate APP_KEY. From the project folder:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\setup\update.ps1 -ProjectPath (Get-Location).Path -Port 5000
```

Open http://127.0.0.1:5000 after startup. The updater fast-forwards main only and preserves local changes by refusing a dirty tree. It does not create backups or terminate unrelated processes. Windows configuration, database credentials and physical printer output still require verification on the actual PC. Automated tests are not a guarantee of clinical or regulatory compliance.
