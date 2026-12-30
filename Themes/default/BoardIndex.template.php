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
use SMF\Time;
use SMF\User;
use SMF\Utils;

/**
 * This shows the newsfader
 */
if (!function_exists('template_newsfader')) {
function template_newsfader()
{
	// Show the news fader?  (assuming there are things to show...)
	if (!empty(Theme::$current->settings['show_newsfader']) && !empty(Utils::$context['news_lines'])) {
		echo '
		<ul id="smf_slider" class="roundframe">';

		foreach (Utils::$context['news_lines'] as $news) {
			echo '
			<li>', $news, '</li>';
		}

		echo '
		</ul>
		<script>
			jQuery("#smf_slider").slippry({
				pause: ', Theme::$current->settings['newsfader_time'], ',
				adaptiveHeight: 0,
				captions: 0,
				controls: 0,
			});
		</script>';
	}
}
}

/**
 * This actually displays the board index
 */
if (!function_exists('template_boardindex')) {
function template_boardindex()
{
	// The boards and the info center share one wrapper, so the info center can sit beside them.
	echo '
	<div class="bi_layout">
	<div id="boardindex_table" class="boardindex_table">';

	/* Each category in categories is made up of:
	id, href, link, name, is_collapsed (is it collapsed?), can_collapse (is it okay if it is?),
	new (is it new?), collapse_href (href to collapse/expand), collapse_image (up/down image),
	and boards. (see below.) */
	foreach (Utils::$context['categories'] as $category) {
		// If there's no parent boards we can see, avoid showing an empty category (unless its collapsed)
		if (empty($category['boards']) && !$category['is_collapsed']) {
			continue;
		}

		echo '
		<div class="main_container">
			<div class="cat_bar ', $category['is_collapsed'] ? 'collapsed' : '', '" id="category_', $category['id'], '">
				<h3 class="catbg">
					', $category['link'], '
				</h3>';

		// If this category even can collapse, show a link to collapse it.
		if ($category['can_collapse']) {
			echo '
				<span id="category_', $category['id'], '_upshrink" class="', $category['is_collapsed'] ? 'toggle_down' : 'toggle_up', '" data-collapsed="', (int) $category['is_collapsed'], '" title="', Lang::getTxt(!$category['is_collapsed'] ? 'hide_category' : 'show_category', file: 'General'), '" style="display: none;"></span>';
		}

		echo !empty($category['description']) ? '
				<div class="desc">' . $category['description'] . '</div>' : '', '
			</div>
			<div id="category_', $category['id'], '_boards" ', (!empty($category['css_class']) ? ('class="' . $category['css_class'] . '"') : ''), $category['is_collapsed'] ? ' style="display: none;"' : '', '>';

		template_bi_board_list($category['boards']);

		echo '
			</div><!-- #category_[id]_boards -->
		</div><!-- .main_container -->';
	}

	echo '
	</div><!-- #boardindex_table -->';

	// Show the mark all as read button?
	if (!User::$me->is_guest && !empty(Utils::$context['categories'])) {
		echo '
	<div class="mark_read">
		', template_button_strip(Utils::$context['mark_read_button'], 'right'), '
	</div>';
	}
}
}

/**
 * Outputs a list of boards, each one drawn by the template_bi_* helpers below.
 *
 * The board index calls this once per category, and the message index calls it
 * for the child boards of the board being viewed. Both used to carry their own
 * copy of this loop.
 *
 * Each board has: new (is it new?), id, name, description, moderators (see
 * below), link_moderators (just a list.), children (see below.), link_children
 * (easier to use.), children_new (are they new?), topics (# of), posts (# of),
 * link, href, and last_post. (see below.)
 *
 * @param array $boards The boards to draw, in the order they go in.
 */
