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
use SMF\Utils;

/**
 * Modify the search weights.
 */
if (!function_exists('template_modify_weights')) {
function template_modify_weights()
{
	echo '
	<form id="admin_form_wrapper" action="', Config::$scripturl, '?action=admin;area=managesearch;sa=weights" method="post" accept-charset="UTF-8">
		<div class="cat_bar">
			<h3 class="catbg">', Lang::getTxt('search_weights', file: 'Admin'), '</h3>
		</div>
		<div class="windowbg">
			<dl class="settings">
				<dt>
					<a href="', Config::$scripturl, '?action=helpadmin;help=search_weight_frequency" onclick="return reqOverlayDiv(this.href);" class="help"><span class="main_icons help" title="', Lang::getTxt('help', file: 'General'), '"></span></a><label for="weight1_val">
					', Lang::getTxt('search_weight_frequency', file: 'Search'), '</label>
				</dt>
				<dd>
					<span class="search_weight">
						<input type="text" name="search_weight_frequency" id="weight1_val" value="', empty(Config::$modSettings['search_weight_frequency']) ? '0' : Config::$modSettings['search_weight_frequency'], '" onchange="calculateNewValues()" size="3">
					</span>
					<span id="weight1" class="search_weight">', Utils::$context['relative_weights']['search_weight_frequency'], '%</span>
				</dd>
				<dt>
					<a href="', Config::$scripturl, '?action=helpadmin;help=search_weight_age" onclick="return reqOverlayDiv(this.href);" class="help"><span class="main_icons help" title="', Lang::getTxt('help', file: 'General'), '"></span></a>
					<label for="weight2_val">', Lang::getTxt('search_weight_age', file: 'Search'), '</label>
				</dt>
				<dd>
					<span class="search_weight">
						<input type="text" name="search_weight_age" id="weight2_val" value="', empty(Config::$modSettings['search_weight_age']) ? '0' : Config::$modSettings['search_weight_age'], '" onchange="calculateNewValues()" size="3">
					</span>
					<span id="weight2" class="search_weight">', Utils::$context['relative_weights']['search_weight_age'], '%</span>
				</dd>
				<dt>
					<a href="', Config::$scripturl, '?action=helpadmin;help=search_weight_length" onclick="return reqOverlayDiv(this.href);" class="help"><span class="main_icons help" title="', Lang::getTxt('help', file: 'General'), '"></span></a>
					<label for="weight3_val">', Lang::getTxt('search_weight_length', file: 'Search'), '</label>
				</dt>
				<dd>
					<span class="search_weight">
						<input type="text" name="search_weight_length" id="weight3_val" value="', empty(Config::$modSettings['search_weight_length']) ? '0' : Config::$modSettings['search_weight_length'], '" onchange="calculateNewValues()" size="3">
					</span>
					<span id="weight3" class="search_weight">', Utils::$context['relative_weights']['search_weight_length'], '%</span>
				</dd>
				<dt>
					<a href="', Config::$scripturl, '?action=helpadmin;help=search_weight_subject" onclick="return reqOverlayDiv(this.href);" class="help"><span class="main_icons help" title="', Lang::getTxt('help', file: 'General'), '"></span></a>
					<label for="weight4_val">', Lang::getTxt('search_weight_subject', file: 'Search'), '</label>
				</dt>
				<dd>
					<span class="search_weight">
						<input type="text" name="search_weight_subject" id="weight4_val" value="', empty(Config::$modSettings['search_weight_subject']) ? '0' : Config::$modSettings['search_weight_subject'], '" onchange="calculateNewValues()" size="3">
					</span>
					<span id="weight4" class="search_weight">', Utils::$context['relative_weights']['search_weight_subject'], '%</span>
				</dd>
				<dt>
					<a href="', Config::$scripturl, '?action=helpadmin;help=search_weight_first_message" onclick="return reqOverlayDiv(this.href);" class="help"><span class="main_icons help" title="', Lang::getTxt('help', file: 'General'), '"></span></a>
					<label for="weight5_val">', Lang::getTxt('search_weight_first_message', file: 'Search'), '</label>
				</dt>
				<dd>
					<span class="search_weight">
						<input type="text" name="search_weight_first_message" id="weight5_val" value="', empty(Config::$modSettings['search_weight_first_message']) ? '0' : Config::$modSettings['search_weight_first_message'], '" onchange="calculateNewValues()" size="3">
					</span>
					<span id="weight5" class="search_weight">', Utils::$context['relative_weights']['search_weight_first_message'], '%</span>
				</dd>
				<dt>
					<a href="', Config::$scripturl, '?action=helpadmin;help=search_weight_sticky" onclick="return reqOverlayDiv(this.href);" class="help"><span class="main_icons help" title="', Lang::getTxt('help', file: 'General'), '"></span></a>
					<label for="weight6_val">', Lang::getTxt('search_weight_sticky', file: 'Search'), '</label>
				</dt>
				<dd>
					<span class="search_weight">
						<input type="text" name="search_weight_sticky" id="weight6_val" value="', empty(Config::$modSettings['search_weight_sticky']) ? '0' : Config::$modSettings['search_weight_sticky'], '" onchange="calculateNewValues()" size="3">
					</span>
					<span id="weight6" class="search_weight">', Utils::$context['relative_weights']['search_weight_sticky'], '%</span>
				</dd>
				<dt>
					<strong>', Lang::getTxt('search_weights_total', file: 'Search'), '</strong>
				</dt>
				<dd>
					<span id="weighttotal" class="search_weight">
						<strong>', Utils::$context['relative_weights']['total'], '</strong>
					</span>
					<span class="search_weight"><strong>100%</strong></span>
				</dd>
			</dl>
			<input type="submit" name="save" value="', Lang::getTxt('search_weights_save', file: 'Search'), '" class="button">
			<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
			<input type="hidden" name="', Utils::$context['admin-msw_token_var'], '" value="', Utils::$context['admin-msw_token'], '">
		</div><!-- .windowbg -->
	</form>';
}
}

