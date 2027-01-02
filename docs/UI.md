# Pharmacy UI / UX update

Presentation-only update. No changes to controllers, services, permissions, database schema, ledger calculations or port-5000 launchers.

The shared shell keeps the local Inter font and light interface, with a pharmacy teal accent, clearer page descriptions, grouped navigation, a skip link, full validation summaries and field-level errors. Existing screens inherit consistent spacing, touch-friendly controls and contained keyboard-scrollable tables. Mobile navigation still supports Escape. F2 opens the POS outside an active form, or focuses its search when already there; Ctrl/Cmd+K retains workspace search.

Inventory now separates product count, availability, low stock and empty stock. Search, result counts and a clear-filter action work with the existing low-stock filter. POS retains the original prescription and payment review, with an item count, explicit manager-only restriction hints and an exact-cash convenience button. No basket or prescription data is placed in browser storage.

Purchases separates supplier details, invoice lines, and payment. Mobile lines become labelled cards instead of forcing page-wide scrolling. Invalid discounts and excessive cash payments are flagged before submission; server validation remains authoritative. Purchase, supplier payment, cash movement, withdrawal, write-down and period-closure forms receive a review dialog before their existing endpoint is submitted. Cancelling a review leaves the form unchanged. These dialogs are a progressive enhancement, not a replacement for server idempotency or authorization.

Finance places key figures and statements first, labels period/as-of/current scopes explicitly, moves cash entry and payable ageing into a readable grid, and puts advanced journal/control sections in native disclosure panels. Purchase page KPIs are deliberately labelled as current-page values, not totals for the entire business. Stock ledger adds valuation/reconciliation KPIs and searchable product rows.

Verification: existing PHP 8.2/8.4 SQLite/MySQL ERP regression matrix remains in place. The added UI workflow uses an explicitly guarded disposable SQLite database and Chromium. It exercises login, desktop screens, 320/390/768px layouts, filters, validation recovery, barcode checkout, exact cash, invoice lines, posting confirmations, supplier settlement, cancellation, keyboard search, mobile navigation and cashier access restrictions. Screenshots/logs are uploaded as pharmacy-ui-browser-results. Run results, not the existence of the test file, determine whether the update passed.
