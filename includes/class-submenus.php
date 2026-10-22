<?php
/**
 * Presentation of permitted native store submenus, without route registration.
 *
 * @package AlharthiwebAdminOrganizer
 */

namespace Alharthiweb\AdminOrganizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Discover real WooCommerce, Marketing and Analytics entries. */
final class Submenus {
	/**
	 * Keep the Orders placement stable across WooCommerce storage modes.
	 *
	 * @param string $parent_slug Registered parent.
	 * @param string $slug Registered native route.
	 * @return string
	 */
	public static function key( $parent_slug, $slug ) {
		if ( 'woocommerce' === $parent_slug && 'wc-orders' === $slug ) {
			$slug = 'edit.php?post_type=shop_order';
		}
		return Organizer::key( 'submenu|' . $parent_slug . '|' . $slug );
	}

	/**
	 * Resolve the native destination using WordPress registration first.
	 *
	 * @param string $slug Registered native route.
	 * @return string
	 */
	public static function url( $slug ) {
		if ( preg_match( '#^https?://#i', $slug ) ) {
			return $slug;
		}
		// Core file routes are already complete; menu_page_url expects a page slug.
		$file = strtok( $slug, '?' );
		if ( preg_match( '/^[a-z0-9_-]+\.php$/i', $file ) && is_file( ABSPATH . 'wp-admin/' . $file ) ) {
			return admin_url( $slug );
		}
		$url = menu_page_url( $slug, false );
		if ( $url ) {
			// That API returns HTML-escaped output; browser route matching needs a URL.
			return html_entity_decode( $url, ENT_QUOTES, 'UTF-8' );
		}
		return admin_url( 'admin.php?page=' . $slug );
	}

	/**
	 * Describe only registered and permitted native children with visible parents.
	 *
	 * @return array
	 */
	public static function catalog() {
		global $menu, $submenu;
		$parents = array();
		foreach ( (array) $menu as $item ) {
			// WordPress can display a parent through a permitted child even when
			// the parent's own capability is denied. Check each child below.
			if ( is_array( $item ) && isset( $item[0], $item[2] ) && is_string( $item[2] ) && ! empty( $item[5] ) ) {
				$parents[ $item[2] ] = $item;
			}
		}
		$rows = array();
		// Use visible parent order consistently in the sidebar and settings preview.
		foreach ( array_keys( $parents ) as $parent ) {
			if ( ! isset( $parents[ $parent ] ) || ( ! in_array( $parent, array( 'woocommerce', 'woocommerce-marketing' ), true ) && 0 !== strpos( $parent, 'wc-admin&path=/analytics/' ) ) ) {
				continue;
			}
			foreach ( $submenu[ $parent ] ?? array() as $child ) {
				if ( ! Organizer::eligible( $child ) ) {
					continue;
				}
				$key          = self::key( $parent, $child[2] );
				$rows[ $key ] = array(
					'slug'         => $child[2],
					'parent'       => $parent,
					'parent_key'   => Organizer::key( $parent ),
					'parent_id'    => Organizer::dom_id( $parents[ $parent ][5] ),
					'parent_label' => trim( wp_strip_all_tags( $parents[ $parent ][0] ) ),
					'label'        => trim( wp_strip_all_tags( preg_replace( '/<span\b[^>]*>.*?<\/span>/is', '', $child[0] ) ) ),
					'url'          => self::url( $child[2] ),
				);
			}
		}
		return $rows;
	}

	/**
	 * Choose the operational Orders destination for fresh store installations.
	 *
	 * @param array $row Registered child.
	 * @return string
	 */
	public static function recommended( $row ) {
		return in_array( $row['slug'], array( 'wc-orders', 'edit.php?post_type=shop_order' ), true ) ? 'main' : '__parent';
	}

	/**
	 * Resolve additive choices; existing installations keep native children.
	 *
	 * @param string $key Stable child key.
	 * @param array  $row Registered child.
	 * @param array  $layout Presentation layout.
	 * @return string
	 */
	public static function target( $key, $row, $layout ) {
		return $layout['submenu_map'][ $key ] ?? ( ! empty( $layout['submenu_defaults'] ) ? self::recommended( $row ) : '__parent' );
	}

	/**
	 * Render progressive native-child placement controls under one parent.
	 *
	 * @param string $parent_key Parent hash.
	 * @param array  $choices Saved child choices.
	 * @param array  $groups Group ID and label pairs.
	 * @param int    $defaults Fresh-install submenu default version.
	 * @param string $field Settings field prefix.
	 * @return void
	 */
	public static function controls( $parent_key, $choices, $groups, $defaults = 0, $field = 'mao_admin_organizer[submenu_modes]' ) {
		$rows = array_filter(
			self::catalog(),
			static function ( $row ) use ( $parent_key ) {
				return $row['parent_key'] === $parent_key;
			}
		);
		if ( ! $rows ) {
			return;
		}
		echo '<details class="alhwao-submenus"><summary>' . esc_html__( 'Submenus', 'alharthiweb-admin-organizer' ) . '</summary><p class="description">' . esc_html__( 'Keep each item with its parent, or move it into direct access or a group. Original permissions and destinations still apply.', 'alharthiweb-admin-organizer' ) . '</p>';
		foreach ( $rows as $key => $row ) {
			$target = $choices[ $key ] ?? ( $defaults ? self::recommended( $row ) : '__parent' );
			$id     = 'alhwao-select-' . substr( md5( $field ), 0, 8 ) . '-' . $key;
			$name   = $field . '[' . $key . ']';
			echo '<div class="alhwao-row" data-submenu="1" data-parent="' . esc_attr( $parent_key ) . '" data-label="' . esc_attr( $row['parent_label'] . ': ' . $row['label'] ) . '" data-default="' . esc_attr( self::recommended( $row ) ) . '"><label for="' . esc_attr( $id ) . '" dir="auto">' . esc_html( $row['label'] ) . '</label><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
			echo '<option value="__parent" ' . selected( $target, '__parent', false ) . '>' . esc_html__( 'Keep with parent', 'alharthiweb-admin-organizer' ) . '</option><option value="main" ' . selected( $target, 'main', false ) . '>' . esc_html__( 'Direct access', 'alharthiweb-admin-organizer' ) . '</option>';
			foreach ( $groups as $gid => $label ) {
				echo '<option value="' . esc_attr( $gid ) . '" ' . selected( $target, $gid, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select></div>';
		}
		echo '</details>';
	}
}
