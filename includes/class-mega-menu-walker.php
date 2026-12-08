<?php
/**
 * WordPress Appearance > Menus Mega Menu Template Selector & Custom Nav Walker.
 *
 * @package AuraHF
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuraHF_Mega_Menu_Admin {

	public function __construct() {
		add_action( 'wp_nav_menu_item_custom_fields', [ $this, 'render_mega_menu_field' ], 10, 4 );
		add_action( 'wp_update_nav_menu_item', [ $this, 'save_mega_menu_field' ], 10, 2 );
	}

	/**
	 * Add Mega Menu Template selector on top-level menu items inside Appearance > Menus.
	 */
	public function render_mega_menu_field( $item_id, $item, $depth, $args ) {
		if ( 0 !== (int) $depth ) {
			return;
		}

		$selected_template = absint( get_post_meta( $item_id, '_ahf_mega_template_id', true ) );
		$templates         = get_posts( [
			'post_type'      => 'elementor_library',
			'posts_per_page' => 100,
			'post_status'    => 'publish',
		] );
		?>
		<p class="field-ahf-mega-menu description description-wide" style="margin-top:8px; padding:10px; background:#f8fafc; border-left:3px solid #2563eb;">
			<label for="edit-menu-item-ahf-mega-<?php echo esc_attr( $item_id ); ?>">
				<strong><?php esc_html_e( 'AuraHF Mega Menu (Elementor Template):', 'aura-hf' ); ?></strong><br>
				<select id="edit-menu-item-ahf-mega-<?php echo esc_attr( $item_id ); ?>" name="menu-item-ahf-mega[<?php echo esc_attr( $item_id ); ?>]" style="width:100%; margin-top:4px;">
					<option value="0"><?php esc_html_e( '— None (Standard Dropdown) —', 'aura-hf' ); ?></option>
					<?php foreach ( $templates as $template ) : ?>
						<option value="<?php echo esc_attr( $template->ID ); ?>" <?php selected( $selected_template, $template->ID ); ?>>
							<?php echo esc_html( $template->post_title ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</label>
		</p>
		<?php
	}

	/**
	 * Save Mega Menu template ID securely.
	 */
	public function save_mega_menu_field( $menu_id, $menu_item_db_id ) {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}

		if ( isset( $_POST['menu-item-ahf-mega'][ $menu_item_db_id ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$template_id = absint( wp_unslash( $_POST['menu-item-ahf-mega'][ $menu_item_db_id ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( $template_id > 0 ) {
				update_post_meta( $menu_item_db_id, '_ahf_mega_template_id', $template_id );
			} else {
				delete_post_meta( $menu_item_db_id, '_ahf_mega_template_id' );
			}
		}
	}
}

class AuraHF_Nav_Walker extends Walker_Nav_Menu {

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$mega_template_id = ( 0 === (int) $depth ) ? absint( get_post_meta( $item->ID, '_ahf_mega_template_id', true ) ) : 0;
		$has_mega         = ( $mega_template_id > 0 && 'publish' === get_post_status( $mega_template_id ) );
		$has_children     = in_array( 'menu-item-has-children', (array) $item->classes, true ) || $has_mega;

		$classes = empty( $item->classes ) ? [] : (array) $item->classes;
		if ( $has_mega ) {
			$classes[] = 'ahf-has-mega-menu';
		}
		if ( $has_children ) {
			$classes[] = 'ahf-has-dropdown';
		}

		$class_names = implode( ' ', array_filter( array_map( 'sanitize_html_class', $classes ) ) );
		$output     .= '<li id="menu-item-' . esc_attr( $item->ID ) . '" class="' . esc_attr( $class_names ) . '">';

		$atts           = [];
		$atts['title']  = ! empty( $item->attr_title ) ? $item->attr_title : '';
		$atts['target'] = ! empty( $item->target ) ? $item->target : '';
		$atts['rel']    = ! empty( $item->xfn ) ? $item->xfn : '';
		$atts['href']   = ! empty( $item->url ) ? $item->url : '#';
		$atts['class']  = 'ahf-menu-link';

		$attributes = '';
		foreach ( $atts as $attr => $value ) {
			if ( ! empty( $value ) ) {
				$value       = ( 'href' === $attr ) ? esc_url( $value ) : esc_attr( $value );
				$attributes .= ' ' . $attr . '="' . $value . '"';
			}
		}

		$title   = apply_filters( 'the_title', $item->title, $item->ID );
		$output .= '<div class="ahf-link-row">';
		$output .= '<a' . $attributes . '>' . esc_html( $title ) . '</a>';

		if ( $has_children ) {
			$output .= '<button type="button" class="ahf-submenu-toggle" aria-expanded="false" aria-label="' . esc_attr__( 'Toggle Submenu', 'aura-hf' ) . '">';
			$output .= '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>';
			$output .= '</button>';
		}
		$output .= '</div>';

		if ( $has_mega && class_exists( '\Elementor\Plugin' ) ) {
			$output .= '<div class="ahf-mega-menu-panel">';
			$output .= \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $mega_template_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$output .= '</div>';
		}
	}
}
