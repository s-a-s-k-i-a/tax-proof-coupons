# Testing

The test pyramid has four layers:

1. `composer test` verifies pure allocation invariants.
2. `composer lint` checks WordPress coding standards and PHP 7.4 compatibility.
3. `./scripts/test-playground.sh` runs real WooCommerce cart scenarios for 19%, mixed 19%/7%, oversized coupons, tax-inclusive catalog prices, repeated direct totals calculations, zero and three decimal places, and a smoke with the current WordPress.org Advanced Dynamic Pricing build. Use Node.js 22 as in CI.
4. Browser E2E completes a Checkout Block order and verifies the persisted HPOS order total and hidden coupon-item metadata. The WPML contract blueprint activates only the plugin's existing WCML branch; use current licensed WPML/WCML builds for the final compatibility smoke when available.

For release testing, record WordPress, WooCommerce, PHP, browser, third-party plugin versions, inputs, expected values, actual values, and the resulting order ID.

For readme-only publication, run `./scripts/test-wporg-readme.sh` as well as the release-content and drift regression scripts. It uses a disposable real SVN repository to cover success, exact two-path commits, idempotence, main/manual gates, missing credentials, version mismatch, missing tags, non-readme drift (including nested readmes), symlink rejection, concurrent plugin edits, and unrelated repository edits. No live credentials or remote SVN writes are used. Runtime cart/order and licensed-plugin retests are required when their behavior changes, not for prose-only metadata publication.

## 1.1.0 local candidate — 30 December 2026

Use a **disposable shop** with external requests, email and real payments disabled. From the WordPress root, run `wp eval-file` for each of the following files in the source checkout. They change settings and create synthetic products, coupons and orders.

1. `tests/playground/setup-store.php`
2. `tests/playground/assert-cart-scenarios.php`
3. `tests/playground/assert-product-coupons.php`

The last script runs in the standard and Advanced Dynamic Pricing blueprints. Check the gross saving and payable amount twice in the cart, then after checkout, tax recalculation and two coupon recalculations on reloaded orders. Check the coupon item and the recorded gross amount independently. Keep the existing eleven fixed-cart expectations below.

| Fixed product discount with the gross option enabled | Gross discount | Payable |
| --- | ---: | ---: |
| 3 × €100 net at 19%, €5 each | €15.00 | €342.00 |
| 2 × €100 net at 19% and €10 net at 7%, €5 each | €15.00 | €233.70 |
| 3 × €39.27 including tax, €5 each | €15.00 | €102.81 |
| 3 × €2.99 net at 19%, €5 for one unit only | €3.55 | €7.12 |
| ¥33 net at 19%, ¥35 per item | ¥35 | ¥4 |
| 3 × €100 net at 19% and €10 net at 7%, €5 on two units | €10.00 | €357.70 |
| Same mixed basket as the second row in KWD | 15.000 | 233.700 |

For the capped case the whole line drops from €10.67 to €7.12. Confirm a €2.99 net reduction plus €0.56 tax. For JPY expect ¥30 plus ¥5. Repeat with HPOS disabled. Check coupon combinations with a percentage and a gross fixed-cart coupon, including reverse entry order. With Advanced Dynamic Pricing 5.0.2, a 10% price rule for two €100 net units at 19% gives €214.20 before the product coupon and €204.20 after.

### Checkout and invoice checks

- Upgrade from 1.0.10 via the plugin upload screen. Compare existing coupon settings, completed order and finalized invoice bytes. Create a fixed product discount in the editor, enable **Gross discount per eligible item**, save and reopen. Check that changing type clears the option.
- Use both classic and block checkout. For one of each mixed-rate product, compare €119.70 with a €5 product coupon and €124.70 with a €5 cart coupon. Under WPML CMS 6.0.1, String Translation 6.0.0 and WCML 6.0.0, switch languages and currencies separately and together. At a local rate of 2 expect $239.40 and $249.40 respectively. Repeat the currency switch with standalone WCML.
- With Germanized 4.2.2, Pro 5.0.2 and StoreaBill 4.0.1 compare HPOS, confirmation and finalized PDFs. For the €233.70 case with subtotal rounding, the two printed taxes (€36.40 and €0.37) add up to one cent less than the recorded €36.78. Check the displayed €0.01 rounding difference and €196.92 net. With line rounding expect €196.93 net and €36.77 tax. Reconcile partial and full credit notes against the original PDFs.

