<?php
/**
 * The file that defines the core plugin class
 *
 * @link       http://zypento.com
 * @since      1.0.0
 *
 * @package    zypento-quick-view-for-woocommerce
 * @subpackage zypento-quick-view-for-woocommerce/includes
 */

namespace Zypento_Quick_View_Woo\Core;

use \Zypento_Quick_View_Woo\Misc\Utilities;

/**
 * The core plugin class.
 *
 * @since      1.0.0
 * @package    zypento-quick-view-for-woocommerce
 * @subpackage zypento-quick-view-for-woocommerce/includes
 * @author     Zypento <dev@zypento.com>
 */
class Woo {

	/**
	 * Constructor for the Rest class.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {

		add_action( 'rest_api_init', array( $this, 'register_routes' ) );

	}

	/**
	 * Register REST Routes.
	 */
	public function register_routes() {

		global $zypento_quick_view_woo_objects;

		register_rest_route(
			ZYPENTO_QUICK_VIEW_WOO_NAMESPACE,
			'/fetch-product-details',
			array(

				// Here we register the readable endpoint for collections.
				array(
					'methods'             => 'GET, POST',
					'callback'            => array( $this, 'process_fetch_details' ),
					'args'                => array(
						'product' => array(
							'description'       => esc_html__( 'Product.', 'zypento-quick-view-for-woocommerce' ),
							'type'              => 'string',
							'validate_callback' => array( $zypento_quick_view_woo_objects['rest'], 'validate_string' ),
							'sanitize_callback' => array( $zypento_quick_view_woo_objects['rest'], 'sanitize_string' ),
							'required'          => false,
							'default'           => '',
						),
						'nonce'   => array(
							'description'       => esc_html__( 'Nonce.', 'zypento-quick-view-for-woocommerce' ),
							'type'              => 'bool',
							'sanitize_callback' => function( $value ) {
								return (bool) $value;
							},
							'validate_callback' => function( $value ) {
								return wp_verify_nonce( $value, 'zypento-quick-view-for-woocommerce' );
							},
							'required'          => true,
							'default'           => false,
						),
					),
					'permission_callback' => '__return_true',
				),
				// Register our schema callback.
				'schema' => array( $zypento_quick_view_woo_objects['rest'], 'get_schema' ),

			)
		);

		register_rest_route(
			ZYPENTO_QUICK_VIEW_WOO_NAMESPACE,
			'/add-to-cart',
			array(

				// Here we register the readable endpoint for collections.
				array(
					'methods'             => 'GET, POST',
					'callback'            => array( $this, 'process_add_to_cart' ),
					'args'                => array(
						'product'  => array(
							'description'       => esc_html__( 'Product.', 'zypento-quick-view-for-woocommerce' ),
							'type'              => 'string',
							'validate_callback' => array( $zypento_quick_view_woo_objects['rest'], 'validate_string' ),
							'sanitize_callback' => array( $zypento_quick_view_woo_objects['rest'], 'sanitize_string' ),
							'required'          => false,
							'default'           => '',
						),
						'quantity' => array(
							'description'       => esc_html__( 'Quantity.', 'zypento-quick-view-for-woocommerce' ),
							'type'              => 'string',
							'validate_callback' => array( $zypento_quick_view_woo_objects['rest'], 'validate_string' ),
							'sanitize_callback' => array( $zypento_quick_view_woo_objects['rest'], 'sanitize_string' ),
							'required'          => false,
							'default'           => '',
						),
						'nonce'    => array(
							'description'       => esc_html__( 'Nonce.', 'zypento-quick-view-for-woocommerce' ),
							'type'              => 'bool',
							'sanitize_callback' => function( $value ) {
								return (bool) $value;
							},
							'validate_callback' => function( $value ) {
								return wp_verify_nonce( $value, 'zypento-quick-view-for-woocommerce' );
							},
							'required'          => true,
							'default'           => false,
						),
					),
					'permission_callback' => '__return_true',
				),
				// Register our schema callback.
				'schema' => array( $zypento_quick_view_woo_objects['rest'], 'get_schema' ),

			)
		);

	}

	/**
	 * Get product details.
	 *
	 * @param WP_REST_Request $request Current request.
	 */
	public function process_add_to_cart( $request ) {

		global $zypento_quick_view_woo_objects;

		$data = $zypento_quick_view_woo_objects['rest']->setup_response_data();

		$data = $this->add_to_cart( $data, $request );

		$response = $zypento_quick_view_woo_objects['rest']->prepare( $data, $request );

		// Return all of our post response data.
		return $response;

	}

