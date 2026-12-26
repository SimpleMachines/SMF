<?php

/**
 * Simple Machines Forum (SMF)
 *
 * @package SMF
 * @author Simple Machines https://www.simplemachines.org
 * @copyright 2026 Simple Machines and individual contributors
 * @license https://www.simplemachines.org/about/smf/license.php BSD
 *
 * @version 3.0 Alpha 5-dev
 */

use SMF\Config;
use SMF\Lang;
use SMF\Theme;
use SMF\Utils;

/**
 * This contains the HTML for the menu bar at the top of the admin center.
 */
if (!function_exists('template_generic_menu_dropdown_above')) {
function template_generic_menu_dropdown_above()
{
	// Which menu are we rendering?
	Utils::$context['cur_menu_id'] = isset(Utils::$context['cur_menu_id']) ? Utils::$context['cur_menu_id'] + 1 : 1;
	$menu_context = &Utils::$context['menu_data_' . Utils::$context['cur_menu_id']];
	$menu_label = isset(Utils::$context['admin_menu_name']) ? Lang::getTxt('admin_center', file: 'General') : (isset(Utils::$context['moderation_menu_name']) ? Lang::getTxt('moderation_center', file: 'ModerationCenter') : '');

	// The menu sits beside the content. On a small screen it folds into one button.
	echo '
	<div class="side_layout">
		<nav id="genericmenu" aria-label="', Lang::getTxt('mobile_generic_menu', ['label' => $menu_label], file: 'General'), '">
			<button type="button" class="button side_toggle" aria-expanded="false" aria-controls="side_nav_', Utils::$context['cur_menu_id'], '">
				', Lang::getTxt('mobile_generic_menu', ['label' => $menu_label], file: 'General'), '
				<span class="menu_icon"></span>
			</button>
			<div class="side_nav" id="side_nav_', Utils::$context['cur_menu_id'], '">';

	// The function is in Admin.template.php, but this template is used elsewhere too.
	if (function_exists('template_admin_quick_search') && isset(Utils::$context['admin_menu_name'])) {
		template_admin_quick_search();
	}

	template_generic_menu($menu_context);

	echo '
			</div>
		</nav>
		<div id="admin_content">';

	// It's possible that some pages have their own tabs they wanna force...
// 	if (!empty(Utils::$context['tabs']))
	template_generic_menu_tabs($menu_context);
}
}

/**
 * Part of the admin layer - used with generic_menu_dropdown_above to close the admin content div.
 */
if (!function_exists('template_generic_menu_dropdown_below')) {
function template_generic_menu_dropdown_below()
{
	echo '
		</div><!-- #admin_content -->
	</div><!-- .side_layout -->';
}
}

/**
 * The template for displaying a menu
 *
 * @param array $menu_context An array of menu information
 */
if (!function_exists('template_generic_menu')) {
function template_generic_menu(&$menu_context)
{
	if (template_menu_position() === 'top') {
		template_generic_menu_top($menu_context);

		return;
	}

	// Long menus keep only the current section open. Short ones can show everything.
	$open_all = array_sum(array_map(fn($section) => count($section['areas'] ?? []), $menu_context['sections'])) <= 16;

	foreach ($menu_context['sections'] as $section_id => $section) {
		echo '
				<details class="side_section section_', $section_id, '"', $open_all || !empty($section['selected']) ? ' open' : '', '>
					<summary>', $section['title'], !empty($section['amt']) ? ' <span class="amt">' . $section['amt'] . '</span>' : '', '</summary>
					<ul>';

		// For every area of this section show a link to that area.
		foreach ($section['areas'] as $i => $area) {
			// Not supposed to be printed?
			if (empty($area['label'])) {
				continue;
			}

			echo '
						<li>
							<a class="', $area['icon_class'], !empty($area['selected']) ? ' chosen' : '', '"', !empty($area['selected']) ? ' aria-current="page"' : '', ' href="', ($area['url'] ?? $menu_context['base_url'] . ';area=' . $i), $menu_context['extra_parameters'], '">', $area['label'], !empty($area['amt']) ? ' <span class="amt">' . $area['amt'] . '</span>' : '', '</a>
						</li>';

			// Its subsections become the tabs above the content.
			if (!empty($area['selected']) && empty(Utils::$context['tabs'])) {
				Utils::$context['tabs'] = $area['subsections'] ?? [];
				Utils::$context['tabs_title'] = $area['label'];
			}
		}

		echo '
					</ul>
				</details>';
	}
}
}

/**
 * The same menu along the top, with drop-downs for the areas and what is in them.
 *
 * @param array $menu_context An array of menu information
 */
