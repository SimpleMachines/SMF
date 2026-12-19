<?php

/**
 * Moderation Center.
 *
 * Simple Machines Forum (SMF)
 *
 * @package SMF
 * @author Simple Machines https://www.simplemachines.org
 * @copyright 2026 Simple Machines and individual contributors
 * @license https://www.simplemachines.org/about/smf/license.php BSD
 *
 * @version 3.0 Alpha 5-dev
 */

declare(strict_types=1);

namespace SMF\Actions\Moderation;

use SMF\ActionInterface;
use SMF\ActionRouter;
use SMF\ActionTrait;
use SMF\AreaRoutable;
use SMF\Config;
use SMF\ErrorHandler;
use SMF\Lang;
use SMF\Menu;
use SMF\Sapi;
use SMF\Theme;
use SMF\User;
use SMF\Utils;

/**
 * This is the Moderation Center.
 */
class Main implements ActionInterface, AreaRoutable
{
	use ActionRouter;
	use ActionTrait;

	/*******************
	 * Public properties
	 *******************/

	/**
	 * @var array
	 *
	 * Defines the menu structure for the moderation center.
	 * See {@link Menu.php Menu.php} for details!
	 *
	 * The values of all 'title' and 'label' elements are Lang::$txt keys, and
	 * will be replaced at runtime with the values of those Lang::$txt strings.
	 *
	 * All occurrences of '{scripturl}' and '{boardurl}' in value strings will
	 * be replaced at runtime with the real values of Config::$scripturl and
	 * Config::$boardurl.
	 *
	 * In this default definition, all parts of the menu are set as enabled.
	 * At runtime, however, various parts may be turned on or off depending on
	 * the forum's saved settings.
	 *
	 * MOD AUTHORS: You can use the integration_moderation_areas hook to add
	 * things to this menu. The hook can be found in SMF\Menu::_construct().
	 */
	public array $moderation_areas = [
		'main' => [
			'title' => 'mc_main',
			'areas' => [
				'index' => [
					'label' => 'moderation_center',
					'function' => __NAMESPACE__ . '\\Home::call',
					'icon' => 'administration',
				],
				'modlogoff' => [
					'label' => 'mc_logoff',
					'function' => __NAMESPACE__ . '\\EndSession::call',
					'enabled' => true,
					'icon' => 'exit',
				],
				'notice' => [
					'function' => __NAMESPACE__ . '\\ShowNotice::call',
					'select' => 'index',
				],
			],
		],
		'logs' => [
			'title' => 'mc_logs',
			'areas' => [
				'modlog' => [
					'label' => 'modlog_view',
					'enabled' => true,
					'function' => __NAMESPACE__ . '\\Logs::call',
					'icon' => 'logs',
				],
				'warnings' => [
					'label' => 'mc_warnings',
					'enabled' => true,
					'function' => __NAMESPACE__ . '\\Warnings::call',
					'icon' => 'warning',
					'subsections' => [
						'log' => [
							'label' => 'mc_warning_log',
							'permission' => ['view_warning_any', 'moderate_forum'],
						],
						'templates' => [
							'label' => 'mc_warning_templates',
							'permission' => 'issue_warning',
						],
					],
				],
			],
		],
		'posts' => [
			'title' => 'mc_posts',
			'enabled' => true,
			'areas' => [
				'postmod' => [
					'label' => 'mc_unapproved_posts',
					'enabled' => true,
					'function' => __NAMESPACE__ . '\\Posts::call',
					'icon' => 'posts',
					'custom_url' => '{scripturl}?action=moderate;area=postmod',
					'subsections' => [
						'posts' => [
							'label' => 'mc_unapproved_replies',
						],
						'topics' => [
							'label' => 'mc_unapproved_topics',
						],
					],
				],
				'attachmod' => [
					'label' => 'mc_unapproved_attachments',
					'enabled' => true,
					'function' => __NAMESPACE__ . '\\Posts::call',
					'icon' => 'post_moderation_attach',
					'custom_url' => '{scripturl}?action=moderate;area=attachmod;sa=attachments',
				],
				'reportedposts' => [
					'label' => 'mc_reported_posts',
					'enabled' => true,
					'function' => __NAMESPACE__ . '\\ReportedContent::call',
					'icon' => 'reports',
					'subsections' => [
						'show' => [
							'label' => 'mc_reportedp_active',
						],
						'closed' => [
							'label' => 'mc_reportedp_closed',
						],
					],
				],
			],
		],
		'groups' => [
			'title' => 'mc_groups',
			'enabled' => true,
			'areas' => [
				'groups' => [
					'label' => 'mc_group_requests',
					'function' => __NAMESPACE__ . '\\Groups::call',
					'icon' => 'members_request',
					'custom_url' => '{scripturl}?action=moderate;area=groups;sa=requests',
				],
				'viewgroups' => [
					'label' => 'mc_view_groups',
					'function' => __NAMESPACE__ . '\\Groups::call',
					'icon' => 'membergroups',
				],
			],
		],
		'members' => [
			'title' => 'mc_members',
			'enabled' => true,
			'areas' => [
				'userwatch' => [
					'label' => 'mc_watched_users_title',
					'enabled' => true,
					'function' => __NAMESPACE__ . '\\WatchedUsers::call',
					'icon' => 'members_watched',
					'subsections' => [
						'member' => [
							'label' => 'mc_watched_users_member',
						],
						'post' => [
							'label' => 'mc_watched_users_post',
						],
					],
				],
				'reportedmembers' => [
					'label' => 'mc_reported_members_title',
					'enabled' => true,
					'function' => __NAMESPACE__ . '\\ReportedContent::call',
					'icon' => 'members_watched',
					'subsections' => [
						'open' => [
							'label' => 'mc_reportedp_active',
						],
						'closed' => [
							'label' => 'mc_reportedp_closed',
						],
					],
				],
			],
		],
	];