/**
 * Select the search method.
 */
if (!function_exists('template_select_search_method')) {
function template_select_search_method()
{
	echo '
	<div class="cat_bar">
		<h3 class="catbg">', Lang::getTxt('search_method', file: 'Admin'), '</h3>
	</div>
	<div class="information">
		<div class="smalltext">
			<a href="', Config::$scripturl, '?action=helpadmin;help=search_why_use_index" onclick="return reqOverlayDiv(this.href);">', Lang::getTxt('search_create_index_why', file: 'Search'), '</a>
		</div>
	</div>
	<form id="admin_form_wrapper" action="', Config::$scripturl, '?action=admin;area=managesearch;sa=method" method="post" accept-charset="UTF-8">
		<div class="cat_bar">
			<h3 class="catbg">', Lang::getTxt('search_method', file: 'Admin'), '</h3>
		</div>
		<div class="windowbg">
			<dl class="settings">';

	if (!empty(Utils::$context['table_info'])) {
		echo '
				<dt>
					<strong>', Lang::getTxt('search_method_messages_table_space', file: 'Search'), '</strong>
				</dt>
				<dd>
					', Utils::$context['table_info']['data_length'], '
				</dd>
				<dt>
					<strong>', Lang::getTxt('search_method_messages_index_space', file: 'Search'), '</strong>
				</dt>
				<dd>
					', Utils::$context['table_info']['index_length'], '
				</dd>';
	}
	echo '
			</dl>
			', Utils::$context['double_index'] ? '<div class="noticebox">
			' . Lang::getTxt('search_double_index', file: 'Search') . '</div>' : '', '
			<fieldset class="search_settings floatleft">
				<legend>', Lang::getTxt('search_index', file: 'Search'), '</legend>
				<dl>
					<dt>
						<label>
							<input type="radio" name="search_index" value=""', empty(Config::$modSettings['search_index']) ? ' checked' : '', '>
							', Lang::getTxt('search_index_none', file: 'Search'), '
						</label>
					</dt>';

	foreach (Utils::$context['search_apis'] as $api) {
		if ($api['has_template'] || $api['instance']->getStatus() === 'hidden') {
			continue;
		}

		echo '
					<hr>
					<dt>
						<label>
							<input type="radio" name="search_index" value="', $api['setting_index'], '"', !empty(Config::$modSettings['search_index']) && Config::$modSettings['search_index'] == $api['setting_index'] ? ' checked' : '', !in_array($api['instance']->getStatus(), [null, 'exists']) ? ' onclick="alert(\'' . Lang::getTxt('search_index_custom_warning', file: 'Search') . '\'); return false;"' : '', '>
							', Lang::txtExists($api['instance']->getLabel(), file: 'Search') ? Lang::getTxt($api['instance']->getLabel(), file: 'Search') : Lang::getTxt('search_index_generic', ['index' => substr(strrchr($api['class'], '\\'), 1)], file: 'Search'), '
						</label>
					</dt>
					<dd>
						<span class="smalltext">';

		if (Lang::txtExists($api['instance']->getDescription(), file: 'Search')) {
			echo Lang::getTxt($api['instance']->getDescription(), file: 'Search');
		}

		if ($api['instance']->getStatus() !== null) {
			if (Lang::txtExists($api['instance']->getDescription(), file: 'Search')) {
				echo '
						<br>';
			}

			$admin_subactions = $api['instance']->getAdminSubactions();

			switch ($api['instance']->getStatus()) {
				case 'exists':
					$index_status = 'search_method_index_already_exists';
					$buttons = [];

					$sa = $admin_subactions['remove']['sa'];

					foreach ($admin_subactions['remove']['extra_params'] as $key => $value) {
						$sa .= ';' . (is_int($key) ? '' : $key . '=') . $value;
					}

					$buttons[$sa] = 'search_index_remove';
					break;

				case 'partial':
					$index_status = 'search_method_index_partial';
					$buttons = [];

					foreach (['resume', 'remove'] as $type) {
						$sa = $admin_subactions[$type]['sa'];

						foreach ($admin_subactions[$type]['extra_params'] as $key => $value) {
							$sa .= ';' . (is_int($key) ? '' : $key . '=') . $value;
						}

						$buttons[$sa] = 'search_index_' . $type;
					}
					break;

				default:
					$index_status = 'search_method_no_index_exists';
					$buttons = [];

					$sa = $admin_subactions['build']['sa'];

					foreach ($admin_subactions['build']['extra_params'] as $key => $value) {
						$sa .= ';' . (is_int($key) ? '' : $key . '=') . $value;
					}

					$buttons[$sa] = 'search_create_index_start';
					break;
			}

			echo Lang::getTxt(
				$index_status,
				[
					'index' => Lang::getTxt(
						Lang::txtExists($api['instance']->getLabel(), file: 'Search') ? $api['instance']->getLabel() : 'search_index_generic',
						[
							'index' => substr(strrchr($api['instance']::class, '\\'), 1),
						],
						file: 'Search',
					),
				],
				file: 'Search',
			);

			foreach ($buttons as $sa => $label) {
				echo ' <a href="' . Config::$scripturl . '?action=admin;area=managesearch;sa=' . $sa . '" class="button">' . Lang::getTxt($label, file: 'Search') . '</a>';
			}
		}

		if (
			in_array($api['instance']->getStatus(), ['exists', null])
			&& !empty($api['instance']->getSize())
		) {
			echo '
						<br>
						<strong>' . Lang::getTxt('search_index_size', file: 'Search') . '</strong> ' . Lang::getTxt('size_kilobyte', [$api['instance']->getSize() / 1024], file: 'General');
		}

		echo '
						</span>
					</dd>';
	}

	echo '
				</dl>
			</fieldset>
			<fieldset class="search_settings floatright">
			<legend>', Lang::getTxt('search_method', file: 'Admin'), '</legend>
				<input type="checkbox" name="search_force_index" id="search_force_index_check" value="1"', empty(Config::$modSettings['search_force_index']) ? '' : ' checked', '><label for="search_force_index_check">', Lang::getTxt('search_force_index', file: 'Search'), '</label><br>
				<input type="checkbox" name="search_match_words" id="search_match_words_check" value="1"', empty(Config::$modSettings['search_match_words']) ? '' : ' checked', '><label for="search_match_words_check">', Lang::getTxt('search_match_words', file: 'Search'), '</label>
			</fieldset>
			<br class="clear">
			<input type="submit" name="save" value="', Lang::getTxt('search_method_save', file: 'Search'), '" class="button">
			<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
			<input type="hidden" name="', Utils::$context['admin-msmpost_token_var'], '" value="', Utils::$context['admin-msmpost_token'], '">
		</div><!-- .windowbg -->
	</form>';
}
}

