<?php
/**
 * @license GPL-2.0-or-later
 *
 * @file
 */

namespace MediaWiki\Extension\FileCachebuster;

/**
 * Custom ForeignDBFile class adding cache buster parameters to file URLs.
 */
class ForeignDBFile extends \MediaWiki\FileRepo\File\ForeignDBFile {
	use FileCachebusterTrait;
}
