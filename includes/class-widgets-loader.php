<?php
/**
 * Registers custom Elementor category and AuraHF widgets.
 *
 * @package AuraHF
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuraHF_Widgets_Loader {

	public function __construct() {
		add_action( 'elementor/elements/categories_registered', [ $this, 'register_category' ] );
		add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );
	}

	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'aurahf-elements',
			[
				'title' => esc_html__( 'AuraHF Elements', 'aura-hf' ),
				'icon'  => 'eicon-header',
			]
		);
	}

	public function register_widgets( $widgets_manager ) {
		require_once AHF_PATH . 'widgets/widget-smart-menu.php';
		require_once AHF_PATH . 'widgets/widget-smart-call-button.php';
		require_once AHF_PATH . 'widgets/widget-adaptive-logo.php';

		$widgets_manager->register( new \AuraHF_Smart_Menu_Widget() );
		$widgets_manager->register( new \AuraHF_Smart_Call_Button_Widget() );
		$widgets_manager->register( new \AuraHF_Adaptive_Logo_Widget() );
	}
}
