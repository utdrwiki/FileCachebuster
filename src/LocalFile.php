<?php
/**
 * @license GPL-2.0-or-later
 *
 * @file
 */

namespace MediaWiki\Extension\FileCachebuster;

/**
 * Custom LocalFile class adding cache buster parameters to file URLs.
 */
class LocalFile extends \MediaWiki\FileRepo\File\LocalFile {
	use FileCachebusterTrait;
}
