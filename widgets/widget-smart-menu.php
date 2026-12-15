<?php
/**
 * Elementor Widget: Smart Mega Menu with Mobile Right Off-Canvas Drawer.
 *
 * @package TopsyTap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TopsyTap_Smart_Menu_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'topsytap_smart_mega_menu';
	}

	public function get_title() {
		return esc_html__( 'Smart Mega Menu', 'topsytap' );
	}

	public function get_icon() {
		return 'eicon-nav-menu';
	}

	public function get_categories() {
		return [ 'topsytap-elements' ];
	}

	private function get_available_menus() {
		$menus   = wp_get_nav_menus();
		$options = [ '' => esc_html__( '— Select a Menu —', 'topsytap' ) ];
		foreach ( $menus as $menu ) {
			$options[ $menu->slug ] = $menu->name;
		}
		return $options;
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_menu_content',
			[
				'label' => esc_html__( 'Menu Settings', 'topsytap' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'menu_slug',
			[
				'label'   => esc_html__( 'WordPress Menu', 'topsytap' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $this->get_available_menus(),
				'default' => '',
			]
		);

		$this->add_control(
			'menu_align',
			[
				'label'     => esc_html__( 'Desktop Alignment', 'topsytap' ),
				'type'      => \Elementor\Controls_Manager::CHOOSE,
				'options'   => [
					'flex-start' => [ 'title' => esc_html__( 'Left', 'topsytap' ), 'icon' => 'eicon-text-align-left' ],
					'center'     => [ 'title' => esc_html__( 'Center', 'topsytap' ), 'icon' => 'eicon-text-align-center' ],
					'flex-end'   => [ 'title' => esc_html__( 'Right', 'topsytap' ), 'icon' => 'eicon-text-align-right' ],
				],
				'default'   => 'center',
				'selectors' => [
					'{{WRAPPER}} .topsytap-nav-menu' => 'justify-content: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_menu_style',
			[
				'label' => esc_html__( 'Typography & Colors', 'topsytap' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name'     => 'menu_typography',
				'selector' => '{{WRAPPER}} .topsytap-nav-menu > li > .topsytap-link-row > a',
			]
		);

		$this->add_control(
			'link_color',
			[
				'label'     => esc_html__( 'Link Color', 'topsytap' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#0f172a',
				'selectors' => [
					'{{WRAPPER}} .topsytap-nav-menu > li > .topsytap-link-row > a, {{WRAPPER}} .topsytap-submenu-toggle' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'link_hover_color',
			[
				'label'     => esc_html__( 'Hover & Active Color', 'topsytap' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#2563eb',
				'selectors' => [
					'{{WRAPPER}} .topsytap-nav-menu > li:hover > .topsytap-link-row > a, {{WRAPPER}} .topsytap-nav-menu > li.current-menu-item > .topsytap-link-row > a' => 'color: {{VALUE}};',
					'{{WRAPPER}} .topsytap-nav-menu > li > .topsytap-link-row > a::after' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings  = $this->get_settings_for_display();
		$menu_slug = ! empty( $settings['menu_slug'] ) ? sanitize_title( $settings['menu_slug'] ) : '';

		if ( empty( $menu_slug ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div style="padding:10px; border:1px dashed #94a3b8; font-size:13px;">' . esc_html__( 'Select a WordPress Menu in the widget settings.', 'topsytap' ) . '</div>';
			}
			return;
		}

		$drawer_id = 'topsytap-el-drawer-' . esc_attr( $this->get_id() );
		?>
		<nav class="topsytap-nav-wrapper topsytap-hover-underline" aria-label="<?php esc_attr_e( 'Primary Navigation', 'topsytap' ); ?>">
			<button type="button" class="topsytap-mobile-toggle topsytap-widget-burger" aria-controls="<?php echo esc_attr( $drawer_id ); ?>" aria-expanded="false" aria-label="<?php esc_attr_e( 'Open Menu', 'topsytap' ); ?>">
				<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
			</button>
			<div class="topsytap-drawer-overlay" data-drawer="<?php echo esc_attr( $drawer_id ); ?>"></div>
			<div id="<?php echo esc_attr( $drawer_id ); ?>" class="topsytap-mobile-drawer">
				<div class="topsytap-drawer-header">
					<span class="topsytap-drawer-title"><?php esc_html_e( 'Menu', 'topsytap' ); ?></span>
					<button type="button" class="topsytap-drawer-close" aria-label="<?php esc_attr_e( 'Close Menu', 'topsytap' ); ?>">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
					</button>
				</div>
				<?php
				wp_nav_menu( [
					'menu'        => $menu_slug,
					'container'   => false,
					'menu_class'  => 'topsytap-nav-menu topsytap-mobile-nav-list',
					'fallback_cb' => false,
					'walker'      => new TopsyTap_Nav_Walker(),
				] );
				?>
			</div>
		</nav>
		<?php
	}
}
