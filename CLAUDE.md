# Simplex Gestion — Project Context & Work Log

Prepared for hand-off to another developer or LLM. It describes the project, the conventions and data-model facts discovered, every piece of work done in this long session, the decisions behind it, known pitfalls, and what is still open.

> Nothing below was executed against the real database. All code was linted (`php -l`) or rendered in a test harness only. Treat every deliverable as "needs a test on real data".

---

## 1. Project

- **Product:** Simplex Gestion (simplexgestion.tn), a multi-tenant SaaS for commercial management (wholesalers, distributors, suppliers) in the **Tunisian market**.
- **Owner/developer:** Raslen, software engineer and entrepreneur, Tunisia.
- **Stack in this session:** Laravel + Blade on top of **UltimatePOS v6.5** (heavily customised), jQuery, Select2, yajra Datatables, jQuery Validate, toastr. UI language: **French**.
- **Local path:** `C:\Users\Med Raslen\Desktop\UltimatePOS_v6.5\` (Windows, `development` environment, logs in `storage/logs/laravel.log`).
- **Priorities repeatedly stated:** professional ERP look (not "ugly"), print-ready A4 documents, **performance is critical**, correct accounting, copy-paste-ready answers (full functions/files, not fragments).
- **Communication style:** the user is blunt and gets frustrated by partial snippets or wrong guesses. Deliver full files, never reformat his templates, and keep to the variable names/style he gives.

## 2. Data-model facts discovered (important, differs from stock UltimatePOS)

| Fact | Evidence |
|---|---|
| `sell_lines.unit_price` and `unit_price_inc_tax` are **TTC** in this database. Example: 6 × 30.000 at 19 % | Print showed P.U. HT = P.U. TTC = 30 |
| `sell_lines.item_tax` is the tax of the **whole line**, not per unit (28.739 for 6 × 30 TTC at 19 %) | Printed TVA 172.437 = 6 × 28.739 |
| So HT = TTC / (1 + rate), TVA = TTC − HT (exact, HT + TVA = TTC) | Verified arithmetic |
| `transactions.tax_amount` = **timbre fiscal** (order-level tax). The `tax` row of the receipt totals prints it with the label "Timbre fiscal" | `getReceiptDetails` lines 462-476 |
| `final_total` = `total_before_tax` − discount + `tax_amount` + shipping + packing + extras + round-off | UPOS rule + customisation |
| `total_before_tax` is the TTC sum of lines after line discounts | UPOS rule |
| `business->enable_timbre` / `timbre_value` drive the timbre; export sales and zero-tax sales may skip it | Business settings |
| `payment_lines` need `method` selected explicitly when eager-loading with a column list | Bug found in global invoice |
| Child payments (advance applied to a sale) have `transaction_id` = sale and `parent_id` = advance; do not skip them in sale payment aggregation | Discussed |
| In the contact payments tab the child payment arrives with an **empty `parent_id`**, so the parent id must be passed explicitly to the partial | Screenshot misalignment |
| Transaction types: `sell`, `sell_return`, `purchase`, `purchase_return`, `sell_transfer`/`purchase_transfer`, `stock_adjustment`, `opening_stock`, `ledger_discount`, `opening_balance`, `expense` | |
| Receipt details keys used by layouts: `invoice_no`, `invoice_heading`, `lines`, `subtotal`, `subtotal_exc_tax`, `discount`, `total_line_discount`, `tax`, `tax_label`, `taxes` (incl. `'Total TVA'`), `total`, `total_paid`, `total_due`, `payments`, `additional_expenses` | |

## 3. Accounting rules settled for the customer ledger

Customer balance = what he owes you. Running balance: `credit − debit`.

1. A **return** on a sale lowers the debt (credit).
2. A **cash refund paid on that return** (`transaction_payments` row on the `sell_return`) is a **debit**: it brings the debt back. Example that the user confirmed: unpaid sale 1240 → 15,379, return 540 → 14,839, cash refund 540 → 15,379, customer pays 7,000 → **8,379**. This is correct.
3. Analogy used: you owe him 100 (credit note), he owes you 1000; net 900; you pay him the 100 cash → he owes you 1000 again.
4. A clamp rule ("refund only up to the customer's credit") was tried and **removed**: it blocked a legitimate cash refund. Do not re-introduce it.
5. `getContactDue` and `getLedgerDetails` must give the same number. The agreed `getContactDue` (user's own version, two aggregated queries, includes `purchase_return` and subtracts `sell_return_paid` from "paid") matches the ledger's overall due.
6. Scenarios to test: paid 1000 + return 100 + cash refund 100 → **0**; unpaid 1000 + return 100 → **900**; paid 1000 + return 100 no refund → **−100**.
7. **Open design question:** a sell return created against an **unpaid** invoice stays "Impayé" even though no cash is due (the 200 was settled against the invoice). Proposed fix: derive the return's payment status from an *offset against the parent invoice* (`min(return_total, invoice_total − invoice_paid − earlier_returns)`), recomputed in `updatePaymentStatus` and whenever an invoice payment changes. **Do not** create a payment row for the offset (it would be counted as a refund). Not yet implemented in the user's code.

## 4. Work log (chronological)

### 4.1 Stock transfer module
- Actions column as a datatable dropdown, two documents: **Bon de sortie** and **Bon d'entrée**, printed **directly** (no new window).
- Pattern: controller `printBon` returns `{success:1, receipt:{html_content, print_title}}`; links use class `print-invoice` with `data-href`. Route `stock-transfers/bon/{id}/{type}` (`sortie|entree`) declared **before** the resource route.
- Dropdown items keep the existing JS hooks (`stock_transfer_status`, `delete_stock_transfer`; the delete handler selector was changed to `$(document).on('click','.delete_stock_transfer', ...)`).
- Design: rebuilt as a professional ERP document (partial `document.blade.php`, `$swap_parties`), after the user rejected two earlier designs ("ugly", "same as delivery note"). Bon d'entrée inverts the locations (goods **enter** the second location; bon de sortie leaves the first). Constraints: A4, `@page`, `print-color-adjust: exact`, no coloured total backgrounds, footer www.simplexgestion.tn.
- Files: `out/stock_transfer/partials/document.blade.php`, `print.blade.php`, `controller_and_routes.txt`.

### 4.2 Stock adjustment edit/update flow
- New edit screen + `update` in `StockAdjustmentController`. Strategy: cancel the old stock effect (as `destroy` does, using `num_f` for the old quantity) then re-apply the new one; `unit_price` preserved (a repricing bug was fixed by pre-filling it); duplicate-id issue from `Form::hidden` fixed.
- Files: `adj/StockAdjustmentController.php`, `adj/stock_adjustment/edit.blade.php`.

### 4.3 Opening stock
- Date column first in the table and in the "+" added row.
- Discussion: showing the *remaining* quantity when editing is confusing; recommended Initial / Used hint, as other ERPs do. The save() patch was offered; the user applied the date change manually.

### 4.4 Line taxes decimals
- Complaint: total line taxes summed as whole numbers. Root cause is downstream formatting; **awaiting the user's formatting code/log**. (Later discovery: `item_tax` is a line total in this DB, which also explains part of the confusion.)

### 4.5 Catalog search (Select2, 30k products API)
- Select2 widget with images that prefills the product form. Config object `CFG` with selectors `#name, #sku, #brand_id, #single_dsp_inc_tax, #upload_image`. Image extension bug (`svg+xml`) fixed with `.split('+')[0]`.
- Flashy French label "Rechercher dans le catalogue parmi +30 000 produits" with banner CSS.
- Files: `cat/out/catalog_search.js`, `catalog_search.css`.
- **Security note (still in effect):** the user pasted MongoDB Atlas credentials in chat. They must rotate the password, use a read-only user, restrict Network Access, keep credentials in `.env`, and never expose them in JavaScript.

