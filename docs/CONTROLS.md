# Notifications, staff access and document printing

## Upgrade and first use

Back up the database and matching .env, stop the old development server, then run setup/update.ps1 -Port 5000. This release adds an additive migration for user-access metadata, private notifications, administrative audits, document settings and sale/purchase identity snapshots. Existing manager/cashier roles remain intact. Existing browser sessions must sign in again because the new session access-version guard was not present at their login. No account password is changed by migration.

## Notifications

The bell opens a private inbox with All/Unread filters, an unread badge, relative times, individual read/unread actions, mark-all-read and a full paginated inbox. Visible tabs poll every 30 seconds; hidden tabs pause. No WebSocket host, paid service, Facebook account, browser push, SMS or email is required. This is an in-app activity/operations feed, not an emergency or clinical safety system.

Notices cover low/empty usable stock, expiry within 60 days or already expired stock, overdue supplier invoices and supported posted journals. Each account owns its read state. Unique user/event keys prevent repeated polling from duplicating alerts. Stock/payable conditions are marked resolved when they cease to apply; a later reactivation may become unread. The first sync imports at most the newest 20 journal IDs; subsequent syncs process batches of 100. Each stock/expiry/payable alert scan is capped at 500 records. Alerts and navigation require current permissions; notification IDs cannot be used to read or change another user's inbox. No patient code, prescriber or directions are copied into notification text.

## Roles and restrictions

Manager: all supported modules, staff administration, print settings, audit, opening controls and period close. Pharmacist: POS/own sales, products, suppliers, stock receipts/withdrawals and verified dispensing copies; no finance dashboard or supplier cash payments. Accountant: all-sales reporting and profit, inventory valuation, purchase history/settlement, financial reports/cash entries and inventory write-downs; cannot dispense, receive stock, manage staff or close periods. Cashier: general-product POS, own sales/receipts and product availability; no other staff receipts, cost/profit data, finance or clinical verification.

Managers may restrict individual non-manager rights. Restrictions are deny-only and also remove dependent actions. Manager rights cannot be selectively removed; use a restricted profile instead. Staff updates require the acting manager's password. Self access editing is blocked; administrative updates are serialized and the last active manager is protected. Deactivation blocks login; access/password updates increment a version checked on every authenticated request, invalidating old sessions. No user-delete endpoint is provided, preserving transaction attribution. Audit records contain safe change metadata, never passwords or clinical details.

User-controlled form fields never grant permissions. Routes/controllers and operational services validate action rights. Sales history/receipts are scoped to the owning cashier unless all-sales access exists. Restricting the formatted-print action is not DRM: a user can still use the browser's built-in print/screenshot functions on information they are authorized to view.

## Print documents

Manager → Print settings stores verified name, address, telephone, email, real license reference, signatory name and footer. No registration, signature, seal or tax claim is invented. New sales/purchases snapshot the configured identity for consistent reprints. Legacy records explicitly identify current-setting letterheads. Purchase payment balances are explicitly as of printing, not original-invoice payment snapshots.

Available: A4 portrait cash receipt; 80 mm thermal receipt; A4 goods receipt (not a replacement supplier invoice); A4 landscape profit/loss, balance sheet and complete trial balance; A4 verified dispensing copy. The dispensing printout is not a new prescription or refill authorization. Finance reports are management reports, not audited statutory accounts.

Print CSS removes navigation/buttons, repeats table headings on multi-page documents and provides blank signature/stamp areas. Select the matching paper size and disable browser headers/footers. Thermal CSS uses an 80 mm wide page; the printer driver may override page length. Browser Save as PDF is available through the print dialog. No server PDF package is installed.

## Tests

php tests/access.php includes the existing isolated checkout/ERP suite and adds role restrictions, service authorization, staff changes, audit redaction, notification ownership and read state, identity snapshots, own-receipt access and print rendering. --mysql uses only an explicitly empty pharmacy_mis_test. Browser tests exercise the original checkout/purchase workflows plus notification actions, staff creation, official/thermal print layouts, print-media controls, mobile widths and role-aware navigation. GitHub Actions publishes test logs and synthetic-data screenshots; it never connects to the user's live database.
