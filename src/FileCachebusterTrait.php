<?php

// @phan-file-suppress PhanTraitParentReference

/**
 * @license GPL-2.0-or-later
 *
 * @file
 */

namespace MediaWiki\Extension\FileCachebuster;

trait FileCachebusterTrait {
	/**
	 * @return string|false
	 */
	abstract public function getSha1();

	/**
	 * @return string
	 */
	abstract public function getName();

	/**
	 * Adds a suffix to an image/thumbnail URL for cache busting. When a new
	 * file is uploaded, the SHA1 hash of the file changes, and users should
	 * get the new version of the file instead.
	 * @param string $url URL to the file's image
	 * @return string URL with the cache buster query parameter added
	 */
	private function addCacheBuster( string $url ): string {
		$sha1 = $this->getSha1();
		if ( !$sha1 ) {
			return $url;
		}
		$query = [
			'cb' => substr( $sha1, 0, 6 ),
		];
		if ( version_compare( MW_VERSION, '1.46.0', '<' ) ) {
			// Before T419458, the mw.util.parseImageUrl function incorrectly
			// parsed the file extension when file URLs included query
			// parameters, leading extensions such as MultimediaViewer to fail
			// to display images. To work around this, we lead the function to
			// take the thumb.php code path, by adding a bogus query parameter
			// that makes it think we're using a thumb.php URL, and adding the
			// filename as a query parameter like thumb.php accepts.
			$query['h'] = 'thumb.php';
			$query['f'] = $this->getName();
		}
		return wfAppendQuery( $url, $query );
	}

	/**
	 * @inheritDoc
	 */
	public function getUrl() {
		return $this->addCacheBuster( parent::getUrl() );
	}

	/**
	 * @inheritDoc
	 */
	public function getThumbUrl( $suffix = false ) {
		return $this->addCacheBuster( parent::getThumbUrl( $suffix ) );
	}
}
