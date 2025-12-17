<?php

namespace Conditional_Shipping_And_Payment;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Utilities class 
 */
class Utils {

	/**
	 * Is supported screen of this plugin
	 * 
	 * @since 1.0.0
	 * @return boolean
	 */
	public static function is_supported_screen() {
		if (!in_array(get_current_screen()->id, array('plugins', 'woocommerce_page_wc-settings'))) {
			return false;
		}

		$supported_screen = false;
		if ('plugins' == get_current_screen()->id) {
			$supported_screen = true;
		}

		if (isset($_GET['tab']) && 'checkout' === $_GET['tab'] && !empty($_GET['section'])) {
			$supported_screen = true;
		}

		if (isset($_GET['tab']) && 'shipping' === $_GET['tab']) {
			$supported_screen = true;
		}

		return $supported_screen;
	}

	/**
	 * Check if pro version installed
	 * 
	 * @since 1.0.0
	 * @return boolean
	 */
	public static function has_pro_installed() {
		return file_exists(dirname(CONDITIONAL_SHIPPING_AND_PAYMENT_PATH) . DIRECTORY_SEPARATOR . 'conditional-shipping-and-payments-pro/conditional-shipping-and-payments-pro.php');
	}

	/**
	 * Check if pro plugin activated
	 * 
	 * @since 1.0.0
	 * @return boolean
	 */
	public static function is_pro_activated() {
		return class_exists('\Conditional_Shipping_And_Payment_Pro\Main');
	}

	/**
	 * Check if pro plugin activated the license
	 * 
	 * @since 1.0.0
	 * @return boolean
	 */
	public static function license_activated() {
		return function_exists('csapfw_fs') && csapfw_fs()->can_use_premium_code();
	}

	/**
	 * Get condition operators
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public static function get_operators($operators = array()) {
		$supported_operators = array(
			'equal_to' => __('Equal To ( = )', 'conditional-shipping-and-payments-for-woocommerce'),
			'less_than' => __('Less than ( < )', 'conditional-shipping-and-payments-for-woocommerce'),
			'less_than_or_equal' => __('Less than or equal ( <= )', 'conditional-shipping-and-payments-for-woocommerce'),
			'greater_than_or_equal' => __('Greater than or equal ( >= )', 'conditional-shipping-and-payments-for-woocommerce'),
			'greater_than' => __('Greater than ( > )', 'conditional-shipping-and-payments-for-woocommerce'),
			'between' => __('Between', 'conditional-shipping-and-payments-for-woocommerce'),
			'not_between' => __('Not Between', 'conditional-shipping-and-payments-for-woocommerce'),

			'any_in_list' => __('Any in list', 'conditional-shipping-and-payments-for-woocommerce'),
			'all_in_list' => __('All in list', 'conditional-shipping-and-payments-for-woocommerce'),
			'not_in_list' => __('Not in list', 'conditional-shipping-and-payments-for-woocommerce'),

			'before' => __('Before', 'conditional-shipping-and-payments-for-woocommerce'),
			'after' => __('After', 'conditional-shipping-and-payments-for-woocommerce'),
		);

		$return_operators = [];
		while ($key = current($operators)) {
			if (isset($supported_operators[$key])) {
				$return_operators[$key] = $supported_operators[$key];
			}

			next($operators);
		}

		return $return_operators;
	}

	/**
	 * Get condition operators dropdown
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public static function get_operators_options($args = array()) {
		$operators = self::get_operators($args);

		$options = array_map(function ($label, $key) {
			return sprintf('<option value="%s">%s</option>', $key, $label);
		}, $operators, array_keys($operators));

		echo wp_kses(implode('', $options), array(
			'option' => array(
				'value' => true
			)
		));
	}

	/**
	 * Group of condition types
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public static function get_condition_groups() {
		return apply_filters('conditional_shipping_and_payment/condition_type_groups', array(
			'cart' => __('Cart', 'conditional-shipping-and-payments-for-woocommerce'),
			'cart_products' => __('Cart Products', 'conditional-shipping-and-payments-for-woocommerce'),
			'date' => __('Date', 'conditional-shipping-and-payments-for-woocommerce'),
			'billing' => __('Billing', 'conditional-shipping-and-payments-for-woocommerce'),
			'shipping' => __('Shipping', 'conditional-shipping-and-payments-for-woocommerce'),
			'user' => __('Customer', 'conditional-shipping-and-payments-for-woocommerce'),
			'order_history' => __('Order History', 'conditional-shipping-and-payments-for-woocommerce'),
			'others' => __('Others', 'conditional-shipping-and-payments-for-woocommerce'),
		));
	}

	/**
	 * Get types of condition
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public static function get_condition_types() {
		return apply_filters('conditional_shipping_and_payment/condition_types', array(

			/** Cart related field types */
			'cart:subtotal' => array(
				'group' => 'cart',
				'priority' => 10,
				'label' => __('Subtotal', 'conditional-shipping-and-payments-for-woocommerce'),
			),
			'cart:total_quantity' => array(
				'group' => 'cart',
				'priority' => 15,
				'label' => __('Total quantity', 'conditional-shipping-and-payments-for-woocommerce'),
			),
			'cart:total_weight' => array(
				'group' => 'cart',
				'priority' => 20,
				'label' => __('Total weight', 'conditional-shipping-and-payments-for-woocommerce'),
			),