if (!function_exists('template_generic_menu_top')) {
function template_generic_menu_top(&$menu_context)
{
	echo '
				<ul class="dropmenu dropdown_menu_', Utils::$context['cur_menu_id'], '">';

	foreach ($menu_context['sections'] as $section) {
		echo '
					<li', !empty($section['areas']) ? ' class="subsections"' : '', '>
						<a', !empty($section['selected']) ? ' class="active"' : '', ' href="', $section['url'], $menu_context['extra_parameters'], '">', $section['title'], !empty($section['amt']) ? ' <span class="amt">' . $section['amt'] . '</span>' : '', '</a>
						<ul>';

		foreach ($section['areas'] as $i => $area) {
			// Not supposed to be printed?
			if (empty($area['label'])) {
				continue;
			}

			$area_url = $area['url'] ?? $menu_context['base_url'] . ';area=' . $i;
			$subsections = !empty($area['hide_subsections']) ? [] : array_filter($area['subsections'] ?? [], fn($sub) => empty($sub['disabled']));

			echo '
							<li', !empty($subsections) ? ' class="subsections"' : '', '>
								<a class="', $area['icon_class'], !empty($area['selected']) ? ' chosen' : '', '" href="', $area_url, $menu_context['extra_parameters'], '">', $area['icon'], $area['label'], !empty($area['amt']) ? ' <span class="amt">' . $area['amt'] . '</span>' : '', '</a>';

			if (!empty($area['selected']) && empty(Utils::$context['tabs'])) {
				Utils::$context['tabs'] = $area['subsections'] ?? [];
				Utils::$context['tabs_title'] = $area['label'];
			}

			if (!empty($subsections)) {
				echo '
								<ul>';

				foreach ($subsections as $sa => $sub) {
					echo '
									<li>
										<a', !empty($sub['selected']) ? ' class="chosen"' : '', ' href="', $sub['url'] ?? $area_url . ';sa=' . $sa, $menu_context['extra_parameters'], '">', $sub['label'], !empty($sub['amt']) ? ' <span class="amt">' . $sub['amt'] . '</span>' : '', '</a>
									</li>';
				}

				echo '
								</ul>';
			}

			echo '
							</li>';
		}

		echo '
						</ul>
					</li>';
	}

	echo '
				</ul>';
}
}

/**
 * The code for displaying the menu
 *
 * @param array $menu_context An array of menu context data
 */
