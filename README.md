# Pharmacy MIS

An English, single-location pharmacy register for Afghanistan. Laravel 12, MySQL, Blade, local CSS and JavaScript. The interface uses whole AFN and Kabul time. No Node build or external UI services are required.

## Windows installation and port 5000

Install Git, PHP 8.2 or newer with PDO MySQL, OpenSSL, mbstring, XML, fileinfo and zip, Composer 2 and MySQL 8. Start MySQL locally. Use a dedicated MySQL account with permission to create and maintain **pharmacy mis** (the space is intentional).

```powershell
git clone --single-branch --branch main https://github.com/asadullahmusavi/pharmacy_mis.git D:\pharmacy_mis
cd D:\pharmacy_mis
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\Start-Pharmacy.ps1 -Port 5000
```

The launcher uses the local XAMPP defaults (127.0.0.1, port 3306, root, blank password). For a customized first installation, supply PHARMACY_DB_USER, PHARMACY_DB_PORT and PHARMACY_DB_PASSWORD through your local environment. Existing .env settings and APP_KEY are preserved. Blank credentials are only suitable for isolated local testing.

The first launch creates a manager and prints a unique password once; save it privately. Later runs keep existing accounts. The register is empty by default. For disposable training only, append **-Demo** on first launch to create fictional Afghan inventory and sales. Open **http://127.0.0.1:5000** and sign in. Stop with Ctrl+C. An occupied port is rejected; the launcher never kills an unrelated process.

