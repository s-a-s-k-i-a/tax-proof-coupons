<?php
/**
 * Exercise coupon calculations against real WooCommerce cart internals.
 *
 * Run only in a disposable WordPress Playground instance:
 * wp eval-file tests/playground/assert-cart-scenarios.php
 *
 * @package TaxProofCouponsForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 1 );
}

if ( ! function_exists( 'WC' ) || ! class_exists( 'WC_Cart_Totals' ) ) {
	WP_CLI::error( 'WooCommerce must be active before running cart assertions.' );
}

wc_load_cart();
WC()->customer->set_billing_country( 'DE' );
WC()->customer->set_shipping_country( 'DE' );

/**
 * Compare amounts in the configured currency precision.
 *
 * @param string $label    Assertion label.
 * @param float  $actual   Actual value.
 * @param float  $expected Expected value.
 */
function tpc_e2e_assert_currency( string $label, float $actual, float $expected ): void {
	if ( wc_format_decimal( $actual, wc_get_price_decimals() ) !== wc_format_decimal( $expected, wc_get_price_decimals() ) ) {
		WP_CLI::error( sprintf( '%1$s: expected %2$.4f, got %3$.4f.', $label, $expected, $actual ) );
	}
}

/**
 * Calculate one deterministic cart scenario and verify a direct second totals run.
 *
 * @param string             $name           Scenario name.
 * @param array<string, int> $products       SKU to quantity map.
 * @param string             $coupon_code    Coupon code.
 * @param float              $expected_gross Expected gross coupon value.
 * @param float              $expected_total Expected cart total.
 * @param bool               $prices_incl    Whether catalog prices include tax.
 * @return array<string, float|string>
 */
function tpc_e2e_run_cart_scenario( string $name, array $products, string $coupon_code, float $expected_gross, float $expected_total, bool $prices_incl = false ): array {
	update_option( 'woocommerce_prices_include_tax', $prices_incl ? 'yes' : 'no' );
	WC_Cache_Helper::get_transient_version( 'tax', true );
	WC()->cart->empty_cart( true );

	foreach ( $products as $sku => $quantity ) {
		$product_id = wc_get_product_id_by_sku( $sku );

		if ( ! $product_id || ! WC()->cart->add_to_cart( $product_id, $quantity ) ) {
			WP_CLI::error( sprintf( '%1$s: could not add SKU %2$s.', $name, $sku ) );
		}
	}

	if ( ! WC()->cart->apply_coupon( $coupon_code ) ) {
		WP_CLI::error( sprintf( '%1$s: could not apply coupon %2$s.', $name, $coupon_code ) );
	}

	WC()->cart->calculate_totals();

	$first_net   = (float) WC()->cart->get_coupon_discount_amount( $coupon_code, true );
	$first_tax   = (float) WC()->cart->get_coupon_discount_tax_amount( $coupon_code );
	$first_gross = $first_net + $first_tax;
	$first_total = (float) WC()->cart->get_total( 'edit' );

	tpc_e2e_assert_currency( $name . ' gross discount', $first_gross, $expected_gross );
	tpc_e2e_assert_currency( $name . ' cart total', $first_total, $expected_total );

	// Compatibility plugins may instantiate WC_Cart_Totals directly. This bypasses
	// woocommerce_before_calculate_totals and previously reused exhausted state.
	new WC_Cart_Totals( WC()->cart );

	$repeat_net   = (float) WC()->cart->get_coupon_discount_amount( $coupon_code, true );
	$repeat_tax   = (float) WC()->cart->get_coupon_discount_tax_amount( $coupon_code );
	$repeat_gross = $repeat_net + $repeat_tax;
	$repeat_total = (float) WC()->cart->get_total( 'edit' );

	tpc_e2e_assert_currency( $name . ' repeated gross discount', $repeat_gross, $first_gross );
	tpc_e2e_assert_currency( $name . ' repeated cart total', $repeat_total, $first_total );

	return array(
		'name'           => $name,
		'discount_net'   => $repeat_net,
		'discount_tax'   => $repeat_tax,
		'discount_gross' => $repeat_gross,
		'total'          => $repeat_total,
	);
}

