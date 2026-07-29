<?php
/**
 * Zypento Quick View plugin admin.
 *
 * This plugin does NOT need a Zypento API connection — quick-view
 * activity stays local to the WP store; nothing is synced to
 * zypento.com. So it skips the **credentials** machinery:
 *
 *   - No Connection nav item
 *   - No Connection panel rendering
 *   - No `register_credentials_group` (no `credentials` push)
 *   - No `api-settings.js` enqueue
 *   - No `/admin-settings` or `/dashboard-stats` REST routes
 *
 * It DOES still render the Dashboard tab — the panel chrome (welcome
 * card + widget slot) is shared across every Zypento plugin so a
 * standalone install of quick-view shows a coherent landing.
 * Cart-recovery's KPI tiles only appear when cart-recovery is also
 * active (it hooks into `zypento_admin_dashboard`).
 *
 * What this plugin contributes:
 *
 *   1. Race-guarded `add_menu_page('zypento', ...)`.
 *   2. Dashboard nav item (Dashboard only, no Connection) +
 *      Dashboard panel chrome, both with the `$GLOBALS` dedup guards.
 *   3. Quick view nav group (via `zypento_admin_nav` filter).
 *   4. Quick View Settings panel (via `zypento_admin_page_content`
 *      action at default priority 10).
 *   5. `/quick-view-settings` REST endpoint for the save handler.
 *   6. Quick-view-specific JS variables pushed into the shared
 *      `zypento_admin_variables` filter.
 *
 * @package    zypento-quick-view-for-woocommerce
 * @subpackage zypento-quick-view-for-woocommerce/includes
 */

namespace Zypento_Quick_View_Woo\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Admin {

	public function __construct() {

		add_action( 'set_logged_in_cookie',        array( $this, 'update_cookie' ) );
		add_action( 'admin_enqueue_scripts',       array( $this, 'admin_enqueue_assets' ) );
		add_action( 'admin_menu',                  array( $this, 'create_admin_pages' ) );

		// Plugin-specific shell contributions.
		add_filter( 'zypento_admin_nav',           array( $this, 'add_quick_view_nav' ) );
		add_filter( 'zypento_admin_variables',     array( $this, 'add_admin_variables' ) );

		// Dashboard nav item + panel chrome — Tier 2 plugins push
		// the Dashboard but NOT the Connection. Global flag dedup
		// keeps multiple plugins from re-pinning the group.
		add_filter( 'zypento_admin_nav',           array( $this, 'add_default_nav' ),  PHP_INT_MAX );
		add_action( 'zypento_admin_page_content',  array( $this, 'render_owned_panels' ), 0 );

		// Quick View Settings panel at default priority 10.
		add_action( 'zypento_admin_page_content',  array( $this, 'render_quick_view_panel' ) );

		add_action( 'rest_api_init',               array( $this, 'register_routes' ) );

	}

	public function admin_enqueue_assets( $hook ) {

		$admin_pages = array( 'toplevel_page_zypento' );
		if ( ! in_array( $hook, $admin_pages, true ) ) {
			return;
		}

		$admin_variables = array(
			'userLoggedIn' => false,
			'wpRestNonce'  => '',
			'api'          => array( 'quickView' => array() ),
			'labels'       => array(),
		);

		if ( is_user_logged_in() && current_user_can( 'administrator' ) ) {
			$admin_variables['wpRestNonce']  = esc_html( wp_create_nonce( 'wp_rest' ) );
			$admin_variables['userLoggedIn'] = true;
		}

		$admin_variables = apply_filters( 'zypento_admin_variables', $admin_variables );

		// Shared shell chrome. `zypento-main` handle is shared so
		// `wp_enqueue_script` dedupes by handle across plugins.
		wp_enqueue_style(  'zypento-main', ZYPENTO_QUICK_VIEW_WOO_PLUGIN_URL . '/assets/css/admin-main.css', array(),           ZYPENTO_QUICK_VIEW_WOO_VERSION, 'all' );
		wp_enqueue_script( 'zypento-main', ZYPENTO_QUICK_VIEW_WOO_PLUGIN_URL . '/assets/js/admin-main.js',   array( 'jquery' ), ZYPENTO_QUICK_VIEW_WOO_VERSION, true );

		// This-plugin admin bundle (Quick View Settings save handler).
		wp_enqueue_style(  ZYPENTO_QUICK_VIEW_WOO_NAME, ZYPENTO_QUICK_VIEW_WOO_PLUGIN_URL . '/assets/css/admin.css', array(),           ZYPENTO_QUICK_VIEW_WOO_VERSION, 'all' );
		wp_register_script( ZYPENTO_QUICK_VIEW_WOO_NAME, ZYPENTO_QUICK_VIEW_WOO_PLUGIN_URL . '/assets/js/admin.js', array( 'jquery' ), ZYPENTO_QUICK_VIEW_WOO_VERSION, true );
		wp_localize_script( ZYPENTO_QUICK_VIEW_WOO_NAME, 'zypentoAdminVariables', $admin_variables );
		wp_enqueue_script(  ZYPENTO_QUICK_VIEW_WOO_NAME );

	}

