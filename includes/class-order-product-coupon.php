<?php
/**
 * Temporary adapter for WC_Abstract_Order::recalculate_coupons().
 *
 * @package TaxProofCouponsForWooCommerce
 */

namespace STstudio\TaxProofCouponsForWooCommerce;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Use WooCommerce's order-only custom allocation hook. The fixed-product branch
 * only exposes the discount amount filter for carts. This object is never saved.
 */
final class Order_Product_Coupon extends \WC_Coupon {
	/**
	 * Original coupon for native product eligibility.
	 *
	 * @var \WC_Coupon
	 */
	private $source;

	/**
	 * Line totals in WooCommerce's internal precision.
	 *
	 * @var array
	 */
	public $amounts = array();

	/**
	 * Eligible lines of a gross cart coupon stacked with a product coupon.
	 *
	 * @var array
	 */
	public $cart_lines = array();

	/**
	 * Whether this adapter represents the accompanying fixed-cart coupon.
	 *
	 * @var bool
	 */
	public $cart_budget = false;

	/**
	 * Keep the order currency amount, including after a storefront currency switch.
	 *
	 * @param \WC_Coupon $source Original coupon.
	 * @param float      $unit   Order currency unit amount.
	 * @param int        $limit  Discounted item limit.
	 * @param bool       $cart   Shared cart budget.
	 */
	public function __construct( $source, $unit, $limit, $cart = false ) {
		parent::__construct();
		$this->source      = $source;
		$this->cart_budget = $cart;
		$this->set_code( $source->get_code() );
		$this->set_amount( $unit );
		$this->set_limit_usage_to_x_items( $limit );
	}

	/**
	 * Select the custom distribution branch only for this calculation.
	 *
	 * @param string $context Data context.
	 * @return string
	 */
	public function get_discount_type( $context = 'view' ) {
		return 'tpc_order_product';
	}

	/**
	 * Preserve the original product, variation, category and sale restrictions.
	 *
	 * @param \WC_Product $product Product.
	 * @param mixed       $values  Order item.
	 * @return bool
	 */
	public function is_valid_for_product( $product, $values = array() ) {
		if ( ! $this->cart_budget && ( ! $this->source->get_id() || $this->source->get_virtual() || 'fixed_product' !== $this->source->get_discount_type() ) ) {
			$shares = $values->get_meta( '_tpc_product_discounts' );
			return isset( $shares[ $this->get_code() ] );
		}
		return $this->source->is_valid_for_product( $product, $values );
	}

	/**
	 * Preserve the original cart eligibility check.
	 *
	 * @return bool
	 */
	public function is_valid_for_cart() {
		return $this->cart_budget && $this->source->is_valid_for_cart();
	}

	/**
	 * Rebuild the companion coupon's gross shares using current order prices.
	 */
	public function distribute_cart_budget(): void {
		$left  = (float) $this->get_amount( 'edit' );
		$scale = 10 ** wc_get_price_decimals();
		$lines = $this->cart_lines;
		while ( $lines && $left > 0 ) {
			$before   = $left;
			$per_unit = floor( $left * $scale / array_sum( array_column( $lines, 'quantity' ) ) ) / $scale;
			foreach ( $lines as $id => $line ) {
				$allocation                 = Gross_Discount_Allocator::allocate(
					max( 1 / $scale, $per_unit ) * $line['quantity'],
					$line['available'],
					$line['factor'],
					$left,
					wc_get_price_decimals()
				);
				$this->amounts[ $id ]       = ( $this->amounts[ $id ] ?? 0 ) + wc_add_number_precision( $allocation['net'] );
				$left                       = round( $allocation['remaining_gross'], wc_get_price_decimals() );
				$lines[ $id ]['available'] -= $allocation['net'];
				if ( $lines[ $id ]['available'] < 0.5 / $scale || $allocation['net'] <= 0 ) {
					unset( $lines[ $id ] );
				}
			}
			if ( $before <= $left ) {
				break;
			}
		}
	}

	/**
	 * Bypass the per-unit rounding step. Supply exact line amounts afterwards.
	 *
	 * @param float $discounting_amount Price.
	 * @param mixed $cart_item          Order item.
	 * @param bool  $single             Single unit.
	 * @return int
	 */
	public function get_discount_amount( $discounting_amount, $cart_item = null, $single = false ) {
		return 0;
	}
}
