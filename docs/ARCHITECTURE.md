# Architecture

`tax-proof-coupons-plugin.php` loads a small service layer after plugins are available.

- `Coupon_Service` owns coupon settings, line-aware gross-to-net allocation, cart display, and order coupon metadata.
- `Gross_Discount_Allocator` is a pure calculation boundary with unit tests.
- `WPML_Integration` corrects a mutated completed-order total from persisted discounted line totals, fees, shipping, and tax. It does not override order totals on every read.
- `StoreaBill_Integration` exposes the persisted gross/net/tax split only through StoreaBill-specific hooks.

WooCommerce handles eligibility, caps, taxes, checkout and HPOS persistence. For a single opted-in fixed-cart coupon with tax-exclusive prices, round intermediate gross shares to the shop precision before converting them back to net. This keeps fractional cents out of the remaining gross budget. Stacked coupons keep the previous allocation. Tax-inclusive catalogs use WooCommerce's gross allocation.

WooCommerce can distribute a small remainder directly, bypassing the discount filter. During a single coupon calculation the service compares WooCommerce's net discount with the allocated net amount. If WooCommerce added whole minor units, the service limits the affected line discounts to the available gross balance before WooCommerce calculates product taxes. It uses WooCommerce rates to convert the remaining gross line price to net. The temporary price filter is removed when the calculation ends.

The coupon breakdown is reconciled only when the change in product totals matches the effective gross discount. The Store API recalculates order tax independently. For a checkout draft with one marked coupon, the service checks the order's net discount and the rounded product tax difference before aligning the discount tax. No adjustment is applied to the grand total by the allocator.

The bootstrap declares compatibility with HPOS and Cart/Checkout Blocks. WooCommerce 8.8.5 lacks the per-distribution `woocommerce_coupon_get_items_to_apply` filter. The service also clears the allocation balance at the end of `woocommerce_calculate_totals` so direct recalculations start fresh.