### 4.6 POS performance
- `getSellLineRow` optimised: business pos_settings from session, `Cache::remember` (300 s) for tax dropdown and warranties, one Contact query with the `customer_group` relation, tax rate read from `$tax_dropdown['attributes'][id]['data-rate']` with `TaxRate::find` fallback. File: `pos/getSellLineRow.php`.
- The `sale_pos/product_row` view optimisation was offered but **not done**.

### 4.7 COGS card
- Opening-stock KPI replaced with a more useful KPI (options discussed; user chose in conversation).

### 4.8 Relevé de factures (contact ledger, Sales tab)
- Concept settled: a **recap document** for sales already invoiced individually (not a new invoice), with a checkbox column, selection → one document listing references and dates, for the customer's accounting. Tunisian practice: *facture récapitulative / relevé*, with date and reference per invoice.
- Brief for another LLM: `brief/releve_de_factures_brief.md`. **Awaiting the ledger Sales tab code** to implement.

### 4.9 Templates
- Delivery note: logo aligned with the "Bon de livraison" title.
- Invoice header redesign: invoice heading + number + date at the top, logo, business info and customer box below. Only a preview image (`inv/head.png`) was produced; the **Blade replacement for lines 213-261 was never delivered as text**.
- VAT breakdown print table (Taux / Base HT / Montant TVA / Total TTC), neutral borders, print CSS.

