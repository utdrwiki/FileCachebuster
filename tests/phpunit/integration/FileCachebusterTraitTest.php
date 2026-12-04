<?php
/**
 * @license GPL-2.0-or-later
 * @file
 */

namespace MediaWiki\Extension\FileCachebuster\Tests\Integration;

use MediaWiki\Extension\FileCachebuster\ForeignDBFile;
use MediaWiki\Extension\FileCachebuster\ForeignDBRepo;
use MediaWiki\Extension\FileCachebuster\ForeignDBViaLBRepo;
use MediaWiki\Extension\FileCachebuster\LocalFile;
use MediaWiki\Extension\FileCachebuster\LocalRepo;
use MediaWiki\FileRepo\ForeignDBRepo as CoreForeignDBRepo;
use MediaWiki\FileRepo\ForeignDBViaLBRepo as CoreForeignDBViaLBRepo;
use MediaWiki\FileRepo\LocalRepo as CoreLocalRepo;
use MediaWiki\MainConfigNames;
use MediaWiki\Title\Title;
use MediaWikiIntegrationTestCase;

/**
 * @group FileCachebuster
 * @covers \MediaWiki\Extension\FileCachebuster\FileCachebusterTrait
 * @covers \MediaWiki\Extension\FileCachebuster\LocalFile
 * @covers \MediaWiki\Extension\FileCachebuster\ForeignDBFile
 * @covers \MediaWiki\Extension\FileCachebuster\LocalRepo
 * @covers \MediaWiki\Extension\FileCachebuster\ForeignDBRepo
 * @covers \MediaWiki\Extension\FileCachebuster\ForeignDBViaLBRepo
 */
class FileCachebusterTraitTest extends MediaWikiIntegrationTestCase {

	/**
	 * @dataProvider provideFileClasses
	 */
	public function testAddsCacheBusterToCoreFileUrls(
		string $fileClass,
		string $extensionRepoClass,
		string $coreFileClass,
		string $coreRepoClass
	) {
		$extensionRepo = $this->newMockRepo( $extensionRepoClass );
		$coreRepo = $this->newMockRepo( $coreRepoClass );
		$coreFile = new $coreFileClass( Title::makeTitle( NS_FILE, 'Test.svg' ), $coreRepo );
		$file = $this->newFile( $fileClass, $extensionRepo, 'abcdef1234567890' );

		$url = $file->getUrl();
		$thumbUrl = $file->getThumbUrl( '120px-Test.png' );
		$this->assertSame(
			parse_url( $coreFile->getUrl(), PHP_URL_PATH ),
			parse_url( $url, PHP_URL_PATH )
		);
		$this->assertSame(
			parse_url( $coreFile->getThumbUrl( '120px-Test.png' ), PHP_URL_PATH ),
			parse_url( $thumbUrl, PHP_URL_PATH )
		);

		$query = [];
		parse_str( (string)parse_url( $url, PHP_URL_QUERY ), $query );
		$this->assertSame( 'abcdef', $query['cb'] );
		$thumbQuery = [];
		parse_str( (string)parse_url( $thumbUrl, PHP_URL_QUERY ), $thumbQuery );
		$this->assertSame( 'abcdef', $thumbQuery['cb'] );
	}

	/**
	 * @dataProvider provideFileClasses
	 */
	public function testDoesNotChangeCoreFileUrlsWithoutSha1(
		string $fileClass,
		string $extensionRepoClass,
		string $coreFileClass,
		string $coreRepoClass
	) {
		$extensionRepo = $this->newMockRepo( $extensionRepoClass );
		$coreRepo = $this->newMockRepo( $coreRepoClass );
		$coreFile = new $coreFileClass( Title::makeTitle( NS_FILE, 'Test.svg' ), $coreRepo );
		$file = $this->newFile( $fileClass, $extensionRepo, false );

		$this->assertSame( $coreFile->getUrl(), $file->getUrl() );
		$this->assertSame(
			$coreFile->getThumbUrl( '120px-Test.png' ),
			$file->getThumbUrl( '120px-Test.png' )
		);
	}

	/**
	 * @dataProvider provideFileClasses
	 */
	public function testPreservesExistingQueryParameters(
		string $fileClass,
		string $extensionRepoClass,
		string $coreFileClass,
		string $coreRepoClass
	) {
		$this->overrideConfigValue( MainConfigNames::TrackMediaRequestProvenance, true );
		$extensionRepo = $this->newMockRepo( $extensionRepoClass );
		$coreRepo = $this->newMockRepo( $coreRepoClass );
		$coreFile = new $coreFileClass( Title::makeTitle( NS_FILE, 'Test.svg' ), $coreRepo );
		$file = $this->newFile( $fileClass, $extensionRepo, 'abcdef1234567890' );
		$query = [];
		$url = $file->getUrl();
		$coreUrl = $coreFile->getUrl();
		parse_str( (string)parse_url( $url, PHP_URL_QUERY ), $query );
		$coreQuery = [];
		parse_str( (string)parse_url( $coreUrl, PHP_URL_QUERY ), $coreQuery );

		$this->assertSame( $coreQuery['utm_content'], $query['utm_content'] );
		$this->assertSame( 'abcdef', $query['cb'] );
	}

