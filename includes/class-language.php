<?php
/**
 * English product UI; never changes the WordPress locale or authored names.
 *
 * @package AlharthiwebAdminOrganizer
 */

namespace Alharthiweb\AdminOrganizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Keep this product's own strings English without changing other text domains. */
final class Language {
	/** Register domain-only filters early, including the Plugins screen. */
	public static function boot() {
		if ( has_filter( 'gettext_alharthiweb-admin-organizer', array( __CLASS__, 'singular' ) ) ) {
			return;
		}
		add_filter( 'gettext_alharthiweb-admin-organizer', array( __CLASS__, 'singular' ), PHP_INT_MAX, 2 );
		add_filter( 'gettext_with_context_alharthiweb-admin-organizer', array( __CLASS__, 'singular' ), PHP_INT_MAX, 2 );
		add_filter( 'ngettext_alharthiweb-admin-organizer', array( __CLASS__, 'plural' ), PHP_INT_MAX, 4 );
		add_filter( 'ngettext_with_context_alharthiweb-admin-organizer', array( __CLASS__, 'plural' ), PHP_INT_MAX, 4 );
	}

	/**
	 * Retained compatibility API. The owner removed translation opt-in in 1.3.2.
	 *
	 * The legacy stored key is retained without being honored or rewritten.
	 *
	 * @return bool
	 */
	public static function use_site_language() {
		return false;
	}

	/**
	 * Filter only this product's translated strings.
	 *
	 * @param string $translation Translated message.
	 * @param string $original English source message.
	 * @return string
	 */
	public static function singular( $translation, $original ) {
		return $original;
	}

	/**
	 * Select the English source plural for plugin-owned text.
	 *
	 * @param string $translation Translated message.
	 * @param string $single Singular source.
	 * @param string $plural Plural source.
	 * @param int    $number Count.
	 * @return string
	 */
	public static function plural( $translation, $single, $plural, $number ) {
		return 1 === (int) $number ? $single : $plural;
	}
}