For updates, first back up MySQL and its matching .env privately and stop the previous server, then run:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File D:\pharmacy_mis\setup\update.ps1 -Port 5000
```

The updater verifies the repository, main branch and clean working tree, then fast-forwards only. It never resets local work. Startup applies pending migrations in maintenance mode and compiles views. A migration failure leaves maintenance mode enabled. No live data is reset. The launch scripts do not create database backups for you.

## Daily use

Add staff with **php artisan staff:add cashier** or **php artisan staff:add manager**. Only authorized managers should receive manager access. Add suppliers and products, using a distinct SKU for every strength and sale unit. Verify every sale restriction yourself.

Receive full supplier invoices in **Purchases**: product/lot, expiry, quantity, unit cost, per-line discount, freight, cash paid and due date. Invoice duplicates and overpayments are rejected. Stock entries retains a single-batch quick receipt, explicitly on supplier credit with 30-day terms. Use Purchases for custom terms and supplier payments.

Scan a SKU and press Enter or select an item. Physically match the lots allocated by earliest expiry and check the receipt. Stock is blocked from the start of its expiry date in Kabul. Restricted sales require an authorized pharmacist or manager with dispensing permission and an opaque reference after manually verifying the original prescription. Collect cash and print the bill. New sales post weighted-average cost of sales; old sales retain their historical batch-cost margin.

Use **Stock ledger** for physical/usable/book quantities, carrying values and movement history. Use **Stock entries → Withdraw** for expired, damaged or recalled stock and record a reason. Withdrawals post the stock-loss expense. A documented NRV write-down in Stock ledger reduces value without removing units.

**Inventory → Stock planning** adds permission-scoped reorder, expiry and no-movement views. Suggestions use up to 30 completed days, weighted recent demand, a capped variability buffer and estimated expiry losses. The manual minimum remains a floor. Supply/review assumptions default to 7 + 7 days and are configurable; review demand, supplier timing and shelf life before ordering. No purchase or write-off is created automatically. See **[docs/INVENTORY-SALES.md](docs/INVENTORY-SALES.md)** for formulas, permissions, configuration and limitations.

The POS checks individual quoted prices and retains rejected quantities for explicit correction rather than silently reducing the basket. An identical retry of the same committed sale token by the same operator returns the recorded receipt without another deduction. A changed basket, payment or prescription reference cannot reuse that token. After a connection failure, check Sales reports before starting a different sale. Reports support receipt/product/SKU search, units sold, rounded average receipts and top products; totals include entire matching receipts and respect staff permissions.

## Finance and cutover

Read **[docs/ERP.md](docs/ERP.md)** before the first ERP transaction. Finance can initialize current stock against opening clearing, then record independently counted opening cash. The first stock/finance write also initializes stock when necessary. Review opening quantities, expired stock, cost and clearing with an accountant. Historical cash, supplier debt, receivables and equity are not guessed or backfilled.

Finance includes balanced double-entry journals, current supplier payable ageing, cashbook, trial balance, period profit and loss, as-of balance sheet, inventory/payable reconciliations, owner capital/drawings, cash operating expenses and period closure audit records. Reports start at cutover. Supplier payments do not create another purchase expense, owner drawings are not operating expenses, and sale cash excludes change. Posted entries have no edit/delete endpoint.

This is an operational accounting foundation, not ACCA certification or complete IFRS/local compliance. Customer credit, refunds, supplier returns, tax, banks, multi-currency, fixed assets, accrual journals, full opening-balance import, journal/NRV reversals and year-end closing transfers are not implemented. See docs/ERP.md for the complete boundaries and accounting policy.

## Billing and prescriptions

The unit/prescription migration normalizes products.unit to units and sales.rx to prescriptions. Prescription items consolidate quantities across dispensed lots. Preserve APP_KEY to decrypt existing copies; verified copies prevent a destructive rollback.

After a cash sale, choose **Print bill**. Reopen bills from Sales reports. Choose A4 and disable browser headers/footers. For a dispensing copy, a manager attaches the original reference at checkout, opens **Prepare prescription copy**, and enters the patient code, original prescriber, date and verbatim directions. Verify against the original before saving. Verified copies are locked; patient code, prescriber and directions are encrypted. The searchable reference must not contain identifying details. This cannot issue a new prescription.

Dashboard sales trends use Kabul calendar days including today; select 7D, 14D or 30D and hover/focus/tap for exact amounts. Low-stock counts use only usable batches, with empty products counted separately.

## Prescription workspace and template studio

Prescriptions now has permission-scoped status totals, reference/copy-ID/bill-number search, and draft/verified filters. Search only non-identifying references, not patient names or phone numbers. The entry page has step navigation, entry-completion progress, explicit medicine inclusion and character counts. Progress means fields are filled, not that clinical information is correct.

Managers can open **Template studio** directly from the sidebar. Saved templates support literal name search, active/archived filters and pagination. The editor distinguishes unsaved edits from preview success, warns before discarding edits, marks old previews stale, rejects login/error pages as previews, and can refresh an expired session after sign-in in another tab without replacing the draft. Browser drafts are not persisted. See **[docs/WORKSPACE-UX.md](docs/WORKSPACE-UX.md)** for workflows, verification and limitations.

## Maintenance and testing

Keep encrypted MySQL and .env backups separately, outside Git, and test restore on an isolated instance. For example, with a protected backup directory and a unique filename:

```powershell
mysqldump -u root -p --single-transaction --result-file=D:\Backups\pharmacy-YYYYMMDD.sql "pharmacy mis"
```

Run **php tests/erp-math.php** for dependency-free allocation tests and **php tests/erp.php** for checkout and ERP integration tests using in-memory SQLite. For MySQL, create an empty **pharmacy_mis_test**, then run **php tests/erp.php --mysql**; the guard rejects populated or differently named databases. Tests leave records only in that test database. Never use a live database for tests.

Run **php tests/inventory-math.php** for forecast calculations and randomized invariants, and **php tests/inventory-sales.php** for isolated planning, retry, price and reporting regressions. The latter also accepts **--mysql**, but requires its own empty **pharmacy_mis_test** database. Do not run multiple database suites against the same populated test database.

Run **php tests/workspace-quality.php** for isolated workspace/search regressions. The workspace quality workflow additionally runs browser session-recovery, save, mobile-width and no-JavaScript filter tests with fictional fixtures.

GitHub Actions verifies PHP 8.2/8.4 with SQLite/MySQL, PHP/JS syntax, Blade views, PowerShell parsing and the login page on port 5000. Also run **composer audit**, **php artisan migrate:status** and check storage/logs. Maintain schema history with new migrations; the ERP migration refuses rollback after posted records exist.

The loopback development server is not production hosting. Arrange qualified review of dispensing rules, fiscal receipts, prescription controls, backups, privacy, access control and deployment before live use. There is no clinical decision support, automated prescription validation, insurance or controlled-drug register.

Design references: Farmaku and PharmaFlow BD dashboard concepts. Local icons use Lucide under public/LUCIDE-LICENSE.txt; local font licensing is retained in public/INTER-LICENSE.txt.

## Drug search, barcode checkout, shelves and employees

See **[docs/OPERATIONS.md](docs/OPERATIONS.md)** for global medicine search, registered
barcode scanning, shelf locations, damaged-stock posting, safe archive/deletion,
permission templates, employee master records and attendance. These features use
one incremental migration; back up your database and `.env` before updating.
A valid barcode checksum is not proof of authenticity. Posted transaction history
is never deleted by the catalog recovery tools.
