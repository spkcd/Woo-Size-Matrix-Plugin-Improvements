<?php
/**
 * Loader Class
 *
 * Handles loading of plugin files and dependencies
 *
 * @package SMatrix_Ordering
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

/**
 * SMX_Loader class
 */
class SMX_Loader {

    /**
     * Array of files to load
     *
     * @var array
     */
    private $files = array();

    /**
     * Array of loaded files
     *
     * @var array
     */
    private $loaded = array();

    /**
     * Constructor
     */
    public function __construct() {
        $this->register_files();
    }

    /**
     * Register files to be loaded
     */
    private function register_files() {
        $this->files = array(
            'helpers'  => SMX_PATH . 'includes/helpers.php',
            'settings' => SMX_PATH . 'includes/class-smx-settings.php',
            'frontend' => SMX_PATH . 'includes/class-smx-frontend.php',
            'cart'     => SMX_PATH . 'includes/class-smx-cart.php',
            'compat'   => SMX_PATH . 'includes/class-smx-compat.php',
        );
    }

    /**
     * Load a specific file
     *
     * @param string $key File key to load
     * @return bool True if loaded successfully, false otherwise
     */
    public function load( $key ) {
        if ( ! isset( $this->files[ $key ] ) ) {
            return false;
        }

        if ( isset( $this->loaded[ $key ] ) ) {
            return true; // Already loaded
        }

        $file = $this->files[ $key ];

        if ( ! file_exists( $file ) ) {
            return false;
        }

        require_once $file;
        $this->loaded[ $key ] = true;

        return true;
    }

    /**
     * Load all registered files
     *
     * @return int Number of files loaded
     */
    public function load_all() {
        $count = 0;

        foreach ( array_keys( $this->files ) as $key ) {
            if ( $this->load( $key ) ) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Load multiple files
     *
     * @param array $keys Array of file keys to load
     * @return int Number of files loaded
     */
    public function load_multiple( $keys ) {
        $count = 0;

        foreach ( $keys as $key ) {
            if ( $this->load( $key ) ) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Check if a file is loaded
     *
     * @param string $key File key to check
     * @return bool True if loaded, false otherwise
     */
    public function is_loaded( $key ) {
        return isset( $this->loaded[ $key ] );
    }

    /**
     * Get all registered files
     *
     * @return array
     */
    public function get_files() {
        return $this->files;
    }

    /**
     * Get all loaded files
     *
     * @return array
     */
    public function get_loaded() {
        return $this->loaded;
    }

    /**
     * Register a custom file
     *
     * @param string $key  File key
     * @param string $path File path
     * @return bool True on success, false if key already exists
     */
    public function register( $key, $path ) {
        if ( isset( $this->files[ $key ] ) ) {
            return false;
        }

        $this->files[ $key ] = $path;
        return true;
    }

    /**
     * Unregister a file
     *
     * @param string $key File key
     * @return bool True on success, false if key doesn't exist
     */
    public function unregister( $key ) {
        if ( ! isset( $this->files[ $key ] ) ) {
            return false;
        }

        unset( $this->files[ $key ] );
        unset( $this->loaded[ $key ] );
        return true;
    }
}