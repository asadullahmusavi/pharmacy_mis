# Drug operations and employee access

## Update and data safety

Run the normal updater after privately backing up MySQL and its matching `.env`.
Migration `2027_01_02_000005_add_pharmacy_operations` adds shelves, product barcode
mappings, permission templates and employee attendance, plus nullable/compatible
metadata on products, batches, withdrawals, sales lines and users. It does not
rewrite prices, quantities, receipts or journals. Rollback deliberately refuses to
drop operational history. No production data is deleted by installing this change.

## Global drug search and selling

Ctrl+K searches active inventory by brand/name, generic name, SKU, registered
barcode and default shelf, alongside permission-filtered workspace pages. Search
returns at most 15 results with unit, price and usable stock; no cost or employee
records are returned. Selecting a result opens its POS row; it does not add a sale.
The catalog/POS local filter also includes generic name, barcodes and shelf.

At POS, focus Search or scan (F2), scan with a USB/Bluetooth keyboard-wedge scanner
configured to end with Enter, or type a code and press Enter. Barcode lookup is
server-authoritative and exact; names and partial codes never auto-select a drug.
Repeated scans queue in order, and review stays blocked while lookups are pending.
No workstation-wide keyboard capture is installed: the scanner field must have focus.

Inventory → Manage drug → Registered barcodes maps a code to precisely ONE existing
sale unit. Staff must confirm the package strength and unit. EAN/GTIN-8, UPC/GTIN-12,
GTIN-13 and GTIN-14 use check-digit validation and zero-padded canonical matching.
Internal Code 128 text identifiers are literal and are not GTINs. A checksum only
checks transcription integrity; it does not authenticate a medicine or establish a
GS1 licence. Unregistered codes, ambiguous mappings and restricted products without
dispensing permission are refused. Manufacturer pack-to-tablet conversion is not inferred.

Supported GS1 element strings use (01), (17), and (10): product, expiry and lot.
AIM prefixes, unprefixed 01-leading scanner output and parenthesized strings are
accepted. Variable-length fields must be separated correctly. The scanned lot and
expiry constrain the actual batch allocation and usable quantity; ordinary scans
retain FEFO. Explicit dates use 20YY and must match the stored batch expiry. Month-only
expiry days (00), unknown fields and serialized (21) packages are refused for manual
review. This is not a full GS1 parser, serialization/decommissioning system, or
medicine-authenticity service. A single cart line per product cannot mix different
scan/picking rules: remove the line before changing the selected barcode/lot.

Each accepted scan is stored on its sale lines; retry recovery also compares it.
Expired/on-expiry-day batches, archived drugs, changed prices, insufficient stock,
underpayment and unauthorized restricted dispensing remain blocked by the server.

Camera/image scanning uses the browser's native BarcodeDetector where available,
only in a secure context (HTTPS or localhost). It checks supported formats, requires
two matching live readings, refuses multiple visible codes, stops media tracks on
close/navigation/hidden tabs and never uploads images. Unsupported browsers and denied
camera access display an alternative: keyboard scanner or exact typed code. Hardware
and browser recognition quality cannot be guaranteed; always match the physical
package and final lot allocation. No external recognition service is added.

## Shelves and damaged stock

Stock → Shelves & locations creates codes such as A-01. A drug has an optional default
shelf; a batch-specific shelf overrides it. Inventory and POS show the default,
while scan picking and the shelf stock view show effective batch locations. Shelf
moves require a reason and are audited without changing stock quantity/value.
Inactive shelves cannot receive new assignments, but existing locations remain visible.
Shelves are deactivated, not deleted. Location is whole-batch, not a multi-bin split.

Damaged & lost stock records a selected batch, quantity, category (damaged, expired,
recalled or other), reason, and optional disposal/incident reference. The existing
review dialog precedes posting. The same transactional ERP service reduces the
batch and inventory pool, records a withdrawal and posts stock-loss expense at
carrying value. Duplicate tokens and excessive quantities are rejected. Classifying
losses does not provide a regulatory disposal workflow or an automatic recall feed.

## How to remove dummy records

Inventory → Archive & deletion → Unused catalog entries → Manage drug.
Choose permanent deletion, type the exact SKU, enter a reason and your manager
password, then confirm the review. Only a product with NO batches, stock balances,
stock movements or prescription items can be permanently deleted. The audit retains
its ID/name/SKU/reason after removal. Barcode mappings for that unused product are
removed together. There is no bulk reset or delete-all endpoint.

Used drugs must be archived, not deleted, after remaining physical stock is properly
withdrawn. Archived drugs disappear from new-sale search and receiving, but remain in
historical reporting; restore is available with the same confirmation and permissions.
Posted sales, purchases, withdrawals, invoices and journals have no delete endpoint.
A dummy *posted transaction* is not an unused catalog entry: do not erase it or edit
MySQL directly. Correction/reversal workflows for those transactions are not added
by this release. Staff accounts are deactivated, never hard-deleted.

## Employee access foundation

Staff & permissions now includes employee code, department, job title, start date,
employment status and a permission template. Employee codes are unique. Terminated
employees must have inactive accounts. No payroll, salary, leave-approval, shift
scheduling or overtime calculation is introduced.

Manager remains the protected recovery role. Custom roles use a Cashier, Pharmacist
or Accountant baseline, with a grouped permission editor. Checked means allowed;
selecting a permission includes its prerequisites. The backend independently rejects
unknown rights, rights outside the baseline and missing prerequisites. Effective
rights are base ∩ enabled template − per-user denials, including dependency checks.
A template cannot be assigned to a manager or to a different baseline profile.
Assigned templates are retired by disabling, not by erasing their history. Role
updates require the manager's password, audit the change and bump assigned accounts'
session versions. Existing self-edit and last-manager protections remain in place.
Omitting permission_role_id in a legacy staff update preserves the existing template.

Attendance allows an active employee to clock in/out once per Kabul day. The server
supplies timestamps. Overnight clock-out closes the original shift; duplicate
clock-ins/outs are rejected. Staff read only their own entries; managers with
attendance.all can read the team register. No arbitrary edit-time or hard-delete
endpoint is provided. This is basic attendance, not a complete HR/payroll ERP.

## Verification and limitations

`php tests/barcode.php`: dependency-free identifier validation plus 500 deterministic
check-digit cases. `php tests/operations.php` uses only the guarded disposable
checkout bootstrap, with `--mysql` restricted to an empty pharmacy_mis_test database.
The operations workflow tests PHP 8.2/8.4 against SQLite/MySQL. The UI workflow adds
`tests/operations.cjs`: global search, exact/repeated/invalid barcode input, confirmed
sales, role prerequisites, safe deletion/cancellation, attendance scoping, direct
forged-request denial, no-JavaScript lifecycle filters, and 320–1440px layouts.
Existing accounting and prescription suites remain enabled. Keyboard scanner input
is browser-simulated, not a real-device certification. Camera fallback is tested;
live physical-camera/USB/Bluetooth reliability and parallel-load tests are not claimed.

Standards references: GS1 check-digit calculator and GS1 Application Identifiers
(01/10/17) at gs1.org / ref.gs1.org; native BarcodeDetector compatibility at MDN.
