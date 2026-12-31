<?php

namespace Conditional_Shipping_And_Payment;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Admin class
 */
final class Admin {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action('admin_footer', array($this, 'output_modal'));
		add_action('admin_footer', array($this, 'add_vue_component'));
		add_action('admin_enqueue_scripts', array($this, 'register_scripts'), 1);
		add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'), 100);
		add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts_global'), 1);

		add_action('woocommerce_init', array($this, 'add_method_settings_field'));
		add_filter('woocommerce_generate_conditional_shipping_and_payment_settings_html', array($this, 'shipping_and_payment_settings_html'), 10, 4);

		add_action('conditional_shipping_and_payment/method_payment/after_conditions', array($this, 'add_payment_settings'));
		add_action('conditional_shipping_and_payment/method_shipping/after_conditions', array($this, 'add_shipping_settings'));
		add_action('wp_ajax_conditional_shipping_and_payment/get_select2_data', array($this, 'get_select2_data'));
	}

	/**
	 * Get select2 dropdown data
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function get_select2_data() {
		check_ajax_referer('_nonce_conditional_shipping_and_payment/get_select2_data', 'security');

		$results = $search_args = array();

		$search_term = !empty($_POST['term']) ? sanitize_text_field($_POST['term'])  : '';
		$query_type = !empty($_POST['type']) ? sanitize_text_field($_POST['type']) : '';
		$query_type = explode(':', $query_type);

		$object_type = !empty($query_type[0]) ? $query_type[0] : '';
		$object_slug = !empty($query_type[1]) ? $query_type[1] : '';


		if ('taxonomy' == $object_type && !empty($object_slug)) {
			$search_args = array('hide_empty' => false, 'taxonomy' => $object_slug);

			if (!empty($search_term)) {
				$search_args['search'] = $search_term;
			}

			if (isset($_POST['ids']) && is_array($_POST['ids'])) {
				$search_args['include'] = array_map('absint', $_POST['ids']);
			}

			$terms = get_terms($search_args);

			$results = array_map(function ($term) {
				return array('id' => $term->term_id, 'name' => $term->name);
			}, $terms);
		}

		if ('users' == $object_type) {
			if (!empty($search_term)) {
				$search_args['search'] = $search_term;
			}

			if (isset($_POST['ids']) && is_array($_POST['ids'])) {
				$search_args['include'] = array_map('absint', $_POST['ids']);
			}

			$get_users = get_users($search_args);
			$results = array_map(function ($user) {
				return array('id' => $user->id, 'name' => $user->display_name);
			}, $get_users);
		}

		if ('states' == $object_type) {
			if (empty($_POST['country'])) {
				wp_send_json_error(array(
					'error' => esc_html__('Country Missing', 'conditional-shipping-and-payments-for-woocommerce')
				));
			}

			$wc_countries = new \WC_Countries();
			$states = $wc_countries->get_states(sanitize_text_field($_POST['country']));

			if (!empty($search_term)) {
				$states = array_filter($states, function ($state) use ($search_term) {
					return stripos($state, $search_term) !== false;
				});
			}

			if (!is_array($states)) {
				$states = [];
			}

			$results = array_map(function ($state, $code) {
				return array('id' => $code, 'name' => html_entity_decode($state));
			}, $states, array_keys($states));
		}

		if ('post_type' == $object_type && !empty($object_slug)) {
			$search_args['post_type'] = $object_slug;
			if (!empty($search_term)) {
				$search_args['s'] = $search_term;
			}

			if (isset($_POST['ids']) && is_array($_POST['ids'])) {
				$search_args['post__in'] = array_map('absint', $_POST['ids']);
			}

			$posts = get_posts($search_args);
			$results = array_map(function ($item) {
				return array('id' => $item->ID, 'name' => $item->post_title);
			}, $posts);
		}


		if ('shipping_zones' == $object_type) {
			$zones = \WC_Shipping_Zones::get_zones();
			$rest_world_zone = new \WC_Shipping_Zone(0);

			$zones[] = array(
				'id' => 0,
				'zone_name' => esc_html__('Rest World', 'conditional-shipping-and-payments-for-woocommerce'),
			);

			foreach ($zones as $zone) {
				$results[] = array('id' => $zone['id'], 'name' => $zone['zone_name']);
			}
		}

		if ('shipping_rates' == $object_type && isset($_POST['parent-value'])) {
			$zone_id = sanitize_text_field(wp_unslash($_POST['parent-value']));
			$shipping_zone = new \WC_Shipping_Zone($zone_id);
			$shipping_methods = $shipping_zone->get_shipping_methods(false, 'admin');

			foreach ($shipping_methods as $shipping_method) {
				$name = $shipping_method->get_title();
				$name .= sprintf(' (%d)', $shipping_method->get_instance_id());

				$results[] = array(
					'name' => $name,
					'id' => $shipping_method->get_instance_id(),
				);
			}
		}

		$results = apply_filters('conditional_shipping_and_payment/get_select2_data', $results, $query_type, $search_term);

		wp_send_json_success($results);
	}

	/**
	 * Register styles and scripts
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function register_scripts() {
		if (defined('CODIEPRESS_DEVELOPMENT')) {
			wp_register_script('conditional-shipping-and-payment-vue', CONDITIONAL_SHIPPING_AND_PAYMENT_URI . 'assets/vue.js', [], '3.5.12', true);
		} else {
			wp_register_script('conditional-shipping-and-payment-vue', CONDITIONAL_SHIPPING_AND_PAYMENT_URI . 'assets/vue.min.js', [], '3.5.12', true);
		}
	}

	/**
	 * Enqueue script on dashboard
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function enqueue_scripts_global() {
		if (!Utils::is_supported_screen()) {
			return;
		}

		$wc_countries = new \WC_Countries();

		wp_enqueue_style('conditional-shipping-and-payment-global', CONDITIONAL_SHIPPING_AND_PAYMENT_URI . 'assets/global.min.css', [], CONDITIONAL_SHIPPING_AND_PAYMENT_VERSION);
		wp_enqueue_script('conditional-shipping-and-payment-global', CONDITIONAL_SHIPPING_AND_PAYMENT_URI . 'assets/global.min.js', ['jquery'], CONDITIONAL_SHIPPING_AND_PAYMENT_VERSION, true);
		wp_localize_script('conditional-shipping-and-payment-global', 'conditional_shipping_and_payment_admin', array(
			'ajax_url' => admin_url('admin-ajax.php'),
			'countries' => $wc_countries->get_countries(),
			'condition_values' => Utils::get_condition_values(),
			'condition_ui_values' => Utils::get_condition_ui_values(),
			'nonce_select2_data' => wp_create_nonce('_nonce_conditional_shipping_and_payment/get_select2_data'),
			'shipping_payment_models' => apply_filters('conditional_shipping_and_payment/root_models', array(
				'hide_this_shipping_rate' => false,
				'hide_this_payment_method' => false,
				'disable_shipping_rate_conditions' => false,
				'disable_payment_method_conditions' => false,
			)),
			'i10n' => array(
				'delete_condition_warning' => __('Do you want to delete this condition?', 'conditional-shipping-and-payments-for-woocommerce'),
			)
		));

		do_action('conditional_shipping_and_payment/global_enqueue_scripts');
	}

	/**
	 * Enqueue script on the supported page
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function enqueue_scripts() {
		if (!Utils::is_supported_screen()) {
			return;
		}

		wp_register_script('sortable', CONDITIONAL_SHIPPING_AND_PAYMENT_URI . 'assets/sortable.min.js', [], '1.15.2', true);
		wp_register_script('vue-sortable', CONDITIONAL_SHIPPING_AND_PAYMENT_URI . 'assets/vue-sortable.js', ['conditional-shipping-and-payment-vue', 'sortable'], '1.0.7', true);

		wp_register_style('select2', CONDITIONAL_SHIPPING_AND_PAYMENT_URI . 'assets/select2.min.css', [], '4.1.0');
		wp_enqueue_style('conditional-shipping-and-payment-admin', CONDITIONAL_SHIPPING_AND_PAYMENT_URI . 'assets/admin.min.css', ['select2'], CONDITIONAL_SHIPPING_AND_PAYMENT_VERSION);

		do_action('conditional_shipping_and_payment/admin_enqueue_scripts');

		wp_enqueue_script('conditional-shipping-and-payment-admin', CONDITIONAL_SHIPPING_AND_PAYMENT_URI . 'assets/admin.min.js', ['jquery', 'conditional-shipping-and-payment-vue', 'select2', 'vue-sortable'], CONDITIONAL_SHIPPING_AND_PAYMENT_VERSION, true);
	}

	/**
	 * Add settings field at payment method settings
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function add_method_settings_field() {
		foreach (WC()->shipping()->load_shipping_methods() as $method) {
			add_filter('woocommerce_shipping_instance_form_fields_' . $method->id, array($this, 'add_shipping_fields'), 10000);
		}

		foreach (WC()->payment_gateways()->payment_gateways() as $payment_gateway) {
			add_filter('woocommerce_settings_api_form_fields_' . $payment_gateway->id, array($this, 'add_payment_fields'), 10000);
		}
	}

	/**
	 * Add new field below shipping method settings
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function add_shipping_fields($fields) {
		$fields['conditional_shipping_and_payment_settings'] = array(
			'default' => '', //Dont remove this one
			'method_type' => 'shipping',
			'title' => esc_html__('Hide this shipping rate if condition(s) matched.', 'conditional-shipping-and-payments-for-woocommerce'),
			'id' => 'conditional_shipping_and_payment_settings',
			'type' => 'conditional_shipping_and_payment_settings',
		);

		return $fields;
	}

	/**
	 * Add new field below payment method settings
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function add_payment_fields($fields) {
		$fields['conditional_shipping_and_payment_settings'] = array(
			'default' => '', //Dont remove this one
			'method_type' => 'payment',
			'title' => esc_html__('Hide this payment method if condition(s) matched.', 'conditional-shipping-and-payments-for-woocommerce'),
			'id' => 'conditional_shipping_and_payment_settings',
			'type' => 'conditional_shipping_and_payment_settings',
		);

		return $fields;
	}

	/**
	 * Output plugin modal
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function output_modal() {
		if (!Utils::is_supported_screen()) {
			return;
		} ?>

		<?php if (!Utils::has_pro_installed()) : ?>
			<div id="conditional-shipping-and-payment-modal">
				<div class="modal-body">
					<a href="#" class="btn-modal-close dashicons dashicons-no-alt" data-modal-close></a>
					<span class="modal-icon dashicons dashicons-lock"></span>

					<div class="modal-pro-missing">
						<?php
						$text = sprintf(
							/* translators: %s for link */
							esc_html__('To add more conditions, please get a pro version from %s.', 'conditional-shipping-and-payments-for-woocommerce'),
							'<a target="_blank" href="https://codiepress.com/plugins/conditional-shipping-and-payments-for-woocommerce-pro/?utm_campaign=conditional+shipping+and+payments&utm_source=modal&utm_medium=shipping+methods">' . esc_html__('here', 'conditional-shipping-and-payments-for-woocommerce') . '</a>'
						);

						echo wp_kses($text, array('a' => array('href' => true, 'target' => true)));
						?>
					</div>

					<div class="modal-footer">
						<a class="button" data-modal-close href="#"><?php esc_html_e('Close', 'conditional-shipping-and-payments-for-woocommerce'); ?></a>
						<a class="button button-get-pro" href="https://codiepress.com/plugins/conditional-shipping-and-payments-for-woocommerce-pro/?utm_campaign=conditional+shipping+and+payments&utm_source=modal&utm_medium=shipping+methods" target="_blank"><?php esc_html_e('Get Pro', 'conditional-shipping-and-payments-for-woocommerce'); ?></a>
					</div>
				</div>
			</div>
		<?php endif; ?>

		<?php if (Utils::has_pro_installed() && !Utils::is_pro_activated()) : ?>
			<div id="conditional-shipping-and-payment-modal">
				<div class="modal-body">
					<a href="#" class="btn-modal-close dashicons dashicons-no-alt" data-modal-close></a>
					<div class="modal-pro-deactivated">
						<?php esc_html_e('Please activate the "Conditional Shipping and Payments Pro" plugin on the plugins page.', 'conditional-shipping-and-payments-for-woocommerce'); ?>
					</div>

					<div class="modal-footer">
						<a class="button" data-modal-close href="#"><?php esc_html_e('Close', 'conditional-shipping-and-payments-for-woocommerce'); ?></a>
					</div>
				</div>
			</div>
		<?php endif; ?>
	<?php
	}

	/**
	 * Output new field below the shipping method settings
	 * 
	 * @since 1.0.0
	 * @return string
	 */
	public function shipping_and_payment_settings_html($html, $field_id, $args, $object) {
		$GLOBALS['conditional_shipping_and_payment_method_type'] = $args['method_type'];
		$settings_data = $object->get_option($field_id);
		if (empty($settings_data)) {
			if ('shipping' === $args['method_type']) {
				$settings_data = Utils::convert_another_plugin_data($object, 'hide_shipping_rates_rules_settings');
			}

			if ('payment' === $args['method_type']) {
				$settings_data = Utils::convert_another_plugin_data($object, 'conditional_payment_method_settings');
			}
		}

		$settings_data = Utils::get_shipping_payment_method_settings($settings_data);

		ob_start(); ?>
		<tr>
			<th>
				<label class="conditional-shipping-and-payment-settings-label"><?php echo esc_html($args['title']); ?></label>
			</th>
			<td>
				<div id="conditional-shipping-and-payment-method-settings" data-settings="<?php echo esc_attr(wp_json_encode($settings_data)) ?>">
					<input type="hidden" name="<?php echo esc_attr($object->get_field_key($field_id)) ?>" :value="get_condition_data">
					<a v-if="conditions.length == 0" @click.prevent="add_condition()" class="btn-large-add-condition" href="#"><?php esc_html_e('Add a condition', 'conditional-shipping-and-payments-for-woocommerce') ?></a>

					<div class="conditions-container" v-sortable="{options: {handle: '.condition-move-handle'}}" @end="onOrderChange">
						<condition v-for="(condition, index) in conditions" :key="condition.id" :condition="condition" :number="index"></condition>
					</div>

					<div class="field-row field-row-match-type" v-if="conditions.length > 1">
						<label>
							<input type="radio" v-model="match_type" value="all">
							<?php esc_html_e('Match all', 'conditional-shipping-and-payments-for-woocommerce'); ?>
						</label>

						<label>
							<input type="radio" v-model="match_type" value="any">
							<?php esc_html_e('Match any', 'conditional-shipping-and-payments-for-woocommerce'); ?>
						</label>
					</div>

					<a v-if="conditions.length > 0" @click.prevent="add_condition()" class="button btn-add-condition" href="#">
						<span class="dashicons dashicons-lock" v-if="conditions.length >= max_free_condition_item && !has_pro()"></span>
						<?php esc_html_e('Add condition', 'conditional-shipping-and-payments-for-woocommerce') ?>
					</a>

					<?php

					require_once ABSPATH . 'wp-admin/includes/plugin.php';
					$shipqora_plugin = 'shipqora/shipqora.php';

					if (!is_plugin_active($shipqora_plugin)) : ?>
						<div class="shipqora-suggest-notice">
							<h3><a href="https://wordpress.org/plugins/shipqora" target="_blank">ShipQora</a> — All-in-One Shipping Solution for WooCommerce</h3>

							<p>While this plugin lets you set basic rate hiding conditions, <strong>ShipQora</strong> offers a complete, <strong>all-in-one shipping suite</strong> to build advanced dynamic pricing, restrictions, and custom rates at checkout.</p>

							<h4>Features List</h4>
							<ol class="feature-list">
								<li><strong>Hide Current Shipping Methods:</strong> Hide specific shipping methods automatically whenever your custom configured conditions are matched.</li>
								<li><strong>Hide Other Shipping Methods:</strong> Keep your checkout tidy by hiding all other shipping methods when a primary selected method becomes available.</li>
								<li><strong>Hide Payment Methods:</strong> Prevent payment conflicts by dynamically hiding specific payment gateways based on the customer's selected shipping method.</li>
								<li><strong>Shipping Cost Adjustment:</strong> Easily increase, decrease, or override shipping rates on the fly to match complex pricing requirements.</li>
								<li><strong>Cart-Based Shipping Cost:</strong> Calculate shipping fees dynamically based on cart subtotals, item quantities, total weight, or total package volume.</li>
								<li><strong>Product-Based Shipping Cost:</strong> Apply dedicated, product-specific shipping surcharges or adjustments to selected methods when specific product rules are met.</li>
							</ol>

							<?php
							if (isset(get_plugins()[$shipqora_plugin])) {
								$activated_url = wp_nonce_url('plugins.php?action=activate&plugin=shipqora/shipqora.php&plugin_status=all&paged=1', 'activate-plugin_shipqora/shipqora.php');
								echo '<a class="button" href="' . esc_url($activated_url) . '">Activate ShipQora Plugin</a>';
							} else {
								echo '<a class="button" href="' . esc_url(wp_nonce_url(self_admin_url('update.php?action=install-plugin&plugin=shipqora'), 'install-plugin_shipqora')) . '">Install ShipQora Plugin</a>';
							} ?>
						</div>
					<?php endif; ?>


					<div style="margin-top: 20px"></div>

					<?php do_action('conditional_shipping_and_payment/method_' . $args['method_type'] . '/after_conditions') ?>


				</div>
			</td>
		</tr>

	<?php
		return ob_get_clean();
	}


	/**
	 * Add vuejs component
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function add_vue_component() {
		if (!Utils::is_supported_screen()) {
			return;
		}

		$method_type = '';
		if (isset($GLOBALS['conditional_shipping_and_payment_method_type'])) {
			$method_type = $GLOBALS['conditional_shipping_and_payment_method_type'];
		}

		$condition_groups = Utils::get_condition_groups(); ?>
		<template id="component-conditional-shipping-and-payment-condition">
			<fieldset class="condition-item">
				<select v-model="type">
					<?php
					foreach ($condition_groups as $group_key => $group_label) {
						$condition_types = Utils::get_types_by_group($group_key, $method_type);
						if (count($condition_types) == 0) {
							continue;
						}

						echo '<optgroup label="' . esc_attr($group_label) . '">';
						foreach ($condition_types as $key => $condition_type) {
							echo '<option value="' . esc_attr($key) . '">' . esc_html($condition_type['label']) . ' </option>';
						}
						echo '</optgroup>';
					} ?>
				</select>

				<?php do_action('conditional_shipping_and_payment/condition_templates'); ?>

				<div class="condition-action-tools">
					<span class="condition-move-handle dashicons dashicons-menu-alt"></span>
					<a href="#" class="btn-condition-delete dashicons dashicons-no-alt" @click.prevent="delete_item()"></a>
				</div>
			</fieldset>
		</template>

		<template id="component-conditional-shipping-and-payment-select2-dropdown">
			<span><!-- dont-remove-this-line-otherwise-show-error --></span>
			<div class="loading-indicator" v-if="loading"></div>
			<select
				v-else
				v-model="values"
				ref="select2_dropdown"
				:multiple="is_multiple">
				<option v-for="value in hold_values" :value="value.id">{{value.name}}</option>
			</select>
		</template>
	<?php
		unset($GLOBALS['conditional_shipping_and_payment_method_type']);
	}

	/**
	 * Add settings for control payment methods
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function add_payment_settings() { ?>
		<div class="field-row">
			<label>
				<input type="checkbox" v-model="hide_this_payment_method">
				<?php esc_html_e('Hide this payment method on frontend.', 'conditional-shipping-and-payments-for-woocommerce'); ?>
			</label>

			<div style="padding-left: 24px;" class="guideline"><?php esc_html_e('Only the store manager will be able to see this. Use for test purposes only.', 'conditional-shipping-and-payments-for-woocommerce') ?></div>
		</div>

		<div class="field-row" v-if="hide_this_payment_method !== true">
			<label>
				<input type="checkbox" v-model="disable_payment_method_conditions">
				<?php esc_html_e('Disable all conditions for customers.', 'conditional-shipping-and-payments-for-woocommerce'); ?>
			</label>

			<div style="padding-left: 24px;" class="guideline"><?php esc_html_e('Conditions will be applied only for store managers. Use this for test purposes only.', 'conditional-shipping-and-payments-for-woocommerce') ?></div>
		</div>
	<?php
	}

	/**
	 * Add settings for control shipping methods
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function add_shipping_settings() { ?>
		<div class="field-row">
			<label>
				<input type="checkbox" v-model="hide_this_shipping_rate">
				<?php esc_html_e('Hide this shipping rate on frontend.', 'conditional-shipping-and-payments-for-woocommerce'); ?>
			</label>

			<div style="padding-left: 24px;" class="guideline"><?php esc_html_e('Only the store manager will be able to see this. Use for test purposes only.', 'conditional-shipping-and-payments-for-woocommerce') ?></div>
		</div>

		<div class="field-row" v-if="hide_this_shipping_rate !== true">
			<label>
				<input type="checkbox" v-model="disable_shipping_rate_conditions">
				<?php esc_html_e('Disable all conditions for customers.', 'conditional-shipping-and-payments-for-woocommerce'); ?>
			</label>

			<div style="padding-left: 24px;" class="guideline"><?php esc_html_e('Conditions will be applied only for store managers. Use this for test purposes only.', 'conditional-shipping-and-payments-for-woocommerce') ?></div>
		</div>
<?php
	}
}
