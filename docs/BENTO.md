# Bento interface

The screen-only `public/bento.css` layer is loaded last by the shared layout. It
styles the sidebar, headers, cards, tables, controls, login, and existing workflow
screens without adding JavaScript, external assets, a build step, or dependencies.

The overview keeps its existing live queries and calculations. Its presentation
adds an asymmetrical welcome/quick-access row, four linked summaries, a wider sales
chart, stock-health card, recent sales, expiry watch, and reorder suggestions.
Quick-access links use the same `User::allows()` permissions as navigation.

Cards collapse at the existing mobile breakpoints. DOM and keyboard order stay
the same; cards are not visually reordered with CSS. Existing error summaries,
confirmation dialogs, search, notifications, chart tooltips, keyboard shortcuts,
server-rendered filters, and payment flows are retained. Empty states describe
only the current data, not the pharmacy's overall operational or clinical safety.

No controller, service, route, database schema, stored value, AFN formatting, or
Kabul-time calculation is changed. The stylesheet is explicitly screen-only so
receipt and prescription print styles remain independent.

## Verification

`node tests/bento.cjs` runs after the existing UI and controls suites in the Pharmacy
UI verification workflow. It uses only the disposable UI fixtures and checks
320–1920px widths, card/page overflow, long values, shortcut sizes, keyboard focus,
chart navigation, mobile navigation, screen/print separation, and no-JavaScript
navigation. It writes `bento-desktop.png`, `bento-mobile.png`, and its result log to
`ui-artifacts/`; these contain fictional test data, not a live pharmacy database.

The existing suites still exercise inventory, checkout, purchase posting, supplier
payments, cash-entry review, role permissions, and mobile workflow pages. The
other repository workflows continue verifying accounting and prescription logic.
