<?php
/**
 * Elementor Widget: Smart Responsive Call Button (Full Number on Desktop, Icon-Only on Tablet/Mobile).
 *
 * @package TopsyTap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TopsyTap_Smart_Call_Button_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'topsytap_smart_call_button';
	}

	public function get_title() {
		return esc_html__( 'Smart Call Button', 'topsytap' );
	}

	public function get_icon() {
		return 'eicon-tel-field';
	}

	public function get_categories() {
		return [ 'topsytap-elements' ];
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_call_content',
			[
				'label' => esc_html__( 'Phone Settings', 'topsytap' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'phone_number',
			[
				'label'       => esc_html__( 'Phone Number', 'topsytap' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '+1 (800) 555-0199',
				'description' => esc_html__( 'Displays full number on Desktop and morphs into a compact Call Icon on Tablet & Mobile.', 'topsytap' ),
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_call_style',
			[
				'label' => esc_html__( 'Button Style', 'topsytap' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'btn_bg',
			[
				'label'     => esc_html__( 'Background Color', 'topsytap' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#2563eb',
				'selectors' => [
					'{{WRAPPER}} .topsytap-call-btn' => 'background-color: {{VALUE}}; border-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'btn_color',
			[
				'label'     => esc_html__( 'Text & Icon Color', 'topsytap' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => [
					'{{WRAPPER}} .topsytap-call-btn' => 'color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$phone    = ! empty( $settings['phone_number'] ) && is_scalar( $settings['phone_number'] ) ? (string) $settings['phone_number'] : '+1 (800) 555-0199';
		$tel_href = 'tel:' . preg_replace( '/[^0-9+]/', '', $phone );
		?>
		<a href="<?php echo esc_url( $tel_href ); ?>" class="topsytap-call-btn topsytap-btn-solid" aria-label="<?php echo esc_attr( sprintf( 'Call %s', $phone ) ); ?>">
			<span class="topsytap-call-icon" aria-hidden="true">
				<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
			</span>
			<span class="topsytap-call-text"><?php echo esc_html( $phone ); ?></span>
		</a>
		<?php
	}
}
