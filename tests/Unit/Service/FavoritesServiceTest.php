<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Maps\Service;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use OCP\IL10N;
use OCP\Server;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class FavoritesServiceTest extends TestCase {
	private const USER = 'mapsFavoritesExtensionsTest';

	private IDBConnection $db;
	private FavoritesService $service;

	protected function setUp(): void {
		parent::setUp();
		$this->db = Server::get(IDBConnection::class);
		$this->service = new FavoritesService(
			$this->createMock(LoggerInterface::class),
			$this->createMock(IL10N::class),
			$this->db,
		);
		$this->deleteTestFavorites();
	}

	protected function tearDown(): void {
		$this->deleteTestFavorites();
		parent::tearDown();
	}

	private function deleteTestFavorites(): void {
		$qb = $this->db->getQueryBuilder();
		$qb->delete('maps_favorites')
			->where($qb->expr()->eq('user_id', $qb->createNamedParameter(self::USER, IQueryBuilder::PARAM_STR)));
		$qb->executeStatement();
	}

	public static function extensionsProvider(): array {
		return [
			'object' => [['color' => '#eeee10'], '{"color":"#eeee10"}'],
			'nested object' => [['color' => '#eeee10', 'icon' => ['name' => 'star']], '{"color":"#eeee10","icon":{"name":"star"}}'],
			'list' => [['a', 'b'], '["a","b"]'],
			'unicode and slashes' => [['label' => 'café/bar'], '{"label":"café/bar"}'],
			'JSON string' => ['{"color":"#fff"}', '{"color":"#fff"}'],
			'plain string' => ['custom', 'custom'],
			'null' => [null, null],
		];
	}

	/**
	 * @dataProvider extensionsProvider
	 */
	public function testAddFavoriteStoresExtensionsAsString(mixed $extensions, ?string $expected): void {
		$id = $this->service->addFavoriteToDB(self::USER, 'Favorite', 47.6, -122.1, 'Personal', '', $extensions);

		$favorite = $this->service->getFavoriteFromDB($id, self::USER);
		self::assertSame($expected, $favorite['extensions']);
		self::assertSame($expected, $this->service->getFavoritesFromDB(self::USER)[0]['extensions']);
	}

	/**
	 * @dataProvider extensionsProvider
	 */
	public function testEditFavoriteStoresExtensionsAsString(mixed $extensions, ?string $expected): void {
		$id = $this->service->addFavoriteToDB(self::USER, 'Favorite', 47.6, -122.1, 'Personal', '', 'old');

		$this->service->editFavoriteInDB($id, null, null, null, null, null, $extensions);

		self::assertSame($expected ?? 'old', $this->service->getFavoriteFromDB($id, self::USER)['extensions']);
	}

	/**
	 * @dataProvider extensionsProvider
	 */
	public function testAddMultipleFavoritesStoresExtensionsAsString(mixed $extensions, ?string $expected): void {
		$this->service->addMultipleFavoritesToDB(self::USER, [
			['name' => 'Favorite', 'lat' => 47.6, 'lng' => -122.1, 'extensions' => $extensions],
		]);

		$favorites = $this->service->getFavoritesFromDB(self::USER);
		self::assertCount(1, $favorites);
		self::assertSame($expected, $favorites[0]['extensions']);
	}
}
