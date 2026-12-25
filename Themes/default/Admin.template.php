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

use SMF\Actions\Admin\Permissions;
use SMF\Config;
use SMF\Lang;
use SMF\Theme;
use SMF\User;
use SMF\Utils;

/**
 * This is the administration center home.
 */
if (!function_exists('template_admin')) {
function template_admin()
{
	// Is there an update available?
	echo '
						<div id="update_section"></div>';

	echo '
						<div id="admin_main_section">';

	// Display the "live news" from simplemachines.org.
	echo '
							<div id="live_news">
								<div class="cat_bar">
									<h3 class="catbg">
										<a href="', Config::$scripturl, '?action=helpadmin;help=live_news" onclick="return reqOverlayDiv(this.href);" class="help"><span class="main_icons help" title="', Lang::getTxt('help', file: 'General'), '"></span></a> ', Lang::getTxt('live', file: 'Admin'), '
									</h3>
								</div>
								<div class="windowbg nopadding">
									<div id="smfAnnouncements">', Lang::getTxt('smf_news_cant_connect', file: 'Admin'), '</div>
								</div>
							</div>';

	// Show the user version information from their server.
	echo '
							<div id="support_info">
								<div class="cat_bar">
									<h3 class="catbg">
										<a href="', Config::$scripturl, '?action=admin;area=credits">', Lang::getTxt('support_title', file: 'Admin'), '</a>
									</h3>
								</div>
								<div class="windowbg nopadding">
									<div id="version_details" class="padding">
										<strong>', Lang::getTxt('support_versions', file: 'Admin'), '</strong>
										<ul>
											<li>', Lang::getTxt('support_versions_forum', ['version' => Utils::$context['forum_version']], file: 'Admin'), '</li>
											<li>', Lang::getTxt('support_versions_current', ['version' => '??'], file: 'Admin'), '</li>
											<li>', Utils::$context['can_admin'] ? '<a href="' . Config::$scripturl . '?action=admin;area=maintain;sa=routine;activity=version">' . Lang::getTxt('version_check_more', file: 'Admin') . '</a>' : '', '</li>
										</ul>';

	// Display all the members who can administrate the forum.
	echo '
										<br>
										', Lang::getTxt('administrators', ['list' => Lang::sentenceList(Utils::$context['administrators'])], file: 'Admin');

	// If we have lots of admins... don't show them all.
	if (!empty(Utils::$context['more_admins_link'])) {
		echo '
										(', Utils::$context['more_admins_link'], ')';
	}

	echo '
									</div><!-- #version_details -->
								</div><!-- .windowbg -->
							</div><!-- #support_info -->
						</div><!-- #admin_main_section -->';

	foreach (Utils::$context[Utils::$context['admin_menu_name']]['sections'] as $area_id => $area) {
		echo '
						<section id="group_', $area_id, '" class="admin_group">
							<div class="cat_bar">
								<h3 class="catbg">', $area['title'], '</h3>
							</div>
							<div class="windowbg">';

		foreach ($area['areas'] as $item_id => $item) {
			// No point showing the 'home' page here, we're already on it!
			if ($area_id == 'forum' && $item_id == 'index') {
				continue;
			}

			$url = $item['url'] ?? Config::$scripturl . '?action=admin;area=' . $item_id . (!empty(Utils::$context[Utils::$context['admin_menu_name']]['extra_parameters']) ? Utils::$context[Utils::$context['admin_menu_name']]['extra_parameters'] : '');

			if (!empty($item['icon_file'])) {
				echo '
							<a href="', $url, '" class="admin_group', !empty($item['inactive']) ? ' inactive' : '', '"><img class="large_admin_menu_icon_file" src="', $item['icon_file'], '" alt="">', $item['label'], '</a>';
			} else {
			echo '
							<a href="', $url, '"><span class="large_', $item['icon_class'], !empty($item['inactive']) ? ' inactive' : '', '"></span>', $item['label'], '</a>';
			}
		}

		echo '
							</div>
						</section>';
	}

	// The below functions include all the scripts needed from the simplemachines.org site. The language and format are passed for internationalization.
	if (empty(Config::$modSettings['disable_smf_js'])) {
		echo '
					<script src="', Config::$scripturl, '?action=viewsmfile;filename=current-version.js"></script>
					<script src="', Config::$scripturl, '?action=viewsmfile;filename=latest-news.js"></script>';
	}

	// This sets the announcements and current versions themselves ;).
	echo '
					<script>
						var oAdminIndex = new smf_AdminIndex({

							bLoadAnnouncements: true,
							sAnnouncementTemplate: ', Utils::escapeJavaScript('
								<dl>
									%content%
								</dl>
							'), ',
							sAnnouncementMessageTemplate: ', Utils::escapeJavaScript('
								<dt><a href="%href%">%subject%</a>%time%</dt>
								<dd>
									%message%
								</dd>
							'), ',
							sAnnouncementContainerId: \'smfAnnouncements\',

							bLoadVersions: true,
							sSmfVersionContainerId: \'smfVersion\',
							sYourVersionContainerId: \'yourVersion\',
							sVersionOutdatedTemplate: ', Utils::escapeJavaScript('
								<span class="alert">%currentVersion%</span>
							'), ',

							bLoadUpdateNotification: true,
							sUpdateNotificationContainerId: \'update_section\',
							sUpdateNotificationDefaultTitle: ', Utils::escapeJavaScript(Lang::getTxt('update_available', file: 'Admin')), ',
							sUpdateNotificationDefaultMessage: ', Utils::escapeJavaScript(Lang::getTxt('update_message', file: 'Admin')), ',
							sUpdateNotificationTemplate: ', Utils::escapeJavaScript('
								<h3 id="update_title">
									%title%
								</h3>
								<div id="update_message" class="smalltext">
									%message%
								</div>
							'), ',
							sUpdateNotificationLink: smf_scripturl + ', Utils::escapeJavaScript('?action=admin;area=packages;pgdownload;auto;package=%package%;' . Utils::$context['session_var'] . '=' . Utils::$context['session_id']), '
						});
					</script>';
}
}

/**
 * Show some support information and credits to those who helped make this.
 */
if (!function_exists('template_credits')) {
function template_credits()
{
	// Show the user version information from their server.
	echo '
					<div class="roundframe noup">
						<div class="title_bar">
							<h3 class="titlebg">
								', Lang::getTxt('support_title', file: 'Admin'), '
							</h3>
						</div>
						<div class="padding">
							<img src="', Theme::$current->settings['images_url'], '/smflogo.svg" class="floatright" alt="">
							<strong>', Lang::getTxt('support_versions', file: 'Admin'), '</strong>
							<ul>
								<li>', Lang::getTxt('support_versions_forum', ['version' => Utils::$context['forum_version']], file: 'Admin'), Utils::$context['can_admin'] ? ' <a href="' . Config::$scripturl . '?action=admin;area=maintain;sa=routine;activity=version">' . Lang::getTxt('version_check_more', file: 'Admin') . '</a>' : '', '</li>
								<li>', Lang::getTxt('support_versions_current', ['version' => '??'], file: 'Admin'), '</li>
							</ul>';

	// Display all the variables we have server information for.
	foreach (Utils::$context['current_versions'] as $version) {
		echo '
								', $version['title'], ':
							<em>', $version['version'], '</em>';

		// more details for this item, show them a link
		if (Utils::$context['can_admin'] && isset($version['more'])) {
			echo
							' <a href="', Config::$scripturl, $version['more'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], '">', Lang::getTxt('version_check_more', file: 'Admin'), '</a>';
		}
		echo '
							<br>';
	}

	echo '
						</div><!-- .padding -->';

	// Point the admin to common support resources.
	echo '
						<div id="support_resources" class="title_bar">
							<h3 class="titlebg">
								', Lang::getTxt('support_resources', file: 'Admin'), '
							</h3>
						</div>
						<div class="padding">
							<p>', Lang::getTxt('support_resources_p1', file: 'Admin'), '</p>
							<p>', Lang::getTxt('support_resources_p2', file: 'Admin'), '</p>
						</div>';

	// The most important part - the credits :P.
	echo '
						<div id="credits_sections" class="title_bar">
							<h3 class="titlebg">
								', Lang::getTxt('admin_credits', file: 'Admin'), '
							</h3>
						</div>
						<div id="support_credits_list" class="padding">';

	foreach (Utils::$context['credits'] as $section) {
		if (isset($section['pretext'])) {
			echo '
							<p>', $section['pretext'], '</p>
							<hr>';
		}

		echo '
							<dl>';

		foreach ($section['groups'] as $group) {
			if (isset($group['title'])) {
				echo '
								<dt>
									<strong>', $group['title'], '</strong>
								</dt>';
			}

			echo '
								<dd>', implode(', ', $group['members']), '</dd>';
		}

		echo '
							</dl>';

		if (isset($section['posttext'])) {
			echo '
							<hr>
							<p>', $section['posttext'], '</p>';
		}
	}

	echo '
						</div><!-- .padding -->
					</div><!-- #support_credits -->';

	// This makes all the support information available to the support script...
	echo '
					<script>
						var smfSupportVersions = {};

						smfSupportVersions.forum = "', Utils::$context['forum_version'], '";';

	// Don't worry, none of this is logged, it's just used to give information that might be of use.
	foreach (Utils::$context['current_versions'] as $variable => $version) {
		echo '
						smfSupportVersions.', $variable, ' = "', $version['version'], '";';
	}

	// Now we just have to include the script and wait ;).
	echo '
					</script>
					<script src="', Config::$scripturl, '?action=viewsmfile;filename=current-version.js"></script>
					<script src="', Config::$scripturl, '?action=viewsmfile;filename=latest-news.js"></script>';

	// This sets the latest support stuff.
	echo '
					<script>
						function smfCurrentVersion()
						{
							var smfVer, yourVer;

							if (!window.smfVersion)
								return;

							smfVer = document.getElementById("smfVersion");
							yourVer = document.getElementById("yourVersion");

							setInnerHTML(smfVer, window.smfVersion);

							var currentVersion = getInnerHTML(yourVer);
							if (currentVersion != window.smfVersion)
								setInnerHTML(yourVer, "<span class=\"alert\">" + currentVersion + "</span>");
						}
						addLoadEvent(smfCurrentVersion)
					</script>';
}
}

