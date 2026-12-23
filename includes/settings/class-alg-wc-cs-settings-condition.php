<?php
/**
 * WPFactory Conditional Shipping for WooCommerce - Condition Section Settings
 *
 * @version 2.1.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Conditional_Shipping\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Conditional_Shipping_Settings_Condition' ) ) :

	/**
	 * Alg_WC_Conditional_Shipping_Settings_Condition class.
	 *
	 * @version 2.1.0
	 * @since   1.0.0
	 */
	class Alg_WC_Conditional_Shipping_Settings_Condition extends Alg_WC_Conditional_Shipping_Settings_Section {

		/**
		 * Conditions.
		 *
		 * @version 1.8.0
		 * @since   1.8.0
		 *
		 * @var array
		 */
		public $conditions;

		/**
		 * Cached options.
		 *
		 * @version 1.8.0
		 * @since   1.8.0
		 *
		 * @var array
		 */
		public $cached_options;

		/**
		 * Whether the "Users" section uses the customer search.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @var bool
		 */
		public $is_user_search;

		/**
		 * Known states.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @var array
		 */
		public $known_states;

		/**
		 * Constructor.
		 *
		 * @version 1.5.0
		 * @since   1.0.0
		 *
		 * @param string $id         ID.
		 * @param string $title      Title.
		 * @param array  $conditions Conditions.
		 */
		public function __construct( $id, $title, $conditions ) {
			$this->id         = $id;
			$this->desc       = $title;
			$this->conditions = $conditions;
			parent::__construct();
		}

		/**
		 * Get settings.
		 *
		 * @version 1.9.0
		 * @since   1.0.0
		 *
		 * @todo (dev) Cache: `$this->shipping_methods`: `$method_id` and `$method_title`.
		 * @todo (dev) Restyle condition titles, e.g., add icons.
		 * @todo (dev) `alg_wc_cond_shipping_settings_...`: Find better solution?
		 */
		public function get_settings() {
			$settings = array();

			$settings = array_merge(
				$settings,
				array(
					array(
						'title' => $this->desc,
						'type'  => 'title',
						'id'    => 'alg_wc_cond_shipping_' . $this->id . '_options',
						'desc'  => $this->get_section_desc(),
					),
					array(
						'type' => 'sectionend',
						'id'   => 'alg_wc_cond_shipping_' . $this->id . '_options',
					),
				)
			);

			$shipping_methods = apply_filters(
				'alg_wc_cond_shipping_settings_shipping_methods',
				WC()->shipping()->load_shipping_methods()
			);
			foreach ( $this->conditions as $condition ) {

				$settings = array_merge(
					$settings,
					array(
						array(
							'title' => alg_wc_cond_shipping()->core->conditions[ $condition ],
							'type'  => 'title',
							'id'    => 'alg_wc_cond_shipping_' . $condition . '_options',
							'desc'  => $this->get_condition_desc( $condition ),
						),
						array(
							'title'   => alg_wc_cond_shipping()->core->conditions[ $condition ],
							'desc'    => '<strong>' . __( 'Enable condition', 'conditional-shipping-for-woocommerce' ) . '</strong>',
							'id'      => 'wpjup_wc_cond_shipping_' . $condition . '_enabled',
							'type'    => 'checkbox',
							'default' => 'no',
						),
					)
				);

				foreach ( $shipping_methods as $method ) {

						$method_id    = apply_filters(
							'alg_wc_cond_shipping_settings_method_id',
							( is_object( $method ) ? $method->id : '' ),
							$method
						);
						$method_title = apply_filters(
							'alg_wc_cond_shipping_settings_method_title',
							( is_object( $method ) ? $this->get_method_title( $method ) : '' ),
							$method
						);
						$id           = "wpjup_wc_cond_shipping_{$condition}_method[{$method_id}]";

						$settings = array_merge(
							$settings,
							$this->get_field(
								array(
									'title' => $method_title,
									'id'    => $id,
								),
								array(
									'condition' => $condition,
									'method_id' => $method_id,
								)
							)
						);

				}

				$settings = array_merge(
					$settings,
					array(
						array(
							'title'    => __( 'Additional notice', 'conditional-shipping-for-woocommerce' ),
							'desc'     => __( 'Enable', 'conditional-shipping-for-woocommerce' ),
							'desc_tip' => __( 'In addition to hiding the shipping method, you can also add extra notice on the cart and checkout pages.', 'conditional-shipping-for-woocommerce' ),
							'id'       => 'wpjup_wc_cond_shipping_' . $condition . '_notice[enabled]',
							'type'     => 'checkbox',
							'default'  => 'no',
						),
						array(
							'desc'    => sprintf(
								/* Translators: %s: Placeholder list. */
								__( 'Available placeholder(s): %s', 'conditional-shipping-for-woocommerce' ),
								'<code>%shipping_method%</code>'
							),
							'id'      => 'wpjup_wc_cond_shipping_' . $condition . '_notice[content]',
							'type'    => 'text',
							'default' => __( '%shipping_method% is not available.', 'conditional-shipping-for-woocommerce' ), // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
						),
						array(
							'type' => 'sectionend',
							'id'   => 'alg_wc_cond_shipping_' . $condition . '_options',
						),
					)
				);

			}

			return $settings;
		}

		/**
		 * Get method title.
		 *
		 * WooCommerce has two methods named "Local pickup".
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param WC_Shipping_Method $method Shipping method.
		 *
		 * @return string
		 */
		public function get_method_title( $method ) {
			$title = $method->get_method_title();
			return (
				'pickup_location' === $method->id ?
				/* Translators: %s: Shipping method title. */
				sprintf( __( '%s (block checkout pickup locations)', 'conditional-shipping-for-woocommerce' ), $title ) :
				$title
			);
		}

		/**
		 * Get condition description.
		 *
		 * @version 2.3.0
		 * @since   1.5.0
		 *
		 * @param string $condition Condition key.
		 *
		 * @return string Condition description.
		 */
		public function get_condition_desc( $condition ) {
			return $this->get_not_enabled_warning( $condition ) . $this->get_condition_examples( $condition );
		}

		/**
		 * Get a warning if the condition has values, but is not enabled.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param string $condition Condition key.
		 *
		 * @return string
		 */
		public function get_not_enabled_warning( $condition ) {
			if (
				alg_wc_cond_shipping()->core->is_condition_enabled( $condition ) ||
				! array_filter( (array) get_option( "wpjup_wc_cond_shipping_{$condition}_method", array() ) )
			) {
				return '';
			}
			return $this->get_warning( __( 'This condition is not enabled, so the values below are not used. Check "Enable condition" to use them.', 'conditional-shipping-for-woocommerce' ) );
		}

		/**
		 * Get warning.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param string $text Text (escaped).
		 *
		 * @return string
		 */
		public function get_warning( $text ) {
			return '<p><span class="dashicons dashicons-warning"></span> <strong>' . $text . '</strong></p>';
		}

		/**
		 * Get warnings for the saved date/time ranges that cannot work.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param string $value Saved value.
		 *
		 * @return string
		 */
		public function get_date_time_warnings( $value ) {
			$warnings     = '';
			$current_time = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
			$weekday      = '/^(mon|tue|wed|thu|fri|sat|sun)[a-z]*\b/i';
			foreach ( array_filter( array_map( 'trim', explode( ';', $value ) ) ) as $range ) {
				$code  = '<code>' . esc_html( $range ) . '</code>';
				$parts = array_map( 'trim', explode( '-', $range ) );
				if ( 2 !== count( $parts ) ) {
					$warnings .= $this->get_warning(
						sprintf(
							/* Translators: %1$s: Date range, %2$s: Date range example. */
							__( '%1$s is ignored: it must be two dates with one hyphen between them. Write the dates without hyphens, for example: %2$s', 'conditional-shipping-for-woocommerce' ),
							$code,
							'<code>24 December 2026 - 26 December 2026 23:59:59</code>'
						)
					);
					continue;
				}
				$start = strtotime( $parts[0], $current_time );
				$end   = strtotime( $parts[1], $current_time );
				if ( false === $start || false === $end ) {
					$warnings .= $this->get_warning(
						sprintf(
							/* Translators: %s: Date range. */
							__( '%s has a date that cannot be read.', 'conditional-shipping-for-woocommerce' ),
							$code
						)
					);
				} elseif (
					preg_match( $weekday, $parts[0], $from ) &&
					preg_match( $weekday, $parts[1], $to ) &&
					strtolower( $from[1] ) !== strtolower( $to[1] )
				) {
					$warnings .= $this->get_warning(
						sprintf(
							/* Translators: %1$s: Date range, %2$s: Date range example. */
							__( '%1$s works only on the first day, because a weekday always means the next one. Write each day as its own range, for example: %2$s', 'conditional-shipping-for-woocommerce' ),
							$code,
							'<code>Saturday 00:00:00-Saturday 23:59:59;Sunday 00:00:00-Sunday 23:59:59</code>'
						)
					);
				} elseif ( $start > $end ) {
					$warnings .= $this->get_warning(
						sprintf(
							/* Translators: %s: Date range. */
							__( '%s never matches: the first date is later than the second one. Split it into two ranges.', 'conditional-shipping-for-woocommerce' ),
							$code
						)
					);
				}
			}
			return $warnings;
		}

		/**
		 * Get condition examples.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param string $condition Condition key.
		 *
		 * @return string
		 */
		public function get_condition_examples( $condition ) {
			switch ( $condition ) {

				case 'date_time_incl':
					$examples     = array(
						sprintf(
							/* Translators: %s: Date example. */
							__( 'Enable shipping method only before 3:00 PM each day: %s', 'conditional-shipping-for-woocommerce' ),
							'<code>00:00:00-14:59:59</code>'
						),
						sprintf(
							/* Translators: %s: Date example. */
							__( 'Enable shipping method only before 3:00 PM each day, or before 5:00 PM on Mondays: %s', 'conditional-shipping-for-woocommerce' ),
							'<code>00:00:00-14:59:59;Monday 00:00:00-Monday 16:59:59</code>'
						),
						sprintf(
							/* Translators: %s: Date example. */
							__( 'Enable shipping method for the summer months only: %s', 'conditional-shipping-for-woocommerce' ),
							'<code>first day of June - last day of August 23:59:59</code>'
						),
						sprintf(
							/* Translators: %s: Date example. */
							__( 'Enable shipping method for the February only: %s', 'conditional-shipping-for-woocommerce' ),
							'<code>first day of February - last day of February 23:59:59</code>'
						),
					);
					$example_icon = '<span class="dashicons dashicons-lightbulb"></span> ';
					$examples     = '<p>' . $example_icon . implode( '</p><p>' . $example_icon, $examples ) . '</p>';
					return '<h4>' . __( 'Examples', 'conditional-shipping-for-woocommerce' ) . '</h4>' . $examples;

				case 'date_time_excl':
					$examples     = array(
						sprintf(
							/* Translators: %s: Date example. */
							__( 'Disable shipping method each day after 4:00 PM: %s', 'conditional-shipping-for-woocommerce' ),
							'<code>16:00:00-23:59:59</code>'
						),
						sprintf(
							/* Translators: %s: Date example. */
							__( 'Disable shipping method each day after 4:00 PM, and for the whole day on weekends: %s', 'conditional-shipping-for-woocommerce' ),
							'<code>16:00:00-23:59:59;Saturday 00:00:00-Saturday 23:59:59;Sunday 00:00:00-Sunday 23:59:59</code>'
						),
						sprintf(
							/* Translators: %s: Date example. */
							__( 'Disable shipping method for the summer months: %s', 'conditional-shipping-for-woocommerce' ),
							'<code>first day of June - last day of August 23:59:59</code>'
						),
						sprintf(
							/* Translators: %s: Date example. */
							__( 'Disable shipping method for the February: %s', 'conditional-shipping-for-woocommerce' ),
							'<code>first day of February - last day of February 23:59:59</code>'
						),
					);
					$example_icon = '<span class="dashicons dashicons-lightbulb"></span> ';
					$examples     = '<p>' . $example_icon . implode( '</p><p>' . $example_icon, $examples ) . '</p>';
					return '<h4>' . __( 'Examples', 'conditional-shipping-for-woocommerce' ) . '</h4>' . $examples;

			}
			return '';
		}

		/**
		 * Get section description.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @todo (desc) Add "Update the cart after you change the settings" note to all sections?
		 * @todo (desc) `date_time`: More examples?
		 * @todo (desc) `date_time`: More notes, e.g., __( 'Dates in ranges are inclusive', 'conditional-shipping-for-woocommerce' )?
		 */
		public function get_section_desc() {
			switch ( $this->id ) {

				case 'order_amount':
					return '<span class="dashicons dashicons-info"></span> ' .
						__( 'The order amount is counted after coupons and without taxes and shipping costs.', 'conditional-shipping-for-woocommerce' );

				case 'city':
					return '<span class="dashicons dashicons-info"></span> ' .
						__( 'Until the customer enters a city, the city of your store address is used.', 'conditional-shipping-for-woocommerce' );

				case 'cart_weight':
					return '<span class="dashicons dashicons-info"></span> ' .
						sprintf(
							/* Translators: %s: Weight unit. */
							__( 'Weight of all products in the cart, in %s. Products without a weight count as zero.', 'conditional-shipping-for-woocommerce' ),
							'<code>' . esc_html( get_option( 'woocommerce_weight_unit' ) ) . '</code>'
						);

				case 'cart_quantity':
					return '<span class="dashicons dashicons-info"></span> ' .
						__( 'Number of all items in the cart: two pieces of one product count as two.', 'conditional-shipping-for-woocommerce' );

				case 'country':
				case 'state':
				case 'postcode':
					return '<span class="dashicons dashicons-info"></span> ' .
						__( 'The shipping address is checked. Until the customer enters it, the "Require" conditions hide the shipping method.', 'conditional-shipping-for-woocommerce' );

				case 'coupon':
					return '<span class="dashicons dashicons-info"></span> ' .
						__( 'Coupons applied to the cart are checked.', 'conditional-shipping-for-woocommerce' );

				case 'user_membership':
					return '<span class="dashicons dashicons-info"></span> ' .
					sprintf(
						/* Translators: %s: URL. */
						__( 'This section requires <a target="_blank" href="%s">WooCommerce Memberships</a> plugin.', 'conditional-shipping-for-woocommerce' ),
						'https://woocommerce.com/products/woocommerce-memberships/'
					);

				case 'date_time':
					$notes     = array(
						sprintf(
							/* Translators: %1$s: Format, %2$s: Hyphen symbol. */
							__( 'Options must be set as date range(s) in %1$s format, i.e., dates must be separated with the hyphen %2$s symbol.', 'conditional-shipping-for-woocommerce' ),
							'<code>from-to</code>',
							'<code>-</code>'
						),
						sprintf(
							/* Translators: %1$s: Semicolon symbol, %2$s: Format. */
							__( 'You can add multiple date ranges separated by the semicolon %1$s symbol, i.e., %2$s. Algorithm stops on first matching date range.', 'conditional-shipping-for-woocommerce' ),
							'<code>;</code>',
							'<code>from1-to1;from2-to2;...</code>'
						),
						sprintf(
							/* Translators: %s: Function page link. */
							__( 'Dates can be set in any format parsed by the PHP %s function, except the formats with hyphens.', 'conditional-shipping-for-woocommerce' ),
							'<a target="_blank" href="https://www.php.net/manual/en/function.strtotime.php">' .
								'<code>strtotime()</code>' .
							'</a>'
						),
						sprintf(
							/* Translators: %1$s: From, %2$s: To, %3$s: Date example, %4$s: Date example. */
							__( '%1$s date must always be smaller than %2$s date. E.g., %3$s is <strong>not correct</strong>; you need to use %4$s instead.', 'conditional-shipping-for-woocommerce' ),
							'<code>from</code>',
							'<code>to</code>',
							'<code>22:00:00-09:59:59</code>',
							'<code>22:00:00-23:59:59;00:00:00-09:59:59</code>'
						),
						sprintf(
							/* Translators: %s: Date and time. */
							__( 'Current date: %s', 'conditional-shipping-for-woocommerce' ),
							'<code>' . date( 'Y-m-d H:i:s', current_time( 'timestamp' ) ) . '</code>' // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date, WordPress.DateTime.CurrentTimeTimestamp.Requested
						),
					);
					$note_icon = '<span class="dashicons dashicons-info"></span> ';
					$notes     = '<p>' . $note_icon . implode( '</p><p>' . $note_icon, $notes ) . '</p>';
					return $notes;

			}
			return (string) apply_filters( 'alg_wc_cond_shipping_settings_section_desc', '', $this->id );
		}

		/**
		 * Get number field.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param string $step Step.
		 *
		 * @return array
		 */
		public function get_number_field( $step = '0.000001' ) {
			return array(
				'desc_tip'          => __( 'Ignored if set to zero.', 'conditional-shipping-for-woocommerce' ),
				'type'              => 'number',
				'default'           => 0,
				'custom_attributes' => array(
					'min'  => '0',
					'step' => $step,
				),
			);
		}

		/**
		 * Get list field.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param string $desc_tip Description.
		 * @param string $desc     Text below the field.
		 *
		 * @return array
		 */
		public function get_list_field( $desc_tip, $desc = '' ) {
			return array(
				'desc_tip' => $desc_tip,
				'desc'     => $desc,
				'type'     => 'textarea',
				'css'      => 'height:200px;',
				'default'  => '',
			);
		}

		/**
		 * Get saved value.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param array $data Data.
		 *
		 * @return string
		 */
		public function get_saved_text( $data ) {
			if ( empty( $data['condition'] ) ) {
				return '';
			}
			$values = (array) get_option( "wpjup_wc_cond_shipping_{$data['condition']}_method", array() );
			$value  = ( $values[ $data['method_id'] ] ?? '' );
			return ( is_string( $value ) ? $value : '' );
		}

		/**
		 * Get warnings for the saved states that WooCommerce does not know.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param string $value Saved value.
		 *
		 * @return string
		 */
		public function get_state_warnings( $value ) {
			$unknown = array();
			foreach ( alg_wc_cond_shipping()->core->get_lines( $value ) as $line ) {
				if ( ! isset( $this->get_known_states()[ wc_strtolower( $line ) ] ) ) {
					$unknown[] = '<code>' . esc_html( $line ) . '</code>';
				}
			}
			return (
				$unknown ?
				$this->get_warning(
					sprintf(
						/* Translators: %s: List of states. */
						__( 'Not in the WooCommerce list of states: %s. Check the spelling, or use the country code and the state code.', 'conditional-shipping-for-woocommerce' ),
						implode( ', ', $unknown )
					)
				) :
				''
			);
		}

		/**
		 * Get known states: names and codes.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @return array
		 */
		public function get_known_states() {
			if ( ! isset( $this->known_states ) ) {
				$this->known_states = array();
				foreach ( WC()->countries->get_states() as $country => $states ) {
					foreach ( (array) $states as $code => $name ) {
						$this->known_states[ wc_strtolower( $country . ':' . $code ) ] = true;
						$this->known_states[ wc_strtolower( html_entity_decode( $name, ENT_QUOTES, 'UTF-8' ) ) ] = true;
					}
				}
			}
			return $this->known_states;
		}

		/**
		 * Get warnings for the saved postcode ranges with a hyphen.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param string $value Saved value.
		 *
		 * @return string
		 */
		public function get_postcode_warnings( $value ) {
			$ranges = preg_grep( '/^(\d{4}\s*-\s*\d{4}|\d{5}\s*-\s*\d{5})$/', alg_wc_cond_shipping()->core->get_lines( $value ) );
			return (
				$ranges ?
				$this->get_warning(
					sprintf(
						/* Translators: %1$s: Postcode range, %2$s: Postcode range example. */
						__( '%1$s is not read as a range. Write ranges with three dots, for example: %2$s', 'conditional-shipping-for-woocommerce' ),
						'<code>' . esc_html( reset( $ranges ) ) . '</code>',
						'<code>90210...90250</code>'
					)
				) :
				''
			);
		}

		/**
		 * Get field.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @param array $field Field.
		 * @param array $data  Data.
		 *
		 * @todo (dev) `date_time`: Desc: Apply `strtotime()` to the current value (i.e., so user could see the parsed time right away).
		 */
		public function get_field( $field, $data = array() ) {
			switch ( $this->id ) {

				case 'order_amount':
					$return = array(
						'desc_tip' => __( 'Ignored if set to zero.', 'conditional-shipping-for-woocommerce' ),
						'type'     => 'number',
						'default'  => 0,
					);
					if ( empty( $field['custom_attributes'] ) ) {
						$return['custom_attributes'] = array(
							'min'  => '0',
							'step' => '0.000001',
						);
					}
					break;

				case 'city':
					$return = array(
						'desc_tip' => __( 'Enter cities, one per line.', 'conditional-shipping-for-woocommerce' ),
						'type'     => 'textarea',
						'css'      => 'height:200px;',
						'default'  => '',
					);
					break;

				case 'date_time':
					$return = array(
						'type'    => 'text',
						'css'     => 'width:100%;',
						'default' => '',
						'desc'    => $this->get_date_time_warnings( $this->get_saved_text( $data ) ),
					);
					break;

				case 'user_id':
					$return = array(
						'type'    => 'multiselect',
						'class'   => 'chosen_select',
						'options' => $this->get_field_options(),
						'default' => array(),
					);
					if ( $this->is_user_search() ) {
						$return['class']             = 'wc-customer-search';
						$return['options']           = $this->get_saved_users( $data );
						$return['custom_attributes'] = array(
							'data-placeholder' => esc_attr__( 'Search for a customer&hellip;', 'conditional-shipping-for-woocommerce' ),
							'data-allow_clear' => 'true',
						);
					}
					break;

				case 'product':
					$return = array(
						'desc'              => $this->get_deleted_products_warning( $data ),
						'type'              => 'multiselect',
						'class'             => 'wc-product-search',
						'options'           => $this->get_field_options( $data ),
						'default'           => array(),
						'custom_attributes' => array(
							'data-placeholder' => esc_attr__( 'Search for a product&hellip;', 'conditional-shipping-for-woocommerce' ),
							'data-allow_clear' => 'true',
							'data-action'      => (
								alg_wc_cond_shipping()->core->do_add_variations ?
								'woocommerce_json_search_products_and_variations' :
								'woocommerce_json_search_products'
							),
						),
					);
					break;

				case 'cart_weight':
					$return = $this->get_number_field();
					break;

				case 'cart_quantity':
					$return = $this->get_number_field( 'any' );
					break;

				case 'state':
					$return = $this->get_list_field(
						__( 'Enter states, one per line: the name, for example "California", or the country code and the state code, for example "US:CA".', 'conditional-shipping-for-woocommerce' ),
						$this->get_state_warnings( $this->get_saved_text( $data ) )
					);
					break;

				case 'postcode':
					$return = $this->get_list_field(
						__( 'Enter postcodes, one per line. Wildcards, for example "902*", and ranges, for example "90210...90250", are supported.', 'conditional-shipping-for-woocommerce' ),
						$this->get_postcode_warnings( $this->get_saved_text( $data ) )
					);
					break;

				case 'coupon':
					$return = $this->get_list_field(
						__( 'Enter coupon codes, one per line. "*" stands for any text: "SHIP*" for all codes that start with "SHIP", or only "*" for any coupon.', 'conditional-shipping-for-woocommerce' )
					);
					break;

				default:
					$return = apply_filters( 'alg_wc_cond_shipping_settings_field', array(), $this, $data );
					if ( empty( $return ) ) {
						$return = array(
							'type'    => 'multiselect',
							'class'   => 'chosen_select',
							'options' => $this->get_field_options(),
							'default' => array(),
						);
					}

			}
			return array( array_merge( $field, $return ) );
		}

		/**
		 * Get a warning if all products in the list were deleted.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param array $data Data.
		 *
		 * @return string
		 */
		public function get_deleted_products_warning( $data ) {
			$values = (array) get_option( "wpjup_wc_cond_shipping_{$data['condition']}_method", array() );
			$value  = array_filter( (array) ( $values[ $data['method_id'] ] ?? array() ) );
			if ( empty( $value ) || array_filter( array_map( 'wc_get_product', $value ) ) ) {
				return '';
			}
			return $this->get_warning(
				'product_incl' === $data['condition'] ?
				__( 'All products in this list were deleted, so nobody can use this shipping method.', 'conditional-shipping-for-woocommerce' ) :
				__( 'All products in this list were deleted, so this value does nothing.', 'conditional-shipping-for-woocommerce' )
			);
		}

		/**
		 * Use the customer search instead of the full list of users (stores with many users).
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @return bool
		 */
		public function is_user_search() {
			if ( ! isset( $this->is_user_search ) ) {
				$max_users            = 500;
				$this->is_user_search = ( count( get_users( array( 'number' => $max_users + 1, 'fields' => 'ID' ) ) ) > $max_users ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
			}
			return $this->is_user_search;
		}

		/**
		 * Get saved users.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param array $data Data.
		 *
		 * @return array
		 */
		public function get_saved_users( $data ) {
			$return = array();
			$values = (array) get_option( "wpjup_wc_cond_shipping_{$data['condition']}_method", array() );
			foreach ( array_filter( (array) ( $values[ $data['method_id'] ] ?? array() ) ) as $user_id ) {
				$user               = get_userdata( $user_id );
				$return[ $user_id ] = ( $user ? str_replace( array( '<', '>' ), '', $user->display_name ) : '' ) . ' [ID:' . $user_id . ']';
			}
			return $return;
		}

		/**
		 * Get field options.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @param array $data Data.
		 *
		 * @todo (dev) `user_id`, etc.: AJAX?
		 * @todo (dev) `product`: `get_option( "wpjup_wc_cond_shipping_{$data['condition']}_method", array() )`: Better solution?
		 */
		public function get_field_options( $data = array() ) {

			if ( isset( $this->cached_options ) ) {
				return $this->cached_options;
			}

			switch ( $this->id ) {

				case 'user_role':
					global $wp_roles;
					$all_roles = array_merge(
						array(
							'guest' => array(
								'name'         => __( 'Guest', 'conditional-shipping-for-woocommerce' ),
								'capabilities' => array(),
							),
						),
						apply_filters(
							'editable_roles', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
							( isset( $wp_roles ) && is_object( $wp_roles ) ?
							$wp_roles->roles : array() )
						)
					);
					$return    = wp_list_pluck( $all_roles, 'name' );
					break;

				case 'user_id':
					if ( $this->is_user_search() ) {
						return array();
					}
					$users = array();
					foreach ( get_users( 'orderby=display_name' ) as $user ) {
						$users[ $user->ID ] = $user->display_name . ' [ID:' . $user->ID . ']';
					}
					$return = $users;
					break;

				case 'user_membership':
					$membership_plans = array();
					$block_size       = 1024;
					$offset           = 0;
					while ( true ) {
						$args = array(
							'post_type'      => 'wc_membership_plan',
							'post_status'    => 'any',
							'posts_per_page' => $block_size,
							'offset'         => $offset,
							'orderby'        => 'title',
							'order'          => 'ASC',
							'fields'         => 'ids',
						);
						$loop = new WP_Query( $args );
						if ( ! $loop->have_posts() ) {
							break;
						}
						foreach ( $loop->posts as $post_id ) {
							$membership_plans[ $post_id ] = get_the_title( $post_id );
						}
						$offset += $block_size;
					}
					$return = $membership_plans;
					break;

				case 'payment_gateways':
					$payment_gateways    = array();
					$wc_payment_gateways = WC()->payment_gateways->payment_gateways;
					if ( ! empty( $wc_payment_gateways ) ) {
						foreach ( $wc_payment_gateways as $payment_gateway ) {
							$payment_gateways[ $payment_gateway->id ] = $payment_gateway->method_title;
						}
					}
					$return = $payment_gateways;
					break;

				case 'product':
					$return = array();
					if (
						! empty( $data['condition'] ) &&
						! empty( $data['method_id'] )
					) {
						$values = get_option( "wpjup_wc_cond_shipping_{$data['condition']}_method", array() );
						if (
							$values &&
							! empty( $values[ $data['method_id'] ] ) &&
							is_array( $values[ $data['method_id'] ] )
						) {
							foreach ( $values[ $data['method_id'] ] as $product_id ) {
								$product               = wc_get_product( $product_id );
								$return[ $product_id ] = (
									$product ?
									wp_strip_all_tags( $product->get_formatted_name() ) :
									sprintf(
										/* Translators: %d: Product ID. */
										__( 'Product #%d', 'conditional-shipping-for-woocommerce' ),
										$product_id
									)
								);
							}
						}
					}
					break;

				case 'product_cat':
				case 'product_tag':
					$args = array(
						'taxonomy'   => $this->id,
						'orderby'    => 'name',
						'hide_empty' => false,
					);
					global $wp_version;
					if ( version_compare( $wp_version, '4.5.0', '>=' ) ) {
						$_terms = get_terms( $args );
					} else {
						$_taxonomy = $args['taxonomy'];
						unset( $args['taxonomy'] );
						$_terms = get_terms( $_taxonomy, $args ); // phpcs:ignore WordPress.WP.DeprecatedParameters.Get_termsParam2Found
					}
					$_terms_options = array();
					if ( ! empty( $_terms ) && ! is_wp_error( $_terms ) ) {
						foreach ( $_terms as $_term ) {
							$_terms_options[ $_term->term_id ] = $_term->name;
						}
					}
					$return = $_terms_options;
					break;

				case 'product_shipping_class':
					$wc_shipping              = WC_Shipping::instance();
					$shipping_classes_terms   = $wc_shipping->get_shipping_classes();
					$shipping_classes_options = array( 0 => __( 'No shipping class', 'conditional-shipping-for-woocommerce' ) );
					foreach ( $shipping_classes_terms as $shipping_classes_term ) {
						$shipping_classes_options[ $shipping_classes_term->term_id ] = $shipping_classes_term->name;
					}
					$return = $shipping_classes_options;
					break;

				case 'country':
					$return = array_map(
						function ( $name ) {
							return html_entity_decode( $name, ENT_QUOTES, 'UTF-8' );
						},
						WC()->countries->get_countries()
					);
					break;

				default:
					$return = array();

			}
			if ( empty( $data ) ) {
				$this->cached_options = $return;
			}
			return $return;
		}
	}

endif;
