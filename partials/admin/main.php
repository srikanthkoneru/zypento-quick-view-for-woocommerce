<?php
/**
 * Quick View Settings panel.
 *
 * Injected into the shared Zypento admin shell via the
 * `zypento_admin_page_content` action. Uses the same panel /
 * section-row / toggle chrome as the other Zypento plugins'
 * settings panels so a multi-plugin install reads as one coherent
 * surface.
 *
 * Local variables in scope (set by the action handler):
 *   $zypento_qv_shop_enabled      string  'yes' or 'no' / ''
 *   $zypento_qv_category_enabled  string  'yes' or 'no' / ''
 *   $zypento_qv_show_stock        string  'yes' or 'no' / ''
 *
 * @package zypento-quick-view-for-woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<section class="zypento-panel" data-panel=".zypento-quick-view-settings">

	<form class="zypento-quick-view-settings-content" novalidate>

		<div class="zypento-panel-head">
			<h1><?php esc_html_e( 'Quick view settings', 'zypento-quick-view-for-woocommerce' ); ?></h1>
			<p><?php esc_html_e( 'Pick which storefront surfaces show the Quick View button and what to display inside the modal.', 'zypento-quick-view-for-woocommerce' ); ?></p>
		</div>

		<div class="zypento-section-row">
			<div class="zypento-section-desc">
				<h3><?php esc_html_e( 'Enable on shop archive', 'zypento-quick-view-for-woocommerce' ); ?></h3>
				<p><?php esc_html_e( 'Show the Quick View button on the main shop page (the WooCommerce product archive).', 'zypento-quick-view-for-woocommerce' ); ?></p>
			</div>
			<div class="zypento-section-ctrl" data-type="shop_enabled">
				<div class="zypento-ctrl-row">
					<div class="zypento-toggle"
						 data-toggle
						 data-name="shop_enabled"
						 <?php echo ( 'yes' === $zypento_qv_shop_enabled ) ? 'data-on="yes"' : ''; ?>></div>
					<span class="zypento-ctrl-label"><?php esc_html_e( 'Enabled', 'zypento-quick-view-for-woocommerce' ); ?></span>
				</div>
			</div>
		</div>

		<div class="zypento-section-row">
			<div class="zypento-section-desc">
				<h3><?php esc_html_e( 'Enable on category pages', 'zypento-quick-view-for-woocommerce' ); ?></h3>
				<p><?php esc_html_e( 'Show the Quick View button on category archive pages as well.', 'zypento-quick-view-for-woocommerce' ); ?></p>
			</div>
			<div class="zypento-section-ctrl" data-type="category_enabled">
				<div class="zypento-ctrl-row">
					<div class="zypento-toggle"
						 data-toggle
						 data-name="category_enabled"
						 <?php echo ( 'yes' === $zypento_qv_category_enabled ) ? 'data-on="yes"' : ''; ?>></div>
					<span class="zypento-ctrl-label"><?php esc_html_e( 'Enabled', 'zypento-quick-view-for-woocommerce' ); ?></span>
				</div>
			</div>
		</div>

		<div class="zypento-section-row">
			<div class="zypento-section-desc">
				<h3><?php esc_html_e( 'Show stock status', 'zypento-quick-view-for-woocommerce' ); ?></h3>
				<p><?php esc_html_e( 'Display the product\'s "In stock / Out of stock" indicator inside the Quick View modal.', 'zypento-quick-view-for-woocommerce' ); ?></p>
			</div>
			<div class="zypento-section-ctrl" data-type="show_stock">
				<div class="zypento-ctrl-row">
					<div class="zypento-toggle"
						 data-toggle
						 data-name="show_stock"
						 <?php echo ( 'yes' === $zypento_qv_show_stock ) ? 'data-on="yes"' : ''; ?>></div>
					<span class="zypento-ctrl-label"><?php esc_html_e( 'Enabled', 'zypento-quick-view-for-woocommerce' ); ?></span>
				</div>
			</div>
		</div>

		<div class="zypento-panel-foot">
			<p class="zypento-msg zypento-quick-view-message"></p>
			<button type="button" class="zypento-btn is-primary zypento-quick-view-submit"><?php esc_html_e( 'Save changes', 'zypento-quick-view-for-woocommerce' ); ?></button>
		</div>

	</form>

</section>