### 4.10 Ledger and due (see section 3)
- Files: `ledger/getLedgerDetails_optimized.php` (final), user's own `getContactDue` (final; also saved as `ledger/getContactDue_final.php`).
- Optimisations in `getLedgerDetails`: ~4 aggregated `SUM(IF(...))` payment queries instead of ~7 with full row loads, single `Contact::select('id','type')`, eager loading of sell/purchase line relations only for `format_3` or line details, period advance totals merged into one query. Period payments still loaded as rows (needed for ledger lines).
- Assumptions: `__paymentQuery` aliases `t` and `bl` and returns a plain builder; relations like `sell_lines.line_tax` exist.
- Suggested check: rename the old function `getLedgerDetailsOld`, compare outputs in tinker for several contacts, count queries with `DB::enableQueryLog()`.
- Suggested index: `transaction_payments.payment_for`.

### 4.11 Customer payments tab (contact)
- Requirement: hide the sales linked to a payment, with a button to show them.
- Final files: `pay/payment_row.blade.php`, `pay/contact_payments_tab.blade.php`.
  - Child include passes `'parent_payment_id' => $payment->id` (inside the `@foreach`).
  - Child `<tr>` is hidden with `class="related-sale-row" data-parent=...`; the date cell is drawn only when both `parent_id` and `parent_payment_id` are empty.
  - Button `.toggle-related-sales` with `data-target=".related-sale-row[data-parent='{{ $payment->id }}']"`; JS handler is delegated on `document` (needs adding to the page script).
- Lesson: pasting a bare `@include` replaced a whole `@foreach` and produced "Undefined variable $child_payment" and a blank page. **Always give full files.**

### 4.12 Payments grouped by method (sales aggregation)
- Bug: `payment_lines:id,transaction_id,amount,is_return` did not select `method`. Fix: add `method`. Do **not** skip payments with `parent_id` in sale aggregation. SQL alternative: `groupBy('method')` with `SUM(IF(is_return=1,-amount,amount))`.

### 4.13 Global invoice (`printGlobalInvoice`) — current state
Goal: print **one invoice from several selected sales** of one customer: all sale lines grouped, different price/discount on different lines, payments summed by method, taxes summed per rate.

Final file: `gi/printGlobalInvoice.php` (full method, lints clean).

