<?php
/**
 * Settings → JuiceLinks admin screen.
 *
 * @package CodeThem\JuiceLinks
 */

declare(strict_types=1);

namespace CodeThem\JuiceLinks\Admin;

use CodeThem\JuiceLinks\Index;
use CodeThem\JuiceLinks\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the option with the Settings API and renders the form.
 */
final class SettingsPage {

	private const SLUG = 'juicelinks';

	private const GROUP = 'juicelinks';

	/**
	 * Constructor.
	 *
	 * @param string $basename Plugin basename, for the action link.
	 */
	public function __construct( private readonly string $basename ) {}

	/**
	 * Register admin hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', $this->add_page( ... ) );
		add_action( 'admin_init', $this->register_setting( ... ) );
		add_action( 'update_option_' . Settings::OPTION, Index::flush( ... ) );
		add_filter( 'plugin_action_links_' . $this->basename, $this->action_links( ... ) );
	}

	/**
	 * Add the options page.
	 */
	private function add_page(): void {
		add_options_page(
			__( 'JuiceLinks Settings', 'juicelinks' ),
			__( 'JuiceLinks', 'juicelinks' ),
			'manage_options',
			self::SLUG,
			$this->render( ... )
		);
	}

	/**
	 * Register the option.
	 */
	private function register_setting(): void {
		register_setting(
			self::GROUP,
			Settings::OPTION,
			array(
				'type'              => 'object',
				'sanitize_callback' => Settings::sanitize( ... ),
				'default'           => Settings::DEFAULTS,
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Add a "Settings" link on the Plugins screen.
	 *
	 * @param array<string> $links Existing links.
	 * @return array<string>
	 */
	private function action_links( array $links ): array {
		$url = admin_url( 'options-general.php?page=' . self::SLUG );

		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html__( 'Settings', 'juicelinks' ) ) );

		return $links;
	}

	/**
	 * Render the settings form.
	 */
	private function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<p><?php esc_html_e( 'JuiceLinks finds keywords in your posts, pages and comments and links them to matching content on your site. Links are added when content is displayed, so your saved content is never changed.', 'juicelinks' ); ?></p>

			<form action="options.php" method="post">
				<?php settings_fields( self::GROUP ); ?>
				<table class="form-table" role="presentation">
					<?php
					foreach ( $this->rows() as $row ) {
						$this->row( ...$row );
					}
					?>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Form rows: label, field HTML list, optional description.
	 *
	 * @return list<array{0: string, 1: list<string>, 2?: string}>
	 */
	private function rows(): array {
		$f = new Fields( Settings::get() );

		return array(
			array(
				__( 'Add links in', 'juicelinks' ),
				array(
					$f->checkbox( 'post', __( 'Posts', 'juicelinks' ) ),
					$f->checkbox( 'postself', __( 'Allow posts to link to themselves', 'juicelinks' ) ),
					$f->checkbox( 'page', __( 'Pages', 'juicelinks' ) ),
					$f->checkbox( 'pageself', __( 'Allow pages to link to themselves', 'juicelinks' ) ),
					$f->checkbox( 'comment', __( 'Comments (may slow down busy sites)', 'juicelinks' ) ),
				),
			),
			array(
				__( 'Link to', 'juicelinks' ),
				array(
					$f->checkbox( 'lposts', __( 'Posts', 'juicelinks' ) ),
					$f->checkbox( 'lpages', __( 'Pages', 'juicelinks' ) ),
					$f->checkbox( 'lcats', __( 'Categories', 'juicelinks' ) ),
					$f->checkbox( 'ltags', __( 'Tags', 'juicelinks' ) ),
					$f->number( 'minusage', __( 'Only link categories and tags used at least this many times', 'juicelinks' ), 1 ),
				),
				__( 'Matches are based on the post/page title or the category/tag name.', 'juicelinks' ),
			),
			array(
				__( 'Processing', 'juicelinks' ),
				array(
					$f->checkbox( 'onlysingle', __( 'Only process single posts and pages (not the home page or archives)', 'juicelinks' ) ),
					$f->checkbox( 'allowfeed', __( 'Process RSS feeds', 'juicelinks' ) ),
					$f->checkbox( 'casesens', __( 'Case-sensitive matching', 'juicelinks' ) ),
					$f->checkbox( 'excludeheading', __( 'Never link inside headings (h1–h6)', 'juicelinks' ) ),
				),
			),
			array(
				__( 'Ignore posts and pages', 'juicelinks' ),
				array( $f->text( 'ignorepost', __( 'Ignore posts and pages', 'juicelinks' ) ) ),
				__( 'Do not add links on these posts or pages. Comma-separated IDs, slugs or titles.', 'juicelinks' ),
			),
			array(
				__( 'Ignore keywords', 'juicelinks' ),
				array( $f->text( 'ignore', __( 'Ignore keywords', 'juicelinks' ) ) ),
				__( 'Never turn these words or phrases into links. Comma-separated.', 'juicelinks' ),
			),
			array(
				__( 'Custom keywords', 'juicelinks' ),
				array(
					$f->textarea( 'customkey', __( 'Custom keywords', 'juicelinks' ) ),
					$f->checkbox( 'customkey_preventduplicatelink', __( 'Treat keywords on the same line as a group: link only the first one found', 'juicelinks' ) ),
				),
				__( 'One rule per line: comma-separated keywords followed by the target URL, which can be on any site. Example: cars, car, autos, https://example.com/cars/', 'juicelinks' ),
			),
			array(
				__( 'Limits', 'juicelinks' ),
				array(
					$f->number( 'maxlinks', __( 'Maximum different links per post', 'juicelinks' ) ),
					$f->number( 'maxsingle', __( 'Maximum links per keyword', 'juicelinks' ) ),
					$f->number( 'maxsingleurl', __( 'Maximum links to the same URL', 'juicelinks' ) ),
				),
				__( 'Set any limit to 0 for no limit.', 'juicelinks' ),
			),
			array(
				__( 'External links', 'juicelinks' ),
				array(
					$f->checkbox( 'nofolo', __( 'Add rel="nofollow"', 'juicelinks' ) ),
					$f->checkbox( 'blanko', __( 'Open in a new window', 'juicelinks' ) ),
				),
				__( 'Applies to every link in the content that points to another site.', 'juicelinks' ),
			),
		);
	}

	/**
	 * Print one form-table row.
	 *
	 * @param string       $label       Row heading.
	 * @param list<string> $fields      Field HTML, already escaped by the helpers below.
	 * @param string       $description Optional help text.
	 */
	private function row( string $label, array $fields, string $description = '' ): void {
		printf(
			'<tr><th scope="row">%1$s</th><td><fieldset><legend class="screen-reader-text">%1$s</legend>%2$s%3$s</fieldset></td></tr>',
			esc_html( $label ),
			implode( '<br>', $fields ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field helpers.
			'' === $description ? '' : '<p class="description">' . esc_html( $description ) . '</p>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inline.
		);
	}
}
