=== Tax‑Proof Coupons for WooCommerce ===
Contributors: Jyria
Donate link: https://isla-stud.io/donate/
Tags: woocommerce, coupon, tax, discount
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Offer a fixed WooCommerce discount including VAT per cart or per eligible item. Choose which coupons use it, even with mixed tax rates.

== Description ==
Choose how much customers save including VAT. Apply one fixed amount to the whole cart or a fixed amount to each eligible unit.

= What does it do? =

Choose **Apply coupon after tax** for a fixed cart discount or **Gross discount per eligible item** for a fixed product discount. WooCommerce calculates tax using the rate for each product and the customer’s tax location.

For example, a product priced at €33 before 19% VAT costs €39.27. Apply a €35 coupon and the customer pays €4.27, including €0.68 VAT. Shipping and fees are excluded from this example.

A mixed cart with €100 at 19% VAT and €10 at 7% VAT, both before tax, comes to €129.70. A €5 gross cart coupon brings the total to €124.70. A €5 gross product coupon on both items brings it to €119.70.

This is useful when a fixed promotional value should not become larger or smaller merely because eligible products use different VAT rates or the customer's tax location changes.

= What are the limits? =

* The two options are independent. Changing the coupon type clears the previous option. Percentage coupons and third-party types keep their own calculations.
* The effective discount cannot exceed the value of the eligible product lines. Shipping, fees, excluded products, and other non-discountable amounts do not increase that limit.
* Displayed and stored amounts follow WooCommerce's configured currency precision and rounding.
* The plugin does not choose tax rates, change product prices, replace a tax engine, or provide tax or legal advice.

= Compatibility =

Requires WordPress 6.5 or later, PHP 7.4 or later and WooCommerce 8.8 or later. Check your WooCommerce version's own WordPress requirements too.

Tested with WordPress 7.2, WooCommerce 11.4.2, Cart and Checkout Blocks and High-Performance Order Storage (HPOS). The plugin includes integrations for WPML/WCML and Germanized Pro/StoreaBill. Check your combination of versions and invoice settings in a test store before going live.

== Installation ==
1. Activate WooCommerce. Go to **Plugins → Add New Plugin**, search for **Tax-Proof Coupons for WooCommerce**, then install and activate it. You can also upload the plugin ZIP from WordPress.org.
2. Make sure coupons are enabled under **WooCommerce → Settings → General**.
3. Go to **Marketing → Coupons** and create or edit a coupon.
4. Choose **Fixed cart discount** and check **Apply coupon after tax**, or choose **Fixed product discount** and check **Gross discount per eligible item**. Enter the amount including tax. Publish or update the coupon.
5. Apply the code to a test cart and compare the totals before and after the discount.

== Frequently Asked Questions ==
= Why is this needed? =
When catalog prices exclude tax, a regular fixed-cart coupon can reduce the customer's total by more than the amount you entered. Enable this option when the advertised saving already includes tax.

= Does it convert currencies? =
No. The plugin uses your shop's currency precision. With zero decimal places, for example, a ¥35 coupon on ¥39 of eligible products leaves ¥4 to pay. If you use a currency switcher, test each currency and its rounding settings separately.

= Why an option for each coupon? =
A shop may need both kinds of discount. For example, a shop serving private and business customers might advertise “€10 off” to consumers, meaning they should pay exactly €10 less including tax. For business customers, it might offer a discount agreed on a net basis, with tax calculated afterwards.

The checkbox lets the merchant choose the intended meaning for each coupon. It also prevents installing the plugin from automatically changing existing coupons.

“After tax” refers to the intended gross saving. The plugin converts it into the appropriate net discounts, and WooCommerce still handles the tax calculation.

= How do I give €5 off up to two items? =
Choose a fixed product discount, enter 5 and check **Gross discount per eligible item**. Set **Limit usage to X items** to 2. Three eligible units can now save up to €10. Without the limit, they can save up to €15.

If an eligible unit costs €3.57 including tax, its discount stops at €3.57. The remaining €1.43 cannot be spent on a different item. Product and category restrictions, sale exclusions and free shipping still follow WooCommerce rules.

= Can I combine coupons? =
WooCommerce applies its usual ordering and individual-use rules. With sequential discounts a percentage coupon applied later has a smaller base. Check the final saving with your store’s settings.

= Do I need to recreate existing coupons after updating? =
No. The new product option is off by default. Existing gross cart coupons retain their settings. Switching the type of a coupon clears the previous choice.

= Why is the option unavailable for my coupon? =
Choose a fixed cart or fixed product discount. Percentage coupons and custom coupon types keep their own calculations.

= What happens if the coupon is larger than the eligible products? =
The discount is capped at the discountable gross value of the eligible product lines. It does not create a negative payable amount or consume shipping and fees merely to reach the configured coupon value.

= Does it work with products that have different tax rates? =
Yes. The plugin allocates the coupon across eligible product lines and converts each share using that line's tax rate. The final displayed value is subject to WooCommerce currency precision and rounding.

