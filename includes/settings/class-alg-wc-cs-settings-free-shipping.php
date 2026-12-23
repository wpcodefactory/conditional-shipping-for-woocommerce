<?php
/**
 * WPFactory Conditional Shipping for WooCommerce - Free Shipping Section Settings
 *
 * @version 2.3.0
 * @since   2.3.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Conditional_Shipping\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Conditional_Shipping_Settings_Free_Shipping' ) ) :

	/**
	 * Alg_WC_Conditional_Shipping_Settings_Free_Shipping class.
	 *
	 * @version 2.3.0
	 * @since   2.3.0
	 */
	class Alg_WC_Conditional_Shipping_Settings_Free_Shipping extends Alg_WC_Conditional_Shipping_Settings_Section {

		/**
		 * Constructor.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 */
		public function __construct() {
			$this->id   = 'free_shipping';
			$this->desc = __( 'Free Shipping', 'conditional-shipping-for-woocommerce' );
			parent::__construct();
		}

		/**
		 * Get shipping methods.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @return array
		 */
		public function get_shipping_methods() {
			$return = array();
			foreach ( apply_filters( 'alg_wc_cond_shipping_settings_shipping_methods', WC()->shipping()->load_shipping_methods() ) as $method ) {
				$id            = apply_filters( 'alg_wc_cond_shipping_settings_method_id', ( is_object( $method ) ? $method->id : '' ), $method );
				$return[ $id ] = apply_filters( 'alg_wc_cond_shipping_settings_method_title', ( is_object( $method ) ? $method->get_method_title() : '' ), $method );
			}
			return array_diff_key( $return, array_flip( array( 'free_shipping', 'local_pickup', 'pickup_location' ) ) );
		}

		/**
		 * Get settings.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 */
		public function get_settings() {
			return array(
				array(
					'title' => __( 'Free Shipping', 'conditional-shipping-for-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_cond_shipping_free_shipping_options',
				),
				array(
					'title'    => __( 'Hide other methods', 'conditional-shipping-for-woocommerce' ),
					'desc'     => __( 'Enable', 'conditional-shipping-for-woocommerce' ),
					'desc_tip' => __( 'Hides the other shipping methods when free shipping is available for the customer.', 'conditional-shipping-for-woocommerce' ),
					'id'       => 'wpjup_wc_cond_shipping_free_only',
					'type'     => 'checkbox',
					'default'  => 'no',
				),
				array(
					'title'    => __( 'Keep local pickup', 'conditional-shipping-for-woocommerce' ),
					'desc'     => __( 'Enable', 'conditional-shipping-for-woocommerce' ),
					'desc_tip' => __( 'Local pickup stays available next to free shipping.', 'conditional-shipping-for-woocommerce' ),
					'id'       => 'wpjup_wc_cond_shipping_free_only_keep_pickup',
					'type'     => 'checkbox',
					'default'  => 'yes',
				),
				array(
					'title'    => __( 'Keep these methods', 'conditional-shipping-for-woocommerce' ),
					'desc_tip' => __( 'These shipping methods stay available next to free shipping, for example, express delivery.', 'conditional-shipping-for-woocommerce' ),
					'id'       => 'wpjup_wc_cond_shipping_free_only_keep_methods',
					'type'     => 'multiselect',
					'class'    => 'chosen_select',
					'options'  => $this->get_shipping_methods(),
					'default'  => array(),
				),
				array(
					'title'    => __( 'Methods with zero price', 'conditional-shipping-for-woocommerce' ),
					'desc'     => __( 'Enable', 'conditional-shipping-for-woocommerce' ),
					'desc_tip' => __( 'Methods with a price of zero, for example, a flat rate of 0, count as free shipping too. Local pickup never does.', 'conditional-shipping-for-woocommerce' ),
					'id'       => 'wpjup_wc_cond_shipping_free_only_zero_cost',
					'type'     => 'checkbox',
					'default'  => 'no',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_cond_shipping_free_shipping_options',
				),
			);
		}
	}

endif;

return new Alg_WC_Conditional_Shipping_Settings_Free_Shipping();
