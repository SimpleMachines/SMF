<?php

/**
 * Simple Machines Forum (SMF)
 *
 * @package SMF
 * @author Simple Machines https://www.simplemachines.org
 * @copyright 2027 Simple Machines and individual contributors
 * @license https://www.simplemachines.org/about/smf/license.php BSD
 *
 * @version 3.0 Alpha 5-dev
 */

declare(strict_types=1);

namespace SMF\Actions;

use SMF\ActionInterface;
use SMF\ActionSuffixRouter;
use SMF\ActionTrait;
use SMF\Attachment;
use SMF\Board;
use SMF\Cache\CacheApi;
use SMF\Calendar\Event;
use SMF\Config;
use SMF\Db\DatabaseApi as Db;
use SMF\Draft;
use SMF\Editor;
use SMF\ErrorHandler;
use SMF\IntegrationHook;
use SMF\Lang;
use SMF\Msg;
use SMF\Parser;
use SMF\Poll;
use SMF\Routable;
use SMF\Security;
use SMF\Theme;
use SMF\Time;
use SMF\TimeZone;
use SMF\Topic;
use SMF\User;
use SMF\Utils;
use SMF\Verifier;

/**
 * This class handles posting and modifying replies and new topics.
 */
class Post implements ActionInterface, Routable
{
	use ActionSuffixRouter;
	use ActionTrait;

	/*****************
	 * Class constants
	 *****************/

	/**
	 * Constants to indicate what the user intends to do with this post.
	 */
	public const INTENT_NEW_TOPIC = 0;
	public const INTENT_NEW_REPLY = 1;
	public const INTENT_EDIT_POST = 2;

	/*******************
	 * Public properties
	 *******************/

	/**
	 * @var string
	 *
	 * The sub-action to call.
	 */
	public string $subaction = 'show';

	/**
	 * @var array
	 *
	 * Errors encountered while trying to post.
	 */
	public array $errors = [];

	/**
	 * @var array
	 *
	 * There are two error types: serious and minor. Serious errors
	 * actually tell the user that a real error has occurred, while minor
	 * errors are like warnings that let them know that something with
	 * their post isn't right.
	 */
	public array $minor_errors = [
		'not_approved',
		'new_replies',
		'old_topic',
		'need_qr_verification',
		'no_subject',
		'topic_locked',
		'topic_unlocked',
		'topic_stickied',
		'topic_unstickied',
		'cannot_post_attachment',
	];

	/**
	 * @var string
	 *
	 * The subject string to show in the editor form.
	 */
	public string $form_subject = '';

	/**
	 * @var string
	 *
	 * The message body string to show in the editor form.
	 */
	public string $form_message = '';

	/**
	 * @var bool
	 *
	 * Whether the current user can approve posts.
	 */
	public bool $can_approve = false;

	/**
	 * @var bool
	 *
	 * Whether this post will become approved upon submission.
	 */
	public bool $becomes_approved = true;

	/**
	 * @var int
	 *
	 * What is the user trying to do with this post?
	 */
	public int $intent = self::INTENT_NEW_TOPIC;

	/**************************
	 * Public static properties
	 **************************/

	/**
	 * @var array
	 *
	 * Available sub-actions.
	 */
	public static array $subactions = [
		'show' => 'show',
	];

	/*********************
	 * Internal properties
	 *********************/

	/**
	 * @var array
	 *
	 * The boards that this post can be submitted to.
	 *
	 * If a board was specified in the URL parameters, this will contain the ID
	 * of that board. Otherwise, it will contain a list of boards that the user
	 * is allowed to post in.
	 */
	protected array $boards = [];

	/**
	 * @var array
	 *
	 * A list of categories and boards produced by MessageIndex::getBoardList().
	 * Not used if a board was specified in the URL parameters.
	 */
	protected array $board_list = [];

	/**
	 * @var bool
	 *
	 * Whether the current topic is locked.
	 */
	protected bool $locked = false;

	/**
	 * @var int
	 *
	 * Used by getTopicSummary() method to count previous posts.
	 */
	protected int $counter = 0;

	/****************
	 * Public methods
	 ****************/

	/**
	 * Dispatcher.
	 *
	 * Does a little bit more setup, then calls $this->show().
	 */
	public function execute(): void
	{
		$this->can_approve = User::$me->allowedTo('approve_posts');

		// If there is an existing topic, load it.
		if ($this->intent !== self::INTENT_NEW_TOPIC) {
			$this->loadTopic();
		}

		// Allow mods to add new sub-actions.
		IntegrationHook::call('integrate_post_subactions', [&self::$subactions]);

		$call = \is_string(self::$subactions[$this->subaction]) && method_exists($this, self::$subactions[$this->subaction]) ? [$this, self::$subactions[$this->subaction]] : Utils::getCallable(self::$subactions[$this->subaction]);

		if (!empty($call)) {
			\call_user_func($call);
		}
	}