if (!function_exists('template_bi_board_list')) {
function template_bi_board_list(array $boards): void
{
	foreach ($boards as $board) {
		echo '
				<div id="board_', $board['id'], '" class="up_contain ', (!empty($board['css_class']) ? $board['css_class'] : ''), '">
					<div class="board_icon">
						', function_exists('template_bi_' . $board['type'] . '_icon') ? call_user_func('template_bi_' . $board['type'] . '_icon', $board) : template_bi_board_icon($board), '
					</div>
					<div class="info">
						', function_exists('template_bi_' . $board['type'] . '_info') ? call_user_func('template_bi_' . $board['type'] . '_info', $board) : template_bi_board_info($board), '
					</div><!-- .info -->';

		// Show some basic information about the number of posts, etc.
		echo '
					<div class="board_stats">
						', function_exists('template_bi_' . $board['type'] . '_stats') ? call_user_func('template_bi_' . $board['type'] . '_stats', $board) : template_bi_board_stats($board), '
					</div>';

		// Show the last post if there is one.
		echo '
					<div class="lastpost">
						', function_exists('template_bi_' . $board['type'] . '_lastpost') ? call_user_func('template_bi_' . $board['type'] . '_lastpost', $board) : template_bi_board_lastpost($board), '
					</div>';

		// Won't somebody think of the children!
		if (function_exists('template_bi_' . $board['type'] . '_children')) {
			call_user_func('template_bi_' . $board['type'] . '_children', $board);
		} else {
			template_bi_board_children($board);
		}

		echo '
				</div><!-- #board_[id] -->';
	}
}
}

/**
 * Outputs the board icon for a standard board.
 *
 * @param array $board Current board information.
 */
if (!function_exists('template_bi_board_icon')) {
function template_bi_board_icon($board)
{
	echo '
		<a href="', (User::$me->is_guest ? $board['href'] : Config::$scripturl . '?action=unread;board=' . $board['id'] . '.0;children'), '" class="board_', $board['board_class'], '"', !empty($board['board_tooltip']) ? ' title="' . $board['board_tooltip'] . '"' : '', '></a>';
}
}

/**
 * Outputs the board icon for a redirect.
 *
 * @param array $board Current board information.
 */
if (!function_exists('template_bi_redirect_icon')) {
function template_bi_redirect_icon($board)
{
	echo '
		<a href="', $board['href'], '" class="board_', $board['board_class'], '"', !empty($board['board_tooltip']) ? ' title="' . $board['board_tooltip'] . '"' : '', '></a>';
}
}

/**
 * Outputs the board info for a standard board or redirect.
 *
 * @param array $board Current board information.
 */
if (!function_exists('template_bi_board_info')) {
function template_bi_board_info($board)
{
	echo '
		<a class="subject mobile_subject" href="', $board['href'], '" id="b', $board['id'], '">
			', $board['name'], '
		</a>';

	// Has it outstanding posts for approval?
	if ($board['can_approve_posts'] && ($board['unapproved_posts'] || $board['unapproved_topics'])) {
		echo '
		<a href="', Config::$scripturl, '?action=moderate;area=postmod;sa=', ($board['unapproved_topics'] > 0 ? 'topics' : 'posts'), ';brd=', $board['id'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], '" title="', Lang::getTxt('unapproved_posts', ['unapproved_topics' => $board['unapproved_topics'], 'unapproved_posts' => $board['unapproved_posts']], file: 'General'), '" class="moderation_link amt">!</a>';
	}

	echo '
		<div class="board_description">', $board['description'], '</div>';

	// Show the "Moderators: ". Each has name, href, link, and id. (but we're gonna use link_moderators.)
	if (!empty($board['link_moderators'])) {
		echo '
		<p class="moderators">', Lang::getTxt('moderators_list', ['num' => count($board['link_moderators']), 'list' => Lang::sentenceList($board['link_moderators'])], file: 'General'), '</p>';
	}
}
}

/**
 * Outputs the board stats for a standard board.
 *
 * @param array $board Current board information.
 */
