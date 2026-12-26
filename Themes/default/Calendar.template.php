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
 * Our main calendar template, which encapsulates weeks and months.
 */
if (!function_exists('template_main')) {
function template_main()
{
	// The main calendar wrapper.
	echo '
		<div id="calendar">';

	// Show the mini-blocks if they're enabled.
	if (empty(Utils::$context['blocks_disabled'])) {
		echo '
			<div id="month_grid">
				', template_show_month_grid('prev', true), '
				', template_show_month_grid('current', true), '
				', template_show_month_grid('next', true), '
			</div>';
	}

	// What view are we showing?
	if (Utils::$context['calendar_view'] == 'viewlist') {
		echo '
			<div id="main_grid">
				', template_show_upcoming_list('main'), '
			</div>';
	} elseif (Utils::$context['calendar_view'] == 'viewweek') {
		echo '
			<div id="main_grid">
				', template_show_week_grid('main'), '
			</div>';
	} else {
	echo '
			<div id="main_grid">
				', template_show_month_grid('main'), '
			</div>';
	}

	// Close our wrapper.
	echo '
		</div><!-- #calendar -->';
}
}

/**
 * Display a list of upcoming events, birthdays, and holidays.
 *
 * @param string $grid_name The grid name
 * @return void|bool Returns false if the grid doesn't exist.
 */
if (!function_exists('template_show_upcoming_list')) {
function template_show_upcoming_list($grid_name)
{
	// Bail out if we have nothing to work with
	if (!isset(Utils::$context['calendar_grid_' . $grid_name])) {
		return false;
	}

	// Protect programmer sanity
	$calendar_data = &Utils::$context['calendar_grid_' . $grid_name];

	// Do we want a title?
	if (empty($calendar_data['disable_title'])) {
		echo '
			<div class="cat_bar">
				<h3 class="catbg centertext largetext">
					<a href="', Config::$scripturl, '?action=calendar;viewlist;year=', $calendar_data['start_year'], ';month=', $calendar_data['start_month'], ';day=', $calendar_data['start_day'], '">', Lang::getTxt('calendar_upcoming', file: 'Calendar'), '</a>
				</h3>
			</div>';
	}

	// Give the user some controls to work with
	template_calendar_top($calendar_data);

	// Output something just so people know it's not broken
	if (empty($calendar_data['events']) && empty($calendar_data['birthdays']) && empty($calendar_data['holidays'])) {
		echo '
			<div class="descbox">', Lang::getTxt('calendar_empty', file: 'Calendar'), '</div>';
	}

	// First, list any events
	if (!empty($calendar_data['events'])) {
		echo '
			<div>
				<div class="title_bar">
					<h3 class="titlebg">', str_replace(':', '', Lang::getTxt('events', file: 'Calendar')), '</h3>
				</div>
				<ul>';

		$first_shown = [];

		foreach ($calendar_data['events'] as $date => $date_events) {
			foreach ($date_events as $event) {
				echo '
					<li class="windowbg">
						<strong class="event_title">', $event->link, '</strong>';

				if ($event->can_edit) {
					echo ' <a href="' . $event->modify_href . '"><span class="main_icons calendar_modify" title="', Lang::getTxt('calendar_edit', file: 'Calendar'), '"></span></a>';
				}

				if ($event->can_export) {
					echo ' <a href="' . $event->export_href . '"><span class="main_icons calendar_export" title="', Lang::getTxt('calendar_export', file: 'Calendar'), '"></span></a>';
				}

				echo '
						<br>';

				if (!empty($event->allday)) {
					echo '<time datetime="' . $event->start->iso_gmdate . '">', trim($event->start->date_local), '</time>', ($event->start->date_local < $event->last_date_local) ? ' &ndash; <time datetime="' . $event->last_iso_gmdate . '">' . trim($event->last_date_local) . '</time>' : '';
				} else {
					// Display event info relative to user's local timezone
					echo '<time datetime="' . $event->start->iso_gmdate . '">', trim($event->start->date_local), ', ', trim($event->start->time_local), '</time> &ndash; <time datetime="' . $event->end->iso_gmdate . '">';

					if ($event->start->date_local != $event->end->date_local) {
						echo trim($event->end->date_local) . ', ';
					}

					echo trim($event->end->time_local);

					// Display event info relative to original timezone
					if ($event->start->date_local . $event->start->time_local != $event->start->date_orig . $event->start->time_orig) {
						echo '</time> (<time datetime="' . $event->start->iso_gmdate . '">';

						if ($event->start->date_orig != $event->start->date_local || $event->end->date_orig != $event->end->date_local || $event->start->date_orig != $event->end->date_orig) {
							echo trim($event->start->date_orig), ', ';
						}

						echo trim($event->start->time_orig), '</time> &ndash; <time datetime="' . $event->end->iso_gmdate . '">';

						if ($event->start->date_orig != $event->end->date_orig) {
							echo trim($event->end->date_orig) . ', ';
						}

						echo trim($event->end->time_orig), ' ', $event->tz_abbrev, '</time>)';
					}
					// Event is scheduled in the user's own timezone? Let 'em know, just to avoid confusion
					else {
					echo ' ', $event->tz_abbrev, '</time>';
					}
				}

				if (!empty($event->location)) {
					echo '<br>', $event->location;
				}

				// If the first occurrence is not visible on the current page,
				// we mention it in the RRULE description.
				if ($event->is_first) {
					$first_shown[] = $event->id_event;
				}

				$rrule_description = $event->getParentEvent()->recurrence_iterator->getRRule()->getDescription($event, !in_array($event->id_event, $first_shown));

				if (!empty($rrule_description)) {
					echo '
						<br>', $rrule_description;
				}

				echo '
					</li>';
			}
		}

		echo '
				</ul>
			</div>';
	}

	// Next, list any birthdays
	if (!empty($calendar_data['birthdays'])) {
		echo '
			<div>
				<div class="title_bar">
					<h3 class="titlebg">', str_replace(':', '', Lang::getTxt('birthdays', file: 'Calendar')), '</h3>
				</div>
				<div class="windowbg">';

		foreach ($calendar_data['birthdays'] as $date) {
			echo '
					<p class="inline">
						<strong>', $date['date_local'], '</strong>: ';

			unset($date['date_local']);

			$birthdays = [];

			foreach ($date as $bday) {
				$birthdays[] = '<a href="' . Config::$scripturl . '?action=profile;u=' . $bday->member . '">' . $bday->name . (isset($bday->age) ? ' (' . $bday->age . ')' : '') . '</a>';
			}

			echo implode(', ', $birthdays);

			echo '
					</p>';
		}

		echo '
				</div><!-- .windowbg -->
			</div>';
	}

	// Finally, list any holidays
	if (!empty($calendar_data['holidays'])) {
		echo '
			<div>
				<div class="title_bar">
					<h3 class="titlebg">', str_replace(':', '', Lang::getTxt('calendar_prompt', file: 'Calendar')), '</h3>
				</div>
				<div class="windowbg">
					<p class="inline holidays">';

		foreach ($calendar_data['holidays'] as $date) {
			echo '
						<span>
							<strong>', $date['date_local'], '</strong>: ';

			unset($date['date_local']);

			$holidays = [];

			foreach ($date as $holiday) {
				$holidays[] = $holiday->title . (!empty($holiday->location) ? ' (' . $holiday->location . ')' : '');
			}

			echo implode(', ', $holidays);

			echo '.
						</span>';
		}

		echo '
					</p>
				</div><!-- .windowbg -->
			</div>';
	}
}
}

