<?php

namespace Conditional_Shipping_And_Payment\Condition;

use Conditional_Shipping_And_Payment\Utils;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Order history condition class
 */
final class Order_History {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action('conditional_shipping_and_payment/condition_templates', array($this, 'first_purchase_template'));
	}

	/**
	 * Add first purchase template
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function first_purchase_template() { ?>
		<div class="pro-field" v-if="type == 'order_history:first_purchase'">
			<select>
				<option value="yes"><?php esc_html_e('Yes', 'conditional-shipping-and-payments-for-woocommerce'); ?></option>
				<option value="no"><?php esc_html_e('No', 'conditional-shipping-and-payments-for-woocommerce'); ?></option>
			</select>

			<?php Utils::field_lock_message(); ?>
		</div>
<?php
	}
}
