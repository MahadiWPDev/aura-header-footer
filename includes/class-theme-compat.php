<?php
/**
 * Theme compatibility engine for Hello Elementor, Astra, GeneratePress, and Kadence.
 *
 * @package AuraHF
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuraHF_Theme_Compat {

	private $header_mode = 'visual';
	private $header_id   = 0;
	private $footer_id   = 0;

	public function __construct() {
		add_action( 'wp', [ $this, 'setup_theme_hooks' ] );
	}

	private function get_active_template_id( $type ) {
		$query = new WP_Query( [
			'post_type'      => 'ahf_template',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => [
				'relation' => 'AND',
				[
					'key'   => '_ahf_template_type',
					'value' => $type,
				],
				[
					'key'   => '_ahf_display_status',
					'value' => 'entire_site',
				],
			],
		] );

		return ! empty( $query->posts ) ? absint( $query->posts[0] ) : 0;
	}

	public function setup_theme_hooks() {
		if ( is_admin() ) {
			return;
		}

		$config            = AuraHF_Header_Builder_Admin::get_config();
		// 0.0.10: the header always comes from the visual builder. The
		// Elementor canvas header mode was removed with the templates UI.
		$this->header_mode = 'visual';
		$this->header_id   = 0;
		$this->footer_id   = $this->get_active_template_id( 'footer' );

		$has_custom_header = ( 'visual' === $this->header_mode ) || ( $this->header_id > 0 );
		$has_custom_footer = ( $this->footer_id > 0 );

		// Parent theme slug (automatically supports child themes)
		$theme = get_template();

		switch ( $theme ) {
			case 'astra':
				if ( $has_custom_header ) {
					remove_action( 'astra_header', 'astra_header_markup' );
					add_action( 'astra_header', [ $this, 'render_header' ] );
				}
				if ( $has_custom_footer ) {
					remove_action( 'astra_footer', 'astra_footer_markup' );
					add_action( 'astra_footer', [ $this, 'render_footer' ] );
				}
				break;

			case 'generatepress':
				if ( $has_custom_header ) {
					remove_action( 'generate_header', 'generate_construct_header' );
					add_action( 'generate_header', [ $this, 'render_header' ] );
				}
				if ( $has_custom_footer ) {
					remove_action( 'generate_footer', 'generate_construct_footer' );
					add_action( 'generate_footer', [ $this, 'render_footer' ] );
				}
				break;

			case 'kadence':
				if ( $has_custom_header ) {
					remove_action( 'kadence_header', 'Kadence\header_markup' );
					add_action( 'kadence_header', [ $this, 'render_header' ] );
				}
				if ( $has_custom_footer ) {
					remove_action( 'kadence_footer', 'Kadence\footer_markup' );
					add_action( 'kadence_footer', [ $this, 'render_footer' ] );
				}
				break;

			case 'hello-elementor':
			default:
				if ( $has_custom_header || $has_custom_footer ) {
					add_filter( 'hello_elementor_header_footer', '__return_false' );
				}
				if ( $has_custom_header ) {
					add_action( 'wp_body_open', [ $this, 'render_header' ], 20 );
				}
				if ( $has_custom_footer ) {
					add_action( 'wp_footer', [ $this, 'render_footer' ], 5 );
				}
				break;
		}
	}

	public function render_header() {
		if ( 'elementor' === $this->header_mode && $this->header_id > 0 && class_exists( '\Elementor\Plugin' ) ) {
			echo '<header id="ahf-site-header" class="ahf-site-header ahf-elementor-header" role="banner">';
			echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $this->header_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</header>';
			return;
		}

		AuraHF_Header_Renderer::render_visual_header();
	}

	public function render_footer() {
		if ( $this->footer_id > 0 && class_exists( '\Elementor\Plugin' ) ) {
			echo '<footer id="ahf-site-footer" class="ahf-site-footer ahf-main-footer" role="contentinfo">';
			echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $this->footer_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</footer>';
		}
	}
}