			'cart:total_volume' => array(
				'group' => 'cart',
				'priority' => 25,
				'label' => __('Total volume', 'conditional-shipping-and-payments-for-woocommerce'),
			),

			'cart:coupons' => array(
				'group' => 'cart',
				'priority' => 25,
				'label' => __('Coupons', 'conditional-shipping-and-payments-for-woocommerce'),
			),

			/** Cart products related field types */
			'cart_products:products' => array(
				'group' => 'cart_products',
				'priority' => 5,
				'label' => __('Products', 'conditional-shipping-and-payments-for-woocommerce'),
			),

			/** Date related field types */
			'date:time' => array(
				'group' => 'date',
				'priority' => 5,
				'label' => __('Time', 'conditional-shipping-and-payments-for-woocommerce'),
			),
			'date:date' => array(
				'group' => 'date',
				'priority' => 10,
				'label' => __('Date', 'conditional-shipping-and-payments-for-woocommerce'),
			),
			'date:weekly_days' => array(
				'group' => 'date',
				'priority' => 15,
				'label' => __('Weekly Days', 'conditional-shipping-and-payments-for-woocommerce'),
			),

			/** Billing address related field types */
			'billing:city' => array(
				'group' => 'billing',
				'priority' => 10,
				'label' => __('City', 'conditional-shipping-and-payments-for-woocommerce'),
			),
			'billing:zipcode' => array(
				'group' => 'billing',
				'priority' => 20,
				'label' => __('Zip code', 'conditional-shipping-and-payments-for-woocommerce'),
			),
			'billing:state' => array(
				'group' => 'billing',
				'priority' => 25,
				'label' => __('State', 'conditional-shipping-and-payments-for-woocommerce'),
			),
			'billing:country' => array(
				'group' => 'billing',
				'priority' => 30,
				'label' => __('Country', 'conditional-shipping-and-payments-for-woocommerce'),
			),

			/** Shipping address related field types */
			'shipping:city' => array(
				'group' => 'shipping',
				'priority' => 10,
				'label' => __('City', 'conditional-shipping-and-payments-for-woocommerce'),
			),
			'shipping:zipcode' => array(
				'group' => 'shipping',
				'priority' => 15,
				'label' => __('Zip code', 'conditional-shipping-and-payments-for-woocommerce'),
			),
			'shipping:state' => array(
				'group' => 'shipping',
				'priority' => 20,
				'label' => __('State', 'conditional-shipping-and-payments-for-woocommerce'),
			),
			'shipping:country' => array(
				'group' => 'shipping',
				'priority' => 25,
				'label' => __('Country', 'conditional-shipping-and-payments-for-woocommerce'),
			),

			/** Customer related field types */
			'user:users' => array(
				'group' => 'user',
				'priority' => 10,
				'label' => __('Users', 'conditional-shipping-and-payments-for-woocommerce'),
			),
			'user:roles' => array(
				'group' => 'user',
				'priority' => 15,
				'label' => __('Roles', 'conditional-shipping-and-payments-for-woocommerce'),
			),
			'user:logged_in' => array(
				'group' => 'user',
				'priority' => 20,
				'label' => __('Logged In', 'conditional-shipping-and-payments-for-woocommerce'),
			),

			/** Order History related field types */
			'order_history:first_purchase' => array(
				'group' => 'order_history',
				'priority' => 10,
				'label' => __('First Purchase', 'conditional-shipping-and-payments-for-woocommerce'),
			),

			'others:shipping_rates' => array(
				'group' => 'others',
				'priority' => 5,
				'method_type' => 'payment',
				'label' => __('Shipping Rates', 'conditional-shipping-and-payments-for-woocommerce'),
			),

