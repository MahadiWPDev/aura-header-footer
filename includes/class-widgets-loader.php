<?php
/**
 * Registers custom Elementor category and TopsyTap widgets.
 *
 * @package TopsyTap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TopsyTap_Widgets_Loader {

	public function __construct() {
		add_action( 'elementor/elements/categories_registered', [ $this, 'register_category' ] );
		add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );
	}

	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'topsytap-elements',
			[
				'title' => esc_html__( 'TopsyTap Elements', 'topsytap' ),
				'icon'  => 'eicon-header',
			]
		);
	}

	public function register_widgets( $widgets_manager ) {
		require_once TOPSYTAP_PATH . 'widgets/widget-smart-menu.php';
		require_once TOPSYTAP_PATH . 'widgets/widget-smart-call-button.php';
		require_once TOPSYTAP_PATH . 'widgets/widget-adaptive-logo.php';

		$widgets_manager->register( new \TopsyTap_Smart_Menu_Widget() );
		$widgets_manager->register( new \TopsyTap_Smart_Call_Button_Widget() );
		$widgets_manager->register( new \TopsyTap_Adaptive_Logo_Widget() );
	}
}