/**
 * Create a search index.
 */
if (!function_exists('template_create_index')) {
function template_create_index()
{
	echo '
	<form action="', Config::$scripturl, '?action=admin;area=managesearch;sa=createmsgindex;step=1" method="post" accept-charset="UTF-8" name="create_index">
		<div class="cat_bar">
			<h3 class="catbg">', Lang::getTxt('search_create_index', file: 'Search'), '</h3>
		</div>
		<div class="windowbg">
			<dl class="settings">
				<dt>
					<label for="predefine_select">', Lang::getTxt('search_predefined', file: 'Search'), '</label>
				</dt>
				<dd>
					<select name="bytes_per_word" id="predefine_select">
						<option value="2">', Lang::getTxt('search_predefined_small', file: 'Search'), '</option>
						<option value="4" selected>', Lang::getTxt('search_predefined_moderate', file: 'Search'), '</option>
						<option value="5">', Lang::getTxt('search_predefined_large', file: 'Search'), '</option>
					</select>
				</dd>
			</dl>
			<hr>
			<input type="submit" name="save" value="', Lang::getTxt('search_create_index_start', file: 'Search'), '" class="button">
			<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
		</div>
	</form>';
}
}

/**
 * Display a progress page while creating a search index.
 */
if (!function_exists('template_create_index_progress')) {
function template_create_index_progress()
{
	echo '
	<form action="', Config::$scripturl, '?action=admin;area=managesearch;sa=createmsgindex;step=1" name="autoSubmit" method="post" accept-charset="UTF-8">
		<div class="cat_bar">
			<h3 class="catbg">', Lang::getTxt('search_create_index', file: 'Search'), '</h3>
		</div>
		<div class="windowbg">
			<div>
				<p>', Lang::getTxt('search_create_index_not_ready', file: 'Search'), '</p>
				<div class="progress_bar">
					<span>', Utils::$context['percentage'], '%</span>
					<div class="bar" style="width: ', Utils::$context['percentage'], '%;"></div>
				</div>
			</div>
			<hr>
			<input type="submit" name="cont" value="', Lang::getTxt('search_create_index_continue', file: 'Search'), '" class="button">
		</div>
		<input type="hidden" name="step" value="', Utils::$context['step'], '">
		<input type="hidden" name="start" value="', Utils::$context['start'], '">
		<input type="hidden" name="bytes_per_word" value="', Utils::$context['index_settings']['bytes_per_word'], '">
		<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
	</form>
	<script>
		doAutoSubmit(10, ', Utils::escapeJavaScript(Lang::getTxt('search_create_index_continue', file: 'Search')), ');
	</script>';
}
}