	/**
	 * Handles showing the post screen, loading the post to be modified, and
	 * loading any post quoted.
	 *
	 * Additionally handles previews of posts.
	 * Uses the Post template and language file, main sub template.
	 * Requires different permissions depending on the actions, but most notably
	 *     post_new, post_reply_own, and post_reply_any.
	 * Shows options for the editing and posting of calendar events and
	 *     attachments, as well as the posting of polls.
	 * Accessed from ?action=post.
	 */
	public function show(): void
	{
		// You can't reply with a poll... hacker.
		if (isset($_REQUEST['poll']) && !empty(Topic::$topic_id) && !isset($_REQUEST['msg'])) {
			unset($_REQUEST['poll']);
		}

		// You cannot post at all, even with guest posts allowed, with cookies disabled
		if (empty($_COOKIE)) {
			ErrorHandler::fatalLang('func_cookie_error', false);
		}

		// Posting an event?
		Utils::$context['make_event'] = isset($_REQUEST['calendar']);
		Utils::$context['robot_no_index'] = true;

		IntegrationHook::call('integrate_post_start');

		// Where are we posting this (or where might we)?
		$this->setBoards();

		if (isset($_REQUEST['xml'])) {
			Theme::loadTemplate('Xml');
			Utils::$context['sub_template'] = 'post';

			// Just in case of an earlier error...
			Utils::$context['preview_message'] = '';
			Utils::$context['preview_subject'] = '';
		}

		// Get notification preferences for later.
		$this->loadNotifyPrefs();

		// Replying to an existing topic.
		if ($this->intent !== self::INTENT_NEW_TOPIC) {
			$this->initiateReply();
		}
		// Starting a new topic.
		else {
			$this->initiateNewTopic();
		}

		// Don't allow a post if it's locked and you aren't all powerful.
		if ($this->locked && !User::$me->allowedTo('moderate_board')) {
			ErrorHandler::fatalLang('topic_locked', false);
		}

		Utils::$context['notify'] = !empty(Utils::$context['notify']);

		Utils::$context['can_notify'] = !User::$me->is_guest;
		Utils::$context['move'] = !empty($_REQUEST['move']);
		Utils::$context['announce'] = !empty($_REQUEST['announce']);
		Utils::$context['locked'] = !empty($this->locked) || !empty($_REQUEST['lock']);
		Utils::$context['can_quote'] = empty(Config::$modSettings['disabledBBC']) || !\in_array('quote', explode(',', Config::$modSettings['disabledBBC']));

		// An array to hold all the attachments for this topic.
		Utils::$context['current_attachments'] = [];

		// Does the user want to create a poll?
		$this->initiatePoll();

		// Does the user want to create an event?
		$this->initiateEvent();

		// See if any new replies have come along.
		$this->checkForNewReplies();

		// Get a response prefix (like 'Re:') in the default forum language.
		$this->setResponsePrefix();

		// Previewing, modifying, or posting?
		if (isset($_REQUEST['message']) || isset($_REQUEST['quickReply']) || !empty(Utils::$context['post_error'])) {
			$this->showPreview();
		}
		// Editing a message...
		elseif ($this->intent === self::INTENT_EDIT_POST) {
			$this->showEdit();
		}
		// Posting...
		else {
			$this->showNew();
		}

		if ($this->usesDefaultReplySubject()) {
			$this->form_subject = self::getDefaultReplySubject(Topic::$info->subject);
			Lang::censorText($this->form_subject);
		}

		// Prepare any existing attachments for display.
		$this->showAttachments();

		// Do we need to show the visual verification image?
		$this->showVerification();

		// Did any errors occur?
		$this->checkForErrors();

		// What are you doing? Posting a poll, modifying, previewing, new post, or reply...
		$this->setPageTitle();

		// Build the link tree.
		$this->setLinktree();

		Utils::$context['subject'] = addcslashes($this->form_subject, '"');
		Utils::$context['message'] = str_replace(['"', '<', '>', '&nbsp;'], ['&quot;', '&lt;', '&gt;', ' '], $this->form_message);

		// Are there any drafts to show in the editor?
		$this->loadDrafts();

		// An older draft may have a custom reply subject.
		if ($this->usesDefaultReplySubject()) {
			Utils::$context['subject'] = addcslashes($this->form_subject, '"');
		}

		// Load the editor.
		$this->loadEditor();

		$this->setMessageIcons();

		$this->getTopicSummary();

		Utils::$context['back_to_topic'] = isset($_REQUEST['goback']) || (isset($_REQUEST['msg']) && !isset($_REQUEST['subject']));
		Utils::$context['show_additional_options'] = !empty($_POST['additional_options']) || isset($_GET['additionalOptions']);

		Utils::$context['is_new_topic'] = empty(Topic::$info->id);
		Utils::$context['is_new_post'] = !isset($_REQUEST['msg']);
		Utils::$context['is_first_post'] = Utils::$context['is_new_topic'] || (isset($_REQUEST['msg']) && $_REQUEST['msg'] == Topic::$info->id_first_msg);

		// Register this form in the session variables.
		Security::checkSubmitOnce('register');

		// Mentions
		if (!empty(Config::$modSettings['enable_mentions']) && User::$me->allowedTo('mention')) {
			Theme::loadCSSFile('atwho.css', ['minimize' => true], 'smf_atwho');
			Theme::loadJavaScriptFile('caret.js', ['defer' => true, 'minimize' => true], 'smf_caret');
			Theme::loadJavaScriptFile('atwho.js', ['defer' => true, 'minimize' => true], 'smf_atwho');
			Theme::loadJavaScriptFile('mentions.js', ['defer' => true, 'minimize' => true], 'smf_mentions');
		}

		// Load the draft autosave plugin.
		if (Utils::$context['drafts_autosave']) {
			Theme::loadJavaScriptFile('sceditor.plugins.drafts.js', ['minimize' => true], 'smf_drafts');
		}

		// quotedText.js
		Theme::loadJavaScriptFile('quotedText.js', ['defer' => true, 'minimize' => true], 'smf_quotedText');

		// The poll fieldsets bring their own script along.
		if (Utils::$context['make_poll']) {
			Theme::loadJavaScriptFile('poll.js', ['defer' => true, 'minimize' => true], 'smf_poll');
		}

		// Knowing the current board ID might be handy.
		Theme::addInlineJavaScript('
		var current_board = ' . (empty(Utils::$context['current_board']) ? 'null' : Utils::$context['current_board']) . ';
		var current_msg = ' . (!empty($_REQUEST['msg']) && ((int) $_REQUEST['msg']) > 0 ? ((int) $_REQUEST['msg']) : 'null') . ';', false);

		// Set up the fields for the posting form header.
		$this->setupPostingFields();

		// Set up the checkboxes below the editor.
		$this->setupPostOptions();

		// Finally, load the template.
		if (!isset($_REQUEST['xml'])) {
			Theme::loadTemplate('Post');
		}

		IntegrationHook::call('integrate_post_end');
	}

	/***********************
	 * Public static methods
	 ***********************/

	/**
	 * Builds a reply subject from the stored (HTML-escaped) topic subject.
	 *
	 * @param string $subject The first message's stored subject.
	 * @return string The default reply subject, in storage format.
	 */
	public static function getDefaultReplySubject(string $subject): string
	{
		self::loadResponsePrefix();

		$prefix = Utils::$context['response_prefix'];

		if (trim($prefix) !== '' && $subject !== '' && Utils::entityStrpos($subject, trim($prefix)) !== 0) {
			$subject = $prefix . $subject;
		}

		return Utils::entitySubstr($subject, 0, 100);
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
		if (isset($params['topic'])) {
			extract(Topic::buildRoute($params));
		} elseif (isset($params['board'])) {
			extract(Board::buildRoute($params));
		}

		$route = array_merge($route ?? [], self::buildActionRoute($params));

		if (isset($params['msg'])) {
			$route[] = $params['msg'];
			unset($params['msg']);
		}

		if (isset($params['calendar'])) {
			$route[] = 'calendar';
			unset($params['calendar']);

			if (isset($params['eventid'])) {
				$route[] = 'events';
				$route[] = $params['eventid'];
				unset($params['eventid']);


				if (isset($params['recurrenceid'])) {
					$route[] = $params['recurrenceid'];
					unset($params['recurrenceid']);
				}
			}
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
		$params['action'] = array_shift($route);

		if (!empty($route) && \in_array($route[0], self::$subactions)) {
			$params['sa'] = array_shift($route);
		}

		if (!empty($route) && is_numeric($route[0])) {
			$params['msg'] = array_shift($route);
		}

		if (!empty($route) && $route[0] === 'calendar') {
			array_shift($route);
			$params['calendar'] = true;

			if (!empty($route) && $route[0] === 'events') {
				array_shift($route);
				$params['eventid'] = array_shift($route);

				if (!empty($route)) {
					$params['recurrenceid'] = array_shift($route);
				}
			}
		}

		return $params;
	}

	/******************
	 * Internal methods
	 ******************/

	/**
	 * Constructor. Protected to force instantiation via self::load().
	 */
	protected function __construct()
	{
		// Add references to some properties to Utils::$context.
		Utils::$context['becomes_approved'] = &$this->becomes_approved;

		// What exactly is the user trying to do?
		$this->intent = !empty($_REQUEST['msg']) ? self::INTENT_EDIT_POST : (!empty(Topic::$topic_id) ? self::INTENT_NEW_REPLY : self::INTENT_NEW_TOPIC);
	}

	/**
	 * Get the topic for display purposes.
	 *
	 * Gets a summary of the most recent posts in a topic.
	 * Depends on the topicSummaryPosts setting.
	 * If you are editing a post, only shows posts previous to that post.
	 * Puts results into Utils::$context['previous_posts'].
	 */
	protected function getTopicSummary(): void
	{
		if (empty(Topic::$info->id) || empty(Config::$modSettings['topicSummaryPosts'])) {
			return;
		}

		if (isset($_REQUEST['xml'])) {
			$limit = '
			LIMIT ' . (empty(Utils::$context['new_replies']) ? '0' : Utils::$context['new_replies']);
		} else {
			$limit = empty(Config::$modSettings['topicSummaryPosts']) ? '' : '
			LIMIT ' . (int) Config::$modSettings['topicSummaryPosts'];
		}

		// If you're modifying, get only those posts before the current one. (otherwise get all.)
		Utils::$context['previous_posts'] = [];
		$request = Db::$db->query(
			'SELECT
				COALESCE(mem.real_name, m.poster_name) AS poster_name, m.poster_time,
				m.body, m.smileys_enabled, m.id_msg, m.id_member
			FROM {db_prefix}messages AS m
				LEFT JOIN {db_prefix}members AS mem ON (mem.id_member = m.id_member)
			WHERE m.id_topic = {int:current_topic}' . (isset($_REQUEST['msg']) ? '
				AND m.id_msg < {int:id_msg}' : '') . (!Config::$modSettings['postmod_active'] || $this->can_approve ? '' : '
				AND m.approved = {int:approved}') . '
			ORDER BY m.id_msg DESC' . $limit,
			[
				'current_topic' => Topic::$topic_id,
				'id_msg' => isset($_REQUEST['msg']) ? (int) $_REQUEST['msg'] : 0,
				'approved' => 1,
			],
		);

		while ($row = Db::$db->fetch_assoc($request)) {
			// Censor, BBC, ...
			Lang::censorText($row['body']);

			$row['body'] = Parser::transform(
				string: $row['body'],
				input_types: Parser::INPUT_BBC | Parser::INPUT_MARKDOWN | ((bool) $row['smileys_enabled'] ? Parser::INPUT_SMILEYS : 0),
				options: ['cache_id' => (int) $row['id_msg']],
			);

			IntegrationHook::call('integrate_getTopic_previous_post', [&$row]);

			// ...and store.
			Utils::$context['previous_posts'][] = [
				'counter' => $this->counter++,
				'poster' => $row['poster_name'],
				'message' => $row['body'],
				'time' => Time::create('@' . $row['poster_time'])->format(),
				'timestamp' => $row['poster_time'],
				'id' => $row['id_msg'],
				'is_new' => !empty(Utils::$context['new_replies']),
				'is_ignored' => !empty(Config::$modSettings['enable_buddylist']) && !empty(Theme::$current->options['posts_apply_ignore_list']) && \in_array($row['id_member'], User::$me->ignoreusers),
			];

			if (!empty(Utils::$context['new_replies'])) {
				Utils::$context['new_replies']--;
			}
		}
		Db::$db->free_result($request);
	}

	/**
	 * Get notification preferences for later use.
	 *
	 * Puts results in Utils::$context['notify'], Utils::$context['auto_notify'],
	 * and Utils::$context['notify_prefs'].
	 */
	protected function loadNotifyPrefs(): void
	{
		if (!empty(Topic::$info->id)) {
			Utils::$context['notify_prefs'] = Topic::$info->getNotificationPrefs();
			Utils::$context['auto_notify'] = !empty(Topic::$info->notify_prefs['msg_auto_notify']);
		} else {
			Utils::$context['notify_prefs'] = Notify::getNotifyPrefs(User::$me->id, ['topic_notify', 'msg_auto_notify'], true);
			Utils::$context['auto_notify'] = !empty(Utils::$context['notify_prefs']['msg_auto_notify']);
		}

		Utils::$context['notify'] = !empty(Utils::$context['notify_prefs']['pref']);
	}

	/**
	 * Sets the values of $this->boards and, if applicable, $this->board_list.
	 */
	protected function setBoards(): void
	{
		// Not in a board? Fine, but we'll make them pick one eventually.
		if (empty(Board::$info->id) || Utils::$context['make_event']) {
			// Get ids of all the boards they can post in.
			$post_permissions = ['post_new'];

			if (Config::$modSettings['postmod_active']) {
				$post_permissions[] = 'post_unapproved_topics';
			}

			$this->boards = User::$me->boardsAllowedTo($post_permissions);

			if (empty($this->boards)) {
				ErrorHandler::fatalLang('cannot_post_new', false);
			}

			// Get a list of boards for the select menu
			$boardListOptions = [
				'included_boards' => \in_array(0, $this->boards) ? null : $this->boards,
				'not_redirection' => true,
				'use_permissions' => true,
				'selected_board' => !empty(Board::$info->id) ? Board::$info->id : (Utils::$context['make_event'] && !empty(Config::$modSettings['cal_defaultboard']) ? Config::$modSettings['cal_defaultboard'] : $this->boards[0]),
			];

			$this->board_list = MessageIndex::getBoardList($boardListOptions);
		}
		// Let's keep things simple for ourselves.
		else {
			$this->boards = [Board::$info->id];
		}
	}

	/**
	 * Loads the topic that is being replied to.
	 *
	 * If necessary, finds the topic ID based on $_REQUEST['msg'].
	 */
	protected function loadTopic(): void
	{
		if (empty(Topic::$topic_id) && !empty($_REQUEST['msg'])) {
			$request = Db::$db->query(
				'SELECT id_topic
				FROM {db_prefix}messages
				WHERE id_msg = {int:msg}
				LIMIT 1',
				[
					'msg' => (int) $_REQUEST['msg'],
				],
			);

			if (Db::$db->num_rows($request) != 1) {
				unset($_REQUEST['msg'], $_POST['msg'], $_GET['msg']);
			} else {
				list(Topic::$topic_id) = Db::$db->fetch_row($request);
			}
			Db::$db->free_result($request);
		}

		// We expected a topic, but we don't have one.
		if (empty(Topic::$topic_id)) {
			ErrorHandler::fatalLang('not_a_topic');
		}

		Topic::load(Topic::$topic_id);

		// Though the topic should be there, it might have vanished.
		if (empty(Topic::$info->id)) {
			ErrorHandler::fatalLang('topic_doesnt_exist', status: 404);
		}

		// Did this topic suddenly move? Just checking...
		if (isset(Board::$info->id) && Topic::$info->id_board != Board::$info->id) {
			ErrorHandler::fatalLang('not_a_topic');
		}
	}

	/**
	 * Sets up various Utils::$context variables for the template when replying to a topic
	 */
	protected function initiateReply(): void
	{
		$this->locked = Topic::$info->is_locked;
		Utils::$context['topic_last_message'] = Topic::$info->id_last_msg;

		// If this topic already has a poll, they sure can't add another.
		if (isset($_REQUEST['poll']) && Topic::$info->id_poll > 0) {
			unset($_REQUEST['poll']);
		}

		// New reply.
		if ($this->intent === self::INTENT_NEW_REPLY) {
			// If guests can't post, kick them out.
			if (User::$me->is_guest && !User::$me->allowedTo('post_reply_any') && (!Config::$modSettings['postmod_active'] || !User::$me->allowedTo('post_unapproved_replies_any'))) {
				User::$me->kickIfGuest();
			}

			// By default the reply will be approved...
			$this->becomes_approved = true;

			if (Topic::$info->id_member_started != User::$me->id || User::$me->is_guest) {
				if (Config::$modSettings['postmod_active'] && User::$me->allowedTo('post_unapproved_replies_any') && !User::$me->allowedTo('post_reply_any')) {
					$this->becomes_approved = false;
				} else {
					User::$me->isAllowedTo('post_reply_any');
				}
			} elseif (!User::$me->allowedTo('post_reply_any')) {
				if (Config::$modSettings['postmod_active'] && ((User::$me->allowedTo('post_unapproved_replies_own') && !User::$me->allowedTo('post_reply_own')) || User::$me->allowedTo('post_unapproved_replies_any'))) {
					$this->becomes_approved = false;
				} else {
					User::$me->isAllowedTo('post_reply_own');
				}
			}
		}
		// Modifying an existing reply.
		else {
			$this->becomes_approved = true;
		}

		// What options should we show?
		Utils::$context['can_lock'] = User::$me->allowedTo('lock_any') || (User::$me->id == Topic::$info->id_member_started && User::$me->allowedTo('lock_own'));
		Utils::$context['can_sticky'] = User::$me->allowedTo('make_sticky');
		Utils::$context['can_move'] = User::$me->allowedTo('move_any');
		// You can only announce topics that will get approved...
		Utils::$context['can_announce'] = User::$me->allowedTo('announce_topic') && $this->becomes_approved;
		Utils::$context['show_approval'] = !$this->can_approve ? 0 : ($this->becomes_approved ? 2 : 1);

		// We don't always want the request vars to override what's in the db...
		Utils::$context['already_locked'] = $this->locked;
		Utils::$context['already_sticky'] = Topic::$info->is_sticky;
		Utils::$context['sticky'] = isset($_REQUEST['sticky']) ? !empty($_REQUEST['sticky']) : Topic::$info->is_sticky;

		// Check whether this is a really old post being bumped...
		if (!empty(Config::$modSettings['oldTopicDays']) && Topic::$info->updated_timestamp + Config::$modSettings['oldTopicDays'] * 86400 < time() && empty(Topic::$info->is_sticky) && !isset($_REQUEST['subject'])) {
			$this->errors[] = ['old_topic', [Config::$modSettings['oldTopicDays']]];
		}
	}

	/**
	 * Sets up the form for posting a new topic
	 */
	protected function initiateNewTopic(): void
	{
		// @todo Should use JavaScript to hide and show the warning based on the selection in the board select menu
		$this->becomes_approved = true;

		if (Config::$modSettings['postmod_active'] && !User::$me->allowedTo('post_new', $this->boards, true) && User::$me->allowedTo('post_unapproved_topics', $this->boards, true)) {
			$this->becomes_approved = false;
		} else {
			User::$me->isAllowedTo('post_new', $this->boards, true);
		}

		$this->locked = false;
		Utils::$context['already_locked'] = false;
		Utils::$context['already_sticky'] = false;
		Utils::$context['sticky'] = !empty($_REQUEST['sticky']);

		// What options should we show?
		Utils::$context['can_lock'] = User::$me->allowedTo(['lock_any', 'lock_own'], $this->boards, true);
		Utils::$context['can_sticky'] = User::$me->allowedTo('make_sticky', $this->boards, true);
		Utils::$context['can_move'] = User::$me->allowedTo('move_any', $this->boards, true);
		Utils::$context['can_announce'] = User::$me->allowedTo('announce_topic', $this->boards, true) && $this->becomes_approved;
		Utils::$context['show_approval'] = !User::$me->allowedTo('approve_posts', $this->boards, true) ? 0 : ($this->becomes_approved ? 2 : 1);
	}

	/**
	 * Sets up the form for creating a new topic with a poll
	 */
	protected function initiatePoll(): void
	{
		// Check the users permissions - is the user allowed to add or post a poll?
		if (!isset($_REQUEST['poll']) || Config::$modSettings['pollMode'] != '1') {
			unset($_REQUEST['poll'], $_POST['poll'], $_GET['poll']);
			Utils::$context['make_poll'] = false;

			return;
		}

		// Make a new empty poll.
		$poll = Poll::create();

		Utils::$context['poll_options'] = $poll->format();
		Utils::$context['choices'] = &$poll->formatted['choices'];

		Utils::$context['make_poll'] = true;
	}

	/**
	 * Sets up the form for creating a new event
	 */
	protected function initiateEvent(): void
	{
		if (empty(Utils::$context['make_event'])) {
			return;
		}

		// They might want to pick a board.
		if (!isset(Utils::$context['current_board'])) {
			Utils::$context['current_board'] = 0;
		}

		// Start loading up the event info.
		if (isset($_REQUEST['eventid'])) {
			Utils::$context['event'] = current(Event::load((int) $_REQUEST['eventid']));
		}

		if (!isset(Utils::$context['event']) || !(Utils::$context['event'] instanceof Event)) {
			$props = [];

			if (isset($_REQUEST['evtitle'])) {
				$props['title'] = Utils::htmlspecialchars(stripslashes($_REQUEST['evtitle']));
			}

			if (isset($_REQUEST['event_location'])) {
				$props['location'] = Utils::htmlspecialchars(stripslashes($_REQUEST['event_location']));
			}

			// Default to the date and time the member was viewing.
			foreach (['year', 'month', 'day', 'hour', 'minute', 'second'] as $key) {
				if (isset($_GET[$key]) && !isset($_POST[$key])) {
					$props[$key] = (int) $_GET[$key];
				}
			}

			// Only try to set the start and duration if we were given the relevant data.
			$date_params = array_flip(['year', 'month', 'day', 'start_date', 'start_datetime', 'start_year', 'start_month', 'start_day']);

			if (array_intersect_key($props, $date_params) !== [] || array_intersect_key($_POST, $date_params) !== []) {
				Event::setRequestedStartAndDuration($props);
			}

			Event::setRequestedRRule($props);
			Utils::$context['event'] = new Event(-1, $props);
			Event::setRequestedRDatesAndExDates(Utils::$context['event']);
			Utils::$context['event']->selected_occurrence = Utils::$context['event']->getFirstOccurrence();
		} else {
			if (isset($_REQUEST['recurrenceid'])) {
				$selected_occurrence = Utils::$context['event']->getOccurrence($_REQUEST['recurrenceid']);
			}

			if (empty($selected_occurrence)) {
				$selected_occurrence = Utils::$context['event']->getFirstOccurrence();
			}

			Utils::$context['event']->selected_occurrence = $selected_occurrence;
		}

		// Permissions check!
		User::$me->isAllowedTo('calendar_post');

		// Are there any other linked events besides this one?
		foreach (Event::load(Topic::$topic_id, true) as $event) {
			if ($event->id === Utils::$context['event']->id) {
				continue;
			}

			if (($occurrence = $event->getUpcomingOccurrence()) === false) {
				$occurrence = $event->getLastOccurrence();
			}

			Utils::$context['linked_calendar_events'][] = $occurrence;
		}

		// We want a fairly compact version of the time, but as close as possible to the user's settings.
		$time_string = Time::getShortTimeFormat();

		// Editing an event?  (but NOT previewing!?)
		if (empty(Utils::$context['event']->new) && !isset($_REQUEST['subject'])) {
			// If the user doesn't have permission to edit the post in this topic, redirect them.
			if ((empty(Topic::$info->id_member_started) || Topic::$info->id_member_started != User::$me->id || !User::$me->allowedTo('modify_own')) && !User::$me->allowedTo('modify_any')) {
				$calendar_action = Calendar::load();
				$calendar_action->subaction = 'post';
				$calendar_action->execute();

				return;
			}
		} else {
			// Make sure the year and month are in the valid range.
			if (Utils::$context['event']->month < 1 || Utils::$context['event']->month > 12) {
				ErrorHandler::fatalLang('invalid_month', false);
			}

			if (Utils::$context['event']->year < Config::$modSettings['cal_minyear'] || Utils::$context['event']->year > Config::$modSettings['cal_maxyear']) {
				ErrorHandler::fatalLang('invalid_year', false);
			}

			Utils::$context['event']->categories = $this->board_list;
		}

		// An all day event? Set up some nice defaults in case the user wants to change that
		if (Utils::$context['event']->allday == true) {
			Utils::$context['event']->selected_occurrence->tz = User::$me->timezone;
			Utils::$context['event']->selected_occurrence->start->modify(Time::create('now')->format('%H:%M:%S'));
			Utils::$context['event']->selected_occurrence->end->modify(Time::create('now + 1 hour')->format('%H:%M:%S'));
		}

		// Need this so the user can select a timezone for the event.
		Utils::$context['all_timezones'] = TimeZone::list(Utils::$context['event']->id > 0 ? Utils::$context['event']->datetime : null);
		Theme::loadTemplate('TimeZoneSelect');

		// If the event's timezone is not in SMF's standard list of time zones, try to fix it.
		Utils::$context['event']->selected_occurrence->fixTimezone();

		Theme::loadTemplate('EventEditor');
		Theme::addJavaScriptVar('monthly_byday_items', (string) (\count(Utils::$context['event']->byday_items) - 1));
		Theme::loadJavaScriptFile('event.js', ['defer' => true], 'smf_event');

		Utils::$context['event']->board = !empty(Utils::$context['event']->board) ? Utils::$context['event']->board : (Board::$info->id ?? (int) Config::$modSettings['cal_defaultboard']);
		Utils::$context['event']->topic = !empty(Utils::$context['event']->topic) ? Utils::$context['event']->topic : -1;
	}

	/**
	 * Checks whether any new replies have been posted while the user was typing and warns them if so
	 */
	protected function checkForNewReplies(): void
	{
		// Only check if the user is trying to submit a new reply to a topic.
		if (!empty($_REQUEST['msg']) || empty(Topic::$info->id)) {
			return;
		}

		// Only check if the user wants to be warned about new replies.
		if (!empty(Theme::$current->options['no_new_reply_warning'])) {
			return;
		}

		// Is the last post when they started writing still the last post now?
		if (!isset($_REQUEST['last_msg']) || Topic::$info->id_last_msg <= $_REQUEST['last_msg']) {
			return;
		}

		// Figure out how many new replies were made while the user was writing.
		$request = Db::$db->query(
			'SELECT COUNT(*)
			FROM {db_prefix}messages
			WHERE id_topic = {int:current_topic}
				AND id_msg > {int:last_msg}' . (!Config::$modSettings['postmod_active'] || $this->can_approve ? '' : '
				AND approved = {int:approved}') . '
			LIMIT 1',
			[
				'current_topic' => Topic::$info->id,
				'last_msg' => (int) $_REQUEST['last_msg'],
				'approved' => 1,
			],
		);
		list(Utils::$context['new_replies']) = Db::$db->fetch_row($request);
		Db::$db->free_result($request);

		if (!empty(Utils::$context['new_replies'])) {
			$this->errors[] = ['new_replies' . (isset($_GET['last_msg']) ? '_reading' : ''), Utils::$context['new_replies']];

			Config::$modSettings['topicSummaryPosts'] = Utils::$context['new_replies'] > Config::$modSettings['topicSummaryPosts'] ? max(Config::$modSettings['topicSummaryPosts'], 5) : Config::$modSettings['topicSummaryPosts'];
		}
	}

	/**
	 * Handles setting the response prefix
	 */
	protected function setResponsePrefix(): void
	{
		self::loadResponsePrefix();
	}

	/**
	 * Loads the default forum language's response prefix.
	 */
	private static function loadResponsePrefix(): void
	{
		if (!isset(Utils::$context['response_prefix'])) {
			if (Config::$language === User::$me->language) {
				Utils::$context['response_prefix'] = Lang::getTxt('response_prefix', file: 'General');
			} elseif (!(Utils::$context['response_prefix'] = CacheApi::get('response_prefix', 600))) {
				Utils::$context['response_prefix'] = Lang::getTxt('response_prefix', file: 'General', lang: Config::$language);
				CacheApi::put('response_prefix', Utils::$context['response_prefix'], 600);
			}
		}
	}

	/**
	 * Whether the current post must use the topic's default reply subject.
	 */
	protected function usesDefaultReplySubject(): bool
	{
		return empty(Config::$modSettings['subject_toggle'])
			&& !empty(Topic::$info->id)
			&& ($this->intent === self::INTENT_NEW_REPLY
				|| ($this->intent === self::INTENT_EDIT_POST && (int) ($_REQUEST['msg'] ?? 0) !== (int) Topic::$info->id_first_msg));
	}

	/**
	 * Handles previewing a post
	 */
	protected function showPreview(): void
	{
		if (isset($_REQUEST['quickReply'])) {
			$_REQUEST['message'] = $_REQUEST['quickReply'];
		}

		// Validate inputs.
		if (empty(Utils::$context['post_error'])) {
			// This means they didn't click Post and get an error.
			$really_previewing = true;
		} else {
			if (!isset($_REQUEST['subject'])) {
				$_REQUEST['subject'] = '';
			}

			if (!isset($_REQUEST['message'])) {
				$_REQUEST['message'] = '';
			}

			if (!isset($_REQUEST['icon'])) {
				$_REQUEST['icon'] = 'xx';
			}

			// They are previewing if they asked to preview (i.e. came from quick reply).
			$really_previewing = !empty($_POST['preview']);
		}

		// In order to keep the approval status flowing through, we have to pass it through the form...
		$this->becomes_approved = empty($_REQUEST['not_approved']);
		Utils::$context['show_approval'] = isset($_REQUEST['approve']) ? ($_REQUEST['approve'] ? 2 : 1) : ($this->can_approve ? 2 : 0);
		Utils::$context['can_announce'] &= $this->becomes_approved;

		// Set up the inputs for the form.
		$this->form_subject = $this->usesDefaultReplySubject()
			? self::getDefaultReplySubject(Topic::$info->subject)
			: strtr(Utils::htmlspecialchars($_REQUEST['subject']), ["\r" => '', "\n" => '', "\t" => '']);
		$this->form_message = Utils::htmlspecialchars($_REQUEST['message'], ENT_QUOTES);

		// Make sure the subject isn't too long - taking into account special characters.
		if (Utils::entityStrlen($this->form_subject) > 100) {
			$this->form_subject = Utils::entitySubstr($this->form_subject, 0, 100);
		}

		if (isset($_REQUEST['poll'])) {
			Utils::$context['question'] = isset($_REQUEST['question']) ? Utils::htmlspecialchars(trim($_REQUEST['question'])) : '';

			Utils::$context['choices'] = [];
			$choice_id = 0;

			$_POST['options'] = empty($_POST['options']) ? [] : Utils::htmlspecialcharsRecursive($_POST['options'], ENT_QUOTES);

			foreach ($_POST['options'] as $option) {
				if (trim($option) == '') {
					continue;
				}

				Utils::$context['choices'][] = [
					'id' => $choice_id++,
					'number' => $choice_id,
					'label' => $option,
					'is_last' => false,
				];
			}

			// One empty option for those with js disabled...I know are few... :P
			Utils::$context['choices'][] = [
				'id' => $choice_id++,
				'number' => $choice_id,
				'label' => '',
				'is_last' => false,
			];

			if (\count(Utils::$context['choices']) < 2) {
				Utils::$context['choices'][] = [
					'id' => $choice_id++,
					'number' => $choice_id,
					'label' => '',
					'is_last' => false,
				];
			}
			Utils::$context['last_choice_id'] = $choice_id;
			Utils::$context['choices'][\count(Utils::$context['choices']) - 1]['is_last'] = true;
		}

		// Are you... a guest?
		if (User::$me->is_guest) {
			$_REQUEST['guestname'] = !isset($_REQUEST['guestname']) ? '' : trim($_REQUEST['guestname']);
			$_REQUEST['email'] = !isset($_REQUEST['email']) ? '' : trim($_REQUEST['email']);

			$_REQUEST['guestname'] = Utils::htmlspecialchars($_REQUEST['guestname']);
			Utils::$context['name'] = $_REQUEST['guestname'];
			$_REQUEST['email'] = Utils::htmlspecialchars($_REQUEST['email']);
			Utils::$context['email'] = $_REQUEST['email'];

			User::$me->name = $_REQUEST['guestname'];
		}

		// Only show the preview stuff if they hit Preview.
		if (($really_previewing == true || isset($_REQUEST['xml'])) && !isset($_REQUEST['save_draft'])) {
			// Set up the preview message and subject and censor them...
			Utils::$context['preview_message'] = Parser::sanitize($this->form_message);
			$this->form_message = Parser::sanitize($this->form_message, true);

			// Do all bulletin board code tags, with or without smileys.
			Utils::$context['preview_message'] = Parser::transform(
				string: Utils::$context['preview_message'],
				input_types: Parser::INPUT_BBC | Parser::INPUT_MARKDOWN | (!isset($_REQUEST['ns']) ? Parser::INPUT_SMILEYS : 0),
			);

			Lang::censorText(Utils::$context['preview_message']);

			if ($this->form_subject != '') {
				Utils::$context['preview_subject'] = $this->form_subject;

				Lang::censorText(Utils::$context['preview_subject']);
			} else {
				Utils::$context['preview_subject'] = '<em>' . Lang::getTxt('no_subject', file: 'General') . '</em>';
			}

			IntegrationHook::call('integrate_preview_post', [&$this->form_message, &$this->form_subject]);

			// Protect any CDATA blocks.
			if (isset($_REQUEST['xml'])) {
				Utils::$context['preview_message'] = strtr(Utils::$context['preview_message'], [']]>' => ']]]]><![CDATA[>']);
			}
		}

		// Set up the checkboxes.
		Utils::$context['notify'] = !empty($_REQUEST['notify']);
		Utils::$context['use_smileys'] = !isset($_REQUEST['ns']);

		Utils::$context['icon'] = isset($_REQUEST['icon']) ? preg_replace('~[./\\\\*\':"<>]~', '', $_REQUEST['icon']) : 'xx';

		// Set the destination action for submission.
		Utils::$context['destination'] = 'post2;start=' . $_REQUEST['start'] . (isset($_REQUEST['msg']) ? ';msg=' . $_REQUEST['msg'] . ';' . Utils::$context['session_var'] . '=' . Utils::$context['session_id'] : '') . (isset($_REQUEST['poll']) ? ';poll' : '');

		Utils::$context['submit_label'] = Lang::getTxt(isset($_REQUEST['msg']) ? 'save' : 'post', file: 'General');

		// Previewing an edit?
		if (isset($_REQUEST['msg']) && !empty(Topic::$info->id)) {
			// Get the existing message. Previewing.
			$request = Db::$db->query(
				'SELECT
					m.id_member, m.modified_time, m.smileys_enabled, m.body,
					m.poster_name, m.poster_email, m.subject, m.icon, m.approved,
					t.id_member_started AS id_member_poster,
					m.poster_time, log.id_action, t.id_first_msg
				FROM {db_prefix}messages AS m
					INNER JOIN {db_prefix}topics AS t ON (t.id_topic = {int:current_topic})
					LEFT JOIN {db_prefix}log_actions AS log ON (m.id_topic = log.id_topic AND log.action = {string:announce_action})
				WHERE m.id_msg = {int:id_msg}
					AND m.id_topic = {int:current_topic}',
				[
					'current_topic' => Topic::$info->id,
					'id_msg' => $_REQUEST['msg'],
					'announce_action' => 'announce_topic',
				],
			);

			// The message they were trying to edit was most likely deleted.
			// @todo Change this error message?
			if (Db::$db->num_rows($request) == 0) {
				ErrorHandler::fatalLang('no_board', false);
			}
			$row = Db::$db->fetch_assoc($request);
			Db::$db->free_result($request);

			if ($row['id_member'] == User::$me->id && !User::$me->allowedTo('modify_any')) {
				// Give an extra five minutes over the disable time threshold, so they can type - assuming the post is public.
				if ($row['approved'] && !empty(Config::$modSettings['edit_disable_time']) && $row['poster_time'] + (Config::$modSettings['edit_disable_time'] + 5) * 60 < time()) {
					ErrorHandler::fatalLang('modify_post_time_passed', false);
				} elseif ($row['id_member_poster'] == User::$me->id && !User::$me->allowedTo('modify_own')) {
					User::$me->isAllowedTo('modify_replies');
				} else {
					User::$me->isAllowedTo('modify_own');
				}
			} elseif ($row['id_member_poster'] == User::$me->id && !User::$me->allowedTo('modify_any')) {
				User::$me->isAllowedTo('modify_replies');
			} else {
				User::$me->isAllowedTo('modify_any');
			}

			if (Utils::$context['can_announce'] && !empty($row['id_action']) && $row['id_first_msg'] == $_REQUEST['msg']) {
				Utils::$context['post_error']['already_announced'] = Lang::getTxt('error_topic_already_announced', file: 'Post');
			}

			if (!empty(Config::$modSettings['attachmentEnable'])) {
				Utils::$context['current_attachments'] = Attachment::loadByMsg($_REQUEST['msg'], Attachment::APPROVED_ANY);
				Utils::$context['unchecked_attachments'] = array_map(fn($row) => (isset($_POST['attach_del']) && \is_array($_POST['attach_del']) && !\in_array($row['id_attach'], $_POST['attach_del'])), Utils::$context['current_attachments']);
			}

			// Allow moderators to change names....
			if (User::$me->allowedTo('moderate_forum') && !empty(Topic::$info->id)) {
				$request = Db::$db->query(
					'SELECT id_member, poster_name, poster_email
					FROM {db_prefix}messages
					WHERE id_msg = {int:id_msg}
						AND id_topic = {int:current_topic}
					LIMIT 1',
					[
						'current_topic' => Topic::$info->id,
						'id_msg' => (int) $_REQUEST['msg'],
					],
				);
				$row = Db::$db->fetch_assoc($request);
				Db::$db->free_result($request);

				if (empty($row['id_member'])) {
					Utils::$context['name'] = Utils::htmlspecialchars($row['poster_name']);
					Utils::$context['email'] = Utils::htmlspecialchars($row['poster_email']);
				}
			}
		}

		// No check is needed, since nothing is really posted.
		Security::checkSubmitOnce('free');
	}

	/**
	 * Shows the form for editing a post
	 */
	protected function showEdit(): void
	{
		Utils::$context['editing'] = true;

		$_REQUEST['msg'] = (int) $_REQUEST['msg'];

		// Get the existing message. Editing.
		$request = Db::$db->query(
			'SELECT
				m.id_member, m.modified_time, m.modified_name, m.modified_reason, m.smileys_enabled, m.body,
				m.poster_name, m.poster_email, m.subject, m.icon, m.approved,
				t.id_member_started AS id_member_poster,
				m.poster_time, log.id_action, t.id_first_msg
			FROM {db_prefix}messages AS m
				INNER JOIN {db_prefix}topics AS t ON (t.id_topic = {int:current_topic})
				LEFT JOIN {db_prefix}log_actions AS log ON (m.id_topic = log.id_topic AND log.action = {string:announce_action})
			WHERE m.id_msg = {int:id_msg}
				AND m.id_topic = {int:current_topic}',
			[
				'current_topic' => Topic::$info->id,
				'id_msg' => $_REQUEST['msg'],
				'announce_action' => 'announce_topic',
			],
		);

		// The message they were trying to edit was most likely deleted.
		if (Db::$db->num_rows($request) == 0) {
			ErrorHandler::fatalLang('no_message', false);
		}
		$row = Db::$db->fetch_assoc($request);
		Db::$db->free_result($request);

		if ($row['id_member'] == User::$me->id && !User::$me->allowedTo('modify_any')) {
			// Give an extra five minutes over the disable time threshold, so they can type - assuming the post is public.
			if ($row['approved'] && !empty(Config::$modSettings['edit_disable_time']) && $row['poster_time'] + (Config::$modSettings['edit_disable_time'] + 5) * 60 < time()) {
				ErrorHandler::fatalLang('modify_post_time_passed', false);
			} elseif ($row['id_member_poster'] == User::$me->id && !User::$me->allowedTo('modify_own')) {
				User::$me->isAllowedTo('modify_replies');
			} else {
				User::$me->isAllowedTo('modify_own');
			}
		} elseif ($row['id_member_poster'] == User::$me->id && !User::$me->allowedTo('modify_any')) {
			User::$me->isAllowedTo('modify_replies');
		} else {
			User::$me->isAllowedTo('modify_any');
		}

		if (Utils::$context['can_announce'] && !empty($row['id_action']) && $row['id_first_msg'] == $_REQUEST['msg']) {
			Utils::$context['post_error']['already_announced'] = Lang::getTxt('error_topic_already_announced', file: 'Post');
		}

		// When was it last modified?
		if (!empty($row['modified_time'])) {
			Utils::$context['last_modified'] = Time::create('@' . $row['modified_time'])->format();
			Utils::$context['last_modified_reason'] = Lang::censorText($row['modified_reason']);
			Utils::$context['last_modified_reason_raw'] = $row['modified_reason'];
			Utils::$context['last_modified_name'] = $row['modified_name'];
			// The reason is optional, so it needs brackets of its own here.
			// Concatenation binds tighter than the ternary, so without them the
			// whole thing is the condition and the note is always empty.
			Utils::$context['last_modified_text'] = Lang::getTxt('last_edit_by', ['time' => Utils::$context['last_modified'], 'member' => $row['modified_name']], file: 'General') . (empty($row['modified_reason']) ? '' : ' ' . Lang::getTxt('last_edit_reason', ['reason' => $row['modified_reason']], file: 'General'));
		}

		// Get the stuff ready for the form.
		$this->form_subject = $row['subject'];
		$this->form_message = Parser::getEditableString($row['body']);
		Lang::censorText($this->form_message);
		Lang::censorText($this->form_subject);

		// Check the boxes that should be checked.
		Utils::$context['use_smileys'] = !empty($row['smileys_enabled']);
		Utils::$context['icon'] = $row['icon'];

		// Leave the approval checkbox unchecked by default for unapproved messages.
		if (!$row['approved'] && !empty(Utils::$context['show_approval'])) {
			Utils::$context['show_approval'] = 1;
		}

		// Load up 'em attachments!
		if (!empty(Config::$modSettings['attachmentEnable'])) {
			Utils::$context['current_attachments'] = Attachment::loadByMsg($_REQUEST['msg'], Attachment::APPROVED_ANY);
		}

		// Allow moderators to change names....
		if (User::$me->allowedTo('moderate_forum') && empty($row['id_member'])) {
			Utils::$context['name'] = Utils::htmlspecialchars($row['poster_name']);
			Utils::$context['email'] = Utils::htmlspecialchars($row['poster_email']);
		}

		// Set the destination.
		Utils::$context['destination'] = 'post2;start=' . $_REQUEST['start'] . ';msg=' . $_REQUEST['msg'] . ';' . Utils::$context['session_var'] . '=' . Utils::$context['session_id'] . (isset($_REQUEST['poll']) ? ';poll' : '');

		Utils::$context['submit_label'] = Lang::getTxt('save', file: 'General');
	}

	/**
	 * Shows the form for creating a new post
	 */
	protected function showNew(): void
	{
		// By default....
		Utils::$context['use_smileys'] = true;
		Utils::$context['icon'] = 'xx';

		if (User::$me->is_guest) {
			Utils::$context['name'] = $_SESSION['guest_name'] ?? '';
			Utils::$context['email'] = $_SESSION['guest_email'] ?? '';
		}
		Utils::$context['destination'] = 'post2;start=' . $_REQUEST['start'] . (isset($_REQUEST['poll']) ? ';poll' : '');

		Utils::$context['submit_label'] = Lang::getTxt('post', file: 'General');

		// Posting a quoted reply?
		if (!empty(Topic::$info->id) && !empty($_REQUEST['quote'])) {
			// Make sure they _can_ quote this post, and if so get it.
			$request = Db::$db->query(
				'SELECT m.subject, COALESCE(mem.real_name, m.poster_name) AS poster_name, m.poster_time, m.body
				FROM {db_prefix}messages AS m
					LEFT JOIN {db_prefix}members AS mem ON (mem.id_member = m.id_member)' . (!Config::$modSettings['postmod_active'] || $this->can_approve ? '' : '
					INNER JOIN {db_prefix}topics AS t ON (t.id_topic = m.id_topic)') . '
				WHERE {query_see_message_board}
					AND m.id_msg = {int:id_msg}' . (!Config::$modSettings['postmod_active'] || $this->can_approve ? '' : '
					AND m.approved = {int:is_approved}
					AND t.approved = {int:is_approved}') . '
				LIMIT 1',
				[
					'id_msg' => (int) $_REQUEST['quote'],
					'is_approved' => 1,
				],
			);

			if (Db::$db->num_rows($request) == 0) {
				ErrorHandler::fatalLang('quoted_post_deleted', false);
			}
			list($this->form_subject, $mname, $mdate, $this->form_message) = Db::$db->fetch_row($request);
			Db::$db->free_result($request);

			// Add 'Re: ' to the front of the quoted subject.
			if (trim(Utils::$context['response_prefix']) != '' && Utils::entityStrpos($this->form_subject, trim(Utils::$context['response_prefix'])) !== 0) {
				$this->form_subject = Utils::$context['response_prefix'] . $this->form_subject;
			}

			// Censor the message and subject.
			Lang::censorText($this->form_message);
			Lang::censorText($this->form_subject);

			// But if it's in HTML world, turn them into htmlspecialchar's so they can be edited!
			if (str_contains($this->form_message, '[html]')) {
				$parts = preg_split('~(\[/code\]|\[code(?:=[^\]]+)?\])~i', $this->form_message, -1, PREG_SPLIT_DELIM_CAPTURE);

				for ($i = 0, $n = \count($parts); $i < $n; $i++) {
					// It goes 0 = outside, 1 = begin tag, 2 = inside, 3 = close tag, repeat.
					if ($i % 4 == 0) {
						$parts[$i] = preg_replace_callback(
							'~\[html\](.+?)\[/html\]~is',
							function ($m) {
								return '[html]' . preg_replace('~<br\s?/?' . '>~i', '&lt;br /&gt;<br>', "{$m[1]}") . '[/html]';
							},
							$parts[$i],
						);
					}
				}

				$this->form_message = implode('', $parts);
			}

			$this->form_message = preg_replace('~<br ?/?' . '>~i', "\n", $this->form_message);

			// Remove any nested quotes, if necessary.
			if (!empty(Config::$modSettings['removeNestedQuotes'])) {
				$this->form_message = preg_replace(['~\n?\[quote.*?\].+?\[/quote\]\n?~is', '~^\n~', '~\[/quote\]~'], '', $this->form_message);
			}

			// Add a quote string on the front and end.
			$this->form_message = '[quote author=' . $mname . ' link=msg=' . (int) $_REQUEST['quote'] . ' date=' . $mdate . ']' . "\n" . rtrim($this->form_message) . "\n" . '[/quote]';
		}
		// Posting a reply without a quote?
		elseif (!empty(Topic::$info->id) && empty($_REQUEST['quote'])) {
			// Get the first message's subject.
			$this->form_subject = Topic::$info->subject;

			// Add 'Re: ' to the front of the subject.
			if (trim(Utils::$context['response_prefix']) != '' && $this->form_subject != '' && Utils::entityStrpos($this->form_subject, trim(Utils::$context['response_prefix'])) !== 0) {
				$this->form_subject = Utils::$context['response_prefix'] . $this->form_subject;
			}

			// Censor the subject.
			Lang::censorText($this->form_subject);

			$this->form_message = '';
		} else {
			$this->form_subject = $_GET['subject'] ?? '';
			$this->form_message = '';
		}
	}

	/**
	 * Handles showing attachments and setting up information for the attachments interface
	 */
	protected function showAttachments(): void
	{
		// Clear out prior attachment activity when starting afresh
		if (empty($_REQUEST['message']) && empty($_REQUEST['preview']) && !empty($_SESSION['already_attached'])) {
			foreach ($_SESSION['already_attached'] as $attachID => $attachment) {
				Attachment::remove(['id_attach' => $attachID]);
			}

			unset($_SESSION['already_attached']);
		}

		Utils::$context['can_post_attachment'] = !empty(Config::$modSettings['attachmentEnable']) && Config::$modSettings['attachmentEnable'] == 1 && (User::$me->allowedTo('post_attachment', $this->boards, true) || (Config::$modSettings['postmod_active'] && User::$me->allowedTo('post_unapproved_attachments', $this->boards, true)));

		if (Utils::$context['can_post_attachment']) {
			// If there are attachments, calculate the total size and how many.
			Utils::$context['attachments']['total_size'] = 0;
			Utils::$context['attachments']['quantity'] = 0;

			// If this isn't a new post, check the current attachments.
			if (isset($_REQUEST['msg'])) {
				Utils::$context['attachments']['quantity'] = \count(Utils::$context['current_attachments']);

				foreach (Utils::$context['current_attachments'] as $attachment) {
					Utils::$context['attachments']['total_size'] += $attachment['size'];
				}
			}

			// A bit of house keeping first.
			if (!empty($_SESSION['temp_attachments']) && \count($_SESSION['temp_attachments']) == 1) {
				unset($_SESSION['temp_attachments']);
			}

			if (!empty($_SESSION['temp_attachments'])) {
				// Is this a request to delete them?
				if (isset($_GET['delete_temp'])) {
					foreach ($_SESSION['temp_attachments'] as $attachID => $attachment) {
						if (str_contains($attachID, 'post_tmp_' . User::$me->id)) {
							if (file_exists($attachment['tmp_name'])) {
								unlink($attachment['tmp_name']);
							}
						}
					}

					$this->errors[] = 'temp_attachments_gone';
					$_SESSION['temp_attachments'] = [];
				}
				// Hmm, coming in fresh and there are files in session.
				elseif ($this->subaction != 'submit' || !empty($_POST['from_qr'])) {
					// Let's be nice and see if they belong here first.
					if ((empty($_REQUEST['msg']) && empty($_SESSION['temp_attachments']['post']['msg']) && $_SESSION['temp_attachments']['post']['board'] == (!empty(Board::$info->id) ? Board::$info->id : 0)) || (!empty($_REQUEST['msg']) && $_SESSION['temp_attachments']['post']['msg'] == $_REQUEST['msg'])) {
						// See if any files still exist before showing the warning message and the files attached.
						foreach ($_SESSION['temp_attachments'] as $attachID => $attachment) {
							if (!str_contains($attachID, 'post_tmp_' . User::$me->id)) {
								continue;
							}

							if (file_exists($attachment['tmp_name'])) {
								$this->errors[] = 'temp_attachments_new';
								Utils::$context['files_in_session_warning'] = Lang::getTxt('attached_files_in_session', file: 'Post');
								unset($_SESSION['temp_attachments']['post']['files']);
								break;
							}
						}
					} else {
						// Since, they don't belong here. Let's inform the user that they exist..
						if (!empty(Topic::$info->id)) {
							$delete_url = Config::$scripturl . '?action=post' . (!empty($_REQUEST['msg']) ? (';msg=' . $_REQUEST['msg']) : '') . (!empty($_REQUEST['last_msg']) ? (';last_msg=' . $_REQUEST['last_msg']) : '') . ';topic=' . Topic::$info->id . ';delete_temp';
						} else {
							$delete_url = Config::$scripturl . '?action=post' . (!empty(Board::$info->id) ? ';board=' . Board::$info->id : '') . ';delete_temp';
						}

						// Compile a list of the files to show the user.
						$file_list = [];

						foreach ($_SESSION['temp_attachments'] as $attachID => $attachment) {
							if (str_contains($attachID, 'post_tmp_' . User::$me->id)) {
								$file_list[] = $attachment['name'];
							}
						}

						$_SESSION['temp_attachments']['post']['files'] = $file_list;
						$file_list = '<div class="attachments">' . implode('<br>', $file_list) . '</div>';

						if (!empty($_SESSION['temp_attachments']['post']['msg'])) {
							// We have a message id, so we can link back to the old topic they were trying to edit..
							$goback_url = Config::$scripturl . '?action=post' . (!empty($_SESSION['temp_attachments']['post']['msg']) ? (';msg=' . $_SESSION['temp_attachments']['post']['msg']) : '') . (!empty($_SESSION['temp_attachments']['post']['last_msg']) ? (';last_msg=' . $_SESSION['temp_attachments']['post']['last_msg']) : '') . ';topic=' . $_SESSION['temp_attachments']['post']['topic'] . ';additionalOptions';

							$this->errors[] = ['temp_attachments_found', ['delete_url' => $delete_url, 'goback_url' => $goback_url, 'file_list' => $file_list]];

							Utils::$context['ignore_temp_attachments'] = true;
						} else {
							$this->errors[] = ['temp_attachments_lost', ['delete_url' => $delete_url, 'file_list' => $file_list]];

							Utils::$context['ignore_temp_attachments'] = true;
						}
					}
				}

				if (!empty(Utils::$context['we_are_history'])) {
					$this->errors[] = Utils::$context['we_are_history'];
				}

				foreach ($_SESSION['temp_attachments'] as $attachID => $attachment) {
					if (isset(Utils::$context['ignore_temp_attachments']) || isset($_SESSION['temp_attachments']['post']['files'])) {
						break;
					}

					if ($attachID != 'initial_error' && !str_contains($attachID, 'post_tmp_' . User::$me->id)) {
						continue;
					}

					if ($attachID == 'initial_error') {
						Lang::setTxt(
							'error_attach_initial_error',
							Lang::getTxt('attach_no_upload', file: 'Post') . '<div style="padding: 0 1em;">' . (\is_array($attachment) ? Lang::getTxt($attachment[0], (array) $attachment[1], file: 'Post') : Lang::getTxt($attachment, file: 'Post')) . '</div>',
						);

						$this->errors[] = 'attach_initial_error';

						unset($_SESSION['temp_attachments']);

						break;
					}

					// Show any errors which might have occurred.
					if (!empty($attachment['errors'])) {
						Lang::$txt['error_attach_errors'] = empty(Lang::$txt['error_attach_errors']) ? '<br>' : '';

						Lang::$txt['error_attach_errors'] .= Lang::getTxt('attach_warning', $attachment, file: 'Post') . '<div style="padding: 0 1em;">';

						foreach ($attachment['errors'] as $error) {
							Lang::$txt['error_attach_errors'] .= (\is_array($error) ? Lang::getTxt($error[0], (array) $error[1], file: 'Post') : Lang::getTxt($error, file: 'Post')) . '<br >';
						}

						Lang::$txt['error_attach_errors'] .= '</div>';

						$this->errors[] = 'attach_errors';

						// Take out the trash.
						unset($_SESSION['temp_attachments'][$attachID]);

						if (file_exists($attachment['tmp_name'])) {
							unlink($attachment['tmp_name']);
						}

						continue;
					}

					// More house keeping.
					if (!file_exists($attachment['tmp_name'])) {
						unset($_SESSION['temp_attachments'][$attachID]);

						continue;
					}

					Utils::$context['attachments']['quantity']++;
					Utils::$context['attachments']['total_size'] += $attachment['size'];

					if (!isset(Utils::$context['files_in_session_warning'])) {
						Utils::$context['files_in_session_warning'] = Lang::getTxt('attached_files_in_session', file: 'Post');
					}

					Utils::$context['current_attachments'][$attachID] = [
						'name' => $attachment['name'],
						'size' => $attachment['size'],
						'attachID' => $attachID,
						'href' => Config::$scripturl . '?action=dlattach;attach=' . $attachID,
						'approved' => 1,
						'mime_type' => '',
						'thumb' => 0,
					];
				}
			}
		}

		// Allow user to see previews for all of this post's attachments, even if the post hasn't been submitted yet.
		if (!isset($_SESSION['attachments_can_preview'])) {
			$_SESSION['attachments_can_preview'] = [];
		}

		if (!empty($_SESSION['already_attached'])) {
			$_SESSION['attachments_can_preview'] += array_fill_keys(array_keys($_SESSION['already_attached']), true);
		}

		foreach (Utils::$context['current_attachments'] as $attachID => $attachment) {
			$_SESSION['attachments_can_preview'][$attachID] = true;

			if (!empty($attachment['thumb'])) {
				$_SESSION['attachments_can_preview'][$attachment['thumb']] = true;
			}
		}

		// Previously uploaded attachments have 2 flavors:
		// - Existing post - at this point, now in Utils::$context['current_attachments']
		// - Just added, current session only - at this point, now in $_SESSION['already_attached']
		// We need to make sure *all* of these are in Utils::$context['current_attachments'], otherwise they won't show in dropzone during edits.
		if (!empty($_SESSION['already_attached'])) {
			Utils::$context['current_attachments'] = Attachment::load($_SESSION['already_attached'], Attachment::APPROVED_ANY, Attachment::TYPE_STANDARD);
			Utils::$context['unchecked_attachments'] = array_map(fn($row) => (isset($_POST['attach_del']) && \is_array($_POST['attach_del']) && !\in_array($row['id_attach'], $_POST['attach_del'])), Utils::$context['current_attachments']);
		}

		// If the user can post attachments prepare the warning labels.
		if (Utils::$context['can_post_attachment']) {
			// If they've unchecked an attachment, they may still want to attach that many more files, but don't allow more than num_allowed_attachments.
			Utils::$context['num_allowed_attachments'] = empty(Config::$modSettings['attachmentNumPerPostLimit']) ? PHP_INT_MAX : Config::$modSettings['attachmentNumPerPostLimit'];

			Utils::$context['can_post_attachment_unapproved'] = User::$me->allowedTo('post_attachment');

			Utils::$context['attachment_restrictions'] = [];

			Utils::$context['allowed_extensions'] = !empty(Config::$modSettings['attachmentCheckExtensions']) ? (strtr(strtolower(Config::$modSettings['attachmentExtensions']), [',' => ', '])) : '';

			$attachmentRestrictionTypes = ['attachmentNumPerPostLimit', 'attachmentPostLimit', 'attachmentSizeLimit'];

			foreach ($attachmentRestrictionTypes as $type) {
				if (!empty(Config::$modSettings[$type])) {
					Config::$modSettings[$type] = (int) Config::$modSettings[$type];

					Utils::$context['attachment_restrictions'][$type] = Lang::getTxt(
						'attach_restrict_' . $type,
						[
							'size_with_unit' => Lang::getTxt(
								Config::$modSettings[$type] >= 1024 ? 'size_megabyte' : 'size_kiobyte',
								[
									round(
										Config::$modSettings[$type] >= 1024 ? Config::$modSettings[$type] / 1024 : Config::$modSettings[$type],
										2,
									),
								],
								file: 'General',
							),
						],
						file: 'Post',
					);

					// Show the max number of attachments if not 0.
					if ($type == 'attachmentNumPerPostLimit') {
						Utils::$context['attachment_restrictions'][$type] .= ' (' . Lang::getTxt('attach_remaining', [max(Config::$modSettings['attachmentNumPerPostLimit'] - Utils::$context['attachments']['quantity'], 0)], file: 'Post') . ')';
					} elseif ($type == 'attachmentPostLimit' && Utils::$context['attachments']['total_size'] > 0) {
						Utils::$context['attachment_restrictions'][$type] .= '<span class="attach_available"> (' . Lang::getTxt('attach_available', [round(max(Config::$modSettings['attachmentPostLimit'] - (Utils::$context['attachments']['total_size'] / 1024), 0), 2)], file: 'Post') . ')</span>';
					}
				}
			}
		}

		Theme::addInlineJavaScript('
		var current_attachments = [];');

		if (!empty(Utils::$context['current_attachments'])) {
			// Mock files to show already attached files.
			foreach (Utils::$context['current_attachments'] as $key => $mock) {
				Theme::addInlineJavaScript('
		current_attachments.push({
			name: ' . Utils::escapeJavaScript($mock['name']) . ',
			size: ' . $mock['size'] . ',
			attachID: ' . $mock['attachID'] . ',
			approved: ' . $mock['approved'] . ',
			unchecked: ' . (isset(Utils::$context['unchecked_attachments'][$attachment['attachID']]) ? 'true' : 'false') . ',
			type: ' . Utils::escapeJavaScript(!empty($mock['mime_type']) ? $mock['mime_type'] : '') . ',
			thumbID: ' . (!empty($mock['thumb']) ? $mock['thumb'] : 0) . '
		});');
			}
		}

		// File Upload.
		if (Utils::$context['can_post_attachment']) {
			$acceptedFiles = empty(Utils::$context['allowed_extensions']) ? '' : implode(',', array_map(
				function ($val) {
					return !empty($val) ? ('.' . Utils::htmlTrim($val)) : '';
				},
				explode(',', Utils::$context['allowed_extensions']),
			));

			Theme::loadJavaScriptFile('dropzone.min.js', ['defer' => true], 'smf_dropzone');
			Theme::loadJavaScriptFile('smf_fileUpload.js', ['defer' => true, 'minimize' => true], 'smf_fileUpload');
			Theme::addInlineJavaScript('
		$(function() {
			smf_fileUpload({
				dictDefaultMessage : ' . Utils::escapeJavaScript(Lang::getTxt('attach_drop_zone', file: 'Post')) . ',
				dictFallbackMessage : ' . Utils::escapeJavaScript(Lang::getTxt('attach_drop_zone_no', file: 'Post')) . ',
				dictCancelUpload : ' . Utils::escapeJavaScript(Lang::getTxt('modify_cancel', file: 'General')) . ',
				genericError: ' . Utils::escapeJavaScript(Lang::getTxt('attach_php_error', file: 'Post')) . ',
				text_attachDropzoneLabel: ' . Utils::escapeJavaScript(Lang::getTxt('attach_drop_zone', file: 'Post')) . ',
				text_attachLimitNag: ' . Utils::escapeJavaScript(Lang::getTxt('attach_limit_nag', file: 'Post')) . ',
				text_attachLeft: ' . Utils::escapeJavaScript(Lang::getTxt('attachments_left', file: 'Post')) . ',
				text_deleteAttach: ' . Utils::escapeJavaScript(Lang::getTxt('attached_file_delete', file: 'Post')) . ',
				text_attachDeleted: ' . Utils::escapeJavaScript(Lang::getTxt('attached_file_deleted', file: 'Post')) . ',
				text_insertBBC: ' . Utils::escapeJavaScript(Lang::getTxt('attached_insert_bbc', file: 'Post')) . ',
				text_attachUploaded: ' . Utils::escapeJavaScript(Lang::getTxt('attached_file_uploaded', file: 'Post')) . ',
				text_attach_unlimited: ' . Utils::escapeJavaScript(Lang::getTxt('attach_drop_unlimited', file: 'Post')) . ',
				text_totalMaxSize: ' . Utils::escapeJavaScript(Lang::getTxt('attach_max_total_file_size_current', file: 'Post')) . ',
				text_max_size_progress: ' . Utils::escapeJavaScript('{currentRemain} ' . (Config::$modSettings['attachmentPostLimit'] >= 1024 ? Lang::getTxt('megabyte', file: 'General') : Lang::getTxt('kilobyte', file: 'General')) . ' / {currentTotal} ' . (Config::$modSettings['attachmentPostLimit'] >= 1024 ? Lang::getTxt('megabyte', file: 'General') : Lang::getTxt('kilobyte', file: 'General'))) . ',
				dictMaxFilesExceeded: ' . Utils::escapeJavaScript(Lang::getTxt('more_attachments_error', file: 'Post')) . ',
				dictInvalidFileType: ' . Utils::escapeJavaScript(Lang::getTxt('cant_upload_type', Utils::$context, file: 'Post')) . ',
				dictFileTooBig: ' . Utils::escapeJavaScript(Lang::getTxt('file_too_big', [Lang::numberFormat(Config::$modSettings['attachmentSizeLimit'], 0)], file: 'Post')) . ',
				acceptedFiles: ' . Utils::escapeJavaScript($acceptedFiles) . ',
				thumbnailWidth: ' . (!empty(Config::$modSettings['attachmentThumbWidth']) ? Config::$modSettings['attachmentThumbWidth'] : 'null') . ',
				thumbnailHeight: ' . (!empty(Config::$modSettings['attachmentThumbHeight']) ? Config::$modSettings['attachmentThumbHeight'] : 'null') . ',
				limitMultiFileUploadSize:' . round(max(Config::$modSettings['attachmentPostLimit'] - (Utils::$context['attachments']['total_size'] / 1024), 0)) * 1024 . ',
				maxFileAmount: ' . (!empty(Utils::$context['num_allowed_attachments']) ? Utils::$context['num_allowed_attachments'] : 'null') . ',
				maxTotalSize: ' . (!empty(Config::$modSettings['attachmentPostLimit']) ? Config::$modSettings['attachmentPostLimit'] : '0') . ',
				maxFilesize: ' . (!empty(Config::$modSettings['attachmentSizeLimit']) ? Config::$modSettings['attachmentSizeLimit'] : '0') . ',
			});
		});', true);
		}

		Theme::loadCSSFile('attachments.css', ['minimize' => true, 'order_pos' => 450], 'smf_attachments');
	}

	/**
	 * Shows the verification control if necessary
	 */
	protected function showVerification(): void
	{
		Utils::$context['require_verification'] = !User::$me->is_mod && !User::$me->is_admin && !empty(Config::$modSettings['posts_require_captcha']) && (User::$me->posts < Config::$modSettings['posts_require_captcha'] || (User::$me->is_guest && Config::$modSettings['posts_require_captcha'] == -1));

		if (Utils::$context['require_verification']) {
			$verifier = new Verifier(['id' => 'post']);
		}

		// If they came from quick reply, and have to enter verification details, give them some notice.
		if (!empty($_REQUEST['from_qr']) && !empty(Utils::$context['require_verification'])) {
			$this->errors[] = 'need_qr_verification';
		}
	}

	/**
	 * Checks for any errors
	 */
	protected function checkForErrors(): void
	{
		IntegrationHook::call('integrate_post_errors', [&$this->errors, &$this->minor_errors, $this->form_message, $this->form_subject]);

		if (empty($this->errors)) {
			return;
		}

		Utils::$context['error_type'] = 'minor';

		foreach ($this->errors as $post_error) {
			if (\is_array($post_error)) {
				$post_error_id = $post_error[0];

				Utils::$context['post_error'][$post_error_id] = Lang::getTxt('error_' . $post_error_id, (array) $post_error[1], file: 'Errors+Post');

				// If it's not a minor error flag it as such.
				if (!\in_array($post_error_id, $this->minor_errors)) {
					Utils::$context['error_type'] = 'serious';
				}
			} else {
				Utils::$context['post_error'][$post_error] = Lang::getTxt('error_' . $post_error, file: 'Errors+Post');

				// If it's not a minor error flag it as such.
				if (!\in_array($post_error, $this->minor_errors)) {
					Utils::$context['error_type'] = 'serious';
				}
			}
		}
	}

	/**
	 * Sets the page title based on what the user is doing
	 */
	protected function setPageTitle(): void
	{
		if (isset($_REQUEST['poll'])) {
			Utils::$context['page_title'] = Lang::getTxt('new_poll', file: 'General');
		} elseif (Utils::$context['make_event']) {
			Utils::$context['page_title'] = Lang::getTxt(Utils::$context['event']->id == -1 ? 'calendar_post_event' : 'calendar_edit', file: 'Calendar');
		} elseif (isset($_REQUEST['msg'])) {
			Utils::$context['page_title'] = Lang::getTxt('modify_msg', file: 'General');
		} elseif (isset($_REQUEST['subject'], Utils::$context['preview_subject'])) {
			Utils::$context['page_title'] = Lang::getTxt('preview_subject', ['subject' => strip_tags(Utils::$context['preview_subject'])], file: 'General');
		} elseif (empty(Topic::$info->id)) {
			Utils::$context['page_title'] = Lang::getTxt('start_new_topic', file: 'General');
		} else {
			Utils::$context['page_title'] = Lang::getTxt('post_reply', file: 'Post');
		}
	}

	/**
	 * Sets up the linktree info for the template
	 */
	protected function setLinktree(): void
	{
		if (empty(Topic::$info->id)) {
			Utils::$context['linktree'][] = [
				'name' => '<em>' . Lang::getTxt('start_new_topic', file: 'General') . '</em>',
			];
		} else {
			Utils::$context['linktree'][] = [
				'url' => Config::$scripturl . '?topic=' . Topic::$info->id . '.' . $_REQUEST['start'],
				'name' => $this->form_subject,
				'extra_before' => '<span><strong class="nav">' . Utils::$context['page_title'] . ' (</strong></span>',
				'extra_after' => '<span><strong class="nav">)</strong></span>',
			];
		}
	}

	/**
	 * Handles loading drafts
	 */
	protected function loadDrafts(): void
	{
		// Are post drafts enabled?
		Utils::$context['drafts_type'] = 'post';
		Utils::$context['drafts_save'] = !empty(Config::$modSettings['drafts_post_enabled']) && User::$me->allowedTo('post_draft');
		Utils::$context['drafts_autosave'] = !empty(Utils::$context['drafts_save']) && !empty(Config::$modSettings['drafts_autosave_enabled']) && !empty(Theme::$current->options['drafts_autosave_enabled']);

		// Build a list of drafts that they can load in to the editor
		if (!empty(Utils::$context['drafts_save'])) {
			Draft::showInEditor(User::$me->id, Topic::$topic_id);

			// Has a specific draft has been selected?
			// Load its data if there is not a message already in the editor.
			if (isset($_REQUEST['id_draft']) && empty($_POST['subject']) && empty($_POST['message'])) {
				$draft = new Draft((int) $_REQUEST['id_draft'], true);
				$draft->prepare();
			}
		}
	}

	/**
	 * Load a new editor instance.
	 */
	protected function loadEditor(): void
	{
		$plugins = [];
		$options = [
			'autofocus' => $this->intent !== self::INTENT_NEW_TOPIC,
		];

		if (Utils::$context['drafts_autosave']) {
			$plugins[] = 'drafts';
			$plugins[] = 'messageDrafts';
			$options['draftOptions'] = [
				'sLastNote' => 'draft_lastautosave',
				'sLastID' => 'id_draft',
				'sQueryParams' => 'action=post2;board=' . (Board::$info->id ?? 0),
				'iFreq' => empty(Config::$modSettings['drafts_autosave_frequency']) ? 60000 : Config::$modSettings['drafts_autosave_frequency'] * 1000,
			];
		}

		if (!empty(Config::$modSettings['enable_mentions']) && User::$me->allowedTo('mention')) {
			$plugins[] = 'mentions';
		}

		new Editor([
			'id' => 'message',
			'value' => Utils::$context['message'],
			'labels' => [
				'post_button' => Utils::$context['submit_label'],
			],
			// We do XML preview here.
			'preview_type' => Editor::PREVIEW_XML,
			'required' => true,
			'plugins' => $plugins,
			'options' => $options,
		]);
	}

	/**
	 * Gets information about available message icons for the template
	 */
	protected function setMessageIcons(): void
	{
		// Message icons - customized icons are off?
		Utils::$context['icons'] = Editor::getMessageIcons(!empty(Board::$info->id) ? Board::$info->id : 0);

		if (!empty(Utils::$context['icons'])) {
			Utils::$context['icons'][\count(Utils::$context['icons']) - 1]['is_last'] = true;
		}

		// Are we starting a poll? if set the poll icon as selected if its available
		if (isset($_REQUEST['poll'])) {
			foreach (Utils::$context['icons'] as $icons) {
				if (isset($icons['value']) && $icons['value'] == 'poll') {
					// if found we are done
					Utils::$context['icon'] = 'poll';
					break;
				}
			}
		}

		Utils::$context['icon_url'] = '';

		for ($i = 0, $n = \count(Utils::$context['icons']); $i < $n; $i++) {
			Utils::$context['icons'][$i]['selected'] = Utils::$context['icon'] == Utils::$context['icons'][$i]['value'];

			if (Utils::$context['icons'][$i]['selected']) {
				Utils::$context['icon_url'] = Utils::$context['icons'][$i]['url'];
			}
		}

		if (empty(Utils::$context['icon_url'])) {
			Utils::$context['icon_url'] = Theme::$current->settings[file_exists(Theme::$current->settings['theme_dir'] . '/images/post/' . Utils::$context['icon'] . '.png') ? 'images_url' : 'default_images_url'] . '/post/' . Utils::$context['icon'] . '.png';

			array_unshift(Utils::$context['icons'], [
				'value' => Utils::$context['icon'],
				'name' => Lang::getTxt('current_icon', file: 'General'),
				'url' => Utils::$context['icon_url'],
				'is_last' => empty(Utils::$context['icons']),
				'selected' => true,
			]);
		}
	}

	/**
	 * Sets up the checkboxes that sit below the editor.
	 *
	 * Each item in Utils::$context['post_options'] is an array like this:
	 *
	 *     [
	 *         'can_show' => Utils::$context['can_lock'], // required
	 *         'name' => 'lock',                          // required
	 *         'id' => 'check_lock',                      // required
	 *         'checked' => Utils::$context['locked'],    // required
	 *         'label' => Lang::getTxt('lock_topic'),     // required
	 *         'value' => '1',                            // optional, defaults to '1'
	 *         'hidden' => ['lock' => '0'],               // optional
	 *     ]
	 *
	 * An unchecked checkbox submits nothing at all, so anything that can be
	 * switched back off needs a hidden field of the same name carrying the
	 * "off" value ahead of it. That is what 'hidden' is for; the fields in it
	 * are written out immediately before the checkbox.
	 */
	protected function setupPostOptions(): void
	{
		Utils::$context['post_options'] = [
			[
				'can_show' => Utils::$context['can_notify'],
				'name' => 'notify',
				'id' => 'check_notify',
				'checked' => Utils::$context['notify'] || !empty(Theme::$current->options['auto_notify']) || Utils::$context['auto_notify'],
				'label' => Lang::getTxt('notify_replies', file: 'Post'),
				'hidden' => ['notify' => '0'],
			],
			[
				'can_show' => Utils::$context['can_lock'],
				'name' => 'lock',
				'id' => 'check_lock',
				'checked' => (bool) Utils::$context['locked'],
				'label' => Lang::getTxt('lock_topic', file: 'Post'),
				'hidden' => [
					'already_locked' => Utils::$context['already_locked'],
					'lock' => '0',
				],
			],
			[
				'can_show' => true,
				'name' => 'goback',
				'id' => 'check_back',
				'checked' => Utils::$context['back_to_topic'] || !empty(Theme::$current->options['return_to_post']),
				'label' => Lang::getTxt('back_to_topic', file: 'Post'),
			],
			[
				'can_show' => Utils::$context['can_sticky'],
				'name' => 'sticky',
				'id' => 'check_sticky',
				'checked' => (bool) Utils::$context['sticky'],
				'label' => Lang::getTxt('sticky_after_posting', file: 'Post'),
				'hidden' => [
					'already_sticky' => Utils::$context['already_sticky'],
					'sticky' => '0',
				],
			],
			[
				'can_show' => true,
				'name' => 'ns',
				'id' => 'check_smileys',
				'checked' => empty(Utils::$context['use_smileys']),
				'label' => Lang::getTxt('dont_use_smileys', file: 'Post'),
				'value' => 'NS',
			],
			[
				'can_show' => Utils::$context['can_move'],
				'name' => 'move',
				'id' => 'check_move',
				'checked' => !empty(Utils::$context['move']),
				'label' => Lang::getTxt('move_after_posting', file: 'Post'),
				'hidden' => ['move' => '0'],
			],
			[
				'can_show' => Utils::$context['can_announce'] && Utils::$context['is_first_post'],
				'name' => 'announce_topic',
				'id' => 'check_announce',
				'checked' => !empty(Utils::$context['announce']),
				'label' => Lang::getTxt('announce_topic', file: 'Post'),
			],
			[
				'can_show' => !empty(Utils::$context['show_approval']),
				'name' => 'approve',
				'id' => 'approve',
				'checked' => Utils::$context['show_approval'] === 2,
				'label' => Lang::getTxt('approve_this_post', file: 'Post'),
				'value' => '2',
			],
		];
	}

	/**
	 * Sets up information about each of the form fields
	 */
	protected function setupPostingFields(): void
	{
		/*
			Each item in Utils::$context['posting_fields'] is an array similar to one of
			the following:

			Utils::$context['posting_fields']['foo'] = array(
				'label' => array(
					'text' => Lang::getTxt('foo'), // required
					'class' => 'foo', // optional
				),
				'input' => array(
					'type' => 'text', // required
					'attributes' => array(
						'name' => 'foo', // optional, defaults to posting field's key
						'value' => $foo,
						'size' => 80,
					),
				),
			);

			Utils::$context['posting_fields']['bar'] = array(
				'label' => array(
					'text' => Lang::getTxt('bar'), // required
					'class' => 'bar', // optional
				),
				'input' => array(
					'type' => 'select', // required
					'attributes' => array(
						'name' => 'bar', // optional, defaults to posting field's key
					),
					'options' => array(
						'option_1' => array(
							'label' => Lang::getTxt('option_1'),
							'value' => '1',
							'selected' => true,
						),
						'option_2' => array(
							'label' => Lang::getTxt('option_2'),
							'value' => '2',
							'selected' => false,
						),
						'opt_group_1' => array(
							'label' => Lang::getTxt('opt_group_1'),
							'options' => array(
								'option_3' => array(
									'label' => Lang::getTxt('option_3'),
									'value' => '3',
									'selected' => false,
								),
								'option_4' => array(
									'label' => Lang::getTxt('option_4'),
									'value' => '4',
									'selected' => false,
								),
							),
						),
					),
				),
			);

			Utils::$context['posting_fields']['baz'] = array(
				'label' => array(
					'text' => Lang::getTxt('baz'), // required
					'class' => 'baz', // optional
				),
				'input' => array(
					'type' => 'radio_select', // required
					'attributes' => array(
						'name' => 'baz', // optional, defaults to posting field's key
					),
					'options' => array(
						'option_1' => array(
							'label' => Lang::getTxt('option_1'),
							'value' => '1',
							'selected' => true,
						),
						'option_2' => array(
							'label' => Lang::getTxt('option_2'),
							'value' => '2',
							'selected' => false,
						),
					),
				),
			);

			The label and input elements are required. The label text and input
			type are also required. Other elements may be required or optional
			depending on the situation.

			The input type can be one of the following:

			- text, password, color, date, datetime-local, email, month, number,
			  range, tel, time, url, or week
			- textarea
			- checkbox
			- select
			- radio_select

			When the input type is text (etc.), textarea, or checkbox, the
			'attributes' element is used to specify the initial value and any
			other HTML attributes that might be necessary for the input field.

			When the input type is select or radio_select, the options element
			is required in order to list the options that the user can select.
			For the select type, these will be used to generate a typical select
			menu. For the radio_select type, they will be used to make a div with
			some radio buttons in it.

			Each option in the options array is itself an array of attributes. If
			an option contains a sub-array of more options, then it will be
			turned into an optgroup in the generated select menu. Note that the
			radio_select type only supports simple options, not grouped ones.

			Both the label and the input can have a 'before' and/or 'after'
			element. If used, these define literal HTML strings to be inserted
			before or after the rest of the content of the label or input.

			Finally, it is possible to define an 'html' element for the label
			and/or the input. If used, this will override the HTML that would
			normally be generated in the template file using the other
			information in the array. This should be avoided if at all possible.
		*/
		Utils::$context['posting_fields'] = [];

		// Guests must supply their name and email.
		if (isset(Utils::$context['name'], Utils::$context['email'])) {
			Utils::$context['posting_fields']['guestname'] = [
				'label' => [
					'text' => Lang::getTxt('name', file: 'General'),
					'class' => isset(Utils::$context['post_error']['long_name']) || isset(Utils::$context['post_error']['no_name']) || isset(Utils::$context['post_error']['bad_name']) ? 'error' : '',
				],
				'input' => [
					'type' => 'text',
					'attributes' => [
						'size' => 25,
						'maxlength' => 25,
						'value' => Utils::$context['name'],
						'required' => true,
					],
				],
			];

			if (empty(Config::$modSettings['guest_post_no_email'])) {
				Utils::$context['posting_fields']['email'] = [
					'label' => [
						'text' => Lang::getTxt('email', file: 'General'),
						'class' => isset(Utils::$context['post_error']['no_email']) || isset(Utils::$context['post_error']['bad_email']) ? 'error' : '',
					],
					'input' => [
						'type' => 'email',
						'attributes' => [
							'size' => 25,
							'value' => Utils::$context['email'],
							'required' => true,
						],
					],
				];
			}
		}

		// Gotta post it somewhere.
		if (empty(Board::$info->id)) {
			Utils::$context['posting_fields']['board'] = [
				'label' => [
					'text' => Lang::getTxt('calendar_post_in', file: 'Calendar'),
				],
				'input' => [
					'type' => 'select',
					'options' => [],
				],
			];

			foreach ($this->board_list as $category) {
				Utils::$context['posting_fields']['board']['input']['options'][$category['name']] = ['options' => []];

				foreach ($category['boards'] as $brd) {
					Utils::$context['posting_fields']['board']['input']['options'][$category['name']]['options'][$brd['name']] = [
						'value' => $brd['id'],
						'selected' => (bool) $brd['selected'],
						'label' => ($brd['child_level'] > 0 ? str_repeat('==', (int) $brd['child_level'] - 1) . '=&gt;' : '') . ' ' . $brd['name'],
					];
				}
			}
		}

		// Gotta have a subject.
		Utils::$context['posting_fields']['subject'] = [
			'label' => [
				'text' => Lang::getTxt('subject', file: 'General'),
				'class' => isset(Utils::$context['post_error']['no_subject']) ? 'error' : '',
			],
			'input' => [
				'type' => 'text',
				'attributes' => [
					'size' => 80,
					'maxlength' => 80 + (!empty(Topic::$info->id) ? Utils::entityStrlen(Utils::$context['response_prefix']) : 0),
					'value' => Utils::$context['subject'],
					'required' => true,
					'readonly' => $this->usesDefaultReplySubject(),
				],
			],
		];

		// Icons are fun.
		Utils::$context['posting_fields']['icon'] = [
			'label' => [
				'text' => Lang::getTxt('message_icon', file: 'General'),
			],
			'input' => [
				'type' => 'select',
				'attributes' => [
					'id' => 'icon',
					'onchange' => 'showimage();',
				],
				'options' => [],
				'after' => ' <img id="icons" src="' . Utils::$context['icon_url'] . '">',
			],
		];

		foreach (Utils::$context['icons'] as $icon) {
			Utils::$context['posting_fields']['icon']['input']['options'][$icon['name']] = [
				'value' => $icon['value'],
				'selected' => $icon['value'] == Utils::$context['icon'],
			];
		}

		// If we're editing and displaying edit details, show a box where they can say why.
		if (isset(Utils::$context['editing']) && Config::$modSettings['show_modify']) {
			Utils::$context['posting_fields']['modify_reason'] = [
				'label' => [
					'text' => Lang::getTxt('reason_for_edit', file: 'General'),
				],
				'input' => [
					'type' => 'text',
					'attributes' => [
						'size' => 80,
						'maxlength' => 80,
						// If same user is editing again, keep the previous edit reason by default.
						'value' => isset(Utils::$context['last_modified_reason_raw']) && isset(Utils::$context['last_modified_name']) && Utils::$context['last_modified_name'] === User::$me->name ? Utils::$context['last_modified_reason_raw'] : '',
					],
					// If message has been edited before, show info about that.
					'after' => empty(Utils::$context['last_modified_text']) ? '' : '<div class="smalltext em">' . Utils::$context['last_modified_text'] . '</div>',
				],
			];
		}
	}
}