Local checks covered the two Playground version combinations below and PHP 8.4.29 on both WordPress/WooCommerce pairs. The licensed checkout checks used WordPress 7.2 and WooCommerce 11.4.2. The Playground WCML shim is a separate contract test.

## 1.0.10 candidate — 30 December 2026

Playground CLI 3.1.46, Node 22.23.2. The eleven cases below passed on WordPress 6.5.15 / PHP 7.4.33 / WooCommerce 8.8.5 and WordPress 7.2 / PHP 8.3.32 / WooCommerce 11.4.2. The latter also passed with the WCML activation shim and, separately, Advanced Dynamic Pricing 5.0.2 with default settings. Versions, active plugins and results were read back from each disposable site.

| Scenario | Gross discount | Payable |
| --- | ---: | ---: |
| EUR, 19% on €33 net | 35.00 | 4.27 |
| EUR, 19% and 7% | 50.00 | 79.70 |
| EUR, mixed rates, line rounding | 5.00 | 124.70 |
| EUR, mixed rates, subtotal rounding | 5.00 | 124.70 |
| EUR, mixed rates, five cents | 0.05 | 129.65 |
| EUR, €50 coupon capped to tax-inclusive goods | 46.60 | 0.00 |
| EUR, €39.27 including tax | 35.00 | 4.27 |
| KWD, 3 decimals | 35.000 | 4.270 |
| KWD, mixed rates | 5.000 | 124.700 |
| JPY, 0 decimals | 35 | 4 |
| JPY, mixed rates | 5 | 125 |

For the currency cases, use 33 net at 19% or, for mixed rates, 100 net at 19% and 10 net at 7%. These tests exercise decimal precision, not exchange rates. Compare the direct second calculation, coupon item split and gross metadata. The JPY regression also simulates the Store API draft recalculation and checks that a processing order stays unchanged.

### Browser and invoice acceptance

Use the candidate ZIP in a disposable shop with WordPress 7.2, WooCommerce 11.4.2, PHP 8.4.29, MariaDB 11.4.13 and HPOS. The local browser run used Chromium 153, WCML 5.9.3 in standalone mode, Germanized 4.0.10, Germanized Pro 4.3.4 and its bundled StoreaBill 3.6.1.

1. Add one of each mixed-rate product. Use tax-exclusive catalog prices, gross display, no shipping or fees and a single opted-in fixed-cart coupon. Apply `taxproof5` via the cart form. Complete a guest order using the local test payment method.
2. Repeat in both classic and block cart/checkout with WooCommerce tax rounding at subtotal turned off and on. Before the fix, line rounding produced €124.71 and subtotal rounding produced a €124.70 invoice with visible rows adding up to €124.71.
3. Check the confirmation, mark the synthetic order complete, reload HPOS and finalize a StoreaBill invoice. Expect €4.39 net discount plus €0.61 tax reduction. The PDF should show €110.00 less €4.39, then €105.61 plus €18.52 and €0.57 in taxes, for €124.70.
4. For the unfiltered WooCommerce remainder path, repeat with `taxproof005` (€0.05) and in a zero-decimal JPY shop with `taxproof5` (¥5). Compare both checkout types, persisted amounts and printed totals.
5. For a currency switch, apply the €5 coupon on /cart/ and select USD in WCML at a fixed test rate of 2. Expect $259.40 less $10.00, leaving $249.40.
6. For a language switch, enable WPML Multilingual CMS 6.0.1, String Translation 6.0.0 and WCML 5.9.3 in multilingual mode. Link German and English translations of both products, the cart and the checkout. Keep Germany and EUR selected. Apply `taxproof5` once, then use the language switcher in the cart. Complete the order in the target language.

Both language tests passed in fresh guest sessions. Classic checkout switched from German to English and Checkout Block from English to German. Each cart kept one of each translated product and one €5 coupon. The confirmation, HPOS order and finalized StoreaBill PDF agreed on €124.70. HPOS recorded the target language and the coupon split matched step 3. The currency switch in step 5 was a separate test.

Repeat the published ZIP smoke after approved deployment.