	/****************************
	 * Internal static properties
	 ****************************/

	/**
	 * @var bool
	 *
	 * Whether self::checkAccessPermissions() has been run yet.
	 */
	protected static bool $access_checked = false;

	/****************
	 * Public methods
	 ****************/

	/**
	 * Dispatcher.
	 */
	public function execute(): void
	{
		// Don't run this twice... and don't conflict with the admin bar.
		if (!isset(Utils::$context['admin_area'])) {
			self::checkAccessPermissions();

			// Load the language, and the template.
			Theme::loadTemplate(false, 'admin');

			Utils::$context['admin_preferences'] = !empty(Theme::$current->options['admin_preferences']) ? Utils::jsonDecode(Theme::$current->options['admin_preferences'], true) : [];
			Utils::$context['robot_no_index'] = true;

			$this->setModerationAreas();
		}

		$this->createMenu();

		if (isset(Menu::$loaded['moderate']->include_data['file'])) {
			require_once Sapi::canonicalPath(Config::$sourcedir . '/' . Menu::$loaded['moderate']->include_data['file']);
		}

		$call = \is_string(Menu::$loaded['moderate']->include_data['function']) && method_exists($this, Menu::$loaded['moderate']->include_data['function']) ? [$this, Menu::$loaded['moderate']->include_data['function']] : Utils::getCallable(Menu::$loaded['moderate']->include_data['function']);

		if (!empty($call)) {
			\call_user_func($call);
		}
	}

