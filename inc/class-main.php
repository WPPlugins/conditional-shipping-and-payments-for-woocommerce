<?php

namespace Conditional_Shipping_And_Payment;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Main class plugin
 */
final class Main {

	/**
	 * Hold the current instance of plugin
	 * 
	 * @since 1.0.0
	 * @var Main
	 */
	private static $instance = null;

	/**
	 * Get instance of current class
	 * 
	 * @since 1.0.0
	 * @return Main
	 */
	public static function get_instance() {
		if (is_null(self::$instance)) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Hold admin class
	 * 
	 * @since 1.0.0
	 * @var Admin
	 */
	public $admin = null;

	/**
	 * Hold of conditions classes
	 * 
	 * @since 1.0.0
	 * @var array
	 */
	public $conditions = [];

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->include_files();
		$this->init();
		$this->hooks();
	}

	/**
	 * Load plugin files
	 * 
	 * @version 1.0.0
	 * @return void
	 */
	public function include_files() {
		require_once CONDITIONAL_SHIPPING_AND_PAYMENT_PATH . 'inc/class-utils.php';
		require_once CONDITIONAL_SHIPPING_AND_PAYMENT_PATH . 'inc/class-admin.php';
		require_once CONDITIONAL_SHIPPING_AND_PAYMENT_PATH . 'inc/class-condition-cart.php';
		require_once CONDITIONAL_SHIPPING_AND_PAYMENT_PATH . 'inc/class-condition-date.php';
		require_once CONDITIONAL_SHIPPING_AND_PAYMENT_PATH . 'inc/class-condition-user.php';
		require_once CONDITIONAL_SHIPPING_AND_PAYMENT_PATH . 'inc/class-condition-others.php';
		require_once CONDITIONAL_SHIPPING_AND_PAYMENT_PATH . 'inc/class-condition-cart-products.php';
		require_once CONDITIONAL_SHIPPING_AND_PAYMENT_PATH . 'inc/class-condition-order-history.php';
		require_once CONDITIONAL_SHIPPING_AND_PAYMENT_PATH . 'inc/class-condition-billing-shipping.php';
	}

	/**
	 * Initialize classes
	 * 
	 * @since 1.0.0
	 */
	public function init() {
		$this->admin = new Admin();
		$this->conditions['cart'] = new Condition\Cart();
		$this->conditions['date'] = new Condition\Date();
		$this->conditions['user'] = new Condition\User();
		$this->conditions['others'] = new Condition\Others();
		$this->conditions['order_history'] = new Condition\Order_History();
		$this->conditions['cart_products'] = new Condition\Cart_Products();
		$this->conditions['billing_shipping'] = new Condition\Billing_Shipping();
	}

