<?php
/**
 * WPFactory Conditional Shipping for WooCommerce - Settings
 *
 * @version 2.1.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Conditional_Shipping\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Conditional_Shipping_Settings' ) ) :

	/**
	 * Alg_WC_Conditional_Shipping_Settings class.
	 *
	 * @version 2.1.0
	 * @since   1.0.0
	 */
	class Alg_WC_Conditional_Shipping_Settings extends WC_Settings_Page {

		/**
		 * Constructor.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @todo (dev) `width:100%;`?
		 */
		public function __construct() {
			$this->id    = 'alg_wc_cond_shipping';
			$this->label = __( 'Conditional Shipping', 'conditional-shipping-for-woocommerce' );

			parent::__construct();

			// Sections.
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-cs-settings-section.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-cs-settings-general.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-cs-settings-condition.php';
			foreach ( alg_wc_cond_shipping()->core->get_condition_sections() as $section_id => $section ) {
				$section = new Alg_WC_Conditional_Shipping_Settings_Condition( $section_id, $section['title'], array_keys( $section['conditions'] ) );
			}
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-cs-settings-free-shipping.php';
			do_action( 'alg_wc_cond_shipping_settings_sections_loaded' );
		}

		/**
		 * Get settings.
		 *
		 * @version 1.1.0
		 * @since   1.0.0
		 */
		public function get_settings() {
			global $current_section;
			return array_merge(
				apply_filters( 'woocommerce_get_settings_' . $this->id . '_' . $current_section, array() ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
				array(
					array(
						'title' => __( 'Reset Settings', 'conditional-shipping-for-woocommerce' ),
						'type'  => 'title',
						'id'    => $this->id . '_' . $current_section . '_reset_options',
					),
					array(
						'title'    => __( 'Reset section settings', 'conditional-shipping-for-woocommerce' ),
						'desc'     => '<strong>' . __( 'Reset', 'conditional-shipping-for-woocommerce' ) . '</strong>',
						'desc_tip' => __( 'Check the box and save changes to reset.', 'conditional-shipping-for-woocommerce' ),
						'id'       => $this->id . '_' . $current_section . '_reset',
						'default'  => 'no',
						'type'     => 'checkbox',
					),
					array(
						'type' => 'sectionend',
						'id'   => $this->id . '_' . $current_section . '_reset_options',
					),
				)
			);
		}

		/**
		 * Maybe reset settings.
		 *
		 * @version 1.1.0
		 * @since   1.0.0
		 */
		public function maybe_reset_settings() {
			global $current_section;
			if ( 'yes' === get_option( $this->id . '_' . $current_section . '_reset', 'no' ) ) {
				foreach ( $this->get_settings() as $value ) {
					if ( isset( $value['id'] ) ) {
						$id = explode( '[', $value['id'] );
						delete_option( $id[0] );
					}
				}
				add_action( 'admin_notices', array( $this, 'admin_notice_settings_reset' ) );
			}
		}

		/**
		 * Admin notice settings reset.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 */
		public function admin_notice_settings_reset() {
			echo '<div class="notice notice-warning is-dismissible"><p><strong>' .
				esc_html__( 'Your settings have been reset.', 'conditional-shipping-for-woocommerce' ) .
			'</strong></p></div>';
		}

		/**
		 * Save settings.
		 *
		 * @version 2.3.0
		 * @since   1.0.0
		 */
		public function save() {
			parent::save();
			$this->maybe_reset_settings();

			// Apply the new settings to the carts that are already open.
			WC_Cache_Helper::get_transient_version( 'shipping', true );
		}
	}

endif;

return new Alg_WC_Conditional_Shipping_Settings();