if (!function_exists('template_bi_board_stats')) {
function template_bi_board_stats($board)
{
	echo '
		<p>
			', Lang::getTxt('number_of_posts', [$board->posts], file: 'General'), ' <br>', Lang::getTxt('number_of_topics', [$board->topics], file: 'General'), '
		</p>';
}
}

/**
 * Outputs the board stats for a redirect.
 *
 * @param array $board Current board information.
 */
if (!function_exists('template_bi_redirect_stats')) {
function template_bi_redirect_stats($board)
{
	echo '
		<p>
			', Lang::getTxt('number_of_redirects', [$board->posts], file: 'General'), '
		</p>';
}
}

/**
 * Outputs the board lastposts for a standard board or a redirect.
 * When on a mobile device, this may be hidden if no last post exists.
 *
 * @param array $board Current board information.
 */
if (!function_exists('template_bi_board_lastpost')) {
function template_bi_board_lastpost($board)
{
	if (!empty($board['last_post']['id'])) {
		echo !empty($board['last_post']['member']['avatar']) ? '
			' . $board['last_post']['member']['avatar']['image'] : '', '
			<p>', $board['last_post']['last_post_message'], '</p>';
	}
}
}

/**
 * Outputs the board children for a standard board.
 *
 * @param array $board Current board information.
 */
if (!function_exists('template_bi_board_children')) {
function template_bi_board_children($board)
{
	// Show the "Child Boards: ". (there's a link_children but we're going to bold the new ones...)
	if (!empty($board['children'])) {
		// Sort the links into an array with new boards bold so it can be imploded.
		$children = [];

		/* Each child in each board's children has:
			id, name, description, new (is it new?), topics (#), posts (#), href, link, and last_post. */
		foreach ($board['children'] as $child) {
			if (!$child['is_redirect']) {
				$child['link'] = '' . ($child['new'] ? '<a href="' . Config::$scripturl . '?action=unread;board=' . $child['id'] . '" title="' . Lang::getTxt('new_posts_stats', ['posts' => $child['posts'], 'topics' => $child['topics']], file: 'General') . '" class="new_posts">' . Lang::getTxt('new', file: 'General') . '</a> ' : '') . '<a href="' . $child['href'] . '" ' . ($child['new'] ? 'class="board_new_posts" ' : '') . 'title="' . Lang::getTxt($child['new'] ? 'new_posts_stats' : 'old_posts_stats', ['posts' => $child['posts'], 'topics' => $child['topics']], file: 'General') . '">' . $child['name'] . '</a>';
			} else {
			$child['link'] = '<a href="' . $child['href'] . '" title="' . Lang::getTxt('number_of_redirects', [$child['posts']], file: 'General') . ' - ' . $child['short_description'] . '">' . $child['name'] . '</a>';
			}

			// Has it posts awaiting approval?
			if ($child['can_approve_posts'] && ($child['unapproved_posts'] || $child['unapproved_topics'])) {
				$child['link'] .= ' <a href="' . Config::$scripturl . '?action=moderate;area=postmod;sa=' . ($child['unapproved_topics'] > 0 ? 'topics' : 'posts') . ';brd=' . $child['id'] . ';' . Utils::$context['session_var'] . '=' . Utils::$context['session_id'] . '" title="' . Lang::getTxt('unapproved_posts', $child, file: 'General') . '" class="moderation_link amt">!</a>';
			}

			$children[] = $child['new'] ? '<span class="strong">' . $child['link'] . '</span>' : '<span>' . $child['link'] . '</span>';
		}

		echo '
			<div id="board_', $board['id'], '_children" class="children">
				<p>',
				Lang::getTxt(
					'sub_boards_list',
					[
						'id' => 'child_list_' . $board['id'],
						'num' => count($children),
						'list' => implode(' ', $children),
					],
					file: 'General',
				),
				'</p>
			</div>';
	}
}
}

/**
 * Displays the info center
 */
