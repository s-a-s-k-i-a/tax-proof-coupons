<?php
/**
 * Run after setup-store.php in a disposable WooCommerce installation.
 *
 * @package TaxProofCouponsForWooCommerce
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'Tax-Proof Coupons E2E' !== get_option( 'blogname' ) ) {
	exit( 1 );
}

wc_load_cart();
$cart = WC()->cart;
WC()->customer->set_billing_country( 'DE' );
WC()->customer->set_shipping_country( 'DE' );
$products = array();
foreach ( array( '100-19', '10-7', 'GROSS-39.27' ) as $sku ) {
	$products[] = wc_get_product_id_by_sku( 'TPC-E2E-' . $sku );
}
foreach ( array( '2.99', '33' ) as $price ) {
	$product = new WC_Product_Simple();
	$product->set_name( 'TPC unit ' . $price );
	$product->set_virtual( true );
	$product->set_regular_price( $price );
	$product->set_price( $price );
	$products[] = $product->save();
}

$cases    = array(
	// Quantity by product, amount, item limit, payable, gross discount, prices include tax, decimals.
	'three'     => array( array( 3 ), 5, 0, 342, 15, false, 2 ),
	'mixed'     => array( array( 2, 1 ), 5, 0, 233.70, 15, false, 2 ),
	'inclusive' => array( array( 2 => 3 ), 5, 0, 102.81, 15, true, 2 ),
	'capped'    => array( array( 3 => 3 ), 5, 1, 7.12, 3.55, false, 2 ),
	'yen'       => array( array( 4 => 1 ), 35, 0, 4, 35, false, 0 ),
	'limit'     => array( array( 3, 1 ), 5, 2, 357.70, 10, false, 2 ),
	'kwd'       => array( array( 2, 1 ), 5, 0, 233.700, 15, false, 3 ),
);
$failures = array();
foreach ( $cases as $name => $case ) {
	list( $lines, $unit, $limit, $due, $gross, $inclusive, $digits ) = $case;
	$cart->empty_cart();
	update_option( 'woocommerce_price_num_decimals', $digits );
	update_option(
		'woocommerce_currency',
		array(
			0 => 'JPY',
			2 => 'EUR',
			3 => 'KWD',
		)[ $digits ]
	);
	update_option( 'woocommerce_prices_include_tax', $inclusive ? 'yes' : 'no' );
	$coupon = new WC_Coupon( 'tpc-unit-' . $name );
	$coupon->set_code( 'tpc-unit-' . $name );
	$coupon->set_discount_type( 'fixed_product' );
	$coupon->set_amount( $unit );
	$coupon->set_limit_usage_to_x_items( $limit );
	$coupon->update_meta_data( 'tpc_fixed_product_gross', 'yes' );
	$coupon->save();
	foreach ( $lines as $index => $quantity ) {
		$cart->add_to_cart( $products[ $index ], $quantity );
	}
	$code = $coupon->get_code();
	if ( ! $cart->apply_coupon( $code ) ) {
		WP_CLI::error( $name );
	}
	$check = static function ( $stage, $paid, $discount ) use ( &$failures, $digits, $name, $due, $gross ) {
		if ( round( (float) $paid, $digits ) !== (float) $due || round( (float) $discount, $digits ) !== (float) $gross ) {
			$failures[] = "$name $stage $paid / $discount";
		}
	};
	for ( $pass = 0; $pass < 2; ++$pass ) {
		new WC_Cart_Totals( $cart );
		$check( 'cart', $cart->get_total( 'edit' ), $cart->get_coupon_discount_amount( $code ) + $cart->get_coupon_discount_tax_amount( $code ) );
	}
	$test_order = wc_create_order( array( 'created_via' => 'checkout' ) );
	$test_order->set_billing_country( 'DE' );
	$test_order->set_shipping_country( 'DE' );
	$test_order->set_prices_include_tax( $inclusive );
	WC()->checkout()->set_data_from_cart( $test_order );
	foreach ( array( 'checkout', 'totals', 'reapply', 'repeat' ) as $stage ) {
		if ( 'totals' === $stage ) {
			$test_order->calculate_totals( true );
		} elseif ( 'checkout' !== $stage ) {
			$test_order->recalculate_coupons();
		}
		$test_order->save();
		$test_order = wc_get_order( $test_order->get_id() );
		$items      = $test_order->get_items( 'coupon' );
		$item       = reset( $items );
		$check( $stage, $test_order->get_total(), $test_order->get_total_discount( false ) );
		$check( $stage . '-item', $test_order->get_total(), $item->get_discount() + $item->get_discount_tax() );
		$check( $stage . '-meta', $test_order->get_total(), $item->get_meta( '_tpc_gross_discount' ) );
		if ( 1 !== count( $items ) || (float) $item->get_meta( '_tpc_unit_gross' ) !== (float) $unit ) {
			$failures[] = "$name $stage unit";
		}
	}
	WP_CLI::log( "$name " . $test_order->get_total() . ' / ' . $test_order->get_total_discount( false ) );
}
$cart->empty_cart();
update_option( 'woocommerce_price_num_decimals', 2 );
update_option( 'woocommerce_currency', 'EUR' );
update_option( 'woocommerce_prices_include_tax', 'no' );
// The cart sorts product discounts before percentages and fixed-cart amounts.
// Reapplying the entered order would change both totals below.
$percent = new WC_Coupon( 'tpc-test-percent' );
$percent->set_code( 'tpc-test-percent' );
$percent->set_discount_type( 'percent' );
$percent->set_amount( 10 );
$percent->save();
$sequential = get_option( 'woocommerce_calc_discounts_sequentially' );
update_option( 'woocommerce_calc_discounts_sequentially', 'yes' );
foreach ( array(
	'tpc-test-percent' => 107.74,
	'taxproof5'        => 114.70,
) as $first => $expected ) {
	$cart->empty_cart();
	$cart->add_to_cart( $products[0] );
	$cart->add_to_cart( $products[1] );
	$cart->apply_coupon( $first );
	$cart->apply_coupon( 'tpc-unit-mixed' );
	$cart->calculate_totals();
	$test_order = wc_create_order( array( 'created_via' => 'checkout' ) );
	$test_order->set_billing_country( 'DE' );
	$test_order->set_shipping_country( 'DE' );
	WC()->checkout()->set_data_from_cart( $test_order );
	$test_order->save();
	$test_order = wc_get_order( $test_order->get_id() );
	$test_order->recalculate_coupons();
	if ( $expected !== (float) $cart->get_total( 'edit' ) || $expected !== (float) $test_order->get_total() ) {
		$failures[] = 'Stacked calculation changed for ' . $first;
	}
}
update_option( 'woocommerce_calc_discounts_sequentially', $sequential );
$cart->empty_cart();
if ( $failures ) {
	WP_CLI::error( implode( PHP_EOL, $failures ) );
}
WP_CLI::success( 'Product coupons passed.' );
