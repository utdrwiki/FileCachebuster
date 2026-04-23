<?php
/**
 * @license GPL-2.0-or-later
 *
 * @file
 */

namespace MediaWiki\Extension\FileCachebuster;

/**
 * Custom ForeignDBViaLBRepo class adding cache buster parameters to file URLs.
 */
class ForeignDBViaLBRepo extends \MediaWiki\FileRepo\ForeignDBViaLBRepo {
	public function __construct( array $info ) {
		$this->fileFactory = [ ForeignDBFile::class, 'newFromTitle' ];
		$this->fileFactoryKey = [ ForeignDBFile::class, 'newFromKey' ];
		$this->fileFromRowFactory = [ ForeignDBFile::class, 'newFromRow' ];
		parent::__construct( $info );
	}
}
