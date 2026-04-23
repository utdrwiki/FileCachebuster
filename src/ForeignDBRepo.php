<?php
/**
 * @license GPL-2.0-or-later
 *
 * @file
 */

namespace MediaWiki\Extension\FileCachebuster;

/**
 * Custom ForeignDBRepo class adding cache buster parameters to file URLs.
 */
class ForeignDBRepo extends \MediaWiki\FileRepo\ForeignDBRepo {
	public function __construct( array $info ) {
		$this->fileFactory = [ ForeignDBFile::class, 'newFromTitle' ];
		$this->fileFactoryKey = [ ForeignDBFile::class, 'newFromKey' ];
		$this->fileFromRowFactory = [ ForeignDBFile::class, 'newFromRow' ];
		parent::__construct( $info );
	}
}
