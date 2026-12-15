<?php
/**
 * Elementor Widget: Adaptive Brand Logo with Responsive Width Controls.
 *
 * @package TopsyTap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TopsyTap_Adaptive_Logo_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'topsytap_adaptive_logo';
	}

	public function get_title() {
		return esc_html__( 'Adaptive Brand Logo', 'topsytap' );
	}

	public function get_icon() {
		return 'eicon-site-logo';
	}

	public function get_categories() {
		return [ 'topsytap-elements' ];
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_logo_content',
			[
				'label' => esc_html__( 'Logo Settings', 'topsytap' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'logo_image',
			[
				'label'   => esc_html__( 'Choose Logo Image', 'topsytap' ),
				'type'    => \Elementor\Controls_Manager::MEDIA,
				'default' => [
					'url' => \Elementor\Utils::get_placeholder_image_src(),
				],
			]
		);

		$this->add_responsive_control(
			'logo_width',
			[
				'label'      => esc_html__( 'Logo Max Width (px)', 'topsytap' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'range'      => [
					'px' => [ 'min' => 40, 'max' => 360 ],
				],
				'default'    => [ 'size' => 150, 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .topsytap-brand-logo img' => 'max-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$logo_url = ! empty( $settings['logo_image']['url'] ) ? $settings['logo_image']['url'] : '';
		?>
		<div class="topsytap-brand-logo">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
				<?php if ( $logo_url ) : ?>
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" style="height:auto;">
				<?php else : ?>
					<span class="topsytap-site-title-text"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
				<?php endif; ?>
			</a>
		</div>
		<?php
	}
}
