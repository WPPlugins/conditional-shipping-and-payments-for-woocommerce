<?php

namespace Conditional_Shipping_And_Payment\Condition;

use Conditional_Shipping_And_Payment\Utils;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Others condition type
 */
final class Others {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action('conditional_shipping_and_payment/condition_templates', array($this, 'shipping_rates_template'), 5);
		add_action('conditional_shipping_and_payment/condition_templates', array($this, 'shipping_methods_template'));
	}

	/**
	 * Add shipping rate type template
	 * 
	 * @since 1.1.0
	 * @return void
	 */
	public function shipping_rates_template() { ?>
		<div class="pro-field" v-if="type == 'others:shipping_rates'">
			<select v-model="operator">
				<?php Utils::get_operators_options(array('any_in_list', 'all_in_list', 'not_in_list')); ?>
			</select>

			<select>
				<option value=""><?php esc_html_e('Choose shipping rates', 'conditional-shipping-and-payments-for-woocommerce'); ?></option>
			</select>
			<?php Utils::field_lock_message(); ?>
		</div>
<?php
	}

	/**
	 * Add shipping method type template
	 * 
	 * @since 1.1.0
	 * @return void
	 */
	public function shipping_methods_template() { ?>
		<div class="pro-field" v-if="type == 'others:shipping_methods'">
			<select v-model="operator">
				<?php Utils::get_operators_options(array('any_in_list', 'all_in_list', 'not_in_list')); ?>
			</select>

			<select>
				<option value=""><?php esc_html_e('Choose shipping methods', 'conditional-shipping-and-payments-for-woocommerce'); ?></option>
			</select>
			<?php Utils::field_lock_message(); ?>
		</div>
<?php
	}
}
