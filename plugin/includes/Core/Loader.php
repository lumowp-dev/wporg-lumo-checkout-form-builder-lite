<?php
/**
 * PSR-4 Autoloader
 *
 * @package WCFEP_Lite
 */

namespace WCFEP_Lite\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Autoloader class
 */
class Loader {
	/**
	 * Autoload classes
	 *
	 * @param string $class Class name.
	 */
	public static function autoload( $class ) {
		$prefix   = 'WCFEP_Lite\\';
		$base_dir = WCFEP_LITE_PATH . 'includes/';

		$len = strlen( $prefix );
		if ( strncmp( $prefix, $class, $len ) !== 0 ) {
			return;
		}

		$relative_class = substr( $class, $len );
		$file           = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';

		if ( file_exists( $file ) ) {
			require $file;
		}
	}
}

spl_autoload_register( array( 'WCFEP_Lite\\Core\\Loader', 'autoload' ) );