	public function create_admin_pages() {

		if ( ! array_key_exists( 'zypento', $GLOBALS['admin_page_hooks'] ) ) {
			add_menu_page(
				__( 'Zypento', 'zypento-quick-view-for-woocommerce' ),
				__( 'Zypento', 'zypento-quick-view-for-woocommerce' ),
				'manage_options',
				'zypento',
				array( $this, 'admin_page_display' ),
				'dashicons-visibility',
				20
			);
			do_action( 'zypento_admin_pages' );
		}

	}

	public function admin_page_display() {

		$zypento_nav = apply_filters( 'zypento_admin_nav', array() );

		include ZYPENTO_QUICK_VIEW_WOO_PLUGIN_PATH . 'partials/admin/zypento.php';

	}

	/**
	 * Pin the canonical "Dashboard" sidebar group at the top of the
	 * rail. Tier 2 plugins push only the Dashboard item (no
	 * Connection item — that's added by Tier 1 plugins that need the
	 * Zypento API). Global flag dedups so multiple plugins running
	 * this filter only mutate the array once per request.
	 *
	 * @param array $nav Existing nav structure.
	 * @return array
	 */
	public function add_default_nav( $nav ) {

		if ( ! is_array( $nav ) ) {
			$nav = array();
		}

		if ( ! empty( $GLOBALS['zypento_default_nav_added'] ) ) {
			return $nav;
		}
		$GLOBALS['zypento_default_nav_added'] = true;

		unset( $nav['dashboard'] );

		$dashboard = array(
			'dashboard' => array(
				'title' => esc_html__( 'Dashboard', 'zypento-quick-view-for-woocommerce' ),
				'items' => array(
					'dashboard' => array(
						'title'  => esc_html__( 'Dashboard', 'zypento-quick-view-for-woocommerce' ),
						'target' => '.zypento-dashboard',
						'icon'   => 'grid',
					),
				),
			),
		);

		return $dashboard + $nav;

	}

	/**
	 * Render the Dashboard panel chrome (welcome card + widget slot).
	 * Delegates to the shared partial; cart-recovery (if active)
	 * contributes the empty-state + KPI tiles via
	 * `zypento_admin_dashboard`. If only quick-view is active, the
	 * panel renders just the welcome card.
	 *
	 * Global flag dedups so only one plugin's copy actually emits the
	 * panel HTML.
	 */
	public function render_owned_panels() {

		if ( ! empty( $GLOBALS['zypento_owned_panels_rendered'] ) ) {
			return;
		}
		$GLOBALS['zypento_owned_panels_rendered'] = true;

		$hello_greeting = sprintf( esc_html__( 'Hi, %s 👋', 'zypento-quick-view-for-woocommerce' ), wp_get_current_user()->display_name ?: 'there' );
		$hello_subline  = esc_html__( "Welcome to Zypento. Here's what's happening across your store.", 'zypento-quick-view-for-woocommerce' );
		include ZYPENTO_QUICK_VIEW_WOO_PLUGIN_PATH . 'partials/admin/shared/dashboard-panel.php';

	}

	/**
	 * Add the "Quick view" nav group. Unique key, so no dedup needed.
	 */
	public function add_quick_view_nav( $nav ) {

		if ( ! is_array( $nav ) ) {
			$nav = array();
		}

		$nav['quick_view'] = array(
			'title' => esc_html__( 'Quick view', 'zypento-quick-view-for-woocommerce' ),
			'items' => array(
				'settings' => array(
					'title'  => esc_html__( 'Settings', 'zypento-quick-view-for-woocommerce' ),
					'target' => '.zypento-quick-view-settings',
					'icon'   => 'eye',
				),
			),
		);

		return $nav;

	}

	/**
	 * Render the Quick View Settings panel at default priority 10.
	 */
	public function render_quick_view_panel() {

		$qv_settings = get_option( 'zypento_quick_view_settings', array() );
		if ( ! is_array( $qv_settings ) ) { $qv_settings = array(); }

		$zypento_qv_shop_enabled     = isset( $qv_settings['shop_enabled'] )     ? (string) $qv_settings['shop_enabled']     : '';
		$zypento_qv_category_enabled = isset( $qv_settings['category_enabled'] ) ? (string) $qv_settings['category_enabled'] : '';
		$zypento_qv_show_stock       = isset( $qv_settings['show_stock'] )       ? (string) $qv_settings['show_stock']       : '';

		include ZYPENTO_QUICK_VIEW_WOO_PLUGIN_PATH . 'partials/admin/main.php';

	}