/**
 * Done creating a search index.
 */
if (!function_exists('template_create_index_done')) {
function template_create_index_done()
{
	echo '
	<div class="cat_bar">
		<h3 class="catbg">', Lang::getTxt('search_create_index', file: 'Search'), '</h3>
	</div>
	<div class="windowbg">
		<p>', Lang::getTxt('search_create_index_done', file: 'Search'), '</p>
		<p>
			<strong><a href="', Config::$scripturl, '?action=admin;area=managesearch;sa=method">', Lang::getTxt('search_create_index_done_link', file: 'Search'), '</a></strong>
		</p>
	</div>';
}
}

/**
 * Add or edit a search engine spider.
 */
if (!function_exists('template_spider_edit')) {
function template_spider_edit()
{
	echo '
	<form id="admin_form_wrapper" action="', Config::$scripturl, '?action=admin;area=sengines;sa=editspiders;sid=', Utils::$context['spider']['id'], '" method="post" accept-charset="UTF-8">
		<div class="cat_bar">
			<h3 class="catbg">', Utils::$context['page_title'], '</h3>
		</div>
		<div class="information noup">
			', Lang::getTxt('add_spider_desc', file: 'Search'), '
		</div>
		<div class="windowbg noup">
			<dl class="settings">
				<dt>
					<strong><label for="spider_name">', Lang::getTxt('spider_name', file: 'Search'), '</label></strong><br>
					<span class="smalltext">', Lang::getTxt('spider_name_desc', file: 'Search'), '</span>
				</dt>
				<dd>
					<input type="text" name="spider_name" id="spider_name" value="', Utils::$context['spider']['name'], '">
				</dd>
				<dt>
					<strong><label for="spider_agent">', Lang::getTxt('spider_agent', file: 'Search'), '</label></strong><br>
					<span class="smalltext">', Lang::getTxt('spider_agent_desc', file: 'Search'), '</span>
				</dt>
				<dd>
					<input type="text" name="spider_agent" id="spider_agent" value="', Utils::$context['spider']['agent'], '">
				</dd>
				<dt>
					<strong><label for="spider_ip">', Lang::getTxt('spider_ip_info', file: 'Search'), '</label></strong><br>
					<span class="smalltext">', Lang::getTxt('spider_ip_info_desc', file: 'Search'), '</span>
				</dt>
				<dd>
					<textarea name="spider_ip" id="spider_ip" rows="4" cols="20">', Utils::$context['spider']['ip_info'], '</textarea>
				</dd>
			</dl>
			<hr>
			<input type="submit" name="save" value="', Utils::$context['page_title'], '" class="button">
			<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
			<input type="hidden" name="', Utils::$context['admin-ses_token_var'], '" value="', Utils::$context['admin-ses_token'], '">
		</div><!-- .windowbg -->
	</form>';
}
}

