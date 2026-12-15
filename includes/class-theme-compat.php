<?php
/**
 * Theme compatibility engine: hard header takeover for Hello Elementor, Astra,
 * GeneratePress and Kadence, template part swap for block themes, and a
 * suppression fallback for every other classic theme, so the site only
 * ever shows one header.
 *
 * @package TopsyTap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TopsyTap_Theme_Compat {

	private $header_mode = 'visual';
	private $header_id   = 0;
	private $footer_id   = 0;
	private $has_custom_header = false;
	private $has_custom_footer = false;

	public function __construct() {
		add_action( 'wp', [ $this, 'setup_theme_hooks' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_footer_assets' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_suppression_css' ], 20 );
	}

	/**
	 * Ready made footer preset assets (0.0.52): menu link styling
	 * and the mobile-only accordion. Loaded only while a custom
	 * footer is live, or inside the Elementor preview so a preset
	 * being edited shows its mobile accordion there too.
	 */
	public function enqueue_footer_assets() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only preview flag, no state change.
		$is_preview = isset( $_GET['elementor-preview'] );
		if ( ! class_exists( '\\Elementor\\Plugin' ) || ( $this->footer_id <= 0 && ! $is_preview ) ) {
			return;
		}
		wp_enqueue_style( 'topsytap-frontend-footer', TOPSYTAP_URL . 'assets/css/frontend-footer.css', [], TOPSYTAP_VERSION );
		wp_enqueue_script( 'topsytap-frontend-footer', TOPSYTAP_URL . 'assets/js/frontend-footer.js', [], TOPSYTAP_VERSION, true );
	}

	private function get_active_template_id( $type ) {
		$query = new WP_Query( [
			'post_type'      => 'topsytap_template',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- single published template lookup, posts_per_page 1.
				'relation' => 'AND',
				[
					'key'   => '_topsytap_template_type',
					'value' => $type,
				],
				[
					'key'   => '_topsytap_display_status',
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

		$config            = TopsyTap_Header_Builder_Admin::get_config();
		// 0.0.10: the header always comes from the visual builder. The
		// Elementor canvas header mode was removed with the templates UI.
		$this->header_mode = 'visual';
		$this->header_id   = 0;
		$this->footer_id   = $this->get_active_template_id( 'footer' );

		$has_custom_header = ( 'visual' === $this->header_mode ) || ( $this->header_id > 0 );
		$has_custom_footer = ( $this->footer_id > 0 ) && class_exists( '\Elementor\Plugin' );
		$this->has_custom_header = $has_custom_header;
		$this->has_custom_footer = $has_custom_footer;

		// An existing header built with Elementor Theme Builder (or the
		// Header Footer Elementor plugin) is printed independently of the
		// theme's own header hooks, so the per-theme takeover below cannot
		// remove it. Suppress those wrappers on every theme while the
		// TopsyTap header is active, or the site shows two headers at once.
		// The same applies to an Elementor-built footer once an TopsyTap
		// footer is active.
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
				// Hello Elementor has one combined header/footer
				// switch. Only use it when TopsyTap replaces BOTH;
				// otherwise the theme part TopsyTap does not replace
				// must stay (fresh activation has no TopsyTap footer,
				// so the theme footer must not disappear). The single
				// replaced part is hidden by suppression CSS instead.
				if ( $has_custom_header && $has_custom_footer ) {
					add_filter( 'hello_elementor_header_footer', '__return_false' );
				}
				if ( $has_custom_header ) {
					add_action( 'wp_body_open', [ $this, 'render_header' ], 20 );
				}
				if ( $has_custom_footer ) {
					add_action( 'wp_footer', [ $this, 'render_footer' ], 5 );
				}
				break;

			default:
				// Every other theme: the TopsyTap header takes over completely,
				// so the site never shows two headers at once.
				if ( $has_custom_header ) {
					if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
						// Block themes build the header from a template part:
						// swap that part for the TopsyTap header.
						add_filter( 'render_block', [ $this, 'replace_block_header_part' ], 10, 2 );
					} else {
						// Classic themes: print the TopsyTap header at the top of
						// the body; the theme's own header wrappers are hidden
						// by the suppression CSS registered above.
						add_action( 'wp_body_open', [ $this, 'render_header' ], 20 );
					}
				}
				if ( $has_custom_footer ) {
					if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
						add_filter( 'render_block', [ $this, 'replace_block_footer_part' ], 10, 2 );
					} else {
						add_action( 'wp_footer', [ $this, 'render_footer' ], 5 );
					}
				}
				break;
		}
	}

	/**
	 * Hide the previous header (and footer) wrappers while TopsyTap owns
	 * them: the theme's own header wrappers plus the Elementor Theme
	 * Builder and Header Footer Elementor wrappers, which render outside
	 * the theme hooks. The TopsyTap header carries its own id and classes,
	 * so it never matches. Developers can adjust the lists with the
	 * topsytap_theme_header_selectors and topsytap_theme_footer_selectors filters.
	 */
	public function enqueue_suppression_css() {
		if ( ! $this->has_custom_header && ! $this->has_custom_footer ) {
			return;
		}
		$selectors = [];
		if ( $this->has_custom_header ) {
			$selectors = apply_filters( 'topsytap_theme_header_selectors', [
				'#masthead',
				'.site-header:not(.topsytap-site-header)',
				'#site-header',
				'.elementor-location-header',
				'.hfe-header',
			] );
		}
		if ( $this->has_custom_footer ) {
			$footer_selectors = apply_filters( 'topsytap_theme_footer_selectors', [
				'#site-footer',
				'.site-footer:not(.topsytap-site-footer)',
				'.elementor-location-footer',
				'.hfe-footer',
			] );
			if ( is_array( $footer_selectors ) ) {
				$selectors = array_merge( (array) $selectors, $footer_selectors );
			}
		}
		if ( empty( $selectors ) || ! is_array( $selectors ) ) {
			return;
		}
		// Validate each selector against a selector-only character
		// set (0.0.49) instead of esc_html(), which encoded the ">"
		// child combinator and broke custom selectors. Anything
		// that could break out of the style block (<, {, }, ;) is
		// stripped, so the validated list is safe to print as CSS.
		$clean_selectors = [];
		foreach ( $selectors as $selector ) {
			if ( ! is_scalar( $selector ) ) {
				continue;
			}
			$selector = trim( preg_replace( '/[^a-zA-Z0-9#.:()\[\]="\'* >+~,\-_|^$]/', '', (string) $selector ) );
			if ( '' !== $selector ) {
				$clean_selectors[] = $selector;
			}
		}
		if ( empty( $clean_selectors ) ) {
			return;
		}
		$css = implode( ',', $clean_selectors ) . '{display:none!important}';
		wp_register_style( 'topsytap-theme-suppress', false, [], TOPSYTAP_VERSION );
		wp_enqueue_style( 'topsytap-theme-suppress' );
		wp_add_inline_style( 'topsytap-theme-suppress', $css );
	}

	/**
	 * Block themes: replace the header template part with the TopsyTap header,
	 * wherever the theme would have printed its own header.
	 *
	 * @param string $block_content The block content.
	 * @param array  $block         The block data.
	 * @return string
	 */
	public function replace_block_header_part( $block_content, $block ) {
		if ( isset( $block['blockName'] ) && 'core/template-part' === $block['blockName']
			&& isset( $block['attrs']['slug'] ) && 'header' === $block['attrs']['slug'] ) {
			ob_start();
			$this->render_header();
			return ob_get_clean();
		}
		return $block_content;
	}

	/**
	 * Block themes: replace the footer template part with the TopsyTap
	 * footer, only while a TopsyTap footer is live. Without a live
	 * footer the theme footer part renders untouched.
	 *
	 * @param string $block_content The block content.
	 * @param array  $block         The block data.
	 * @return string
	 */
	public function replace_block_footer_part( $block_content, $block ) {
		if ( isset( $block['blockName'] ) && 'core/template-part' === $block['blockName']
			&& isset( $block['attrs']['slug'] ) && 'footer' === $block['attrs']['slug'] ) {
			ob_start();
			$this->render_footer();
			return ob_get_clean();
		}
		return $block_content;
	}

	public function render_header() {
		if ( 'elementor' === $this->header_mode && $this->header_id > 0 && class_exists( '\Elementor\Plugin' ) ) {
			echo '<header id="topsytap-site-header" class="topsytap-site-header topsytap-elementor-header" role="banner">';
			echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $this->header_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</header>';
			return;
		}

		TopsyTap_Header_Renderer::render_visual_header();
	}

	public function render_footer() {
		if ( $this->footer_id > 0 && class_exists( '\Elementor\Plugin' ) ) {
			echo '<footer id="topsytap-site-footer" class="topsytap-site-footer topsytap-main-footer" role="contentinfo">';
			echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $this->footer_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</footer>';
		}
	}
}
