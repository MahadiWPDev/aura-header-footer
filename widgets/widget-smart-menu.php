<?php
/**
 * Elementor Widget: Smart Mega Menu with Mobile Right Off-Canvas Drawer.
 *
 * @package AuraHF
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuraHF_Smart_Menu_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'ahf_smart_mega_menu';
	}

	public function get_title() {
		return esc_html__( 'Smart Mega Menu', 'aura-hf' );
	}

	public function get_icon() {
		return 'eicon-nav-menu';
	}

	public function get_categories() {
		return [ 'aurahf-elements' ];
	}

	private function get_available_menus() {
		$menus   = wp_get_nav_menus();
		$options = [ '' => esc_html__( '— Select a Menu —', 'aura-hf' ) ];
		foreach ( $menus as $menu ) {
			$options[ $menu->slug ] = $menu->name;
		}
		return $options;
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_menu_content',
			[
				'label' => esc_html__( 'Menu Settings', 'aura-hf' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'menu_slug',
			[
				'label'   => esc_html__( 'WordPress Menu', 'aura-hf' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $this->get_available_menus(),
				'default' => '',
			]
		);

		$this->add_control(
			'menu_align',
			[
				'label'     => esc_html__( 'Desktop Alignment', 'aura-hf' ),
				'type'      => \Elementor\Controls_Manager::CHOOSE,
				'options'   => [
					'flex-start' => [ 'title' => esc_html__( 'Left', 'aura-hf' ), 'icon' => 'eicon-text-align-left' ],
					'center'     => [ 'title' => esc_html__( 'Center', 'aura-hf' ), 'icon' => 'eicon-text-align-center' ],
					'flex-end'   => [ 'title' => esc_html__( 'Right', 'aura-hf' ), 'icon' => 'eicon-text-align-right' ],
				],
				'default'   => 'center',
				'selectors' => [
					'{{WRAPPER}} .ahf-nav-menu' => 'justify-content: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_menu_style',
			[
				'label' => esc_html__( 'Typography & Colors', 'aura-hf' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name'     => 'menu_typography',
				'selector' => '{{WRAPPER}} .ahf-nav-menu > li > .ahf-link-row > a',
			]
		);

		$this->add_control(
			'link_color',
			[
				'label'     => esc_html__( 'Link Color', 'aura-hf' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#0f172a',
				'selectors' => [
					'{{WRAPPER}} .ahf-nav-menu > li > .ahf-link-row > a, {{WRAPPER}} .ahf-submenu-toggle' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'link_hover_color',
			[
				'label'     => esc_html__( 'Hover & Active Color', 'aura-hf' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#2563eb',
				'selectors' => [
					'{{WRAPPER}} .ahf-nav-menu > li:hover > .ahf-link-row > a, {{WRAPPER}} .ahf-nav-menu > li.current-menu-item > .ahf-link-row > a' => 'color: {{VALUE}};',
					'{{WRAPPER}} .ahf-nav-menu > li > .ahf-link-row > a::after' => 'background-color: {{VALUE}};',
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
				echo '<div style="padding:10px; border:1px dashed #94a3b8; font-size:13px;">' . esc_html__( 'Select a WordPress Menu in the widget settings.', 'aura-hf' ) . '</div>';
			}
			return;
		}

		$drawer_id = 'ahf-el-drawer-' . esc_attr( $this->get_id() );
		?>
		<nav class="ahf-nav-wrapper ahf-hover-underline" aria-label="<?php esc_attr_e( 'Primary Navigation', 'aura-hf' ); ?>">
			<button type="button" class="ahf-mobile-toggle ahf-widget-burger" aria-controls="<?php echo esc_attr( $drawer_id ); ?>" aria-expanded="false" aria-label="<?php esc_attr_e( 'Open Menu', 'aura-hf' ); ?>">
				<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
			</button>
			<div class="ahf-drawer-overlay" data-drawer="<?php echo esc_attr( $drawer_id ); ?>"></div>
			<div id="<?php echo esc_attr( $drawer_id ); ?>" class="ahf-mobile-drawer">
				<div class="ahf-drawer-header">
					<span class="ahf-drawer-title"><?php esc_html_e( 'Menu', 'aura-hf' ); ?></span>
					<button type="button" class="ahf-drawer-close" aria-label="<?php esc_attr_e( 'Close Menu', 'aura-hf' ); ?>">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
					</button>
				</div>
				<?php
				wp_nav_menu( [
					'menu'        => $menu_slug,
					'container'   => false,
					'menu_class'  => 'ahf-nav-menu ahf-mobile-nav-list',
					'fallback_cb' => false,
					'walker'      => new AuraHF_Nav_Walker(),
				] );
				?>
			</div>
		</nav>
		<?php
	}
}
