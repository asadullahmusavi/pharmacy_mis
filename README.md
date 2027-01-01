# Pharmacy MIS

An English, single-location pharmacy register for Afghanistan. Laravel 12, MySQL, Blade, local CSS and JavaScript. The interface uses whole AFN and Kabul time. No Node build or external UI services are required.

## Windows installation

Install Git, PHP 8.2 or newer with PDO MySQL, OpenSSL, mbstring, XML, fileinfo and zip, Composer 2 and MySQL 8. Start MySQL on localhost. Use a dedicated MySQL account with permission to create and maintain the database named **pharmacy mis**. The space is intentional.

From PowerShell run the following on first use.

    git clone --single-branch --branch main https://github.com/asadullahmusavi/pharmacy_mis.git D:\pharmacy_mis
    cd D:\pharmacy_mis
    powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\Start-Pharmacy.ps1

The launcher uses the local XAMPP defaults (127.0.0.1, port 3306, root, blank password). For a customized installation, supply PHARMACY_DB_USER, PHARMACY_DB_PORT and PHARMACY_DB_PASSWORD through your local environment before first launch. Existing .env settings are preserved. Only use blank credentials on an isolated local test installation.

The first launch creates a manager and prints a unique password once. Save it privately. Later runs keep existing accounts. The default register is empty. For a disposable training installation, append **-Demo** to the first launch command to create fictional Afghan inventory and sales. Open http://127.0.0.1:8085 and sign in. Stop with Ctrl+C.

From the project directory, run the following for later updates.

    powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\setup\update.ps1

The updater checks the remote and branch and uses fast-forward pulls. It preserves .env and runs pending migrations. Back up first. If you have an existing database, restore its original .env and key before starting. Never commit credentials, customer data or backups.

## Daily use

1. Add staff from the terminal with **php artisan staff:add cashier** or **php artisan staff:add manager**. Only give manager access to authorized personnel. Managers can receive stock, change prices and sale restrictions, withdraw items and confirm restricted sales.
2. Add suppliers and products. Assign a distinct SKU to each strength and sale unit. Verify the sale policy for every product. Demo values are illustrative.
3. Receive each invoice line in Stock entries. Use the same unit for cost, stock and sales. A lot becomes unavailable at the start of its expiry date. The dashboard flags batches within 60 days and quantities at or below the reorder point.
4. Scan a SKU and press Enter or select an item. Physically match the lots allocated by earliest expiry and check the receipt. Use only an opaque prescription reference after manual verification. Never enter patient details. Collect cash and print the receipt.
5. Reconcile the register with Sales reports. Gross profit uses the recorded cost of the batches sold. Use Withdraw for expired, damaged or recalled stock and record a reason.

## Maintenance and verification

- Keep encrypted backups of MySQL and .env separately. Before updates, use mysqldump with a secure destination and test recovery on an isolated instance. For example, from PowerShell with an existing protected backup folder, run **mysqldump -u root -p --single-transaction --result-file=D:\Backups\pharmacy-YYYYMMDD.sql "pharmacy mis"** using a new filename each time.
- Run **php tests/checkout.php** using PDO SQLite for in-memory checks. For MySQL, create a separate empty **pharmacy_mis_test** and run **php tests/checkout.php --mysql**. It leaves test records there. Never use a live database for tests.
- Run **composer audit**, **php artisan migrate:status** and **php artisan view:cache** after dependency changes. Check storage/logs for failures. Maintain schema history with new migrations.
- The local development server binds to loopback. Before live operation, arrange qualified local review of dispensing, prescription controls, receipt requirements, backups, access control and deployment. There is no clinical decision support, automated prescription validation, insurance, refunds, or controlled-drug register. The application does not certify legal compliance.

Design references include [Farmaku](https://dribbble.com/shots/26757622-Farmaku-Admin-Pharmacy-Dashboard-Website-UI-Design) and [PharmaFlow BD](https://dribbble.com/shots/27688776-PharmaFlow-BD-Pharmacy-Management-Dashboard). Local icons use Lucide under the license in public/LUCIDE-LICENSE.txt.

## Dashboard, billing and prescriptions

The update runs a migration on startup. Stop the previous server and back up both the database and the matching .env before upgrading. Preserve APP_KEY to decrypt existing prescription copies. The migration replaces products.unit with a reference to units and moves sales.rx into prescriptions. Prescription items reference dispensed products and consolidate quantities across lots. Verified copies prevent a destructive migration rollback.

- Sales trend uses Kabul calendar days, including today. Select 7D, 14D or 30D. Hover, focus or tap a point for the exact amount.
- Stock health counts products using only usable batches. Low stock includes positive quantities at or below the reorder threshold. Empty products are counted separately in the chart.
- For each product the suggested order is the larger of the reorder threshold and 14 days of demand, rounded up, less usable stock, floored at zero. The daily average uses the preceding 30 complete days including zero days. Products with short histories can be underestimated. Review suggestions manually.
- For a cash bill, review the payment, complete the sale and select **Print bill**. Reopen bills from Sales reports. Choose A4 in the print dialog and disable browser headers and footers.
- For a dispensing copy, a manager attaches the original reference at checkout and opens **Prepare prescription copy** from the bill or the Prescriptions register. Enter the patient code, original prescriber, date and verbatim directions for each applicable product. Verify against the original before saving. The verified record is locked. The patient code, prescriber and directions are encrypted. The reference is searchable database text and should contain no identifying details. Select **Print prescription** to print a copy. This workflow cannot issue a new prescription.
