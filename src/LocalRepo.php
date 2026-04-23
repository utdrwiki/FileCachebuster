<?php
/**
 * @license GPL-2.0-or-later
 *
 * @file
 */

namespace MediaWiki\Extension\FileCachebuster;

/**
 * Custom LocalRepo class adding cache buster parameters to file URLs.
 */
class LocalRepo extends \MediaWiki\FileRepo\LocalRepo {
	public function __construct( ?array $info = null ) {
		$this->fileFactory = [ LocalFile::class, 'newFromTitle' ];
		$this->fileFactoryKey = [ LocalFile::class, 'newFromKey' ];
		$this->fileFromRowFactory = [ LocalFile::class, 'newFromRow' ];
		parent::__construct( $info );
	}
}
