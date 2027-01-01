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

declare(strict_types=1);

namespace SMF\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use SMF\Board;
use SMF\Category;
use SMF\ErrorHandler;
use SMF\Services\ErrorHandlerService;
use SMF\User;

/**
 * Prevents circular parent relationships when moving boards.
 */
#[CoversClass(Board::class)]
final class BoardMoveTest extends TestCase
{
	/****************
	 * Public methods
	 ****************/

	/**
	 * Rejects moves that would make a board its own parent or descendant.
	 *
	 * Expected: every invalid move reports the existing localized error
	 *           before changing any board's parent, level or order.
	 * Guards:   only the child move checked for a circular hierarchy.
	 *           Before and after moves could assign the same invalid parent.
	 */
	#[DataProvider('invalidMoves')]
	#[RunInSeparateProcess]
	#[PreserveGlobalState(false)]
	public function testRejectsCircularMoves(string $mode, int $target, string $error): void
	{
		$board = $this->buildTree();
		$before = $this->snapshot();

		$service = $this->createMock(ErrorHandlerService::class);
		$service->expects($this->once())
			->method('fatalLang')
			->with($error, false)
			->willThrowException(new \RuntimeException($error));

		ErrorHandler::setService($service);

		try {
			$board->move($mode, target_board: $target, save: false);
			$this->fail('A circular move was not rejected.');
		} catch (\RuntimeException $exception) {
			$this->assertSame($error, $exception->getMessage());
		}

		$this->assertSame($before, $this->snapshot());
	}

	/**
	 * Valid moves still select the expected parent and preserve the subtree.
	 */
	#[DataProvider('validMoves')]
	#[RunInSeparateProcess]
	#[PreserveGlobalState(false)]
	public function testAcceptsNonCircularMoves(string $mode, ?int $target, int $parent, int $level): void
	{
		$board = $this->buildTree();

		$service = $this->createMock(ErrorHandlerService::class);
		$service->expects($this->never())->method('fatalLang');
		ErrorHandler::setService($service);

		$board->move($mode, target_category: $target === null ? 1 : null, target_board: $target, save: false);

		$this->assertSame($parent, $board->parent);
		$this->assertSame($level, $board->child_level);
		$this->assertSame(1, Board::$loaded[2]->parent);
		$this->assertSame(2, Board::$loaded[3]->parent);
		$this->assertSame($level + 1, Board::$loaded[2]->child_level);
		$this->assertSame($level + 2, Board::$loaded[3]->child_level);
	}

	/***********************
	 * Public static methods
	 ***********************/

	/**
	 * Provides destinations that would create circular parent relationships.
	 *
	 * @return array Invalid moves and their expected error keys.
	 */
	public static function invalidMoves(): array
	{
		return [
			'before child' => ['before', 2, 'mboards_board_own_child_error'],
			'after child' => ['after', 2, 'mboards_board_own_child_error'],
			'before grandchild' => ['before', 3, 'mboards_parent_own_child_error'],
			'after grandchild' => ['after', 3, 'mboards_parent_own_child_error'],
			'child of self' => ['child', 1, 'mboards_board_own_child_error'],
			'child of child' => ['child', 2, 'mboards_parent_own_child_error'],
			'child of grandchild' => ['child', 3, 'mboards_parent_own_child_error'],
		];
	}

	/**
	 * Provides destinations outside the moved board's subtree.
	 *
	 * @return array Valid moves and their expected parent and level.
	 */
	public static function validMoves(): array
	{
		return [
			'before root' => ['before', 4, 0, 0],
			'after root' => ['after', 4, 0, 0],
			'child of root' => ['child', 4, 4, 1],
			'before unrelated child' => ['before', 5, 4, 1],
			'after unrelated child' => ['after', 5, 4, 1],
			'before self' => ['before', 1, 0, 0],
			'after self' => ['after', 1, 0, 0],
			'top of category' => ['top', null, 0, 0],
			'bottom of category' => ['bottom', null, 0, 0],
		];
	}

	/******************
	 * Internal methods
	 ******************/

	/**
	 * Builds a small tree without loading anything from the database.
	 *
	 * @return Board The root of the subtree that will be moved.
	 */
	private function buildTree(): Board
	{
		User::$me = $this->createMock(User::class);
		User::$me->expects($this->once())->method('isAllowedTo')->with('manage_boards');

		$category = (new \ReflectionClass(Category::class))->newInstanceWithoutConstructor();
		$category->id = 1;
		$category->last_board_order = 0;
		Category::$loaded = [1 => $category];
		Board::$loaded = [];

		foreach ([1 => [0, 0], 2 => [1, 1], 3 => [2, 2], 4 => [0, 0], 5 => [4, 1]] as $id => [$parent, $level]) {
			$board = (new \ReflectionClass(Board::class))->newInstanceWithoutConstructor();
			$board->id = $id;
			$board->cat = $category;
			$board->parent = $parent;
			$board->child_level = $level;
			$board->order = $id;
			Board::$loaded[$id] = $board;

			if ($parent === 0) {
				$category->children[$id] = $board;
			} else {
				Board::$loaded[$parent]->children[$id] = $board;
			}
		}

		return Board::$loaded[1];
	}

	/**
	 * Captures the fields that a board move is allowed to change.
	 *
	 * @return array The current parent, level, order and category of each board.
	 */
	private function snapshot(): array
	{
		return array_map(fn(Board $board) => [$board->parent, $board->child_level, $board->order, $board->category], Board::$loaded);
	}
}
