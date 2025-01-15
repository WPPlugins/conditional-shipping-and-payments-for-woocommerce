<?php

/**
 * Plugin Name: Conditional Shipping and Payments for WooCommerce
 * Description: Conditional Shipping and Payments lets you show or hide payment and shipping options based on product, location, cart contents, customer and more.
 * Version: 1.0.0
 * Author: Repon Hossain
 * Author URI: https://workwithrepon.com
 * Text Domain: conditional-shipping-and-payments-for-woocommerce
 * 
 * Requires Plugins: woocommerce
 * Requires at least: 6.2.0
 * Requires PHP: 7.4.3
 * Tested up to: 6.7.1
 * 
 * License: GPLv3 or later
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 */

if (!defined('ABSPATH')) {
	exit;
}

define('CONDITIONAL_SHIPPING_AND_PAYMENT_FILE', __FILE__);
define('CONDITIONAL_SHIPPING_AND_PAYMENT_VERSION', '1.0.0');
define('CONDITIONAL_SHIPPING_AND_PAYMENT_BASENAME', plugin_basename(__FILE__));
define('CONDITIONAL_SHIPPING_AND_PAYMENT_URI', trailingslashit(plugins_url('/', __FILE__)));
define('CONDITIONAL_SHIPPING_AND_PAYMENT_PATH', trailingslashit(plugin_dir_path(__FILE__)));
define('CONDITIONAL_SHIPPING_AND_PAYMENT_PHP_MIN', '7.4.3');

define('CONDITIONAL_SHIPPING_AND_PAYMENT_API_URI', 'https://codiepress.com');
define('CONDITIONAL_SHIPPING_AND_PAYMENT_PLUGIN_ID', 1099);

/**
 * Check PHP version. Show notice if version of PHP less than our 7.4.3 
 * 
 * @since 1.0.0
 * @return void
 */
function conditional_shipping_and_payment_php_missing_notice() {
	$notice = sprintf(
		/* translators: 1 for plugin name, 2 for PHP, 3 for PHP version */
		esc_html__('%1$s need %2$s version %3$s or greater.', 'conditional-shipping-and-payments-for-woocommerce'),
		'<strong>Conditional Payment Method for WooCommerce</strong>',
		'<strong>PHP</strong>',
		CONDITIONAL_SHIPPING_AND_PAYMENT_PHP_MIN
	);

	printf('<div class="notice notice-warning"><p>%1$s</p></div>', wp_kses_post($notice));
}

if (version_compare(PHP_VERSION, CONDITIONAL_SHIPPING_AND_PAYMENT_PHP_MIN, '<')) {
	return add_action('admin_notices', 'conditional_shipping_and_payment_php_missing_notice');
}

require_once CONDITIONAL_SHIPPING_AND_PAYMENT_PATH . 'inc/class-main.php';


