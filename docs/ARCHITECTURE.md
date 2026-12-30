# Architecture

`tax-proof-coupons-plugin.php` loads a small service layer after plugins are available.

- `Coupon_Service` owns coupon settings, line-aware gross-to-net allocation, cart display, and order coupon metadata.
- `Gross_Discount_Allocator` is a pure calculation boundary with unit tests.
- `WPML_Integration` corrects a mutated completed-order total from persisted discounted line totals, fees, shipping, and tax. It does not override order totals on every read.
- `StoreaBill_Integration` exposes the persisted gross/net/tax split only through StoreaBill-specific hooks.

WooCommerce remains responsible for eligibility, item ordering, caps, tax calculation, checkout creation, and HPOS persistence. For opt-in fixed-cart coupons with tax-exclusive prices, the service converts the discount share to net. When one coupon's rounded net and tax differ from the effective gross amount by one minor unit, the cart adjustment requires the actual product totals to confirm both net and gross savings. The Store API recalculates order tax independently. For a checkout draft with one marked coupon, the service checks the order's net discount and the rounded product tax difference before aligning the discount tax. Neither adjustment changes product taxes or the amount payable.

The bootstrap declares compatibility with HPOS and Cart/Checkout Blocks. WooCommerce 8.8.5 lacks the per-distribution `woocommerce_coupon_get_items_to_apply` filter. The service also clears the allocation balance at the end of `woocommerce_calculate_totals` so direct recalculations start fresh.