/**
 * Displays information about file versions installed, and compares them to current version.
 */
if (!function_exists('template_view_versions')) {
function template_view_versions()
{
	echo '
						<div id="section_header" class="cat_bar">
							<h3 class="catbg">
								', Lang::getTxt('admin_version_check', file: 'Admin'), '
							</h3>
						</div>
						<div class="information">', Lang::getTxt('version_check_desc', file: 'Admin'), '</div>
						<div id="versions">
							<table class="table_grid">
								<thead>
									<tr class="title_bar">
										<th class="half_table">
											<strong>', Lang::getTxt('admin_smffile', file: 'Admin'), '</strong>
										</th>
										<th class="quarter_table">
											<strong>', Lang::getTxt('dvc_your', file: 'Admin'), '</strong>
										</th>
										<th class="quarter_table">
											<strong>', Lang::getTxt('dvc_current', file: 'Admin'), '</strong>
										</th>
									</tr>
								</thead>
								<tbody>';

	// The current version of the core SMF package.
	echo '
									<tr class="windowbg">
										<td class="half_table">
											', Lang::getTxt('admin_smfpackage', file: 'Admin'), '
										</td>
										<td class="quarter_table">
											<em id="yourSMF">', Utils::$context['forum_version'], '</em>
										</td>
										<td class="quarter_table">
											<em id="currentSMF">??</em>
										</td>
									</tr>';

	// Now list all the root file versions, starting with the overall version (if all match!).
	echo '
									<tr class="windowbg">
										<td class="half_table">
											<a href="#" id="Root-link">', Lang::getTxt('dvc_root', file: 'Admin'), '</a>
										</td>
										<td class="quarter_table">
											<em id="yourRoot">??</em>
										</td>
										<td class="quarter_table">
											<em id="currentRoot">??</em>
										</td>
									</tr>
								</tbody>
							</table>

							<table id="Root" class="table_grid">
								<tbody>';

	// Loop through every source file displaying its version - using javascript.
	foreach (Utils::$context['root_versions'] as $filename => $version) {
		echo '
									<tr class="windowbg">
										<td class="half_table">
											', $filename, '
										</td>
										<td class="quarter_table">
											<em id="yourRoot', $filename, '">', $version, '</em>
										</td>
										<td class="quarter_table">
											<em id="currentRoot', $filename, '">??</em>
										</td>
									</tr>';
	}

	// Now list all the source file versions, starting with the overall version (if all match!).
	echo '
								</tbody>
							</table>
							<table id="Root" class="table_grid">
								<tbody>
									<tr class="windowbg">
										<td class="half_table">
											<a href="#" id="Sources-link">', Lang::getTxt('dvc_sources', file: 'Admin'), '</a>
										</td>
										<td class="quarter_table">
											<em id="yourSources">??</em>
										</td>
										<td class="quarter_table">
											<em id="currentSources">??</em>
										</td>
									</tr>
								</tbody>
							</table>

							<table id="Sources" class="table_grid">
								<tbody>';

	// Loop through every source file displaying its version - using javascript.
	foreach (Utils::$context['file_versions'] as $filename => $version) {
		echo '
									<tr class="windowbg">
										<td class="half_table">
											', $filename, '
										</td>
										<td class="quarter_table">
											<em id="yourSources', $filename, '">', $version, '</em>
										</td>
										<td class="quarter_table">
											<em id="currentSources', $filename, '">??</em>
										</td>
									</tr>';
	}

	// Default template files.
	echo '
								</tbody>
							</table>

							<table class="table_grid">
								<tbody>
									<tr class="windowbg">
										<td class="half_table">
											<a href="#" id="Default-link">', Lang::getTxt('dvc_default', file: 'Admin'), '</a>
										</td>
										<td class="quarter_table">
											<em id="yourDefault">??</em>
										</td>
										<td class="quarter_table">
											<em id="currentDefault">??</em>
										</td>
									</tr>
								</tbody>
							</table>

							<table id="Default" class="table_grid">
								<tbody>';

	foreach (Utils::$context['default_template_versions'] as $filename => $version) {
		echo '
									<tr class="windowbg">
										<td class="half_table">
											', $filename, '
										</td>
										<td class="quarter_table">
											<em id="yourDefault', $filename, '">', $version, '</em>
										</td>
										<td class="quarter_table">
											<em id="currentDefault', $filename, '">??</em>
										</td>
									</tr>';
	}

	// Now the language files...
	echo '
								</tbody>
							</table>

							<table class="table_grid">
								<tbody>
									<tr class="windowbg">
										<td class="half_table">
											<a href="#" id="Languages-link">', Lang::getTxt('dvc_languages', file: 'Admin'), '</a>
										</td>
										<td class="quarter_table">
											<em id="yourLanguages">??</em>
										</td>
										<td class="quarter_table">
											<em id="currentLanguages">??</em>
										</td>
									</tr>
								</tbody>
							</table>

							<table id="Languages" class="table_grid">
								<tbody>';

	foreach (Utils::$context['default_language_versions'] as $language => $files) {
		foreach ($files as $filename => $version) {
			echo '
									<tr class="windowbg">
										<td class="half_table">
											<em>', $language, '</em>/', $filename, '
										</td>
										<td class="quarter_table">
											<em id="yourLanguage_', $language, '_', $filename, '">', $version, '</em>
										</td>
										<td class="quarter_table">
											<em id="currentLanguage_', $language, '_', $filename, '">??</em>
										</td>
									</tr>';
		}
	}

	echo '
								</tbody>
							</table>';

	// Display the version information for the currently selected theme - if it is not the default one.
	if (!empty(Utils::$context['template_versions'])) {
		echo '
							<table class="table_grid">
								<tbody>
									<tr class="windowbg">
										<td class="half_table">
											<a href="#" id="Templates-link">', Lang::getTxt('dvc_templates', file: 'Admin'), '</a>
										</td>
										<td class="quarter_table">
											<em id="yourTemplates">??</em>
										</td>
										<td class="quarter_table">
											<em id="currentTemplates">??</em>
										</td>
									</tr>
								</tbody>
							</table>

							<table id="Templates" class="table_grid">
								<tbody>';

		foreach (Utils::$context['template_versions'] as $filename => $version) {
			echo '
									<tr class="windowbg">
										<td class="half_table">
											', $filename, '
										</td>
										<td class="quarter_table">
											<em id="yourTemplates', $filename, '">', $version, '</em>
										</td>
										<td class="quarter_table">
											<em id="currentTemplates', $filename, '">??</em>
										</td>
									</tr>';
		}

		echo '
								</tbody>
							</table>';
	}

	// Display the tasks files version.
	if (!empty(Utils::$context['tasks_versions'])) {
		echo '
							<table class="table_grid">
								<tbody>
									<tr class="windowbg">
										<td class="half_table">
											<a href="#" id="Tasks-link">', Lang::getTxt('dvc_tasks', file: 'Admin'), '</a>
										</td>
										<td class="quarter_table">
											<em id="yourTasks">??</em>
										</td>
										<td class="quarter_table">
											<em id="currentTasks">??</em>
										</td>
									</tr>
								</tbody>
							</table>

							<table id="Tasks" class="table_grid">
								<tbody>';

		foreach (Utils::$context['tasks_versions'] as $filename => $version) {
			echo '
									<tr class="windowbg">
										<td class="half_table">
											', $filename, '
										</td>
										<td class="quarter_table">
											<em id="yourTasks', $filename, '">', $version, '</em>
										</td>
										<td class="quarter_table">
											<em id="currentTasks', $filename, '">??</em>
										</td>
									</tr>';
		}

		echo '
								</tbody>
							</table>';
	}

	echo '
						</div><!-- #versions -->';

	/* Below is the hefty javascript for this. Upon opening the page it checks the current file versions with ones
	   held at simplemachines.org and works out if they are up to date. If they aren't it colors that files number
	   red. It also contains the function, swapOption, that toggles showing the detailed information for each of the
	   file categories. (sources, languages, and templates.) */
	echo '
					<script src="', Config::$scripturl, '?action=viewsmfile;filename=detailed-version.js"></script>
					<script>
						var oViewVersions = new smf_ViewVersions({
							aKnownLanguages: [
								\'', implode('\',
								\'', Utils::$context['default_known_languages']), '\'
							],
							oSectionContainerIds: {
								Sources: \'Sources\',
								Default: \'Default\',
								Languages: \'Languages\',
								Templates: \'Templates\',
								Tasks: \'Tasks\'
							}
						});
					</script>';

}
}

