<?php
/**
 * Gross allowances for native fixed-product coupons.
 *
 * @package TaxProofCouponsForWooCommerce
 */

namespace STstudio\TaxProofCouponsForWooCommerce;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keep the native quantity selection separate from the fixed-cart budget.
 */
final class Product_Discounts {
	public const OPTION = 'tpc_fixed_product_gross';

	/**
	 * Current WC_Discounts pass, including direct WC_Cart_Totals calls.
	 *
	 * @var \WC_Discounts|null
	 */
	private $pass;

	/**
	 * Quantities selected for earlier coupons, per line.
	 *
	 * @var array
	 */
	private $quantities = array();

	/**
	 * Calculated shares by cart key and coupon, copied into order line metadata.
	 *
	 * @var array
	 */
	private $lines = array();

	/**
	 * Actual calculation order, which can differ from coupon entry order.
	 *
	 * @var array
	 */
	private $sequence = array();

	/**
	 * Newly applied order coupons, separate from historical native order items.
	 *
	 * @var array
	 */
	private $applying = array();

	/**
	 * Hook WooCommerce's existing cart and order calculations.
	 */
	public function register_hooks(): void {
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'reset' ), 1 );
		add_filter( 'woocommerce_coupon_get_apply_quantity', array( $this, 'allocate' ), PHP_INT_MAX, 4 );
		add_filter( 'woocommerce_coupon_get_discount_amount', array( $this, 'cart_amount' ), 20, 5 );
		add_action( 'woocommerce_calculate_totals', array( $this, 'cart_totals' ), 12 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'copy_line' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_coupon_item', array( $this, 'copy_coupon' ), 10, 3 );
		add_action( 'woocommerce_order_removed_coupon', array( $this, 'remove_allocations' ), 10, 2 );
		add_action( 'woocommerce_order_applied_coupon', array( $this, 'begin_application' ), 10, 2 );
		add_filter( 'woocommerce_order_get_items', array( $this, 'sort_coupons' ), 10, 3 );
		add_filter( 'woocommerce_order_recalculate_coupons_coupon_object', array( $this, 'order_coupon' ), 20, 4 );
		add_filter( 'woocommerce_coupon_custom_discounts_array', array( $this, 'order_amounts' ), 20, 2 );
		add_action( 'woocommerce_order_after_calculate_totals', array( $this, 'order_totals' ), 20, 2 );
	}

	/**
	 * Discard stale allocations after removing a coupon or changing the cart.
	 */
	public function reset(): void {
		$this->lines      = array();
		$this->pass       = null;
		$this->sequence   = array();
		$this->quantities = array();
	}

	/**
	 * Only the dedicated opt-in applies.
	 *
	 * @param \WC_Coupon $coupon Native coupon.
	 * @return bool
	 */
	public static function enabled( $coupon ): bool {
		return 'fixed_product' === $coupon->get_discount_type() && 'yes' === $coupon->get_meta( self::OPTION );
	}

	/**
	 * Observe the quantity WooCommerce actually selected. Never change its counter.
	 *
	 * @param int           $quantity  Discounted units.
	 * @param object        $line      Normalized line.
	 * @param \WC_Coupon    $coupon    Current coupon.
	 * @param \WC_Discounts $discounts Current pass.
	 * @return int
	 */
	public function allocate( $quantity, $line, $coupon, $discounts ) {
		$adapter = $coupon instanceof Order_Product_Coupon;
		$object  = $discounts->get_object();
		$key     = $line->key;
		$code    = $coupon->get_code();
		if ( $this->pass !== $discounts ) {
			$this->reset();
			$this->pass = $discounts;
		}
		$this->sequence[ $code ] = true;
		if ( ! $adapter && 'fixed_product' !== $coupon->get_discount_type() ) {
			return $quantity;
		}
		$this->quantities[ $key ][ $code ] = $quantity;
		if ( ! $adapter && ( ! $object instanceof \WC_Cart || ! self::enabled( $coupon ) ) ) {
			return $quantity;
		}
		if ( $adapter ) {
			$unit                  = (float) $coupon->get_amount( 'edit' );
			$inclusive             = $object->get_prices_include_tax();
			$taxable               = 'taxable' === $line->object->get_tax_status() && ! apply_filters( 'woocommerce_order_is_vat_exempt', 'yes' === $object->get_meta( 'is_vat_exempt' ), $object );
			$location              = $object->get_taxable_location();
			$location['tax_class'] = $line->object->get_tax_class();
			$rates                 = $taxable && wc_tax_enabled() ? \WC_Tax::find_rates( $location ) : array();
		} else {
			$unit      = (float) $coupon->get_amount();
			$inclusive = ! empty( $line->price_includes_tax );
			$taxable   = $line->product->is_taxable() && ! $object->get_customer()->get_is_vat_exempt();
			$rates     = $taxable && wc_tax_enabled() ? ( $line->tax_rates ?? array() ) : array();
		}
		$remaining = $discounts->get_discounted_price( $line );
		if ( $adapter && $coupon->cart_budget ) {
			if ( $quantity > 0 && $remaining > 0 ) {
				$coupon->cart_lines[ $key ] = array(
					'quantity'  => $quantity,
					'available' => $remaining,
					'factor'    => $inclusive ? 1 : 1 + array_sum( \WC_Tax::calc_tax( 100, $rates, false ) ) / 100,
				);
			}
			return $quantity;
		}
		$quantity_used = max( 0, min( $quantity, $line->quantity ) );
		$prior         = array();
		if ( count( $this->quantities[ $key ] ) > 1 ) {
			foreach ( $discounts->get_discounts() as $previous => $amounts ) {
				if ( ! empty( $amounts[ $key ] ) && ! empty( $this->quantities[ $key ][ $previous ] ) ) {
					$prior[] = array( $this->quantities[ $key ][ $previous ], $amounts[ $key ] );
				}
			}
		}
		$share             = self::share( $unit, $quantity_used, $line->quantity, $remaining, $prior, $rates, $inclusive );
		$share['quantity'] = $quantity_used;
		if ( $adapter ) {
			$coupon->amounts[ $key ] = wc_add_number_precision( $share['amount'] );
			$this->save_line( $line->object, $code, $share );
		} else {
			$share['coupon']              = $coupon;
			$this->lines[ $key ][ $code ] = $share;
		}
		return $quantity;
	}

	/**
	 * Split only at quantity boundaries, even for large baskets. The same prefix
	 * of identical units is selected for each limited coupon on a line.
	 *
	 * @param float $unit      Gross allowance.
	 * @param int   $used      Eligible quantity.
	 * @param int   $count     Line quantity.
	 * @param float $remaining Current line value in catalog price units.
	 * @param array $prior     Earlier fixed-product quantities and discounts.
	 * @param array $rates     Actual tax rates.
	 * @param bool  $inclusive Whether prices include tax.
	 * @return array
	 */
	private static function share( $unit, $used, $count, $remaining, $prior, $rates, $inclusive ): array {
		$digits = wc_get_price_decimals();
		$price  = ( $remaining + array_sum( array_column( $prior, 1 ) ) ) / $count;
		$groups = array( array( $count, $price ) );
		foreach ( $prior as list( $qty, $spent ) ) {
			$next = array();
			foreach ( $groups as list( $size, $left ) ) {
				$n = min( $qty, $size );
				if ( $n > 0 ) {
					$take   = min( $left, $spent / $qty );
					$next[] = array( $n, $left - $take );
					$spent -= $n * $take;
					$qty   -= $n;
				}
				if ( $size > $n ) {
					$next[] = array( $size - $n, $left );
				}
			}
			$groups = $next;
		}
		$gross = 0.0;
		$cap   = 0.0;
		foreach ( $groups as list( $size, $left ) ) {
			$n      = min( $used, $size );
			$cap   += $n * $left;
			$gross += $n * min( $unit, $left + ( $inclusive ? 0 : array_sum( \WC_Tax::calc_tax( $left, $rates, false ) ) ) );
			$used  -= $n;
		}
		$amount = $gross;
		if ( ! $inclusive && $rates && $gross > 0 ) {
			$before = round( $remaining + array_sum( \WC_Tax::calc_tax( $remaining, $rates, false ) ), $digits );
			$due    = max( 0, $before - $gross );
			$amount = $remaining - ( $due - array_sum( \WC_Tax::calc_tax( $due, $rates, true ) ) );
		}
		$amount = max( 0, min( $remaining, $cap, $amount ) );
		$after  = $remaining - $amount;
		if ( ! $inclusive && $rates && $gross > 0 ) {
			$gross = $before - round( $after + array_sum( \WC_Tax::calc_tax( $after, $rates, false ) ), $digits );
		}
		return array(
			'amount' => $amount,
			'gross'  => round( $gross, $digits ),
		);
	}

	/**
	 * Consume the matching line once. Standalone coupon calls remain native.
	 *
	 * @param float      $discount Native amount.
	 * @param float      $base     Native price.
	 * @param mixed      $item     Cart row.
	 * @param bool       $single   Per-unit request.
	 * @param \WC_Coupon $coupon   Coupon.
	 * @return float
	 */
	public function cart_amount( $discount, $base, $item, $single, $coupon ) {
		if ( $single || ! is_array( $item ) ) {
			return $discount;
		}
		$key  = $item['key'] ?? '';
		$code = $coupon->get_code();
		if ( ( $this->lines[ $key ][ $code ]['coupon'] ?? null ) === $coupon ) {
			unset( $this->lines[ $key ][ $code ]['coupon'] );
			return $this->lines[ $key ][ $code ]['amount'];
		}
		return $discount;
	}

	/**
	 * Reconcile a single product coupon from the displayed goods totals only.
	 *
	 * @param \WC_Cart $cart Calculated cart.
	 */
	public function cart_totals( $cart ): void {
		$coupons = $cart->get_coupons();
		if ( 1 !== count( $coupons ) || ! self::enabled( reset( $coupons ) ) ) {
			return;
		}
		$code   = reset( $coupons )->get_code();
		$digits = wc_get_price_decimals();
		$gross  = round( $cart->get_subtotal() + $cart->get_subtotal_tax(), $digits ) - round( $cart->get_cart_contents_total() + $cart->get_cart_contents_tax(), $digits );
		$net    = round( $cart->get_subtotal(), $digits ) - round( $cart->get_cart_contents_total(), $digits );
		$tax    = round( $gross - $net, $digits );
		if ( $net < 0 || $tax < 0 ) {
			return;
		}
		$cart->set_coupon_discount_totals( array( $code => round( $net, $digits ) ) );
		$cart->set_coupon_discount_tax_totals( array( $code => $tax ) );
		$cart->set_discount_total( round( $net, $digits ) );
		$cart->set_discount_tax( $tax );
	}

	/**
	 * Copy actual allocations to order products. No transient cart keys persist.
	 *
	 * @param \WC_Order_Item_Product $item Order product.
	 * @param string                 $key  Cart key.
	 */
	public function copy_line( $item, $key ): void {
		foreach ( $this->lines[ $key ] ?? array() as $code => $share ) {
			if ( ! WC()->cart->has_discount( $code ) ) {
				continue;
			}
			$this->save_line( $item, $code, $share );
		}
	}

	/**
	 * Store the quantity and gross applied to this line.
	 *
	 * @param \WC_Order_Item_Product $item  Order product.
	 * @param string                 $code  Coupon code.
	 * @param array                  $share Calculated amounts.
	 */
	private function save_line( $item, $code, $share ): void {
		$shares          = $item->meta_exists( '_tpc_product_discounts' ) ? (array) $item->get_meta( '_tpc_product_discounts' ) : array();
		$shares[ $code ] = array(
			'quantity' => $share['quantity'],
			'gross'    => $share['gross'],
		);
		$item->update_meta_data( '_tpc_product_discounts', $shares );
	}

	/**
	 * Snapshot the effective amount in the checkout currency, once.
	 *
	 * @param \WC_Order_Item_Coupon $item   Coupon item.
	 * @param string                $code   Coupon code.
	 * @param \WC_Coupon            $coupon Original coupon.
	 */
	public function copy_coupon( $item, $code, $coupon ): void {
		if ( self::enabled( $coupon ) ) {
			if ( count( $this->sequence ) > 1 ) {
				$item->update_meta_data( '_tpc_sequence', array_keys( $this->sequence ) );
			}
			$item->update_meta_data( '_tpc_unit_gross', $coupon->get_amount() );
			$item->update_meta_data( '_tpc_unit_limit', (int) $coupon->get_limit_usage_to_x_items() );
			$this->store_totals( $item, WC()->cart->get_coupon_discount_amount( $code ), WC()->cart->get_coupon_discount_tax_amount( $code ) );
		}
	}

	/**
	 * Reapply stacked discounts in the sequence WC_Discounts used at checkout.
	 * Newly added items stay in their original order after the saved entries.
	 *
	 * @param array              $items Order items.
	 * @param \WC_Abstract_Order $order Order.
	 * @param array|string       $types Requested item types.
	 * @return array
	 */
	public function sort_coupons( $items, $order, $types ) {
		if ( array( 'coupon' ) !== (array) $types || count( $items ) < 2 ) {
			return $items;
		}
		foreach ( $items as $item ) {
			$sequence = $item->get_meta( '_tpc_sequence' );
			if ( is_array( $sequence ) && $item->meta_exists( '_tpc_unit_gross' ) ) {
				$keys = array();
				foreach ( $items as $key => $candidate ) {
					$keys[ $key ] = $candidate->get_code();
				}
				$sorted = array();
				foreach ( $sequence as $code ) {
					$key = array_search( $code, $keys, true );
					if ( false !== $key ) {
						$sorted[ $key ] = $items[ $key ];
					}
				}
				return $sorted + $items;
			}
		}
		return $items;
	}

	/**
	 * Remove old line allocations when a code is removed or redistributed.
	 *
	 * @param \WC_Coupon $coupon  Coupon being removed.
	 * @param \WC_Order  $order   Target order.
	 * @param bool       $persist Removal happens after the native order save.
	 */
	public function remove_allocations( $coupon, $order, $persist = true ): void {
		$code = $coupon->get_code();
		foreach ( $order->get_items() as $line ) {
			$shares = $line->get_meta( '_tpc_product_discounts' );
			if ( ! is_array( $shares ) || ! isset( $shares[ $code ] ) ) {
				continue;
			}
			unset( $shares[ $code ] );
			if ( $shares ) {
				$line->update_meta_data( '_tpc_product_discounts', $shares );
			} else {
				$line->delete_meta_data( '_tpc_product_discounts' );
			}
			if ( $persist ) {
				$line->save_meta_data();
			}
		}
	}

	/**
	 * A later opt-in on the live coupon must not convert historical orders.
	 *
	 * @param \WC_Coupon $coupon New coupon.
	 * @param \WC_Order  $order  Target order.
	 */
	public function begin_application( $coupon, $order ): void {
		if ( self::enabled( $coupon ) ) {
			$this->applying[ $order->get_id() ] = $coupon->get_code();
		}
	}

	/**
	 * Prepare a temporary coupon when WooCommerce explicitly reapplies discounts.
	 *
	 * @param \WC_Coupon            $coupon Original coupon.
	 * @param string                $code   Coupon code.
	 * @param \WC_Order_Item_Coupon $item   Coupon order item.
	 * @param \WC_Order             $order  Target order.
	 * @return mixed
	 */
	public function order_coupon( $coupon, $code, $item, $order ) {
		if ( $coupon instanceof \WC_Coupon && $item->meta_exists( '_tpc_cart_gross' ) && 'fixed_cart' === $coupon->get_discount_type() ) {
			require_once __DIR__ . '/class-order-product-coupon.php';
			return new Order_Product_Coupon( $coupon, $item->get_meta( '_tpc_cart_gross' ), 0, true );
		}
		if ( ! $coupon instanceof \WC_Coupon || ( ! $item->meta_exists( '_tpc_unit_gross' ) && ( $this->applying[ $order->get_id() ] ?? null ) !== $code ) ) {
			return $coupon;
		}
		if ( ! $item->meta_exists( '_tpc_unit_gross' ) ) {
			unset( $this->applying[ $order->get_id() ] );
			$item->update_meta_data( '_tpc_unit_gross', $coupon->get_amount() );
			$item->update_meta_data( '_tpc_unit_limit', (int) $coupon->get_limit_usage_to_x_items() );
		}
		if ( ! $coupon->get_virtual() && 'fixed_product' === $coupon->get_discount_type() ) {
			$this->remove_allocations( $coupon, $order, false );
		}
		require_once __DIR__ . '/class-order-product-coupon.php';
		return new Order_Product_Coupon( $coupon, $item->get_meta( '_tpc_unit_gross' ), $item->get_meta( '_tpc_unit_limit' ) );
	}

	/**
	 * Apply the exact amounts after WC has selected eligible lines.
	 *
	 * @param array      $amounts Native amounts.
	 * @param \WC_Coupon $coupon  Current coupon.
	 * @return array
	 */
	public function order_amounts( $amounts, $coupon ) {
		if ( $coupon instanceof Order_Product_Coupon && $coupon->cart_budget ) {
			$coupon->distribute_cart_budget();
		}
		// A pricing extension can add cart keys here. WC orders accept only
		// the numeric order-item IDs selected for this temporary adapter.
		return $coupon instanceof Order_Product_Coupon ? $coupon->amounts : $amounts;
	}

	/**
	 * Keep the item and order split consistent after WC rounds line taxes.
	 *
	 * @param bool               $with_taxes Whether taxes were calculated.
	 * @param \WC_Abstract_Order $order      Current order.
	 */
	public function order_totals( $with_taxes, $order ): void {
		if ( ! $with_taxes || ! $order instanceof \WC_Order ) {
			return;
		}
		$coupons = $order->get_items( 'coupon' );
		foreach ( $coupons as $item ) {
			if ( ! $item->meta_exists( '_tpc_unit_gross' ) && ! $item->meta_exists( '_tpc_cart_gross' ) ) {
				continue;
			}
			$net = $item->get_discount();
			$tax = $item->get_discount_tax();
			if ( 1 === count( $coupons ) ) {
				$before = 0.0;
				$after  = 0.0;
				foreach ( $order->get_items() as $line ) {
					$taxes = $line->get_taxes();
					if ( 'yes' === get_option( 'woocommerce_tax_round_at_subtotal' ) ) {
						$before += array_sum( $taxes['subtotal'] );
						$after  += array_sum( $taxes['total'] );
					} else {
						$before += $line->get_subtotal_tax();
						$after  += $line->get_total_tax();
					}
				}
				$digits = wc_get_price_decimals();
				$net    = $order->get_discount_total();
				$tax    = max( 0, round( round( $before, $digits ) - round( $after, $digits ), $digits ) );
				$order->set_discount_tax( $tax );
			}
			$this->store_totals( $item, $net, $tax );
		}
	}

	/**
	 * Persist the actual aggregate, including a zero allocation.
	 *
	 * @param \WC_Order_Item_Coupon $item Coupon item.
	 * @param float                 $net  Discount excluding tax.
	 * @param float                 $tax  Tax reduction.
	 */
	private function store_totals( $item, $net, $tax ): void {
		$digits = wc_get_price_decimals();
		$net    = round( (float) $net, $digits );
		$tax    = round( (float) $tax, $digits );
		$item->set_discount( $net );
		$item->set_discount_tax( $tax );
		$item->update_meta_data( '_tpc_applied_after_tax', 'yes' );
		$item->update_meta_data( '_tpc_net_discount', wc_format_decimal( $net, $digits + 4 ) );
		$item->update_meta_data( '_tpc_tax_component', wc_format_decimal( $tax, $digits + 4 ) );
		$item->update_meta_data( '_tpc_gross_discount', wc_format_decimal( $net + $tax, $digits + 4 ) );
	}
}
