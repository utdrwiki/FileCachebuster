<?php
/**
 * @license GPL-2.0-or-later
 * @file
 */

namespace MediaWiki\Extension\FileCachebuster\Tests\Integration;

use MediaWiki\Extension\FileCachebuster\ForeignDBFile;
use MediaWiki\Extension\FileCachebuster\ForeignDBRepo;
use MediaWiki\Extension\FileCachebuster\LocalFile;
use MediaWiki\Extension\FileCachebuster\LocalRepo;
use MediaWiki\MainConfigNames;
use MediaWiki\Title\Title;
use MediaWikiIntegrationTestCase;

/**
 * @group FileCachebuster
 * @covers \MediaWiki\Extension\FileCachebuster\FileCachebusterTrait
 */
class FileCachebusterTraitTest extends MediaWikiIntegrationTestCase {

	/**
	 * @dataProvider provideFileClasses
	 */
	public function testAddsCacheBusterToCoreFileUrls(
		string $fileClass,
		string $repoClass,
		string $coreFileClass
	) {
		$repo = $this->newRepo( $repoClass );
		$coreFile = new $coreFileClass( Title::makeTitle( NS_FILE, 'Test.svg' ), $repo );
		$file = $this->newFile( $fileClass, $repo, 'abcdef1234567890' );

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
		string $repoClass,
		string $coreFileClass
	) {
		$repo = $this->newRepo( $repoClass );
		$coreFile = new $coreFileClass( Title::makeTitle( NS_FILE, 'Test.svg' ), $repo );
		$file = $this->newFile( $fileClass, $repo, false );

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
		string $repoClass,
		string $coreFileClass
	) {
		$this->overrideConfigValue( MainConfigNames::TrackMediaRequestProvenance, true );
		$repo = $this->newRepo( $repoClass );
		$coreFile = new $coreFileClass( Title::makeTitle( NS_FILE, 'Test.svg' ), $repo );
		$file = $this->newFile( $fileClass, $repo, 'abcdef1234567890' );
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
			],
			'foreign database file' => [
				ForeignDBFile::class,
				ForeignDBRepo::class,
				\MediaWiki\FileRepo\File\ForeignDBFile::class,
			],
		];
	}

	private function newRepo( string $repoClass ) {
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

	private function newFile( string $fileClass, $repo, string|false $sha1 ) {
		$file = $this->getMockBuilder( $fileClass )
			->setConstructorArgs( [ Title::makeTitle( NS_FILE, 'Test.svg' ), $repo ] )
			->onlyMethods( [ 'getSha1' ] )
			->getMock();
		$file->method( 'getSha1' )->willReturn( $sha1 );

		return $file;
	}
}
