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
 * Every menu item can carry an image. On a top-level item it is the
 * side image of the columns panel. On items inside the panel the
 * image can sit above the link, beside the link, or feed the
 * hover-synced featured area on the right of the panel: hovering a
 * link swaps the featured image, its caption and its link target.
 * Images are always clickable to the item URL.
 *
 * @package AuraHF
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuraHF_Mega_Menu_Admin {

	/** Meta keys written by this screen; uninstall removes them all. */
	const META_KEYS = [
		'_ahf_mega_mode',
		'_ahf_mega_template_id',
		'_ahf_mega_width',
		'_ahf_mega_image_id',
		'_ahf_mega_image_position',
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
			'ahf-admin-mega-menu',
			AHF_URL . 'assets/js/admin-mega-menu.js',
			[ 'jquery' ],
			AHF_VERSION,
			true
		);
	}

	/**
	 * Effective mode for an item. Items saved before 0.0.31 have no
	 * mode meta; a chosen template means template mode, so existing
	 * mega menus render exactly as before.
	 */
	public static function item_mode( $item_id ) {
		$mode = get_post_meta( $item_id, '_ahf_mega_mode', true );
		if ( in_array( $mode, [ 'none', 'template', 'columns' ], true ) ) {
			return $mode;
		}
		return absint( get_post_meta( $item_id, '_ahf_mega_template_id', true ) ) > 0 ? 'template' : 'none';
	}

	public static function item_width( $item_id ) {
		return 'full' === get_post_meta( $item_id, '_ahf_mega_width', true ) ? 'full' : 'contained';
	}

	/**
	 * Image attachment id for an item, or 0 when none or the
	 * attachment is gone / not an image.
	 */
	public static function item_image_id( $item_id ) {
		$image_id = absint( get_post_meta( $item_id, '_ahf_mega_image_id', true ) );
		if ( $image_id > 0 && wp_attachment_is_image( $image_id ) ) {
			return $image_id;
		}
		return 0;
	}

	public static function item_image_position( $item_id ) {
		$position = get_post_meta( $item_id, '_ahf_mega_image_position', true );
		return in_array( $position, [ 'above', 'beside', 'hover' ], true ) ? $position : 'above';
	}

	/**
	 * AuraHF fields inside each menu item on Appearance > Menus.
	 * Top-level items get the mode, template, width and side image;
	 * items below them get an image and where it sits.
	 */
	public function render_mega_menu_fields( $item_id, $item, $depth, $args ) {
		$image_id = self::item_image_id( $item_id );
		$thumb    = $image_id > 0 ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';

		if ( 0 === (int) $depth ) {
			$mode              = self::item_mode( $item_id );
			$width             = self::item_width( $item_id );
			$selected_template = absint( get_post_meta( $item_id, '_ahf_mega_template_id', true ) );
			$templates         = get_posts( [
				'post_type'      => 'elementor_library',
				'posts_per_page' => 100,
				'post_status'    => 'publish',
			] );
			?>
			<div class="field-ahf-mega-menu description description-wide" style="margin-top:8px; padding:10px; background:#f8fafc; border-left:3px solid #2563eb;">
				<p style="margin:0 0 8px;">
					<label for="edit-menu-item-ahf-mega-mode-<?php echo esc_attr( $item_id ); ?>">
						<strong><?php esc_html_e( 'AuraHF Mega Menu:', 'aura-hf' ); ?></strong><br>
						<select class="ahf-mega-mode-select" id="edit-menu-item-ahf-mega-mode-<?php echo esc_attr( $item_id ); ?>" name="menu-item-ahf-mega-mode[<?php echo esc_attr( $item_id ); ?>]" style="width:100%; margin-top:4px;">
							<option value="none" <?php selected( $mode, 'none' ); ?>><?php esc_html_e( 'None (standard dropdown)', 'aura-hf' ); ?></option>
							<option value="columns" <?php selected( $mode, 'columns' ); ?>><?php esc_html_e( 'Built-in columns (from this menu)', 'aura-hf' ); ?></option>
							<option value="template" <?php selected( $mode, 'template' ); ?>><?php esc_html_e( 'Elementor template', 'aura-hf' ); ?></option>
						</select>
					</label>
				</p>
				<p data-ahf-mega-row="template" style="margin:0 0 8px;">
					<label for="edit-menu-item-ahf-mega-<?php echo esc_attr( $item_id ); ?>">
						<?php esc_html_e( 'Elementor template:', 'aura-hf' ); ?><br>
						<select id="edit-menu-item-ahf-mega-<?php echo esc_attr( $item_id ); ?>" name="menu-item-ahf-mega[<?php echo esc_attr( $item_id ); ?>]" style="width:100%; margin-top:4px;">
							<option value="0"><?php esc_html_e( '— Choose a template —', 'aura-hf' ); ?></option>
							<?php foreach ( $templates as $template ) : ?>
								<option value="<?php echo esc_attr( $template->ID ); ?>" <?php selected( $selected_template, $template->ID ); ?>>
									<?php echo esc_html( $template->post_title ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</label>
				</p>
				<p data-ahf-mega-row="width" style="margin:0 0 8px;">
					<label for="edit-menu-item-ahf-mega-width-<?php echo esc_attr( $item_id ); ?>">
						<?php esc_html_e( 'Panel width:', 'aura-hf' ); ?><br>
						<select id="edit-menu-item-ahf-mega-width-<?php echo esc_attr( $item_id ); ?>" name="menu-item-ahf-mega-width[<?php echo esc_attr( $item_id ); ?>]" style="width:100%; margin-top:4px;">
							<option value="contained" <?php selected( $width, 'contained' ); ?>><?php esc_html_e( 'Contained', 'aura-hf' ); ?></option>
							<option value="full" <?php selected( $width, 'full' ); ?>><?php esc_html_e( 'Full width of header', 'aura-hf' ); ?></option>
						</select>
					</label>
				</p>
				<div data-ahf-mega-row="image">
					<?php $this->render_image_picker( $item_id, $image_id, $thumb, __( 'Side image (right side of the columns panel, clickable):', 'aura-hf' ) ); ?>
					<p style="margin:6px 0 0; color:#64748b;">
						<?php esc_html_e( 'Built-in columns uses this menu itself: each child with sub-items becomes a column. Give sub-items their own image below and set it to "Hover featured image" to make this side image change while hovering links.', 'aura-hf' ); ?>
					</p>
				</div>
			</div>
			<?php
			return;
		}

		$position = self::item_image_position( $item_id );
		?>
		<div class="field-ahf-mega-image description description-wide" style="margin-top:8px; padding:10px; background:#f8fafc; border-left:3px solid #94a3b8;">
			<?php $this->render_image_picker( $item_id, $image_id, $thumb, __( 'AuraHF menu image (clickable):', 'aura-hf' ) ); ?>
			<p style="margin:8px 0 0;">
				<label for="edit-menu-item-ahf-mega-image-position-<?php echo esc_attr( $item_id ); ?>">
					<?php esc_html_e( 'Image position:', 'aura-hf' ); ?><br>
					<select id="edit-menu-item-ahf-mega-image-position-<?php echo esc_attr( $item_id ); ?>" name="menu-item-ahf-mega-image-position[<?php echo esc_attr( $item_id ); ?>]" style="width:100%; margin-top:4px;">
						<option value="above" <?php selected( $position, 'above' ); ?>><?php esc_html_e( 'Above the link', 'aura-hf' ); ?></option>
						<option value="beside" <?php selected( $position, 'beside' ); ?>><?php esc_html_e( 'Beside the link', 'aura-hf' ); ?></option>
						<option value="hover" <?php selected( $position, 'hover' ); ?>><?php esc_html_e( 'Hover featured image (Built-in columns panel)', 'aura-hf' ); ?></option>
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
		$input_id = 'edit-menu-item-ahf-mega-image-' . $item_id;
		?>
		<p style="margin:0;">
			<label for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $label ); ?></label><br>
			<img class="ahf-mega-image-preview" src="<?php echo esc_url( $thumb ); ?>" alt="" style="max-width:120px; height:auto; margin:6px 0; border-radius:6px;<?php echo $thumb ? '' : ' display:none;'; ?>">
			<input type="hidden" id="<?php echo esc_attr( $input_id ); ?>" name="menu-item-ahf-mega-image[<?php echo esc_attr( $item_id ); ?>]" value="<?php echo esc_attr( $image_id ); ?>">
			<br>
			<button type="button" class="button ahf-mega-image-choose" data-target="<?php echo esc_attr( $input_id ); ?>"><?php esc_html_e( 'Choose image', 'aura-hf' ); ?></button>
			<button type="button" class="button ahf-mega-image-remove" data-target="<?php echo esc_attr( $input_id ); ?>"<?php echo $image_id > 0 ? '' : ' style="display:none;"'; ?>><?php esc_html_e( 'Remove', 'aura-hf' ); ?></button>
		</p>
		<?php
	}

	/**
	 * Save the AuraHF mega menu fields. The Menus screen nonce and
	 * capability are verified by core before this hook fires; the
	 * capability is checked again here and every value is
	 * allowlisted or cast before it is stored.
	 */
	public function save_mega_menu_fields( $menu_id, $menu_item_db_id ) {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- core verifies the nav menu nonce before wp_update_nav_menu_item.
		if ( isset( $_POST['menu-item-ahf-mega-mode'][ $menu_item_db_id ] ) ) {
			$mode = sanitize_key( wp_unslash( $_POST['menu-item-ahf-mega-mode'][ $menu_item_db_id ] ) );
			if ( in_array( $mode, [ 'template', 'columns' ], true ) ) {
				update_post_meta( $menu_item_db_id, '_ahf_mega_mode', $mode );
			} else {
				delete_post_meta( $menu_item_db_id, '_ahf_mega_mode' );
			}
		}

		if ( isset( $_POST['menu-item-ahf-mega'][ $menu_item_db_id ] ) ) {
			$template_id = absint( wp_unslash( $_POST['menu-item-ahf-mega'][ $menu_item_db_id ] ) );
			if ( $template_id > 0 ) {
				update_post_meta( $menu_item_db_id, '_ahf_mega_template_id', $template_id );
			} else {
				delete_post_meta( $menu_item_db_id, '_ahf_mega_template_id' );
			}
		}

		if ( isset( $_POST['menu-item-ahf-mega-width'][ $menu_item_db_id ] ) ) {
			$width = sanitize_key( wp_unslash( $_POST['menu-item-ahf-mega-width'][ $menu_item_db_id ] ) );
			if ( 'full' === $width ) {
				update_post_meta( $menu_item_db_id, '_ahf_mega_width', 'full' );
			} else {
				delete_post_meta( $menu_item_db_id, '_ahf_mega_width' );
			}
		}

		if ( isset( $_POST['menu-item-ahf-mega-image'][ $menu_item_db_id ] ) ) {
			$image_id = absint( wp_unslash( $_POST['menu-item-ahf-mega-image'][ $menu_item_db_id ] ) );
			if ( $image_id > 0 && wp_attachment_is_image( $image_id ) ) {
				update_post_meta( $menu_item_db_id, '_ahf_mega_image_id', $image_id );
			} else {
				delete_post_meta( $menu_item_db_id, '_ahf_mega_image_id' );
			}
		}

		if ( isset( $_POST['menu-item-ahf-mega-image-position'][ $menu_item_db_id ] ) ) {
			$position = sanitize_key( wp_unslash( $_POST['menu-item-ahf-mega-image-position'][ $menu_item_db_id ] ) );
			if ( in_array( $position, [ 'beside', 'hover' ], true ) ) {
				update_post_meta( $menu_item_db_id, '_ahf_mega_image_position', $position );
			} else {
				delete_post_meta( $menu_item_db_id, '_ahf_mega_image_position' );
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}
}

class AuraHF_Nav_Walker extends Walker_Nav_Menu {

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

		$mode        = ( 0 === (int) $depth ) ? AuraHF_Mega_Menu_Admin::item_mode( $item->ID ) : 'none';
		$template_id = ( 'template' === $mode ) ? absint( get_post_meta( $item->ID, '_ahf_mega_template_id', true ) ) : 0;
		$has_template = ( $template_id > 0 && 'publish' === get_post_status( $template_id ) && class_exists( '\Elementor\Plugin' ) );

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
			$classes[] = 'ahf-has-mega-menu';
			$classes[] = $has_columns ? 'ahf-mega-columns' : 'ahf-mega-template';
			if ( 'full' === AuraHF_Mega_Menu_Admin::item_width( $item->ID ) ) {
				$classes[] = 'ahf-mega-full';
			}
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
		$output .= '<a' . $attributes . '>' . $this->link_inner( $item, $title, (int) $depth ) . '</a>';

		if ( $has_children ) {
			$output .= '<button type="button" class="ahf-submenu-toggle" aria-expanded="false" aria-label="' . esc_attr__( 'Toggle Submenu', 'aura-hf' ) . '">';
			$output .= '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>';
			$output .= '</button>';
		}
		$output .= '</div>';

		if ( $has_template ) {
			$panel_class = 'ahf-mega-menu-panel' . ( 'full' === AuraHF_Mega_Menu_Admin::item_width( $item->ID ) ? ' ahf-mega-panel-full' : '' );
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
		$image_id = AuraHF_Mega_Menu_Admin::item_image_id( $item->ID );
		$position = AuraHF_Mega_Menu_Admin::item_image_position( $item->ID );
		if ( 0 === $image_id || 'hover' === $position ) {
			return esc_html( $title );
		}
		$img = wp_get_attachment_image( $image_id, 'medium', false, [
			'class' => 'ahf-menu-item-img ahf-menu-item-img-' . $position,
			'alt'   => $title,
		] );
		if ( '' === $img ) {
			return esc_html( $title );
		}
		return '<span class="ahf-menu-link-with-img ahf-img-' . esc_attr( $position ) . '">' . $img . '<span class="ahf-menu-link-text">' . esc_html( $title ) . '</span></span>';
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

		$side_image_id = AuraHF_Mega_Menu_Admin::item_image_id( $item->ID );
		$has_featured  = $side_image_id > 0 || ! empty( $hover );
		$default_id    = $side_image_id > 0 ? $side_image_id : ( $hover[0][0] ?? 0 );
		$default_url   = $side_image_id > 0 ? $item->url : ( $hover[0][1] ?? $item->url );
		$default_title = $side_image_id > 0 ? $item->title : ( $hover[0][2] ?? $item->title );

		$panel_class = 'ahf-mega-menu-panel ahf-mega-panel-columns'
			. ( 'full' === AuraHF_Mega_Menu_Admin::item_width( $item->ID ) ? ' ahf-mega-panel-full' : '' )
			. ( $has_featured ? ' ahf-mega-has-featured' : '' );

		$html  = '<div class="' . esc_attr( $panel_class ) . '">';
		$html .= '<div class="ahf-mega-columns" style="--ahf-mega-cols:' . esc_attr( max( 1, count( $columns ) ) ) . ';">';
		foreach ( $columns as $column ) {
			$html .= '<div class="ahf-mega-column">';
			if ( $column['heading'] ) {
				$html .= $this->panel_link( $column['heading'], 'ahf-mega-column-heading' );
			}
			$html .= '<ul class="ahf-mega-column-links">';
			foreach ( $column['links'] as $link_entry ) {
				$link_class = 'ahf-mega-column-link' . ( $link_entry[1] ? ' ahf-mega-deep-link' : '' );
				$html .= '<li>' . $this->panel_link( $link_entry[0], $link_class ) . '</li>';
			}
			$html .= '</ul></div>';
		}
		$html .= '</div>';

		if ( $has_featured && $default_id > 0 ) {
			$img = wp_get_attachment_image( $default_id, 'large', false, [
				'class' => 'ahf-mega-featured-img',
				'alt'   => $default_title,
			] );
			if ( '' !== $img ) {
				$html .= '<a class="ahf-mega-featured" href="' . esc_url( $default_url ? $default_url : '#' ) . '"'
					. ' data-ahf-default-image="' . esc_url( wp_get_attachment_image_url( $default_id, 'large' ) ) . '"'
					. ' data-ahf-default-url="' . esc_url( $default_url ? $default_url : '#' ) . '"'
					. ' data-ahf-default-title="' . esc_attr( $default_title ) . '">'
					. $img
					. '<span class="ahf-mega-featured-caption">' . esc_html( $default_title ) . '</span>'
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
		if ( 'hover' !== AuraHF_Mega_Menu_Admin::item_image_position( $item->ID ) ) {
			return;
		}
		$image_id = AuraHF_Mega_Menu_Admin::item_image_id( $item->ID );
		if ( $image_id > 0 ) {
			$hover[] = [ $image_id, $item->url, $item->title ];
		}
	}

	/**
	 * One link inside the columns panel. Above/beside images print
	 * with the link (the whole link, image included, is clickable);
	 * hover images ride along as data attributes for the featured
	 * area swap.
	 */
	private function panel_link( $item, $class ) {
		$image_id = AuraHF_Mega_Menu_Admin::item_image_id( $item->ID );
		$position = AuraHF_Mega_Menu_Admin::item_image_position( $item->ID );

		$data = '';
		if ( $image_id > 0 && 'hover' === $position ) {
			$data = ' data-ahf-mega-image="' . esc_url( wp_get_attachment_image_url( $image_id, 'large' ) ) . '"'
				. ' data-ahf-mega-title="' . esc_attr( $item->title ) . '"';
		}

		$target = ! empty( $item->target ) ? ' target="' . esc_attr( $item->target ) . '"' : '';
		$rel    = ! empty( $item->xfn ) ? ' rel="' . esc_attr( $item->xfn ) . '"' : '';

		$inner = esc_html( $item->title );
		if ( $image_id > 0 && 'hover' !== $position ) {
			$img = wp_get_attachment_image( $image_id, 'medium', false, [
				'class' => 'ahf-menu-item-img ahf-menu-item-img-' . $position,
				'alt'   => $item->title,
			] );
			if ( '' !== $img ) {
				$inner = '<span class="ahf-menu-link-with-img ahf-img-' . esc_attr( $position ) . '">' . $img
					. '<span class="ahf-menu-link-text">' . esc_html( $item->title ) . '</span></span>';
			}
		}

		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $item->url ? $item->url : '#' ) . '"' . $target . $rel . $data . '>' . $inner . '</a>';
	}
}
