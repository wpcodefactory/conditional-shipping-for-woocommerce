<?php
/**
 * WPFactory Conditional Shipping for WooCommerce - General Section Settings
 *
 * @version 2.2.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Conditional_Shipping\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Conditional_Shipping_Settings_General' ) ) :

	/**
	 * Alg_WC_Conditional_Shipping_Settings_General class.
	 *
	 * @version 2.2.0
	 * @since   1.0.0
	 */
	class Alg_WC_Conditional_Shipping_Settings_General extends Alg_WC_Conditional_Shipping_Settings_Section {

		/**
		 * Constructor.
		 *
		 * @version 2.2.0
		 * @since   1.0.0
		 */
		public function __construct() {
			$this->id   = '';
			$this->desc = __( 'General', 'conditional-shipping-for-woocommerce' );

			parent::__construct();

			add_action( 'admin_enqueue_scripts', array( $this, 'add_style' ) );

			add_filter(
				'woocommerce_admin_settings_sanitize_option_wpjup_wc_cond_shipping_use_instances',
				array( $this, 'keep_disabled_option' )
			);
		}

		/**
		 * Keep the saved value of the "Use shipping instances" option while its checkbox is disabled.
		 *
		 * Browsers do not submit disabled checkboxes, so it would be saved as "no".
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param string $value New value.
		 *
		 * @return string|null `null` to skip saving.
		 */
		public function keep_disabled_option( $value ) {
			return (
				! empty( apply_filters( 'alg_wc_cond_shipping_settings', array( 'disabled' => 'disabled' ) ) ) ?
				null :
				$value
			);
		}

		/**
		 * Get affected conditions message.
		 *
		 * @version 1.5.0
		 * @since   1.0.0
		 *
		 * @param array $conditions The list of affected conditions.
		 *
		 * @todo (dev) Add links to sections.
		 */
		public function get_affected_conditions_message( $conditions ) {
			return sprintf(
			/* Translators: %s: Condition list. */
				__( 'This option affects only these conditions: %s.', 'conditional-shipping-for-woocommerce' ),
				'"' . implode( '", "', $conditions ) . '"'
			);
		}

		/**
		 * Add style.
		 *
		 * @version 2.2.0
		 * @since   1.5.0
		 *
		 * @param string $hook The current admin page hook.
		 */
		public function add_style( $hook ) {
			if (
				'woocommerce_page_wc-settings' !== $hook ||
				! isset( $_GET['tab'] ) || // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				'alg_wc_cond_shipping' !== sanitize_text_field( wp_unslash( $_GET['tab'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			) {
				return;
			}

			$ids = array();
			foreach ( alg_wc_cond_shipping()->core->conditions as $condition_id => $condition_desc ) {
				$ids[] = '.form-table td fieldset label[for=wpjup_wc_cond_shipping_' . $condition_id . '_enabled]';
			}

			if ( ! empty( $ids ) ) {
				$style = (
					implode( ', ', $ids ) .
					' { margin-top: 0 !important; margin-bottom: 0 !important; line-height: 1 !important; }'
				);

				wp_register_style(
					'alg-wc-cs-admin-settings',
					false,
					array(),
					alg_wc_cond_shipping()->version
				);

				wp_enqueue_style( 'alg-wc-cs-admin-settings' );

				wp_add_inline_style(
					'alg-wc-cs-admin-settings',
					wp_strip_all_tags( $style )
				);
			}
		}

		/**
		 * Get settings.
		 *
		 * @version 2.2.0
		 * @since   1.0.0
		 *
		 * @todo (dev) `wpjup_wc_cond_shipping_cart_not_package`: Remove the option (i.e., always use packages, not cart).
		 * @todo (dev) Available Conditions: Link to each condition separately, e.g., `admin_url( 'admin.php?page=wc-settings&tab=alg_wc_cond_shipping&section=' . $section_id . '#' . 'wpjup_wc_cond_shipping_' . $condition_id . '_enabled' )`
		 * @todo (desc) Checkout notice: Better desc?
		 * @todo (desc) Debug: Better desc?
		 */
		public function get_settings() {
			$conditions = alg_wc_cond_shipping()->core->conditions;

			$plugin_settings = array(
				array(
					'title' => __( 'Conditional Shipping Options', 'conditional-shipping-for-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_cond_shipping_plugin_options',
				),
				array(
					'title'    => __( 'Conditional Shipping', 'conditional-shipping-for-woocommerce' ),
					'desc'     => '<strong>' . __( 'Enable plugin', 'conditional-shipping-for-woocommerce' ) . '</strong>',
					'desc_tip' => __( 'Set conditions for WooCommerce shipping methods to show up.', 'conditional-shipping-for-woocommerce' ),
					'id'       => 'wpjup_wc_cond_shipping_plugin_enabled',
					'default'  => 'yes',
					'type'     => 'checkbox',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_cond_shipping_plugin_options',
				),
			);

			$general_settings = array(
				array(
					'title' => __( 'General Options', 'conditional-shipping-for-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_cond_shipping_general_options',
				),
				array(
					'title'   => __( 'Logical operator', 'conditional-shipping-for-woocommerce' ),
					'desc'    => sprintf(
						/* Translators: %s: Examples. */
						__( 'Logical operator used when multiple conditions are enabled, for example: %s', 'conditional-shipping-for-woocommerce' ),
						sprintf(
							'<br><em>* %s</em><br><em>* %s</em>',
							__( 'Enable free shipping if an order is over a certain amount AND if a product is in a "Free" shipping class.', 'conditional-shipping-for-woocommerce' ),
							__( 'Enable free shipping if an order is over a certain amount OR if a product is in a "Free" shipping class.', 'conditional-shipping-for-woocommerce' )
						)
					),
					'id'      => 'alg_wc_cond_shipping_logical_operator',
					'type'    => 'select',
					'class'   => 'chosen_select',
					'default' => 'and',
					'options' => array(
						'and' => __( 'AND', 'conditional-shipping-for-woocommerce' ),
						'or'  => __( 'OR', 'conditional-shipping-for-woocommerce' ),
					),
				),
				array(
					'title'    => __( 'Add products variations', 'conditional-shipping-for-woocommerce' ),
					'desc_tip' => __( 'Enable this if you want to add products variations to the products list.', 'conditional-shipping-for-woocommerce' ) . '<br>' .
						$this->get_affected_conditions_message(
							array(
								$conditions['product_incl'],
								$conditions['product_excl'],
							)
						),
					'desc'     => __( 'Add', 'conditional-shipping-for-woocommerce' ),
					'id'       => 'wpjup_wc_cond_shipping_add_variations',
					'type'     => 'checkbox',
					'default'  => 'yes',
				),
				array(
					'title'    => __( 'Require all', 'conditional-shipping-for-woocommerce' ),
					'desc_tip' => __( 'Enable this if you want all products in cart to be valid (instead of at least one).', 'conditional-shipping-for-woocommerce' ) . '<br>' .
						$this->get_affected_conditions_message(
							array(
								$conditions['product_incl'],
								$conditions['product_cat_incl'],
								$conditions['product_tag_incl'],
								$conditions['product_shipping_class_incl'],
							)
						),
					'desc'     => __( 'Enable', 'conditional-shipping-for-woocommerce' ),
					'id'       => 'wpjup_wc_cond_shipping_validate_all',
					'type'     => 'checkbox',
					'default'  => 'no',
				),
				array(
					'title'    => __( 'Require all: one match per product', 'conditional-shipping-for-woocommerce' ),
					'desc_tip' => __( 'Enable this if one listed category or tag is enough for each product in the cart. When disabled, all categories or tags of each product must be in the list. Used only when "Require all" is enabled.', 'conditional-shipping-for-woocommerce' ) . '<br>' .
						$this->get_affected_conditions_message(
							array(
								$conditions['product_cat_incl'],
								$conditions['product_tag_incl'],
							)
						),
					'desc'     => __( 'Enable', 'conditional-shipping-for-woocommerce' ),
					'id'       => 'wpjup_wc_cond_shipping_validate_all_one_term',
					'type'     => 'checkbox',
					'default'  => 'no',
				),
				array(
					'title'    => __( 'Check all user roles', 'conditional-shipping-for-woocommerce' ),
					'desc_tip' => __( 'Enable this if your customers can have more than one user role. When disabled, only the first role of each customer is checked.', 'conditional-shipping-for-woocommerce' ) . '<br>' .
						$this->get_affected_conditions_message(
							array(
								$conditions['user_role_incl'],
								$conditions['user_role_excl'],
							)
						),
					'desc'     => __( 'Enable', 'conditional-shipping-for-woocommerce' ),
					'id'       => 'wpjup_wc_cond_shipping_all_user_roles',
					'type'     => 'checkbox',
					'default'  => 'no',
				),
				array(
					'title'    => __( 'City names with accents', 'conditional-shipping-for-woocommerce' ),
					'desc_tip' => __( 'Enable this to ignore upper and lower case in all letters, for example, in "&Uuml;" and "&uuml;". When disabled, only letters without accents are compared this way.', 'conditional-shipping-for-woocommerce' ) . '<br>' .
						$this->get_affected_conditions_message(
							array(
								$conditions['city_incl'],
								$conditions['city_excl'],
							)
						),
					'desc'     => __( 'Enable', 'conditional-shipping-for-woocommerce' ),
					'id'       => 'wpjup_wc_cond_shipping_city_any_case',
					'type'     => 'checkbox',
					'default'  => 'no',
				),
				array(
					'title'    => __( 'Cart instead of package', 'conditional-shipping-for-woocommerce' ),
					'desc_tip' => __( 'Enable this if you want to check all cart products instead of package.', 'conditional-shipping-for-woocommerce' ) . '<br>' .
						$this->get_affected_conditions_message(
							array(
								$conditions['min_order_amount'],
								$conditions['max_order_amount'],
								$conditions['product_incl'],
								$conditions['product_excl'],
								$conditions['product_cat_incl'],
								$conditions['product_cat_excl'],
								$conditions['product_tag_incl'],
								$conditions['product_tag_excl'],
								$conditions['product_shipping_class_incl'],
								$conditions['product_shipping_class_excl'],
								$conditions['min_cart_weight'],
								$conditions['max_cart_weight'],
								$conditions['min_cart_quantity'],
								$conditions['max_cart_quantity'],
							)
						),
					'desc'     => __( 'Enable', 'conditional-shipping-for-woocommerce' ),
					'id'       => 'wpjup_wc_cond_shipping_cart_not_package',
					'type'     => 'checkbox',
					'default'  => 'no',
				),
				array(
					'title'    => __( 'Checkout notice', 'conditional-shipping-for-woocommerce' ),
					'desc'     => sprintf(
						/* Translators: %s: Placeholder list. */
						__( 'Available placeholder(s): %s', 'conditional-shipping-for-woocommerce' ),
						'<code>%shipping_method%</code>'
					),
					'desc_tip' => __( 'This will be displayed if customer will select the shipping method which became unavailable during the checkout process.', 'conditional-shipping-for-woocommerce' ) . ' ' .
						__( 'For example, when using "Require/Exclude Date/Time" sections, shipping method availability may change because of the time passed since the checkout page was (re)loaded.', 'conditional-shipping-for-woocommerce' ),
					'type'     => 'text',
					'id'       => 'wpjup_wc_cond_shipping_checkout_notice',
					'default'  => __( '%shipping_method% is not available.', 'conditional-shipping-for-woocommerce' ), // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
					'css'      => 'width:100%;',
				),
				array(
					'title'    => __( 'No shipping methods message', 'conditional-shipping-for-woocommerce' ),
					'desc_tip' => __( 'Shown on the cart and checkout pages when no shipping method is available for the customer. Leave empty to use the WooCommerce message.', 'conditional-shipping-for-woocommerce' ),
					'type'     => 'textarea',
					'id'       => 'wpjup_wc_cond_shipping_no_methods_message',
					'default'  => '',
					'css'      => 'width:100%;height:75px;',
				),
				array(
					'title'             => __( 'Use shipping instances', 'conditional-shipping-for-woocommerce' ),
					'desc'              => __( 'Enable', 'conditional-shipping-for-woocommerce' ),
					'desc_tip'          => __( 'Enable this if you want to use shipping methods instances instead of shipping methods.', 'conditional-shipping-for-woocommerce' ) . ' ' .
						__( 'For example if you want to set different conditions for different "Flat rate" method instances in different or same shipping zones.', 'conditional-shipping-for-woocommerce' ) .
						apply_filters(
							'alg_wc_cond_shipping_settings',
							'<br>' . sprintf(
								/* Translators: %s: Plugin link. */
								__( 'You will need %s plugin to enable this option.', 'conditional-shipping-for-woocommerce' ),
								'<a target="_blank" href="https://wpfactory.com/item/conditional-shipping-for-woocommerce/">' .
									'WPFactory Conditional Shipping for WooCommerce Pro' .
								'</a>'
							)
						),
					'type'              => 'checkbox',
					'id'                => 'wpjup_wc_cond_shipping_use_instances',
					'default'           => 'no',
					'custom_attributes' => apply_filters( 'alg_wc_cond_shipping_settings', array( 'disabled' => 'disabled' ) ),
				),
				array(
					'title'    => __( 'Debug', 'conditional-shipping-for-woocommerce' ),
					'desc'     => __( 'Enable', 'conditional-shipping-for-woocommerce' ),
					'desc_tip' => (
					sprintf(
						/* Translators: %s: Link. */
						__( 'Will add a log to %s.', 'conditional-shipping-for-woocommerce' ),
						'<a href="' . admin_url( 'admin.php?page=wc-status&tab=logs' ) . '">' .
							__( 'WooCommerce > Status > Logs', 'conditional-shipping-for-woocommerce' ) .
						'</a>'
					) .
					'<br>' .
					sprintf(
						/* Translators: %s: Condition list. */
						__( 'Currently this option affects only these conditions: %s.', 'conditional-shipping-for-woocommerce' ),
						'"' . implode(
							'", "',
							array(
								$conditions['city_incl'],
								$conditions['city_excl'],
								$conditions['date_time_incl'],
								$conditions['date_time_excl'],
							)
						) . '"'
					)
				),
					'type'     => 'checkbox',
					'id'       => 'wpjup_wc_cond_shipping_debug',
					'default'  => 'no',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_cond_shipping_general_options',
				),
			);

			$condition_settings = array(
				array(
					'title' => __( 'Available Conditions', 'conditional-shipping-for-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_cond_shipping_conditions_options',
				),
			);
			$condition_index    = 0;
			$condition_count    = count( $conditions );
			foreach ( alg_wc_cond_shipping()->core->get_condition_sections() as $section_id => $section ) {
				foreach ( $section['conditions'] as $condition_id => $condition_desc ) {
					$condition_settings = array_merge(
						$condition_settings,
						array(
							array(
								'title'         => ( 0 === $condition_index ? __( 'Conditions', 'conditional-shipping-for-woocommerce' ) : '' ),
								'desc'          => '<a href="' . admin_url( 'admin.php?page=wc-settings&tab=alg_wc_cond_shipping&section=' . $section_id ) . '">' . $condition_desc . '</a>',
								'id'            => 'wpjup_wc_cond_shipping_' . $condition_id . '_enabled',
								'default'       => 'no',
								'type'          => 'checkbox',
								'checkboxgroup' => ( 0 === $condition_index ? 'start' : ( ( $condition_count - 1 ) === $condition_index ? 'end' : '' ) ),
							),
						)
					);
					++$condition_index;
				}
			}
			$condition_settings = array_merge(
				$condition_settings,
				array(
					array(
						'type' => 'sectionend',
						'id'   => 'alg_wc_cond_shipping_conditions_options',
					),
				)
			);

			return array_merge(
				$plugin_settings,
				$general_settings,
				apply_filters( 'alg_wc_cond_shipping_more_settings', $this->get_locked_settings() ),
				$condition_settings
			);
		}

		/**
		 * Get locked settings.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @return array
		 */
		public function get_locked_settings() {
			$settings = array(
				array(
					'title' => __( 'More Options', 'conditional-shipping-for-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_cond_shipping_more_options',
					'desc'  => sprintf(
						/* Translators: %s: Plugin link. */
						__( 'You will need %s plugin to enable these options.', 'conditional-shipping-for-woocommerce' ),
						'<a target="_blank" href="https://wpfactory.com/item/conditional-shipping-for-woocommerce/">WPFactory Conditional Shipping for WooCommerce Pro</a>'
					),
				),
			);
			$locked   = array(
				'price_rules'  => array( __( 'Price rules', 'conditional-shipping-for-woocommerce' ), __( 'Raise, lower or set the shipping price when your conditions match, for example, add 10% for orders over 30 kg.', 'conditional-shipping-for-woocommerce' ) ),
				'title_rules'  => array( __( 'Title rules', 'conditional-shipping-for-woocommerce' ), __( 'Show another shipping method title when your conditions match.', 'conditional-shipping-for-woocommerce' ) ),
				'package_size' => array( __( 'Package size', 'conditional-shipping-for-woocommerce' ), __( 'Conditions for the volume of the cart and for the longest side of a product.', 'conditional-shipping-for-woocommerce' ) ),
				'stock'        => array( __( 'Stock', 'conditional-shipping-for-woocommerce' ), __( 'Conditions for products in stock and on backorder.', 'conditional-shipping-for-woocommerce' ) ),
				'customer'     => array( __( 'Customer history', 'conditional-shipping-for-woocommerce' ), __( 'Conditions for new and returning customers, number of paid orders and email address.', 'conditional-shipping-for-woocommerce' ) ),
				'rule_tester'  => array( __( 'Rule tester', 'conditional-shipping-for-woocommerce' ), __( 'Shows you, on your own cart and checkout pages, why each shipping method is shown or hidden.', 'conditional-shipping-for-woocommerce' ) ),
			);
			foreach ( $locked as $id => $data ) {
				$settings[] = array(
					'title'             => $data[0],
					'desc'              => __( 'Enable', 'conditional-shipping-for-woocommerce' ),
					'desc_tip'          => $data[1],
					'type'              => 'checkbox',
					'id'                => 'alg_wc_cond_shipping_locked_' . $id,
					'default'           => 'no',
					'is_option'         => false,
					'custom_attributes' => array( 'disabled' => 'disabled' ),
				);
			}
			$settings[] = array(
				'type' => 'sectionend',
				'id'   => 'alg_wc_cond_shipping_more_options',
			);
			return $settings;
		}
	}

endif;

return new Alg_WC_Conditional_Shipping_Settings_General();
