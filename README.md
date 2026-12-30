# Tax‑Proof Coupons for WooCommerce

Offer **€5 off the whole cart** or **€5 off each eligible item**, including VAT. Choose the gross option on individual WooCommerce coupons. Existing coupons keep their settings.

[WordPress.org](https://wordpress.org/plugins/taxproof-coupons-for-woocommerce/) · [Support](https://wordpress.org/support/plugin/taxproof-coupons-for-woocommerce/) · [Changelog](https://github.com/s-a-s-k-i-a/tax-proof-coupons/blob/main/CHANGELOG.md) · [Donate](https://isla-stud.io/donate/)

## Set up your first coupon

1. Activate WooCommerce. Under **Plugins → Add New Plugin**, search for **Tax-Proof Coupons for WooCommerce**, install it and activate it. For manual installation, upload the plugin ZIP from WordPress.org.
2. If **Marketing → Coupons** is missing, enable coupons under **WooCommerce → Settings → General**.
3. Create a coupon such as `SAVE35`. Under **General**, select **Fixed cart discount**, enter **35** and check **Apply coupon after tax**. Publish or update the coupon.
4. Try the code in a test cart with tax displayed and no fees or shipping. Compare the total before and after applying it, then check the order confirmation.

| Eligible products | Before coupon | Coupon | Customer pays |
| --- | ---: | ---: | ---: |
| €33 net at 19% VAT | €39.27 | €35 | €4.27 |
| €100 net at 19% plus €10 net at 7% | €129.70 | €5 | €124.70 |
| €100 net at 19% plus €10 net at 7% | €129.70 | €50 | €79.70 |
| €46.60 including tax | €46.60 | €50 | €0.00 |

## Offer €5 off each eligible item

In **Marketing → Coupons**, choose **Fixed product discount**, enter **5** and check **Gross discount per eligible item**. Use **Usage restriction** to select products or categories. Under **Usage limits**, set **Limit usage to X items** if the offer should cover only part of the basket.

- One €100 product at 19% VAT and one €10 product at 7% VAT cost €129.70 together. With a €5 gross product coupon the customer pays €119.70. With a €5 gross cart coupon the customer pays €124.70.
- Three eligible units receive up to €15. A two-item limit reduces that maximum to €10.
- If one unit costs €3.57 including VAT, its discount stops at €3.57. The unused €1.43 expires for that unit.

WooCommerce decides which items qualify and in which order coupons apply. With sequential discounts a later percentage applies to a smaller amount. Check the combined saving at checkout before advertising stacked offers.

## What changes in my store?

**Only coupons you select.** Each fixed discount type has its own checkbox. Switching types clears the previous choice. Percentage coupons, third-party types and free shipping keep their usual behavior.

**The discount is limited to eligible goods.** Shipping and fees do not increase that limit. WooCommerce handles tax rates, eligibility, rounding and free shipping. For catalog prices excluding tax, the plugin converts the discount using each product line's tax rate. For tax-inclusive catalog prices, WooCommerce already distributes a gross amount.

**Check your currency settings.** WooCommerce uses the number of decimal places configured in your shop. The plugin does not convert currencies. Check your tax and invoice setup separately.

## Requirements and test coverage

The minimum versions are WordPress 6.5, PHP 7.4 and WooCommerce 8.8. Your WooCommerce release may require a newer WordPress version. The plugin is licensed under GPLv2 or later.

Local 1.1.0 tests cover WordPress 7.2 and WooCommerce 11.4.2, including Cart and Checkout Blocks and HPOS. The [test notes](https://github.com/s-a-s-k-i-a/tax-proof-coupons/blob/main/docs/TESTING.md) list the older stack, currency cases and exact scope. The plugin stores the gross, net and tax split as hidden coupon item metadata. It includes integrations for WPML/WCML and Germanized Pro/StoreaBill. In a bilingual test store the two-item example kept its €10 discount after switching languages. With a fixed test exchange rate of 2 the order and invoice showed a $20 discount and $239.40 due. See the test notes for the versions and scenarios covered.

## Development

GitHub is the canonical source. WordPress.org SVN is the release mirror. See [development](https://github.com/s-a-s-k-i-a/tax-proof-coupons/blob/main/docs/DEVELOPMENT.md), [testing](https://github.com/s-a-s-k-i-a/tax-proof-coupons/blob/main/docs/TESTING.md) and [releasing](https://github.com/s-a-s-k-i-a/tax-proof-coupons/blob/main/docs/RELEASING.md).

## Changelog

### 1.1.0 (unreleased)

- Add an optional gross amount per eligible unit to fixed product coupons. WooCommerce selects the eligible items and enforces the usage limit.
- Keep the unit amount, applied quantity and actual discount with the order. Recalculate eligible amounts when an order is edited.
- Show a separate rounding difference in the StoreaBill invoice tax breakdown when individually rounded rates differ from the combined tax by one minor currency unit.

### 1.0.10 — 2026-12-30

- Fix a one-cent difference when splitting a single gross coupon across products with different VAT rates. A €5 coupon on the €129.70 example now leaves €124.70 to pay.
- Prevent an extra discount when WooCommerce distributes the last few cents or yen across multiple products.
- Keep the discount on repeated cart calculations in WooCommerce 8.8.
- Fix a rounding difference that could show a ¥35 coupon as ¥36 in the cart or order confirmation even when the amount payable was correct.

### 1.0.9

**For store owners**

- Enable the after-tax checkbox only for fixed-cart coupons.
- Immediately disable and clear the checkbox after selecting another coupon type and explain why the option is unavailable.

**For developers**

- Enforce the fixed-cart restriction during persistence and remove stale metadata from unsupported coupon types.
- Reject malformed checkbox input and cover valid, stale, unsupported, and forged states with regressions and LocalWP admin E2E.

### 1.0.8

**For store owners**

- Fixed a possible one-cent difference in StoreaBill's aggregate invoice discount for small gross coupons in mixed-tax orders.
- Kept the payable invoice total, tax totals, coupon settings, and normal WooCommerce behavior unchanged.

**For developers**

- Resolve StoreaBill's invoice and order wrapper layers before reading the persisted WooCommerce coupon metadata.
- Added a wrapper-contract regression and verified finalized PDFs with Germanized Pro/StoreaBill 4.3.4.

### 1.0.7

**For store owners**

- Added a plain-language explanation, a worked example, explicit limits, and upgrade guidance.
- Corrected the installation folder and historical release dates.
- No coupon calculation or setting changed in this release.

**For developers**

- Separated user-visible behavior from implementation details and qualified compatibility claims.
- Documented the exact WooCommerce calculation boundary without tax-compliance guarantees.

### 1.0.6

**For store owners**

- Fixed negative saved order totals in the WPML/WCML path.
- Fixed mixed-tax carts, oversized coupons, and unstable repeated calculations.

**For developers**

- Added per-line gross allocation and per-distribution state reset.
- Corrected checkout coupon-item persistence for HPOS and Checkout Block.
- Added unit, Playground cart, Advanced Dynamic Pricing, and browser E2E regressions.

### 1.0.5

- Refactored the plugin into a lean core service with isolated StoreaBill and WPML integrations.
- Fixed carts where the configured gross coupon amount exceeds the discountable order value.
- Removed release-time debug logging and total-adjustment hacks from the wp.org build.
- Persist the gross/net/tax split on order coupon items for more reliable invoice generation.

### 1.0.4

- **Verbesserte Präzision**: Neue präzise Berechnungsmethode für exakte Steuerumrechnungen
- **Erweiterte Anzeige-Funktionen**: Verbesserte Coupon-Anzeige im Warenkorb und Checkout
- **StoreaBill/Germanized Pro Integration**: Vollständige Kompatibilität mit Germanized Pro für Rechnungsgenerierung
- **Admin-Verbesserungen**: Detaillierte Anzeige von Netto- und Bruttobeträgen in der WooCommerce Admin-Oberfläche
- **Erweiterte Metadaten-Speicherung**: Präzise Speicherung von Coupon-Beträgen mit hoher Genauigkeit
- **Hook-Integration**: Neue Hooks für bessere Integration mit WooCommerce und Drittanbieter-Plugins
- **Performance-Optimierungen**: Verbesserte Berechnungslogik für komplexe Steuerszenarien

### 1.0.3

- Ensuring unique namespace
- Added Requires plugins plugin header

### 1.0.2

- Fixed class and method visibility issues.
- Ensured coupon applies only once per order.

### 1.0.1

- Initial addition of gross-to-net conversion logic for fixed-cart coupons.

## Contributing

Pull requests and issues welcome on [GitHub](https://github.com/s-a-s-k-i-a/tax-proof-coupons).
