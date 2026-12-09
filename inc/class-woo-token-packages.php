<?php
namespace VideoWhisper\PaidContent;

defined( 'ABSPATH' ) || exit;

/** Preserve WooCommerce package terms when the line becomes part of an order. */
final class Woo_Token_Packages {
	private const TERMS_META = '_vwpm_package_terms';

	public static function register() {
		add_action( 'woocommerce_before_order_item_object_save', array( self::class, 'capture_new_item' ) );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( self::class, 'capture_store_api_order' ) );
		add_action( 'woocommerce_order_status_completed', array( self::class, 'fulfill_completed_order' ), 20 );
	}

	public static function capture_new_item( $item ) {
		if ( ! $item instanceof \WC_Order_Item_Product || $item->get_id() ) {
			return;
		}
		$order = $item->get_order();
		if ( $order instanceof \WC_Order && 'shop_order' === $order->get_type() && ! $order->has_status( 'checkout-draft' ) ) {
			self::capture( $item );
		}
	}

	public static function capture_store_api_order( $order ) {
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( $item instanceof \WC_Order_Item_Product && self::capture( $item ) ) {
				$item->save_meta_data();
			}
		}
	}

	private static function capture( \WC_Order_Item_Product $item ): bool {
		if ( $item->meta_exists( self::TERMS_META ) || $item->meta_exists( '_vwpm_package_receipt' ) ) {
			return false;
		}
		$item->add_meta_data(
			self::TERMS_META,
			array(
				'product_id' => self::product_id( $item ),
				'units'      => self::current_product_units( $item ),
			),
			true
		);
		return true;
	}

	/** Zero means a regular product, and false means saved terms need review. */
	public static function units( \WC_Order_Item_Product $item ): float|false {
		if ( ! $item->meta_exists( self::TERMS_META ) ) {
			// Pre-upgrade lines have no historical terms. Preserve the legacy product lookup.
			return self::current_product_units( $item );
		}
		$terms = $item->get_meta( self::TERMS_META, true, 'edit' );
		if ( ! is_array( $terms ) || self::product_id( $item ) !== ( $terms['product_id'] ?? null ) || ! is_numeric( $terms['units'] ?? null ) || ! is_finite( (float) $terms['units'] ) || $terms['units'] < 0 ) {
			return false;
		}
		return (float) $terms['units'];
	}

	/** WooCommerce's item getter can omit deleted products when it loads a saved line. */
	public static function product_id( \WC_Order_Item_Product $item ): int {
		$id = (int) $item->get_product_id( 'edit' );
		return ! $id && $item->get_id() ? (int) wc_get_order_item_meta( $item->get_id(), '_product_id', true ) : $id;
	}

	private static function current_product_units( \WC_Order_Item_Product $item ): float {
		$product = $item->get_product();
		if ( ! $product || ! $product->is_type( 'simple' ) || 'publish' !== $product->get_status() ) {
			return 0.0;
		}
		$units = $product->get_meta( 'micropayments_tokens', true, 'edit' );
		return is_numeric( $units ) && is_finite( (float) $units ) && $units > 0 ? (float) $units : 0.0;
	}

	public static function fulfill_completed_order( $order_id ) {
		\VWpaidMembership::packages_process( 0, 0, (int) $order_id );
	}
}
