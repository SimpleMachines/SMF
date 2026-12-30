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
use SMF\Time;
use SMF\Utils;

// The main sub template - show the agreement and/or privacy policy
if (!function_exists('template_main')) {
function template_main()
{
	if (!empty(Utils::$context['accept_doc'])) {
		echo '
	<form action="', Config::$scripturl, '?action=acceptagreement;doc=', Utils::$context['accept_doc'], '" method="post">';
	}

	if (!empty(Utils::$context['agreement'])) {
		echo '
		<div class="cat_bar">
			<h3 class="catbg">', Lang::getTxt(!empty(Utils::$context['can_accept_agreement']) ? 'agreement_updated' : 'registration_agreement', file: 'General+Agreement'), '</h3>
		</div>';

		if (!empty(Utils::$context['can_accept_agreement'])) {
			echo '
		<div class="information noup">
			', Lang::getTxt('agreement_updated_desc', file: 'Agreement'), '
		</div>';
		} elseif (!empty(Utils::$context['agreement_accepted_date'])) {
			echo '
		<div class="information noup">
			', Lang::getTxt('agreement_accepted', ['date' => Time::create('@' . Utils::$context['agreement_accepted_date'])->format(null, false)], file: 'Agreement'), '
		</div>';
		}

		echo '
		<div class="windowbg noup">
			', Utils::adjustHeadingLevels(Utils::$context['agreement'], 3), '
		</div>';
	}

	if (!empty(Utils::$context['privacy_policy'])) {
		echo '
		<div class="cat_bar">
			<h3 class="catbg">', Lang::getTxt('privacy_policy' . (!empty(Utils::$context['can_accept_privacy_policy']) ? '_updated' : ''), file: 'General+Agreement'), '</h3>
		</div>';

		if (!empty(Utils::$context['can_accept_privacy_policy'])) {
			echo '
		<div class="information noup">
			', Lang::getTxt('privacy_policy_updated_desc', file: 'Agreement'), '
		</div>';
		} elseif (!empty(Utils::$context['privacy_policy_accepted_date'])) {
			echo '
		<div class="information noup">
			', Lang::getTxt('privacy_policy_accepted', ['date' => Time::create('@' . Utils::$context['privacy_policy_accepted_date'])->format(null, false)], file: 'Agreement'), '
		</div>';
		}

		echo '
		<div class="windowbg noup">
			', Utils::adjustHeadingLevels(Utils::$context['privacy_policy'], 3), '
		</div>';
	}

	if (!empty(Utils::$context['accept_doc'])) {
		echo '
		<div id="confirm_buttons">';

		if (!empty(Utils::$context['document_has_visible_changes'])) {
			echo '
			<a class="button" href="', Config::$scripturl, '?action=agreement', (!isset($_GET['diff']) ? ';diff' : ''), '">', Lang::getTxt((!isset($_GET['diff']) ? 'diff' : 'nodiff'), file: 'Agreement'), '</a>';
		}

		echo '
			<input type="submit" value="', Lang::getTxt('agree', file: 'Agreement'), '" class="button">
			<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
		</div>
	</form>';
	}
}
}
