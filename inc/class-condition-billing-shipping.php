<?php

namespace Conditional_Shipping_And_Payment\Condition;

use Conditional_Shipping_And_Payment\Utils;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Billing & Shipping condition class
 */
final class Billing_Shipping {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter('conditional_shipping_and_payment/condition_values', array($this, 'condition_values'));
		add_filter('conditional_shipping_and_payment/condition_matched', array($this, 'condition_filters'), 10, 2);

		add_action('conditional_shipping_and_payment/condition_templates', array($this, 'billing_city_template'));
		add_action('conditional_shipping_and_payment/condition_templates', array($this, 'shipping_city_template'));
		add_action('conditional_shipping_and_payment/condition_templates', array($this, 'billing_country_template'));
		add_action('conditional_shipping_and_payment/condition_templates', array($this, 'shipping_country_template'));

		add_action('conditional_shipping_and_payment/condition_templates', array($this, 'billing_zipcode_template'));
		add_action('conditional_shipping_and_payment/condition_templates', array($this, 'billing_state_template'));
		add_action('conditional_shipping_and_payment/condition_templates', array($this, 'shipping_zipcode_template'));
		add_action('conditional_shipping_and_payment/condition_templates', array($this, 'shipping_state_template'));
	}

	/**
	 * Condition values
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function condition_values($values) {
		return array_merge($values, array(
			'billing_cities' => '',
			'shipping_cities' => '',
			'billing_countries' => [],
			'shipping_countries' => [],
		));
	}

	/**
	 * Condition filters
	 * 
	 * @since 1.0.0
	 * @return boolean
	 */
	public function condition_filters($matched, $condition) {
		$operator = $condition['operator'];

		if ('billing:city' === $condition['type']) {
			$cities = $condition['billing_cities'] ?? '';
			$cities = array_filter(array_map('trim', explode(',', strtolower($cities))));

			$customer_city = strtolower(WC()->customer->get_billing_city());
			if ('any_in_list' === $operator && in_array($customer_city, $cities)) {
				return true;
			}

			if ('not_in_list' === $operator && !in_array($customer_city, $cities)) {
				return true;
			}
		}

		if ('shipping:city' === $condition['type']) {
			$cities = $condition['shipping_cities'] ?? '';
			$cities = array_filter(array_map('trim', explode(',', strtolower($cities))));

			$customer_city = strtolower(WC()->customer->get_shipping_city());

			if ('any_in_list' === $operator && in_array($customer_city, $cities)) {
				return true;
			}

			if ('not_in_list' === $operator && !in_array($customer_city, $cities)) {
				return true;
			}
		}

		if ('billing:country' === $condition['type'] || 'shipping:country' === $condition['type']) {
			$countries = isset($condition['shipping_countries']) && is_array($condition['shipping_countries']) ? $condition['shipping_countries'] : array();

			$customer_country = WC()->customer->get_shipping_country();
			if ('billing:country' === $condition['type']) {
				$countries = isset($condition['billing_countries']) && is_array($condition['billing_countries']) ? $condition['billing_countries'] : array();
				$customer_country = WC()->customer->get_billing_country();
			}

			if ('any_in_list' === $operator && in_array($customer_country, $countries)) {
				return true;
			}

			if ('not_in_list' === $operator && !in_array($customer_country, $countries)) {
				return true;
			}
		}

		return $matched;
	}

	/**
	 * Add billing city template
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function billing_city_template() { ?>
		<template v-if="type == 'billing:city'">
			<select v-model="operator">
				<?php Utils::get_operators_options(array('any_in_list', 'not_in_list')); ?>
			</select>

			<?php $placeholder = __('Example: Chicago, New York', 'conditional-shipping-and-payments-for-woocommerce'); ?>
			<input class="input-flex1" type="text" v-model="billing_cities" placeholder="<?php echo esc_attr($placeholder); ?>" title="<?php echo esc_attr($placeholder); ?>">
			<div class="guideline"><?php esc_html_e('For multiple cities use commas for separate. Example: Chicago, New York.', 'conditional-shipping-and-payments-for-woocommerce') ?></div>
		</template>
	<?php
	}

	/**
	 * Add shipping city template
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function shipping_city_template() { ?>
		<template v-if="type == 'shipping:city'">
			<select v-model="operator">
				<?php Utils::get_operators_options(array('any_in_list', 'not_in_list')); ?>
			</select>

			<?php $placeholder = __('Example: Chicago, New York', 'conditional-shipping-and-payments-for-woocommerce'); ?>
			<input class="input-flex1" type="text" v-model="shipping_cities" placeholder="<?php echo esc_attr($placeholder); ?>" title="<?php echo esc_attr($placeholder); ?>">
			<div class="guideline"><?php esc_html_e('For multiple cities use commas for separate. Example: Chicago, New York.', 'conditional-shipping-and-payments-for-woocommerce') ?></div>
		</template>
	<?php
	}

	/**
	 * Add billing country template
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function billing_country_template() { ?>
		<template v-if="type == 'billing:country'">
			<select v-model="operator">
				<?php Utils::get_operators_options(array('any_in_list', 'not_in_list')); ?>
			</select>

			<select class="select2-flex1" v-model="billing_countries" ref="select2_dropdown" multiple data-model="billing_countries" data-placeholder="<?php esc_attr_e('Select country', 'conditional-shipping-and-payments-for-woocommerce'); ?>">
				<option v-for="(country, country_code) in get_countries()" :value="country_code">{{country}}</option>
			</select>
		</template>
	<?php
	}

	/**
	 * Add shipping country template
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function shipping_country_template() { ?>
		<template v-if="type == 'shipping:country'">
			<select v-model="operator">
				<?php Utils::get_operators_options(array('any_in_list', 'not_in_list')); ?>
			</select>

			<select class="select2-flex1" v-model="shipping_countries" ref="select2_dropdown" multiple data-model="shipping_countries" data-placeholder="<?php esc_attr_e('Select country', 'conditional-shipping-and-payments-for-woocommerce'); ?>">
				<option v-for="(country, country_code) in get_countries()" :value="country_code">{{country}}</option>
			</select>
		</template>
	<?php
	}

	/**
	 * Add zipcode template of billing
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function billing_zipcode_template() { ?>
		<div class="pro-field" v-if="type == 'billing:zipcode'">
			<select>
				<?php Utils::get_operators_options(array('any_in_list', 'not_in_list')); ?>
			</select>

			<input class="input-flex1" type="text">
			<?php Utils::field_lock_message(); ?>
		</div>
	<?php
	}

	/**
	 * Add billing state template
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function billing_state_template() { ?>
		<div class="pro-field" v-if="type == 'billing:state'">
			<select v-model="operator">
				<?php Utils::get_operators_options(array('any_in_list', 'not_in_list')); ?>
			</select>

			<select>
				<option value=""><?php esc_html_e('Select a country', 'conditional-shipping-and-payments-for-woocommerce'); ?></option>
				<option v-for="(country, country_code) in get_countries()" :value="country_code">{{country}}</option>
			</select>
			<?php Utils::field_lock_message(); ?>
		</div>
	<?php
	}

	/**
	 * Add shipping zipcode template
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function shipping_zipcode_template() { ?>
		<div class="pro-field" v-if="type == 'shipping:zipcode'">
			<select v-model="operator">
				<?php Utils::get_operators_options(array('any_in_list', 'not_in_list')); ?>
			</select>

			<input class="input-flex1" type="text">
			<?php Utils::field_lock_message(); ?>
		</div>
	<?php
	}

	/**
	 * Add shipping state template
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function shipping_state_template() { ?>
		<div class="pro-field" v-if="type == 'shipping:state'">
			<select v-model="operator">
				<?php Utils::get_operators_options(array('any_in_list', 'not_in_list')); ?>
			</select>

			<select>
				<option value=""><?php esc_html_e('Select a country', 'conditional-shipping-and-payments-for-woocommerce'); ?></option>
				<option v-for="(country, country_code) in get_countries()" :value="country_code">{{country}}</option>
			</select>
			<?php Utils::field_lock_message(); ?>
		</div>
<?php
	}
}