if (!function_exists('template_info_center')) {
function template_info_center()
{
	if (empty(Utils::$context['info_center'])) {
		echo '
	</div><!-- .bi_layout -->';

		return;
	}

	// Here's where the "Info Center" starts...
	echo '
	<div id="info_center">
		<div class="cat_bar">
			<h3 class="catbg">
				<a href="#" id="upshrink_link">', Lang::getTxt('info_center_title', ['forum_name' => Utils::$context['forum_name_html_safe']], file: 'General'), '</a>
			</h3>
			<span class="toggle_up" id="upshrink_ic" title="', Lang::getTxt('hide_infocenter', file: 'General'), '" style="display: none;"></span>
		</div>
		<div id="upshrink_stats"', empty(Theme::$current->options['collapse_header_ic']) ? '' : ' style="display: none;"', '>';

	foreach (Utils::$context['info_center'] as $block) {
		$func = 'template_ic_block_' . $block['tpl'];

		echo '
			<section class="ic_block ic_', $block['tpl'], '">';

		$func();

		echo '
			</section>';
	}

	echo '
		</div><!-- #upshrink_stats -->
	</div><!-- #info_center -->
	</div><!-- .bi_layout -->';

	// Info center collapse object.
	echo '
	<script>
		var oInfoCenterToggle = new smc_Toggle({
			bToggleEnabled: true,
			bCurrentlyCollapsed: ', empty(Theme::$current->options['collapse_header_ic']) ? 'false' : 'true', ',
			aSwappableContainers: [
				\'upshrink_stats\'
			],
			aSwapImages: [
				{
					sId: \'upshrink_ic\',
					altExpanded: ', Utils::escapeJavaScript(Lang::getTxt('hide_infocenter', file: 'General')), ',
					altCollapsed: ', Utils::escapeJavaScript(Lang::getTxt('show_infocenter', file: 'General')), '
				}
			],
			aSwapLinks: [
				{
					sId: \'upshrink_link\',
					msgExpanded: ', Utils::escapeJavaScript(Lang::getTxt('info_center_title', ['forum_name' => Utils::$context['forum_name_html_safe']], file: 'General')), ',
					msgCollapsed: ', Utils::escapeJavaScript(Lang::getTxt('info_center_title', ['forum_name' => Utils::$context['forum_name_html_safe']], file: 'General')), '
				}
			],
			oThemeOptions: {
				bUseThemeSettings: ', User::$me->is_guest ? 'false' : 'true', ',
				sOptionName: \'collapse_header_ic\',
				sSessionId: smf_session_id,
				sSessionVar: smf_session_var,
			},
			oCookieOptions: {
				bUseCookie: ', User::$me->is_guest ? 'true' : 'false', ',
				sCookieName: \'upshrinkIC\'
			}
		});
	</script>';
}
}

/**
 * The recent posts section of the info center
 */
if (!function_exists('template_ic_block_recent')) {
function template_ic_block_recent()
{
	// This is the "Recent Posts" bar.
	echo '
			<div class="sub_bar">
				<h4 class="subbg">
					<a href="', Config::$scripturl, '?action=recent"><span class="main_icons recent_posts"></span> ', Lang::getTxt('recent_posts', file: 'General'), '</a>
				</h4>
			</div>
			<div id="recent_posts_content">';

	// Only show one post.
	if (Theme::$current->settings['number_recent_posts'] == 1) {
		// latest_post has link, href, time, subject, short_subject (shortened with...), and topic. (its id.)
		echo '
				<p id="infocenter_onepost" class="inline">
					<a href="', Config::$scripturl, '?action=recent">', Lang::getTxt('recent_view', file: 'General'), '</a> ', Lang::getTxt('is_recent_updated', ['link' => '&quot;' . Utils::$context['latest_post']['link'] . '&quot;'], file: 'General'), ' (', Utils::$context['latest_post']['time'], ')<br>
				</p>';
	}
	// Show lots of posts.
	elseif (!empty(Utils::$context['latest_posts'])) {
		echo '
				<ul id="ic_recentposts">';

		/* Each post in latest_posts has:
			board (with an id, name, and link.), topic (the topic's id.), member (with id, name, and link.),
			subject, short_subject (shortened with...), time, link, and href. */
		foreach (Utils::$context['latest_posts'] as $post) {
			echo '
					<li>
						', $post['link'], '
						<span>', $post['member']['link'], ', ', $post['time'], '</span>
					</li>';
		}

		echo '
				</ul>';
	}
	echo '
			</div><!-- #recent_posts_content -->';
}
}

