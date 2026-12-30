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

Set a fixed WooCommerce discount including VAT, even with mixed tax rates. Give €5 off the cart or €5 off each eligible item.

== Description ==
If you advertise €5 off each item, your customer expects to save €10 on two items. In a store that enters prices before tax, a regular €5 product coupon can save more than that.

Take a €119 photo course (19% VAT) and a €10.70 e-book (7% VAT). Together they cost €129.70 including VAT. A regular €5 product coupon saves €11.30 in this example. With Tax-Proof Coupons you can choose either offer below.

* **€5 off each item** – The customer saves €10 and pays **€119.70**. Choose **Fixed product discount** and check **Gross discount per eligible item**.
* **€5 off the cart** – The customer saves €5 and pays **€124.70**. Choose **Fixed cart discount** and check **Apply coupon after tax**.

Enter **5** as the coupon amount in either case. The screenshots show both offers in the same store. These examples use one coupon at a time, with no shipping or fees.

= How do I cap a promotion at €10 per order? =

For a €5 product coupon, go to **Usage limits** and set **Limit usage to X items** to **2**. With two course seats and one e-book, the customer saves €10 on a €248.70 cart and pays **€238.70**.

= When should I use a gross discount? =

Enable the option on coupons where the advertised saving includes VAT. Leave it off for a discount you agreed before tax. Existing coupons keep their settings. WooCommerce calculates tax using the rates for the products and the customer's location.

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
= Can I use a gross coupon for a single item? =
Yes. In a shop that enters prices before tax, a €33 item at 19% VAT costs €39.27. A €35 gross cart coupon leaves €4.27 to pay.

= Why can a €5 product coupon save more than €5 per item? =
If you enter prices excluding tax, a regular WooCommerce product coupon can reduce both the net price and the tax. In the example above, a €5 net discount saves €5.95 on the course and €5.35 on the e-book. That adds up to €11.30. With **Gross discount per eligible item** enabled, the same offer saves €5 on each item, or €10 in total.

= Does it convert currencies? =
No. The plugin uses your shop's currency precision. With zero decimal places, for example, a ¥35 coupon on ¥39 of eligible products leaves ¥4 to pay. If you use a currency switcher, test each currency and its rounding settings separately.

= Will a low-priced item use the full discount? =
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

== Screenshots ==

1. Two eligible items at 19% and 7% VAT. The each5 coupon takes €10 off €129.70, leaving €119.70.
2. Set each5 to Fixed product discount, enter 5 and check Gross discount per eligible item.
3. The same cart with cart5. One €5 discount brings the total to €124.70.
4. Set cart5 to Fixed cart discount, enter 5 and check Apply coupon after tax.
5. The first2 coupon applies to two of three units. The customer saves €10 and pays €238.70.
6. Under Usage limits, set Limit usage to X items to 2 for the €5 product coupon.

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