	/**
	 * Creates the moderation center menu.
	 *
	 * This is separated from execute() for the sake of SMF\Actions\Groups,
	 * which wants to be able to create the menu without calling the methods.
	 */
	public function createMenu(): void
	{
		// Make sure the administrator has a valid session...
		User::$me->validateSession('moderate');

		// I don't know where we're going - I don't know where we've been...
		$menuOptions = [
			'action' => 'moderate',
			'disable_url_session_check' => true,
			'lang_file' => 'ModerationCenter',
		];

		$menu = new Menu($this->moderation_areas, $menuOptions);

		// We got something - didn't we? DIDN'T WE!
		if (empty($menu->include_data)) {
			ErrorHandler::fatalLang('no_access', false);
		}

		// Retain the ID information in case required by a subaction.
		Utils::$context['moderation_menu_id'] = $menu->id;
		Utils::$context['moderation_menu_name'] = $menu->name;

		// @todo: html in here is not good
		$menu->tab_data = [
			'title' => Lang::getTxt('moderation_center', file: 'ModerationCenter'),
			'help' => '',
			'description' => '
				<strong>' . Lang::getTxt('hello_user', ['name' => User::$me->name], file: 'General') . '</strong>
				<br><br>
				' . Lang::getTxt('mc_description', file: 'ModerationCenter'),
		];

		// What a pleasant shortcut - even tho we're not *really* on the admin screen who cares...
		Utils::$context['admin_area'] = $menu->current_area;

		// Build the link tree.
		Utils::$context['linktree'][] = [
			'url' => Config::$scripturl . '?action=moderate',
			'name' => Lang::getTxt('moderation_center', file: 'ModerationCenter'),
		];

		if (isset($menu->current_area) && $menu->current_area != 'index') {
			Utils::$context['linktree'][] = [
				'url' => Config::$scripturl . '?action=moderate;area=' . $menu->current_area,
				'name' => Lang::txtExists($menu->include_data['label']) ? Lang::getTxt($menu->include_data['label']) : $menu->include_data['label'],
			];
		}

		if (!empty($menu->current_subsection) && $menu->include_data['subsections'][$menu->current_subsection]['label'] != $menu->include_data['label']) {
			Utils::$context['linktree'][] = [
				'url' => Config::$scripturl . '?action=moderate;area=' . $menu->current_area . ';sa=' . $menu->current_subsection,
				'name' => Lang::txtExists($menu->include_data['subsections'][$menu->current_subsection]['label']) ? Lang::getTxt($menu->include_data['subsections'][$menu->current_subsection]['label']) : $menu->include_data['subsections'][$menu->current_subsection]['label'],
			];
		}
	}

	/***********************
	 * Public static methods
	 ***********************/

	/**
	 * Figures out which parts of the moderation center can be accessed by the
	 * current user.
	 *
	 * Populates the following context variables:
	 *  - can_moderate_boards
	 *  - can_moderate_groups
	 *  - can_moderate_approvals
	 *  - can_moderate_users
	 */
	public static function checkAccessPermissions(): void
	{
		// No need to repeat these checks.
		if (self::$access_checked) {
			return;
		}

		Utils::$context['can_moderate_boards'] = User::$me->mod_cache['bq'] != '0=1';
		Utils::$context['can_moderate_groups'] = User::$me->mod_cache['gq'] != '0=1';
		Utils::$context['can_moderate_approvals'] = Config::$modSettings['postmod_active'] && !empty(User::$me->mod_cache['ap']);
		Utils::$context['can_moderate_users'] = User::$me->allowedTo('moderate_forum');

		// Everyone using this area must be allowed here!
		if (!Utils::$context['can_moderate_boards'] && !Utils::$context['can_moderate_groups'] && !Utils::$context['can_moderate_approvals'] && !Utils::$context['can_moderate_users']) {
			User::$me->isAllowedTo('access_mod_center');
		}

		self::$access_checked = true;
	}

	/**
	 * Builds a routing path based on URL query parameters.
	 *
	 * @param array $params URL query parameters.
	 * @return array Contains two elements: ['route' => [], 'params' => []].
	 *    The 'route' element contains the routing path. The 'params' element
	 *    contains any $params that weren't incorporated into the route.
	 */
	public static function buildRoute(array $params): array
	{
		if (isset($params['area'])) {
			foreach (get_class_vars(self::class)['moderation_areas'] as $mod_area) {
				if (isset($mod_area['areas'], $mod_area['areas'][$params['area']])) {
					if (str_contains($mod_area['areas'][$params['area']]['function'] ?? '', '::')) {
						$class = substr($mod_area['areas'][$params['area']]['function'], 0, strpos($mod_area['areas'][$params['area']]['function'], '::'));

						if (method_exists($class, 'buildRoute')) {
							extract(\call_user_func($class . '::buildRoute', $params));
						}
					}

					break;
				}
			}
		}

		if (!isset($route)) {
			$route = self::buildActionRoute($params);
		}

		return ['route' => $route, 'params' => $params];
	}