/**
 * Display a monthly calendar grid.
 *
 * @param string $grid_name The grid name
 * @param bool $is_mini Is this a mini grid?
 * @return void|bool Returns false if the grid doesn't exist.
 */
if (!function_exists('template_show_month_grid')) {
function template_show_month_grid($grid_name, $is_mini = false)
{
	// If the grid doesn't exist, no point in proceeding.
	if (!isset(Utils::$context['calendar_grid_' . $grid_name])) {
		return false;
	}

	// A handy little pointer variable.
	$calendar_data = &Utils::$context['calendar_grid_' . $grid_name];

	// Some conditions for whether or not we should show the week links *here*.
	if (isset($calendar_data['show_week_links']) && ($calendar_data['show_week_links'] == 3 || (($calendar_data['show_week_links'] == 1 && $is_mini === true) || $calendar_data['show_week_links'] == 2 && $is_mini === false))) {
		$show_week_links = true;
	} else {
	$show_week_links = false;
	}

	// Assuming that we've not disabled it, show the title block!
	if (empty($calendar_data['disable_title'])) {
		echo '
			<div class="cat_bar">
				<h3 class="catbg centertext largetext">';

		// Previous Link: If we're showing prev / next and it's not a mini-calendar.
		if (empty($calendar_data['previous_calendar']['disabled']) && $calendar_data['show_next_prev'] && $is_mini === false) {
			echo '
					<span class="floatleft">
						<a href="', $calendar_data['previous_calendar']['href'], '">&#171;</a>
					</span>';
		}

		// Next Link: if we're showing prev / next and it's not a mini-calendar.
		if (empty($calendar_data['next_calendar']['disabled']) && $calendar_data['show_next_prev'] && $is_mini === false) {
			echo '
					<span class="floatright">
						<a href="', $calendar_data['next_calendar']['href'], '">&#187;</a>
					</span>';
		}

		// Arguably the most exciting part, the title!
		echo '
					<a href="', Config::$scripturl, '?action=calendar;', Utils::$context['calendar_view'], ';year=', $calendar_data['current_year'], ';month=', $calendar_data['current_month'], ';day=', $calendar_data['current_day'], '">', Lang::getTxt('months_titles', file: 'General')[$calendar_data['current_month']], ' ', $calendar_data['current_year'], '</a>
				</h3>
			</div><!-- .cat_bar -->';
	}

	// Show the controls on main grids
	if ($is_mini === false) {
		template_calendar_top($calendar_data);
	}

	// Finally, the main calendar table.
	echo '
			<table class="calendar_table">';

	// Show each day of the week.
	if (empty($calendar_data['disable_day_titles'])) {
		echo '
				<tr>';

		// If we're showing week links, there's an extra column ahead of the week links, so let's think ahead and be prepared!
		if ($show_week_links === true) {
			echo '
					<th></th>';
		}

		// Now, loop through each actual day of the week.
		foreach ($calendar_data['week_days'] as $day) {
			echo '
					<th class="days" scope="col">', Lang::getTxt([!empty($calendar_data['short_day_titles']) || $is_mini === true ? 'days_short' : 'days', $day], file: 'General'), '</th>';
		}

		echo '
				</tr>';
	}

	// Our looping begins on a per-week basis.
	foreach ($calendar_data['weeks'] as $week) {
		// Some useful looping variables.
		$current_month_started = false;
		$count = 1;
		$final_count = 1;

		echo '
				<tr class="days_wrapper">';

		// This is where we add the actual week link, if enabled on this location.
		if ($show_week_links === true) {
			echo '
					<td class="windowbg weeks">
						<a href="', Config::$scripturl, '?action=calendar;viewweek;year=', $calendar_data['current_year'], ';month=', $calendar_data['current_month'], ';day=', $week['days'][0]['day'], '" title="', Lang::getTxt('calendar_view_week', file: 'Calendar'), '">&#187;</a>
					</td>';
		}

		// Now loop through each day in the week we're on.
		foreach ($week['days'] as $day) {
			// What classes should each day inherit? Day is default.
			$classes = ['days'];

			if (!empty($day['day'])) {
				$classes[] = !empty($day['is_today']) ? 'calendar_today' : 'windowbg';

				// Additional classes are given for events, holidays, and birthdays.
				foreach (['events', 'holidays', 'birthdays'] as $event_type) {
					if (!empty($day[$event_type])) {
						$classes[] = $event_type;
					}
				}
			} else {
				$classes[] = 'disabled';
			}

			// Now, implode the classes for each day.
			echo '
					<td class="', implode(' ', $classes), '">';

			// If it's within this current month, go ahead and begin.
			if (!empty($day['day'])) {
				// If it's the first day of this month and not a mini-calendar, we'll add the month title - whether short or full.
				$title_prefix = !empty($day['is_first_of_month']) && Utils::$context['current_month'] == $calendar_data['current_month'] && $is_mini === false ? Lang::getTxt([!empty($calendar_data['short_month_titles']) ? 'months_short' : 'months_titles', $calendar_data['current_month']], file: 'General') . ' ' : '';

				// The actual day number - be it a link, or just plain old text!
				if (!empty(Config::$modSettings['cal_daysaslink']) && Utils::$context['can_post']) {
					echo '
						<a href="', Config::$scripturl, '?action=calendar;sa=post;year=', $calendar_data['current_year'], ';month=', $calendar_data['current_month'], ';day=', $day['day'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], '"><span class="day_text">', $title_prefix, $day['day'], '</span></a>';
				} elseif ($is_mini) {
					echo '
						<a href="', Config::$scripturl, '?action=calendar;', Utils::$context['calendar_view'], ';year=', $calendar_data['current_year'], ';month=', $calendar_data['current_month'], ';day=', $day['day'], '"><span class="day_text">', $title_prefix, $day['day'], '</span></a>';
				} else {
				echo '
						<span class="day_text">', $title_prefix, $day['day'], '</span>';
				}

				// A lot of stuff, we're not showing on mini-calendars to conserve space.
				if ($is_mini === false) {
					// Holidays are always fun, let's show them!
					if (!empty($day['holidays'])) {
						echo '
						<div class="smalltext holiday">
							<span class="label">', Lang::getTxt('calendar_prompt', file: 'Calendar'), '</span> ';
					}

						$holidays = [];

						foreach ($day['holidays'] as $holiday) {
							echo '<span class="holiday_wrapper">';

							$holiday_string = $holiday->title;

							if (empty($holiday->allday) && !empty($holiday->start_time_local) && $holiday->start_date == $day['date']) {
								$holiday_string .= ' <span class="event_time">' . trim(str_replace(':00 ', ' ', $holiday->start_time_local)) . '</span>';
							}

							if (!empty($holiday->location)) {
								$holiday_string .= ' <span class="event_location">' . $holiday->location . '</span>';
							}

							$holidays[] = $holiday_string;
						}

						echo implode('<span>, <span class="holiday_wrapper">', $holidays);

						echo '</span>
						</div>';

					// Happy Birthday Dear Member!
					if (!empty($day['birthdays'])) {
						echo '
						<div class="smalltext">
							<span class="birthday">', Lang::getTxt('birthdays', file: 'Calendar'), '</span> ';

						/* Each of the birthdays has:
							id, name (person), age (if they have one set?), and is_last. (last in list?) */
						$use_js_hide = empty(Utils::$context['show_all_birthdays']) && count($day['birthdays']) > 15;
						$birthday_count = 0;

						foreach ($day['birthdays'] as $bday) {
							echo '<a href="', Config::$scripturl, '?action=profile;u=', $bday->member, '"><span class="fix_rtl_names">', $bday->name, '</span>', isset($bday->age) ? ' (' . $bday->age . ')' : '', '</a>', $bday->is_last || ($count == 10 && $use_js_hide) ? '' : ', ';

							// 9...10! Let's stop there.
							if ($birthday_count == 10 && $use_js_hide) {
								// !!TODO - Inline CSS and JavaScript should be moved.
								echo '<span class="hidelink" id="bdhidelink_', $day['day'], '">...<br><a href="', Config::$scripturl, '?action=calendar;month=', $calendar_data['current_month'], ';year=', $calendar_data['current_year'], ';showbd" onclick="document.getElementById(\'bdhide_', $day['day'], '\').classList.remove(\'hidden\'); document.getElementById(\'bdhidelink_', $day['day'], '\').classList.add(\'hidden\'); return false;">(', Lang::getTxt('calendar_click_all', file: 'Calendar'), ')</a></span><span id="bdhide_', $day['day'], '" class="hidden">, ';
							}

							++$birthday_count;
						}

						if ($use_js_hide) {
							echo '
							</span>';
						}

						echo '
						</div><!-- .smalltext -->';
					}

					// Any special posted events?
					if (!empty($day['events'])) {
						// Sort events by start time (all day events will be listed first)
						uasort(
							$day['events'],
							function ($a, $b) {
								if ($a['start_timestamp'] == $b['start_timestamp']) {
									return 0;
								}

								return ($a['start_timestamp'] < $b['start_timestamp']) ? -1 : 1;
							},
						);

						echo '
						<div class="smalltext lefttext">
							<span class="event">', Lang::getTxt('events', file: 'Calendar'), '</span><br>';

						/* The events are made up of:
							title, href, is_last, can_edit (are they allowed to?), and modify_href. */
						foreach ($day['events'] as $event) {
							$event_icons_needed = ($event->can_edit || $event->can_export) ? true : false;

							echo '
							<div class="event_wrapper', $event->start->date == $day['date'] ? ' event_starts_today' : '', $event->end->date == $day['date'] ? ' event_ends_today' : '', $event->allday == true ? ' allday' : '', $event->is_selected ? ' sel_event' : '', '">
								', $event->link, '<br>
								<span class="event_time', empty($event_icons_needed) ? ' floatright' : '', '">';

							if (!empty($event->allday)) {
								echo Lang::getTxt('calendar_allday', file: 'Calendar');
							} elseif (!empty($event->start->time_local) && $event->start->date == $day['date']) {
								echo trim(str_replace(':00 ', ' ', $event->start->time_local));
							} elseif (!empty($event->end->time_local) && $event->end->date == $day['date']) {
								echo strtolower(Lang::getTxt('ends', file: 'General')), ' ', trim(str_replace(':00 ', ' ', $event->end->time_local));
							}

							echo '
								</span>';

							if (!empty($event->location)) {
								echo '
								<br>
								<span class="event_location', empty($event_icons_needed) ? ' floatright' : '', '">' . $event->location . '</span>';
							}

							if ($event->can_edit || $event->can_export) {
								echo '
								<span class="modify_event_links">';

								// If they can edit the event, show an icon they can click on....
								if ($event->can_edit) {
									echo '
									<a class="modify_event" href="', $event->modify_href, '">
										<span class="main_icons calendar_modify" title="', Lang::getTxt('calendar_edit', file: 'Calendar'), '"></span>
									</a>';
								}

								// Exporting!
								if ($event->can_export) {
									echo '
									<a class="modify_event" href="', $event->export_href, '">
										<span class="main_icons calendar_export" title="', Lang::getTxt('calendar_export', file: 'Calendar'), '"></span>
									</a>';
								}

								echo '
								</span><br class="clear">';
							}

							echo '
							</div><!-- .event_wrapper -->';
						}

						echo '
						</div><!-- .smalltext -->';
					}
				}
				$current_month_started = $count;
			}
			// Otherwise, assuming it's not a mini-calendar, we can show previous / next month days!
			elseif ($is_mini === false) {
				if (empty($current_month_started) && !empty(Utils::$context['calendar_grid_prev'])) {
					echo '<a href="', Config::$scripturl, '?action=calendar;viewmonth;year=', Utils::$context['calendar_grid_prev']['current_year'], ';month=', Utils::$context['calendar_grid_prev']['current_month'], '">', Utils::$context['calendar_grid_prev']['last_of_month'] - $calendar_data['shift']-- + 1, '</a>';
				} elseif (!empty($current_month_started) && !empty(Utils::$context['calendar_grid_next'])) {
					echo '<a href="', Config::$scripturl, '?action=calendar;viewmonth;year=', Utils::$context['calendar_grid_next']['current_year'], ';month=', Utils::$context['calendar_grid_next']['current_month'], '">', $current_month_started + 1 == $count ? Lang::getTxt([!empty($calendar_data['short_month_titles']) ? 'months_short' : 'months_titles', Utils::$context['calendar_grid_next']['current_month']], file: 'General') . ' ' : '', $final_count++, '</a>';
				}
			}

			// Close this day and increase var count.
			echo '
					</td>';

			++$count;
		}

		echo '
				</tr>';
	}

	// The end of our main table.
	echo '
			</table>';
}
}