The final local build passed 16 guest orders and 16 finalized PDF checks. Classic orders 61, 62, 63, 64, 65, 73, 74, 75, 76, 83 and 85 covered both rounding modes, both small coupons, base and capped amounts, tax-inclusive pricing, JPY and the USD switch. Block orders 68, 69, 70, 79 and 80 covered both rounding modes on €5, the €0.05 remainder and the ¥35 and ¥5 cases. The original JPY single-product split remained ¥30 net plus ¥5 tax. No real payment was made.

## WordPress 7.1 metadata verification — 9 October 2026

For issue [#31](https://github.com/s-a-s-k-i-a/tax-proof-coupons/issues/31), plugin 1.0.9 passed all three existing Playground blueprints with both `preferredVersions.wp` and CLI `--wp` explicitly set to `7.1`, using `@wp-playground/cli@3.1.46`. A final WP-CLI step asserted the actual WordPress 7.1.x runtime and completion of all four cart scenarios, then persisted a JSON receipt to a separate scratch mount; those receipts were read back outside Playground.

The actual runtime was **WordPress 7.1.3, PHP 8.3.32, WooCommerce 11.2.0** in all three runs. The WPML-contract run recorded `WCML_VERSION=contract-test`; the Advanced Dynamic Pricing smoke recorded the active public plugin version **4.14.0** with its default configuration, not a custom pricing-rule matrix.

Each blueprint passed the existing gross-discount/payable-total expectations: base 35.00/4.27 EUR, mixed 19%/7% rates 50.00/79.70 EUR, oversized tax-inclusive coupon 46.60/0.00 EUR, and tax-inclusive catalog 35.00/4.27 EUR. Each scenario also passed its existing direct repeated-totals assertions.

This cart/runtime verification supports `Tested up to: 7.1`; it does not claim a new browser checkout/order/HPOS test or licensed WPML/WCML/StoreaBill validation on WordPress 7.1. The historical 1.0.9 compatibility paragraph and licensed-plugin receipts remain unchanged. Only disposable Playground sites were used; the persistent LocalWP installation was not modified.

## Persistent LocalWP release smoke

The dedicated LocalWP site **Tax-proof Coupons for WooCommerce** complements the disposable Playground matrix. Its default WordPress root is `~/Local Sites/tax-proof-coupons-for-woocommerce/app/public`. LocalWP runtime files, database contents, generated products, credentials, and logs stay outside Git.

Start the site in LocalWP, then run:

```bash
./scripts/test-localwp.sh info
./scripts/test-localwp.sh smoke 1.0.9
```

`smoke` installs the exact public WordPress.org release ZIP, activates the current WooCommerce release, resets the dedicated tax/product/coupon fixture, and runs the same base, mixed-rate, oversized, tax-inclusive, and repeated-totals assertions used in Playground. The fixture deletes and recreates WooCommerce tax rates, so never point this runner at a customer, staging, or general-purpose local site. Override the site name only for another explicitly disposable test installation:

```bash
TPC_LOCAL_SITE_NAME='Another disposable site' ./scripts/test-localwp.sh test
```

For the browser layer, add **Tax test product** to the cart, apply `taxproof35`, and verify both Cart Block and Checkout Block show a 35.00 EUR discount, a 4.27 EUR total, and 0.68 EUR VAT. Do not place an order unless persisted order/HPOS behavior is the test target. Final release smoke must use the downloadable WordPress.org ZIP rather than a source-directory symlink.

## Licensed StoreaBill compatibility smoke

StoreaBill is bundled with the proprietary Germanized Pro plugin and is therefore not committed to this repository or installed in public CI. Before a release that changes order coupon metadata or invoice integration, activate the licensed builds on the dedicated LocalWP site and record their exact versions.

The 1.0.8 compatibility smoke used Germanized 4.0.10 and Germanized Pro/StoreaBill 4.3.4. It synchronized and finalized PDF invoices for a 19% cart, mixed 19%/7% carts where one or both tax lines remained payable, tax-inclusive catalog prices, and an oversized coupon producing a zero-total order. For every invoice, compare the WooCommerce and StoreaBill payable total and tax total, the persisted Tax-Proof gross coupon metadata and StoreaBill aggregate discount, and confirm that the finalized document stream is a readable PDF.