/**
 * The calendar section of the info center
 */
if (!function_exists('template_ic_block_calendar')) {
function template_ic_block_calendar()
{
	// Show information about events, birthdays, and holidays on the calendar.
	echo '
			<div class="sub_bar">
				<h4 class="subbg">
					<a href="', Config::$scripturl, '?action=calendar' . '"><span class="main_icons calendar"></span> ', Lang::getTxt(Utils::$context['calendar_only_today'] ? 'calendar_today' : 'calendar_upcoming', file: 'Calendar'), '</a>
				</h4>
			</div>';

	// Holidays like "Christmas", "Chanukah", and "We Love [Unknown] Day" :P
	if (!empty(Utils::$context['calendar_holidays'])) {
		$holidays = [];

		foreach (Utils::$context['calendar_holidays'] as $holiday) {
			$holidays[] = $holiday->title . (!empty($holiday->location) ? ' (' . $holiday->location . ')' : '');
		}

		echo '
			<p class="inline holiday">
				<span class="label">', Lang::getTxt('calendar_prompt', file: 'Calendar'), '</span> ', implode(', ', $holidays), '
			</p>';
	}

	// People's birthdays. Like mine. And yours, I guess. Kidding.
	if (!empty(Utils::$context['calendar_birthdays'])) {
		echo '
			<p class="inline">
				<span class="birthday">', Lang::getTxt(Utils::$context['calendar_only_today'] ? 'birthdays' : 'birthdays_upcoming', file: 'Calendar'), '</span>';

		// Each member in calendar_birthdays has: id, name (person), age (if they have one set?), is_last. (last in list?), and is_today (birthday is today?)
		foreach (Utils::$context['calendar_birthdays'] as $bday) {
			echo '
				<a href="', Config::$scripturl, '?action=profile;u=', $bday->id, '">', $bday->is_today ? '<strong class="fix_rtl_names">' : '', $bday->name, $bday->is_today ? '</strong>' : '', isset($bday->age) ? ' (' . $bday->age . ')' : '', '</a>', $bday->is_last ? '' : ', ';
		}

		echo '
			</p>';
	}

	// Events like community get-togethers.
	if (!empty(Utils::$context['calendar_events'])) {
		echo '
			<p class="inline">
				<span class="event">', Lang::getTxt(Utils::$context['calendar_only_today'] ? 'events' : 'events_upcoming', file: 'Calendar'), '</span> ';

		// Each event in calendar_events should have:
		//		title, href, is_last, can_edit (are they allowed?), modify_href, and is_today.
		foreach (Utils::$context['calendar_events'] as $event) {
			echo '
				', $event->can_edit ? '<a href="' . $event->modify_href . '" title="' . Lang::getTxt('calendar_edit', file: 'Calendar') . '"><span class="main_icons calendar_modify"></span></a> ' : '', $event->href == '' ? '' : '<a href="' . $event->href . '">', $event->is_today ? '<strong>' . $event->title . '</strong>' : $event->title, $event->href == '' ? '' : '</a>', $event->is_last ? '<br>' : ', ';
		}

		echo '
			</p>';
	}
}
}

/**
 * The stats section of the info center
 */
