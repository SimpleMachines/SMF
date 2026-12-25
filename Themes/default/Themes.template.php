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

use SMF\BrowserDetector;
use SMF\Config;
use SMF\Lang;
use SMF\Theme;
use SMF\Utils;

/**
 * The main sub template - for theme administration.
 */
if (!function_exists('template_main')) {
function template_main()
{
	// Theme install info.
	echo '
		<div class="cat_bar">
			<h3 class="catbg">
				<a href="', Config::$scripturl, '?action=helpadmin;help=themes_manage" onclick="return reqOverlayDiv(this.href);" class="help"><span class="main_icons help" title="', Lang::getTxt('help', file: 'General'), '"></span></a>
				', Lang::getTxt('themeadmin_install_title', file: 'Themes'), '
			</h3>
		</div>
		<div class="information">
			', Lang::getTxt('themeadmin_explain', file: 'Themes'), '
		</div>';

	echo '
		<form action="', Config::$scripturl, '?action=admin;area=theme;sa=admin" method="post" accept-charset="UTF-8">
			<div class="cat_bar">
				<h3 class="catbg">',
					Lang::getTxt('settings', file: 'General'), '
				</h3>
			</div>
			<div class="windowbg">
				<dl class="settings">
					<dt>
						<label for="options-theme_allow"> ', Lang::getTxt('theme_allow', file: 'Themes'), '</label>
					</dt>
					<dd>
						<input type="hidden" value="0" name="options[theme_allow]">
						<input type="checkbox" name="options[theme_allow]" id="options-theme_allow" value="1"', !empty(Config::$modSettings['theme_allow']) ? ' checked' : '', '>
					</dd>
					<dt>
						<label for="known_themes_list">', Lang::getTxt('themeadmin_selectable', file: 'Themes'), '</label>
					</dt>
					<dd>
						<div id="known_themes_list">';

	foreach (Utils::$context['themes'] as $theme) {
		echo '
							<label for="options-known_themes_', $theme['id'], '"><input type="checkbox" name="options[known_themes][]" id="options-known_themes_', $theme['id'], '" value="', $theme['id'], '"', $theme['known'] ? ' checked' : '', '> ', $theme['name'], '</label><br>';
	}

	echo '
						</div>
						<a href="javascript:void(0);" onclick="document.getElementById(\'known_themes_list\').classList.remove(\'hidden\'); document.getElementById(\'known_themes_link\').classList.add(\'hidden\'); return false; " id="known_themes_link" class="hidden button floatnone">', Lang::getTxt('themeadmin_themelist_link', file: 'Themes'), '</a>
						<script>
							document.getElementById("known_themes_list").classList.add(\'hidden\');
							document.getElementById("known_themes_link").classList.remove(\'hidden\');
						</script>
					</dd>
					<dt>
						<label for="theme_guests">', Lang::getTxt('theme_guests', file: 'Themes'), '</label>
					</dt>
					<dd>
						<select name="options[theme_guests]" id="theme_guests">';

	// Put an option for each theme in the select box.
	foreach (Utils::$context['themes'] as $theme) {
		echo '
							<option value="', $theme['id'], '"', Config::$modSettings['theme_guests'] == $theme['id'] ? ' selected' : '', '>', $theme['name'], '</option>';
	}

	echo '
						</select>
						<span class="smalltext pick_theme"><a href="', Config::$scripturl, '?action=themechooser;u=-1;', Utils::$context['session_var'], '=', Utils::$context['session_id'], '" class="button floatnone">', Lang::getTxt('theme_select', file: 'Themes'), '</a></span>
					</dd>
					<dt>
						<label for="theme_reset">', Lang::getTxt('theme_reset', file: 'Themes'), '</label>
					</dt>
					<dd>
						<select name="theme_reset" id="theme_reset">
							<option value="-1" selected>', Lang::getTxt('theme_nochange', file: 'Themes'), '</option>
							<option value="0">', Lang::getTxt('theme_forum_default', file: 'Themes'), '</option>';

	// Same thing, this time for changing the theme of everyone.
	foreach (Utils::$context['themes'] as $theme) {
		echo '
							<option value="', $theme['id'], '">', $theme['name'], '</option>';
	}

	echo '
						</select>
						<span class="smalltext pick_theme"><a href="', Config::$scripturl, '?action=themechooser;u=0;', Utils::$context['session_var'], '=', Utils::$context['session_id'], '" class="button floatnone">', Lang::getTxt('theme_select', file: 'Themes'), '</a></span>
					</dd>
				</dl>
				<input type="submit" name="save" value="' . Lang::getTxt('save', file: 'General') . '" class="button">
				<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
				<input type="hidden" name="', Utils::$context['admin-tm_token_var'], '" value="', Utils::$context['admin-tm_token'], '">
			</div><!-- .windowbg -->
		</form>';

	// Link to simplemachines.org for latest themes and info!
	echo '
		<div class="cat_bar">
			<h3 class="catbg">
				', Lang::getTxt('theme_adding_title', file: 'Themes'), '
			</h3>
		</div>
		<div class="windowbg">
			', Lang::getTxt('theme_adding', file: 'Themes'), '
		</div>';

	// All the install options.
	echo '
		<div id="admin_form_wrapper">
			<div class="cat_bar">
				<h3 class="catbg">
					', Lang::getTxt('theme_install', file: 'Themes'), '
				</h3>
			</div>
			<div class="windowbg">';

	if (Utils::$context['can_create_new']) {
		// From a file.
		echo '
				<fieldset>
					<legend>', Lang::getTxt('theme_install_file', file: 'Themes'), '</legend>
					<form action="', Config::$scripturl, '?action=admin;area=theme;sa=install;do=file" method="post" accept-charset="UTF-8" enctype="multipart/form-data" class="padding">
						<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
						<input type="hidden" name="', Utils::$context['admin-t-file_token_var'], '" value="', Utils::$context['admin-t-file_token'], '">
						<input type="file" name="theme_gz" id="theme_gz" value="theme_gz" size="40" onchange="this.form.copy.disabled = this.value != \'\'; this.form.theme_dir.disabled = this.value != \'\';">
						<input type="submit" name="save_file" value="' . Lang::getTxt('upload', file: 'General') . '" class="button">
					</form>
				</fieldset>';

		// Copied from the default.
		echo '
				<fieldset>
					<legend>', Lang::getTxt('theme_install_new', file: 'Themes'), '</legend>
					<form action="', Config::$scripturl, '?action=admin;area=theme;sa=install;do=copy" method="post" accept-charset="UTF-8" class="padding">
						<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
						<input type="hidden" name="', Utils::$context['admin-t-copy_token_var'], '" value="', Utils::$context['admin-t-copy_token'], '">
						<input type="text" name="copy" id="copy" value="', Utils::$context['new_theme_name'], '" size="40">
						<input type="submit" name="save_copy" value="' . Lang::getTxt('save', file: 'General') . '" class="button">
					</form>
				</fieldset>';
	}

	// From a dir.
	echo '
				<fieldset>
					<legend>', Lang::getTxt('theme_install_dir', file: 'Themes'), '</legend>
					<form action="', Config::$scripturl, '?action=admin;area=theme;sa=install;do=dir" method="post" accept-charset="UTF-8" class="padding">
						<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
						<input type="hidden" name="', Utils::$context['admin-t-dir_token_var'], '" value="', Utils::$context['admin-t-dir_token'], '">
						<input type="text" name="theme_dir" id="theme_dir" value="', Utils::$context['new_theme_dir'], '" size="40">
						<input type="submit" name="save_dir" value="' . Lang::getTxt('save', file: 'General') . '" class="button">
					</form>
				</fieldset>';

	echo '
			</div><!-- .windowbg -->
		</div><!-- #admin_form_wrapper -->';

	echo '
	<script>
		window.smfForum_scripturl = smf_scripturl;
		window.smfForum_sessionid = smf_session_id;
		window.smfForum_sessionvar = smf_session_var;
		window.smfThemes_writable = ', Utils::$context['can_create_new'] ? 'true' : 'false', ';
	</script>';
}
}

/**
 * This lists all themes
 */
if (!function_exists('template_list_themes')) {
function template_list_themes()
{
	// Show a nice confirmation message.
	if (isset($_GET['done'])) {
		echo '
	<div class="infobox">
		', Lang::getTxt('theme_confirmed_' . $_GET['done'], file: 'Themes'), '
	</div>';
	}

	echo '
		<div class="cat_bar">
			<h3 class="catbg">', Lang::getTxt('themeadmin_list_heading', file: 'Themes'), '</h3>
		</div>
		<div class="information">
			', Lang::getTxt('themeadmin_list_tip', file: 'Themes'), '
		</div>
		<form id="admin_form_wrapper" action="', Config::$scripturl, '?action=admin;area=theme;', Utils::$context['session_var'], '=', Utils::$context['session_id'], ';sa=list" method="post" accept-charset="UTF-8">
			<div class="cat_bar">
				<h3 class="catbg">', Lang::getTxt('theme_settings', file: 'Admin'), '</h3>
			</div>
			<br>';

	// Show each theme.... with X for delete, an enable/disable link and a link to their own settings page.
	foreach (Utils::$context['themes'] as $theme) {
		echo '
			<div class="cat_bar">
				<h3 class="catbg">
					<span class="floatleft">
						', $theme['name'] . (!empty($theme['version']) ? ' <em>(' . $theme['version'] . ')</em>' : ''), '
					</span>
					<span class="floatright">
						', (!empty($theme['enable']) || $theme['id'] == 1 ? '<a href="' . Config::$scripturl . '?action=admin;area=theme;th=' . $theme['id'] . ';' . Utils::$context['session_var'] . '=' . Utils::$context['session_id'] . ';sa=list"><span class="main_icons settings"></span></a>' : ''), '';

		// You *cannot* disable/enable/delete the default theme. It's important!
		if ($theme['id'] != 1) {
			// Enable/Disable.
			echo '
						<a href="', Config::$scripturl, '?action=admin;area=theme;sa=enable;th=', $theme['id'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], ';', Utils::$context['admin-tre_token_var'], '=', Utils::$context['admin-tre_token'], '', (!empty($theme['enable']) ? ';disabled' : ''), '" data-confirm="', Lang::getTxt('theme_' . (!empty($theme['enable']) ? 'disable' : 'enable') . '_confirm', file: 'Themes'), '" class="you_sure"><span class="main_icons ', !empty($theme['enable']) ? 'disable' : 'enable', '" title="', Lang::getTxt('theme_' . (!empty($theme['enable']) ? 'disable' : 'enable'), file: 'Themes'), '"></span></a>';

			// Deleting.
			echo '
						<a href="', Config::$scripturl, '?action=admin;area=theme;sa=remove;th=', $theme['id'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], ';', Utils::$context['admin-tr_token_var'], '=', Utils::$context['admin-tr_token'], '" data-confirm="', Lang::getTxt('theme_remove_confirm', file: 'Themes'), '" class="you_sure"><span class="main_icons delete" title="', Lang::getTxt('theme_remove', file: 'Themes'), '"></span></a>';
		}

		echo '
					</span>
				</h3>
			</div><!-- .cat_bar -->
			<div class="windowbg">
				<dl class="settings themes_list">
					<dt>', Lang::getTxt('themeadmin_list_theme_dir', file: 'Themes'), '</dt>
					<dd', $theme['valid_path'] ? '' : ' class="error"', '>', $theme['theme_dir'], $theme['valid_path'] ? '' : ' ' . Lang::getTxt('themeadmin_list_invalid', file: 'Themes'), '</dd>
					<dt>', Lang::getTxt('themeadmin_list_theme_url', file: 'Themes'), '</dt>
					<dd>', $theme['theme_url'], '</dd>
					<dt>', Lang::getTxt('themeadmin_list_images_url', file: 'Themes'), '</dt>
					<dd>', $theme['images_url'], '</dd>
				</dl>
			</div>';
	}

	echo '
			<div class="cat_bar">
				<h3 class="catbg">', Lang::getTxt('themeadmin_list_reset', file: 'Themes'), '</h3>
			</div>
			<div class="windowbg">
				<dl class="settings">
					<dt>
						<label for="reset_dir">', Lang::getTxt('themeadmin_list_reset_dir', file: 'Themes'), '</label>
					</dt>
					<dd>
						<input type="text" name="reset_dir" id="reset_dir" value="', Utils::$context['reset_dir'], '" size="40">
					</dd>
					<dt>
						<label for="reset_url">', Lang::getTxt('themeadmin_list_reset_url', file: 'Themes'), '</label>
					</dt>
					<dd>
						<input type="text" name="reset_url" id="reset_url" value="', Utils::$context['reset_url'], '" size="40">
					</dd>
				</dl>
				<input type="submit" name="save" value="', Lang::getTxt('themeadmin_list_reset_go', file: 'Themes'), '" class="button">
				<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
				<input type="hidden" name="', Utils::$context['admin-tl_token_var'], '" value="', Utils::$context['admin-tl_token'], '">
			</div>
		</form>';
}
}

/**
 * This lets you reset themes
 */
if (!function_exists('template_reset_list')) {
function template_reset_list()
{
	echo '
		<div class="cat_bar">
			<h3 class="catbg">', Lang::getTxt('themeadmin_reset_title', file: 'Admin'), '</h3>
		</div>
		<div class="information">
			', Lang::getTxt('themeadmin_reset_tip', file: 'Themes'), '
		</div>
		<div id="admin_form_wrapper">';

	// Show each theme.... with X for delete and a link to settings.
	foreach (Utils::$context['themes'] as $theme) {
		echo '
			<div class="cat_bar">
				<h3 class="catbg">', $theme['name'], '</h3>
			</div>
			<div class="windowbg">
				<ul>
					<li>
						<a href="', Config::$scripturl, '?action=admin;area=theme;th=', $theme['id'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], ';sa=reset">', Lang::getTxt('themeadmin_reset_defaults', file: 'Themes'), '</a> <em class="smalltext">', Lang::getTxt('themeadmin_reset_defaults_current', [$theme['num_default_options']], file: 'Themes'), '</em>
					</li>
					<li>
						<a href="', Config::$scripturl, '?action=admin;area=theme;th=', $theme['id'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], ';sa=reset;who=1">', Lang::getTxt('themeadmin_reset_members', file: 'Themes'), '</a>
					</li>
					<li>
						<a href="', Config::$scripturl, '?action=admin;area=theme;th=', $theme['id'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], ';sa=reset;who=2;', Utils::$context['admin-stor_token_var'], '=', Utils::$context['admin-stor_token'], '" data-confirm="', Lang::getTxt('themeadmin_reset_remove_confirm', file: 'Themes'), '" class="you_sure">', Lang::getTxt('themeadmin_reset_remove', file: 'Themes'), '</a> <em class="smalltext">', Lang::getTxt('themeadmin_reset_remove_current', [$theme['num_members']], file: 'Themes'), '</em>
					</li>
				</ul>
			</div>';
	}

	echo '
		</div><!-- #admin_form_wrapper -->';
}
}

/**
 * This displays the form for setting theme options
 */
if (!function_exists('template_set_options')) {
function template_set_options()
{
	echo '
		<form action="', Config::$scripturl, '?action=admin;area=theme;th=', Utils::$context['theme_settings']['theme_id'], ';sa=reset" method="post" accept-charset="UTF-8">
			<input type="hidden" name="who" value="', Utils::$context['theme_options_reset'] ? 1 : 0, '">
			<div class="cat_bar">
				<h3 class="catbg">
					', Lang::getTxt(Utils::$context['theme_options_reset'] ? 'themeadmin_reset_options_title' : 'theme_options_title', ['theme' => Utils::$context['theme_settings']['name']], file: 'Themes'), '
				</h3>
			</div>
			<div class="information noup">
				', Lang::getTxt(Utils::$context['theme_options_reset'] ? 'themeadmin_reset_options_info' : 'theme_options_defaults', file: 'Themes'), '
			</div>
			<div class="windowbg noup">
				<dl class="settings">';

	$skeys = array_keys(Utils::$context['options']);
	$first_option_key = array_shift($skeys);
	$titled_section = false;

	foreach (Utils::$context['options'] as $i => $setting) {
		// Just spit out separators and move on
		if (empty($setting) || !is_array($setting)) {
			// Insert a separator (unless this is the first item in the list)
			if ($i !== $first_option_key) {
				echo '
				</dl>
				<hr>
				<dl class="settings">';
			}

			// Should we give a name to this section?
			if (is_string($setting) && !empty($setting)) {
				$titled_section = true;
				echo '
					<dt><strong>' . $setting . '</strong></dt>
					<dd></dd>';
			} else {
			$titled_section = false;
			}

			continue;
		}

		echo '
					<dt>';

		// Show the change option box?
		if (Utils::$context['theme_options_reset']) {
			echo '
						<select name="', !empty($setting['default']) ? 'default_' : '', 'options_master[', $setting['id'], ']" onchange="this.form.options_', $setting['id'], '.disabled = this.selectedIndex != 1;">
							<option value="0" selected>', Lang::getTxt('themeadmin_reset_options_none', file: 'Themes'), '</option>
							<option value="1">', Lang::getTxt('themeadmin_reset_options_change', file: 'Themes'), '</option>
							<option value="2">', Lang::getTxt('themeadmin_reset_options_default', file: 'Themes'), '</option>
						</select>';
		}

		echo '
						<label for="options_', $setting['id'], '">', !$titled_section ? '<strong>' : '', $setting['label'], !$titled_section ? '</strong>' : '', '</label>';

		if (isset($setting['description'])) {
			echo '
						<br>
						<span class="smalltext">', $setting['description'], '</span>';
		}
		echo '
					</dt>';

		// Display checkbox options
		if ($setting['type'] == 'checkbox') {
			echo '
					<dd>
						<input type="hidden" name="' . (!empty($setting['default']) ? 'default_' : '') . 'options[' . $setting['id'] . ']" value="0">
						<input type="checkbox" name="', !empty($setting['default']) ? 'default_' : '', 'options[', $setting['id'], ']" id="options_', $setting['id'], '"', !empty($setting['value']) ? ' checked' : '', Utils::$context['theme_options_reset'] ? ' disabled' : '', ' value="1" class="floatleft">';
		}

		// How about selection lists, we all love them
		elseif ($setting['type'] == 'list') {
			echo '
					<dd>
						<select class="floatleft" name="', !empty($setting['default']) ? 'default_' : '', 'options[', $setting['id'], ']" id="options_', $setting['id'], '"', Utils::$context['theme_options_reset'] ? ' disabled' : '', '>';

			foreach ($setting['options'] as $value => $label) {
				echo '
							<option value="', $value, '"', $value == $setting['value'] ? ' selected' : '', '>', $label, '</option>';
			}

			echo '
						</select>';
		}
		// A textbox it is then
		else {
			echo '
					<dd>';

			if (isset($setting['type']) && $setting['type'] == 'number') {
				$min = isset($setting['min']) ? ' min="' . $setting['min'] . '"' : ' min="0"';
				$max = isset($setting['max']) ? ' max="' . $setting['max'] . '"' : '';
				$step = isset($setting['step']) ? ' step="' . $setting['step'] . '"' : '';

				echo '
						<input type="number"', $min . $max . $step;
			} elseif (isset($setting['type']) && $setting['type'] == 'url') {
				echo '
						<input type="url"';
			} else {
			echo '
						<input type="text"';
			}

			echo ' name="', !empty($setting['default']) ? 'default_' : '', 'options[', $setting['id'], ']" id="options_', $setting['id'], '" value="', $setting['value'], '"', $setting['type'] == 'number' ? ' size="5"' : '', Utils::$context['theme_options_reset'] ? ' disabled' : '', '>';
		}

		// End of this definition, close open dds
		echo '
					</dd>';
	}

	// Close the option page up
	echo '
				</dl>
				<input type="submit" name="submit" value="', Lang::getTxt('save', file: 'General'), '" class="button">
				<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
				<input type="hidden" name="', Utils::$context['admin-sto_token_var'], '" value="', Utils::$context['admin-sto_token'], '">
			</div>
		</form>';
}
}

/**
 * The page for setting and managing theme settings.
 */
if (!function_exists('template_set_settings')) {
function template_set_settings()
{
	echo '
	<div id="admin_form_wrapper">
		<form action="', Config::$scripturl, '?action=admin;area=theme;sa=list;th=', Utils::$context['theme_settings']['theme_id'], '" method="post" accept-charset="UTF-8">
			<div class="cat_bar">
				<h3 class="catbg">
					<a href="', Config::$scripturl, '?action=helpadmin;help=theme_settings" onclick="return reqOverlayDiv(this.href);" class="help"><span class="main_icons help" title="', Lang::getTxt('help', file: 'General'), '"></span></a> ', Lang::getTxt('theme_settings_for', ['theme' => Utils::$context['theme_settings']['name']], file: 'Themes'), '
				</h3>
			</div>
			<div class="windowbg">';

	// @todo Why can't I edit the default theme popup.
	if (Utils::$context['theme_settings']['theme_id'] != 1) {
		echo '
				<div class="title_bar">
					<h3 class="titlebg config_hd">
						', Lang::getTxt('theme_edit', file: 'Themes'), '
					</h3>
				</div>
				<div class="windowbg">
					<ul>
						<li>
							<a href="', Config::$scripturl, '?action=admin;area=theme;th=', Utils::$context['theme_settings']['theme_id'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], ';sa=edit;filename=index.template.php">', Lang::getTxt('theme_edit_index', file: 'Themes'), '</a>
						</li>
						<li>
							<a href="', Config::$scripturl, '?action=admin;area=theme;th=', Utils::$context['theme_settings']['theme_id'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], ';sa=edit;directory=css">', Lang::getTxt('theme_edit_style', file: 'Themes'), '</a>
						</li>
					</ul>
				</div>';
	}

	echo '
				<div class="title_bar">
					<h3 class="titlebg config_hd">
						', Lang::getTxt('theme_url_config', file: 'Themes'), '
					</h3>
				</div>
				<dl class="settings">
					<dt>
						<label for="theme_name">', Lang::getTxt('actual_theme_name', file: 'Themes'), '</label>
					</dt>
					<dd>
						<input type="text" id="theme_name" name="options[name]" value="', Utils::$context['theme_settings']['name'], '" size="32">
					</dd>
					<dt>
						<label for="theme_url">', Lang::getTxt('actual_theme_url', file: 'Themes'), '</label>
					</dt>
					<dd>
						<input type="text" id="theme_url" name="options[theme_url]" value="', Utils::$context['theme_settings']['actual_theme_url'], '" size="50">
					</dd>
					<dt>
						<label for="images_url">', Lang::getTxt('actual_images_url', file: 'Themes'), '</label>
					</dt>
					<dd>
						<input type="text" id="images_url" name="options[images_url]" value="', Utils::$context['theme_settings']['actual_images_url'], '" size="50">
					</dd>
					<dt>
						<label for="theme_dir">', Lang::getTxt('actual_theme_dir', file: 'Themes'), '</label>
					</dt>
					<dd>
						<input type="text" id="theme_dir" name="options[theme_dir]" value="', Utils::$context['theme_settings']['actual_theme_dir'], '" size="50">
					</dd>
				</dl>';

	// Do we allow theme variants?
	if (!empty(Utils::$context['theme_variants'])) {
		echo '
				<div class="title_bar">
					<h3 class="titlebg config_hd">
						', Lang::getTxt('theme_variants', file: 'Themes'), '
					</h3>
				</div>
				<dl class="settings">
					<dt>
						<label for="variant">', Lang::getTxt('theme_variants_default', file: 'Themes'), '</label>
					</dt>
					<dd>
						<select id="variant" name="options[default_variant]" onchange="changeVariant(this.value)">';

		foreach (Utils::$context['theme_variants'] as $key => $variant) {
			echo '
							<option value="', $key, '"', Utils::$context['default_variant'] == $key ? ' selected' : '', '>', $variant['label'], '</option>';
		}

		echo '
						</select>
					</dd>
					<dt>
						<label for="disable_user_variant">', Lang::getTxt('theme_variants_user_disable', file: 'Themes'), '</label>
					</dt>
					<dd>
						<input type="hidden" name="options[disable_user_variant]" value="0">
						<input type="checkbox" name="options[disable_user_variant]" id="disable_user_variant"', !empty(Utils::$context['theme_settings']['disable_user_variant']) ? ' checked' : '', ' value="1">
					</dd>
				</dl>
				<img src="', Utils::$context['theme_variants'][Utils::$context['default_variant']]['thumbnail'], '" id="variant_preview" alt="">';
	}

	// Color modes for the theme?
	if (!empty(Theme::$current->settings['has_dark_mode'])) {
		echo '
				<div class="title_bar">
					<h3 class="titlebg config_hd">
						', Lang::getTxt('theme_colormodes', file: 'Themes'), '
					</h3>
				</div>
				<dl class="settings">
					<dt>
						<label for="colormode">', Lang::getTxt('theme_colormode_default', file: 'Themes'), '</label>
					</dt>
					<dd>
						<select id="colormode" name="options[default_colormode]">';

		foreach (Theme::$current->settings['theme_colormodes'] as $mode) {
			echo '
							<option value="', $mode, '"', (Theme::$current->settings['default_colormode'] ?? '') == $mode ? ' selected' : '', '>', Lang::getTxt('colormode_' . $mode, file: 'Themes'), '</option>';
		}

		echo '
						</select>
					</dd>
					<dt>
						<label for="disable_user_mode">', Lang::getTxt('theme_colormode_user_disable', file: 'Themes'), '</label>
					</dt>
					<dd>
						<input type="hidden" name="options[disable_user_mode]" value="0">
						<input type="checkbox" name="options[disable_user_mode]" id="disable_user_mode"', !empty(Utils::$context['theme_settings']['disable_user_mode']) ? ' checked' : '', ' value="1">
					</dd>
				</dl>';
	}

	echo '
				<div class="title_bar">
					<h3 class="titlebg config_hd">
						', Lang::getTxt('theme_options', file: 'Themes'), '
					</h3>
				</div>
				<dl class="settings">';

	$skeys = array_keys(Utils::$context['settings']);
	$first_setting_key = array_shift($skeys);
	$titled_section = false;

	foreach (Utils::$context['settings'] as $i => $setting) {
		// Is this a separator?
		if (empty($setting) || !is_array($setting)) {
			// We don't need a separator before the first list element
			if ($i !== $first_setting_key) {
				echo '
				</dl>
				<hr>
				<dl class="settings">';
			}

			// Add a fake heading?
			if (is_string($setting) && !empty($setting)) {
				$titled_section = true;
				echo '
					<dt><strong>' . $setting . '</strong></dt>
					<dd></dd>';
			} else {
			$titled_section = false;
			}

			continue;
		}

		echo '
					<dt>
						<label for="options_', $setting['id'], '">', !$titled_section ? '<strong>' : '', $setting['label'], !$titled_section ? '</strong>' : '', '</label>:';

		if (isset($setting['description'])) {
			echo '<br>
						<span class="smalltext">', $setting['description'], '</span>';
		}

		echo '
					</dt>';

		// A checkbox?
		if ($setting['type'] == 'checkbox') {
			echo '
					<dd>
						<input type="hidden" name="', !empty($setting['default']) ? 'default_' : '', 'options[', $setting['id'], ']" value="0">
						<input type="checkbox" name="', !empty($setting['default']) ? 'default_' : '', 'options[', $setting['id'], ']" id="options_', $setting['id'], '"', !empty($setting['value']) ? ' checked' : '', ' value="1">
					</dd>';
		}

		// A list with options?
		elseif ($setting['type'] == 'list') {
			echo '
					<dd>
						<select name="', !empty($setting['default']) ? 'default_' : '', 'options[', $setting['id'], ']" id="options_', $setting['id'], '">';

			foreach ($setting['options'] as $value => $label) {
				echo '
							<option value="', $value, '"', $value == $setting['value'] ? ' selected' : '', '>', $label, '</option>';
			}

			echo '
						</select>
					</dd>';
		}
		// A Textarea?
		elseif ($setting['type'] == 'textarea') {
			echo '
					<dd>
						<textarea rows="4" style="width: 95%;" cols="40" name="', !empty($setting['default']) ? 'default_' : '', 'options[', $setting['id'], ']" id="options_', $setting['id'], '">', $setting['value'], '</textarea>
					</dd>';
		}
		// A regular input box, then?
		else {
			echo '
					<dd>';

			if (isset($setting['type']) && $setting['type'] == 'number') {
				$min = isset($setting['min']) ? ' min="' . $setting['min'] . '"' : ' min="0"';
				$max = isset($setting['max']) ? ' max="' . $setting['max'] . '"' : '';
				$step = isset($setting['step']) ? ' step="' . $setting['step'] . '"' : '';

				echo '
						<input type="number"', $min . $max . $step;
			} elseif (isset($setting['type']) && $setting['type'] == 'url') {
				echo '
						<input type="url"';
			} elseif (isset($setting['type']) && $setting['type'] == 'color') {
				echo '
						<input type="color"';
			} else {
			echo '
						<input type="text"';
			}

			echo ' name="', !empty($setting['default']) ? 'default_' : '', 'options[', $setting['id'], ']" id="options_', $setting['id'], '" value="', $setting['value'], '"', $setting['type'] == 'number' ? '' : (empty($setting['size']) ? ' size="40"' : ' size="' . $setting['size'] . '"'), '>
					</dd>';
		}
	}

	echo '
				</dl>
				<input type="submit" name="save" value="', Lang::getTxt('save', file: 'General'), '" class="button">
				<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
				<input type="hidden" name="', Utils::$context['admin-sts_token_var'], '" value="', Utils::$context['admin-sts_token'], '">
			</div><!-- .windowbg -->
		</form>
	</div><!-- #admin_form_wrapper -->';

	if (!empty(Utils::$context['theme_variants'])) {
		echo '
		<script>
		var oThumbnails = {';

		// All the variant thumbnails.
		$count = 1;

		foreach (Utils::$context['theme_variants'] as $key => $variant) {
			echo '
			\'', $key, '\': \'', $variant['thumbnail'], '\'', (count(Utils::$context['theme_variants']) == $count ? '' : ',');
			$count++;
		}

		echo '
		}
		</script>';
	}
}
}

/**
 * This template allows for the selection of different themes ;)
 */
if (!function_exists('template_pick')) {
function template_pick()
{
	echo '
	<form action="', Config::$scripturl, '?action=themechooser" method="post" accept-charset="UTF-8">';

	// Just go through each theme and show its information - thumbnail, etc.
	for ($i = 0; $i < 2; $i++) {
		echo '
		<div class="cat_bar">
			<h3 class="catbg">', Lang::getTxt($i == 0 ? 'current_theme' : 'theme_pick', file: 'Themes'), '</h3>
		</div>
		<div class="windowbg">';

		// Just go through each theme and show its information - thumbnail, etc.
		foreach (Utils::$context['available_themes'] as $theme) {
			if (($theme['selected'] && $i == 0) || (!$theme['selected'] && $i == 1)) {
				echo '
			<div class="title_bar">
				<h3 class="titlebg">
					', $theme['name'], '
				</h3>
			</div>
			<div>
				<small><i>', $theme['description'], '</i></small>';

				if (!empty($theme['variants'])) {
					echo '
				<label><strong>', $theme['pick_label'], '</strong>
					<select data-theme-id="', $theme['id'], '" name="vrt[', $theme['id'], ']">';

					foreach ($theme['variants'] as $key => $variant) {
						echo '
						<option value="', $key, '"', $theme['selected_variant'] == $key ? ' selected' : '', ' data-url="', $variant['thumbnail'], '">', $variant['label'], '</option>';
					}

					echo '
					</select>
				</label>';
				}

				echo '
				<div>
					<input type="submit" name="save[', $theme['id'], ']" value="', Lang::getTxt('theme_set', file: 'Themes'), '" class="button">
					<a class="button" href="', Config::$scripturl, '?action=theme;sa=pick;theme=', $theme['id'], '" id="theme_preview_', $theme['id'], '">', Lang::getTxt('theme_preview', file: 'Themes'), '</a>
				</div>
			</div>
			<div>
				<a href="', Config::$scripturl, '?action=theme;sa=pick;u=', Utils::$context['current_member'], ';theme=', $theme['id'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], '" id="theme_thumb_preview_', $theme['id'], '" title="', Lang::getTxt('theme_preview', file: 'Themes'), '">
					<img src="', $theme['thumbnail_href'], '" id="theme_thumb_', $theme['id'], '" alt="" class="padding theme_thumbnail">
				</a>
			</div>';
			}
		}

		echo '
		</div>';
	}

	// One set of these for the form, not one per pass of the loop above.
	echo '
		<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
		<input type="hidden" name="', Utils::$context['pick-th_token_var'], '" value="', Utils::$context['pick-th_token'], '">
		<input type="hidden" name="u" value="', Utils::$context['current_member'], '">
	</form>';
}
}

/**
 * Okay, that theme was installed/updated successfully!
 */
if (!function_exists('template_installed')) {
function template_installed()
{
	// The aftermath.
	echo '
		<div class="cat_bar">
			<h3 class="catbg">', Utils::$context['page_title'], '</h3>
		</div>
		<div class="windowbg">';

	// Oops! there was an error :(
	if (!empty(Utils::$context['error_message'])) {
		echo '
			<p>
				', Utils::$context['error_message'], '
			</p>';
	}

	// Not much to show except a link back...
	else {
	echo '
			<p>
				<a href="', Config::$scripturl, '?action=admin;area=theme;sa=list;th=', Utils::$context['installed_theme']['id'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], '">', Utils::$context['installed_theme']['name'], '</a> ', Lang::getTxt('theme_' . (isset(Utils::$context['installed_theme']['updated']) ? 'updated' : 'installed') . '_message', file: 'Themes'), '
			</p>
			<p>
				<a href="', Config::$scripturl, '?action=admin;area=theme;sa=admin;', Utils::$context['session_var'], '=', Utils::$context['session_id'], '">', Lang::getTxt('back', file: 'General'), '</a>
			</p>';
	}

	echo '
		</div><!-- .windowbg -->';
}
}

/**
 * The page for editing themes.
 */
if (!function_exists('template_edit_list')) {
function template_edit_list()
{
	echo '
	<div id="admin_form_wrapper">
		<div class="cat_bar">
			<h3 class="catbg">', Lang::getTxt('themeadmin_edit_title', file: 'Admin'), '</h3>
		</div>
		<div class="windowbg">';

	foreach (Utils::$context['themes'] as $theme) {
		echo '
			<fieldset>
				<legend>
					<a href="', Config::$scripturl, '?action=admin;area=theme;th=', $theme['id'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], ';sa=edit">', $theme['name'], '</a>', !empty($theme['version']) ? '
					<em>(' . $theme['version'] . ')</em>' : '', '
				</legend>
				<ul>
					<li><a href="', Config::$scripturl, '?action=admin;area=theme;th=', $theme['id'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], ';sa=edit">', Lang::getTxt('themeadmin_edit_browse', file: 'Themes'), '</a></li>', $theme['can_edit_style'] ? '
					<li><a href="' . Config::$scripturl . '?action=admin;area=theme;th=' . $theme['id'] . ';' . Utils::$context['session_var'] . '=' . Utils::$context['session_id'] . ';sa=edit;directory=css">' . Lang::getTxt('themeadmin_edit_style', file: 'Themes') . '</a></li>' : '', '
					<li><a href="', Config::$scripturl, '?action=admin;area=theme;th=', $theme['id'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], ';sa=copy">', Lang::getTxt('themeadmin_edit_copy_template', file: 'Themes'), '</a></li>
				</ul>
			</fieldset>';
	}

	echo '
		</div><!-- .windowbg -->
	</div><!-- #admin_form_wrapper -->';
}
}

/**
 * The page allowing you to copy a template from one theme to another.
 */
if (!function_exists('template_copy_template')) {
function template_copy_template()
{
	echo '
		<div class="cat_bar">
			<h3 class="catbg">', Lang::getTxt('themeadmin_edit_filename', file: 'Themes'), '</h3>
		</div>
		<div class="information">
			', Lang::getTxt('themeadmin_edit_copy_warning', file: 'Themes'), '
		</div>
		<div class="windowbg">
			<ul class="theme_options">';

	foreach (Utils::$context['available_templates'] as $template) {
		echo '
				<li class="flow_hidden windowbg">
					<span class="floatleft">', $template['filename'], $template['already_exists'] ? ' <span class="error">(' . Lang::getTxt('themeadmin_edit_exists', file: 'Themes') . ')</span>' : '', '</span>
					<span class="floatright">';

		if ($template['can_copy']) {
			echo '
						<a href="', Config::$scripturl, '?action=admin;area=theme;th=', Utils::$context['theme_id'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], ';sa=copy;template=', $template['value'], '" data-confirm="', Lang::getTxt($template['already_exists'] ? 'themeadmin_edit_overwrite_confirm' : 'themeadmin_edit_copy_confirm', file: 'Themes'), '" class="you_sure">', Lang::getTxt('themeadmin_edit_do_copy', file: 'Themes'), '</a>';
		} else {
		echo Lang::getTxt('themeadmin_edit_no_copy', file: 'Themes');
		}

		echo '
					</span>
				</li>';
	}

	echo '
			</ul>
		</div><!-- .windowbg -->';
}
}

/**
 * This lets you browse a list of files in a theme so you can choose which one to edit.
 */
if (!function_exists('template_edit_browse')) {
function template_edit_browse()
{
	if (!empty(Utils::$context['browse_title'])) {
		echo '
		<div class="cat_bar">
			<h3 class="catbg">', Utils::$context['browse_title'], '</h3>
		</div>';
	}

	echo '
		<table class="table_grid tborder">
			<thead>
				<tr class="title_bar">
					<th class="lefttext half_table" scope="col">', Lang::getTxt('themeadmin_edit_filename', file: 'Themes'), '</th>
					<th class="quarter_table" scope="col">', Lang::getTxt('themeadmin_edit_modified', file: 'Themes'), '</th>
					<th class="quarter_table" scope="col">', Lang::getTxt('themeadmin_edit_size', file: 'Themes'), '</th>
				</tr>
			</thead>
			<tbody>';

	foreach (Utils::$context['theme_files'] as $file) {
		echo '
				<tr class="windowbg">
					<td>';

		if ($file['is_editable']) {
			echo '
						<a href="', $file['href'], '"', $file['is_template'] ? ' style="font-weight: bold;"' : '', '>', $file['filename'], '</a>';
		} elseif ($file['is_directory']) {
			echo '
						<a href="', $file['href'], '" class="is_directory"><span class="main_icons folder"></span>', $file['filename'], '</a>';
		} else {
		echo $file['filename'];
		}

		echo '
					</td>
					<td class="righttext">', !empty($file['last_modified']) ? $file['last_modified'] : '', '</td>
					<td class="righttext">', $file['size'], '</td>
				</tr>';
	}

	echo '
			</tbody>
		</table>';
}
}

/**
 * Wanna edit the stylesheet?
 */
if (!function_exists('template_edit_style')) {
function template_edit_style()
{
	if (Utils::$context['session_error']) {
		echo '
	<div class="errorbox">
		', Lang::getTxt('error_session_timeout', file: 'Errors'), '
	</div>';
	}

	// From now on no one can complain that editing css is difficult. If you disagree, go to www.w3schools.com.
	echo '
		<script>
			var previewData = "";
			var previewTimeout;
			var editFilename = ', Utils::escapeJavaScript(Utils::$context['edit_filename']), ';

			// Load up a page, but apply our stylesheet.
			function navigatePreview(url)
			{
				var myDoc = new XMLHttpRequest();
				myDoc.onreadystatechange = function ()
				{
					if (myDoc.readyState != 4)
						return;

					if (myDoc.responseText != null && myDoc.status == 200)
					{
						previewData = myDoc.responseText;
						document.getElementById("css_preview_box").style.display = "";

						// Revert to the theme they actually use ;).
						var tempImage = new Image();
						tempImage.src = smf_prepareScriptUrl(smf_scripturl) + "action=admin;area=theme;sa=edit;theme=', Theme::$current->settings['theme_id'], ';preview;" + (new Date().getTime());

						refreshPreviewCache = null;
						refreshPreview(false);
					}
				};

				var anchor = "";
				if (url.indexOf("#") != -1)
				{
					anchor = url.substr(url.indexOf("#"));
					url = url.substr(0, url.indexOf("#"));
				}

				myDoc.open("GET", url + (url.indexOf("?") == -1 ? "?" : ";") + "theme=', Utils::$context['theme_id'], ';normalcss" + anchor, true);
				myDoc.send(null);
			}
			navigatePreview(smf_scripturl);

			var refreshPreviewCache;
			function refreshPreview(check)
			{
				var identical = document.forms.stylesheetForm.entire_file.value == refreshPreviewCache;

				// Don\'t reflow the whole thing if nothing changed!!
				if (check && identical)
					return;
				refreshPreviewCache = document.forms.stylesheetForm.entire_file.value;
				// Replace the paths for images.
				refreshPreviewCache = refreshPreviewCache.replace(/url\(\.\.\/images/gi, "url(" + smf_images_url);

				// Try to do it without a complete reparse.
				if (identical)
				{
					try
					{
					';

	if (BrowserDetector::isBrowser('is_ie')) {
		echo '
						var sheets = frames["css_preview_box"].document.styleSheets;
						for (var j = 0; j < sheets.length; j++)
						{
							if (sheets[j].id == "css_preview_box")
								sheets[j].cssText = document.forms.stylesheetForm.entire_file.value;
						}';
	} else {
	echo '
						setInnerHTML(frames["css_preview_box"].document.getElementById("css_preview_sheet"), document.forms.stylesheetForm.entire_file.value);';
	}
	echo '
					}
					catch (e)
					{
						identical = false;
					}
				}

				// This will work most of the time... could be done with an after-apply, maybe.
				if (!identical)
				{
					var data = previewData + "";
					var preview_sheet = document.forms.stylesheetForm.entire_file.value;
					var stylesheetMatch = new RegExp(\'<link rel="stylesheet"[^>]+href="[^"]+\' + editFilename + \'[^>]*>\');

					// Replace the paths for images.
					preview_sheet = preview_sheet.replace(/url\(\.\.\/images/gi, "url(" + smf_images_url);
					data = data.replace(stylesheetMatch, "<style type=\"text/css\" id=\"css_preview_sheet\">" + preview_sheet + "<" + "/style>");

					frames["css_preview_box"].document.open();
					frames["css_preview_box"].document.write(data);
					frames["css_preview_box"].document.close();

					// Next, fix all its links so we can handle them and reapply the new css!
					frames["css_preview_box"].onload = function ()
					{
						var fixLinks = frames["css_preview_box"].document.getElementsByTagName("a");
						for (var i = 0; i < fixLinks.length; i++)
						{
							if (fixLinks[i].onclick)
								continue;
							fixLinks[i].onclick = function ()
							{
								window.parent.navigatePreview(this.href);
								return false;
							};
						}
					};
				}
			}
		</script>
		<iframe id="css_preview_box" name="css_preview_box" src="about:blank" frameborder="0" style="display: none;"></iframe>';

	// Just show a big box.... gray out the Save button if it's not saveable... (ie. not 777.)
	echo '
		<form action="', Config::$scripturl, '?action=admin;area=theme;th=', Utils::$context['theme_id'], ';sa=edit" method="post" accept-charset="UTF-8" name="stylesheetForm" id="stylesheetForm">
			<div class="cat_bar">
				<h3 class="catbg">', Lang::getTxt('theme_edit_file', ['filename' => Utils::$context['edit_filename']], file: 'Themes'), '</h3>
			</div>
			<div class="windowbg">';

	if (!Utils::$context['allow_save']) {
		echo '
				', Lang::getTxt('theme_edit_no_save', ['filename' => Utils::$context['allow_save_filename']], file: 'Themes'), '<br>';
	}

	echo '
				<textarea class="edit_file" name="entire_file" cols="80" rows="20" onkeyup="setPreviewTimeout();" onchange="refreshPreview(true);">', Utils::$context['entire_file'], '</textarea>
				<br>
				<div class="padding righttext">
					<input type="submit" name="save" value="', Lang::getTxt('theme_edit_save', file: 'Themes'), '"', Utils::$context['allow_save'] ? '' : ' disabled', ' class="button">
					<input type="button" value="', Lang::getTxt('themeadmin_edit_preview', file: 'Themes'), '" onclick="refreshPreview(false);" class="button">
				</div>
			</div>
			<input type="hidden" name="filename" value="', Utils::$context['edit_filename'], '">
			<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">';

	// Hopefully it exists.
	if (isset(Utils::$context['admin-te-' . md5(Utils::$context['theme_id'] . '-' . Utils::$context['edit_filename']) . '_token'])) {
		echo '
			<input type="hidden" name="', Utils::$context['admin-te-' . md5(Utils::$context['theme_id'] . '-' . Utils::$context['edit_filename']) . '_token_var'], '" value="', Utils::$context['admin-te-' . md5(Utils::$context['theme_id'] . '-' . Utils::$context['edit_filename']) . '_token'], '">';
	}

	echo '
		</form>';
}
}

/**
 * This edits the template...
 */
if (!function_exists('template_edit_template')) {
function template_edit_template()
{
	if (Utils::$context['session_error']) {
		echo '
	<div class="errorbox">
		', Lang::getTxt('error_session_timeout', file: 'Errors'), '
	</div>';
	}

	if (isset(Utils::$context['parse_error'])) {
		echo '
	<div class="errorbox">
		', Lang::getTxt('themeadmin_edit_error', file: 'Themes'), '
		<div><pre>', Utils::$context['parse_error'], '</pre></div>
	</div>';
	}

	// Just show a big box.... gray out the Save button if it's not saveable... (ie. not 777.)
	echo '
		<form action="', Config::$scripturl, '?action=admin;area=theme;th=', Utils::$context['theme_id'], ';sa=edit" method="post" accept-charset="UTF-8">
			<div class="cat_bar">
				<h3 class="catbg">', Lang::getTxt('theme_edit_file', ['filename' => Utils::$context['edit_filename']], file: 'Themes'), '</h3>
			</div>
			<div class="windowbg">';

	if (!Utils::$context['allow_save']) {
		echo '
				', Lang::getTxt('theme_edit_no_save', ['filename' => Utils::$context['allow_save_filename']], file: 'Themes'), '<br>';
	}

	foreach (Utils::$context['file_parts'] as $part) {
		echo '
				<label for="on_line', $part['line'], '">', Lang::getTxt('themeadmin_edit_on_line', $part, file: 'Themes'), '</label><br>
				<div class="centertext">
					<textarea id="on_line', $part['line'], '" name="entire_file[]" cols="80" rows="', $part['lines'] > 14 ? '14' : $part['lines'], '" class="edit_file">', $part['data'], '</textarea>
				</div>';
	}

	echo '
				<div class="padding righttext">
					<input type="submit" name="save" value="', Lang::getTxt('theme_edit_save', file: 'Themes'), '"', Utils::$context['allow_save'] ? '' : ' disabled', ' class="button">
					<input type="hidden" name="filename" value="', Utils::$context['edit_filename'], '">
					<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">';

	// Hopefully it exists.
	if (isset(Utils::$context['admin-te-' . md5(Utils::$context['theme_id'] . '-' . Utils::$context['edit_filename']) . '_token'])) {
		echo '
					<input type="hidden" name="', Utils::$context['admin-te-' . md5(Utils::$context['theme_id'] . '-' . Utils::$context['edit_filename']) . '_token_var'], '" value="', Utils::$context['admin-te-' . md5(Utils::$context['theme_id'] . '-' . Utils::$context['edit_filename']) . '_token'], '">';
	}

	echo '
				</div><!-- .righttext -->
			</div><!-- .windowbg -->
		</form>';
}
}

/**
 * This allows you to edit a file
 */
if (!function_exists('template_edit_file')) {
function template_edit_file()
{
	if (Utils::$context['session_error']) {
		echo '
	<div class="errorbox">
		', Lang::getTxt('error_session_timeout', file: 'Errors'), '
	</div>';
	}

	// Is this file writeable?
	if (!Utils::$context['allow_save']) {
		echo '
	<div class="errorbox">
		', Lang::getTxt('theme_edit_no_save', ['filename' => Utils::$context['allow_save_filename']], file: 'Themes'), '
	</div>';
	}

	// Just show a big box.... gray out the Save button if it's not saveable... (ie. not 777.)
	echo '
		<form action="', Config::$scripturl, '?action=admin;area=theme;th=', Utils::$context['theme_id'], ';sa=edit" method="post" accept-charset="UTF-8">
			<div class="cat_bar">
				<h3 class="catbg">', Lang::getTxt('theme_edit_file', ['filename' => Utils::$context['edit_filename']], file: 'Themes'), '</h3>
			</div>
			<div class="windowbg">
				<textarea name="entire_file" id="entire_file" cols="80" rows="20" class="edit_file">', Utils::$context['entire_file'], '</textarea><br>
				<input type="submit" name="save" value="', Lang::getTxt('theme_edit_save', file: 'Themes'), '"', Utils::$context['allow_save'] ? '' : ' disabled', ' class="button">
				<input type="hidden" name="filename" value="', Utils::$context['edit_filename'], '">
				<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">';

	// Hopefully it exists.
	if (isset(Utils::$context['admin-te-' . md5(Utils::$context['theme_id'] . '-' . Utils::$context['edit_filename']) . '_token'])) {
		echo '
				<input type="hidden" name="', Utils::$context['admin-te-' . md5(Utils::$context['theme_id'] . '-' . Utils::$context['edit_filename']) . '_token_var'], '" value="', Utils::$context['admin-te-' . md5(Utils::$context['theme_id'] . '-' . Utils::$context['edit_filename']) . '_token'], '">';
	}

	echo '
			</div><!-- .windowbg -->
		</form>';
}
}