= Does the plugin change my tax rates or guarantee tax compliance? =
No. WooCommerce and the store's tax configuration determine the rates. The plugin only changes how an enabled fixed coupon is converted into WooCommerce's net discount values. Store owners remain responsible for validating their tax and invoice setup.

== Changelog ==

= 1.1.0 — 2026-12-30 =

* Add an optional gross amount per eligible unit to fixed product coupons. WooCommerce selects the eligible items and enforces the usage limit.
* Keep the unit amount, applied quantity and actual discount with the order. Recalculate eligible amounts when an order is edited.
* Show a separate rounding difference in the StoreaBill invoice tax breakdown when individually rounded rates differ from the combined tax by one minor currency unit.

= 1.0.10 — 2026-12-30 =

* Fix a one-cent difference when splitting a single gross coupon across products with different VAT rates. A €5 coupon on the €129.70 example now leaves €124.70 to pay.
* Prevent an extra discount when WooCommerce distributes the last few cents or yen across multiple products.
* Fixed a case where recalculating the cart in WooCommerce 8.8 could remove an applied discount.
* Fixed a rounding difference that could show a ¥35 coupon as ¥36 in the cart or order confirmation even when the customer paid the correct amount. Existing orders are unchanged.

= 1.0.9 =

Release date: July 22, 2026

* **For store owners:** The after-tax checkbox is now available only for fixed-cart coupons. Selecting another coupon type immediately disables and clears it and shows a plain-language explanation.
* **For developers:** Enforce the fixed-cart restriction again during persistence, remove stale metadata for unsupported types, and reject malformed checkbox input.
* Added admin-state regressions plus real LocalWP coupon-editor, Cart Block, Checkout Block, tax-matrix, and release-content smoke coverage.

= 1.0.8 =

Release date: July 22, 2026

* **For store owners:** Fixed a possible one-cent difference in StoreaBill's aggregate invoice discount for small gross coupons in mixed-tax orders. Invoice totals, taxes, and coupon settings remain unchanged.
* **For developers:** Resolve StoreaBill's nested invoice/order wrappers before reading persisted WooCommerce coupon metadata.
* Added a StoreaBill wrapper-contract regression and verified synchronized, finalized PDFs with Germanized Pro/StoreaBill 4.3.4.

= 1.0.7 =

Release date: July 22, 2026

* **For store owners:** Added a plain-language explanation, a gross-discount example, clearer limits, and upgrade guidance. No coupon calculation or setting changed in this release.
* **For developers:** Documented the exact WooCommerce calculation boundary and qualified compatibility claims.
* Corrected the installation folder name and historical release dates.

= 1.0.6 =

Release date: July 22, 2026

* **For store owners:** Fixed negative saved order totals in the WPML/WCML path, mixed-tax carts, oversized coupons, and unstable results during repeated cart calculations.
* **For developers:** Added per-line gross allocation, reset state for every WooCommerce coupon distribution, corrected the checkout coupon-item hook, and made persistence HPOS-safe.
* Preserved native WooCommerce behavior when catalog prices include tax.
* Added automated unit, cart, Checkout Block, HPOS, Advanced Dynamic Pricing, and WPML-contract regression tests.

= 1.0.5 =

Release date: March 7, 2026

* Refactored the plugin into a cleaner core service plus isolated WPML and StoreaBill compatibility layers.
* Fixed fixed-cart coupons whose configured gross amount is larger than the discountable cart total.
* Removed release-time debug logging and broad total-manipulation hooks that caused rounding drift in edge cases.
* Persist the gross, net, and tax components on order coupon items so Germanized Pro / StoreaBill can invoice consistently.
* Keep the displayed coupon amount capped to the effective gross discount that can actually be applied.

= 1.0.4 =

Release date: October 20, 2025

* **Verbesserte Präzision**: Neue präzise Berechnungsmethode für exakte Steuerumrechnungen
* **Erweiterte Anzeige-Funktionen**: Verbesserte Coupon-Anzeige im Warenkorb und Checkout
* **StoreaBill/Germanized Pro Integration**: Vollständige Kompatibilität mit Germanized Pro für Rechnungsgenerierung
* **Admin-Verbesserungen**: Detaillierte Anzeige von Netto- und Bruttobeträgen in der WooCommerce Admin-Oberfläche
* **Erweiterte Metadaten-Speicherung**: Präzise Speicherung von Coupon-Beträgen mit hoher Genauigkeit
* **Debug-Funktionen**: Erweiterte Logging-Funktionen für bessere Entwicklung und Fehlerbehebung
* **Hook-Integration**: Neue Hooks für bessere Integration mit WooCommerce und Drittanbieter-Plugins
* **Performance-Optimierungen**: Verbesserte Berechnungslogik für komplexe Steuerszenarien

= 1.0.3 =

Release date: August 11, 2025

* Ensuring unique namespace
* Added Requires plugins plugin header

= 1.0.2 =

Release date: July 25th 2025

* Fixed class and method visibility issues.
* Ensured coupon only applies once per order.
* Initial implementation of gross-to-net conversion for fixed-cart coupons.