	/**
	 * Inject quick-view-specific JS variables into the shared admin
	 * variables blob. Plugin-specific nonce lives here (not in
	 * `admin_enqueue_assets` base vars) so it ends up in every plugin's
	 * localized blob — see architecture/plugin-shell.md sharp-edges
	 * note on plugin-specific nonces.
	 */
	public function add_admin_variables( $variables ) {

		if ( ! is_array( $variables ) ) {
			$variables = array();
		}
		if ( ! isset( $variables['api'] )              || ! is_array( $variables['api'] ) )              { $variables['api'] = array(); }
		if ( ! isset( $variables['api']['quickView'] ) || ! is_array( $variables['api']['quickView'] ) ) { $variables['api']['quickView'] = array(); }
		if ( ! isset( $variables['labels'] )           || ! is_array( $variables['labels'] ) )           { $variables['labels'] = array(); }

		if ( ! isset( $variables['quickViewNonce'] ) && ! empty( $variables['userLoggedIn'] ) ) {
			$variables['quickViewNonce'] = esc_html( wp_create_nonce( 'zypento-quick-view' ) );
		}

		$variables['api']['quickView']['settings'] = get_rest_url( null, ZYPENTO_QUICK_VIEW_WOO_NAMESPACE . '/quick-view-settings' );

		$variables['labels']['quickView'] = array(
			'success' => esc_html__( 'Settings saved.', 'zypento-quick-view-for-woocommerce' ),
			'error'   => esc_html__( 'Something went wrong. Please try again.', 'zypento-quick-view-for-woocommerce' ),
			'wait'    => esc_html__( 'Please wait...', 'zypento-quick-view-for-woocommerce' ),
		);

		return $variables;

	}

	public function register_routes() {

		global $zypento_quick_view_woo_objects;

		register_rest_route(
			ZYPENTO_QUICK_VIEW_WOO_NAMESPACE,
			'/quick-view-settings',
			array(
				array(
					'methods'             => 'GET, POST',
					'callback'            => array( $this, 'process_quick_view_settings' ),
					'args'                => array(
						'value' => array(
							'description'       => esc_html__( 'JSON-encoded settings payload.', 'zypento-quick-view-for-woocommerce' ),
							'type'              => 'string',
							'validate_callback' => array( $zypento_quick_view_woo_objects['rest'], 'validate_string' ),
							'sanitize_callback' => array( $zypento_quick_view_woo_objects['rest'], 'sanitize_string' ),
							'required'          => true,
							'default'           => '',
						),
						'nonce' => array(
							'description'       => esc_html__( 'Nonce.', 'zypento-quick-view-for-woocommerce' ),
							'type'              => 'bool',
							'sanitize_callback' => function ( $value ) { return (bool) $value; },
							'validate_callback' => function ( $value ) { return wp_verify_nonce( $value, 'zypento-quick-view' ); },
							'required'          => true,
							'default'           => false,
						),
					),
					'permission_callback' => function () { return current_user_can( 'manage_options' ); },
				),
				'schema' => array( $zypento_quick_view_woo_objects['rest'], 'get_schema' ),
			)
		);

	}

	public function process_quick_view_settings( $request ) {

		global $zypento_quick_view_woo_objects;

		$data  = $zypento_quick_view_woo_objects['rest']->setup_response_data();
		$value = isset( $request['value'] ) && '' !== $request['value'] ? json_decode( $request['value'], true ) : array();

		if ( ! is_array( $value ) ) {
			$data['data']['reason'] = esc_html__( 'Invalid payload.', 'zypento-quick-view-for-woocommerce' );
			return $zypento_quick_view_woo_objects['rest']->prepare( $data, $request );
		}

		$settings = array(
			'shop_enabled'     => isset( $value['shop_enabled'] )     && '1' === (string) $value['shop_enabled']     ? 'yes' : 'no',
			'category_enabled' => isset( $value['category_enabled'] ) && '1' === (string) $value['category_enabled'] ? 'yes' : 'no',
			'show_stock'       => isset( $value['show_stock'] )       && '1' === (string) $value['show_stock']       ? 'yes' : 'no',
		);

		delete_option( 'zypento_quick_view_settings' );
		update_option( 'zypento_quick_view_settings', $settings, 'no' );

		$data['result']         = true;
		$data['data']['reason'] = '';

		return $zypento_quick_view_woo_objects['rest']->prepare( $data, $request );

	}

	public function update_cookie( $logged_in_cookie ) {
		$_COOKIE[ LOGGED_IN_COOKIE ] = $logged_in_cookie;
	}

}
