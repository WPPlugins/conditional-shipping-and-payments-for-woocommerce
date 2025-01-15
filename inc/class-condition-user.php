<?php

namespace Conditional_Shipping_And_Payment\Condition;

use Conditional_Shipping_And_Payment\Utils;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * User condition class
 */
final class User {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter('conditional_shipping_and_payment/condition_values', array($this, 'condition_values'));
		add_filter('conditional_shipping_and_payment/condition_ui_values', array($this, 'condition_ui_values'));
		add_filter('conditional_shipping_and_payment/condition_matched', array($this, 'condition_filters'), 10, 2);

		add_action('conditional_shipping_and_payment/condition_templates', array($this, 'users_template'));
		add_action('conditional_shipping_and_payment/condition_templates', array($this, 'logged_in_template'));
		add_action('conditional_shipping_and_payment/condition_templates', array($this, 'user_roles_template'));
	}

	/**
	 * Condition values
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function condition_values($values) {
		return array_merge($values, array(
			'users' => [],
			'user_roles' => [],
			'logged_in' => 'no',
		));
	}

	/**
	 * Condition UI values
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function condition_ui_values($values) {
		return array_merge($values, array(
			'hold_users' => [],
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

		if ('user:users' === $condition['type']) {
			$customers = isset($condition['users']) && is_array($condition['users']) ? $condition['users'] : array();
			if ('any_in_list' === $operator && in_array(get_current_user_id(), $customers)) {
				return true;
			}

			if ('not_in_list' === $operator && !in_array(get_current_user_id(), $customers)) {
				return true;
			}
		}

		if ('user:logged_in' === $condition['type'] && 'yes' == $condition['logged_in']) {
			return is_user_logged_in();
		}

		if ('user:logged_in' === $condition['type'] && 'no' == $condition['logged_in']) {
			return !is_user_logged_in();
		}

		if ('user:roles' == $condition['type']) {
			$user_roles = isset($condition['user_roles']) && is_array($condition['user_roles']) ? $condition['user_roles'] : array();

			$current_user = new \WP_User(get_current_user_id());
			$user_role = array_shift($current_user->roles);

			if ('any_in_list' === $operator && in_array($user_role, $user_roles)) {
				return true;
			}

			if ('not_in_list' === $operator && !in_array($user_role, $user_roles)) {
				return true;
			}
		}

		return $matched;
	}

	/**
	 * Add users template
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function users_template() {
		$model_values = array(
			'model' => 'users',
			'data_type' => 'users',
			'hold_data' => 'hold_users',
		); ?>

		<template v-if="type == 'user:users'">
			<select v-model="operator">
				<?php Utils::get_operators_options(array('any_in_list', 'not_in_list')); ?>
			</select>

			<div class="loading-indicator" v-if="loading"></div>
			<select class="select2-flex1" ref="select2_ajax" multiple v-else data-placeholder="<?php esc_html_e('Select users', 'conditional-shipping-and-payments-for-woocommerce'); ?>" data-select2-map="<?php echo esc_attr(wp_json_encode($model_values)) ?>">
				<option v-for="user in get_ui_data_items('hold_users')" :value="user.id" :selected="users.includes(user.id.toString())">{{user.name}}</option>
			</select>
		</template>
	<?php
	}

	/**
	 * Add user roles template
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function user_roles_template() {
		global $wp_roles;
		$user_roles = $wp_roles->role_names; ?>

		<template v-if="type == 'user:roles'">
			<select v-model="operator">
				<?php Utils::get_operators_options(array('any_in_list', 'not_in_list')) ?>
			</select>

			<select class="select2-flex1" ref="select2_dropdown" data-model="user_roles" v-model="user_roles" multiple data-placeholder="<?php esc_html_e('Select user roles', 'conditional-shipping-and-payments-for-woocommerce') ?>">
				<?php foreach ($user_roles as $role_key => $role_label) : ?>
					<option value="<?php echo esc_attr($role_key) ?>"><?php echo esc_html($role_label); ?></option>
				<?php endforeach; ?>
			</select>
		</template>
	<?php
	}

	/**
	 * Add logged in user template
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function logged_in_template() { ?>
		<template v-if="type == 'user:logged_in'">
			<select v-model="logged_in">
				<option value="yes"><?php esc_html_e('Yes', 'conditional-shipping-and-payments-for-woocommerce'); ?></option>
				<option value="no"><?php esc_html_e('No', 'conditional-shipping-and-payments-for-woocommerce'); ?></option>
			</select>
		</template>
<?php
	}
}
