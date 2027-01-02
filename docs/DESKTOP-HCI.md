# Desktop bento / HCI review

## Scope and method

Heuristic inspection of the repository, existing browser screenshots and the
primary sales, inventory, shelf, loss and staff workflows. This is not a study with
pharmacy employees, a WCAG certification, or a validated clinical-safety assessment.
The application remains Laravel/Blade in a browser; no native Windows installer,
Electron wrapper, offline transaction mode or new server dependency is introduced.

## Findings and implemented responses

| Finding in the previous interface | Severity / task impact | Implemented response |
| --- | --- | --- |
| Long undifferentiated navigation grew to roughly twenty links; the account area scrolled out with it. | High: finding a daily task and signing out require unnecessary scanning. | Grouped native disclosures. Daily tasks and the current section open by default; menu scrolls independently of the pinned identity/account area on desktop. |
| Large generic headings and introductory content preceded operational summaries. | Medium: important figures start lower on ordinary desktop displays. | Smaller page chrome, meaningful section label, data-first dashboard DOM order, shorter task-oriented introduction. |
| Basket text was cramped in the narrow checkout column, while the product catalog extended down the page. | High: package/lot/quantity/payment information is harder to compare. | Wider basket, separate catalog and payment surfaces, numbered task headings, keyboard-scrollable catalog/basket regions. Tall desktop windows use a bounded workbench; shorter windows and verbose errors retain natural scrolling. |
| Many helper/table labels were 10–11px and interface spacing had only one density. | Medium: reduced readability and inefficient use of large displays. | 14px core inputs, 13px table/body support text, generally 12px secondary labels; comfortable default plus an opt-in compact spacing mode. Narrow/touch layouts remain comfortable. |
| Search was mouse/Tab oriented and keyboard shortcuts had no central reference. | Medium: accelerators are harder to discover. | Search-result arrow navigation, visible View/Help controls, keyboard reference, existing native modal focus behavior. |
| Everyday and destructive actions shared similar card treatment. | High consequence: potential confusion around archive/delete tasks. | Visually distinct warning cards and destructive-action styling; all existing password, SKU, permission and confirmation checks remain. |
| Growing styles combined different greens, purple branding, radii and table treatments. | Medium: weak visual consistency. | Single green/sage workbench palette, consistent card/control radii, restrained elevation, unified tables, strong focus outlines, no card hover movement. |

Severity is an evaluator judgment, not an observed error rate. No claimed task-time
or error-rate improvement is inferred from this inspection.

## Layout contract

The shared `desktop.css` layer loads last and is restricted to screen media.
`desktop-navigation` and `desktop-tools` are Blade partials: permissions remain the
existing server allow-list. Native details keep section navigation usable without
JavaScript; mobile no-script navigation stays available. The active group expands
on server render and on browser restoration.

The dashboard's summary cards now precede its task panel in actual markup, preserving
reading/tab order. Existing live values, charts, periods and formulas are unchanged.
The point-of-sale form retains all IDs, names, CSRF/token inputs and confirmation
paths. The sale payment block is not moved outside the form. New scroll regions are
keyboard focusable and named. Critical errors and prescription controls may grow the
page rather than being clipped behind a fixed footer.

`desktop.js` stores only `comfortable` or `compact` under a versioned browser display
key. It never persists sales, customer/patient information or employee records.
Storage denial does not prevent changing the current page's density. Compact mode
changes vertical spacing on wide screens, not financial values, quantities, access
rights or font size. Browser zoom remains enabled. Touch screens retain comfortable
controls. View and Help controls are hidden until the local enhancement is loaded.

Search arrow keys operate on existing visible links. Tab and Enter keep native
behavior. Closing a dialog never submits a sale. No global shortcuts confirm
payments, remove drugs or override permission checks.

## Validation

The existing UI, operations, accounting, prescription, role and inventory workflows
remain enabled. `tests/desktop-hci.cjs` additionally exercises frame geometry,
current-group discovery, keyboard disclosures, display persistence/reset/storage
failure, search keyboard navigation, readable foreground/background token pairs,
wide and narrow layouts, long catalog/basket overflow, checkout review cancellation,
print-media separation, no-script navigation and restricted-role navigation.
Screenshots contain the existing fictional fixtures. No live database is used.

Automated checks cannot establish overall accessibility or real user performance.
Screen-reader sessions, actual scanner hardware, diverse desktop scaling settings
and representative employee usability testing remain outside this verification.

## Design references

Microsoft: predictable navigation and grouping in desktop applications.
https://learn.microsoft.com/en-us/windows/apps/design/basics/navigation-basics
Microsoft: command placement and interaction surfaces.
https://learn.microsoft.com/en-us/windows/apps/design/basics/commanding-basics
W3C: Focus Not Obscured (Minimum), including scroll padding for fixed UI.
https://www.w3.org/WAI/WCAG22/Understanding/focus-not-obscured-minimum
W3C: WCAG 2.2 target size and other new criteria.
https://www.w3.org/WAI/standards-guidelines/wcag/new-in-22/