if (!function_exists('template_ic_block_stats')) {
function template_ic_block_stats()
{
	// Show statistical style information...
	echo '
			<div class="sub_bar">
				<h4 class="subbg">
					', Utils::$context['show_stats'] ? '<a href="' . Config::$scripturl . '?action=stats" title="' . Lang::getTxt('more_stats', file: 'General') . '">' : '', '<span class="main_icons stats"></span> ', Lang::getTxt('forum_stats', file: 'General'), Utils::$context['show_stats'] ? '</a>' : '', '
				</h4>
			</div>
			<p class="inline">
				', Utils::$context['common_stats']['boardindex_total_posts'], !empty(Theme::$current->settings['show_latest_member']) ? ' - ' . Lang::getTxt('latest_member', file: 'General') . ': <strong> ' . Utils::$context['common_stats']['latest_member']['link'] . '</strong>' : '', '<br>
				', (!empty(Utils::$context['latest_post']) ? Lang::getTxt('latest_post', file: 'General') . ': <strong>&quot;' . Utils::$context['latest_post']['link'] . '&quot;</strong>  (' . Utils::$context['latest_post']['time'] . ')<br>' : ''), '
				<a href="', Config::$scripturl, '?action=recent">', Lang::getTxt('recent_view', file: 'General'), '</a>
			</p>';
}
}

/**
 * The who's online section of the info center
 */
if (!function_exists('template_ic_block_online')) {
function template_ic_block_online()
{
	// "Users online" - in order of activity.
	echo '
			<div class="sub_bar">
				<h4 class="subbg">
					', Utils::$context['show_who'] ? '<a href="' . Config::$scripturl . '?action=who">' : '', '<span class="main_icons people"></span> ', Lang::getTxt('online_users', file: 'General'), '', Utils::$context['show_who'] ? '</a>' : '', '
				</h4>
			</div>
			<p class="inline">
				', Utils::$context['show_who'] ? '<a href="' . Config::$scripturl . '?action=who">' : '', '<strong>', Lang::getTxt('online', file: 'General'), ': </strong>', empty(Config::$modSettings['no_guest_logging']) ? Lang::getTxt('number_of_guests', [Utils::$context['num_guests']], file: 'General') . ', ' : '', Lang::getTxt('number_of_members', [Utils::$context['num_users_online']], file: 'General');

	// Handle hidden users and buddies.
	$bracketList = [];

	if (Utils::$context['show_buddies']) {
		$bracketList[] = Lang::getTxt('number_of_buddies', [Utils::$context['num_buddies']], file: 'General');
	}

	if (!empty(Utils::$context['num_spiders'])) {
		$bracketList[] = Lang::getTxt('number_of_spiders', [Utils::$context['num_spiders']], file: 'General');
	}

	if (!empty(Utils::$context['num_users_hidden'])) {
		$bracketList[] = Lang::getTxt('number_of_hidden_members', [Utils::$context['num_users_hidden']], file: 'General');
	}

	$bracketList = array_filter($bracketList, 'strlen');

	if (!empty($bracketList)) {
		echo ' (' . Lang::sentenceList($bracketList) . ')';
	}

	echo Utils::$context['show_who'] ? '</a>' : '', '

				&nbsp;-&nbsp;', Lang::getTxt('most_online_today', file: 'General'), ': <strong>', Lang::numberFormat(Config::$modSettings['mostOnlineToday']), '</strong>&nbsp;-&nbsp;
				', Lang::getTxt('most_online_ever', file: 'General'), ': ', Lang::numberFormat(Config::$modSettings['mostOnline']), ' (', Time::create('@' . Config::$modSettings['mostDate'])->format(), ')<br>';

	// Assuming there ARE users online... each user in users_online has an id, username, name, group, href, and link.
	if (!empty(Utils::$context['users_online'])) {
		echo '
				', Lang::getTxt('users_active', ['minutes' => Config::$modSettings['lastActive'], 'list' => Lang::sentenceList(Utils::$context['list_users_online'])], file: 'General');

		// Showing membergroups?
		if (!empty(Theme::$current->settings['show_group_key']) && !empty(Utils::$context['membergroups'])) {
			echo '
				<span class="membergroups">' . implode(', ', Utils::$context['membergroups']) . '</span>';
		}
	}

	echo '
			</p>';
}
}