if (!function_exists('template_generic_menu_tabs')) {
function template_generic_menu_tabs(&$menu_context)
{
	// Handy shortcut.
	$tab_context = $menu_context['tab_data'];

	// Some pages have tabs but forget to say so. The side menu does not list what is
	// inside each area, so without this there would be no way to reach them.
	if (empty($tab_context['title']) && !empty(Utils::$context['tabs']) && !empty(Utils::$context['tabs_title'])) {
		$tab_context['title'] = Utils::$context['tabs_title'];
	}

	if (!empty($tab_context['title'])) {
		echo '
					<div class="display_head">';

		// The front page of the admin center lets you choose where the menu goes.
		if (($_REQUEST['action'] ?? '') === 'admin' && ($menu_context['current_area'] ?? '') === 'index') {
			template_menu_switch();
		}

		echo '
						<h2 class="display_title">';

		// Exactly how many tabs do we have?
		if (!empty(Utils::$context['tabs'])) {
			foreach (Utils::$context['tabs'] as $id => $tab) {
				// Can this not be accessed?
				if (!empty($tab['disabled'])) {
					$tab_context['tabs'][$id]['disabled'] = true;
					continue;
				}

				// Did this not even exist - or do we not have a label?
				if (!isset($tab_context['tabs'][$id])) {
					$tab_context['tabs'][$id] = ['label' => $tab['label']];
				} elseif (!isset($tab_context['tabs'][$id]['label'])) {
					$tab_context['tabs'][$id]['label'] = $tab['label'];
				}

				// Has a custom URL defined in the main admin structure?
				if (isset($tab['url']) && !isset($tab_context['tabs'][$id]['url'])) {
					$tab_context['tabs'][$id]['url'] = $tab['url'];
				}

				// Any additional parameters for the url?
				if (isset($tab['add_params']) && !isset($tab_context['tabs'][$id]['add_params'])) {
					$tab_context['tabs'][$id]['add_params'] = $tab['add_params'];
				}

				// Has it been deemed selected?
				if (!empty($tab['is_selected'])) {
					$tab_context['tabs'][$id]['is_selected'] = true;
				}

				// Does it have its own help?
				if (!empty($tab['help'])) {
					$tab_context['tabs'][$id]['help'] = $tab['help'];
				}

				// Is this the last one?
				if (!empty($tab['is_last']) && !isset($tab_context['override_last'])) {
					$tab_context['tabs'][$id]['is_last'] = true;
				}
			}

			// Find the selected tab
			foreach ($tab_context['tabs'] as $sa => $tab) {
				if (!empty($tab['is_selected']) || (isset($menu_context['current_subsection']) && $menu_context['current_subsection'] == $sa)) {
					$selected_tab = $tab;
					$tab_context['tabs'][$sa]['is_selected'] = true;
				}
			}
		}

		// Show an icon and/or a help item?
		if (!empty($selected_tab['icon_class']) || !empty($tab_context['icon_class']) || !empty($selected_tab['icon']) || !empty($tab_context['icon']) || !empty($selected_tab['help']) || !empty($tab_context['help'])) {
			if (!empty($selected_tab['icon_class']) || !empty($tab_context['icon_class'])) {
				echo '
								<span class="', !empty($selected_tab['icon_class']) ? $selected_tab['icon_class'] : $tab_context['icon_class'], ' icon"></span>';
			} elseif (!empty($selected_tab['icon']) || !empty($tab_context['icon'])) {
				echo '
								<img src="', Theme::$current->settings['images_url'], '/icons/', !empty($selected_tab['icon']) ? $selected_tab['icon'] : $tab_context['icon'], '" alt="" class="icon">';
			}

			if (!empty($selected_tab['help']) || !empty($tab_context['help'])) {
				echo '
								<a href="', Config::$scripturl, '?action=helpadmin;help=', !empty($selected_tab['help']) ? $selected_tab['help'] : $tab_context['help'], '" onclick="return reqOverlayDiv(this.href);" class="help"><span class="main_icons help" title="', Lang::getTxt('help', file: 'General'), '"></span></a>';
			}

			echo $tab_context['title'];
		} else {
		echo '
								', $tab_context['title'];
		}

		echo '
						</h2>', !empty($selected_tab['description']) || !empty($tab_context['description']) ? '
						<p>' . (!empty($selected_tab['description']) ? $selected_tab['description'] : $tab_context['description']) . '</p>' : '', '
					</div><!-- .display_head -->';
	}

	// Print out all the items in this tab (if any).
	// What gets drawn below is $tab_context['tabs'], and that is only assembled
	// above when this menu has a title of its own. Utils::$context['tabs'] is
	// set as a side effect of drawing the menu, so it can be full while this
	// one is still empty, which produced an empty menu on those pages.
	// Labels arrive from the loop above, and it only runs over the areas the
	// menu itself knows about, so a page that forces tabs of its own can leave
	// some without one. Those cannot be drawn, so they do not count towards
	// having anything to draw either. Same treatment the areas above get.
	$drawable_tabs = array_filter(
		$tab_context['tabs'] ?? [],
		fn($tab) => empty($tab['disabled']) && !empty($tab['label']),
	);

	if (!empty($drawable_tabs)) {
		echo '
					<nav id="adm_submenus" aria-label="', strip_tags($tab_context['title'] ?? ''), '">
						<ul>';

		foreach ($drawable_tabs as $sa => $tab) {
			echo '
							<li>
								<a', !empty($tab['is_selected']) ? ' class="active" aria-current="page"' : '', ' href="', $tab['url'] ?? $menu_context['base_url'] . ';area=' . $menu_context['current_area'] . ';sa=' . $sa, $menu_context['extra_parameters'], $tab['add_params'] ?? '', '">', $tab['label'], '</a>
							</li>';
		}

		echo '
						</ul>
					</nav><!-- #adm_submenus -->';
	}
}
}

/**
 * Two buttons to put the menu on the left or along the top.
 *
 * The choice is saved for the current member. See theme.js for how. Without
 * scripts they lead to the same option in the member's profile.
 */
if (!function_exists('template_menu_switch')) {
function template_menu_switch()
{
	echo '
						<div class="menu_switch" role="group" aria-label="', Lang::getTxt('look_menu', file: 'ThemeStrings'), '">
							<span>', Lang::getTxt('look_menu', file: 'ThemeStrings'), '</span>';

	foreach (['side', 'top'] as $position) {
		echo '
							<a href="', Config::$scripturl, '?action=profile;area=theme" role="button" data-position="', $position, '" aria-pressed="', template_menu_position() === $position ? 'true' : 'false', '">', Lang::getTxt('look_menu_' . $position, file: 'ThemeStrings'), '</a>';
	}

	echo '
						</div>';
}
}