/**
 * Show... spider... logs...
 */
if (!function_exists('template_show_spider_logs')) {
function template_show_spider_logs()
{
	// Standard fields.
	template_show_list('spider_logs');

	echo '
	<form id="admin_form_wrapper" action="', Config::$scripturl, '?action=admin;area=sengines;sa=logs" method="post" accept-charset="UTF-8">
		<div class="cat_bar">
			<h3 class="catbg">', Lang::getTxt('spider_logs_delete', file: 'Search'), '</h3>
		</div>
		<div class="windowbg">
			<p>
				', Lang::getTxt('spider_logs_delete_older', file: 'Search'), '
				<input type="text" name="older" id="older" value="7" size="3">
				', Lang::getTxt('spider_logs_delete_day', file: 'Search'), '
			</p>
			<input type="submit" name="delete_entries" value="', Lang::getTxt('spider_logs_delete_submit', file: 'Search'), '" onclick="if (document.getElementById(\'older\').value &lt; 1 &amp;&amp; !confirm(\'' . addcslashes(Lang::getTxt('spider_logs_delete_confirm', file: 'Search'), "'") . '\')) return false; return true;" class="button">
			<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
			<input type="hidden" name="', Utils::$context['admin-sl_token_var'], '" value="', Utils::$context['admin-sl_token'], '">
		</div>
	</form>';
}
}

/**
 * Show... spider... stats...
 */
if (!function_exists('template_show_spider_stats')) {
function template_show_spider_stats()
{
	// Standard fields.
	template_show_list('spider_stat_list');

	echo '
		<form id="admin_form_wrapper" action="', Config::$scripturl, '?action=admin;area=sengines;sa=stats" method="post" accept-charset="UTF-8">
			<div class="cat_bar">
				<h3 class="catbg">', Lang::getTxt('spider_logs_delete', file: 'Search'), '</h3>
			</div>
			<div class="windowbg">
				<p>
					', Lang::getTxt('spider_stats_delete_older', ['input' => '<input type="number" name="older" id="older" value="90" size="3">'], file: 'Search'), '
				</p>
				<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
				<input type="hidden" name="', Utils::$context['admin-ss_token_var'], '" value="', Utils::$context['admin-ss_token'], '">
				<input type="submit" name="delete_entries" value="', Lang::getTxt('spider_logs_delete_submit', file: 'Search'), '" onclick="if (document.getElementById(\'older\').value &lt; 1 &amp;&amp; !confirm(\'' . addcslashes(Lang::getTxt('spider_logs_delete_confirm', file: 'Search'), "'") . '\')) return false; return true;" class="button">
				<br>
			</div>
		</form>';
}
}