$results   = array();
$results[] = tpc_e2e_run_cart_scenario( 'base-ex-tax', array( 'TPC-E2E-33' => 1 ), 'taxproof35', 35.00, 4.27 );
$results[] = tpc_e2e_run_cart_scenario(
	'mixed-rates',
	array(
		'TPC-E2E-100-19' => 1,
		'TPC-E2E-10-7'   => 1,
	),
	'taxproof50',
	50.00,
	79.70
);
// The first €2.50 net share at 19% lands on half a cent of tax.
$mixed_products = array(
	'TPC-E2E-100-19' => 1,
	'TPC-E2E-10-7'   => 1,
);
$rounding       = get_option( 'woocommerce_tax_round_at_subtotal', 'no' );
foreach ( array( 'no', 'yes' ) as $subtotal ) {
	update_option( 'woocommerce_tax_round_at_subtotal', $subtotal );
	$name      = 'mixed-small-subtotal-' . $subtotal;
	$results[] = tpc_e2e_run_cart_scenario( $name, $mixed_products, 'taxproof5', 5.00, 124.70 );
	tpc_e2e_assert_currency( $name . ' net payable', WC()->cart->get_cart_contents_total(), 105.61 );
	tpc_e2e_assert_currency( $name . ' tax payable', WC()->cart->get_cart_contents_tax(), 19.09 );
	$displayed_tax = 0.0;
	foreach ( WC()->cart->get_cart_contents_taxes() as $amount ) {
		$displayed_tax += wc_round_tax_total( $amount );
	}
	tpc_e2e_assert_currency( $name . ' displayed taxes', $displayed_tax, 19.09 );
	$test_order = new WC_Order();
	WC()->checkout()->create_order_coupon_lines( $test_order, WC()->cart );
	$items = $test_order->get_items( 'coupon' );
	$item  = reset( $items );
	tpc_e2e_assert_currency( $name . ' coupon net', (float) $item->get_discount(), 4.39 );
	tpc_e2e_assert_currency( $name . ' coupon tax', (float) $item->get_discount_tax(), 0.61 );
	tpc_e2e_assert_currency( $name . ' saved gross', (float) $item->get_meta( '_tpc_gross_discount' ), 5.00 );
}
// The fixed-cart remainder pass can bypass the per-coupon filter.
update_option( 'woocommerce_tax_round_at_subtotal', 'no' );
$results[] = tpc_e2e_run_cart_scenario( 'mixed-five-cents', $mixed_products, 'taxproof005', 0.05, 129.65 );
update_option( 'woocommerce_tax_round_at_subtotal', $rounding );

$results[] = tpc_e2e_run_cart_scenario(
	'oversized-coupon',
	array(
		'TPC-E2E-8.90'  => 1,
		'TPC-E2E-7.90'  => 1,
		'TPC-E2E-14.90' => 2,
	),
	'taxproof50',
	46.60,
	0.00,
	true
);
$results[] = tpc_e2e_run_cart_scenario( 'prices-including-tax', array( 'TPC-E2E-GROSS-39.27' => 1 ), 'taxproof35', 35.00, 4.27, true );

// Auch die über den Checkout-Hook erzeugte Gutscheinposition prüfen.
$currency_filter = static function () use ( &$iso ) {
	return $iso;
};
$decimals_filter = static function () use ( &$precision ) {
	return $precision;
};
foreach ( array(
	'KWD' => 3,
	'JPY' => 0,
) as $iso => $precision ) {
	add_filter( 'woocommerce_currency', $currency_filter );
	add_filter( 'wc_get_price_decimals', $decimals_filter );
	$expected_total = 'JPY' === $iso ? 4.0 : 4.270;
	$results[]      = tpc_e2e_run_cart_scenario( $iso, array( 'TPC-E2E-33' => 1 ), 'taxproof35', 35.0, $expected_total );
	$test_order     = new WC_Order();
	WC()->checkout()->create_order_coupon_lines( $test_order, WC()->cart );
	$items = $test_order->get_items( 'coupon' );
	$item  = reset( $items );
	if ( ! $item || 'yes' !== $item->get_meta( '_tpc_applied_after_tax' ) ) {
		WP_CLI::error( $iso . ' missing coupon metadata.' );
	}
	tpc_e2e_assert_currency( $iso . ' saved gross', (float) $item->get_meta( '_tpc_gross_discount' ), 35.0 );
	tpc_e2e_assert_currency( $iso . ' coupon net', (float) $item->get_discount(), 'JPY' === $iso ? 30.0 : 29.412 );
	tpc_e2e_assert_currency( $iso . ' coupon tax', (float) $item->get_discount_tax(), 'JPY' === $iso ? 5.0 : 5.588 );

	if ( 'JPY' === $iso ) {
		// Der Block berechnet die Rabattsteuer aus ungerundeten Positionssteuern erneut.
		$test_order->set_created_via( 'store-api' );
		$test_order->set_status( 'checkout-draft' );
		$test_order->set_currency( $iso );
		$test_order->set_discount_total( 30 );
		$test_order->set_discount_tax( 6 );
		$test_order->set_cart_tax( 1 );
		WC()->checkout()->create_order_line_items( $test_order, WC()->cart );
		do_action( 'woocommerce_order_after_calculate_totals', true, $test_order );
		tpc_e2e_assert_currency( 'JPY block order discount', $test_order->get_total_discount( false ), 35.0 );

		$test_order->set_status( 'processing' );
		$test_order->set_discount_tax( 6 );
		do_action( 'woocommerce_order_after_calculate_totals', true, $test_order );
		tpc_e2e_assert_currency( 'Existing order stays unchanged', (float) $test_order->get_discount_tax(), 6.0 );
	}
	$results[] = tpc_e2e_run_cart_scenario( $iso . '-mixed', $mixed_products, 'taxproof5', 5.0, 'JPY' === $iso ? 125.0 : 124.700 );
	remove_filter( 'woocommerce_currency', $currency_filter );
	remove_filter( 'wc_get_price_decimals', $decimals_filter );
}

update_option( 'woocommerce_prices_include_tax', 'no' );
WC()->cart->empty_cart( true );
update_option( 'tpc_e2e_cart_results', $results, false );

WP_CLI::log( wp_json_encode( $results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
WP_CLI::success( 'All Tax-Proof coupon cart scenarios passed.' );