Key decisions and facts:
- Lines are grouped by `product | variation | gross TTC price | net TTC price | tax_id`.
- **HT/TVA derived from TTC and the rate** (section 2). Taxes table: one row per rate (`TVA 19 %`) plus `taxes['Total TVA']` (always set; the layout reads it).
- `subtotal` = Σ `total_before_tax`; `subtotal_exc_tax` = net HT; `discount` = invoice-level discounts; `total_line_discount` = line discounts (both kept separate, like a normal invoice).
- `tax` row of the totals = **timbre fiscal**, labelled "Timbre fiscal" when the business enables it. `$single_timbre = true` → one timbre (`business->timbre_value`) added once, replacing whatever timbre the selected sales carried; the total is `Σ final_total − Σ tax_amount + timbre`.
- Guards: refuses selections spanning several locations; only own sales for users with `*_own` permission; sale-specific fields of the last sale (notes, barcode, sales person, shipping address) are blanked.
- Two `Log::warning` checks: (1) HT + TVA vs Σ `total_before_tax`; (2) components vs Σ `final_total`.
- `getReceiptDetails` is kept (about 10-20 queries on the last sale). A print is not a hot path, so it is not worth rewriting.
- Last user complaint: the timbre line was missing from the print; the fix was to make `$single_timbre = true` and apply it whenever the business has the timbre enabled, even when sales have `tax_amount = 0`. **Not yet verified by the user.**

## 5. Known pitfalls / lessons

1. Do not assume stock UltimatePOS semantics: this DB differs (`unit_price` TTC, `item_tax` line total, `tax_amount` = timbre).
2. Check variable names against the user's snippet; he is strict about style (one-line `@include` arrays, his `compact()` call).
3. Never output partial snippets that replace structure (`@foreach`, `@if`); give the entire file.
4. Do not change his views when he only shows them for understanding.
5. Python rewrites normalise line endings to LF (diffs may show whole file).
6. Never clamp or hide a real cash refund in the ledger.
7. Receipt layouts read specific keys; setting a key to a different meaning (for example `tax` = total TVA) breaks the totals block.

## 6. Open items

- [ ] Verify the global invoice on a real selection: HT, TVA per rate, timbre row, total; check `storage/logs` for the two warnings.
- [ ] Decide timbre policy for good (`$single_timbre` true = one per global invoice, false = as charged).
- [ ] Global invoice: reference `CLIENT-YYYY-MM` is not unique (two invoices for the same client in the same month collide); returns linked to selected sales are ignored; modifier lines (`parent_sell_line_id`) are excluded.
- [ ] Return status offset against an unpaid invoice (section 3, point 7).
- [ ] Relevé de factures: implement once the Sales tab code is provided.
- [ ] Invoice template header: deliver the Blade replacement text.
- [ ] `sale_pos/product_row` view optimisation.
- [ ] Line-taxes decimals: needs the formatting code/log.
- [ ] Add `transaction_payments.payment_for` index.
- [ ] Add the JS for `.toggle-related-sales` to the contact payments page.
- [ ] Rotate the exposed MongoDB credentials.

## 7. File index (scratchpad)

All under `/tmp/claude-0/-home-claude/3baf5b7a-ca39-5bce-b1b0-4912528036c6/scratchpad/`:

| Area | Files |
|---|---|
| Stock transfer | `out/stock_transfer/partials/document.blade.php`, `print.blade.php`, `controller_and_routes.txt` |
| Stock adjustment | `adj/StockAdjustmentController.php`, `adj/stock_adjustment/edit.blade.php` |
| Catalog search | `cat/out/catalog_search.js`, `catalog_search.css` |
| POS | `pos/getSellLineRow.php` |
| Relevé brief | `brief/releve_de_factures_brief.md` |
| Invoice header preview | `inv/head.html`, `inv/head.png` |
| Ledger | `ledger/getLedgerDetails_optimized.php`, `ledger/getContactDue_final.php` (`getLedgerDetails.php` is **obsolete**, discard it) |
| Payments tab | `pay/payment_row.blade.php`, `pay/contact_payments_tab.blade.php` |
| Global invoice | `gi/printGlobalInvoice.php` |
