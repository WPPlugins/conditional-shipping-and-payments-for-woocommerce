<?php

namespace Conditional_Shipping_And_Payment\Condition;

use Conditional_Shipping_And_Payment\Utils;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Cart condition class
 */
final class Cart {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter('conditional_shipping_and_payment/condition_values', array($this, 'condition_values'));
		add_filter('conditional_shipping_and_payment/condition_ui_values', array($this, 'condition_ui_values'));
		add_filter('conditional_shipping_and_payment/condition_matched', array($this, 'condition_filters'), 10, 2);
		add_filter('conditional_shipping_and_payment/condition_matched', array($this, 'condition_filter_coupon'), 10, 2);

		add_action('conditional_shipping_and_payment/condition_templates', array($this, 'coupon_template'));
		add_action('conditional_shipping_and_payment/condition_templates', array($this, 'common_templates'));
		add_action('conditional_shipping_and_payment/cart_common_fields', array($this, 'cart_common_fields'));
	}

	/**
	 * Rule values
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function condition_values($values) {
		return array_merge($values, array(
			'coupons' => [],
			'value_two' => '',
			'subtoal_with_tax' => false,
			'cart_value_type' => 'in_cart',
		));
	}

	/**
	 * Rule UI values
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function condition_ui_values($values) {
		return array_merge($values, array(
			'hold_coupons' => [],
		));
	}

	/**
	 * Get total volume from cart
	 * 
	 * @since 1.0.1
	 * @return float
	 */
	public function get_total_cart_volume() {
		$cart = WC()->cart->get_cart();
		$total_volume = 0;

		foreach ($cart as $cart_item) {
			$product_volume = Utils::get_volume_of_product($cart_item['data']);
			$total_volume += $product_volume * $cart_item['quantity'];
		}

		return $total_volume;
	}

	/**
	 * Cart condition filters
	 * 
	 * @since 1.0.0
	 * @return boolean
	 */
	public function condition_filters($matched, $condition) {
		if (is_null(WC()->cart)) {
			return $matched;
		}

		if (!in_array($condition['type'], array('cart:subtotal', 'cart:total_quantity', 'cart:total_weight', 'cart:total_volume', 'cart:coupons'))) {
			return $matched;
		}

		$operator = $condition['operator'];
		$value_one = floatval($condition['value']);
		$value_two = isset($condition['value_two']) ? floatval($condition['value_two']) : 0.00;

		$compare_value = 0.00;
		if ('cart:subtotal' === $condition['type']) {
			$compare_value = (float) WC()->cart->get_subtotal();

			if (isset($condition['subtoal_with_tax']) && true == $condition['subtoal_with_tax']) {
				$compare_value += (float) WC()->cart->get_subtotal_tax();
			}
		}

		if ('cart:total_quantity' === $condition['type']) {
			$compare_value = WC()->cart->get_cart_contents_count();
		}

		if ('cart:total_weight' === $condition['type']) {
			$compare_value = WC()->cart->cart_contents_weight;
		}

		if ('cart:total_volume' === $condition['type']) {
			$compare_value = $this->get_total_cart_volume();
		}

		$compare_value = apply_filters('conditional_shipping_and_payment/cart_compare_value', $compare_value, $condition);
		if ('equal_to' === $operator && $compare_value == $value_one) {
			return true;
		}

		if ('less_than' === $operator && $compare_value < $value_one) {
			return true;
		}

		if ('less_than_or_equal' === $operator && $compare_value <= $value_one) {
			return true;
		}

		if ('greater_than_or_equal' === $operator && $compare_value >= $value_one) {
			return true;
		}

		if ('greater_than' === $operator && $compare_value > $value_one) {
			return true;
		}

		if ('between' === $operator && $compare_value >= $value_one && $compare_value <= $value_two) {
			return true;
		}

		if ('not_between' === $operator && ($compare_value < $value_one || $compare_value > $value_two)) {
			return true;
		}

		return $matched;
	}


	/**
	 * Coupon condition filter
	 * 
	 * @since 1.0.0
	 * @return boolean
	 */
	public function condition_filter_coupon($matched, $condition) {
		$operator = $condition['operator'];

		if ('cart:coupons' !== $condition['type'] || !isset($condition['coupons']) || !is_array($condition['coupons'])) {
			return $matched;
		}

		$applied_coupons = WC()->cart->applied_coupons;
		if (empty($applied_coupons)) {
			return $matched;
		}

		$coupons = array_map(function ($coupon_id) {
			return get_post_field('post_name', $coupon_id);
		}, $condition['coupons']);

		$matched_coupons = array_intersect($coupons, $applied_coupons);
		if ('any_in_list' === $operator && count($matched_coupons) > 0) {
			return true;
		}

		if ('not_in_list' === $operator && count($matched_coupons) == 0) {
			return true;
		}

		return $matched;
	}

	/**
	 * Common templates
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function common_templates() { ?>
		<template v-if="['cart:subtotal', 'cart:total_quantity', 'cart:total_weight', 'cart:total_volume'].includes(type)">
			<select v-model="operator">
				<?php Utils::get_operators_options(array('equal_to', 'less_than', 'less_than_or_equal', 'greater_than_or_equal', 'greater_than', 'between', 'not_between')); ?>
			</select>

			<input type="number" step="0.01" v-model="value" placeholder="<?php echo '0.00'; ?>" style="width: 80px!important;text-align:center">
			<input type="number" step="0.01" v-model="value_two" placeholder="<?php echo '0.00'; ?>" v-if="'between' == operator || 'not_between' == operator" style="width: 80px!important;text-align:center">
			<?php do_action('conditional_shipping_and_payment/cart_common_fields') ?>
			<label style="align-self: center;" v-if="type == 'cart:subtotal'">
				<input type="checkbox" v-model="subtoal_with_tax">
				<?php esc_html_e('Including Tax', 'advanced-rule-based-shipping'); ?>
			</label>
		</template>
	<?php
	}

	/**
	 * Coupon template
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function coupon_template() {
		$model_values = array(
			'model' => 'coupons',
			'hold_data' => 'hold_coupons',
			'data_type' => 'post_type:shop_coupon',
		); ?>

		<template v-if="type == 'cart:coupons'">
			<select v-model="operator">
				<?php Utils::get_operators_options(array('any_in_list', 'not_in_list')); ?>
			</select>

			<div class="loading-indicator" v-if="loading"></div>
			<select class="select2-flex1" ref="select2_ajax" multiple v-else data-placeholder="<?php esc_html_e('Coupons', 'conditional-shipping-and-payments-for-woocommerce'); ?>" data-select2-map="<?php echo esc_attr(wp_json_encode($model_values)) ?>">
				<option v-for="coupon in get_ui_data_items('hold_coupons')" :value="coupon.id" :selected="coupons.includes(coupon.id.toString())">{{coupon.name}}</option>
			</select>

			<div class="guideline" v-if="'any_in_list' == operator"><?php esc_html_e('This condition will be matched if the cart contains any coupon in the selected list.', 'conditional-shipping-and-payments-for-woocommerce') ?></div>
			<div class="guideline" v-if="'not_in_list' == operator"><?php esc_html_e('This condition will be matched if the cart does not contain any coupon in the selected list.', 'conditional-shipping-and-payments-for-woocommerce') ?></div>
		</template>
	<?php
	}

	/**
	 * Cart common fields
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function cart_common_fields() { ?>
		<select v-model="cart_value_type">
			<option value="in_cart"><?php esc_html_e('In Cart', 'conditional-shipping-and-payments-for-woocommerce'); ?></option>

			<?php foreach (Utils::get_product_taxonomies() as $taxonomy_data) : ?>
				<option disabled><?php echo esc_html(sprintf(/* translators: %s for taxonomy label */__('In %s (pro)', 'conditional-shipping-and-payments-for-woocommerce'), $taxonomy_data->label)); ?></option>
			<?php endforeach; ?>
		</select>
<?php
	}
}
