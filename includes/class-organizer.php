<?php
/**
 * Accessible menu presentation; native WordPress authorization is unchanged.
 *
 * @package AlharthiwebAdminOrganizer
 */

namespace Alharthiweb\AdminOrganizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Core navigation presentation and backward-compatible settings. */
final class Organizer {
	const OPTION      = 'mao_admin_organizer';
	const PAGE        = 'mao-admin-organizer';
	const SYSTEM_PAGE = 'mao-system-tools';
	/**
	 * Settings page hook.
	 *
	 * @var string
	 */
	private static $screen = '';
	/**
	 * Original permitted menu records.
	 *
	 * @var array
	 */
	private static $original = array();
	/**
	 * Grouped permitted menu records.
	 *
	 * @var array
	 */
	private static $items = array();
	/**
	 * Current user layout.
	 *
	 * @var array
	 */
	private static $layout = array();
	/**
	 * Permitted child shortcuts in each group.
	 *
	 * @var array
	 */
	private static $child_items = array();

	/**
	 * Register the edition hooks.
	 *
	 * @return void
	 */
	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menus' ), 99 );
		add_action( 'admin_init', array( __CLASS__, 'settings_register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_head', array( __CLASS__, 'organize' ), PHP_INT_MAX );
		add_action( 'admin_bar_menu', array( __CLASS__, 'recovery_link' ), 95 );
		add_filter( 'plugin_action_links_' . plugin_basename( ALHWAO_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * Check the supported site-administration context.
	 *
	 * @return bool
	 */
	public static function supported() {
		return ! is_network_admin() && ! is_user_admin();
	}

	/**
	 * Read normalized backward-compatible settings.
	 *
	 * @return array
	 */
	public static function settings() {
		$stored = get_option( self::OPTION, null );
		$value  = is_array( $stored ) ? $stored : array();
		return array(
			'enabled'           => ! isset( $value['enabled'] ) || in_array( $value['enabled'], array( true, 1, '1' ), true ),
			'modes'             => self::clean_modes( $value['modes'] ?? array() ),
			'submenu_modes'     => self::clean_modes( $value['submenu_modes'] ?? array(), array( '__parent', 'main', 'system' ) ),
			'submenu_defaults'  => isset( $value['submenu_defaults'] ) ? (int) $value['submenu_defaults'] : ( is_array( $stored ) ? 0 : 1 ),
			'soft_sidebar'      => isset( $value['soft_sidebar'] ) && in_array( $value['soft_sidebar'], array( true, 1, '1' ), true ),
			'use_site_language' => Language::use_site_language(),
			'group_name'        => self::text( $value['group_name'] ?? __( 'Site tools', 'alharthiweb-admin-organizer' ) ),
			// Existing installations retain their previous implicit Dashboard choice.
			'defaults_version'  => isset( $value['defaults_version'] ) ? (int) $value['defaults_version'] : ( is_array( $stored ) ? 1 : 2 ),
		);
	}

	/**
	 * Sanitize a short human-readable label.
	 *
	 * @param mixed $value Value to validate.
	 *
	 * @return string
	 */
	public static function text( $value ) {
		return is_string( $value ) ? mb_substr( sanitize_text_field( $value ), 0, 60 ) : '';
	}

	/**
	 * Validate legacy SHA256 menu keys and placement values.
	 *
	 * @param mixed $modes Modes.
	 * @param array $allowed Allowed targets.
	 *
	 * @return array
	 */
	public static function clean_modes( $modes, $allowed = array( 'main', 'system' ) ) {
		$clean = array();
		foreach ( is_array( $modes ) ? array_slice( $modes, 0, 1000, true ) : array() as $key => $mode ) {
			if ( is_string( $key ) && preg_match( '/^[a-f0-9]{64}$/D', $key ) && in_array( $mode, $allowed, true ) ) {
				$clean[ $key ] = $mode;
			}
		}
		return $clean;
	}

	/**
	 * Return the stable legacy menu identifier.
	 *
	 * @param string $slug Slug.
	 *
	 * @return string
	 */
	public static function key( $slug ) {
		return hash( 'sha256', $slug );
	}

	/**
	 * Match the native admin menu renderer's HTML ID normalization.
	 *
	 * @param string $id Native menu hook ID.
	 * @return string
	 */
	public static function dom_id( $id ) {
		return preg_replace( '/[^a-zA-Z0-9_:.]/', '-', $id );
	}

	/**
	 * Choose a default while preserving legacy installations.
	 *
	 * @param string $slug Slug.
	 * @param int    $version Version.
	 *
	 * @return string
	 */
	public static function default_mode( $slug, $version = 2 ) {
		if ( 0 === $version ) {
			return 'main';
		}
		$technical = array( 'themes.php', 'plugins.php', 'users.php', 'tools.php', 'options-general.php', 'profile.php' );
		if ( 1 === $version ) {
			$technical[] = 'index.php';
		}
		return in_array( $slug, $technical, true ) ? 'system' : 'main';
	}

	/**
	 * Resolve a saved menu choice or its versioned default.
	 *
	 * @param string $slug Slug.
	 * @param array  $settings Settings.
	 *
	 * @return string
	 */
	public static function mode( $slug, $settings ) {
		return $settings['modes'][ self::key( $slug ) ] ?? self::default_mode( $slug, $settings['defaults_version'] );
	}

	/**
	 * Register the existing Settings API contract.
	 *
	 * @return void
	 */
	public static function settings_register() {
		register_setting(
			'mao_organizer_settings',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Merge validated input without removing unavailable menu choices.
	 *
	 * @param mixed $input Submitted settings.
	 *
	 * @return array
	 */
	public static function sanitize( $input ) {
		$old = get_option( self::OPTION, array() );
		$old = is_array( $old ) ? $old : array();
		if ( ! current_user_can( 'manage_options' ) || ! is_array( $input ) ) {
			return $old;
		}
		$current = self::settings();
		// Preserve unknown legacy keys and choices for inactive or inaccessible menus.
		$old['enabled']          = isset( $input['enabled'] ) && in_array( $input['enabled'], array( true, 1, '1' ), true );
		$old['modes']            = array_merge( $current['modes'], self::clean_modes( $input['modes'] ?? array() ) );
		$old['submenu_modes']    = array_merge( $current['submenu_modes'], self::clean_modes( $input['submenu_modes'] ?? array(), array( '__parent', 'main', 'system' ) ) );
		$old['submenu_defaults'] = $current['submenu_defaults'];
		$old['soft_sidebar']     = isset( $input['soft_sidebar'] ) && in_array( $input['soft_sidebar'], array( true, 1, '1' ), true );
		// The retired language preference stays intact in legacy data; own UI is English.
		$old['group_name'] = self::text( $input['group_name'] ?? $current['group_name'] );
		if ( '' === $old['group_name'] ) {
			$old['group_name'] = __( 'Site tools', 'alharthiweb-admin-organizer' );
		}
		$old['defaults_version'] = $current['defaults_version'];
		return $old;
	}

	/**
	 * Resolve the current user presentation layout.
	 *
	 * @return array
	 */
	public static function layout() {
		$s = self::settings();
		return apply_filters(
			'alhwao_layout',
			array(
				'groups'           => array( 'system' => $s['group_name'] ),
				'map'              => $s['modes'],
				'submenu_map'      => $s['submenu_modes'],
				'submenu_defaults' => $s['submenu_defaults'],
				'defaults_version' => $s['defaults_version'],
			)
		);
	}

	/**
	 * Return a stable group page slug.
	 *
	 * @param string $id Id.
	 *
	 * @return string
	 */
	public static function group_slug( $id ) {
		return 'system' === $id ? self::SYSTEM_PAGE : 'alhwao-group-' . $id;
	}

	/**
	 * Register permitted settings and group pages.
	 *
	 * @return void
	 */
	public static function menus() {
		if ( ! self::supported() ) {
			return;
		}
		self::$screen = add_options_page( __( 'Admin Organizer', 'alharthiweb-admin-organizer' ), __( 'Admin Organizer', 'alharthiweb-admin-organizer' ), 'manage_options', self::PAGE, array( __CLASS__, 'render' ) );
		if ( ! self::settings()['enabled'] ) {
			return;
		}
		self::$layout = self::layout();
		foreach ( self::$layout['groups'] as $id => $label ) {
			add_menu_page(
				$label,
				$label,
				'read',
				self::group_slug( $id ),
				static function () use ( $id ) {
					Organizer::group_page( $id );
				},
				'dashicons-category',
				99
			);
		}
	}

	/**
	 * Identify a native sidebar separator.
	 *
	 * @param array $item Native WordPress menu record.
	 *
	 * @return bool
	 */
	public static function separator( $item ) {
		return false !== strpos( $item[4] ?? '', 'wp-menu-separator' );
	}

	/**
	 * Check a menu record and its existing capability.
	 *
	 * @param array $item Native WordPress menu record.
	 *
	 * @return bool
	 */
	public static function eligible( $item ) {
		return is_array( $item ) && isset( $item[0], $item[1], $item[2] ) && is_string( $item[2] ) && '' !== $item[2] && ! self::separator( $item ) && self::SYSTEM_PAGE !== $item[2] && 0 !== strpos( $item[2], 'alhwao-group-' ) && current_user_can( $item[1] );
	}

	/**
	 * Describe permitted menus without changing their records.
	 *
	 * @return array
	 */
	public static function catalog() {
		global $menu;
		$rows = array();
		foreach ( self::$original ? self::$original : (array) $menu as $item ) {
			if ( self::eligible( $item ) ) {
				$label                         = trim( wp_strip_all_tags( preg_replace( '/<span\b[^>]*>.*?<\/span>/is', '', $item[0] ) ) );
				$rows[ self::key( $item[2] ) ] = array(
					'slug'  => $item[2],
					'label' => $label ? $label : wp_strip_all_tags( $item[2] ),
				);
			}
		}
		return $rows;
	}

	/**
	 * Reorder existing menus without changing authorization or submenus.
	 *
	 * @return void
	 */
	public static function organize() {
		global $menu;
		if ( ! self::supported() || ! is_array( $menu ) ) {
			return;
		}
		self::$original = $menu;
		if ( ! self::settings()['enabled'] ) {
			return;
		}
		$layout            = self::$layout;
		$headers           = array();
		$direct            = array();
		self::$items       = array_fill_keys( array_keys( $layout['groups'] ), array() );
		self::$child_items = array_fill_keys( array_keys( $layout['groups'] ), array() );
		$children          = array();
		foreach ( Submenus::catalog() as $key => $row ) {
			$target = Submenus::target( $key, $row, $layout );
			if ( '__parent' === $target || ( 'main' !== $target && ! isset( $layout['groups'][ $target ] ) ) ) {
				continue;
			}
			$children[] = array(
				'id'       => 'alhwao-child-' . $key,
				'parentId' => $row['parent_id'],
				'url'      => $row['url'],
				'group'    => $target,
			);
			if ( isset( self::$child_items[ $target ] ) ) {
				self::$child_items[ $target ][] = $row;
			}
		}
		foreach ( $menu as $item ) {
			$header = array_search( $item[2] ?? '', array_map( array( __CLASS__, 'group_slug' ), array_keys( $layout['groups'] ) ), true );
			if ( false !== $header ) {
				$headers[ array_keys( $layout['groups'] )[ $header ] ] = $item;
				continue;
			}
			$group = 'main';
			if ( self::eligible( $item ) ) {
				$group = $layout['map'][ self::key( $item[2] ) ] ?? self::default_mode( $item[2], $layout['defaults_version'] );
			}
			if ( isset( self::$items[ $group ] ) && self::eligible( $item ) ) {
				$item[4]                 = trim( ( $item[4] ?? '' ) . ' alhwao-member alhwao-group-' . $group );
				self::$items[ $group ][] = $item;
			} else {
				// Keep meaningful native separators between remaining direct entries.
				if ( self::separator( $item ) && ( ! $direct || self::separator( end( $direct ) ) ) ) {
					continue;
				}
				$direct[] = $item;
			}
		}
		while ( $direct && self::separator( end( $direct ) ) ) {
			array_pop( $direct );
		}
		$config = array();
		foreach ( $layout['groups'] as $id => $label ) {
			if ( ( empty( self::$items[ $id ] ) && empty( self::$child_items[ $id ] ) ) || ! isset( $headers[ $id ] ) ) {
				continue;
			}
			$header    = $headers[ $id ];
			$header[4] = ( $header[4] ?? '' ) . ' alhwao-header';
			$header[0] = esc_html( $label ) . '<span class="alhwao-count" lang="en" aria-hidden="true">' . ( count( self::$items[ $id ] ) + count( self::$child_items[ $id ] ) ) . '</span>';
			$direct[]  = $header;
			$direct    = array_merge( $direct, self::$items[ $id ] );
			$config[]  = array(
				'id'       => $id,
				'headerId' => self::dom_id( $header[5] ?? '' ),
				'itemIds'  => array_map( array( __CLASS__, 'dom_id' ), array_values( array_filter( array_column( self::$items[ $id ], 5 ) ) ) ),
			);
		}
		$menu = $direct; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Intentional native menu presentation ordering; capabilities and submenu registry remain intact.
		wp_add_inline_script(
			'alhwao-sidebar',
			'window.AlhwaoSidebar=' . wp_json_encode(
				array(
					'groups'     => $config,
					'submenus'   => $children,
					'storageKey' => 'alhwao-open-v13-' . md5( admin_url() . '|' . get_current_user_id() ),
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
			) . ';',
			'before'
		);
	}

	/**
	 * Load local assets only on supported admin screens.
	 *
	 * @param string $hook Hook.
	 *
	 * @return void
	 */
	public static function assets( $hook ) {
		if ( ! self::supported() ) {
			return;
		}
		$base = plugin_dir_url( ALHWAO_FILE );
		if ( self::settings()['enabled'] ) {
			wp_enqueue_style( 'alhwao-sidebar', $base . 'assets/sidebar.css', array(), ALHWAO_VERSION );
			wp_enqueue_script( 'alhwao-sidebar', $base . 'assets/sidebar.js', array( 'common' ), ALHWAO_VERSION, true );
		}
		if ( self::settings()['soft_sidebar'] ) {
			wp_enqueue_style( 'alhwao-appearance', $base . 'assets/appearance.css', array(), ALHWAO_VERSION );
		}
		if ( self::$screen === $hook ) {
			wp_enqueue_style( 'alhwao-settings', $base . 'assets/settings.css', array(), ALHWAO_VERSION );
			wp_enqueue_script( 'alhwao-settings', $base . 'assets/settings.js', array(), ALHWAO_VERSION, true );
			wp_localize_script(
				'alhwao-settings',
				'AlhwaoSettings',
				array(
					'unsaved'  => __( 'Unsaved changes', 'alharthiweb-admin-organizer' ),
					'saved'    => __( 'All changes saved', 'alharthiweb-admin-organizer' ),
					'direct'   => __( 'Direct access', 'alharthiweb-admin-organizer' ),
					'__parent' => __( 'Keep with parent', 'alharthiweb-admin-organizer' ),
					'empty'    => __( 'No menus in this group.', 'alharthiweb-admin-organizer' ),
				)
			);
		}
	}

	/**
	 * Scope optional styling to supported site administration only.
	 *
	 * @param string $classes Existing body classes.
	 * @return string
	 */
	public static function body_class( $classes ) {
		return self::supported() && self::settings()['soft_sidebar'] ? $classes . ' alhwao-soft-sidebar' : $classes;
	}

	/**
	 * Keep the administrator recovery link outside collapsible groups.
	 *
	 * @param \WP_Admin_Bar $bar WordPress admin toolbar.
	 *
	 * @return void
	 */
	public static function recovery_link( $bar ) {
		if ( is_admin() && self::supported() && current_user_can( 'manage_options' ) ) {
			$bar->add_node(
				array(
					'id'    => 'alhwao-recovery',
					'title' => __( 'Organize menus', 'alharthiweb-admin-organizer' ),
					'href'  => admin_url( 'options-general.php?page=' . self::PAGE ),
				)
			);
		}
	}

	/**
	 * Add the native Plugins screen settings shortcut.
	 *
	 * @param array $links Links.
	 *
	 * @return array
	 */
	public static function action_links( $links ) {
		if ( current_user_can( 'manage_options' ) ) {
			array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'alharthiweb-admin-organizer' ) . '</a>' );
		}
		return $links;
	}

	/**
	 * Render capability-filtered shortcuts when a group page is opened.
	 *
	 * @param string $id Id.
	 *
	 * @return void
	 */
	public static function group_page( $id ) {
		if ( ! current_user_can( 'read' ) ) {
			wp_die( esc_html__( 'You cannot access this page.', 'alharthiweb-admin-organizer' ) );
		}
		global $submenu;
		echo '<div class="wrap" lang="' . esc_attr( Language::use_site_language() ? str_replace( '_', '-', get_user_locale() ) : 'en' ) . '"><h1 dir="auto">' . esc_html( self::$layout['groups'][ $id ] ?? '' ) . '</h1><p>' . esc_html__( 'Choose a section to continue. Your existing permissions still apply.', 'alharthiweb-admin-organizer' ) . '</p><ul>';
		foreach ( self::$items[ $id ] ?? array() as $item ) {
			if ( ! self::eligible( $item ) ) {
				continue;
			}
			$target = $item[2];
			foreach ( $submenu[ $target ] ?? array() as $child ) {
				if ( isset( $child[1], $child[2] ) && current_user_can( $child[1] ) ) {
					$target = $child[2];
					break;
				}
			}
			$url   = menu_page_url( $target, false );
			$url   = $url ? $url : ( preg_match( '#^https?://#i', $target ) ? $target : admin_url( $target ) );
			$label = trim( wp_strip_all_tags( $item[0] ) );
			echo '<li><a class="button" href="' . esc_url( $url ) . '">' . esc_html( $label ? $label : $item[2] ) . '</a></li>';
		}
		foreach ( self::$child_items[ $id ] ?? array() as $row ) {
			echo '<li><a class="button" href="' . esc_url( $row['url'] ) . '">' . esc_html( $row['parent_label'] . ': ' . $row['label'] ) . '</a></li>';
		}
		echo '</ul></div>';
	}

	/**
	 * Render the protected settings screen.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot change these settings.', 'alharthiweb-admin-organizer' ) );
		}
        if ( More_Plugins::selected() ) {
            More_Plugins::render();
            return;
        }
		$s = self::settings();
		?>
		<div class="wrap alhwao-settings" lang="<?php echo esc_attr( Language::use_site_language() ? str_replace( '_', '-', get_user_locale() ) : 'en' ); ?>">
			<header class="alhwao-intro"><span class="alhwao-eyebrow">ALHARTHIWEB</span><h1><?php esc_html_e( 'A clearer menu for your clients', 'alharthiweb-admin-organizer' ); ?></h1><p><?php esc_html_e( 'Keep everyday work in view. Put site tools in an easy-to-find group.', 'alharthiweb-admin-organizer' ); ?></p></header>
			<?php More_Plugins::link(); ?>
			<?php settings_errors( self::OPTION ); ?>
			<?php do_action( 'alhwao_edition_notice' ); ?>
			<form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post" id="alhwao-settings-form" class="alhwao-editor" data-alhwao-unsaved>
				<?php settings_fields( 'mao_organizer_settings' ); ?>
				<div class="alhwao-controls">
					<section class="alhwao-card"><h2><?php esc_html_e( 'Your default menu', 'alharthiweb-admin-organizer' ); ?></h2>
					<label class="alhwao-switch"><input type="checkbox" name="mao_admin_organizer[enabled]" value="1" <?php checked( $s['enabled'] ); ?>> <?php esc_html_e( 'Organize the sidebar', 'alharthiweb-admin-organizer' ); ?></label>
					<p class="description"><?php esc_html_e( 'Turn off and save to restore the usual sidebar while keeping your choices.', 'alharthiweb-admin-organizer' ); ?></p>
					<label for="alhwao-group-name"><?php esc_html_e( 'Group name', 'alharthiweb-admin-organizer' ); ?></label><input type="text" dir="auto" maxlength="60" id="alhwao-group-name" name="mao_admin_organizer[group_name]" value="<?php echo esc_attr( $s['group_name'] ); ?>" required>
					</section>
					<details class="alhwao-card"><summary><?php esc_html_e( 'Sidebar appearance', 'alharthiweb-admin-organizer' ); ?></summary><p><label><input type="checkbox" name="mao_admin_organizer[soft_sidebar]" value="1" <?php checked( $s['soft_sidebar'] ); ?>> <?php esc_html_e( 'Use softer sidebar styling', 'alharthiweb-admin-organizer' ); ?></label></p><p class="description"><?php esc_html_e( 'A calm, light sidebar with gentle borders, rounded items and clearer spacing. Works independently of menu organization. Turn off and save to restore your WordPress color scheme.', 'alharthiweb-admin-organizer' ); ?></p></details>
					<div class="alhwao-save"><?php submit_button( __( 'Save menu', 'alharthiweb-admin-organizer' ), 'primary', 'submit', false ); ?><span id="alhwao-save-state" role="status"></span></div>
					<section class="alhwao-card"><h2><?php esc_html_e( 'Choose where menus appear', 'alharthiweb-admin-organizer' ); ?></h2>
					<div class="alhwao-toolbar alhwao-js-only" hidden><label for="alhwao-search"><?php esc_html_e( 'Find a menu', 'alharthiweb-admin-organizer' ); ?></label><input type="search" id="alhwao-search" autocomplete="off"><div class="alhwao-actions"><button type="button" class="button" data-alhwao-preset="recommended"><?php esc_html_e( 'Recommended layout', 'alharthiweb-admin-organizer' ); ?></button><button type="button" class="button" data-alhwao-preset="main"><?php esc_html_e( 'Show main menus directly', 'alharthiweb-admin-organizer' ); ?></button></div></div>
					<?php foreach ( self::catalog() as $key => $row ) : ?>
						<div class="alhwao-row" data-label="<?php echo esc_attr( $row['label'] ); ?>" data-default="<?php echo esc_attr( self::default_mode( $row['slug'] ) ); ?>"><label for="alhwao-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $row['label'] ); ?></label><select id="alhwao-<?php echo esc_attr( $key ); ?>" name="mao_admin_organizer[modes][<?php echo esc_attr( $key ); ?>]"><option value="main" <?php selected( self::mode( $row['slug'], $s ), 'main' ); ?>><?php esc_html_e( 'Direct access', 'alharthiweb-admin-organizer' ); ?></option><option value="system" <?php selected( self::mode( $row['slug'], $s ), 'system' ); ?>><?php echo esc_html( $s['group_name'] ); ?></option></select></div>
						<?php Submenus::controls( $key, $s['submenu_modes'], array( 'system' => $s['group_name'] ), $s['submenu_defaults'] ); ?>
					<?php endforeach; ?>
					<p id="alhwao-empty" hidden><?php esc_html_e( 'No matching menus.', 'alharthiweb-admin-organizer' ); ?></p><p class="description"><?php esc_html_e( 'New plugin menus stay visible. Submenus and access permissions are preserved.', 'alharthiweb-admin-organizer' ); ?></p></section>
				</div>
				<aside class="alhwao-card alhwao-preview alhwao-js-only" hidden aria-label="<?php esc_attr_e( 'Menu preview', 'alharthiweb-admin-organizer' ); ?>"><h2><?php esc_html_e( 'Menu preview', 'alharthiweb-admin-organizer' ); ?></h2><p class="description"><?php esc_html_e( 'Preview of your visible menus. Save to apply. Role layouts may differ.', 'alharthiweb-admin-organizer' ); ?></p><div id="alhwao-preview-items"></div></aside>
			</form>
			<?php do_action( 'alhwao_layout_editor', self::catalog() ); ?>
			<details class="alhwao-card alhwao-help"><summary><?php esc_html_e( 'Recovery, privacy and keyboard help', 'alharthiweb-admin-organizer' ); ?></summary><p><?php esc_html_e( 'Use Organize menus in the top toolbar or Settings on the Plugins screen to return here. Turn organization off and save for immediate recovery. Deactivation restores native navigation and retains settings.', 'alharthiweb-admin-organizer' ); ?></p><p><?php esc_html_e( 'Groups respond to Enter, Space and Escape. Without JavaScript, groups stay expanded and their headings open shortcut pages; submenu links remain with their original parents. Network administration is unchanged.', 'alharthiweb-admin-organizer' ); ?></p><p><?php esc_html_e( 'Menu settings stay in this WordPress site. Optional Freemius account connection and usage sharing use the consent screen; choose Skip to use Free without connecting. Group open state is stored only for the current browser session. Organization never grants or removes access.', 'alharthiweb-admin-organizer' ); ?></p></details>
		</div>
		<?php
	}
}
