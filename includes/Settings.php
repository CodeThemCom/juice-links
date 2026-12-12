<?php
/**
 * Plugin settings: defaults, sanitizing and migration.
 *
 * @package CodeThem\JuiceLinks
 */

declare(strict_types=1);

namespace CodeThem\JuiceLinks;

defined( 'ABSPATH' ) || exit;

/**
 * Stores all settings in a single option.
 */
final class Settings {

	public const OPTION = 'juicelinks_settings';

	/**
	 * Option used by the original "SEO Internal Links" plugin.
	 */
	public const LEGACY_OPTION = 'SEOLinks';

	public const DEFAULTS = array(
		'post'                           => true,
		'postself'                       => false,
		'page'                           => true,
		'pageself'                       => false,
		'comment'                        => false,
		'excludeheading'                 => true,
		'lposts'                         => true,
		'lpages'                         => true,
		'lcats'                          => false,
		'ltags'                          => false,
		'ignore'                         => 'about',
		'ignorepost'                     => 'contact',
		'maxlinks'                       => 3,
		'maxsingle'                      => 1,
		'maxsingleurl'                   => 1,
		'minusage'                       => 1,
		'customkey'                      => '',
		'customkey_preventduplicatelink' => false,
		'nofolo'                         => false,
		'blanko'                         => false,
		'onlysingle'                     => true,
		'casesens'                       => false,
		'allowfeed'                      => false,
	);

	/**
	 * Current settings merged over defaults.
	 *
	 * @return array<string, bool|int|string>
	 */
	public static function get(): array {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? array_intersect_key( $saved, self::DEFAULTS ) : array();

		return array_merge( self::DEFAULTS, $saved );
	}

	/**
	 * Sanitize callback for register_setting().
	 *
	 * Missing checkbox keys mean "unchecked".
	 *
	 * @param mixed $input Raw (already unslashed) input.
	 * @return array<string, bool|int|string>
	 */
	public static function sanitize( mixed $input ): array {
		$input = is_array( $input ) ? $input : array();
		$clean = array();

		foreach ( self::DEFAULTS as $key => $default ) {
			$value = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? $input[ $key ] : null;

			$clean[ $key ] = match ( true ) {
				is_bool( $default ) => ! empty( $value ),
				is_int( $default )  => null === $value || '' === $value ? $default : absint( $value ),
				'customkey' === $key => sanitize_textarea_field( (string) $value ),
				default             => implode( ', ', KeywordParser::split_list( sanitize_text_field( (string) $value ) ) ),
			};
		}

		$clean['minusage'] = max( 1, (int) $clean['minusage'] );

		return $clean;
	}

	/**
	 * Activation: import settings from "SEO Internal Links" once, then remove
	 * its option. Otherwise make sure our option exists.
	 */
	public static function migrate(): void {
		$legacy = get_option( self::LEGACY_OPTION );

		if ( is_array( $legacy ) && ! self::exists() ) {
			add_option( self::OPTION, self::sanitize( self::map_legacy( $legacy ) ) );
		}

		if ( false !== $legacy ) {
			delete_option( self::LEGACY_OPTION );
		}

		if ( ! self::exists() ) {
			add_option( self::OPTION, self::DEFAULTS );
		}
	}

	/**
	 * Whether our option is stored. Passing a default bypasses the default
	 * registered through register_setting(), so a missing option is detected.
	 */
	public static function exists(): bool {
		return null !== get_option( self::OPTION, null );
	}

	/**
	 * Convert legacy values ('on' / '' strings, slashed text) to our types.
	 *
	 * @param array<string, mixed> $legacy Legacy option value.
	 * @return array<string, bool|int|string>
	 */
	private static function map_legacy( array $legacy ): array {
		$mapped = array();

		foreach ( self::DEFAULTS as $key => $default ) {
			if ( ! array_key_exists( $key, $legacy ) ) {
				$mapped[ $key ] = $default;
				continue;
			}

			$value = $legacy[ $key ];

			$mapped[ $key ] = match ( true ) {
				is_bool( $default ) => in_array( $value, array( 'on', true, 1, '1' ), true ),
				is_int( $default )  => absint( $value ),
				default             => stripslashes( (string) $value ),
			};
		}

		return $mapped;
	}
}
