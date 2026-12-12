<?php
/**
 * Escaped form field HTML for the settings screen.
 *
 * @package CodeThem\JuiceLinks
 */

declare(strict_types=1);

namespace CodeThem\JuiceLinks\Admin;

use CodeThem\JuiceLinks\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Builds fully escaped input HTML bound to the plugin option.
 */
final class Fields {

	/**
	 * Constructor.
	 *
	 * @param array<string, bool|int|string> $values Current settings.
	 */
	public function __construct( private readonly array $values ) {}

	/**
	 * Shared id/name attributes for a setting.
	 *
	 * @param string $key Setting key.
	 */
	private function attributes( string $key ): string {
		return sprintf( 'id="%s" name="%s"', esc_attr( 'juicelinks-' . $key ), esc_attr( Settings::OPTION . '[' . $key . ']' ) );
	}

	/**
	 * Checkbox field HTML.
	 *
	 * @param string $key   Setting key.
	 * @param string $label Label text.
	 */
	public function checkbox( string $key, string $label ): string {
		return sprintf(
			'<label><input type="checkbox" %s value="1"%s> %s</label>',
			$this->attributes( $key ),
			checked( (bool) $this->values[ $key ], true, false ),
			esc_html( $label )
		);
	}

	/**
	 * Number field HTML.
	 *
	 * @param string $key   Setting key.
	 * @param string $label Label text.
	 * @param int    $min   Minimum value.
	 */
	public function number( string $key, string $label, int $min = 0 ): string {
		return sprintf(
			'<label><input type="number" class="small-text" %s value="%d" min="%d" step="1"> %s</label>',
			$this->attributes( $key ),
			(int) $this->values[ $key ],
			$min,
			esc_html( $label )
		);
	}

	/**
	 * Text field HTML.
	 *
	 * @param string $key   Setting key.
	 * @param string $label Accessible label.
	 */
	public function text( string $key, string $label ): string {
		return sprintf(
			'<input type="text" class="large-text" %s value="%s" aria-label="%s">',
			$this->attributes( $key ),
			esc_attr( (string) $this->values[ $key ] ),
			esc_attr( $label )
		);
	}

	/**
	 * Textarea field HTML.
	 *
	 * @param string $key   Setting key.
	 * @param string $label Accessible label.
	 */
	public function textarea( string $key, string $label ): string {
		return sprintf(
			'<textarea class="large-text code" rows="10" %s aria-label="%s">%s</textarea>',
			$this->attributes( $key ),
			esc_attr( $label ),
			esc_textarea( (string) $this->values[ $key ] )
		);
	}
}