	/**
	 * Process data.
	 *
	 * @param Array           $data Value.
	 * @param WP_REST_Request $request Current request.
	 */
	public function add_to_cart( $data, $request ) {

		global $zypento_wishlist_woo_objects;

		$nonce = '';
		if ( isset( $request['nonce'] ) ) {
			$nonce = $request['nonce'];
		}

		$product_id = '';
		if ( isset( $request['product'] ) ) {
			$product_id = sanitize_text_field( $request['product'] );
		}

		if ( '' === $product_id ) {
            $data['data']['reason'] = 'error 685';
			return $data;
		}

		$quantity = '';
		if ( isset( $request['quantity'] ) ) {
			$quantity = sanitize_text_field( $request['quantity'] );
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
            $data['data']['reason'] = 'error 694';
			return $data;
		}

		// Ensure WooCommerce session and cart are initialized for REST/AJAX.
		if ( ! WC()->session ) {
			WC()->initialize_session();
		}

		if ( null === WC()->cart ) {
			wc_load_cart();
		}

        $cart = WC()->cart->get_cart();

		if ( method_exists( WC()->session, 'set_customer_session_cookie' ) ) {
			WC()->session->set_customer_session_cookie( true );
		}

		$add = WC()->cart->add_to_cart( $product_id, $quantity );
		// Save cart to session immediately after adding.
		WC()->cart->set_session();

		if ( ! $add ) {
			$data['data']['reason'] = 'error 711';
			return $data;
		}

		// Ensure cart cookies are set for AJAX/REST requests.
		if ( method_exists( WC()->cart, 'maybe_set_cart_cookies' ) ) {
			WC()->cart->maybe_set_cart_cookies();
		}

		// Persist the cart to session/database.
		WC()->cart->persistent_cart_update();

		$data['data']['data']['product_id'] = $product_id;
		$data['data']['data']['quantity']   = $quantity;

		$data['result']         = true;
		$data['data']['reason'] = '';

		return $data;

	}

	/**
	 * Process data.
	 *
	 * @param Array           $data Value.
	 * @param WP_REST_Request $request Current request.
	 */
	public function add_to_cart2( $data, $request ) {

		global $zypento_quick_view_woo_objects;

		$nonce = '';
		if ( isset( $request['nonce'] ) ) {
			$nonce = $request['nonce'];
		}

		$product_id = '';
		if ( isset( $request['product'] ) ) {
			$product_id = sanitize_text_field( $request['product'] );
		}

		if ( '' === $product_id ) {
			return $data;
		}

		$quantity = '';
		if ( isset( $request['quantity'] ) ) {
			$quantity = sanitize_text_field( $request['quantity'] );
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			return $data;
		}

		if ( null === WC()->cart ) {
			wc_load_cart();
		}

		if ( ! WC()->session ) {
			WC()->initialize_session();
		}

		$add = WC()->cart->add_to_cart( $product_id, $quantity );

		$data['data']['data']['product_id'] = $product_id;
		$data['data']['data']['quantity']   = $quantity;

		if ( ! $add ) {
			return $data;
		}

		$data['result']         = true;
		$data['data']['reason'] = '';

		return $data;

	}

	/**
	 * Get product details.
	 *
	 * @param WP_REST_Request $request Current request.
	 */
	public function process_fetch_details( $request ) {

		global $zypento_quick_view_woo_objects;

		$data = $zypento_quick_view_woo_objects['rest']->setup_response_data();

		$data = $this->fetch_product_details( $data, $request );

		$response = $zypento_quick_view_woo_objects['rest']->prepare( $data, $request );

		// Return all of our post response data.
		return $response;

	}

	/**
	 * Process data.
	 *
	 * @param Array           $data Value.
	 * @param WP_REST_Request $request Current request.
	 */
	public function fetch_product_details( $data, $request ) {

		global $zypento_quick_view_woo_objects;

		$nonce = '';
		if ( isset( $request['nonce'] ) ) {
			$nonce = $request['nonce'];
		}

		$product_id = '';
		if ( isset( $request['product'] ) ) {
			$product_id = sanitize_text_field( $request['product'] );
		}

		if ( '' === $product_id ) {
			return $data;
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			return $data;
		}

		$product = wc_get_product( $product_id );

		if ( ! is_a( $product, 'WC_Product' ) ) {
			$data['data']['reason'] = 'Invalid product ID';
			return $data;
		}

		$category_name = '';

		$categories     = $product->get_category_ids();
		$category_names = array();
		foreach ( $categories as $category_id ) {
			$category = get_term( $category_id, 'product_cat' );
			if ( ! is_wp_error( $category ) ) {
				$category_names[] = $category->name;
			}
		}

		if ( ! empty( $category_names ) ) {
			$category_name = $category_names[0];
		}

		$gallery_image_urls   = array();
		$image_id             = $product->get_image_id();
		$gallery_image_urls[] = wp_get_attachment_url( $image_id );

		$gallery_image_ids = $product->get_gallery_image_ids();
		foreach ( $gallery_image_ids as $gallery_image_id ) {
			$gallery_image_urls[] = esc_url( wp_get_attachment_url( $gallery_image_id ) );
		}

		$data['data'] = array(
			'name'           => esc_html( $product->get_name() ),
			'description'    => esc_html( $product->get_short_description() ),
			'sku'            => esc_html( $product->get_sku() ),
			'price'          => esc_html( $product->get_price() ),
			'category'       => esc_html( $category_name ),
			'images'         => $gallery_image_urls,
			'rating'         => esc_html( $product->get_average_rating() ),
			'rating_count'   => sprintf( '%1$s %2$s', esc_html( $product->get_review_count() ), esc_html__( 'Customer Reviews', 'zypento-quick-view-for-woocommerce' ) ),
			'stock_quantity' => esc_html( $product->get_stock_quantity() ),
		);

		$data['result']         = true;
		$data['data']['reason'] = '';

		return $data;

	}

}
