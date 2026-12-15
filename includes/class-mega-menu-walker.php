<?php
/**
 * WordPress Appearance > Menus Mega Menu settings & Custom Nav Walker.
 *
 * Mega menu design modes (0.0.31), set per top-level menu item:
 *  - none:     the standard dropdown of submenu links.
 *  - template: an Elementor template fills the panel (the original
 *              behaviour; items saved before 0.0.31 with a template
 *              chosen keep working exactly as before).
 *  - columns:  built-in columns made from the menu itself. Each
 *              child with its own children becomes a column with a
 *              heading and links; children without grandchildren
 *              collect into one simple link list column. No
 *              Elementor needed.
 *
 * "Image with Mega Menu" (0.0.33) is a per-item switch for the
 * columns panel. OFF: clean menu columns only, the normal mega
 * menu. ON: a slim, tall image area stands on the right of the
 * panel and the columns stay clean with no images inside the menu
 * items. Each category (column heading) can carry its own image;
 * hovering the category crossfades the right image to that
 * category image, with its caption and link target. Links inside
 * a category keep the category image unless they carry their own.
 * The top-level item image is the resting image. Above/beside
 * item images still print in a standard dropdown and the mobile
 * drawer, but never inside the columns panel.
 *
 * @package TopsyTap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TopsyTap_Mega_Menu_Admin {

	/** Meta keys written by this screen; uninstall removes them all. */
	const META_KEYS = [
		'_topsytap_mega_mode',
		'_topsytap_mega_template_id',
		'_topsytap_mega_width',
		'_topsytap_mega_image_id',
		'_topsytap_mega_image_position',
		'_topsytap_mega_image_enabled',
	];

	public function __construct() {
		add_action( 'wp_nav_menu_item_custom_fields', [ $this, 'render_mega_menu_fields' ], 10, 4 );
		add_action( 'wp_update_nav_menu_item', [ $this, 'save_mega_menu_fields' ], 10, 2 );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_menu_admin_assets' ] );
	}

	/**
	 * The media picker for item images and the show/hide logic for
	 * the mode rows only load on Appearance > Menus.
	 */
	public function enqueue_menu_admin_assets( $hook ) {
		if ( 'nav-menus.php' !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script(
			'topsytap-admin-mega-menu',
			TOPSYTAP_URL . 'assets/js/admin-mega-menu.js',
			[ 'jquery' ],
			TOPSYTAP_VERSION,
			true
		);
	}

	/**
	 * Effective mode for an item. Items saved before 0.0.31 have no
	 * mode meta; a chosen template means template mode, so existing
	 * mega menus render exactly as before.
	 */
	public static function item_mode( $item_id ) {
		$mode = get_post_meta( $item_id, '_topsytap_mega_mode', true );
		if ( in_array( $mode, [ 'none', 'template', 'columns' ], true ) ) {
			return $mode;
		}
		return absint( get_post_meta( $item_id, '_topsytap_mega_template_id', true ) ) > 0 ? 'template' : 'none';
	}

	/**
	 * "Image with Mega Menu" switch for a top-level item. Explicit
	 * on/off meta wins; items saved before 0.0.33 have no meta, so
	 * a columns panel that already had a side or hover image keeps
	 * showing it, and everything else starts OFF (clean columns).
	 */
	public static function item_image_enabled( $item_id, $has_images = false ) {
		$value = get_post_meta( $item_id, '_topsytap_mega_image_enabled', true );
		if ( '1' === $value ) {
			return true;
		}
		if ( '0' === $value ) {
			return false;
		}
		return (bool) $has_images;
	}

	public static function item_width( $item_id ) {
		return 'full' === get_post_meta( $item_id, '_topsytap_mega_width', true ) ? 'full' : 'contained';
	}

	/**
	 * Image attachment id for an item, or 0 when none or the
	 * attachment is gone / not an image.
	 */
	public static function item_image_id( $item_id ) {
		$image_id = absint( get_post_meta( $item_id, '_topsytap_mega_image_id', true ) );
		if ( $image_id > 0 && wp_attachment_is_image( $image_id ) ) {
			return $image_id;
		}
		return 0;
	}

	public static function item_image_position( $item_id ) {
		$position = get_post_meta( $item_id, '_topsytap_mega_image_position', true );
		return in_array( $position, [ 'above', 'beside', 'hover' ], true ) ? $position : 'hover';
	}

	/**
	 * TopsyTap fields inside each menu item on Appearance > Menus.
	 * Top-level items get the mode, template, width and side image;
	 * items below them get an image and where it sits.
	 */
	public function render_mega_menu_fields( $item_id, $item, $depth, $args ) {
		$image_id = self::item_image_id( $item_id );
		$thumb    = $image_id > 0 ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';

		if ( 0 === (int) $depth ) {
			$mode              = self::item_mode( $item_id );
			$image_enabled     = self::item_image_enabled( $item_id, $image_id > 0 );
			$width             = self::item_width( $item_id );
			$selected_template = absint( get_post_meta( $item_id, '_topsytap_mega_template_id', true ) );
			$templates         = get_posts( [
				'post_type'      => 'elementor_library',
				'posts_per_page' => 100,
				'post_status'    => 'publish',
			] );
			?>
			<div class="field-topsytap-mega-menu description description-wide" style="margin-top:8px; padding:10px; background:#f8fafc; border-left:3px solid #2563eb;">
				<?php wp_nonce_field( 'topsytap_save_mega_menu', 'topsytap_mega_nonce' ); ?>
				<p style="margin:0 0 8px;">
					<label for="edit-menu-item-topsytap-mega-mode-<?php echo esc_attr( $item_id ); ?>">
						<strong><?php esc_html_e( 'TopsyTap Mega Menu:', 'topsytap' ); ?></strong><br>
						<select class="topsytap-mega-mode-select" id="edit-menu-item-topsytap-mega-mode-<?php echo esc_attr( $item_id ); ?>" name="menu-item-topsytap-mega-mode[<?php echo esc_attr( $item_id ); ?>]" style="width:100%; margin-top:4px;">
							<option value="none" <?php selected( $mode, 'none' ); ?>><?php esc_html_e( 'None (standard dropdown)', 'topsytap' ); ?></option>
							<option value="columns" <?php selected( $mode, 'columns' ); ?>><?php esc_html_e( 'Built-in columns (from this menu)', 'topsytap' ); ?></option>
							<option value="template" <?php selected( $mode, 'template' ); ?>><?php esc_html_e( 'Elementor template', 'topsytap' ); ?></option>
						</select>
					</label>
				</p>
				<p data-topsytap-mega-row="template" style="margin:0 0 8px;">
					<label for="edit-menu-item-topsytap-mega-<?php echo esc_attr( $item_id ); ?>">
						<?php esc_html_e( 'Elementor template:', 'topsytap' ); ?><br>
						<select id="edit-menu-item-topsytap-mega-<?php echo esc_attr( $item_id ); ?>" name="menu-item-topsytap-mega[<?php echo esc_attr( $item_id ); ?>]" style="width:100%; margin-top:4px;">
							<option value="0"><?php esc_html_e( '— Choose a template —', 'topsytap' ); ?></option>
							<?php foreach ( $templates as $template ) : ?>
								<option value="<?php echo esc_attr( $template->ID ); ?>" <?php selected( $selected_template, $template->ID ); ?>>
									<?php echo esc_html( $template->post_title ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</label>
				</p>
				<p data-topsytap-mega-row="width" style="margin:0 0 8px;">
					<label for="edit-menu-item-topsytap-mega-width-<?php echo esc_attr( $item_id ); ?>">
						<?php esc_html_e( 'Panel width:', 'topsytap' ); ?><br>
						<select id="edit-menu-item-topsytap-mega-width-<?php echo esc_attr( $item_id ); ?>" name="menu-item-topsytap-mega-width[<?php echo esc_attr( $item_id ); ?>]" style="width:100%; margin-top:4px;">
							<option value="contained" <?php selected( $width, 'contained' ); ?>><?php esc_html_e( 'Contained', 'topsytap' ); ?></option>
							<option value="full" <?php selected( $width, 'full' ); ?>><?php esc_html_e( 'Full width of header', 'topsytap' ); ?></option>
						</select>
					</label>
				</p>
				<p data-topsytap-mega-row="image-toggle" style="margin:0 0 8px;">
					<label for="edit-menu-item-topsytap-mega-image-enabled-<?php echo esc_attr( $item_id ); ?>">
						<input type="hidden" name="menu-item-topsytap-mega-image-enabled-marker[<?php echo esc_attr( $item_id ); ?>]" value="1">
						<input type="checkbox" class="topsytap-mega-image-enabled-toggle" id="edit-menu-item-topsytap-mega-image-enabled-<?php echo esc_attr( $item_id ); ?>" name="menu-item-topsytap-mega-image-enabled[<?php echo esc_attr( $item_id ); ?>]" value="1" <?php checked( $image_enabled ); ?>>
						<strong><?php esc_html_e( 'Image with Mega Menu', 'topsytap' ); ?></strong>
					</label><br>
					<span style="color:#64748b;"><?php esc_html_e( 'On: a slim image area stands on the right of the panel and changes per category on hover. Off: normal mega menu, clean columns only.', 'topsytap' ); ?></span>
				</p>
				<div data-topsytap-mega-row="image">
					<?php $this->render_image_picker( $item_id, $image_id, $thumb, __( 'Resting image (right side of the panel, clickable):', 'topsytap' ) ); ?>
					<p style="margin:6px 0 0; color:#64748b;">
						<?php esc_html_e( 'Built-in columns uses this menu itself: each child with sub-items becomes a column. Give each category its own image in its menu item below; hovering that category fades the right image to the category image.', 'topsytap' ); ?>
					</p>
				</div>
			</div>
			<?php
			return;
		}

		$position = self::item_image_position( $item_id );
		?>
		<div class="field-topsytap-mega-image description description-wide" style="margin-top:8px; padding:10px; background:#f8fafc; border-left:3px solid #94a3b8;">
			<?php $this->render_image_picker( $item_id, $image_id, $thumb, __( 'TopsyTap category / menu image:', 'topsytap' ) ); ?>
			<p style="margin:8px 0 0;">
				<label for="edit-menu-item-topsytap-mega-image-position-<?php echo esc_attr( $item_id ); ?>">
					<?php esc_html_e( 'Image position:', 'topsytap' ); ?><br>
					<select id="edit-menu-item-topsytap-mega-image-position-<?php echo esc_attr( $item_id ); ?>" name="menu-item-topsytap-mega-image-position[<?php echo esc_attr( $item_id ); ?>]" style="width:100%; margin-top:4px;">
						<option value="hover" <?php selected( $position, 'hover' ); ?>><?php esc_html_e( 'Mega menu image (right side, changes on hover)', 'topsytap' ); ?></option>
						<option value="above" <?php selected( $position, 'above' ); ?>><?php esc_html_e( 'Above the link (standard dropdown / drawer only)', 'topsytap' ); ?></option>
						<option value="beside" <?php selected( $position, 'beside' ); ?>><?php esc_html_e( 'Beside the link (standard dropdown / drawer only)', 'topsytap' ); ?></option>
					</select>
				</label>
			</p>
		</div>
		<?php
	}

	/**
	 * Media library picker: hidden attachment id, thumbnail preview,
	 * choose and remove buttons. The admin script wires the buttons.
	 */
	private function render_image_picker( $item_id, $image_id, $thumb, $label ) {
		$input_id = 'edit-menu-item-topsytap-mega-image-' . $item_id;
		?>
		<p style="margin:0;">
			<label for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $label ); ?></label><br>
			<img class="topsytap-mega-image-preview" src="<?php echo esc_url( $thumb ); ?>" alt="" style="max-width:120px; height:auto; margin:6px 0; border-radius:6px;<?php echo $thumb ? '' : ' display:none;'; ?>">
			<input type="hidden" id="<?php echo esc_attr( $input_id ); ?>" name="menu-item-topsytap-mega-image[<?php echo esc_attr( $item_id ); ?>]" value="<?php echo esc_attr( $image_id ); ?>">
			<br>
			<button type="button" class="button topsytap-mega-image-choose" data-target="<?php echo esc_attr( $input_id ); ?>"><?php esc_html_e( 'Choose image', 'topsytap' ); ?></button>
			<button type="button" class="button topsytap-mega-image-remove" data-target="<?php echo esc_attr( $input_id ); ?>"<?php echo $image_id > 0 ? '' : ' style="display:none;"'; ?>><?php esc_html_e( 'Remove', 'topsytap' ); ?></button>
		</p>
		<?php
	}

	/**
	 * Save the TopsyTap mega menu fields. An explicit TopsyTap nonce and the
	 * edit_theme_options capability are verified here, and every value is
	 * allowlisted or cast before it is stored.
	 */
	public function save_mega_menu_fields( $menu_id, $menu_item_db_id ) {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		// Explicit nonce (1.0.1): core also verifies the Menus screen
		// nonce, but TopsyTap fields verify their own before saving.
		if ( ! isset( $_POST['topsytap_mega_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['topsytap_mega_nonce'] ) ), 'topsytap_save_mega_menu' ) ) {
			return;
		}

		if ( isset( $_POST['menu-item-topsytap-mega-mode'][ $menu_item_db_id ] ) ) {
			$mode = sanitize_key( wp_unslash( $_POST['menu-item-topsytap-mega-mode'][ $menu_item_db_id ] ) );
			if ( in_array( $mode, [ 'template', 'columns' ], true ) ) {
				update_post_meta( $menu_item_db_id, '_topsytap_mega_mode', $mode );
			} else {
				delete_post_meta( $menu_item_db_id, '_topsytap_mega_mode' );
			}
		}

		if ( isset( $_POST['menu-item-topsytap-mega'][ $menu_item_db_id ] ) ) {
			$template_id = absint( wp_unslash( $_POST['menu-item-topsytap-mega'][ $menu_item_db_id ] ) );
			// Only a real Elementor library template may be stored
			// (0.0.48), never an arbitrary post id.
			if ( $template_id > 0 && 'elementor_library' === get_post_type( $template_id ) ) {
				update_post_meta( $menu_item_db_id, '_topsytap_mega_template_id', $template_id );
			} else {
				delete_post_meta( $menu_item_db_id, '_topsytap_mega_template_id' );
			}
		}

		if ( isset( $_POST['menu-item-topsytap-mega-width'][ $menu_item_db_id ] ) ) {
			$width = sanitize_key( wp_unslash( $_POST['menu-item-topsytap-mega-width'][ $menu_item_db_id ] ) );
			if ( 'full' === $width ) {
				update_post_meta( $menu_item_db_id, '_topsytap_mega_width', 'full' );
			} else {
				delete_post_meta( $menu_item_db_id, '_topsytap_mega_width' );
			}
		}

		if ( isset( $_POST['menu-item-topsytap-mega-image-enabled-marker'][ $menu_item_db_id ] ) ) {
			$enabled = isset( $_POST['menu-item-topsytap-mega-image-enabled'][ $menu_item_db_id ] )
				&& '1' === sanitize_key( wp_unslash( $_POST['menu-item-topsytap-mega-image-enabled'][ $menu_item_db_id ] ) );
			update_post_meta( $menu_item_db_id, '_topsytap_mega_image_enabled', $enabled ? '1' : '0' );
		}

		if ( isset( $_POST['menu-item-topsytap-mega-image'][ $menu_item_db_id ] ) ) {
			$image_id = absint( wp_unslash( $_POST['menu-item-topsytap-mega-image'][ $menu_item_db_id ] ) );
			if ( $image_id > 0 && wp_attachment_is_image( $image_id ) ) {
				update_post_meta( $menu_item_db_id, '_topsytap_mega_image_id', $image_id );
			} else {
				delete_post_meta( $menu_item_db_id, '_topsytap_mega_image_id' );
			}
		}

		if ( isset( $_POST['menu-item-topsytap-mega-image-position'][ $menu_item_db_id ] ) ) {
			$position = sanitize_key( wp_unslash( $_POST['menu-item-topsytap-mega-image-position'][ $menu_item_db_id ] ) );
			if ( in_array( $position, [ 'above', 'beside' ], true ) ) {
				update_post_meta( $menu_item_db_id, '_topsytap_mega_image_position', $position );
			} else {
				delete_post_meta( $menu_item_db_id, '_topsytap_mega_image_position' );
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}
}

class TopsyTap_Nav_Walker extends Walker_Nav_Menu {

	/**
	 * rel value for a menu link (0.0.49): existing XFN values are
	 * kept, and target="_blank" always gains noopener so the opened
	 * page cannot script-control this one. No duplicates.
	 */
	private static function link_rel( $item ) {
		$rel = array_filter( preg_split( '/\s+/', trim( (string) ( $item->xfn ?? '' ) ) ) );
		if ( '_blank' === ( $item->target ?? '' ) && ! in_array( 'noopener', $rel, true ) ) {
			$rel[] = 'noopener';
		}
		return implode( ' ', $rel );
	}

	/**
	 * While a Built-in columns panel is being rendered from the menu
	 * tree, the walker's own child items are suppressed so the
	 * submenu does not also print as a plain dropdown.
	 *
	 * @var bool
	 */
	private $suppress_children = false;

	/** @var array<int, array> Menu items grouped by parent id, per menu. */
	private $children_map = [];

	public function start_lvl( &$output, $depth = 0, $args = null ) {
		if ( $this->suppress_children ) {
			return;
		}
		parent::start_lvl( $output, $depth, $args );
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {
		if ( $this->suppress_children ) {
			return;
		}
		parent::end_lvl( $output, $depth, $args );
	}

	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		if ( $this->suppress_children && (int) $depth > 0 ) {
			return;
		}
		if ( 0 === (int) $depth ) {
			$this->suppress_children = false;
		}
		parent::end_el( $output, $item, $depth, $args );
	}

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		if ( $this->suppress_children && (int) $depth > 0 ) {
			return;
		}

		$mode        = ( 0 === (int) $depth ) ? TopsyTap_Mega_Menu_Admin::item_mode( $item->ID ) : 'none';
		$template_id = ( 'template' === $mode ) ? absint( get_post_meta( $item->ID, '_topsytap_mega_template_id', true ) ) : 0;
		$has_template = ( $template_id > 0 && 'elementor_library' === get_post_type( $template_id ) && 'publish' === get_post_status( $template_id ) && class_exists( '\Elementor\Plugin' ) );

		$columns_children = [];
		if ( 'columns' === $mode ) {
			$columns_children = $this->menu_children( $args, $item->ID );
			if ( empty( $columns_children ) ) {
				// Nothing to build columns from: fall back to the
				// standard dropdown instead of an empty panel.
				$mode = 'none';
			}
		}
		$has_columns = ( 'columns' === $mode );
		$has_mega    = $has_template || $has_columns;
		$has_children = in_array( 'menu-item-has-children', (array) $item->classes, true ) || $has_mega;

		$classes = empty( $item->classes ) ? [] : (array) $item->classes;
		if ( $has_mega ) {
			$classes[] = 'topsytap-has-mega-menu';
			$classes[] = $has_columns ? 'topsytap-mega-columns' : 'topsytap-mega-template';
			if ( 'full' === TopsyTap_Mega_Menu_Admin::item_width( $item->ID ) ) {
				$classes[] = 'topsytap-mega-full';
			}
		}
		if ( $has_children ) {
			$classes[] = 'topsytap-has-dropdown';
		}

		$class_names = implode( ' ', array_filter( array_map( 'sanitize_html_class', $classes ) ) );
		$output     .= '<li id="menu-item-' . esc_attr( $item->ID ) . '" class="' . esc_attr( $class_names ) . '">';

		$atts           = [];
		$atts['title']  = ! empty( $item->attr_title ) ? $item->attr_title : '';
		$atts['target'] = ! empty( $item->target ) ? $item->target : '';
		$atts['rel']    = self::link_rel( $item );
		$atts['href']   = ! empty( $item->url ) ? $item->url : '#';
		$atts['class']  = 'topsytap-menu-link';

		$attributes = '';
		foreach ( $atts as $attr => $value ) {
			if ( ! empty( $value ) ) {
				$value       = ( 'href' === $attr ) ? esc_url( $value ) : esc_attr( $value );
				$attributes .= ' ' . $attr . '="' . $value . '"';
			}
		}

		$title   = apply_filters( 'the_title', $item->title, $item->ID ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core WordPress filter, same as Walker_Nav_Menu.
		$output .= '<div class="topsytap-link-row">';
		$output .= '<a' . $attributes . '>' . $this->link_inner( $item, $title, (int) $depth ) . '</a>';

		if ( $has_children ) {
			$output .= '<button type="button" class="topsytap-submenu-toggle" aria-expanded="false" aria-label="' . esc_attr__( 'Toggle Submenu', 'topsytap' ) . '">';
			$output .= '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>';
			$output .= '</button>';
		}
		$output .= '</div>';

		if ( $has_template ) {
			$panel_class = 'topsytap-mega-menu-panel' . ( 'full' === TopsyTap_Mega_Menu_Admin::item_width( $item->ID ) ? ' topsytap-mega-panel-full' : '' );
			$output .= '<div class="' . esc_attr( $panel_class ) . '">';
			$output .= \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $template_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$output .= '</div>';
		} elseif ( $has_columns ) {
			$output .= $this->render_columns_panel( $args, $item, $columns_children );
			$this->suppress_children = true;
		}
	}

	/**
	 * Link content for a normal (non-panel) item: the item image
	 * above or beside the title when one is set. Hover-position
	 * images only appear inside the columns panel, and top-level
	 * images are the panel side image, so neither prints here.
	 */
	private function link_inner( $item, $title, $depth ) {
		if ( $depth < 1 ) {
			return esc_html( $title );
		}
		$image_id = TopsyTap_Mega_Menu_Admin::item_image_id( $item->ID );
		$position = TopsyTap_Mega_Menu_Admin::item_image_position( $item->ID );
		if ( 0 === $image_id || 'hover' === $position ) {
			return esc_html( $title );
		}
		$img = wp_get_attachment_image( $image_id, 'medium', false, [
			'class' => 'topsytap-menu-item-img ' . sanitize_html_class( 'topsytap-menu-item-img-' . $position ),
			'alt'   => $title,
		] );
		if ( '' === $img ) {
			return esc_html( $title );
		}
		return '<span class="topsytap-menu-link-with-img ' . esc_attr( sanitize_html_class( 'topsytap-img-' . $position ) ) . '">' . $img . '<span class="topsytap-menu-link-text">' . esc_html( $title ) . '</span></span>';
	}

	/**
	 * Direct children of a menu item, from the menu being rendered.
	 *
	 * @param object|null $args    wp_nav_menu args (carries the menu).
	 * @param int         $item_id Parent menu item id.
	 * @return array Menu item objects in menu order.
	 */
	private function menu_children( $args, $item_id ) {
		$menu = ( $args && ! empty( $args->menu ) ) ? $args->menu : null;
		if ( ! $menu ) {
			return [];
		}
		$menu_id = is_object( $menu ) ? (int) $menu->term_id : 0;
		if ( ! isset( $this->children_map[ $menu_id ] ) ) {
			$map   = [];
			$items = wp_get_nav_menu_items( $menu );
			if ( is_array( $items ) ) {
				foreach ( $items as $menu_item ) {
					$map[ (int) $menu_item->menu_item_parent ][] = $menu_item;
				}
			}
			$this->children_map[ $menu_id ] = $map;
		}
		return $this->children_map[ $menu_id ][ (int) $item_id ] ?? [];
	}

	/**
	 * The Built-in columns panel: one column per child that has its
	 * own children (heading + links), childless children grouped
	 * into one simple link list column, and the featured/side image
	 * area on the right when a side image or hover images exist.
	 */
	private function render_columns_panel( $args, $item, $children ) {
		$columns   = [];
		$simple    = [];
		$hover     = []; // [ [image_id, url, title], ... ] in menu order.
		foreach ( $children as $child ) {
			$grandchildren = $this->menu_children( $args, $child->ID );
			$this->collect_hover_image( $child, $hover );
			if ( empty( $grandchildren ) ) {
				$simple[] = $child;
				continue;
			}
			$links = [];
			foreach ( $grandchildren as $grandchild ) {
				$this->collect_hover_image( $grandchild, $hover );
				$links[] = [ $grandchild, false ];
				// Deeper levels flatten into the same column, indented.
				foreach ( $this->descendants( $args, $grandchild->ID ) as $deep ) {
					$this->collect_hover_image( $deep, $hover );
					$links[] = [ $deep, true ];
				}
			}
			$columns[] = [ 'heading' => $child, 'links' => $links ];
		}
		if ( ! empty( $simple ) ) {
			$simple_links = [];
			foreach ( $simple as $simple_item ) {
				$simple_links[] = [ $simple_item, false ];
			}
			$columns[] = [ 'heading' => null, 'links' => $simple_links ];
		}

		$side_image_id = TopsyTap_Mega_Menu_Admin::item_image_id( $item->ID );
		$has_images    = $side_image_id > 0 || ! empty( $hover );
		// "Image with Mega Menu" switch: OFF is the normal mega
		// menu (clean columns, no image area, no hover swap).
		$has_featured  = $has_images && TopsyTap_Mega_Menu_Admin::item_image_enabled( $item->ID, $has_images );
		$default_id    = $side_image_id > 0 ? $side_image_id : ( $hover[0][0] ?? 0 );
		$default_url   = $side_image_id > 0 ? $item->url : ( $hover[0][1] ?? $item->url );
		$default_title = $side_image_id > 0 ? $item->title : ( $hover[0][2] ?? $item->title );

		$panel_class = 'topsytap-mega-menu-panel topsytap-mega-panel-columns'
			. ( 'full' === TopsyTap_Mega_Menu_Admin::item_width( $item->ID ) ? ' topsytap-mega-panel-full' : '' )
			. ( $has_featured ? ' topsytap-mega-has-featured' : '' );

		$html  = '<div class="' . esc_attr( $panel_class ) . '">';
		$html .= '<div class="topsytap-mega-columns" style="--topsytap-mega-cols:' . esc_attr( max( 1, count( $columns ) ) ) . ';">';
		foreach ( $columns as $column ) {
			$html .= '<div class="topsytap-mega-column">';
			if ( $column['heading'] ) {
				$html .= $this->panel_link( $column['heading'], 'topsytap-mega-column-heading', null, $has_featured );
			}
			$html .= '<ul class="topsytap-mega-column-links">';
			foreach ( $column['links'] as $link_entry ) {
				$link_class = 'topsytap-mega-column-link' . ( $link_entry[1] ? ' topsytap-mega-deep-link' : '' );
				// Links keep their category image on hover unless
				// they carry an image of their own.
				$html .= '<li>' . $this->panel_link( $link_entry[0], $link_class, $column['heading'], $has_featured ) . '</li>';
			}
			$html .= '</ul></div>';
		}
		$html .= '</div>';

		if ( $has_featured && $default_id > 0 ) {
			$img = wp_get_attachment_image( $default_id, 'large', false, [
				'class' => 'topsytap-mega-featured-img is-active',
				'alt'   => $default_title,
			] );
			if ( '' !== $img ) {
				// Second stacked layer: the script crossfades
				// between the two on category hover.
				$img .= '<img class="topsytap-mega-featured-img topsytap-mega-featured-img-alt" alt="" aria-hidden="true">';
				$html .= '<a class="topsytap-mega-featured" href="' . esc_url( $default_url ? $default_url : '#' ) . '"'
					. ' data-topsytap-default-image="' . esc_url( wp_get_attachment_image_url( $default_id, 'large' ) ) . '"'
					. ' data-topsytap-default-url="' . esc_url( $default_url ? $default_url : '#' ) . '"'
					. ' data-topsytap-default-title="' . esc_attr( $default_title ) . '">'
					. $img
					. '<span class="topsytap-mega-featured-caption">' . esc_html( $default_title ) . '</span>'
					. '</a>';
			}
		}

		$html .= '</div>';
		return $html;
	}

	/**
	 * All descendants of an item below the grandchild level, in
	 * menu order, for flattening into a column.
	 */
	private function descendants( $args, $item_id ) {
		$out = [];
		foreach ( $this->menu_children( $args, $item_id ) as $child ) {
			$out[] = $child;
			$out   = array_merge( $out, $this->descendants( $args, $child->ID ) );
		}
		return $out;
	}

	private function collect_hover_image( $item, &$hover ) {
		// Inside the columns panel every item image is a hover
		// image for the right-side area (0.0.33): columns stay
		// clean, so saved above/beside values migrate to hover
		// behaviour here. Above/beside still print in a standard
		// dropdown and the mobile drawer via link_inner().
		$image_id = TopsyTap_Mega_Menu_Admin::item_image_id( $item->ID );
		if ( $image_id > 0 ) {
			$hover[] = [ $image_id, $item->url, $item->title ];
		}
	}

	/**
	 * One link inside the columns panel. Columns stay clean: no
	 * image ever prints inside a menu item here. When "Image with
	 * Mega Menu" is on, the item image (or the inherited category
	 * image) rides along as data attributes and hovering the link
	 * crossfades the slim right-side image to it.
	 *
	 * @param object      $item       Menu item.
	 * @param string      $class      Link class.
	 * @param object|null $inherit    Category heading to inherit an image from.
	 * @param bool        $with_image Whether the image area is enabled.
	 */
	private function panel_link( $item, $class, $inherit = null, $with_image = false ) {
		$data = '';
		if ( $with_image ) {
			$image_id = TopsyTap_Mega_Menu_Admin::item_image_id( $item->ID );
			$source   = $item;
			if ( 0 === $image_id && $inherit ) {
				$image_id = TopsyTap_Mega_Menu_Admin::item_image_id( $inherit->ID );
				$source   = $inherit;
			}
			if ( $image_id > 0 ) {
				$data = ' data-topsytap-mega-image="' . esc_url( wp_get_attachment_image_url( $image_id, 'large' ) ) . '"'
					. ' data-topsytap-mega-title="' . esc_attr( $source->title ) . '"'
					. ' data-topsytap-mega-url="' . esc_url( $source->url ? $source->url : '#' ) . '"';
			}
		}

		$target   = ! empty( $item->target ) ? ' target="' . esc_attr( $item->target ) . '"' : '';
		$rel_value = self::link_rel( $item );
		$rel       = '' !== $rel_value ? ' rel="' . esc_attr( $rel_value ) . '"' : '';

		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $item->url ? $item->url : '#' ) . '"' . $target . $rel . $data . '>' . esc_html( $item->title ) . '</a>';
	}

}