			'others:shipping_methods' => array(
				'group' => 'others',
				'priority' => 10,
				'method_type' => 'payment',
				'label' => __('Shipping Methods', 'conditional-shipping-and-payments-for-woocommerce'),
			)
		));
	}

	/**
	 * Get condition types of group
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public static function get_types_by_group($group, $method_type = '') {
		$group_types = [];
		foreach (self::get_condition_types() as $key => $type) {
			if ($group !== $type['group']) {
				continue;
			}

			if (empty($type['method_type'])) {
				$group_types[$key] = $type;
			}

			if (!empty($method_type) && isset($type['method_type']) && $method_type == $type['method_type']) {
				$group_types[$key] = $type;
			}
		}

		uasort($group_types, function ($a, $b) {
			return $a['priority'] > $b['priority'] ? 1 : -1;
		});

		return $group_types;
	}

	/**
	 * Get condition values
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public static function get_condition_values() {
		$condition_values = apply_filters('conditional_shipping_and_payment/condition_values', array());

		return array_merge($condition_values, array(
			'value' => '',
			'type' => 'cart:subtotal',
			'operator' => 'greater_than',
		));
	}

	/**
	 * Get condition extra values for UI management
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public static function get_condition_ui_values() {
		return apply_filters('conditional_shipping_and_payment/condition_ui_values', array('loading' => false));
	}

	/**
	 * Converted another plugin data for this plugin
	 * 
	 * @since 1.0.0
	 * @return string
	 */
	public static function convert_another_plugin_data($method, $settings_key) {
		$method_property = 'instance_settings';
		if ('conditional_payment_method_settings' === $settings_key) {
			$method_property = 'settings';
		}

		$get_method_settings = $method->$method_property;
		if (empty($get_method_settings[$settings_key])) {
			return '';
		}

		$old_data = $get_method_settings[$settings_key];
		$old_data = str_replace('rules', 'conditions', $old_data);
		$old_data = str_replace('hide_shipping_rate', 'hide_this_shipping_rate', $old_data);
		$old_data = str_replace('disable_shipping_conditions', 'disable_shipping_rate_conditions', $old_data);
		$old_data = str_replace('disable_conditions', 'disable_payment_method_conditions', $old_data);
		$old_data = str_replace('hide_this_payment_method', 'hide_this_payment_method', $old_data);
		return $old_data;
	}

	/**
	 * Converted and get shipping condition data
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public static function get_shipping_payment_method_settings($settings_data) {
		$settings_data = json_decode(stripslashes($settings_data), true);
		if (!is_array($settings_data)) {
			return array();
		}

		if (!isset($settings_data['conditions']) || !is_array($settings_data['conditions'])) {
			$settings_data['conditions'] = array();
		}

		$settings_data['conditions'] = array_map(function ($condition) {
			$condition =  wp_parse_args($condition, self::get_condition_values());
			return apply_filters('conditional_shipping_and_payment/condition_migrate', $condition);
		}, $settings_data['conditions']);

		return $settings_data;
	}

	/**
	 * Pro field lock message
	 * 
	 * @since 1.0.0
	 * @return string
	 */
	public static function field_lock_message() {
		if (self::has_pro_installed()) {
			if (self::is_pro_activated()) {
				if (!self::license_activated()) {
					echo '<div class="locked-message locked-message-activate-license">';
					$message = sprintf(
						/* translators: %1$s: Link open, %2%s: Link close */
						esc_html__('Please activate your license for unlock this feature. %1$sClick here%2$s for activate license.', 'conditional-shipping-and-payments-for-woocommerce'),
						'<a href="' . esc_url(menu_page_url('conditional-shipping-and-payments-for-woocommerce', false)) . '" target="_blank">',
						'</a>'
					);
					echo wp_kses($message, array('a' => array('href' => true,  'target' => true, 'class' => true)));
					echo '</div>';
				}
			} else {
				echo '<div class="locked-message locked-message-deactivate">';
				esc_html_e('Please activate the "Conditional Shipping and Payments Pro" plugin.', 'conditional-shipping-and-payments-for-woocommerce');
				echo '</div>';
			}
		} else {
			echo '<div class="locked-message locked-message-get-pro">Get the <a target="_blank" :href="get_pro_link">pro version</a> for unlock this feature.</div>';
		}
	}

	/**
	 * Get registered taxonomies of product
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public static function get_product_taxonomies() {
		$taxonomies = get_object_taxonomies('product', 'objects');
		foreach ($taxonomies as $tax_slug => $taxonomy) {
			if (false === $taxonomy->public) {
				unset($taxonomies[$tax_slug]);
			}
		}

		$taxonomies = array_map(function ($taxonomy) {
			return (object) array(
				'slug' => $taxonomy->name,
				'label' => $taxonomy->label,
			);
		}, $taxonomies);

		return $taxonomies;
	}

	/**
	 * Get total volume of a product
	 * 
	 * @since 1.0.1
	 * @return float
	 */
	public static function get_volume_of_product($_product, $quantity = 1) {
		$length = $_product->get_length();
		$width = $_product->get_width();
		$height = $_product->get_height();

		if (is_numeric($length) && is_numeric($width) && is_numeric($height)) {
			return $length * $width * $height * $quantity;
		}

		return 0;
	}

	/**
	 * Get total value of terms from cart
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public static function get_terms_total($taxonomy, $allow_terms = false) {
		$term_totals = array();

		foreach (WC()->cart->get_cart() as $cart_key => $item) {
			$product = $item['data'];
			$cart_item_terms = wc_get_product_term_ids($item['product_id'], $taxonomy);

			foreach ($cart_item_terms as $term_id) {
				if (is_array($allow_terms) && !in_array($term_id, $allow_terms) || isset($term_totals[$cart_key])) {
					continue;
				}

				$term_totals[$cart_key] = array(
					'weight' => 0,
					'quantity' => $item['quantity'],
					'line_subtotal' => $item['line_subtotal'],
					'line_subtotal_tax' => $item['line_subtotal_tax'],
					'volume' => self::get_volume_of_product($product, $item['quantity']),
				);

				$product_weight = $product->get_weight();
				if (is_numeric($product_weight)) {
					$term_totals[$cart_key]['weight'] = $product_weight * $item['quantity'];
				}
			}
		}

		return $term_totals;
	}
}
