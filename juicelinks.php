<?php
/**
 * Plugin Name:       JuiceLinks
 * Plugin URI:        https://codethem.com/
 * Description:       Spread link juice across your site automatically: JuiceLinks turns keywords into internal links to your posts, pages, categories and tags, with custom keyword lists, link limits, nofollow and new-window controls.
 * Version:           3.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.3
 * Author:            CodeThem
 * Author URI:        https://codethem.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       juicelinks
 * Domain Path:       /languages
 *
 * @package CodeThem\JuiceLinks
 */

/*
 * Copyright 2026 CodeThem (https://codethem.com/)
 *
 * Originally released as "SEO Internal Links", Copyright 2011 Pankaj Jha,
 * which was based on "SEO Smart Links" by freediver.
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 */

declare(strict_types=1);

namespace CodeThem\JuiceLinks;

defined( 'ABSPATH' ) || exit;

define( 'JUICELINKS_VERSION', '3.0.0' );
define( 'JUICELINKS_FILE', __FILE__ );

require_once __DIR__ . '/includes/KeywordParser.php';
require_once __DIR__ . '/includes/Replacer.php';
require_once __DIR__ . '/includes/Settings.php';
require_once __DIR__ . '/includes/Index.php';
require_once __DIR__ . '/includes/Linker.php';
require_once __DIR__ . '/includes/Admin/Fields.php';
require_once __DIR__ . '/includes/Admin/SettingsPage.php';
require_once __DIR__ . '/includes/Plugin.php';

register_activation_hook( __FILE__, Settings::migrate( ... ) );

add_action(
	'plugins_loaded',
	static function (): void {
		( new Plugin( __FILE__ ) )->register();
	}
);
