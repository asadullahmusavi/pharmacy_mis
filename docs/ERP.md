# Pharmacy ERP and accounting cutover

This is a single-location, whole-AFN operational ledger, not a claim of ACCA certification, a statutory accounting package, clinical validation, or complete IFRS compliance.

## Upgrade

Back up MySQL and the matching .env privately, verify restore, and stop the previous development server. Do not run migrate:fresh or database resets. From D:\pharmacy_mis, update main with setup/update.ps1. Start-Pharmacy.ps1 now defaults to loopback port 5000 and accepts -Port. It preserves .env and APP_KEY, refuses an occupied port instead of killing another process, enters maintenance mode for migrations, and compiles views before reopening. A migration failure leaves maintenance mode enabled for investigation. MySQL must already be running.

Sign in as a manager. Finance → Initialize opening stock snapshots current batch quantities at their existing recorded cost, including unsold expired quantities. The first financial/stock write also performs this snapshot if necessary. Review quantities, costs, expired goods and opening clearing. Enter independently counted opening cash once. Opening cash and stock offset opening clearing, not current revenue. No historic cash, supplier debt, receivables or retained earnings are invented. Legacy historical sales retain their old batch-cost gross margin; new sales store immutable line COGS. Finance reports begin at cutover and therefore differ from historical Sales reports.

## Inventory and sales

Physical picking stays FEFO, ordered by expiry then batch ID. Batches are unusable from the start of the expiry date in Kabul. Restriction/prescription controls are preserved. Financial cost is a product-level moving weighted average, independent of the physical lot selected. Monetary postings use 64-bit integers; proportional allocations round half up, and final depletion consumes the exact remaining carrying value. UI average cost may display two informational decimal places, but currency inputs and postings remain whole AFN.

Every quantity or valuation movement records its reference, user and time. Selling posts Dr Cash / Cr Revenue and Dr Cost of sales / Cr Inventory. Tendered cash less change, not the gross tender, increases cash. Withdrawals post Dr Stock losses / Cr Inventory at carrying value. A product-level NRV write-down reduces carrying value, not quantity. Expired stock is not automatically written off; review it and post a documented withdrawal. Stock ledger compares physical, usable and book quantity and shows movement history. The existing 30-day demand / 14-day replenishment recommendation remains a planning suggestion, not an automatic order.

## Purchasing and cash

Purchases accepts up to 100 lines, supplier invoice reference, product/lot, expiry, quantity, unit cost, line discount, freight, cash paid and due date. Enter all lines of an invoice together. A supplier invoice cannot be received twice, including references found in legacy batches. Net invoice cost plus freight is capitalized. Freight is allocated by units with exact remainder conservation; this is an explicit policy, not a claim that it suits every shipment. Change that policy after accountant review when a more appropriate cost driver is needed.

Receipt: Dr Inventory; Cr Cash for cash paid; Cr Trade payables for the balance. Settlement: Dr Trade payables / Cr Cash, with overpayment prevention. Payment, sale and withdrawal tokens prevent repeat posting. Quick single-batch receipt on Stock entries explicitly uses supplier credit and 30-day terms; use Purchases for other terms. Free stock can have a zero-value quantity movement without a zero-value journal.

Finance supports counted opening cash, owner contributions, drawings and cash operating expenses. Drawings are equity, not expenses. Cash outflow cannot exceed recorded cash. Posted invoices/journals cannot be changed or deleted through the application. Period closure is an audited forward-only date marker; all posting dates are server-generated current Kabul time and backdating is not supported.

## Reports and controls

Finance contains period profit and loss, as-of balance sheet, inception-to-date trial balance, cashbook and explicitly current payable ageing. Inventory and supplier control balances reconcile against their subledgers. Stock ledger separately checks physical quantities. Reports are management reports for the transactions implemented here, not audited statements.

All stock/finance writers acquire a singleton row lock before changing stock or cash. This intentionally serializes posting in a single-location pharmacy, avoiding cross-module overselling, duplicate settlement and inconsistent balance checks. The tradeoff is throughput; multi-branch/high-volume deployments need a reviewed finer-grained lock architecture. Laravel transactions roll back stock, documents and postings together and retry deadlocks up to three times. Unique constraints provide an additional duplicate barrier. Do not bypass services with direct database writes.

## Not implemented / review before production

Customer credit and receivables, sales refunds, supplier returns, purchase orders/partial goods receipts, positive stocktake adjustments, multi-warehouse transfers, banks, multiple currencies, recoverable tax/VAT, payroll, fixed assets/depreciation, accrual journals, audited opening-balance import, journal reversals, NRV write-down reversals and year-end closing transfers are not implemented. Errors in posted data need a reviewed correction workflow; never patch financial rows manually. Local fiscal, pharmacy and dispensing compliance still require qualified review. The development server is not production hosting.

## Verification

- php tests/erp-math.php: boundary cases and 10,000 deterministic randomized integer allocations; no vendor dependencies.
- php tests/erp.php: existing checkout regressions plus purchasing, landed cost, FEFO versus average cost, change, payments, losses, write-downs, duplicate protection, role checks, reconciliation, period locking and Blade rendering. Uses in-memory SQLite by default.
- php tests/erp.php --mysql: same tests against an explicitly empty pharmacy_mis_test database; refuses another database or populated test database.
- GitHub Actions: PHP 8.2/8.4, SQLite and MySQL 8, PHP/JS syntax, Blade compilation, PowerShell parsing and a login HTTP smoke check on port 5000. CI never uses your local/production database.

Accounting design reference: IFRS Foundation, IAS 2 Inventories, https://www.ifrs.org/issued-standards/list-of-standards/ias-2-inventories/ (cost, weighted-average formula, cost recognition with related revenue, and lower-of-cost/NRV principle). The limited functionality above does not constitute full compliance. Transaction design: Laravel 12 database transactions and query-builder locking documentation.
