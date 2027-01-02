# Inventory planning and sales safeguards

## Inventory → Stock planning

The catalog and bento theme remain in place. Staff with both `sales.all` and
`stock.view` can also inspect a paginated planning table. Its filters are server
rendered: reorder review, expired/expiring, no movement, and all products. Stock,
expiry and demand insights use three bulk database queries, not one per product.
Existing inventory-only access does not grant access to global sales or batches.

Planning uses at most 30 completed Kabul calendar days and includes zero-sale days.
For a recently received product the observation window starts at its first receipt;
older retained sales extend that window when necessary. Today's partial demand is
excluded. With more than seven observed days, daily demand is 60% recent seven-day
mean plus 40% full-window mean; shorter histories use their observed mean.

The target is the greater of the manual product minimum and forecast demand over
lead + review days, plus a variability buffer. The buffer is
`ceil(min(1.28 * daily_sample_stddev * sqrt(lead_days), daily_demand * 7))` and is zero
for histories shorter than seven days. This is a bounded operational heuristic,
not a validated service-level guarantee or clinical recommendation.

`INVENTORY_LEAD_DAYS` and `INVENTORY_REVIEW_DAYS` default to 7 and 7; each is bounded
to 1–90. These are explicitly displayed assumptions, not measured supplier lead
times. Adjust locally and refresh Laravel configuration cache when applicable.
There are no new tables or columns.

Remaining lots are grouped by expiry date and simulated in earliest-expiry order.
Demand already allocated to earlier lots cannot also consume later lots. Quantities
expected to remain unused at expiry during the planning horizon are excluded from
planning cover, not removed from physical inventory. Expired/on-expiry-day stock
is shown separately. The 60-day watch estimates unused units; the no-movement view
requires 30 complete observed days with no sales and some usable stock.

Suggestions never create purchases, write off stock, modify prices or post a
journal. Demand lost during stockouts, pending orders, promotional demand, seasonal
patterns and clinical needs are not inferred. Verify supplier shelf life and
actual demand; a shortage estimate is not permission to dispense or purchase.
The full product catalog still loads in memory; this is not a large-catalog paging
or stockout-adjusted forecasting implementation.

## Sales and retries

FEFO picking (expiry then batch ID), expiry-day exclusion, the shared ERP writer
lock, guarded stock decrements, weighted-average costing and atomic journals remain.
The entire basket and payment are checked before inventory movement. The current
POS includes each quoted unit price so two offsetting price changes cannot pass
merely because the basket total is unchanged. Older clients without per-line prices
still receive the existing total-price validation.

An exact retry using an already-committed token returns the same receipt only to
the same operator with sales-view permission. Product quantities, quoted prices
when supplied, cash, total and prescription reference must match. A different user
or changed payload is rejected without writes. There is a second check under the
ERP lock to serialize simultaneous submissions. A read-only recovery is possible
after period closure; a new transaction in a closed period is still prohibited.
The tests exercise sequential retries; they do not constitute a parallel-load test.

The browser retains rejected quantities, including now-unavailable products, instead
of silently clamping or dropping them. Staff must reduce quantities or remove
unavailable lines explicitly. Whole-unit/cash checks, stock limits, barcode feedback
and explicit payment review are retained or tightened. No sensitive browser drafts
are persisted. Ordinary refresh/navigation does not save an unfinished basket.

## Sales reports

Search by receipt number, product name or SKU within the date range. Search terms
are bound and `%`/`_` are literal characters. A product match selects the whole
receipt: all receipt lines are included in totals and the top-product summary.
Dates use an inclusive start/exclusive next-day boundary. Totals, units, rounded
average receipt, cost (permission-controlled), gross profit and top products all
share the same authorized receipt set. Batch splits cannot duplicate header totals.
Existing permission dependencies already restrict profit to all-sales viewers;
the shared query additionally prevents future filter/scope drift.

## Verification

`php tests/inventory-math.php` runs without Laravel dependencies (20 checks, including
500 randomized cases). `php tests/inventory-sales.php` uses the guarded disposable
checkout bootstrap; `--mysql` accepts only an empty `pharmacy_mis_test` database.
CI tests PHP 8.2/8.4 on SQLite/MySQL. Existing ERP, access, prescription and template
suites remain enabled. `tests/inventory-sales.cjs` adds browser checks for filters,
320–1440px layouts, quoted prices, invalid quantities/cash, failed-basket restoration,
HTTP retry recovery, receipt search and no-JavaScript planning.
