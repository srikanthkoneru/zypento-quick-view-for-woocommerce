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
class Frontend {

	/**
	 * Constructor for the Frontend class.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_footer', array( $this, 'display_skeleton' ) );
	}

	/**
	 * Register the JavaScript/CSS for the frontend.
	 *
	 * @since    1.0.0
	 * @param    string $hook current page.
	 */
	public function enqueue_assets( $hook ) {

		$public_variables['userLoggedIn'] = false;
		$public_variables['nonce']        = '';
		$public_variables['wpRestNonce']  = '';
		$public_variables['api']          = array();

		$public_variables['api']['fetch'] = get_rest_url( null, ZYPENTO_QUICK_VIEW_WOO_NAMESPACE . '/fetch-product-details' );
		$public_variables['api']['add']   = get_rest_url( null, ZYPENTO_QUICK_VIEW_WOO_NAMESPACE . '/add-to-cart' );

		$public_variables['labels']          = array();
		$public_variables['labels']['prev']  = esc_html__( 'Prev', 'zypento-quick-view-for-woocommerce' );
		$public_variables['labels']['next']  = esc_html__( 'Next', 'zypento-quick-view-for-woocommerce' );
		$public_variables['labels']['wait']  = esc_html__( 'Please wait...', 'zypento-quick-view-for-woocommerce' );
		$public_variables['labels']['error'] = esc_html__( 'Something went wrong, Please try again...', 'zypento-quick-view-for-woocommerce' );
		$public_variables['labels']['added'] = esc_html__( 'Thank you, Added to cart', 'zypento-quick-view-for-woocommerce' );

		if ( is_user_logged_in() && current_user_can( 'administrator' ) ) {

			$public_variables['userLoggedIn'] = true;

		}

		$public_variables['nonce']       = esc_html( wp_create_nonce( 'zypento-quick-view-for-woocommerce' ) );
		$public_variables['wpRestNonce'] = esc_html( wp_create_nonce( 'wp_rest' ) );

		$public_variables['features']            = array();
		$public_variables['labels']['blockLink'] = esc_html__( 'Quick View', 'zypento-quick-view-for-woocommerce' );

		$variables = apply_filters( 'zypento_woo_quick_view_variables', $public_variables );

		wp_enqueue_style( ZYPENTO_QUICK_VIEW_WOO_NAME . '-splide', ZYPENTO_QUICK_VIEW_WOO_PLUGIN_URL . '/assets/css/splide.min.css', array(), ZYPENTO_QUICK_VIEW_WOO_VERSION, 'all' );
		wp_enqueue_style( ZYPENTO_QUICK_VIEW_WOO_NAME, ZYPENTO_QUICK_VIEW_WOO_PLUGIN_URL . '/assets/css/public.css', array(), ZYPENTO_QUICK_VIEW_WOO_VERSION, 'all' );
		wp_enqueue_script( ZYPENTO_QUICK_VIEW_WOO_NAME . '-splide', ZYPENTO_QUICK_VIEW_WOO_PLUGIN_URL . '/assets/js/splide.min.js', array( 'jquery' ), ZYPENTO_QUICK_VIEW_WOO_VERSION, true );
		wp_register_script( ZYPENTO_QUICK_VIEW_WOO_NAME, ZYPENTO_QUICK_VIEW_WOO_PLUGIN_URL . '/assets/js/public.js', array( 'jquery' ), ZYPENTO_QUICK_VIEW_WOO_VERSION, true );
		wp_localize_script( ZYPENTO_QUICK_VIEW_WOO_NAME, 'zypentoWooQuickView', $variables );
		wp_enqueue_script( ZYPENTO_QUICK_VIEW_WOO_NAME );

	}

	/**
	 * Display the skeleton HTML for the quick view container.
	 *
	 * @since 1.0.0
	 */
	public function display_skeleton() {

		?>

		<div class="zypento-quick-view-woo-container">

			<div class="zypento-quick-view-woo">

				<div class="zypento-quick-view-woo-content-container">

					<div class="zypento-quick-view-woo-content">

						<div data-type="images" class="zypento-quick-view-woo-images">

							<div class="splide" role="group" aria-label="Splide Basic HTML Example">

								<div class="splide__track">

									<ul class="splide__list">

									</ul>

								</div>

							</div>

						</div>

						<div class="zypento-quick-view-woo-details">

							<div class="zypento-quick-view-woo-product-heading">
								<p data-type="category" class="zypento-qv-cat"></p>
								<h2 data-type="name" class="zypento-qv-title"></h2>
							</div>
							<div data-type="rating" class="zypento-qv-ratings-container">
								<p class="zypento-qv-ratings">
									<span class="zypento-qv-rating"></span>
									<span class="zypento-qv-rating"></span>
									<span class="zypento-qv-rating"></span>
									<span class="zypento-qv-rating"></span>
									<span class="zypento-qv-rating"></span>
								</p>
								<p data-type="rating_count" class="zypento-qv-ratings-text"></p>
							</div>
							<p data-type="description" class="zypento-quick-view-woo-product-desc"></p>
							<div class="zypento-quick-view-woo-product-cart">
								<div class="zypento-quick-view-woo-product-cart-quantity">
									<span><?php esc_html_e( 'Quantity', 'zypento-quick-view-for-woocommerce' ); ?></span>
									<p>
										<span class="zypento-minus"></span>
										<input type="text" name="" value="1" />
										<span class="zypento-plus"></span>
									</p>
								</div>
								<div data-product="" class="zypento-quick-view-woo-product-cart-add">
									<span><?php esc_html_e( 'Add to Cart', 'zypento-quick-view-for-woocommerce' ); ?></span>
								</div>
							</div>
							<div data-type="hidden" class="zypento-quick-view-woo-product-cart-message">

							</div>
							<div class="zypento-quick-view-woo-product-meta">
								<p class="zypento-quick-view-woo-product-availability">
									<span><?php esc_html_e( 'Availability:', 'zypento-quick-view-for-woocommerce' ); ?></span>
									<span data-type="stock_quantity"></span>
								</p>
								<p class="zypento-quick-view-woo-product-sku">
									<span><?php esc_html_e( 'SKU:', 'zypento-quick-view-for-woocommerce' ); ?></span>
									<span data-type="sku"></span>
								</p>
							</div>

						</div>

					</div>

					<div class="zypento-quick-view-woo-sidebar">

					</div>

				</div>

				<div class="zypento-quick-view-woo-overlay">
					<div class="zypento-quick-view-woo-overlay-content">
						<p><span class="zypento-spinner"></span></p>
						<p class="zypento-message"><?php esc_html_e( 'Please Wait...', 'zypento-quick-view-for-woocommerce' ); ?></p>
						<p class="zypento-error"><?php esc_html_e( 'Something went wrong. Please reload.', 'zypento-quick-view-for-woocommerce' ); ?></p>
					</div>
				</div>

				<span class="zypento-quick-view-close"></span>

			</div>

		</div>

		<?php

	}

}
