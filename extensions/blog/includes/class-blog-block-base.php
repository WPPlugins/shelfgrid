<?php
/**
 * Parent for the Blog extension's blocks (ported from News Element): registered as
 * shelfgrid/{name} through General_Block_Base, each with the shared blog stylesheet
 * plus its own blocks/{folder}/style.css.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID_BLOG;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class Blog_Block_Base extends \SHELFGRID\General_Block_Base {

	/** @return string[] shelfgrid-blog-common + shelfgrid-blog-{folder} (registered in blog.php). */
	public function get_style_handles() {
		$folder = basename( dirname( ( new \ReflectionClass( $this ) )->getFileName() ) );
		return [ 'shelfgrid-blog-common', 'shelfgrid-blog-' . $folder ];
	}
}