	/**
	 * Add hooks of plugin
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function hooks() {
		add_filter('plugin_action_links', array($this, 'add_plugin_links'), 10, 2);
		add_filter('woocommerce_package_rates', array($this, 'manage_shipping_rates'), 100000, 2);
		add_filter('woocommerce_available_payment_gateways', array($this, 'manage_payment_gateways'), 100000);
	}

	/**
	 * Add get pro link in plugin links
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function add_plugin_links($actions, $plugin_file) {
		if (Utils::has_pro_installed()) {
			return $actions;
		}

		if (CONDITIONAL_SHIPPING_AND_PAYMENT_BASENAME == $plugin_file) {
			$new_links[] = sprintf('<a target="_blank" href="%s">%s</a>', 'https://codiepress.com/plugins/conditional-shipping-and-payments-pro-for-woocommerce/?utm_campaign=conditional+shipping+and+payments&utm_source=plugins+page&utm_medium=get+pro+link', __('Get Pro', 'conditional-shipping-and-payments-for-woocommerce'));
			$actions = array_merge($new_links, $actions);
		}

		return $actions;
	}

	/**
	 * Manage payment gateways
	 * 
	 * @since 1.0.0
	 */
	public function manage_payment_gateways($gateways) {
		if (is_admin()) {
			return $gateways;
		}

		foreach ($gateways as $gateway_id => $gateway) {
			$settings_data = $gateway->get_option('conditional_shipping_and_payment_settings');
			if (empty($settings_data)) {
				$settings_data = Utils::convert_another_plugin_data($gateway, 'conditional_payment_method_settings');
			}

			$settings = Utils::get_shipping_payment_method_settings($settings_data);
			if (empty($settings) || !is_array($settings)) {
				continue;
			}

			if (!current_user_can('manage_woocommerce')) {
				if (isset($settings['hide_this_payment_method']) && true === $settings['hide_this_payment_method']) {
					unset($gateways[$gateway_id]);
				}

				if (isset($settings['disable_payment_method_conditions']) && true === $settings['disable_payment_method_conditions']) {
					continue;
				}
			}

			$conditions = isset($settings['conditions']) && is_array($settings['conditions']) ? $settings['conditions'] : array();
			if (empty($conditions) || !is_array($conditions)) {
				continue;
			}

			$matched_conditions = array_filter($conditions, function ($condition) {
				return apply_filters('conditional_shipping_and_payment/condition_matched', false, wp_parse_args($condition, Utils::get_condition_values()), 'payment');
			});

			$match_type = 'all';
			if (!empty($settings['match_type'])) {
				$match_type = $settings['match_type'];
			}

			$matched_conditions_result = false;
			if ('all' === $match_type && count($conditions) === count($matched_conditions)) {
				$matched_conditions_result = true;
			}

			if ('any' === $match_type && count($matched_conditions) > 0) {
				$matched_conditions_result = true;
			}

			$matched_conditions_result = apply_filters('conditional_shipping_and_payment/method_payment/matched_conditions_result', $matched_conditions_result, $settings, 'payment');
			if (true === $matched_conditions_result) {
				unset($gateways[$gateway_id]);
			}
		}

		return $gateways;
	}

	/**
	 * Manage shipping rates
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function manage_shipping_rates($rates) {
		if (is_admin()) {
			return $rates;
		}

		foreach ($rates as $rate_key => $rate) {
			$method = \WC_Shipping_Zones::get_shipping_method($rate->get_instance_id());
			if (!is_a($method, 'WC_Shipping_Method')) {
				continue;
			}

			$settings_data = $method->get_option('conditional_shipping_and_payment_settings');
			if (empty($settings_data)) {
				$settings_data = Utils::convert_another_plugin_data($method, 'hide_shipping_rates_rules_settings');
			}

			$condition_settings = Utils::get_shipping_payment_method_settings($settings_data);
			if (!is_array($condition_settings) || empty($condition_settings)) {
				continue;
			}

			if (!current_user_can('manage_woocommerce')) {
				if (isset($condition_settings['hide_this_shipping_rate']) && true === $condition_settings['hide_this_shipping_rate']) {
					unset($rates[$rate_key]);
				}

				if (isset($condition_settings['disable_shipping_rate_conditions']) && true === $condition_settings['disable_shipping_rate_conditions']) {
					continue;
				}
			}

			$conditions = isset($condition_settings['conditions']) && is_array($condition_settings['conditions']) ? $condition_settings['conditions'] : array();
			if (empty($conditions)) {
				continue;
			}

			$matched_rules = array_filter($conditions, function ($condition) {
				return apply_filters('conditional_shipping_and_payment/condition_matched', false, wp_parse_args($condition, Utils::get_condition_values()), 'shipping');
			});

			$match_type = 'all';
			if (isset($condition_settings['match_type'])) {
				$match_type = $condition_settings['match_type'];
			}

			$matched_rules_result = false;
			if ('all' === $match_type && count($conditions) === count($matched_rules)) {
				$matched_rules_result = true;
			}

			if ('any' === $match_type && count($matched_rules) > 0) {
				$matched_rules_result = true;
			}

			$matched_rules_result = apply_filters('conditional_shipping_and_payment/method_shipping/matched_conditions_result', $matched_rules_result, $condition_settings);
			if (true === $matched_rules_result) {
				unset($rates[$rate_key]);
			}
		}

		return $rates;
	}
}

Main::get_instance();
