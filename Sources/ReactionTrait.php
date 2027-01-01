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

namespace SMF;

use SMF\Cache\CacheApi;
use SMF\Db\DatabaseApi as Db;

/**
 * This trait only has one purpose - define a method to load reactions so we don't have to duplicate code
 */
trait ReactionTrait
{
	/****************
	 * Public methods
	 ****************/

	/**
	 * @return array
	 *
	 * Load up our available reactions
	 */
	public function getReactions(): array
	{
		if (\is_null($reactions = CacheApi::get('reactions', 480))) {
			$request = Db::$db->query(
				'SELECT * FROM {db_prefix}reactions',
				[],
			);

			while ($result = Db::$db->fetch_assoc($request)) {
				$reactions[$result['id_reaction']] = $result['name'];
			}

			Db::$db->free_result($request);

			// Cache the results
			CacheApi::put('reactions', $reactions, 480);
		}

		return $reactions;
	}
}
