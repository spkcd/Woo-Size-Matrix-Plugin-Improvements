<?php
/**
 * Uninstall Script
 *
 * Fired when the plugin is uninstalled
 *
 * @package SMatrix_Ordering
 * @since 1.0.0
 */

// If uninstall not called from WordPress, exit
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

/**
 * Remove plugin options
 */
function smx_uninstall_remove_options() {
    // Remove main options (correct option key is smx_options)
    delete_option( 'smx_options' );
    delete_option( 'smx_settings' );
    delete_option( 'smx_version' );
    delete_option( 'smx_db_version' );
    delete_option( 'smx_activation_date' );
    delete_option( 'woocommerce_smx_size_matrix_settings' );
    
    // Remove transients
    delete_transient( 'smx_cache' );
    delete_transient( 'smx_matrix_data' );
    delete_transient( 'smx_tiers' );
    delete_transient( 'smx_compat_check' );
    
    // Remove all transients with prefix (for any SKU-specific caches)
    global $wpdb;
    $wpdb->query(
        "DELETE FROM {$wpdb->options} 
        WHERE option_name LIKE '_transient_smx_%' 
        OR option_name LIKE '_transient_timeout_smx_%'"
    );
}

/**
 * Remove plugin user meta
 */
function smx_uninstall_remove_user_meta() {
    global $wpdb;
    
    $wpdb->query(
        "DELETE FROM {$wpdb->usermeta} 
        WHERE meta_key LIKE 'smx_%'"
    );
}

/**
 * Remove plugin post meta
 */
function smx_uninstall_remove_post_meta() {
    global $wpdb;
    
    $wpdb->query(
        "DELETE FROM {$wpdb->postmeta} 
        WHERE meta_key LIKE 'smx_%'"
    );
}

/**
 * Remove plugin term meta
 */
function smx_uninstall_remove_term_meta() {
    global $wpdb;
    
    $wpdb->query(
        "DELETE FROM {$wpdb->termmeta} 
        WHERE meta_key LIKE 'smx_%'"
    );
}

/**
 * Remove custom tables if any
 */
function smx_uninstall_remove_tables() {
    global $wpdb;
    
    // Remove custom tables if they were created
    // $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}smx_matrix_data" );
    // $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}smx_cache" );
}

/**
 * Clear scheduled hooks
 */
function smx_uninstall_clear_scheduled_hooks() {
    // Remove scheduled cron events
    wp_clear_scheduled_hook( 'smx_daily_cleanup' );
    wp_clear_scheduled_hook( 'smx_cache_refresh' );
}

/**
 * Remove capabilities
 */
function smx_uninstall_remove_capabilities() {
    global $wp_roles;
    
    if ( ! isset( $wp_roles ) ) {
        $wp_roles = new WP_Roles();
    }
    
    $roles = array( 'administrator', 'shop_manager' );
    $caps  = array(
        'manage_size_matrix',
        'edit_size_matrix',
        'delete_size_matrix',
    );
    
    foreach ( $roles as $role ) {
        foreach ( $caps as $cap ) {
            $wp_roles->remove_cap( $role, $cap );
        }
    }
}

/**
 * Clear WooCommerce session data
 */
function smx_uninstall_clear_sessions() {
    global $wpdb;
    
    // Clear session data (used for debug logging)
    if ( class_exists( 'WC_Session_Handler' ) ) {
        $wpdb->query(
            "DELETE FROM {$wpdb->prefix}woocommerce_sessions 
            WHERE session_value LIKE '%smx_debug_log%'"
        );
    }
    
    // Clear session meta
    $wpdb->query(
        "DELETE FROM {$wpdb->options} 
        WHERE option_name LIKE '_wc_session_%' 
        AND option_value LIKE '%smx_%'"
    );
}

/**
 * Main uninstall function
 */
function smx_uninstall() {
    // Only remove data if user explicitly wants to
    // Default to TRUE for clean uninstall (option can be added later if needed)
    if ( ! get_option( 'smx_remove_data_on_uninstall', true ) ) {
        return;
    }
    
    // Remove options
    smx_uninstall_remove_options();
    
    // Remove user meta
    smx_uninstall_remove_user_meta();
    
    // Remove post meta
    smx_uninstall_remove_post_meta();
    
    // Remove term meta
    smx_uninstall_remove_term_meta();
    
    // Remove custom tables
    smx_uninstall_remove_tables();
    
    // Clear scheduled hooks
    smx_uninstall_clear_scheduled_hooks();
    
    // Remove capabilities
    smx_uninstall_remove_capabilities();
    
    // Clear WooCommerce sessions
    smx_uninstall_clear_sessions();
    
    // Clear any cached data
    wp_cache_flush();
}

// Run uninstall
smx_uninstall();