/**
 * Form for stopping people using naughty words, etc.
 */
if (!function_exists('template_edit_censored')) {
function template_edit_censored()
{
	if (!empty(Utils::$context['saved_successful'])) {
		echo '
					<div class="infobox">', Lang::getTxt('settings_saved', file: 'Admin'), '</div>';
	}

	// First section is for adding/removing words from the censored list.
	echo '
						<form id="admin_form_wrapper" action="', Config::$scripturl, '?action=admin;area=postsettings;sa=censor" method="post" accept-charset="UTF-8">
							<div id="section_header" class="cat_bar">
								<h3 class="catbg">
									', Lang::getTxt('admin_censored_words', file: 'Admin'), '
								</h3>
							</div>
							<div class="windowbg">
								<p>', Lang::getTxt('admin_censored_where', file: 'Admin'), '</p>';

	// Show text boxes for censoring [bad   ] => [good  ].
	foreach (Utils::$context['censored_words'] as $vulgar => $proper) {
		echo '
								<div class="block">
									<input type="text" name="censor_vulgar[]" value="', $vulgar, '" size="30"> =&gt; <input type="text" name="censor_proper[]" value="', $proper, '" size="30">
								</div>';
	}

	// Now provide a way to censor more words.
	echo '
								<div class="block">
									<input type="text" name="censor_vulgar[]" size="30"> =&gt; <input type="text" name="censor_proper[]" size="30">
								</div>
								<div id="moreCensoredWords"></div>
								<div class="block hidden" id="moreCensoredWords_link">
									<a class="button" href="#" onclick="addNewWord(); return false;">', Lang::getTxt('censor_clickadd', file: 'Admin'), '</a><br>
								</div>
								<script>
									document.getElementById("moreCensoredWords_link").classList.remove(\'hidden\');
								</script>
								<hr>
								<dl class="settings">
									<dt>
										<strong><label for="allow_no_censored">', Lang::getTxt('allow_no_censored', file: 'Themes'), '</label></strong>
									</dt>
									<dd>
										<input type="checkbox" name="allow_no_censored" value="1" id="allow_no_censored"', empty(Config::$modSettings['allow_no_censored']) ? '' : ' checked', '>
									</dd>
									<dt>
										<strong><label for="censorWholeWord_check">', Lang::getTxt('censor_whole_words', file: 'Admin'), '</label></strong>
									</dt>
									<dd>
										<input type="checkbox" name="censorWholeWord" value="1" id="censorWholeWord_check"', empty(Config::$modSettings['censorWholeWord']) ? '' : ' checked', '>
									</dd>
									<dt>
										<strong><label for="censorIgnoreCase_check">', Lang::getTxt('censor_case', file: 'Admin'), '</label></strong>
									</dt>
									<dd>
										<input type="checkbox" name="censorIgnoreCase" value="1" id="censorIgnoreCase_check"', empty(Config::$modSettings['censorIgnoreCase']) ? '' : ' checked', '>
									</dd>
									<dt>
										<a id="spoofdetector_censor_help" href="', Config::$scripturl, '?action=helpadmin;help=spoofdetector_censor" onclick="return reqOverlayDiv(this.href);"><span class="main_icons help" title="', Lang::getTxt('help', file: 'General'), '"></span></a>
										<strong><label for="spoofdetector_censor_check">', Lang::getTxt('spoofdetector_censor', file: 'Admin'), '</label></strong>
										<br>
										<span class="smalltext">', Lang::getTxt('spoofdetector_censor_desc', file: 'Admin'), '</span>

									</dt>
									<dd>
										<input type="checkbox" name="spoofdetector_censor" value="1" id="spoofdetector_censor_check"', empty(Config::$modSettings['spoofdetector_censor']) ? '' : ' checked', '>
									</dd>
								</dl>
								<input type="submit" name="save_censor" value="', Lang::getTxt('save', file: 'General'), '" class="button">
							</div><!-- .windowbg -->';

	// This table lets you test out your filters by typing in rude words and seeing what comes out.
	echo '
							<div class="cat_bar">
								<h3 class="catbg">
									', Lang::getTxt('censor_test', file: 'Admin'), '
								</h3>
							</div>
							<div class="windowbg">
								<p class="centertext">
									<input type="text" name="censortest" value="', empty(Utils::$context['censor_test']) ? '' : Utils::$context['censor_test'], '">
									<input type="submit" value="', Lang::getTxt('censor_test_save', file: 'Admin'), '" class="button">
								</p>
							</div>

							<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
							<input type="hidden" name="', Utils::$context['admin-censor_token_var'], '" value="', Utils::$context['admin-censor_token'], '">
						</form>';
}
}

/**
 * This is the page shown when we've temporarily paused things such as during maintenance tasks, sending newsletters, etc.
 */
if (!function_exists('template_not_done')) {
function template_not_done()
{
	echo '
						<div id="section_header" class="cat_bar">
							<h3 class="catbg">
								', Lang::getTxt('not_done_title', file: 'Admin'), '
							</h3>
						</div>
						<div class="windowbg">
							', Lang::getTxt('not_done_reason', file: 'Admin');

	if (!empty(Utils::$context['continue_percent'])) {
		echo '
							<div class="progress_bar">
								<span>', Utils::$context['continue_percent'], '%</span>
								<div class="bar" style="width: ', Utils::$context['continue_percent'], '%;"></div>
							</div>';
	}

	if (!empty(Utils::$context['substep_enabled'])) {
		echo '
							<div class="progress_bar progress_blue">
								<span>', Utils::$context['substep_title'], ' (', Utils::$context['substep_continue_percent'], '%)</span>
								<div class="bar" style="width: ', Utils::$context['substep_continue_percent'], '%;"></div>
							</div>';
	}

	echo '
							<form action="', Config::$scripturl, Utils::$context['continue_get_data'], '" method="post" accept-charset="UTF-8" name="autoSubmit" id="autoSubmit">';

	// Do we have a token?
	if (isset(Utils::$context['not_done_token'], Utils::$context[Utils::$context['not_done_token'] . '_token'],Utils::$context[Utils::$context['not_done_token'] . '_token_var'])) {
		echo '
							<input type="hidden" name="', Utils::$context[Utils::$context['not_done_token'] . '_token_var'], '" value="', Utils::$context[Utils::$context['not_done_token'] . '_token'], '">';
	}

	echo '
								<input type="submit" name="cont" value="', Lang::getTxt('not_done_continue', file: 'Admin'), '" class="button">
								', Utils::$context['continue_post_data'], '
							</form>
						</div><!-- .windowbg -->
					<script>
						doAutoSubmit(', Utils::$context['continue_countdown'], ', "', Lang::getTxt('not_done_continue', file: 'Admin'), '");
					</script>';
}
}

/**
 * Template for showing settings (Of any kind really!)
 */
if (!function_exists('template_show_settings')) {
function template_show_settings()
{
	if (!empty(Utils::$context['saved_successful'])) {
		echo '
					<div class="infobox">', Lang::getTxt('settings_saved', file: 'Admin'), '</div>';
	} elseif (!empty(Utils::$context['saved_failed'])) {
		echo '
					<div class="errorbox">', Lang::getTxt('settings_not_saved', ['reason' => Utils::$context['saved_failed']], file: 'Admin'), '</div>';
	}

	if (!empty(Utils::$context['settings_pre_javascript'])) {
		echo '
					<script>', Utils::$context['settings_pre_javascript'], '</script>';
	}

	if (!empty(Utils::$context['settings_insert_above'])) {
		echo Utils::$context['settings_insert_above'];
	}

	echo '
						<form id="admin_form_wrapper" action="', Utils::$context['post_url'], '" method="post" accept-charset="UTF-8"', !empty(Utils::$context['force_form_onsubmit']) ? ' onsubmit="' . Utils::$context['force_form_onsubmit'] . '"' : '', '>';

	// Is there a custom title?
	if (isset(Utils::$context['settings_title'])) {
		echo '
							<div class="cat_bar">
								<h3 class="catbg">', Utils::$context['settings_title'], '</h3>
							</div>';
	}

	// Have we got a message to display?
	if (!empty(Utils::$context['settings_message'])) {
		$tag = !empty(Utils::$context['settings_message']['tag']) ? Utils::$context['settings_message']['tag'] : 'span';

		echo '
							<div class="information noup">';

		if (is_array(Utils::$context['settings_message'])) {
			echo '
								<', $tag, !empty(Utils::$context['settings_message']['class']) ? ' class="' . Utils::$context['settings_message']['class'] . '"' : '', '>
									', Utils::$context['settings_message']['label'], '
								</', $tag, '>';
		} else {
		echo Utils::$context['settings_message'];
		}

		echo '
							</div>';
	}

	// Filter out any redundant separators before we start the loop
	Utils::$context['config_vars'] = array_filter(
		Utils::$context['config_vars'],
		function ($v) {
			static $config_vars, $prev;

			$at_start = is_null($config_vars);
			$config_vars = $at_start ? Utils::$context['config_vars'] : $config_vars;

			$next = next($config_vars);
			$at_end = key($config_vars) === null;

			if (!$at_start && !$at_end) {
				$div_types = ['title', 'desc'];
				$at_start = isset($prev['type']) && in_array($prev['type'], $div_types);
				$at_end = isset($next['type']) && in_array($next['type'], $div_types);
			}

			$prev = $v;

			return ($v === '' && ($at_start || $at_end || $v === $next)) ? false : true;
		},
	);

	// Now actually loop through all the variables.
	$is_open = false;

	foreach (Utils::$context['config_vars'] as $config_var) {
		// Is it a title or a description?
		if (is_array($config_var) && ($config_var['type'] == 'title' || $config_var['type'] == 'desc')) {
			// Not a list yet?
			if ($is_open) {
				$is_open = false;
				echo '
									</dl>
							</div>';
			}

			// A title?
			if ($config_var['type'] == 'title') {
				echo '
							<div class="cat_bar">
								<h3 class="', !empty($config_var['class']) ? $config_var['class'] : 'catbg', '"', !empty($config_var['force_div_id']) ? ' id="' . $config_var['force_div_id'] . '"' : '', '>
									', ($config_var['help'] ? '<a href="' . Config::$scripturl . '?action=helpadmin;help=' . $config_var['help'] . '" onclick="return reqOverlayDiv(this.href);" class="help"><span class="main_icons help" title="' . Lang::getTxt('help', file: 'General') . '"></span></a>' : ''), '
									', $config_var['label'], '
								</h3>
							</div>';
			}
			// A description?
			else {
				echo '
							<div class="information noup">
								', $config_var['label'], '
							</div>';
			}

			continue;
		}

		// Not a list yet?
		if (!$is_open) {
			$is_open = true;
			echo '
							<div class="windowbg noup">
								<dl class="settings">';
		}

		// Hang about? Are you pulling my leg - a callback?!
		if (is_array($config_var) && $config_var['type'] == 'callback') {
			if (function_exists('template_callback_' . $config_var['name'])) {
				call_user_func('template_callback_' . $config_var['name']);
			}

			continue;
		}

		if (is_array($config_var)) {
			// First off, is this a span like a message?
			if (in_array($config_var['type'], ['message', 'warning'])) {
				echo '
									<dd', $config_var['type'] == 'warning' ? ' class="alert"' : '', (!empty($config_var['force_div_id']) ? ' id="' . $config_var['force_div_id'] . '_dd"' : ''), '>
										', $config_var['label'], '
									</dd>';
			}
			// Otherwise it's an input box of some kind.
			else {
				echo '
									<dt', is_array($config_var) && !empty($config_var['force_div_id']) ? ' id="' . $config_var['force_div_id'] . '"' : '', '>';

				// Some quick helpers...
				$javascript = $config_var['javascript'];
				$disabled = !empty($config_var['disabled']) ? ' disabled' : '';
				$subtext = !empty($config_var['subtext']) ? '<br><span class="smalltext"> ' . $config_var['subtext'] . '</span>' : '';
				$placeholder = !empty($config_var['placeholder']) ? ' placeholder="' . $config_var['placeholder'] . '"' : '';

				// Various HTML5 input types that are basically enhanced textboxes
				$text_types = ['color', 'date', 'datetime', 'datetime-local', 'email', 'month', 'time'];

				// Show the [?] button.
				if ($config_var['help']) {
					echo '
										<a id="setting_', $config_var['name'], '_help" href="', Config::$scripturl, '?action=helpadmin;help=', $config_var['help'], '" onclick="return reqOverlayDiv(this.href);"><span class="main_icons help" title="', Lang::getTxt('help', file: 'General'), '"></span></a> ';
				}

				echo '
										<a id="setting_', $config_var['name'], '"></a> <span', ($config_var['disabled'] ? ' style="color: #777777;"' : ($config_var['invalid'] ? ' class="error"' : '')), '><label', ($config_var['type'] == 'boards' || $config_var['type'] == 'permissions' ? '' : ' for="' . $config_var['name'] . '"'), '>', $config_var['label'], '</label>', $subtext, ($config_var['type'] == 'password' ? '<br><em>' . Lang::getTxt('admin_confirm_password', file: 'Admin') . '</em>' : ''), '</span>
									</dt>
									<dd', (!empty($config_var['force_div_id']) ? ' id="' . $config_var['force_div_id'] . '_dd"' : ''), '>',
										$config_var['preinput'];

				// Show a check box.
				if ($config_var['type'] == 'check') {
					echo '
										<input type="checkbox"', $javascript, $disabled, ' name="', $config_var['name'], '" id="', $config_var['name'], '"', ($config_var['value'] ? ' checked' : ''), ' value="1">';
				}
				// Escape (via htmlspecialchars.) the text box.
				elseif ($config_var['type'] == 'password') {
					echo '
										<input type="password"', $disabled, $javascript, ' name="', $config_var['name'], '[0]"', ($config_var['size'] ? ' size="' . $config_var['size'] . '"' : ''), ' value="*#fakepass#*" onfocus="this.value = \'\'; this.form.', $config_var['name'], '.disabled = false;"><br>
										<input type="password" disabled id="', $config_var['name'], '" name="', $config_var['name'], '[1]"', ($config_var['size'] ? ' size="' . $config_var['size'] . '"' : ''), '>';
				}
				// Show a selection box.
				elseif ($config_var['type'] == 'select') {
					if ($config_var['name'] === 'default_timezone') {
						template_timezone_select($config_var['name'], $config_var['value'] ?? '', (int) $disabled);
					} else {
						echo '
										<select name="', $config_var['name'], '" id="', $config_var['name'], '" ', $javascript, $disabled, (!empty($config_var['multiple']) ? ' multiple' : ''), ' size="', $config_var['size'], '">';

						foreach ($config_var['data'] as $option) {
							echo '
											<option value="', $option[0], '"', (!empty($config_var['value']) && ($option[0] == $config_var['value'] || (!empty($config_var['multiple']) && in_array($option[0], $config_var['value']))) ? ' selected' : ''), '>', $option[1], '</option>';
						}

						echo '
										</select>';
					}
				}

				// Show a color box
				elseif ($config_var['type'] == 'color') {
					echo '
										<input name="', $config_var['name'], '" id="', $config_var['name'], '" data-coloris value="', $config_var['value'], '">';
				}

				// List of boards? This requires getBoardList() having been run and the results in Utils::$context['board_list'].
				elseif ($config_var['type'] == 'boards') {
					$first = true;
					echo '
										<a href="#" class="board_selector">[ ', Lang::getTxt('select_boards_from_list', file: 'ManageSettings'), ' ]</a>
										<fieldset>
											<legend class="board_selector">
												<a href="#">', Lang::getTxt('select_boards_from_list', file: 'ManageSettings'), '</a>
											</legend>';

					foreach (Utils::$context['board_list'] as $id_cat => $cat) {
						if (!$first) {
							echo '
											<hr>';
						}
						echo '
											<strong>', $cat['name'], '</strong>
											<ul>';

						foreach ($cat['boards'] as $id_board => $brd) {
							echo '
												<li><label><input type="checkbox" name="', $config_var['name'], '[', $brd['id'], ']" value="1"', in_array($brd['id'], $config_var['value']) ? ' checked' : '', '> ', $brd['child_level'] > 0 ? str_repeat('&nbsp; &nbsp;', $brd['child_level']) : '', $brd['name'], '</label></li>';
						}

						echo '
											</ul>';
						$first = false;
					}
					echo '
											<hr />
											<input type="checkbox" onclick="invertAll(this, this.form, \'' . $config_var['name'] . '[\');">
											<span>', Lang::getTxt('check_all', file: 'General'), '</span>
										</fieldset>';
				}
				// Text area?
				elseif ($config_var['type'] == 'large_text') {
					echo '
										<textarea rows="', (!empty($config_var['size']) ? $config_var['size'] : (!empty($config_var['rows']) ? $config_var['rows'] : 4)), '" cols="', (!empty($config_var['cols']) ? $config_var['cols'] : 30), '" ', $javascript, $disabled, ' name="', $config_var['name'], '" id="', $config_var['name'], '">', $config_var['value'], '</textarea>';
				}
				// Permission group?
				elseif ($config_var['type'] == 'permissions') {
					Permissions::theme_inline_permissions($config_var['name']);
				}

				// BBC selection?
				elseif ($config_var['type'] == 'bbc') {
					echo '
										<fieldset id="', $config_var['name'], '">
											<legend>', Utils::$context['bbc_sections'][$config_var['name']]['title'], '</legend>
											<ul>';

					foreach (Utils::$context['bbc_sections'][$config_var['name']]['columns'] as $bbcColumn) {
						foreach ($bbcColumn as $bbcTag) {
							echo '
												<li class="list_bbc floatleft">
													<input type="checkbox" name="', $config_var['name'], '_enabledTags[]" id="tag_', $config_var['name'], '_', $bbcTag['tag'], '" value="', $bbcTag['tag'], '"', !in_array($bbcTag['tag'], Utils::$context['bbc_sections'][$config_var['name']]['disabled']) ? ' checked' : '', in_array($bbcTag['tag'], Utils::$context['bbc_sections'][$config_var['name']]['forced']) ? ' disabled' : '', '> <label for="tag_', $config_var['name'], '_', $bbcTag['tag'], '">', $bbcTag['tag'], '</label>', $bbcTag['show_help'] ? ' <a href="' . Config::$scripturl . '?action=helpadmin;help=tag_' . $bbcTag['tag'] . '" onclick="return reqOverlayDiv(this.href);" class="main_icons help"></a>' : '', '
												</li>';
						}
					}
					echo '					</ul>
											<input type="checkbox" id="bbc_', $config_var['name'], '_select_all" onclick="invertAll(this, this.form, \'', $config_var['name'], '_enabledTags\');"', Utils::$context['bbc_sections'][$config_var['name']]['all_selected'] ? ' checked' : '', '> <label for="bbc_', $config_var['name'], '_select_all"><em>', Lang::getTxt('enabled_bbc_select_all', file: 'Admin'), '</em></label>
										</fieldset>';
				}
				// A simple message?
				elseif ($config_var['type'] == 'var_message') {
					echo '
										<div', !empty($config_var['name']) ? ' id="' . $config_var['name'] . '"' : '', '>
											', $config_var['var_message'], '
										</div>';
				}
				// Assume it must be a text box
				else {
					// Figure out the exact type - use "number" for "float" and "int".
					$type = in_array($config_var['type'], $text_types) ? $config_var['type'] : ($config_var['type'] == 'int' || $config_var['type'] == 'float' ? 'number' : 'text');

					// Extra options for float/int values - how much to decrease/increase by, the min value and the max value
					// The step - only set if incrementing by something other than 1 for int or 0.1 for float
					$step = isset($config_var['step']) ? ' step="' . $config_var['step'] . '"' : ($config_var['type'] == 'float' ? ' step="0.1"' : '');

					// Minimum allowed value for this setting. SMF forces a default of 0 if not specified in the settings
					$min = isset($config_var['min']) ? ' min="' . $config_var['min'] . '"' : '';

					// Maximum allowed value for this setting.
					$max = isset($config_var['max']) ? ' max="' . $config_var['max'] . '"' : '';

					// Some input fields allow multiple.
					$multiple = $type === 'email' && (!empty($config_var['multiple']) ? ' multiple' : '');

					echo '
										<input type="', $type, '"', $javascript, $disabled, ' name="', $config_var['name'], '" id="', $config_var['name'], '" value="', $config_var['value'], '"', ($config_var['size'] ? ' size="' . $config_var['size'] . '"' : ''), '', $min . $max . $step, $multiple, $placeholder, '>';
				}

				echo isset($config_var['postinput']) ? '
											' . $config_var['postinput'] : '', '
									</dd>';
			}
		} else {
			// Just show a separator.
			if ($config_var == '') {
				echo '
								</dl>
								<hr>
								<dl class="settings">';
			} else {
			echo '
									<dt>
										<strong>' . $config_var . '</strong>
									</dt>
									<dd></dd>';
			}
		}
	}

	if ($is_open) {
		echo '
								</dl>';
	}

	if (empty(Utils::$context['settings_save_dont_show'])) {
		echo '
								<input type="submit" value="', Lang::getTxt('save', file: 'General'), '"', (!empty(Utils::$context['save_disabled']) ? ' disabled' : ''), (!empty(Utils::$context['settings_save_onclick']) ? ' onclick="' . Utils::$context['settings_save_onclick'] . '"' : ''), ' class="button">';
	}

	if ($is_open) {
		echo '
							</div><!-- .windowbg -->';
	}

	// At least one token has to be used!
	if (isset(Utils::$context['admin-ssc_token'])) {
		echo '
							<input type="hidden" name="', Utils::$context['admin-ssc_token_var'], '" value="', Utils::$context['admin-ssc_token'], '">';
	}

	if (isset(Utils::$context['admin-dbsc_token'])) {
		echo '
							<input type="hidden" name="', Utils::$context['admin-dbsc_token_var'], '" value="', Utils::$context['admin-dbsc_token'], '">';
	}

	if (isset(Utils::$context['admin-mp_token'])) {
		echo '
							<input type="hidden" name="', Utils::$context['admin-mp_token_var'], '" value="', Utils::$context['admin-mp_token'], '">';
	}

	echo '
							<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
						</form>';

	if (!empty(Utils::$context['settings_post_javascript'])) {
		echo '
					<script>
						', Utils::$context['settings_post_javascript'], '
					</script>';
	}

	if (!empty(Utils::$context['settings_insert_below'])) {
		echo Utils::$context['settings_insert_below'];
	}

	// We may have added a board listing. If we did, we need to make it work.
	Theme::addInlineJavascript('
		$("legend.board_selector").closest("fieldset").hide();
		$("a.board_selector").click(function(e) {
			e.preventDefault();
			$(this).hide().next("fieldset").show();
		});
		$("fieldset legend.board_selector a").click(function(e) {
			e.preventDefault();
			$(this).closest("fieldset").hide().prev("a").show();
		});
	', true);
}
}

/**
 * Template for showing custom profile fields.
 */
if (!function_exists('template_show_custom_profile')) {
function template_show_custom_profile()
{
	if (!empty(Utils::$context['saved_successful'])) {
		echo '
					<div class="infobox">', Lang::getTxt('settings_saved', file: 'Admin'), '</div>';
	}

	// Standard fields.
	template_show_list('standard_profile_fields');

	echo '
					<script>
						var iNumChecks = document.forms.standardProfileFields.length;
						for (var i = 0; i < iNumChecks; i++)
							if (document.forms.standardProfileFields[i].id.indexOf(\'reg_\') == 0)
								document.forms.standardProfileFields[i].disabled = document.forms.standardProfileFields[i].disabled || !document.getElementById(\'active_\' + document.forms.standardProfileFields[i].id.substr(4)).checked;
					</script>
					<br>';

	// Custom fields.
	template_show_list('custom_profile_fields');
}
}

/**
 * Template for editing a custom profile field
 */
if (!function_exists('template_edit_profile_field')) {
function template_edit_profile_field()
{
	// All the javascript for this page - quite a bit in script.js!
	echo '
					<script>
						var startOptID = ', count(Utils::$context['field']['options']), ';
					</script>';

	// any errors messages to show?
	if (isset($_GET['msg'])) {
		if (Lang::txtExists('custom_option_' . $_GET['msg'], file: 'Errors')) {
			echo '
					<div class="errorbox">',
						Lang::getTxt('custom_option_' . $_GET['msg'], file: 'Errors'), '
					</div>';
		}
	}

	echo '
						<form action="', Config::$scripturl, '?action=admin;area=featuresettings;sa=profileedit;fid=', Utils::$context['fid'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], '" method="post" accept-charset="UTF-8">
							<div id="section_header" class="cat_bar">
								<h3 class="catbg">', Utils::$context['page_title'], '</h3>
							</div>
							<div class="windowbg">
								<fieldset>
									<legend>', Lang::getTxt('custom_edit_general', file: 'ManageSettings'), '</legend>

									<dl class="settings">
										<dt>
											<a id="field_name_help" href="', Config::$scripturl, '?action=helpadmin;help=translatable_fields" onclick="return reqOverlayDiv(this.href);" class="help"><span class="main_icons help" title="', Lang::getTxt('help', file: 'General'), '"></span></a>
											<strong><label for="field_name">', Lang::getTxt('custom_edit_name', file: 'ManageSettings'), '</label></strong><br>
											<span class="smalltext">', Lang::getTxt('custom_edit_name_desc', file: 'ManageSettings'), '</span>
										</dt>
										<dd>
											<input type="text" name="field_name" id="field_name" value="', Utils::$context['field']['name'], '" size="20" maxlength="40">
										</dd>
										<dt>
											<a id="field_desc_help" href="', Config::$scripturl, '?action=helpadmin;help=translatable_fields" onclick="return reqOverlayDiv(this.href);" class="help">
												<span class="main_icons help" title="', Lang::getTxt('help', file: 'General'), '"></span>
											</a>
											<strong><label for="field_desc">', Lang::getTxt('custom_edit_desc', file: 'ManageSettings'), '</label></strong><br>
											<span class="smalltext">', Lang::getTxt('custom_edit_name_desc', file: 'ManageSettings'), '</span>
										</dt>
										<dd>
											<textarea name="field_desc" id="field_desc" rows="3" cols="40">', Utils::$context['field']['desc'], '</textarea>
										</dd>
										<dt>
											<strong><label for="profile_area">', Lang::getTxt('custom_edit_profile', file: 'ManageSettings'), '</label></strong><br>
											<span class="smalltext">', Lang::getTxt('custom_edit_profile_desc', file: 'ManageSettings'), '</span>
										</dt>
										<dd>
											<select name="profile_area" id="profile_area">
												<option value="none"', Utils::$context['field']['profile_area'] == 'none' ? ' selected' : '', '>', Lang::getTxt('custom_edit_profile_none', file: 'ManageSettings'), '</option>
												<option value="account"', Utils::$context['field']['profile_area'] == 'account' ? ' selected' : '', '>', Lang::getTxt('account', file: 'General'), '</option>
												<option value="forumprofile"', Utils::$context['field']['profile_area'] == 'forumprofile' ? ' selected' : '', '>', Lang::getTxt('forumprofile', file: 'General'), '</option>
												<option value="theme"', Utils::$context['field']['profile_area'] == 'theme' ? ' selected' : '', '>', Lang::getTxt('theme', file: 'General'), '</option>
											</select>
										</dd>
										<dt>
											<a id="field_reg_require" href="', Config::$scripturl, '?action=helpadmin;help=field_reg_require" onclick="return reqOverlayDiv(this.href);" class="help"><span class="main_icons help" title="', Lang::getTxt('help', file: 'General'), '"></span></a>
											<strong><label for="reg">', Lang::getTxt('custom_edit_registration', file: 'ManageSettings'), '</label></strong>
										</dt>
										<dd>
											<select name="reg" id="reg">
												<option value="0"', Utils::$context['field']['reg'] == 0 ? ' selected' : '', '>', Lang::getTxt('custom_edit_registration_disable', file: 'ManageSettings'), '</option>
												<option value="1"', Utils::$context['field']['reg'] == 1 ? ' selected' : '', '>', Lang::getTxt('custom_edit_registration_allow', file: 'ManageSettings'), '</option>
												<option value="2"', Utils::$context['field']['reg'] == 2 ? ' selected' : '', '>', Lang::getTxt('custom_edit_registration_require', file: 'ManageSettings'), '</option>
											</select>
										</dd>
										<dt>
											<strong><label for="display">', Lang::getTxt('custom_edit_display', file: 'ManageSettings'), '</label></strong>
										</dt>
										<dd>
											<input type="checkbox" name="display" id="display"', Utils::$context['field']['display'] ? ' checked' : '', '>
										</dd>
										<dt>
											<strong><label for="mlist">', Lang::getTxt('custom_edit_mlist', file: 'ManageSettings'), '</label></strong>
										</dt>
										<dd>
											<input type="checkbox" name="mlist" id="show_mlist"', Utils::$context['field']['mlist'] ? ' checked' : '', '>
										</dd>
										<dt>
											<strong><label for="placement">', Lang::getTxt('custom_edit_placement', file: 'ManageSettings'), '</label></strong>
										</dt>
										<dd>
											<select name="placement" id="placement">';

	foreach (Utils::$context['cust_profile_fields_placement'] as $order => $name) {
		echo '
												<option value="', $order, '"', Utils::$context['field']['placement'] == $order ? ' selected' : '', '>', Lang::getTxt('custom_profile_placement_' . $name, file: 'ManageSettings'), '</option>';
	}

	echo '
											</select>
										</dd>
										<dt>
											<a id="field_show_enclosed" href="', Config::$scripturl, '?action=helpadmin;help=field_show_enclosed" onclick="return reqOverlayDiv(this.href);" class="help"><span class="main_icons help" title="', Lang::getTxt('help', file: 'General'), '"></span></a>
											<strong><label for="enclose">', Lang::getTxt('custom_edit_enclose', file: 'ManageSettings'), '</label></strong><br>
											<span class="smalltext">', Lang::getTxt('custom_edit_enclose_desc', file: 'ManageSettings'), '</span>
										</dt>
										<dd>
											<textarea name="enclose" id="enclose" rows="10" cols="50">', @Utils::$context['field']['enclose'], '</textarea>
										</dd>
									</dl>
								</fieldset>
								<fieldset>
									<legend>', Lang::getTxt('custom_edit_input', file: 'ManageSettings'), '</legend>
									<dl class="settings">
										<dt>
											<strong><label for="field_type">', Lang::getTxt('custom_edit_picktype', file: 'ManageSettings'), '</label></strong>
										</dt>
										<dd>
											<select name="field_type" id="field_type" onchange="updateInputBoxes();">';

	foreach (['text', 'textarea', 'select', 'radio', 'check'] as $field_type) {
		echo '
												<option value="', $field_type, '"', Utils::$context['field']['type'] == $field_type ? ' selected' : '', '>', Lang::getTxt('custom_profile_type_' . $field_type, file: 'ManageSettings'), '</option>';
	}

	echo '
											</select>
										</dd>
										<dt id="max_length_dt">
											<strong><label for="max_length_dd">', Lang::getTxt('custom_edit_max_length', file: 'ManageSettings'), '</label></strong><br>
											<span class="smalltext">', Lang::getTxt('custom_edit_max_length_desc', file: 'ManageSettings'), '</span>
										</dt>
										<dd>
											<input type="text" name="max_length" id="max_length_dd" value="', Utils::$context['field']['max_length'], '" size="7" maxlength="6">
										</dd>
										<dt id="dimension_dt">
											<strong><label for="dimension_dd">', Lang::getTxt('custom_edit_dimension', file: 'ManageSettings'), '</label></strong>
										</dt>
										<dd id="dimension_dd">
											<strong>', Lang::getTxt('custom_edit_dimension_row', file: 'ManageSettings'), '</strong> <input type="text" name="rows" value="', Utils::$context['field']['rows'], '" size="5" maxlength="3">
											<strong>', Lang::getTxt('custom_edit_dimension_col', file: 'ManageSettings'), '</strong> <input type="text" name="cols" value="', Utils::$context['field']['cols'], '" size="5" maxlength="3">
										</dd>
										<dt id="bbc_dt">
											<strong><label for="bbc_dd">', Lang::getTxt('custom_edit_bbc', file: 'ManageSettings'), '</label></strong>
										</dt>
										<dd>
											<input type="checkbox" name="bbc" id="bbc_dd"', Utils::$context['field']['bbc'] ? ' checked' : '', '>
										</dd>
										<dt id="options_dt">
											<a href="', Config::$scripturl, '?action=helpadmin;help=customoptions" onclick="return reqOverlayDiv(this.href);" class="help"><span class="main_icons help" title="', Lang::getTxt('help', file: 'General'), '"></span></a>
											<strong><label for="options_dd">', Lang::getTxt('custom_edit_options', file: 'ManageSettings'), '</label></strong><br>
											<span class="smalltext">', Lang::getTxt('custom_edit_options_desc', file: 'ManageSettings'), '</span>
											<br>
											<span>', Lang::getTxt('custom_edit_name_desc', file: 'ManageSettings'), '</span>
										</dt>
										<dd id="options_dd">';

	foreach (Utils::$context['field']['options'] as $k => $option) {
		echo '
											', $k == 0 ? '' : '<br>', '<input type="radio" name="default_select" value="', $k, '"', Utils::$context['field']['default_select'] == $option ? ' checked' : '', '><input type="text" name="select_option[', $k, ']" value="', $option, '">';
	}

	echo '
											<span id="addopt"></span>
											[<a href="" onclick="addOption(); return false;">', Lang::getTxt('custom_edit_options_more', file: 'ManageSettings'), '</a>]
										</dd>
										<dt id="default_dt">
											<strong><label for="default_dd">', Lang::getTxt('custom_edit_default', file: 'ManageSettings'), '</label></strong>
										</dt>
										<dd>
											<input type="checkbox" name="default_check" id="default_dd"', Utils::$context['field']['default_check'] ? ' checked' : '', '>
										</dd>
									</dl>
								</fieldset>
								<fieldset>
									<legend>', Lang::getTxt('custom_edit_advanced', file: 'ManageSettings'), '</legend>
									<dl class="settings">
										<dt id="mask_dt">
											<a id="custom_mask" href="', Config::$scripturl, '?action=helpadmin;help=custom_mask" onclick="return reqOverlayDiv(this.href);" class="help"><span class="main_icons help" title="', Lang::getTxt('help', file: 'General'), '"></span></a>
											<strong><label for="mask">', Lang::getTxt('custom_edit_mask', file: 'ManageSettings'), '</label></strong><br>
											<span class="smalltext">', Lang::getTxt('custom_edit_mask_desc', file: 'ManageSettings'), '</span>
										</dt>
										<dd>
											<select name="mask" id="mask" onchange="updateInputBoxes();">
												<option value="nohtml"', Utils::$context['field']['mask'] == 'nohtml' ? ' selected' : '', '>', Lang::getTxt('custom_edit_mask_nohtml', file: 'ManageSettings'), '</option>
												<option value="email"', Utils::$context['field']['mask'] == 'email' ? ' selected' : '', '>', Lang::getTxt('custom_edit_mask_email', file: 'ManageSettings'), '</option>
												<option value="number"', Utils::$context['field']['mask'] == 'number' ? ' selected' : '', '>', Lang::getTxt('custom_edit_mask_number', file: 'ManageSettings'), '</option>
												<option value="regex"', str_starts_with(Utils::$context['field']['mask'], 'regex') ? ' selected' : '', '>', Lang::getTxt('custom_edit_mask_regex', file: 'ManageSettings'), '</option>
											</select>
											<br>
											<span id="regex_div">
												<input type="text" name="regex" value="', Utils::$context['field']['regex'], '" size="30">
											</span>
										</dd>
										<dt>
											<strong><label for="private">', Lang::getTxt('custom_edit_privacy', file: 'ManageSettings'), '</label></strong><br>
											<span class="smalltext">', Lang::getTxt('custom_edit_privacy_desc', file: 'ManageSettings'), '</span>
										</dt>
										<dd>
											<select name="private" id="private" onchange="updateInputBoxes();">
												<option value="0"', Utils::$context['field']['private'] == 0 ? ' selected' : '', '>', Lang::getTxt('custom_edit_privacy_all', file: 'ManageSettings'), '</option>
												<option value="1"', Utils::$context['field']['private'] == 1 ? ' selected' : '', '>', Lang::getTxt('custom_edit_privacy_see', file: 'ManageSettings'), '</option>
												<option value="2"', Utils::$context['field']['private'] == 2 ? ' selected' : '', '>', Lang::getTxt('custom_edit_privacy_owner', file: 'ManageSettings'), '</option>
												<option value="3"', Utils::$context['field']['private'] == 3 ? ' selected' : '', '>', Lang::getTxt('custom_edit_privacy_none', file: 'ManageSettings'), '</option>
											</select>
										</dd>
										<dt id="can_search_dt">
											<strong><label for="can_search_dd">', Lang::getTxt('custom_edit_can_search', file: 'ManageSettings'), '</label></strong><br>
											<span class="smalltext">', Lang::getTxt('custom_edit_can_search_desc', file: 'ManageSettings'), '</span>
										</dt>
										<dd>
											<input type="checkbox" name="can_search" id="can_search_dd"', Utils::$context['field']['can_search'] ? ' checked' : '', '>
										</dd>
										<dt>
											<strong><label for="can_search_check">', Lang::getTxt('custom_edit_active', file: 'ManageSettings'), '</label></strong><br>
											<span class="smalltext">', Lang::getTxt('custom_edit_active_desc', file: 'ManageSettings'), '</span>
										</dt>
										<dd>
											<input type="checkbox" name="active" id="can_search_check"', Utils::$context['field']['active'] ? ' checked' : '', '>
										</dd>
									</dl>
								</fieldset>
								<input type="submit" name="save" value="', Lang::getTxt('save', file: 'General'), '" class="button">';

	if (Utils::$context['fid']) {
		echo '
								<input type="submit" name="delete" value="', Lang::getTxt('delete', file: 'General'), '" data-confirm="', Lang::getTxt('custom_edit_delete_sure', file: 'ManageSettings'), '" class="button you_sure">';
	}

	echo '
							</div><!-- .windowbg -->
							<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
							<input type="hidden" name="', Utils::$context['admin-ecp_token_var'], '" value="', Utils::$context['admin-ecp_token'], '">
						</form>';

	// Get the javascript bits right!
	echo '
					<script>
						updateInputBoxes();
					</script>';
}
}

/**
 * Results page for an admin search.
 */
if (!function_exists('template_admin_search_results')) {
function template_admin_search_results()
{
	echo '
						<div id="section_header" class="cat_bar">
							<h3 class="catbg">
								<span id="quick_search_results">
									', Lang::getTxt('admin_search_results_desc', Utils::$context, file: 'Admin'), '
								</span>
							</h3>
							', template_admin_quick_search(), '
						</div><!-- #section_header -->
						<div class="windowbg generic_list_wrapper">';

	if (empty(Utils::$context['search_results'])) {
		echo '
							<p class="centertext">
								<strong>', Lang::getTxt('admin_search_results_none', file: 'Admin'), '</strong>
							</p>';
	} else {
		echo '
							<ol class="search_results">';

		foreach (Utils::$context['search_results'] as $result) {
			// Is it a result from the online manual?
			if (Utils::$context['search_type'] == 'online') {
				echo '
								<li>
									<p>
										<a href="', Utils::$context['doc_scripturl'], str_replace(' ', '_', $result['title']), '" target="_blank" rel="noopener"><strong>', $result['title'], '</strong></a>
									</p>
									<p class="double_height">
										', $result['snippet'], '
									</p>
								</li>';
			}
			// Otherwise it's... not!
			else {
				echo '
								<li>
									<a href="', $result['url'], '"><strong>', $result['name'], '</strong></a> [', Lang::txtExists('admin_search_section_' . $result['type'], file: 'Admin') ? Lang::getTxt('admin_search_section_' . $result['type'], file: 'Admin') : $result['type'], ']';

				if ($result['help']) {
					echo '
									<p class="double_height">', $result['help'], '</p>';
				}

				echo '
								</li>';
			}
		}
		echo '
							</ol>';
	}

	echo '
						</div><!-- .generic_list_wrapper -->';
}
}

/**
 * This little beauty shows questions and answer from the captcha type feature.
 */
if (!function_exists('template_callback_question_answer_list')) {
function template_callback_question_answer_list()
{
	foreach (Utils::$context['languages'] as $lang_id => $lang) {
		$lang_id = strtr($lang_id, ['-utf8' => '']);
		$lang['name'] = strtr($lang['name'], ['-utf8' => '']);

		echo '
						<dt id="qa_dt_', $lang_id, '" class="qa_link">
							<a href="javascript:void(0);">[ ', $lang['name'], ' ]</a>
						</dt>
						<fieldset id="qa_fs_', $lang_id, '" class="qa_fieldset">
							<legend><a href="javascript:void(0);">', $lang['name'], '</a></legend>
							<dl class="settings">
								<dt>
									<strong>', Lang::getTxt('setup_verification_question', file: 'ManageSettings'), '</strong>
								</dt>
								<dd>
									<strong>', Lang::getTxt('setup_verification_answer', file: 'ManageSettings'), '</strong>
								</dd>';

		if (!empty(Utils::$context['qa_by_lang'][$lang_id])) {
			foreach (Utils::$context['qa_by_lang'][$lang_id] as $q_id) {
				$question = Utils::$context['question_answers'][$q_id];

				echo '
								<dt>
									<input type="text" name="question[', $lang_id, '][', $q_id, ']" value="', $question['question'], '" size="50" class="verification_question">
								</dt>
								<dd>';

				foreach ($question['answers'] as $answer) {
					echo '
									<input type="text" name="answer[', $lang_id, '][', $q_id, '][]" value="', $answer, '" size="50" class="verification_answer">';
				}

				echo '
									<div class="qa_add_answer"><a href="javascript:void(0);">[ ', Lang::getTxt('setup_verification_add_answer', file: 'ManageSettings'), ' ]</a></div>
								</dd>';
			}
		}

		echo '
								<dt class="qa_add_question"><a href="javascript:void(0);">[ ', Lang::getTxt('setup_verification_add_more', file: 'ManageSettings'), ' ]</a></dt>
							</dl>
						</fieldset>';
	}
}
}

/**
 * Repairing boards.
 */
if (!function_exists('template_repair_boards')) {
function template_repair_boards()
{
	echo '
						<div id="section_header" class="cat_bar">
							<h3 class="catbg">',
								Utils::$context['error_search'] ? Lang::getTxt('errors_list', file: 'Admin') : Lang::getTxt('errors_fixing', file: 'Admin'), '
							</h3>
						</div>
						<div class="windowbg">';

	// Are we actually fixing them, or is this just a prompt?
	if (Utils::$context['error_search']) {
		if (!empty(Utils::$context['to_fix'])) {
			echo '
							', Lang::getTxt('errors_found', file: 'Admin'), '
							<ul>';

			foreach (Utils::$context['repair_errors'] as $error) {
				echo '
								<li>
									', $error, '
								</li>';
			}

			echo '
							</ul>
							<p>
								', Lang::getTxt('errors_fix', file: 'Admin'), '
							</p>
							<p class="padding">
								<strong><a href="', Config::$scripturl, '?action=admin;area=repairboards;fixErrors;', Utils::$context['session_var'], '=', Utils::$context['session_id'], ';', Utils::$context['admin-repairboards_token_var'], '=', Utils::$context['admin-repairboards_token'], '">', Lang::getTxt('yes', file: 'General'), '</a> - <a href="', Config::$scripturl, '?action=admin;area=maintain">', Lang::getTxt('no', file: 'General'), '</a></strong>
							</p>';
		} else {
		echo '
							<p>', Lang::getTxt('maintain_no_errors', file: 'Admin'), '</p>
							<p class="padding">
								<a href="', Config::$scripturl, '?action=admin;area=maintain;sa=routine">', Lang::getTxt('maintain_return', file: 'ManageMaintenance'), '</a>
							</p>';
		}
	} else {
		if (!empty(Utils::$context['redirect_to_recount'])) {
			echo '
							<p>
								', Lang::getTxt('errors_do_recount', file: 'Admin'), '
							</p>
							<form action="', Config::$scripturl, '?action=admin;area=maintain;sa=routine;activity=recount" id="recount_form" method="post">
								<input type="hidden" name="', Utils::$context['admin-maint_token_var'], '" value="', Utils::$context['admin-maint_token'], '">
								<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
								<input type="submit" name="recount" id="recount_now" value="', Lang::getTxt('errors_recount_now', file: 'Admin'), '">
							</form>';
		} else {
			echo '
							<p>', Lang::getTxt('errors_fixed', file: 'Admin'), '</p>
							<p class="padding">
								<a href="', Config::$scripturl, '?action=admin;area=maintain;sa=routine">', Lang::getTxt('maintain_return', file: 'ManageMaintenance'), '</a>
							</p>';
		}
	}

	echo '
						</div><!-- .windowbg -->';

	if (!empty(Utils::$context['redirect_to_recount'])) {
		echo '
					<script>
						doAutoSubmit(5, "', Utils::escapeJavaScript(Lang::getTxt('errors_recount_now', file: 'Admin')), '", "recount_form", "recount");
					</script>';
	}
}
}

/**
 * Retrieves info from the php_info function, scrubs and preps it for display
 */
if (!function_exists('template_php_info')) {
function template_php_info()
{
	echo '
					<div id="admin_form_wrapper">
						<div id="section_header" class="cat_bar">
							<h3 class="catbg">
								', Lang::getTxt('phpinfo_settings', file: 'Admin'), '
							</h3>
						</div>';

	// for each php info area
	foreach (Utils::$context['pinfo'] as $area => $php_area) {
		echo '
						<table id="', str_replace(' ', '_', $area), '" class="table_grid">
							<thead>
								<tr class="title_bar">
									<th class="equal_table" scope="col"></th>
									<th class="centercol equal_table" scope="col"><strong>', $area, '</strong></th>
									<th class="equal_table" scope="col"></th>
								</tr>
							</thead>
							<tbody>';

		$localmaster = true;

		// and for each setting in this category
		foreach ($php_area as $key => $setting) {
			// start of a local / master setting (3 col)
			if (is_array($setting)) {
				if ($localmaster) {
					// heading row for the settings section of this category's settings
					echo '
								<tr class="title_bar">
									<td class="equal_table"><strong>', Lang::getTxt('phpinfo_itemsettings', file: 'Admin'), '</strong></td>
									<td class="equal_table"><strong>', Lang::getTxt('phpinfo_localsettings', file: 'Admin'), '</strong></td>
									<td class="equal_table"><strong>', Lang::getTxt('phpinfo_defaultsettings', file: 'Admin'), '</strong></td>
								</tr>';

					$localmaster = false;
				}

				echo '
								<tr class="windowbg">
									<td class="equal_table">', $key, '</td>';

				foreach ($setting as $key_lm => $value) {
					echo '
									<td class="equal_table">', $value, '</td>';
				}

				echo '
								</tr>';
			}
			// just a single setting (2 col)
			else {
				echo '
								<tr class="windowbg">
									<td class="equal_table">', $key, '</td>
									<td colspan="2" class="word_break">', str_replace(',', ', ', $setting), '</td>
								</tr>';
			}
		}
		echo '
							</tbody>
						</table>
						<br>';
	}

	echo '
					</div><!-- #admin_form_wrapper -->';
}
}

/**
 * Content shown above the clean cache button
 */
if (!function_exists('template_clean_cache_button_above')) {
function template_clean_cache_button_above() {}
}

/**
 * Content shown below the clean cache button?
 */
if (!function_exists('template_clean_cache_button_below')) {
function template_clean_cache_button_below()
{
	echo '
					<div class="cat_bar">
						<h3 class="catbg">', Lang::getTxt('maintain_cache', file: 'ManageMaintenance'), '</h3>
					</div>
					<div class="windowbg">
						<form action="', Config::$scripturl, '?action=admin;area=maintain;sa=routine;activity=cleancache" method="post" accept-charset="UTF-8">
							<p>', Lang::getTxt('maintain_cache_info', file: 'ManageMaintenance'), '</p>
							<span><input type="submit" value="', Lang::getTxt('maintain_run_now', file: 'ManageMaintenance'), '" class="button"></span>
							<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
							<input type="hidden" name="', Utils::$context['admin-maint_token_var'], '" value="', Utils::$context['admin-maint_token'], '">
						</form>
					</div>';
}
}

/**
 * This shows the admin search form
 */
if (!function_exists('template_admin_quick_search')) {
function template_admin_quick_search()
{
	if (User::$me->is_admin) {
		echo '
								<form action="' . Config::$scripturl . '?action=admin;area=search" method="post" accept-charset="UTF-8" class="admin_search">
									<input type="search" name="search_term" placeholder="', Lang::getTxt('admin_search', file: 'Admin'), '"', isset(Utils::$context['search_term']) ? ' value="' . Utils::$context['search_term'] . '"' : '','>
									<select name="search_type">
										<option value="internal"', (empty(Utils::$context['admin_preferences']['sb']) || Utils::$context['admin_preferences']['sb'] == 'internal' ? ' selected' : ''), '>', Lang::getTxt('admin_search_type_internal', file: 'Admin'), '</option>
										<option value="member"', (!empty(Utils::$context['admin_preferences']['sb']) && Utils::$context['admin_preferences']['sb'] == 'member' ? ' selected' : ''), '>', Lang::getTxt('admin_search_type_member', file: 'Admin'), '</option>
										<option value="online"', (!empty(Utils::$context['admin_preferences']['sb']) && Utils::$context['admin_preferences']['sb'] == 'online' ? ' selected' : ''), '>', Lang::getTxt('admin_search_type_online', file: 'Admin'), '</option>
									</select>
									<input type="submit" name="search_go" id="search_go" value="', Lang::getTxt('admin_search_go', file: 'Admin'), '" class="button">
								</form>';
	}
}
}