	/**
	 * Parses a route to get URL query parameters.
	 *
	 * @param array $route Array of routing path components.
	 * @param array $params Any existing URL query parameters.
	 * @return array URL query parameters
	 */
	public static function parseRoute(array $route, array $params = []): array
	{
		$called_area = false;

		foreach (get_class_vars(self::class)['moderation_areas'] as $mod_area) {
			if (!isset($mod_area['areas'])) {
				continue;
			}

			if (isset($route[1], $mod_area['areas'][$route[1]])) {
				if (str_contains($mod_area['areas'][$route[1]]['function'] ?? '', '::')) {
					$class = substr($mod_area['areas'][$route[1]]['function'], 0, strpos($mod_area['areas'][$route[1]]['function'], '::'));

					if (method_exists($class, 'parseRoute')) {
						$params = array_merge($params, \call_user_func($class . '::parseRoute', $route));
						$called_area = true;
					}
				}

				break;
			}
		}

		if (!$called_area) {
			$params = array_merge($params, self::parseActionRoute($route));
		}

		return $params;
	}

	/******************
	 * Internal methods
	 ******************/

	/**
	 * Sets any dynamic values in $this->moderation_areas.
	 */
	protected function setModerationAreas(): void
	{
		// Finalize various string values.
		array_walk_recursive(
			$this->moderation_areas,
			function (&$value, $key) {
				if (\is_string($value)) {
					$value = strtr($value, [
						'{scripturl}' => Config::$scripturl,
						'{boardurl}' => Config::$boardurl,
					]);
				}
			},
		);

		// Is moderation security enabled?
		$this->moderation_areas['main']['areas']['modlogoff']['enabled'] = empty(Config::$modSettings['securityDisable_moderate']);

		// Which logs should be enabled?
		$this->moderation_areas['logs']['areas']['modlog']['enabled'] = !empty(Config::$modSettings['modlog_enabled']) && Utils::$context['can_moderate_boards'];

		$this->moderation_areas['logs']['areas']['warnings']['enabled'] = Config::$modSettings['warning_settings'][0] == 1 && User::$me->allowedTo(['issue_warning', 'view_warning_any']);

		// Which parts of post moderation should be enabled?
		$this->moderation_areas['posts']['enabled'] = Utils::$context['can_moderate_boards'] || Utils::$context['can_moderate_approvals'];

		$this->moderation_areas['posts']['areas']['postmod']['enabled'] = Utils::$context['can_moderate_approvals'];

		$this->moderation_areas['posts']['areas']['attachmod']['enabled'] = Utils::$context['can_moderate_approvals'];

		$this->moderation_areas['posts']['areas']['reportedposts']['enabled'] = Utils::$context['can_moderate_boards'];

		// Should group moderation be enabled?
		$this->moderation_areas['groups']['enabled'] = Utils::$context['can_moderate_groups'];

		// Which parts of member moderation should be enabled?
		$this->moderation_areas['members']['enabled'] = Utils::$context['can_moderate_users'] || (Config::$modSettings['warning_settings'][0] == 1 && Utils::$context['can_moderate_boards']);

		$this->moderation_areas['members']['areas']['userwatch']['enabled'] = Config::$modSettings['warning_settings'][0] == 1 && Utils::$context['can_moderate_boards'];

		$this->moderation_areas['members']['areas']['reportedmembers']['enabled'] = Utils::$context['can_moderate_users'];
	}
}
