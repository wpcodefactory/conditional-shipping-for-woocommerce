<?php
/**
 * WPFactory Conditional Shipping for WooCommerce - Hooks Class
 *
 * @version 2.3.2
 * @since   1.7.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Conditional_Shipping
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Conditional_Shipping_Hooks' ) ) :

	/**
	 * Alg_WC_Conditional_Shipping_Hooks class.
	 *
	 * @version 2.3.2
	 * @since   1.7.0
	 */
	class Alg_WC_Conditional_Shipping_Hooks {

		/**
		 * Cart packages, as last sent to the shipping calculation.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @var array
		 */
		protected $packages = array();

		/**
		 * Chosen shipping methods (rate ID and label) hidden in the current request, by package key.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @var array
		 */
		protected $hidden_chosen = array();

		/**
		 * Is the shipping state being calculated.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @var bool
		 */
		protected $is_getting_state = false;

		/**
		 * Constructor.
		 *
		 * @version 2.2.0
		 * @since   1.7.0
		 *
		 * @todo (dev) Notices: `alg_wc_conditional_shipping_notice_hooks`: Add admin option?
		 * @todo (dev) Notices: Enable/disable globally (i.e., not per condition).
		 * @todo (dev) Make "Available shipping methods" optional (i.e., "After checkout validation" validation only).
		 * @todo (dev) Shipping descriptions (especially when we'll make "Available shipping methods" optional).
		 */
		public function __construct() {
			// Available shipping methods.
			add_filter( 'woocommerce_package_rates', array( $this, 'available_shipping_methods' ), PHP_INT_MAX, 2 );
			add_filter( 'woocommerce_cart_shipping_packages', array( $this, 'add_state_to_packages' ), PHP_INT_MAX );

			// After checkout validation.
			add_action( 'woocommerce_after_checkout_validation', array( $this, 'checkout_validation' ), PHP_INT_MAX );

			// Block checkout: the same validation, when the order is placed.
			add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'store_api_checkout_validation' ), PHP_INT_MAX, 2 );

			// JS.
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts_update_checkout' ) );

			// Notices.
			$notice_hooks = apply_filters(
				'alg_wc_conditional_shipping_notice_hooks',
				array(
					'woocommerce_before_cart',
					'woocommerce_before_checkout_form',
				)
			);
			foreach ( $notice_hooks as $notice_hook ) {
				add_action( $notice_hook, array( $this, 'notices' ), 9 );
			}

			// "No shipping methods" message.
			add_filter( 'woocommerce_no_shipping_available_html', array( $this, 'no_methods_message' ), PHP_INT_MAX );
			add_filter( 'woocommerce_cart_no_shipping_available_html', array( $this, 'no_methods_message' ), PHP_INT_MAX );

			// Notices: Cart and Checkout blocks.
			add_action( 'init', array( $this, 'block_notices' ) );
		}

		/**
		 * Show the "Additional notices" on the Cart and Checkout blocks.
		 *
		 * Does nothing if there are no enabled notices.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 */
		public function block_notices() {
			if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) || ( ! $this->is_any_notice_enabled() && '' === $this->get_no_methods_message() ) ) {
				return;
			}

			woocommerce_store_api_register_endpoint_data(
				array(
					'endpoint'        => 'cart',
					'namespace'       => 'alg-wc-cond-shipping',
					'data_callback'   => array( $this, 'get_block_notices_data' ),
					'schema_callback' => array( $this, 'get_block_notices_schema' ),
					'schema_type'     => ARRAY_A,
				)
			);

			add_action( 'woocommerce_blocks_enqueue_cart_block_scripts_after', array( $this, 'enqueue_block_notices_script' ) );
			add_action( 'woocommerce_blocks_enqueue_checkout_block_scripts_after', array( $this, 'enqueue_block_notices_script' ) );
		}

		/**
		 * Is any "Additional notice" enabled (for an enabled condition).
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @return bool
		 */
		public function is_any_notice_enabled() {
			$core = alg_wc_cond_shipping()->core;
			foreach ( $core->get_condition_sections() as $section ) {
				foreach ( array_keys( $section['conditions'] ) as $condition ) {
					if ( $core->is_condition_enabled( $condition ) ) {
						$notice = get_option( 'wpjup_wc_cond_shipping_' . $condition . '_notice', array() );
						if ( isset( $notice['enabled'] ) && 'yes' === $notice['enabled'] ) {
							return true;
						}
					}
				}
			}
			return false;
		}

		/**
		 * Get block notices data.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @return array
		 */
		public function get_block_notices_data() {
			$notices = $this->get_notices();
			if ( '' !== $this->get_no_methods_message() && $this->is_no_methods() ) {
				$notices[] = $this->get_no_methods_message();
			}
			return array( 'notices' => array_map( 'wp_kses_post', array_values( array_unique( $notices ) ) ) );
		}

		/**
		 * Get the "no shipping methods" message.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @return string
		 */
		public function get_no_methods_message() {
			return trim( (string) get_option( 'wpjup_wc_cond_shipping_no_methods_message', '' ) );
		}

		/**
		 * Replace the WooCommerce "no shipping methods" message.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param string $html Message.
		 *
		 * @return string
		 */
		public function no_methods_message( $html ) {
			$message = $this->get_no_methods_message();
			return ( '' !== $message ? wp_kses_post( $message ) : $html );
		}

		/**
		 * Is the shopper's address known, but no shipping method is available.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @return bool
		 */
		public function is_no_methods() {
			if ( ! WC()->cart || ! WC()->cart->needs_shipping() || ! WC()->cart->show_shipping() ) {
				return false;
			}
			$packages = WC()->shipping()->get_packages();
			foreach ( $packages as $package ) {
				if ( ! empty( $package['rates'] ) || empty( $package['destination']['country'] ) ) {
					return false;
				}
			}
			return ! empty( $packages );
		}

		/**
		 * Get block notices schema.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @return array
		 */
		public function get_block_notices_schema() {
			return array(
				'notices' => array(
					'description' => __( 'Notices about the shipping methods that are not available.', 'conditional-shipping-for-woocommerce' ),
					'type'        => 'array',
					'items'       => array( 'type' => 'string' ),
					'readonly'    => true,
				),
			);
		}

		/**
		 * Enqueue block notices script.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 */
		public function enqueue_block_notices_script() {
			$minify = ( defined( 'WP_DEBUG' ) && true === WP_DEBUG ? '' : '.min' );
			wp_enqueue_script(
				'alg-wc-conditional-shipping-block-notices',
				alg_wc_cond_shipping()->plugin_url() . '/assets/js/alg-wc-cs-block-notices' . $minify . '.js',
				array( 'wp-data', 'wc-blocks-data-store' ),
				alg_wc_cond_shipping()->version,
				true
			);
		}

		/**
		 * Notices.
		 *
		 * @version 2.3.0
		 * @since   1.9.0
		 */
		public function notices() {
			foreach ( $this->get_notices() as $message ) {
				wc_add_notice( $message, 'notice' );
			}
		}

		/**
		 * Get notices for the hidden shipping methods.
		 *
		 * @version 2.3.2
		 * @since   2.3.0
		 *
		 * @return array
		 */
		public function get_notices() {
			$notices = array();

			foreach ( $this->get_hidden_rates() as $hidden_rates ) {

				foreach ( $hidden_rates as $rate_key => $rate_data ) {

					if (
					empty( $rate_data['rate'] ) ||
					empty( $rate_data['hide_condition'] )
					) {
						continue;
					}

					$notice = array_replace(
						array(
							'enabled' => 'no',
							'content' => __( '%shipping_method% is not available.', 'conditional-shipping-for-woocommerce' ), // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
						),
						get_option( 'wpjup_wc_cond_shipping_' . $rate_data['hide_condition'] . '_notice', array() )
					);

					if ( 'yes' === $notice['enabled'] ) {

						$placeholders = array(
							'%shipping_method%' => ( $rate_data['rate']->label ?? '' ),
						);

						// A method that is hidden in several packages by the same condition has one notice.
						$notices[ $rate_key . '|' . $rate_data['hide_condition'] ] = str_replace( array_keys( $placeholders ), $placeholders, $notice['content'] );

					}
				}
			}

			return array_values( $notices );
		}

		/**
		 * Get hidden rates.
		 *
		 * WooCommerce calculates only the packages that have changed, so the hidden rates are stored for each package.
		 *
		 * @version 2.3.2
		 * @since   2.3.2
		 *
		 * @return array Hidden rates, by package key.
		 */
		protected function get_hidden_rates() {
			$session_data = ( WC()->session ? WC()->session->get( 'alg_wc_conditional_shipping_data', array() ) : array() );
			if ( isset( $session_data['unset_by_package'] ) ) {
				// Packages that are not in the cart anymore are skipped.
				return ( ! empty( $this->packages ) ? array_intersect_key( $session_data['unset_by_package'], $this->packages ) : $session_data['unset_by_package'] );
			}
			return ( ! empty( $session_data['unset'] ) ? array( $session_data['unset'] ) : array() );
		}

		/**
		 * Checkout validation.
		 *
		 * @version 2.3.0
		 * @since   1.4.0
		 *
		 * @param array $data Data.
		 *
		 * @todo (dev) `wpjup_wc_cond_shipping_checkout_notice`: Per condition?
		 * @todo (dev) Recheck: `wc_clean()` for `$data['shipping_method']`?
		 * @todo (dev) Recheck: `$shipping_method = $shipping_methods[ $i ]`, i.e., are we sure that `$i` from `get_packages()` always matched package number in `$shipping_methods[ $i ]`?
		 * @todo (dev) Do we really need to check for `is_array( $data['shipping_method'] )`?
		 */
		public function checkout_validation( $data ) {
			if ( ! isset( $data['shipping_method'] ) ) {
				return;
			}

			$shipping_methods = wc_clean(
				is_array( $data['shipping_method'] ) ?
				$data['shipping_method'] :
				array( $data['shipping_method'] )
			);

			$labels = $this->get_unavailable_shipping_methods( $shipping_methods );

			foreach ( $labels as $label ) {
				wc_add_notice( $this->get_checkout_notice( $label ), 'error' );
			}

			// Let the checkout page reload its shipping methods.
			if ( ! empty( $labels ) && WC()->session ) {
				WC()->session->set( 'refresh_totals', true );
			}

			foreach ( $this->get_checkout_errors( $shipping_methods ) as $error ) {
				wc_add_notice( $error, 'error' );
				WC()->session->set( 'refresh_totals', true );
			}
		}

		/**
		 * Get other reasons to stop the order, e.g., a price that changed after the shopper has seen it.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param array $shipping_methods Chosen rate IDs, by package key.
		 *
		 * @return array
		 */
		public function get_checkout_errors( $shipping_methods ) {
			return ( WC()->session ? (array) apply_filters( 'alg_wc_cond_shipping_checkout_errors', array(), $shipping_methods ) : array() );
		}

		/**
		 * Block checkout (Store API) validation.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param WC_Order        $order   Order.
		 * @param WP_REST_Request $request Request.
		 *
		 * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException If a chosen shipping method is not available.
		 */
		public function store_api_checkout_validation( $order, $request ) {
			if (
				! WC()->session ||
				! class_exists( '\Automattic\WooCommerce\StoreApi\Exceptions\RouteException' ) ||
				! is_callable( array( $request, 'get_method' ) ) ||
				'POST' !== $request->get_method()
			) {
				return;
			}

			$chosen = (array) WC()->session->get( 'chosen_shipping_methods', array() );
			$errors = array_map( array( $this, 'get_checkout_notice' ), $this->get_unavailable_shipping_methods( $chosen, true ) );
			$errors = ( ! empty( $errors ) ? $errors : $this->get_checkout_errors( $chosen ) );

			if ( ! empty( $errors ) ) {
				// Status 409 makes WooCommerce send the updated cart, so the shopper sees the current shipping methods.
				throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
					'alg_wc_cond_shipping_not_available',
					wp_kses_post( implode( ' ', $errors ) ),
					409
				);
			}
		}

		/**
		 * Get checkout notice.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param string $label Shipping method label.
		 *
		 * @return string
		 */
		public function get_checkout_notice( $label ) {
			$notice = get_option(
				'wpjup_wc_cond_shipping_checkout_notice',
				__( '%shipping_method% is not available.', 'conditional-shipping-for-woocommerce' ) // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
			);
			return str_replace( '%shipping_method%', $label, $notice );
		}

		/**
		 * Get the chosen shipping methods that the conditions do not allow.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param array $shipping_methods Chosen rate IDs, by package key.
		 * @param bool  $is_replaced      Whether WooCommerce may have already replaced the hidden methods in `$shipping_methods`.
		 *
		 * @return array Labels, by package key.
		 */
		public function get_unavailable_shipping_methods( $shipping_methods, $is_replaced = false ) {
			$labels = array();

			// Chosen methods that were removed when the rates were recalculated in this request.
			foreach ( $this->hidden_chosen as $i => $hidden ) {
				if ( isset( $shipping_methods[ $i ] ) && ( $hidden['id'] === $shipping_methods[ $i ] || $is_replaced ) ) {
					$labels[ $i ] = $hidden['label'];
				}
			}

			foreach ( WC()->shipping()->get_packages() as $i => $package ) {

				if ( ! isset( $shipping_methods[ $i ] ) ) {
					continue;
				}

				$shipping_method = $shipping_methods[ $i ];

				if ( empty( $package['rates'][ $shipping_method ] ) ) {
					continue;
				}

				$rate = $package['rates'][ $shipping_method ];

				$validate = alg_wc_cond_shipping()->core->validate_shipping_method( $rate, $package );

				if ( ! $validate['res'] ) {
					$labels[ $i ] = $rate->label;
				}
			}

			return $labels;
		}

		/**
		 * Available shipping methods.
		 *
		 * @version 2.3.2
		 * @since   1.0.0
		 *
		 * @param array $rates   Rates.
		 * @param array $package Package.
		 *
		 * @todo (feature) Conditions priority (was "Advanced Options: Filter Priority").
		 */
		public function available_shipping_methods( $rates, $package ) {
			$unset = array();
			foreach ( $rates as $rate_key => $rate ) {
				$validate = alg_wc_cond_shipping()->core->validate_shipping_method( $rate, $package );
				if ( ! $validate['res'] ) {
					$unset[ $rate_key ] = array(
						'rate'           => $rate,
						'hide_condition' => $validate['hide_condition'],
					);
					unset( $rates[ $rate_key ] );
				}
			}

			$rates = apply_filters( 'alg_wc_cond_shipping_rates', $rates, $package, $this->get_package_keys( $package ) );

			// Hide other methods when free shipping is available.
			foreach ( alg_wc_cond_shipping()->core->get_rates_hidden_by_free_shipping( $rates ) as $rate_key ) {
				$unset[ $rate_key ] = array(
					'rate'           => $rates[ $rate_key ],
					'hide_condition' => '',
				);
				unset( $rates[ $rate_key ] );
			}

			if ( WC()->session ) {
				$session_data          = WC()->session->get( 'alg_wc_conditional_shipping_data', array() );
				$session_data['unset'] = $unset;
				$package_keys          = $this->get_package_keys( $package );
				if ( ! empty( $package_keys ) ) {
					$session_data['unset_by_package'] = array_replace(
						array_intersect_key( $session_data['unset_by_package'] ?? array(), $this->packages ),
						array_fill_keys( $package_keys, $unset )
					);
				} else {
					// Not a package of the cart: only the last one is known.
					unset( $session_data['unset_by_package'] );
				}
				WC()->session->set( 'alg_wc_conditional_shipping_data', $session_data );

				$this->remember_hidden_chosen( $unset, $package );
			}

			return $rates;
		}

		/**
		 * Remember if the shopper's chosen shipping method was hidden in the current request.
		 *
		 * Otherwise WooCommerce would replace it with another method when the order is placed, without telling the shopper.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param array $unset   Hidden rates.
		 * @param array $package Package.
		 */
		protected function remember_hidden_chosen( $unset, $package ) {
			$chosen = (array) WC()->session->get( 'chosen_shipping_methods', array() );
			foreach ( $this->get_package_keys( $package ) as $key ) {
				unset( $this->hidden_chosen[ $key ] );
				if ( isset( $chosen[ $key ], $unset[ $chosen[ $key ] ] ) ) {
					$this->hidden_chosen[ $key ] = array(
						'id'    => $chosen[ $key ],
						'label' => $unset[ $chosen[ $key ] ]['rate']->label,
					);
				}
			}
		}

		/**
		 * Get the keys of the package in the cart.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param array $package Package.
		 *
		 * @return array
		 */
		protected function get_package_keys( $package ) {
			$keys = array();
			foreach ( $this->packages as $key => $cart_package ) {
				if (
					( $cart_package['contents'] ?? null ) === ( $package['contents'] ?? null ) &&
					( $cart_package['destination'] ?? null ) === ( $package['destination'] ?? null )
				) {
					$keys[] = $key;
				}
			}
			return $keys;
		}

		/**
		 * Add the current state (payment method, time ranges, cart) to the packages.
		 *
		 * WooCommerce reuses a shopper's stored rates until the package changes, so everything
		 * the conditions depend on, and the package does not have, must be a part of it.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param array $packages Packages.
		 *
		 * @return array
		 */
		public function add_state_to_packages( $packages ) {
			if ( ! is_array( $packages ) || $this->is_getting_state ) {
				return $packages;
			}

			$this->is_getting_state = true;
			$state                  = alg_wc_cond_shipping()->core->get_state();
			$this->is_getting_state = false;

			if ( ! empty( $state ) ) {
				$state = md5( wp_json_encode( $state ) );
				foreach ( $packages as $key => $package ) {
					if ( is_array( $package ) ) {
						$packages[ $key ]['alg_wc_cond_shipping_state'] = $state;
					}
				}
			}

			$this->packages = $packages;
			return $packages;
		}

		/**
		 * Maybe invalidate stored shipping rates.
		 *
		 * Not used by the plugin since v2.3.0: see `add_state_to_packages()`.
		 *
		 * @version 1.7.0
		 * @since   1.2.0
		 */
		public function maybe_invalidate_stored_shipping_rates() {
			if (
				(
					alg_wc_cond_shipping()->core->is_condition_enabled( 'payment_gateways_incl' ) ||
					alg_wc_cond_shipping()->core->is_condition_enabled( 'payment_gateways_excl' )
				) &&
				class_exists( 'WC_Cache_Helper' )
			) {
				WC_Cache_Helper::get_transient_version( 'shipping', true );
			}
		}

		/**
		 * Enqueue scripts update checkout.
		 *
		 * @version 2.2.0
		 * @since   1.2.0
		 *
		 * @todo    (dev) make it optional
		 */
		public function enqueue_scripts_update_checkout() {
			if ( function_exists( 'is_checkout' ) && is_checkout() ) {

				// Get selectors.
				$selectors = array();
				if (
					alg_wc_cond_shipping()->core->is_condition_enabled( 'payment_gateways_incl' ) ||
					alg_wc_cond_shipping()->core->is_condition_enabled( 'payment_gateways_excl' )
				) {
					$selectors[] = 'payment_method';
				}
				if (
					alg_wc_cond_shipping()->core->is_condition_enabled( 'city_incl' ) ||
					alg_wc_cond_shipping()->core->is_condition_enabled( 'city_excl' )
				) {
					$selectors[] = 'shipping_city';
					$selectors[] = 'billing_city';
				}

				$selectors = array_unique( (array) apply_filters( 'alg_wc_cond_shipping_update_checkout_selectors', $selectors ) );

				// Enqueue script.
				if ( ! empty( $selectors ) ) {

					$minify = ( defined( 'WP_DEBUG' ) && true === WP_DEBUG ? '' : '.min' );
					wp_enqueue_script(
						'alg-wc-conditional-shipping-update-checkout-js',
						alg_wc_cond_shipping()->plugin_url() . '/assets/js/alg-wc-cs-update-checkout' . $minify . '.js',
						array( 'jquery' ),
						alg_wc_cond_shipping()->version,
						true
					);

					wp_localize_script(
						'alg-wc-conditional-shipping-update-checkout-js',
						'alg_wc_cs_update_checkout',
						array(
							'selectors' => 'input[name="' . implode( '"], input[name="', $selectors ) . '"]',
						)
					);

				}
			}
		}
	}

endif;

return new Alg_WC_Conditional_Shipping_Hooks();
