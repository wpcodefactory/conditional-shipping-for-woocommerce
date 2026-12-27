<?php
/**
 * WPFactory Conditional Shipping for WooCommerce - Settings
 *
 * @version 2.3.2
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
	 * @version 2.3.2
	 * @since   1.0.0
	 */
	class Alg_WC_Conditional_Shipping_Settings extends WC_Settings_Page {

		/**
		 * Is the bar at the top of the page printed.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @var bool
		 */
		protected $is_header_printed = false;

		/**
		 * Constructor.
		 *
		 * @version 2.3.2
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

			// Page.
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_style' ) );
			add_action( 'all_admin_notices', array( $this, 'output_header' ), 1 );
			add_action( 'woocommerce_admin_field_alg_wc_cs_card_start', array( $this, 'output_card_start' ) );
			add_action( 'woocommerce_admin_field_alg_wc_cs_card_end', array( $this, 'output_card_end' ) );

			// Save.
			add_filter( 'woocommerce_admin_settings_sanitize_option', array( $this, 'keep_zero_in_multiselect' ), 10, 3 );
		}

		/**
		 * Keep the "0" choice of a multiselect field, i.e., "No shipping class". WooCommerce removes it when it saves the settings.
		 *
		 * @version 2.3.2
		 * @since   2.3.2
		 *
		 * @param mixed $value     Value.
		 * @param array $option    Option.
		 * @param mixed $raw_value Posted value.
		 *
		 * @return mixed
		 */
		public function keep_zero_in_multiselect( $value, $option, $raw_value ) {
			if (
				isset( $option['type'], $option['id'], $option['options'][0] ) &&
				'multiselect' === $option['type'] &&
				0 === strpos( $option['id'], 'wpjup_wc_cond_shipping_' ) &&
				is_array( $raw_value ) &&
				in_array( '0', $raw_value, true )
			) {
				$value = array_merge( array( '0' ), array_values( (array) $value ) );
			}
			return $value;
		}

		/**
		 * Is it the plugin's settings page.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @return bool
		 */
		public function is_settings_page() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended
			return (
				isset( $_GET['page'], $_GET['tab'] ) &&
				'wc-settings' === sanitize_text_field( wp_unslash( $_GET['page'] ) ) &&
				$this->id === sanitize_text_field( wp_unslash( $_GET['tab'] ) )
			);
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
		}

		/**
		 * Enqueue the style of the plugin's settings page.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 */
		public function enqueue_style() {
			if ( ! $this->is_settings_page() ) {
				return;
			}
			$file = 'assets/css/alg-wc-cs-admin.css';
			wp_enqueue_style(
				'alg-wc-cs-admin',
				plugins_url( $file, ALG_WC_CONDITIONAL_SHIPPING_FILE ),
				array(),
				alg_wc_cond_shipping()->version . '.' . filemtime( plugin_dir_path( ALG_WC_CONDITIONAL_SHIPPING_FILE ) . $file ) // Caches must not serve an older file.
			);
		}

		/**
		 * Remove the title that the WPFactory menu library prints on this page: the bar has the logo and the name.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 */
		public function remove_library_title() {
			global $wp_filter;
			if ( empty( $wp_filter['all_admin_notices'] ) ) {
				return;
			}
			foreach ( $wp_filter['all_admin_notices']->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					if (
						is_array( $callback['function'] ) &&
						is_a( $callback['function'][0], '\WPFactory\WPFactory_Admin_Menu\WC_Settings_Menu_Item_Swapper' ) &&
						'add_page_title' === $callback['function'][1]
					) {
						remove_action( 'all_admin_notices', $callback['function'], $priority );
					}
				}
			}
		}

		/**
		 * Output the bar at the top of the page: logo, name, version, links and tabs.
		 *
		 * The `wpfam-woocommerce-layout__header` class is needed by the script of the WPFactory menu library.
		 *
		 * @version 2.3.2
		 * @since   2.3.0
		 */
		public function output_header() {
			global $current_section;
			if ( ! $this->is_settings_page() ) {
				return;
			}
			$this->remove_library_title();
			$this->is_header_printed = true;

			$sections = $this->get_sections();
			$has_tabs = ( count( $sections ) > 1 );
			$groups   = $this->get_section_groups( $sections );
			$current  = array();
			foreach ( $groups as $group ) {
				if ( isset( $group['sections'][ (string) $current_section ] ) ) {
					$current = $group;
				}
			}
			?>
			<div class="wpfam-woocommerce-layout__header alg-wc-cs-header<?php echo ( $has_tabs ? ' has-tabs' : '' ); ?>">
				<div class="alg-wc-cs-header__top">
					<img src="<?php echo esc_url( plugins_url( 'assets/images/icon.svg', ALG_WC_CONDITIONAL_SHIPPING_FILE ) ); ?>" alt="" width="40" height="40">
					<div class="alg-wc-cs-header__name">
						<h1><?php esc_html_e( 'Conditional Shipping for WooCommerce: Restrict Shipping Options by Anything', 'conditional-shipping-for-woocommerce' ); ?></h1>
						<span>
							<?php
							/* Translators: %s: Version number. */
							echo esc_html( sprintf( __( 'Version %s', 'conditional-shipping-for-woocommerce' ), alg_wc_cond_shipping()->version ) );
							?>
						</span>
					</div>
					<div class="alg-wc-cs-header__links">
						<a href="https://wpfactory.com/docs/conditional-shipping/" target="_blank"><?php esc_html_e( 'Documentation', 'conditional-shipping-for-woocommerce' ); ?></a>
						<a href="https://wpfactory.com/contact-us/" target="_blank"><?php esc_html_e( 'Support', 'conditional-shipping-for-woocommerce' ); ?></a>
					</div>
				</div>
				<?php if ( $has_tabs ) : ?>
					<nav class="alg-wc-cs-header__tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'conditional-shipping-for-woocommerce' ); ?>">
						<?php foreach ( $groups as $group ) : ?>
							<a href="<?php echo esc_url( $this->get_section_url( key( $group['sections'] ) ) ); ?>"<?php echo ( $group === $current ? ' class="current" aria-current="' . ( count( $group['sections'] ) > 1 ? 'true' : 'page' ) . '"' : '' ); ?>><?php echo esc_html( $group['title'] ); ?></a>
						<?php endforeach; ?>
					</nav>
					<?php if ( $current && count( $current['sections'] ) > 1 ) : ?>
						<nav class="alg-wc-cs-header__subtabs" aria-label="<?php echo esc_attr( $current['title'] ); ?>">
							<?php foreach ( $current['sections'] as $id => $label ) : ?>
								<a href="<?php echo esc_url( $this->get_section_url( $id ) ); ?>"<?php echo ( (string) $current_section === (string) $id ? ' class="current" aria-current="page"' : '' ); ?>><?php echo esc_html( $label ); ?></a>
							<?php endforeach; ?>
						</nav>
					<?php endif; ?>
					<?php
					// Phones: each row of tabs starts at the open tab. Needs WordPress 5.7.
					if ( function_exists( 'wp_print_inline_script_tag' ) ) {
						wp_print_inline_script_tag( "document.querySelectorAll( '.alg-wc-cs-header nav' ).forEach( function ( tabs ) { var tab = tabs.querySelector( '.current' ); if ( tab && tabs.scrollWidth > tabs.clientWidth ) { tab.scrollIntoView( { block: 'nearest', inline: 'center' } ); } } );" );
					}
					?>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Get URL of a settings section.
		 *
		 * @version 2.3.1
		 * @since   2.3.1
		 *
		 * @param string $id Section ID.
		 *
		 * @return string
		 */
		public function get_section_url( $id ) {
			return admin_url( 'admin.php?page=wc-settings&tab=' . $this->id . '&section=' . sanitize_title( $id ) );
		}

		/**
		 * Get section groups: the tabs in the bar at the top.
		 *
		 * A section that is not in a group gets its own tab. The order of the sections is not changed inside a group.
		 *
		 * @version 2.3.1
		 * @since   2.3.1
		 *
		 * @param array $sections Sections.
		 *
		 * @return array
		 */
		public function get_section_groups( $sections ) {
			$titles = array(
				'cart'     => __( 'Cart', 'conditional-shipping-for-woocommerce' ),
				'location' => __( 'Location', 'conditional-shipping-for-woocommerce' ),
				'customer' => __( 'Customer', 'conditional-shipping-for-woocommerce' ),
				'product'  => __( 'Product', 'conditional-shipping-for-woocommerce' ),
			);

			$section_groups = apply_filters(
				'alg_wc_cond_shipping_section_groups',
				array(
					'order_amount'           => 'cart',
					'cart_weight'            => 'cart',
					'cart_quantity'          => 'cart',
					'coupon'                 => 'cart',
					'city'                   => 'location',
					'country'                => 'location',
					'state'                  => 'location',
					'postcode'               => 'location',
					'user_role'              => 'customer',
					'user_id'                => 'customer',
					'user_membership'        => 'customer',
					'product'                => 'product',
					'product_cat'            => 'product',
					'product_tag'            => 'product',
					'product_shipping_class' => 'product',
				)
			);

			$groups = array();
			foreach ( $sections as $id => $label ) {
				$group = ( isset( $section_groups[ $id ], $titles[ $section_groups[ $id ] ] ) ? $section_groups[ $id ] : '' );
				$key   = ( '' !== $group ? 'group_' . $group : 'section_' . $id );
				if ( ! isset( $groups[ $key ] ) ) {
					$groups[ $key ] = array(
						'title'    => ( '' !== $group ? $titles[ $group ] : $label ),
						'sections' => array(),
					);
				}
				$groups[ $key ]['sections'][ $id ] = $label;
			}
			return $groups;
		}

		/**
		 * Output sections. They are the tabs in the bar at the top.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 */
		public function output_sections() {
			if ( ! $this->is_header_printed ) {
				parent::output_sections();
			}
		}

		/**
		 * Output.
		 *
		 * Each settings section is printed as a card. The settings themselves are not changed.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 */
		public function output() {
			$pro_box = apply_filters( 'alg_wc_cond_shipping_settings', $this->get_pro_box_html() );
			$is_free = ( '' !== $pro_box );
			$badges  = array();
			$fields  = array();
			$is_pro  = false;

			foreach ( $this->get_settings() as $field ) {
				if ( 'title' === $field['type'] ) {
					$is_pro   = ( $is_free && 'alg_wc_cond_shipping_more_options' === $field['id'] );
					$fields[] = array(
						'type'   => 'alg_wc_cs_card_start',
						'is_pro' => $is_pro,
						'title'  => $field['title'],
						'desc'   => ( isset( $field['desc'] ) ? $field['desc'] : '' ),
					);
					if ( $is_pro ) {
						$field['title'] = '';
						$field['desc']  = '';
					}
				}
				if ( $is_free && ! $is_pro && ! empty( $field['custom_attributes']['disabled'] ) && ! empty( $field['title'] ) ) {
					$title                      = esc_html( $field['title'] );
					$badges[ $title . '</th>' ] = $title . ' <a class="alg-wc-cs-pro-badge" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . esc_html__( 'Pro', 'conditional-shipping-for-woocommerce' ) . '</a></th>';
				}
				$fields[] = $field;
				if ( 'sectionend' === $field['type'] ) {
					$fields[] = array( 'type' => 'alg_wc_cs_card_end' );
				}
			}

			ob_start();
			WC_Admin_Settings::output_fields( $fields );
			$html = ob_get_clean();

			echo '<div class="alg-wc-cs' . ( $is_free ? ' has-pro-box' : '' ) . '">';
			echo wp_kses_post( $pro_box );
			echo '<div class="alg-wc-cs-main">';
			echo ( ! empty( $badges ) ? strtr( $html, $badges ) : $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Printed and escaped by WooCommerce.
			echo '</div></div>';
		}

		/**
		 * Output card start.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param array $field Field.
		 */
		public function output_card_start( $field ) {
			if ( empty( $field['is_pro'] ) ) {
				echo '<div class="alg-wc-cs-card">';
				return;
			}
			?>
			<div class="alg-wc-cs-card is-pro">
				<div class="alg-wc-cs-pro-head">
					<div>
						<h2><?php echo esc_html( $field['title'] ); ?> <span class="alg-wc-cs-pro-badge"><?php esc_html_e( 'Pro', 'conditional-shipping-for-woocommerce' ); ?></span></h2>
						<p><?php echo wp_kses_post( $field['desc'] ); ?></p>
					</div>
					<a class="button" target="_blank" href="<?php echo esc_url( $this->get_pro_url() ); ?>"><?php esc_html_e( 'Unlock with Pro', 'conditional-shipping-for-woocommerce' ); ?></a>
				</div>
			<?php
		}

		/**
		 * Output card end.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 */
		public function output_card_end() {
			echo '</div>';
		}

		/**
		 * Get URL of the Pro version.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @return string
		 */
		public function get_pro_url() {
			return 'https://wpfactory.com/item/conditional-shipping-for-woocommerce/';
		}

		/**
		 * Get "Do more with Pro" box HTML.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @return string
		 */
		public function get_pro_box_html() {
			$features = array(
				__( 'Raise, lower or set shipping prices by rule', 'conditional-shipping-for-woocommerce' ),
				__( 'Change shipping method titles by rule', 'conditional-shipping-for-woocommerce' ),
				__( 'Different conditions for each shipping method in each zone', 'conditional-shipping-for-woocommerce' ),
				__( 'Conditions for package size and stock', 'conditional-shipping-for-woocommerce' ),
				__( 'Conditions for new and returning customers', 'conditional-shipping-for-woocommerce' ),
				__( 'Rule tester: see why a method is shown or hidden', 'conditional-shipping-for-woocommerce' ),
			);
			return '<div class="alg-wc-cs-card alg-wc-cs-pro-box">' .
				'<h2>' . esc_html__( 'Do more with Pro', 'conditional-shipping-for-woocommerce' ) . '</h2>' .
				'<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $features ) ) . '</li></ul>' .
				'<a class="button button-primary" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . esc_html__( 'Get the Pro version', 'conditional-shipping-for-woocommerce' ) . '</a>' .
			'</div>';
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