/**
 * Shows a weekly grid
 *
 * @param string $grid_name The name of the grid
 * @return void|bool Returns false if the grid doesn't exist
 */
if (!function_exists('template_show_week_grid')) {
function template_show_week_grid($grid_name)
{
	// We might have no reason to proceed, if the variable isn't there.
	if (!isset(Utils::$context['calendar_grid_' . $grid_name])) {
		return false;
	}

	// Handy pointer.
	$calendar_data = &Utils::$context['calendar_grid_' . $grid_name];

	// At the very least, we have one month. Possibly two, though.
	$iteration = 1;

	foreach ($calendar_data['months'] as $month_data) {
		// For our first iteration, we'll add a nice header!
		if ($iteration == 1) {
			echo '
				<div class="cat_bar">
					<h3 class="catbg centertext largetext">';

			// Previous Week Link...
			if (empty($calendar_data['previous_calendar']['disabled']) && !empty($calendar_data['show_next_prev'])) {
				echo '
						<span class="floatleft">
							<a href="', $calendar_data['previous_week']['href'], '">&#171;</a>
						</span>';
			}

			// Next Week Link...
			if (empty($calendar_data['next_calendar']['disabled']) && !empty($calendar_data['show_next_prev'])) {
				echo '
						<span class="floatright">
							<a href="', $calendar_data['next_week']['href'], '">&#187;</a>
						</span>';
			}

			// "Week beginning <date>"
			if (!empty($calendar_data['week_title'])) {
				echo $calendar_data['week_title'];
			}

			echo '
					</h3>
				</div><!-- .cat_bar -->';

			// Show the controls
			template_calendar_top($calendar_data);
		}

		// Our actual month...
		echo '
				<div class="week_month_title">
					<a href="', Config::$scripturl, '?action=calendar;viewmonth;month=', $month_data['current_month'], '">
						', Lang::getTxt(['months_titles', $month_data['current_month']], file: 'General'), '
					</a>
				</div>';

		// The main table grid for $this week.
		echo '
				<table class="table_grid calendar_week">
					<tr>
						<th class="days" scope="col">', Lang::getTxt('calendar_day', file: 'Calendar'), '</th>';

		if (!empty($calendar_data['show_events'])) {
			echo '
						<th class="days" scope="col">', Lang::getTxt('events', file: 'Calendar'), '</th>';
		}

		if (!empty($calendar_data['show_holidays'])) {
			echo '
						<th class="days" scope="col">', Lang::getTxt('calendar_prompt', file: 'Calendar'), '</th>';
		}

		if (!empty($calendar_data['show_birthdays'])) {
			echo '
						<th class="days" scope="col">', Lang::getTxt('birthdays', file: 'Calendar'), '</th>';
		}
		echo '
					</tr>';

		// Each day of the week.
		foreach ($month_data['days'] as $day) {
			// How should we be highlighted or otherwise not...?
			$classes = ['days'];
			$classes[] = !empty($day['is_today']) ? 'calendar_today' : 'windowbg';

			echo '
					<tr class="days_wrapper">
						<td class="', implode(' ', $classes), ' act_day">';

			// Should the day number be a link?
			if (!empty(Config::$modSettings['cal_daysaslink']) && Utils::$context['can_post']) {
				echo '
							<a href="', Config::$scripturl, '?action=calendar;sa=post;month=', $month_data['current_month'], ';year=', $month_data['current_year'], ';day=', $day['day'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], '">', Lang::getTxt(['days', $day['day_of_week']], file: 'General'), ' - ', $day['day'], '</a>';
			} else {
			echo Lang::getTxt(['days', $day['day_of_week']], file: 'General'), ' - ', $day['day'];
			}

			echo '
						</td>';

			if (!empty($calendar_data['show_events'])) {
				echo '
						<td class="', implode(' ', $classes), '', empty($day['events']) ? (' disabled' . (Utils::$context['can_post'] ? ' week_post' : '')) : ' events', ' event_col" data-css-prefix="' . Lang::getTxt('events', file: 'Calendar') . ' ', (empty($day['events']) && empty(Utils::$context['can_post'])) ? Lang::getTxt('none', file: 'General') : '', '">';

				// Show any events...
				if (!empty($day['events'])) {
					// Sort events by start time (all day events will be listed first)
					uasort(
						$day['events'],
						function ($a, $b) {
							if ($a['start_timestamp'] == $b['start_timestamp']) {
								return 0;
							}

							return ($a['start_timestamp'] < $b['start_timestamp']) ? -1 : 1;
						},
					);

					foreach ($day['events'] as $event) {
						echo '
								<div class="event_wrapper">';

						$event_icons_needed = ($event->can_edit || $event->can_export) ? true : false;

						echo $event->link, '<br>
									<span class="event_time', empty($event_icons_needed) ? ' floatright' : '', '">';

						if (!empty($event->start->time_local)) {
							echo trim($event->start->time_local), !empty($event->end->time_local) ? ' &ndash; ' . trim($event->end->time_local) : '';
						} else {
						echo Lang::getTxt('calendar_allday', file: 'Calendar');
						}

						echo '
									</span>';

						if (!empty($event->location)) {
							echo '<br>
									<span class="event_location', empty($event_icons_needed) ? ' floatright' : '', '">' . $event->location . '</span>';
						}

						if (!empty($event_icons_needed)) {
							echo ' <span class="modify_event_links">';

							// If they can edit the event, show a star they can click on....
							if (!empty($event->can_edit)) {
								echo '
										<a class="modify_event" href="', $event->modify_href, '">
											<span class="main_icons calendar_modify" title="', Lang::getTxt('calendar_edit', file: 'Calendar'), '"></span>
										</a>';
							}

							// Can we export? Sweet.
							if (!empty($event->can_export)) {
								echo '
										<a class="modify_event" href="', $event->export_href, '">
											<span class="main_icons calendar_export" title="', Lang::getTxt('calendar_export', file: 'Calendar'), '"></span>
										</a>';
							}

							echo '
									</span><br class="clear">';
						}

						echo '
								</div><!-- .event_wrapper -->';
					}

					if (!empty(Utils::$context['can_post'])) {
						echo '
								<div class="week_add_event">
									<a href="', Config::$scripturl, '?action=calendar;sa=post;month=', $month_data['current_month'], ';year=', $month_data['current_year'], ';day=', $day['day'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], '">', Lang::getTxt('calendar_post_event', file: 'Calendar'), '</a>
								</div>
								<br class="clear">';
					}
				} else {
					if (!empty(Utils::$context['can_post'])) {
						echo '
								<div class="week_add_event">
									<a href="', Config::$scripturl, '?action=calendar;sa=post;month=', $month_data['current_month'], ';year=', $month_data['current_year'], ';day=', $day['day'], ';', Utils::$context['session_var'], '=', Utils::$context['session_id'], '">', Lang::getTxt('calendar_post_event', file: 'Calendar'), '</a>
								</div>';
					}
				}
				echo '
							</td>';
			}

			if (!empty($calendar_data['show_holidays'])) {
				echo '
						<td class="', implode(' ', $classes), !empty($day['holidays']) ? ' holidays' : ' disabled', ' holiday_col" data-css-prefix="' . Lang::getTxt('calendar_prompt', file: 'Calendar') . ' ">';

				// Show any holidays!
				if (!empty($day['holidays'])) {
					echo '
							<div class="holiday_wrapper">';

					$holidays = [];

					foreach ($day['holidays'] as $holiday) {
						$holiday_string = $holiday->title;

						if (empty($holiday->allday) && !empty($holiday->start_time_local) && $holiday->start_date == $day['date']) {
							$holiday_string .= ' <span class="event_time">' . trim(str_replace(':00 ', ' ', $holiday->start_time_local)) . '</span>';
						}

						if (!empty($holiday->location)) {
							$holiday_string .= ' <span class="event_location">' . $holiday->location . '</span>';
						}

						$holidays[] = $holiday_string;
					}

					echo implode('
							</div>
							<div class="holiday_wrapper">', $holidays);

					echo '
							</div>';
				}

				echo '
						</td>';
			}

			if (!empty($calendar_data['show_birthdays'])) {
				echo '
						<td class="', implode(' ', $classes), '', !empty($day['birthdays']) ? ' birthdays' : ' disabled', ' birthday_col" data-css-prefix="' . Lang::getTxt('birthdays', file: 'Calendar') . ' ">';

				// Show any birthdays...
				if (!empty($day['birthdays'])) {
					foreach ($day['birthdays'] as $member) {
						echo '
								<a href="', Config::$scripturl, '?action=profile;u=', $member['id'], '">', $member['name'], '</a>
								', isset($member['age']) ? ' (' . $member['age'] . ')' : '', '
								', $member['is_last'] ? '' : '<br>';
					}
				}
				echo '
						</td>';
			}
			echo '
					</tr>';
		}

		// Increase iteration for loop counting.
		++$iteration;

		echo '
				</table>';
	}
}
}

/**
 * Calendar controls under the title
 *
 * Creates the view selector (list, month, week), the date selector (either a
 * select menu or a date range chooser, depending on the circumstances), and the
 * "Post Event" button.
 *
 * @param array $calendar_data The data for the calendar grid that this is for
 */
if (!function_exists('template_calendar_top')) {
function template_calendar_top($calendar_data)
{
	echo '
		<div class="calendar_top roundframe', empty($calendar_data['disable_title']) ? ' noup' : '', '">
			<div id="calendar_viewselector" class="buttonrow floatleft">
				<a href="', Config::$scripturl, '?action=calendar;viewlist;year=', Utils::$context['current_year'], ';month=', Utils::$context['current_month'], ';day=', Utils::$context['current_day'], '" class="button', Utils::$context['calendar_view'] == 'viewlist' ? ' active' : '', '">', Lang::getTxt('calendar_list', file: 'Calendar'), '</a>
				<a href="', Config::$scripturl, '?action=calendar;viewmonth;year=', Utils::$context['current_year'], ';month=', Utils::$context['current_month'], ';day=', Utils::$context['current_day'], '" class="button', Utils::$context['calendar_view'] == 'viewmonth' ? ' active' : '', '">', Lang::getTxt('calendar_month', file: 'Calendar'), '</a>
				<a href="', Config::$scripturl, '?action=calendar;viewweek;year=', Utils::$context['current_year'], ';month=', Utils::$context['current_month'], ';day=', Utils::$context['current_day'], '" class="button', Utils::$context['calendar_view'] == 'viewweek' ? ' active' : '', '">', Lang::getTxt('calendar_week', file: 'Calendar'), '</a>
			</div>
			', template_button_strip(Utils::$context['calendar_buttons'], 'right');

	echo '
			<form action="', Config::$scripturl, '?action=calendar;', Utils::$context['calendar_view'], '" id="', !empty($calendar_data['end_date']) ? 'calendar_range' : 'calendar_navigation', '" method="post" accept-charset="UTF-8">
				<input type="date" name="start_date" id="start_date" value="', $calendar_data['iso_start_date'], '" class="date_input start" data-type="date">';

	if (!empty($calendar_data['end_date'])) {
		echo '
				<span>', Utils::strtolower(Lang::getTxt('to', file: 'General')), '</span>
				<input type="date" name="end_date" id="end_date" value="', $calendar_data['iso_end_date'], '" class="date_input end" data-type="date">';
	}

	echo '
				<input type="submit" class="button" style="float:none" id="view_button" value="', Lang::getTxt('view', file: 'General'), '">
			</form>
		</div><!-- .calendar_top -->';
}
}

/**
 * Template for posting a calendar event.
 */
if (!function_exists('template_event_post')) {
function template_event_post()
{
	echo '
		<form action="', Config::$scripturl, '?action=calendar;sa=post" method="post" name="postevent" accept-charset="UTF-8" onsubmit="submitonce(this);">';

	if (!empty(Utils::$context['event']->new)) {
		echo '
			<input type="hidden" name="eventid" value="', Utils::$context['event']->id, '">
			<input type="hidden" name="recurrenceid" value="', Utils::$context['event']->selected_occurrence->id, '">';
	}

	// Start the main table.
	echo '
			<div id="post_event">
				<div class="cat_bar">
					<h3 class="catbg">
						', Utils::$context['page_title'], '
					</h3>
				</div>';

	if (!empty(Utils::$context['post_error']['messages'])) {
		echo '
				<div class="errorbox">
					<dl class="event_error">
						<dt>
							', Utils::$context['error_type'] == 'serious' ? '<strong>' . Lang::getTxt('error_while_submitting', file: 'General') . '</strong>' : '', '
						</dt>
						<dt class="error">
							', implode('<br>', Utils::$context['post_error']['messages']), '
						</dt>
					</dl>
				</div>';
	}

	echo '
				<div class="roundframe noup">';

	template_event_options();

	echo '
					<div class="buttonlist">
						<input type="submit" value="', Lang::getTxt(empty(Utils::$context['event']->new) ? 'save' : 'post', file: 'General'), '" class="button floatright">';

	if (!Utils::$context['event']->new) {
		echo '
						<input type="submit" name="deleteevent" value="', Lang::getTxt('calendar_repeat_delete_label', file: 'Calendar'), '" class="button floatright you_sure" data-confirm="', Lang::getTxt(Utils::$context['event']->selected_occurrence->is_first ? 'calendar_confirm_delete' : 'calendar_confirm_occurrence_delete', file: 'Calendar'), '">';

		if (!Utils::$context['event']->selected_occurrence->is_first) {
			echo '
						<a href="', Utils::$context['event']->modify_href, '" class="button floatright">', Lang::getTxt('calendar_repeat_adjustment_edit_first', file: 'Calendar'), '</a>';
		}
	}

	echo '
					</div>
					<input type="hidden" name="', Utils::$context['session_var'], '" value="', Utils::$context['session_id'], '">
				</div><!-- .roundframe -->
			</div><!-- #post_event -->
		</form>';
}
}

/**
 * Displays a clock
 */
if (!function_exists('template_bcd')) {
function template_bcd()
{
	template_geek_clock('bcd', 'BCD Clock');

	echo '
			<div class="centertext">
				<a href="', Config::$scripturl, '?action=clock;rb" class="button">Are you hardcore?</a>
			</div>
		</div><!-- .roundframe -->';
}
}

/**
 * Displays the hours, minutes and seconds for our clock
 */
if (!function_exists('template_hms')) {
function template_hms()
{
	template_geek_clock('hms', 'Binary Clock');

	echo '
			<div class="centertext">
				<a href="', Config::$scripturl, '?action=clock" class="button">Too tough for you?</a>
			</div>
		</div><!-- .roundframe -->';
}
}

/**
 * Displays a binary clock
 */
if (!function_exists('template_omfg')) {
function template_omfg()
{
	template_geek_clock('omfg', 'OMFG Binary Clock');

	echo '
		</div><!-- .roundframe -->';
}
}

/**
 * Displays the time
 */
if (!function_exists('template_thetime')) {
function template_thetime()
{
	echo '
		<div class="cat_bar">
			<h3 class="catbg">The time you requested</h3>
		</div>
		<div class="roundframe noup">
			<ul id="geek_time">';

	// Unlike the clocks, this one never changes, so which lamps are lit is
	// settled here rather than in calendar.js.
	foreach (Utils::$context['clockicons'] as $v) {
		echo '
				<li>
					<ul>';

		foreach ($v as $lit) {
			echo '
						<li', $lit ? ' class="lit"' : '', '></li>';
		}

		echo '
					</ul>
				</li>';
	}

	echo '
			</ul>
		</div><!-- .roundframe -->';
}
}

/**
 * Draws the lamps of one of the geek clocks.
 *
 * The lamps start out unlit and carry the unit and the bit they stand for.
 * calendar.js lights the right ones twice a second, so nothing echoed here goes
 * stale the moment the page has finished loading. Leaves the .roundframe open
 * for the caller to add its own footer to.
 *
 * @param string $style Which clock this is. calendar.js reads the digits to show from it.
 * @param string $title Heading to put above the clock.
 */
if (!function_exists('template_geek_clock')) {
function template_geek_clock(string $style, string $title): void
{
	echo '
		<div class="cat_bar">
			<h3 class="catbg">', $title, '</h3>
		</div>
		<div class="roundframe noup">
			<ul id="geek_clock" class="', $style, '">';

	foreach (Utils::$context['clockicons'] as $unit => $bits) {
		echo '
				<li>
					<ul>';

		foreach ($bits as $bit) {
			echo '
						<li data-unit="', $unit, '" data-bit="', $bit, '"></li>';
		}

		echo '
					</ul>
				</li>';
	}

	echo '
			</ul>';
}
}
