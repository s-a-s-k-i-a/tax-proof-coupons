# Changelog

## 1.1.0 (unreleased)

### For store owners

- Add an optional gross amount per eligible unit to fixed product coupons. WooCommerce selects the eligible items and enforces the usage limit.
- Keep the unit amount, applied quantity and actual discount with the order. Recalculate eligible amounts when an order is edited.
- Show a separate rounding difference in the StoreaBill invoice tax breakdown when individually rounded rates differ from the combined tax by one minor currency unit.

### For developers

- Keep the native fixed_product type and a separate tpc_fixed_product_gross opt-in. The existing fixed-cart setting continues to apply only to fixed-cart coupons.
- Store the effective unit amount and quantity limit on the coupon item and the applied shares on product lines. Reuse the checkout calculation sequence when reapplying stacked coupons.
- Exercise product coupons in the existing Playground job, including tax-inclusive prices, currency precision, caps, stacks and repeated order recalculation.

## 1.0.10 — 2026-12-30

### For store owners

- Fix a one-cent difference when splitting a single gross coupon across products with different VAT rates. A €5 coupon on €100 net at 19% plus €10 net at 7% now leaves €124.70 to pay.
- Prevent an extra discount when WooCommerce distributes the last few cents or yen across multiple products.
- Keep a fixed-cart discount when an extension recalculates the cart directly on WooCommerce 8.8.
- Show the correct gross discount when WooCommerce rounds net and tax separately. In a zero-decimal shop, a ¥35 coupon could appear as ¥36 even though the customer paid the correct ¥4 on a ¥39 cart. Existing orders are unchanged.

### For developers

- Round intermediate gross shares to the shop’s currency precision before passing the balance to the next line. Keep the existing allocation for stacked coupons and tax-inclusive prices.
- Clear the allocation balance at the end of each calculation, including on WooCommerce 8.8.5.
- Reconcile a one-unit rounding difference for a single opted-in coupon against the product totals and the Checkout Block draft. This display correction leaves payable totals and product taxes unchanged.
- Test zero, two and three decimal places and the checkout coupon metadata. Compare amounts at the configured precision.
- Update the development-only PHPCS, PHPCSUtils, PHPCSExtra and WordPressCS dependencies. Cancel superseded PR runs and reuse installed SVN tools.

## 1.0.9 — 2026-07-22

### For store owners

- Enable the after-tax checkbox only while the coupon type is Fixed cart discount.
- Immediately disable and clear the checkbox when another coupon type is selected, without restoring a discarded selection when switching back.
- Explain in the coupon editor why the option is unavailable for the selected type.

### For developers

- Enforce the fixed-cart restriction in the save handler and delete stale plugin metadata for unsupported coupon types.
- Reject malformed checkbox input instead of treating any submitted value as enabled.
- Keep all user-facing descriptions translatable through the plugin text domain.
- Add persistence regressions and verify the real WooCommerce editor, Cart Block, Checkout Block, tax matrix, and release artifact.

## 1.0.8 — 2026-07-22

### For store owners

- Correct StoreaBill's aggregate gross invoice discount when its own line rounding differs by one cent from the persisted Tax-Proof coupon amount.
- Keep the payable invoice total, tax totals, coupon settings, and native behavior for unrelated coupons unchanged.

### For developers

- Resolve StoreaBill 4.3.4's nested invoice-to-order-wrapper-to-WooCommerce-order contract before reading coupon metadata.
- Add a contract regression for nested wrappers and unsupported subjects.
- Verify real synchronized and finalized PDFs for 19%, mixed 19%/7%, both tax lines remaining, tax-inclusive catalog prices, and a fully discounted zero-total order.

## 1.0.7 — 2026-07-22

### For store owners

- Explain in plain language when an after-tax coupon applies, with a concrete gross-discount example.
- Document the limits: only enabled fixed-cart coupons are affected, the discount cannot exceed eligible product lines, and results follow WooCommerce currency precision.
- Clarify that updating from 1.0.6 requires no settings changes and does not change coupon calculations.
- Correct the installation folder name and the historical release dates shown for 1.0.3 and 1.0.4.

### For developers

- Separate user-visible behavior from implementation details and compatibility claims.
- Document the supported WooCommerce calculation boundary without making tax-compliance or unrestricted third-party compatibility guarantees.
- No production PHP behavior changed in this release.

## 1.0.6 — 2026-07-22

### For store owners

- Prevent negative saved order totals in the WPML/WCML compatibility path. The order now keeps the valid total calculated at checkout.
- Apply one gross coupon predictably across carts containing products with different tax rates.
- Keep the result stable when pricing or compatibility extensions ask WooCommerce to calculate the same cart more than once.
- Cap a coupon at the eligible product value instead of allowing an oversized coupon to distort the order total.

### For developers

- Allocate the gross fixed-cart coupon against each discounted line's own tax rate instead of using a cart-wide average.
- Reset allocation state for every WooCommerce coupon distribution, including repeated direct totals calculations.
- Use WooCommerce's supported checkout coupon-item hook and persist gross, net, and tax metadata without an early order save.
- Preserve WooCommerce's native calculation when catalog prices already include tax.
- Add unit, WooCommerce cart, Checkout Block, HPOS order, Advanced Dynamic Pricing, and WPML-contract regression coverage.
- Establish GitHub as the canonical source with CI, reproducible artifacts, and a guarded WordPress.org deployment.

## 1.0.5 — 2026-03-07

- Refactor the plugin into a core service plus isolated WPML and StoreaBill compatibility layers.
- Cap oversized coupons to the discountable gross cart value.
- Persist gross, net, and tax components on order coupon items.

Earlier release notes remain available in `readme.txt`.