	public static function provideFileClasses(): array {
		return [
			'local file' => [
				LocalFile::class,
				LocalRepo::class,
				\MediaWiki\FileRepo\File\LocalFile::class,
				CoreLocalRepo::class,
			],
			'foreign database file' => [
				ForeignDBFile::class,
				ForeignDBRepo::class,
				\MediaWiki\FileRepo\File\ForeignDBFile::class,
				CoreForeignDBRepo::class,
			],
		];
	}

	/**
	 * @dataProvider provideRepoClasses
	 */
	public function testRepositoryFactoriesCreateMatchingFileClasses(
		string $repoType,
		string $coreRepoClass,
		string $extensionRepoClass,
		string $coreFileClass,
		string $extensionFileClass
	) {
		[ $coreRepo, $extensionRepo ] = $this->newRepoPair(
			$repoType,
			$coreRepoClass,
			$extensionRepoClass
		);
		$title = Title::makeTitle( NS_FILE, 'Test.svg' );

		$this->assertSame( $coreFileClass, get_class( $coreRepo->newFile( $title ) ) );
		$this->assertSame( $extensionFileClass, get_class( $extensionRepo->newFile( $title ) ) );
	}

	public static function provideRepoClasses(): array {
		return [
			'local repository' => [
				'local',
				CoreLocalRepo::class,
				LocalRepo::class,
				\MediaWiki\FileRepo\File\LocalFile::class,
				LocalFile::class,
			],
			'foreign database repository' => [
				'foreign-db',
				CoreForeignDBRepo::class,
				ForeignDBRepo::class,
				\MediaWiki\FileRepo\File\ForeignDBFile::class,
				ForeignDBFile::class,
			],
			'foreign database via load balancer repository' => [
				'foreign-db-via-lb',
				CoreForeignDBViaLBRepo::class,
				ForeignDBViaLBRepo::class,
				\MediaWiki\FileRepo\File\ForeignDBFile::class,
				ForeignDBFile::class,
			],
		];
	}

	private function newMockRepo( string $repoClass ) {
		$repo = $this->getMockBuilder( $repoClass )
			->disableOriginalConstructor()
			->onlyMethods( [ 'getZoneUrl', 'getHashPath', 'getNameFromTitle' ] )
			->getMock();
		$repo->method( 'getZoneUrl' )->willReturnCallback(
			static fn ( $zone ) => $zone === 'thumb' ? '/thumb' : '/files'
		);
		$repo->method( 'getHashPath' )->willReturn( '' );
		$repo->method( 'getNameFromTitle' )->willReturn( 'Test.svg' );

		return $repo;
	}

	private function newRepoPair(
		string $repoType,
		string $coreRepoClass,
		string $extensionRepoClass
	): array {
		$repoGroup = $this->getServiceContainer()->getRepoGroup();

		if ( $repoType === 'local' ) {
			return [
				$repoGroup->newCustomLocalRepo( [ 'class' => $coreRepoClass ] ),
				$repoGroup->newCustomLocalRepo( [ 'class' => $extensionRepoClass ] ),
			];
		}

		$info = [
			'name' => 'filecachebuster-test',
			'backend' => $repoGroup->getLocalRepo()->getBackend(),
			'url' => '/files',
			'thumbUrl' => '/thumb',
			'hasSharedCache' => false,
		];
		if ( $repoType === 'foreign-db' ) {
			$info += [
				'dbType' => 'sqlite',
				'dbServer' => '',
				'dbUser' => '',
				'dbPassword' => '',
				'dbName' => 'filecachebuster-test',
				'dbFlags' => '',
				'tablePrefix' => '',
				'dbSchema' => null,
			];
		} else {
			$info['wiki'] = 'filecachebuster-test';
		}

		return [
			new $coreRepoClass( $info ),
			new $extensionRepoClass( $info ),
		];
	}

	private function newFile( string $fileClass, $repo, string|false $sha1 ) {
		$file = $this->getMockBuilder( $fileClass )
			->setConstructorArgs( [ Title::makeTitle( NS_FILE, 'Test.svg' ), $repo ] )
			->onlyMethods( [ 'getSha1' ] )
			->getMock();
		$file->method( 'getSha1' )->willReturn( $sha1 );

		return $file;
	}
}
