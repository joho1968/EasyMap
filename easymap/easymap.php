<?php
/**
 * EasyMap
 *
 * @link              https://code.webbplatsen.net/wordpress/easymap/
 * @since             1.0.0
 * @package           EasyMap
 * @author            Joaquim Homrighausen <joho@webbplatsen.se>
 *
 * @wordpress-plugin
 * Plugin Name:       EasyMap
 * Plugin URI:        https://code.webbplatsen.net/wordpress/easymap/
 * Description:       Uncomplicated map functionality for WordPress
 * Version:           1.2.0
 * Requires at least: 6.0
 * Requires PHP:      8.1
 * Author:            WebbPlatsen, Joaquim Homrighausen <joho@webbplatsen.se>
 * Author URI:        https://webbplatsen.se/
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       easymap
 * Domain Path:       /languages
 *
 * easymap.php
 * Copyright 2021-2025 Joaquim Homrighausen; all rights reserved.
 * Development sponsored by WebbPlatsen i Sverige AB, www.webbplatsen.se
 *
 * This file is part of EasyMap. EasyMap is free software.
 *
 * You may redistribute it and/or modify it under the terms of the
 * GNU General Public License version 2, as published by the Free Software
 * Foundation.
 *
 * EasyMap is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 * See the GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with the EasyMap package. If not, write to:
 *  The Free Software Foundation, Inc.,
 *  51 Franklin Street, Fifth Floor
 *  Boston, MA  02110-1301, USA.
 */
namespace easymap;

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}
if ( ! defined( 'ABSPATH' ) ) {
    die( '-1' );
}

define( 'EASYMAP_WORDPRESS_PLUGIN',        true                    );
define( 'EASYMAP_VERSION',                 '1.2.0'                 );
define( 'EASYMAP_REV',                     1                       );
define( 'EASYMAP_PLUGINNAME_SLUG',         'easymap'               );
define( 'EASYMAP_DEFAULT_PREFIX',          'easymap'               );
define( 'EASYMAP_DB_VERSION',              1                       );
define( 'EASYMAP_ICONSTYLE_DASHICONS',     0 /* default */         );
define( 'EASYMAP_ICONSTYLE_FA',            1                       );
define( 'EASYMAP_LOCATION_LIST_PAGE_NAME', 'easymap-locations'     );
define( 'EASYMAP_DEFAULT_MARKER_COLOR',    '#ffa31a'               );
define( 'EASYMAP_ADDRESS_TEMPLATE_EU',     1                       );
define( 'EASYMAP_ADDRESS_TEMPLATE_UK',     2                       );
define( 'EASYMAP_ADDRESS_TEMPLATE_US',     3                       );
define( 'EASYMAP_ADDRESS_TEMPLATE_CUSTOM', 4                       );

include_once( ABSPATH . 'wp-admin/includes/plugin.php' );
require_once( plugin_dir_path( __FILE__ ) . 'include/class_easymap_util.inc.php' );
require_once( plugin_dir_path( __FILE__ ) . 'include/easymap-options.inc.php' );

class EasyMap {
    public static $instance = null;
    protected $Utility;                                        // @since 1.0.1
    protected $easymap_plugin_version;                         // @since 1.0.0
    protected $easymap_have_scfa;                              // @since 1.0.0
    protected int $easymap_icon_style;                         // @since 1.0.0
    protected $easymap_locale;                                 // @since 1.0.0
    protected $easymap_tz_string;                              // @since 1.0.0
    protected $easymap_did_map_shortcode;                      // @since 1.0.0
    protected $easymap_templates;                              // @since 1.0.0
    protected $easymap_form_tab;                               // @since 1.0.0
    protected $easymap_import_tab = 'easymap-locations-import-json';
    protected $easymap_import_notice = '';
    protected $EasyMap_Templates_ID;                           // @since 1.0.1

    protected $easymap_location_list;                          // @since 1.0.0
    protected $easymap_map_provider;
    protected $easymap_google_disable_notifications;           // @since 1.0.0
    protected $easymap_google_geodata_api_key;                 // @since 1.0.0
    protected $easymap_google_geocoding_api_key;
    protected $easymap_google_default_marker_color;            // @since 1.0.0

    protected $easymap_google_language;                        // @since 1.0.0
    protected $easymap_google_region;                          // @since 1.0.0
    protected $easymap_google_country;                         // @since 1.0.0
    protected $easymap_google_start_lng;                       // @since 1.0.0
    protected $easymap_google_start_lat;                       // @since 1.0.0
    protected $easymap_google_start_zoom;                      // @since 1.0.0
    protected $easymap_google_show_poi;                        // @since 1.0.0
    protected $easymap_google_show_transit;                    // @since 1.0.0
    protected $easymap_google_show_landscape;                  // @since 1.0.0
    protected $easymap_google_show_typeselector;               // @since 1.0.0
    protected $easymap_google_show_fullscreen;                 // @since 1.1.0
    protected $easymap_google_show_streetview;                 // @since 1.1.0
    protected $easymap_google_greedy_control;                  // @since 1.1.0
    protected $easymap_google_marker_animation;                // @since 1.0.0
    protected $easymap_google_marker_hovereffect;              // @since 1.0.0
    protected $easymap_settings_remove;                        // @since 1.0.0
    protected $easymap_google_marker_address_template;         // @since 1.0.0
    protected $easymap_google_marker_address_data;             // @since 1.0.0

    public static function getInstance( string $version = '' )
    {
        null === self::$instance AND self::$instance = new self( $version );
        return( self::$instance );
    }
    /**
     * Start me up ...
     */
    public function __construct( string $version = '' ) {
        if ( empty( $version ) ) {
            if ( defined( 'EASYMAP_VERSION' ) ) {
                $this->easymap_plugin_version = EASYMAP_VERSION;
            } else {
                $this->easymap_plugin_version = '1.0.0';
            }
        } else {
            $this->easymap_plugin_version = $version;
        }
        // Our templates
        $this->EasyMap_Templates_ID = array(
            EASYMAP_ADDRESS_TEMPLATE_EU,
            EASYMAP_ADDRESS_TEMPLATE_UK,
            EASYMAP_ADDRESS_TEMPLATE_US,
            EASYMAP_ADDRESS_TEMPLATE_CUSTOM
            );
        // Utilities
        $this->Utility = EasyMap_Utility::getInstance();
        $this->easymap_form_tab = $this->easymap_validate_setting( get_option( 'easymap-form-tab' ), 'tab' );
        $this->easymap_did_map_shortcode = false;
        // Figure out our locale
        $this->easymap_tz_string = get_option( 'timezone_string', '!*!' );
        $wp_charset = get_bloginfo( 'charset' );
        if ( empty( $wp_charset ) ) {
            $wp_charset = 'UTF-8';
        }
        $wp_lang = get_bloginfo( 'language' );
        if ( empty( $wp_lang ) ) {
            $wp_lang = 'en_US';
        }
        $this->easymap_locale = $wp_lang . '.' . $wp_charset;

        // Make sure we notify about missing mbstring
        if ( ! $this->Utility->x_have_mbstring() ) {
            add_action( 'admin_notices', [$this, 'easymap_admin_alert_missing_mbstring'] );
        }
        // See if Shortcodes for Font Awesome (SCFA) is present
        if ( is_plugin_active( 'shortcodes-for-font-awesome/scfa.php' ) ) {
            $this->easymap_have_scfa = true;
            $this->easymap_icon_style = (int)EASYMAP_ICONSTYLE_FA;
        } else {
            $this->easymap_have_scfa = false;
            $this->easymap_icon_style = (int)EASYMAP_ICONSTYLE_DASHICONS;
        }
        /*
        $this->easymap_have_scfa = false;
        $this->easymap_icon_style = (int)EASYMAP_ICONSTYLE_DASHICONS;
        */
        // Configuration
        // Fetch options and setup defaults
        // ..Location list (stored as WordPress option)
        $locations = get_option( 'easymap-location-list' );
        $locations = is_string( $locations ) ? json_decode( $locations, true, 3 ) : null;
        $this->easymap_location_list = $this->easymap_load_locations( $locations );
        // ..Google Maps
        $this->easymap_google_disable_notifications = $this->easymap_option_enabled( 'easymap-google-disable-notifications' );
        $browser_key = get_option( 'easymap-google-geodata-api-key', '' );
        $this->easymap_google_geodata_api_key = $this->easymap_validate_setting( $browser_key, 'key' ) ?: '';
        $provider = $this->easymap_validate_setting( get_option( 'easymap-map-provider' ), 'provider' );
        $this->easymap_map_provider = $provider ?: 'google';
        $server_key = get_option( 'easymap-google-geocoding-api-key', $browser_key );
        $this->easymap_google_geocoding_api_key = $this->easymap_validate_setting( $server_key, 'key' ) ?: '';
        if ( 'google' === $this->easymap_map_provider && '' === $this->easymap_google_geodata_api_key && ! $this->easymap_google_disable_notifications ) {
            add_action( 'admin_notices', [$this, 'easymap_admin_alert_missing_google_geodata_apikey'] );
        }
        $this->easymap_google_default_marker_color = get_option( 'easymap-google-default-marker-color', null );
        if ( $this->easymap_google_default_marker_color === null || empty( $this->easymap_google_default_marker_color ) ) {
            $this->easymap_google_default_marker_color = EASYMAP_DEFAULT_MARKER_COLOR;
        }
        $this->easymap_google_language = $this->easymap_validate_setting( get_option( 'easymap-google-language', '' ), 'locale' ) ?: $wp_lang;
        $this->easymap_google_region = $this->easymap_validate_setting( get_option( 'easymap-google-region', '' ), 'locale' ) ?: 'EU';
        $this->easymap_google_country = $this->easymap_validate_setting( get_option( 'easymap-google-country', '' ), 'country' ) ?: '';
        $this->easymap_google_start_lat = $this->easymap_coordinate( get_option( 'easymap-google-start-lat', '' ), 90 );
        $this->easymap_google_start_lng = $this->easymap_coordinate( get_option( 'easymap-google-start-lng', '' ), 180 );
        $this->easymap_google_start_zoom = $this->easymap_validate_setting( get_option( 'easymap-google-start-zoom', '' ), 'zoom' );
        $this->easymap_google_show_poi = $this->easymap_option_enabled( 'easymap-google-show-poi' );
        $this->easymap_google_show_transit = $this->easymap_option_enabled( 'easymap-google-show-transit' );
        $this->easymap_google_show_landscape = $this->easymap_option_enabled( 'easymap-google-show-landscape' );
        $this->easymap_google_show_typeselector = $this->easymap_option_enabled( 'easymap-google-show-typeselector' );
        $this->easymap_google_show_fullscreen = $this->easymap_option_enabled( 'easymap-google-show-fullscreen' );
        $this->easymap_google_show_streetview = $this->easymap_option_enabled( 'easymap-google-show-streetview' );
        $this->easymap_google_greedy_control = $this->easymap_option_enabled( 'easymap-google-greedy-control' );
        $this->easymap_google_marker_animation = $this->easymap_option_enabled( 'easymap-google-marker-animation' );
        $this->easymap_google_marker_hovereffect = $this->easymap_option_enabled( 'easymap-google-marker-hovereffect' );
        $this->easymap_settings_remove = $this->easymap_option_enabled( 'easymap-settings-remove' );
        $template = get_option( 'easymap-google-marker-address-template', EASYMAP_ADDRESS_TEMPLATE_EU );
        $this->easymap_google_marker_address_template = $this->easymap_validate_setting( $template, 'template_id' ) ?: EASYMAP_ADDRESS_TEMPLATE_EU;
        $template_data = get_option( 'easymap-google-marker-address-data', '' );
        if ( is_array( $template_data ) && count( $template_data ) === count( array_filter( $template_data, 'is_string' ) ) ) {
            $template_data = implode( '{br}', $template_data );
        }
        $this->easymap_google_marker_address_data = is_string( $template_data ) ? wp_kses_post( $template_data ) : '';
        if ( '' === $this->easymap_google_marker_address_data ) {
            $this->easymap_google_marker_address_data = $this->easymap_template_to_data( (int)$this->easymap_google_marker_address_template );
        }
        add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), [$this, 'easymap_settings_link'] );
    }

    protected function easymap_option_enabled( string $name ) : bool {
        return( '1' === $this->easymap_validate_setting( get_option( $name ), 'toggle' ) );
    }

    protected function easymap_setup_templates() {
        $this->easymap_templates = array();
        foreach( $this->EasyMap_Templates_ID as $k => $v) {
            $template_data = $this->easymap_template_to_data( $v );
            switch( $v ) {
                case EASYMAP_ADDRESS_TEMPLATE_EU:
                case EASYMAP_ADDRESS_TEMPLATE_UK:
                case EASYMAP_ADDRESS_TEMPLATE_US:
                    $template_name = __( 'Address template', 'easymap' ) . ' #' . $v;
                    break;
                case EASYMAP_ADDRESS_TEMPLATE_CUSTOM:
                    $template_name = __( 'Custom template', 'easymap' );
                    break;
            }// switch
            $this->easymap_templates[$v] = array(
                'id' => $v,
                'name' => $template_name,
                'data' => $template_data,
            );
        }
    }
    /**
     * Create empty location record.
     *
     * Create empty location record with reasonable value, possibly apply defaults.
     *
     * @since 1.0.0
     */
    protected function easymap_init_location( $add_defaults ) : array {
        $arec = array( 'id'  => -1,
                       'al'  => '',   // Alias
                       'na'  => '',   // Name
                       'co'  => '',   // Color (#hhhhhh)
                       'sa'  => '',   // Street address
                       'sn'  => '',   // Street number
                       'ci'  => '',   // City
                       'st'  => '',   // State
                       'pc'  => '',   // Postal code
                       'ph'  => '',   // Phone
                       'em'  => '',   // E-mail
                       'ws'  => '',   // Website
                       'no'  => '',   // Notes
                       'la'  => '',   // Latitude
                       'lo'  => '',   // Longitude
                       'ma'  => '',   // Marker (alias/id)
                       'ac'  => false,// Active
                       );
        if ( $add_defaults ) {
            $arec['co'] = $this->easymap_google_default_marker_color;
            $arec['ac'] = true;
        }
        return( $arec );
    }
    /**
     * Setup template data based on template type.
     *
     * @since 1.0.0
     */
    protected function easymap_template_to_data( int $template_type ) : string {
        switch( $template_type ) {
            case EASYMAP_ADDRESS_TEMPLATE_EU:
                $rs = '{streetname} {streetnumber}{br}' .
                      '{postalcode} {city}{br}' .
                      '{state}';
                break;
            case EASYMAP_ADDRESS_TEMPLATE_UK:
                $rs = '{streetnumber} {streetname}{br}' .
                      '{city}{br}' .
                      '{state}{br}' .
                      '{postalcode}';
                break;
            case EASYMAP_ADDRESS_TEMPLATE_US:
                $rs = '{streetnumber} {streetname}{br}' .
                      '{city}, {state} {postalcode}';
                break;
            case EASYMAP_ADDRESS_TEMPLATE_CUSTOM:
                $rs = $this->easymap_google_marker_address_data ?? '';
                break;
            default:
                $rs = '';
                break;
        }// switch
        return( $rs );

    }
    /**
     * Add link to EasyMap settings in plugin list.
     *
     * @since 1.0.0
     */
    public function easymap_settings_link( array $links ) {
        $our_link = '<a href ="' . esc_url( admin_url('admin.php') . '?page=' . 'easymap' ) . '">' .
                                   esc_html__( 'Settings ', 'easymap' ) . '</a>';
        array_unshift( $links, $our_link );
        return ( $links );
    }
    /**
     * Display admin alerts.
     *
     * Display various admin alerts like missing configuration options, etc.
     *
     * @since 1.0.0
     */
    public function easymap_admin_alert_missing_mbstring() {
        echo '<div class="notice notice-error"><br/>'.
             '<p>' . wp_kses_post( $this->easymap_make_icon_html( 'errornotice' ) ) . '&nbsp;' .
             'EasyMap' . ': ' .
             esc_html__( 'mbstring-extensions are missing, contact server administrator to enable them', 'easymap' ) .
             '!' .
             '<br/><br/></p>';
        echo '</div>';
    }
    public function easymap_admin_alert_missing_google_geodata_apikey() {
        echo '<div class="notice notice-error"><br/>'.
             '<p>' . wp_kses_post( $this->easymap_make_icon_html( 'errornotice' ) ) . '&nbsp;' .
             'EasyMap' . ': ' .
             esc_html__( 'Configure a Google Maps API key or choose OpenStreetMap in EasyMap settings.', 'easymap' ) .
             '<br/><br/></p>';
        echo '</div>';
    }
    /**
     * Fetch filemtime() of file and return it.
     *
     * Fetch filemtime() of $filename and return it, upon error, plugin_version
     * is returned instead. This could possibly simply return plugin_version in
     * production.
     *
     * @since  1.0.0
     * @param  string $filename The file for which we want filemtime()
     * @return string
     */
    protected function easymap_resource_mtime( $filename ) {
        $filetime = @ filemtime( $filename );
        if ( $filetime === false ) {
            $filetime = $this->easymap_plugin_version;
        }
        return ( $filetime );
    }
    /**
     * Setup admin CSS
     *
     * @since 1.0.0
     */
    public function easymap_setup_admin_css( string $hook_suffix ) {
        if ( ! in_array( $hook_suffix, ['toplevel_page_easymap', 'easymap_page_easymap-locations', 'easymap_page_easymap-import', 'easymap_page_easymap-export'], true ) ) {
            return;
        }

        wp_enqueue_style( EASYMAP_PLUGINNAME_SLUG, plugin_dir_url( __FILE__ ) . 'css/easymap-admin.css',
                          array(),
                          $this->easymap_resource_mtime( dirname(__FILE__) . '/css/easymap-admin.css' ), 'all' );
        wp_enqueue_script( EASYMAP_PLUGINNAME_SLUG,
                           plugin_dir_url( __FILE__ ) . 'js/easymap-admin.js',
                           array(),
                           $this->easymap_resource_mtime( dirname( __FILE__ ) . '/js/easymap-admin.js' ),
                           true );
    }
    /**
     * Setup public CSS
     *
     * @since 1.0.0
     */
    public function easymap_setup_public_css() {
        wp_enqueue_style( EASYMAP_PLUGINNAME_SLUG, plugin_dir_url( __FILE__ ) . 'css/easymap-public.css',
                          array(),
                          $this->easymap_resource_mtime( dirname(__FILE__).'/css/easymap-public.css' ),
                          'all' );
        if ( @ filesize( dirname( __FILE__ ) . '/css/easymap-public-custom.css' ) !== false ) {
            // Enqueue custom CSS for front-end if it exists and size >0
            wp_enqueue_style( EASYMAP_PLUGINNAME_SLUG . '-Custom', plugin_dir_url( __FILE__ ) . 'css/easymap-public-custom.css',
                              array( EASYMAP_PLUGINNAME_SLUG ),
                              $this->easymap_resource_mtime( dirname( __FILE__ ) . '/css/easymap-public-custom.css' ),
                              'all' );
        }
    }
    /**
     * Generate HTML for inline icons
     *
     * Generate HTML for inline icons. We give them "human aliases" here, and
     * generate the appropriate output based on settings such as if Font Awesome
     * is to be used, etc.
     *
     * @since    1.0.0
     *
     * @param    string $icon_name The icon's "human" name
     * @param    string $add_class Additional class="" we want to add
     * @param    string $add_title title="" we want to add
     *
     * @return   string
     */
    protected function easymap_make_icon_html( string $icon_name, string $add_class = '', string $add_title = '' ) {
        if ( ! empty( $add_class ) ) {
            $add_class = ' ' . esc_attr( trim( $add_class ) ) . '"';
        } else {
            $add_class = '"';
        }
        if ( ! empty( $add_title ) ) {
            $add_title = ' title="' . esc_attr( trim( $add_title ) ) . '"';
        }
        switch( $icon_name ) {
            case 'itemchecked':// Not technically an icon here
                switch( $this->easymap_icon_style ) {
                    case EASYMAP_ICONSTYLE_FA: $html = 'fas fa-check-square'; break;
                    default: $html = 'dashicons dashicons-cloud-saved'; break;
                }
                break;
            case 'itemunchecked':// Not technically an icon here
                switch( $this->easymap_icon_style ) {
                    case EASYMAP_ICONSTYLE_FA: $html = 'far fa-square'; break;
                    default: $html = 'dashicons dashicons-cloud'; break;
                }
                break;
            case 'errornotice':
                switch( $this->easymap_icon_style ) {
                    case EASYMAP_ICONSTYLE_FA: $html = '<span class="fas fa-exclamation-triangle' . $add_class . $add_title . '></span>'; break;
                    default: $html = '<span class="dashicons dashicons-flag' . $add_class . $add_title . ' style="font-size:24px;"></span>'; break;
                }
                break;
            case 'appicon':
                switch( $this->easymap_icon_style ) {
                    case EASYMAP_ICONSTYLE_FA: $html = '<span class="fas fa-map-marked-alt' . $add_class . $add_title . '></span>'; break;
                    default: $html = '<span class="dashicons dashicons-location-alt' . $add_class . $add_title . ' style="font-size:30px;"></span>'; break;
                }
                break;
            case 'mapmarker':
                switch( $this->easymap_icon_style ) {
                    case EASYMAP_ICONSTYLE_FA: $html = '<span class="fas fa-map-marker' . $add_class . $add_title . '></span>'; break;
                    default: $html = '<span class="dashicons dashicons-location' . $add_class . $add_title . ' style="font-size:30px;"></span>'; break;
                }
                break;
            case 'homefolder':
                switch( $this->easymap_icon_style ) {
                    case EASYMAP_ICONSTYLE_FA: $html = '<span class="fas fa-home' . $add_class . $add_title . '></span>'; break;
                    default: $html = '<span class="dashicons dashicons-admin-home' . $add_class . $add_title . '></span>'; break;
                }
                break;
            case 'upfolder':
                switch( $this->easymap_icon_style ) {
                    case EASYMAP_ICONSTYLE_FA: $html = '<span class="fas fa-arrow-up' . $add_class . $add_title . '></span>'; break;
                    default: $html = '<span class="dashicons dashicons-arrow-up-alt2' . $add_class . $add_title . '></span>'; break;
                }
                break;
            case 'folder':
                switch( $this->easymap_icon_style ) {
                    case EASYMAP_ICONSTYLE_FA: $html = '<span class="fas fa-folder' . $add_class . $add_title . '></span>'; break;
                    default: $html = '<span class="dashicons dashicons-open-folder' . $add_class . $add_title . '></span>'; break;
                }
                break;
            case 'trashfile':
                switch( $this->easymap_icon_style ) {
                    case EASYMAP_ICONSTYLE_FA: $html = '<span class="fas fa-trash-alt fa-xs' . $add_class . $add_title . '></span>'; break;
                    default: $html = '<span class="dashicons dashicons-trash' . $add_class . $add_title . '></span>'; break;
                }
                break;
            case 'copy':
                switch( $this->easymap_icon_style ) {
                    case EASYMAP_ICONSTYLE_FA: $html = '<span class="far fa-copy' . $add_class . $add_title . ' style="vertical-align:middle;"></span>'; break;
                    default: $html = '<span class="dashicons dashicons-admin-page' . $add_class . $add_title . ' style="vertical-align:middle;"></span>'; break;
                }
                break;
            case 'greencheck':
                switch( $this->easymap_icon_style ) {
                    case EASYMAP_ICONSTYLE_FA: $html = '<span class="fas fa-check' . $add_class . $add_title . ' style="font-size:14px;margin-left:4px;vertical-align:middle;color:green;"></span>'; break;
                    default: $html = '<span class="dashicons dashicons-yes' . $add_class . $add_title . ' style="font-size:20px;vertical-align:middle;color:green;"></span>'; break;
                }
                break;
             default:
                $html = '';
                break;
        }
        return( $html );
    }
    /**
     * Output plugin title, with possible add-on
     *
     * @since    1.0.0
     */
    public function easymap_page_header( string $add_on_string = '', bool $return_html = false) {
        $html = '<h2>' . $this->easymap_make_icon_html( 'appicon' ). '&nbsp;' . esc_html( 'EasyMap' );
        if ( strlen( $add_on_string ) > 0 ) {
            $html .= ':&nbsp;' . $add_on_string;
        }
        $html .= '</h2>';
        if ( $return_html ) {
            return( $html );
        }
        echo wp_kses_post( $html );
    }
    /**
     * Setup WordPress admin menu.
     *
     * Create menu entry for WordPress, only if 'administrator' role.
     *
     * @since  1.0.0
     */
    public function easymap_menu() {
        if ( ! is_admin( ) || ! is_user_logged_in() || ! current_user_can( 'administrator' ) )  {
            return;
        }
        // Add our menu entry (stand-alone menu)
        add_menu_page( esc_html__( 'EasyMap', 'easymap' ),
                       esc_html__( 'EasyMap', 'easymap' ),
                       'manage_options',
                       EASYMAP_PLUGINNAME_SLUG,
                       [ $this, 'easymap_admin_page' ],
                       'dashicons-location-alt'
                       // $position
                       //
                     );
        // The first sub-menu page is a "duplicate" of the parent, because ...
        add_submenu_page ( EASYMAP_PLUGINNAME_SLUG,
                           esc_html__( 'EasyMap', 'easymap' ),
                           esc_html__( 'Settings', 'easymap' ),
                           'manage_options',
                           EASYMAP_PLUGINNAME_SLUG,
                           [ $this, 'easymap_admin_page'] );
        // Add actual sub-menu items
        add_submenu_page ( EASYMAP_PLUGINNAME_SLUG,
                           esc_html__( 'EasyMap', 'easymap' ) . ' - '.esc_html__( 'Locations', 'easymap' ),
                           esc_html__( 'Locations', 'easymap' ),
                           'manage_options',
                           EASYMAP_LOCATION_LIST_PAGE_NAME,
                           [ $this, 'easymap_admin_locations'] );
        add_submenu_page ( EASYMAP_PLUGINNAME_SLUG,
                           esc_html__( 'EasyMap', 'easymap' ) . ' - '.esc_html__( 'Export various data', 'easymap' ),
                           esc_html__( 'Export', 'easymap' ),
                           'manage_options',
                           EASYMAP_PLUGINNAME_SLUG. '-export',
                           [ $this, 'easymap_admin_export'] );
        $import_hook = add_submenu_page ( EASYMAP_PLUGINNAME_SLUG,
                           esc_html__( 'EasyMap', 'easymap' ) . ' - '.esc_html__( 'Import external data', 'easymap' ),
                           esc_html__( 'Import', 'easymap' ),
                           'manage_options',
                           EASYMAP_PLUGINNAME_SLUG. '-import',
                           [ $this, 'easymap_admin_import'] );
        if ( $import_hook ) {
            add_action( 'load-' . $import_hook, [$this, 'easymap_process_import'] );
        }
    }
    /**
     * Setup WordPress admin options page.
     *
     * Create menu entry for WordPress, only if 'administrator' role.
     *
     * @since  1.0.0
     */
    public function easymap_admin_page() {
        if ( ! is_admin( ) || ! is_user_logged_in() || ! current_user_can( 'administrator' ) )  {
            return;
        }
        //
        $html = '';
        if ( empty( $this->easymap_form_tab ) ) {
            $this->easymap_form_tab = 'googlemaps';
        }
        // Output configuration options$action
        $tab_header = '<div class="wrap">';
            $tab_header .= '<h1>' . wp_kses_post( $this->easymap_make_icon_html( 'appicon' ) ) . '&nbsp;&nbsp;' . esc_html( 'EasyMap' ) . '</h1>';
            $tab_header .= '<p>' . esc_html__( 'These settings allow general configuration of EasyMap', 'easymap' ) . '</p>';
            $tab_header .= '<nav class="nav-tab-wrapper">';
            $tab_header .= '<a data-toggle="easymap-googlemaps" href="#googlemaps" class="easymap-tab nav-tab">' . esc_html__( 'Maps', 'easymap' ) . '</a>';
            $tab_header .= '<a data-toggle="easymap-templates" href="#templates" class="easymap-tab nav-tab">' . esc_html__( 'Templates', 'easymap' ) . '</a>';
            $tab_header .= '<a data-toggle="easymap-shortcode" href="#shortcode" class="easymap-tab nav-tab">[' . esc_html__( 'shortcode', 'easymap' ) . ']</a>';
            $tab_header .= '<a data-toggle="easymap-about" href="#about" class="easymap-tab nav-tab">' . esc_html__( 'About', 'easymap' ) . '</a>';
            $tab_header .= '</nav>';

            $html .= '<form method="post" action="options.php">';
            $html .= '<input type="hidden" name="easymap-form-tab" id="easymap-form-tab" value="' . esc_attr( $this->easymap_form_tab ) . '" />';
            $html .= '<div class="tab-content">';
            $html .= '<div class="easymap-config-header">';
            $html .= '<div id="easymap-googlemaps" class="easymap-tab-content easymap-is-hidden">';
            ob_start();
            settings_fields( 'easymap' );
            echo '<table class="form-table" role="presentation">';
                 do_settings_fields( 'easymap', 'easymap-settings' );
            echo '</table>';
            $html .= ob_get_contents();
            ob_end_clean();
            $html .= '</div>';//easymap-googlemaps
            $html .= '<div id="easymap-templates" class="easymap-tab-content easymap-is-hidden">';
            ob_start();
            settings_fields( 'easymap' );
            echo '<table class="form-table" role="presentation">';
                 do_settings_fields( 'easymap', 'easymap-templates' );
            echo '</table>';
            echo '<div id="easymap-template-sample">';
            echo '<h3>' . esc_html__( 'Sample address output', 'easymap' ) . '</h3>';
            echo '<div id="easymap-template-sample-container">';
            echo '<div id="easymap-template-address">';
            echo 'Sample address';
            echo '</div>';
            echo '<div id="easymap-template-display">';
            echo '</div>';
            echo '</div>';
            echo '</div>';
            $html .= ob_get_contents();
            ob_end_clean();
            $html .= '</div>';//easymap-templates
            $html .= '<div id="easymap-shortcode" class="easymap-tab-content easymap-is-hidden">' .
                     '<p>' . esc_html__( 'Add one EasyMap shortcode per page or post. Choose the provider on the Maps tab.', 'easymap' ) . '</p>' .
                     '<h3>' . esc_html__( 'OpenStreetMap and Google Maps', 'easymap' ) . '</h3>' .
                     '<p>' . esc_html__( 'Show all active locations with coordinates.', 'easymap' ) . '</p>' .
                     '<pre><code>[easymap_map /]</code></pre>' .
                     '<p>' . esc_html__( 'With no markers, the map uses the configured starting position or defaults to a world view.', 'easymap' ) . '</p>' .
                     '<p>' . esc_html__( 'Show selected locations by ID or alias. Replace the sample IDs and aliases with your own.', 'easymap' ) . '</p>' .
                     '<pre><code>[easymap_map markers="3,library" /]</code></pre>' .
                     '<p>' . esc_html__( 'Set the starting zoom from 1 to 18.', 'easymap' ) . '</p>' .
                     '<pre><code>[easymap_map zoom="12" /]</code></pre>' .
                     '<h3>' . esc_html__( 'Google Maps only', 'easymap' ) . '</h3>' .
                     '<p>' . esc_html__( 'Hide points of interest and transit labels.', 'easymap' ) . '</p>' .
                     '<pre><code>[easymap_map poi="0" transit="0" /]</code></pre>' .
                     '<p><code>poi</code>, <code>transit</code>, <code>landscape</code>, <code>fullscreen</code>, <code>streetview</code>, <code>greedy</code></p>' .
                     '<p>' . esc_html__( 'Use 1 to enable an option or 0 to disable it.', 'easymap' ) . '</p>';
            $html .= '</div>';// easymap-shortcode
            $html .= '<div id="easymap-about" class="easymap-tab-content easymap-is-hidden">'.
                     '<p>'  . esc_html__( 'Thank you for installing', 'easymap' ) .' ' . 'EasyMap' . '!' . ' '.
                     esc_html__( 'This WordPress plugin provides geolocation services for WordPress and certain types of service providers', 'easymap' ) .
                     '</p>';
            $html .= '<div class="easymap-config-section">'.
                      '<p>'  . '<img class="easymap-wps-logo" alt="" src="' . plugin_dir_url( __FILE__ ) . 'img/webbplatsen_logo.png" />' .
                               esc_html__( 'Commercial support and customizations for this plugin is available from', 'easymap' ) .
                               ' <a class="easymap-ext-link" href="https://webbplatsen.se" target="_blank">WebbPlatsen i Sverige AB</a> '.
                               esc_html__('in Stockholm, Sweden. We speak Swedish and English', 'easymap' ) . ' :-)' .
                               '<br/><br/>' .
                               esc_html__( 'The plugin is written by Joaquim Homrighausen and sponsored by WebbPlatsen i Sverige AB.', 'easymap' ) .
                      '<br/><br/>' .
                               esc_html__( 'If you find this plugin useful, the author is happy to receive a donation, good review, or just a kind word.', 'easymap' ) . ' ' .
                               esc_html__( 'If there is something you feel to be missing from this plugin, or if you have found a problem with the code or a feature, please do not hesitate to reach out to', 'easymap' ) .
                                           ' <a class="easymap-ext-link" href="mailto:support@webbplatsen.se">support@webbplatsen.se</a>' . ' '.
                               esc_html__( 'There is more documentation available at', 'easymap' ) . ' ' .
                                           '<a class="easymap-ext-link" target="_blank" href="https://code.webbplatsen.net/documentation/easymap/">'.
                                           'code.webbplatsen.net/documentation/easymap/</a>' .
                      '</p>'.
                      '<p style="margin-top:20px;">' .
                          '<h3>' . esc_html__( 'Other plugins', 'easymap' ) . '</h3>' .
                          '<p class="cb2fa-row">' .
                              '<a href="https://wordpress.org/plugins/fail2wp" target="_blank" class="easymap-ext-link">Fail2WP</a>' .
                              '<br/>' .
                              esc_html__( 'Security plugin that provides integration with fail2ban and many other security features for WordPress', 'easymap' ) . '.' .
                          '</p>' .
                          '<p class="easymap-row">' .
                              '<a href="https://wordpress.org/plugins/cloudbridge-mattermost" target="_blank" class="easymap-ext-link">Cloudbridge Mattermost</a>' .
                              '<br/>' .
                              esc_html__( 'Plugin that provides integration with Mattermost, including notifications and OAuth2 authentication', 'easymap' ) . '.' .
                          '</p>' .
                          '<p class="easymap-row">' .
                              '<a href="https://wordpress.org/plugins/cloudbridge-2fa" target="_blank" class="easymap-ext-link">Cloudbridge 2FA</a>' .
                              '<br/>' .
                              esc_html__( 'Plugin that provides uncomplicated 2FA protection', 'easymap' ) . '.' .
                          '</p>' .
                      '</p>' .
                      '</div>';
            $html .= '</div>';// easymap-about
            ob_start();
            submit_button();
            $html .= ob_get_contents();
            ob_end_clean();
            $html .= '</div>';
            $html .= '</div>'; // tab-content
            $html .= '</form>';
        $html .= '</div>'; // wrap
        //
        settings_errors();
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped values and Settings API markup.
        echo $tab_header . $html;
    }
    /**
     * Display settings.
     *
     * @since  1.0.0
     */
    public function easymap_settings() {
        if ( ! is_admin( ) || ! is_user_logged_in() || ! current_user_can( 'administrator' ) )  {
            return;
        }
        $this->easymap_setup_templates();
        add_settings_section( 'easymap-settings', '', false, 'easymap' );
          add_settings_field( 'easymap-map-provider', esc_html__( 'Map provider', 'easymap' ), [$this, 'easymap_setting_map_provider'], 'easymap', 'easymap-settings', ['label_for' => 'easymap-map-provider'] );
          add_settings_field( 'easymap-google-disable-notifications', esc_html__( 'Disable notifications', 'easymap' ), [$this, 'easymap_setting_google_disable_notifications'], 'easymap', 'easymap-settings', ['label_for' => 'easymap-google-disable-notifications', 'class' => 'easymap-google-only'] );
          add_settings_field( 'easymap-google-geodata-api-key', esc_html__( 'Google Maps API key', 'easymap' ), [$this, 'easymap_setting_google_geodata_api_key'], 'easymap', 'easymap-settings', ['label_for' => 'easymap-google-geodata-api-key', 'class' => 'easymap-google-only'] );
          add_settings_field( 'easymap-google-geocoding-api-key', esc_html__( 'Google Geocoding API key', 'easymap' ), [$this, 'easymap_setting_google_geocoding_api_key'], 'easymap', 'easymap-settings', ['label_for' => 'easymap-google-geocoding-api-key', 'class' => 'easymap-google-only'] );
          add_settings_field( 'easymap-google-language', esc_html__( 'Localization', 'easymap' ), [$this, 'easymap_setting_google_language'], 'easymap', 'easymap-settings', ['label_for' => 'easymap-google-language', 'class' => 'easymap-google-only'] );
          add_settings_field( 'easymap-google-region', esc_html__( 'Region', 'easymap' ), [$this, 'easymap_setting_google_region'], 'easymap', 'easymap-settings', ['label_for' => 'easymap-google-region', 'class' => 'easymap-google-only'] );
          add_settings_field( 'easymap-google-country', esc_html__( 'Country', 'easymap' ), [$this, 'easymap_setting_google_country'], 'easymap', 'easymap-settings', ['label_for' => 'easymap-google-country', 'class' => 'easymap-google-only'] );
          add_settings_field( 'easymap-google-start-lat', esc_html__( 'Starting position', 'easymap' ), [$this, 'easymap_setting_google_start_pos'], 'easymap', 'easymap-settings', ['label_for' => 'easymap-google-start-lat'] );
          add_settings_field( 'easymap-google-start-lng', '', [$this, 'easymap_setting_no_output'], 'easymap', 'easymap-settings', array( 'class' => 'easymap-is-hidden' ) );
          add_settings_field( 'easymap-google-start-zoom', esc_html__( 'Initial zoom', 'easymap' ), [$this, 'easymap_setting_google_start_zoom'], 'easymap', 'easymap-settings', ['label_for' => 'easymap-google-start-zoom'] );
          add_settings_field( 'easymap-google-show-poi', esc_html__( 'Map features', 'easymap' ), [$this, 'easymap_setting_google_features'], 'easymap', 'easymap-settings', ['label_for' => 'easymap-google-show-poi', 'class' => 'easymap-google-only'] );
          add_settings_field( 'easymap-google-show-transit', '', [$this, 'easymap_setting_no_output'], 'easymap', 'easymap-settings', array( 'class' => 'easymap-is-hidden' ) );
          add_settings_field( 'easymap-google-show-landscape', '', [$this, 'easymap_setting_no_output'], 'easymap', 'easymap-settings', array( 'class' => 'easymap-is-hidden' ) );
          add_settings_field( 'easymap-google-show-typeselector', '', [$this, 'easymap_setting_no_output'], 'easymap', 'easymap-settings', array( 'class' => 'easymap-is-hidden' ) );
          add_settings_field( 'easymap-google-show-fullscreen', '', [$this, 'easymap_setting_no_output'], 'easymap', 'easymap-settings', array( 'class' => 'easymap-is-hidden' ) );
          add_settings_field( 'easymap-google-show-streetview', '', [$this, 'easymap_setting_no_output'], 'easymap', 'easymap-settings', array( 'class' => 'easymap-is-hidden' ) );
          add_settings_field( 'easymap-google-greedy-control', '', [$this, 'easymap_setting_no_output'], 'easymap', 'easymap-settings', array( 'class' => 'easymap-is-hidden' ) );
          add_settings_field( 'easymap-google-marker-animation', esc_html__( 'Bouncing markers', 'easymap' ), [$this, 'easymap_setting_google_marker_animation'], 'easymap', 'easymap-settings', ['label_for' => 'easymap-google-marker-animation', 'class' => 'easymap-google-only'] );
          add_settings_field( 'easymap-google-marker-hovereffect', esc_html__( 'Hover color switch', 'easymap' ), [$this, 'easymap_setting_google_marker_hover'], 'easymap', 'easymap-settings', ['label_for' => 'easymap-google-marker-hovereffect', 'class' => 'easymap-google-only'] );
          add_settings_field( 'easymap-settings-remove', esc_html__( 'Remove settings', 'easymap' ), [$this, 'easymap_setting_remove'], 'easymap', 'easymap-settings', ['label_for' => 'easymap-settings-remove'] );
        add_settings_section( 'easymap-templates', '', false, 'easymap' );
          add_settings_field( 'easymap-google-marker-address-template', esc_html__( 'Address template', 'easymap' ), [$this, 'easymap_setting_google_marker_address_template'], 'easymap', 'easymap-templates', ['label_for' => 'easymap-google-marker-address-template'] );
          add_settings_field( 'easymap-google-marker-address-data', esc_html__( 'Custom template data', 'easymap' ), [$this, 'easymap_setting_google_marker_address_data'], 'easymap', 'easymap-templates', ['label_for' => 'easymap-google-marker-address-data'] );
          /*add_settings_field( 'easymap-google-default-marker-color', esc_html__( 'Default Marker color', 'easymap' ), [$this, 'easymap_setting_google_marker_color'], 'easymap', 'easymap-settings', ['label_for' => 'easymap-google-default-marker-color'] );*/
          // add Enable geolocation checkbox
          // add Map containter width,min-width,max-width, three fields, can be empty
          // add Map container height,min-height,max-height, three fields, can be empty
        foreach ( easymap_options() as $name => $type ) {
            register_setting( 'easymap', $name, [
                'type' => 'string',
                'sanitize_callback' => function ( $value ) use ( $name, $type ) {
                    $value = $this->easymap_validate_setting( $value, $type );
                    if ( false !== $value ) {
                        return( $value );
                    }
                    add_settings_error( $name, 'easymap-invalid-setting', __( 'Invalid setting value', 'easymap' ) );
                    return( get_option( $name, '' ) );
                },
            ] );
        }
    }

    protected function easymap_validate_setting( $value, string $type ) {
        if ( 'toggle' === $type ) {
            if ( in_array( $value, [null, false, '', '0', 0], true ) ) {
                return( '0' );
            }
            return( in_array( $value, [true, '1', 1], true ) ? '1' : false );
        }
        if ( ! is_scalar( $value ) || is_bool( $value ) ) {
            return( false );
        }
        $value = trim( (string)$value );
        switch ( $type ) {
            case 'provider':
                return( in_array( $value, ['leaflet', 'google'], true ) ? $value : false );
            case 'key':
                return( preg_match( '/^[A-Za-z0-9_-]{0,200}$/D', $value ) ? $value : false );
            case 'locale':
                return( preg_match( '/^[A-Za-z0-9_-]{0,16}$/D', $value ) ? $value : false );
            case 'country':
                return( $this->Utility->x_substr( sanitize_text_field( $value ), 0, 64 ) );
            case 'latitude':
                return( $this->easymap_coordinate( $value, 90 ) );
            case 'longitude':
                return( $this->easymap_coordinate( $value, 180 ) );
            case 'zoom':
                if ( '' === $value ) {
                    return( '' );
                }
                if ( ! is_numeric( $value ) ) {
                    return( false );
                }
                // Preserve the integer zoom used by earlier versions and check the range before casting.
                $zoom = (float)$value;
                return( $zoom >= 1 && $zoom < 19 ? (string)(int)$zoom : false );
            case 'template_id':
                return( in_array( $value, array_map( 'strval', $this->EasyMap_Templates_ID ), true ) ? $value : false );
            case 'template':
                $lines = explode( "\n", str_replace( '{br}', "\n", $value ) );
                foreach ( $lines as &$line ) {
                    $line = trim( $this->Utility->x_substr( $line, 0, 80 ) );
                }
                unset( $line );
                return( wp_kses_post( implode( '{br}', $lines ) ) );
            case 'tab':
                return( in_array( $value, ['googlemaps', 'templates', 'shortcode', 'about'], true ) ? $value : false );
        }
        return( false );
    }

    protected function easymap_coordinate( $value, int $limit ) {
        if ( is_string( $value ) ) {
            $value = trim( $value );
        }
        if ( '' === $value ) {
            return( '' );
        }
        if ( is_string( $value ) && ! is_numeric( $value ) ) {
            $directions = 90 === $limit ? 'NS' : 'EW';
            if ( ! preg_match( '/^([+-]?)([0-9]+(?:[.,][0-9]+)?|[.,][0-9]+)\h*°?\h*([' . $directions . '])?$/iuD', $value, $parts ) ) {
                return( false );
            }
            $direction = strtoupper( $parts[3] ?? '' );
            if ( '' !== $direction && '' !== $parts[1] ) {
                return( false );
            }
            $sign = in_array( $direction, ['S', 'W'], true ) ? '-' : $parts[1];
            $value = $sign . str_replace( ',', '.', $parts[2] );
        }
        if ( ! is_numeric( $value ) || ! is_finite( (float)$value ) || abs( (float)$value ) > $limit ) {
            return( false );
        }
        return( str_replace( ',', '.', (string)(float)$value ) );
    }

    protected function easymap_location_id( $value ) : int {
        if ( ! is_int( $value ) && ! is_string( $value ) ) {
            return( 0 );
        }
        if ( ! ctype_digit( (string)$value ) || (int)$value < 1 || (int)$value > 200 ) {
            return( 0 );
        }
        return( (int)$value );
    }

    protected function easymap_load_locations( $locations = null ) : array {
        $list = array();
        $defaults = $this->easymap_init_location( false );
        for ( $id = 1; $id <= 200; $id++ ) {
            $row = $locations[$id] ?? array();
            $list[$id] = $defaults;
            if ( is_array( $row ) ) {
                foreach ( array_intersect_key( $row, $defaults ) as $field => $value ) {
                    if ( is_scalar( $value ) ) {
                        $list[$id][$field] = 'ac' === $field ? (bool)$value : (string)$value;
                    }
                }
            }
            $list[$id]['id'] = $id;
        }
        return( $list );
    }

    protected function easymap_clean_location( array $row ) {
        $defaults = $this->easymap_init_location( false );
        $location = array();
        foreach ( $defaults as $key => $default ) {
            $value = $row[$key] ?? $default;
            if ( ! is_scalar( $value ) ) {
                return( false );
            }
            switch ( $key ) {
                case 'id':
                    $value = $this->easymap_location_id( $value );
                    break;
                case 'ac':
                    $value = $this->easymap_validate_setting( $value, 'toggle' );
                    if ( false === $value ) {
                        return( false );
                    }
                    $value = '1' === $value;
                    break;
                case 'la':
                case 'lo':
                    $value = $this->easymap_coordinate( trim( (string)$value ), 'la' === $key ? 90 : 180 );
                    if ( false === $value ) {
                        return( false );
                    }
                    break;
                case 'no':
                    $value = wp_kses_post( $this->Utility->x_substr( trim( (string)$value ), 0, 1024 ) );
                    break;
                default:
                    $lengths = ['al' => 64, 'co' => 7, 'sn' => 20];
                    $value = trim( sanitize_text_field( (string)$value ) );
                    $value = $this->Utility->x_substr( $value, 0, $lengths[$key] ?? 100 );
                    break;
            }
            $location[$key] = $value;
        }
        return( $location );
    }

    /**
     * Output input fields.
     *
     * @since 1.0.0
     */
    public function easymap_setting_no_output() {
        return( '' );
    }
    public function easymap_setting_map_provider() {
        echo '<select name="easymap-map-provider" id="easymap-map-provider" aria-describedby="easymap-map-provider-description">';
        echo '<option value="leaflet" ' . selected( $this->easymap_map_provider, 'leaflet', false ) . '>' . esc_html__( 'OpenStreetMap (Leaflet)', 'easymap' ) . '</option>';
        echo '<option value="google" ' . selected( $this->easymap_map_provider, 'google', false ) . '>' . esc_html__( 'Google Maps', 'easymap' ) . '</option>';
        echo '</select>';
        echo '<p class="description" id="easymap-map-provider-description">' . esc_html__( 'OpenStreetMap needs no API key. Check the source of your saved coordinates before switching from Google Maps.', 'easymap' ) . '</p>';
    }
    public function easymap_setting_google_disable_notifications() {
        echo '<div class="easymap-role-option">';
        echo '<label for="easymap-google-disable-notifications">';
        echo '<input type="checkbox" name="easymap-google-disable-notifications" id="easymap-google-disable-notifications" value="1" ' . ( checked( $this->easymap_google_disable_notifications, 1, false ) ) . '/>';
        echo esc_html__( 'Disable notifications about missing Google API key', 'easymap' ) . '</label> ';
        echo '</div>';
    }
    public function easymap_setting_google_geodata_api_key() {
        echo '<input type="text" size="60" maxlength="200" id="easymap-google-geodata-api-key" name="easymap-google-geodata-api-key" value="' . esc_attr( $this->easymap_google_geodata_api_key ). '"';
        echo ' />';
        echo '<p class="description">' . esc_html__( 'Restrict this key to your website and the Maps JavaScript API', 'easymap' ) . '</p>';
    }
    public function easymap_setting_google_geocoding_api_key() {
        echo '<input type="password" size="60" maxlength="200" autocomplete="off" id="easymap-google-geocoding-api-key" name="easymap-google-geocoding-api-key" value="' . esc_attr( $this->easymap_google_geocoding_api_key ) . '" />';
        echo '<p class="description">' . esc_html__( 'Restrict this key to the Geocoding API and your server IP. Leave empty to disable lookups.', 'easymap' ) . '</p>';
    }
    public function easymap_setting_google_language() {
        echo '<input type="text" size="5" maxlength="16" id="easymap-google-language" name="easymap-google-language" value="' . esc_attr( $this->easymap_google_language ). '"';
        echo ' />';
        echo '<p class="description">' . esc_html__( 'Language code for Google Maps', 'easymap' ) .
             '. <a class="easymap-extlink" href="https://developers.google.com/maps/documentation/javascript/localization">developers.google.com/maps/documentation/javascript/localization</a>' .
             '</p>';
    }
    public function easymap_setting_google_region() {
        echo '<input type="text" size="5" maxlength="16" id="easymap-google-region" name="easymap-google-region" value="' . esc_attr( $this->easymap_google_region ). '"';
        echo ' />';
        echo '<p class="description">' . esc_html__( 'Region code for Google Maps', 'easymap' ) .
             '. <a class="easymap-extlink" href="https://developers.google.com/maps/documentation/javascript/geocoding#GeocodingRegionCodes">developers.google.com/maps/documentation/javascript/geocoding#GeocodingRegionCodes</a>' .
             '</p>';
    }
    public function easymap_setting_google_country() {
        echo '<input type="text" size="32" maxlength="64" id="easymap-google-country" name="easymap-google-country" value="' . esc_attr( $this->easymap_google_country ). '"';
        echo ' />';
        echo '<p class="description">' . esc_html__( 'Country (name) for lookups in Locations', 'easymap' ) .
             '</p>';
    }
    public function easymap_setting_google_start_pos() {
        echo '<label for="easymap-google-start-lat">';
        echo '<strong>' . esc_html__( 'lat', 'easymap' ) . '</strong> ';
        echo '<input type="text" size="16" maxlength="32" id="easymap-google-start-lat" name="easymap-google-start-lat" value="' . esc_attr( $this->easymap_google_start_lat ). '" />';
        echo '</label>';
        echo '<label for="easymap-google-start-lng">';
        echo ' <strong>' . esc_html__( 'long', 'easymap' ) . '</strong> ';
        echo '<input type="text" size="16" maxlength="32" id="easymap-google-start-lng" name="easymap-google-start-lng" value="' . esc_attr( $this->easymap_google_start_lng ). '" />';
        echo '</label>';
        echo '<p class="description">' . esc_html__( 'Use decimal coordinates with an optional degree sign and compass direction.', 'easymap' ) . '</p>';
        echo '<p class="description">' . esc_html__( 'Leave both coordinates empty to fit the displayed locations. With no locations, the default is a world view.', 'easymap' ) .
             '</p>';
    }
    public function easymap_setting_google_start_zoom() {
        echo '<input type="text" size="6" id="easymap-google-start-zoom" name="easymap-google-start-zoom" value="' . esc_attr( $this->easymap_google_start_zoom ). '"';
        echo ' />';
        echo '<p class="description">' . esc_html__( 'Starting map zoom level 1-18, leave empty for auto zoom', 'easymap' ) .
             '</p>';
    }
    public function easymap_setting_google_features() {
        echo '<div class="easymap-settings-checkboxes">';
        echo '<div><label for="easymap-google-show-poi">';
        echo '<input type="checkbox" name="easymap-google-show-poi" id="easymap-google-show-poi" value="1" ' . ( checked( $this->easymap_google_show_poi, 1, false ) ) . '/>';
        echo '<strong>' . esc_html__( 'POI', 'easymap' ) . '</strong> ';
        echo '</label></div>';
        echo '<div><label for="easymap-google-show-transit">';
        echo '<input type="checkbox" name="easymap-google-show-transit" id="easymap-google-show-transit" value="1" ' . ( checked( $this->easymap_google_show_transit, 1, false ) ) . '/>';
        echo '<strong>' . esc_html__( 'Transit', 'easymap' ) . '</strong> ';
        echo '</label></div>';
        echo '<div><label for="easymap-google-show-landscape">';
        echo '<input type="checkbox" name="easymap-google-show-landscape" id="easymap-google-show-landscape" value="1" ' . ( checked( $this->easymap_google_show_landscape, 1, false ) ) . '/>';
        echo '<strong>' . esc_html__( 'Landscape', 'easymap' ) . '</strong> ';
        echo '</label></div>';
        echo '<div><label for="easymap-google-show-typeselector">';
        echo '<input type="checkbox" name="easymap-google-show-typeselector" id="easymap-google-show-typeselector" value="1" ' . ( checked( $this->easymap_google_show_typeselector, 1, false ) ) . '/>';
        echo '<strong>' . esc_html__( 'Type selector', 'easymap' ) . '</strong> ';
        echo '</label></div>';
        echo '<div><label for="easymap-google-show-fullscreen">';
        echo '<input type="checkbox" name="easymap-google-show-fullscreen" id="easymap-google-show-fullscreen" value="1" ' . ( checked( $this->easymap_google_show_fullscreen, 1, false ) ) . '/>';
        echo '<strong>' . esc_html__( 'Fullscreen', 'easymap' ) . '</strong> ';
        echo '</label></div>';
        echo '<div><label for="easymap-google-show-streetview">';
        echo '<input type="checkbox" name="easymap-google-show-streetview" id="easymap-google-show-streetview" value="1" ' . ( checked( $this->easymap_google_show_streetview, 1, false ) ) . '/>';
        echo '<strong>' . esc_html__( 'Streetview', 'easymap' ) . '</strong> ';
        echo '</label></div>';
        echo '<div><label for="easymap-google-greedy-control">';
        echo '<input type="checkbox" name="easymap-google-greedy-control" id="easymap-google-greedy-control" value="1" ' . ( checked( $this->easymap_google_greedy_control, 1, false ) ) . '/>';
        echo '<strong>' . esc_html__( 'Greedy control', 'easymap' ) . '</strong> ';
        echo '</label></div>';
        echo '</div>';// easymap-settings-checkboxes
        echo '<p class="description">' . esc_html__( 'Configure various Google Maps features', 'easymap' ) .
             '</p>';
    }
    public function easymap_setting_google_marker_animation() {
        echo '<div class="easymap-role-option">';
        echo '<label for="easymap-google-marker-animation">';
        echo '<input type="checkbox" name="easymap-google-marker-animation" id="easymap-google-marker-animation" value="1" ' . ( checked( $this->easymap_google_marker_animation, 1, false ) ) . '/>';
        echo esc_html__( 'Bouncing effect when mouse pointer is over marker', 'easymap' ) . '</label> ';
        echo '</div>';
    }
    public function easymap_setting_google_marker_hover() {
        echo '<div class="easymap-role-option">';
        echo '<label for="easymap-google-marker-hovereffect">';
        echo '<input type="checkbox" name="easymap-google-marker-hovereffect" id="easymap-google-marker-hovereffect" value="1" ' . ( checked( $this->easymap_google_marker_hovereffect, 1, false ) ) . '/>';
        echo esc_html__( 'Switch color when mouse pointer is over marker', 'easymap' ) . '</label> ';
        echo '</div>';
    }
    public function easymap_setting_remove() {
        echo '<div class="easymap-role-option">';
        echo '<label for="easymap-settings-remove">';
        echo '<input type="checkbox" name="easymap-settings-remove" id="easymap-settings-remove" value="1" ' . ( checked( $this->easymap_settings_remove, 1, false ) ) . '/>';
        echo esc_html__( 'Remove all plugin settings and data when plugin is uninstalled', 'easymap' ) . '</label> ';
        echo '</div>';
    }
    /*
    public function easymap_setting_google_marker_color() {
        echo '<input type="text" size="8" maxlength="7" id="easymap-google-default-marker-color" name="easymap-google-default-marker-color" value="' . esc_attr( $this->easymap_google_default_marker_color ). '" placeholder="#hhhhhh" />';
        if ( ! empty( $this->easymap_google_default_marker_color ) ) {
            echo '&nbsp;<span style="color:' .
                 esc_attr( $this->easymap_google_default_marker_color ) . '" title="' . esc_html__( 'Sample map Marker', 'easymap' ) . '">' .
                 $this->easymap_make_icon_html( 'mapmarker' ) .
                 '</span>';
        }
        echo '<p class="description">' .
             esc_html__( 'Default map Marker color in #hhhhhh format', 'easymap' ) .
             '. ' .
             '<a href="https://www.w3schools.com/colors/colors_picker.asp" class="easymap-ext-link" target="_blank">' .
             esc_html__( 'Color picker', 'easymap' ) .
             '</a>'.
             '</p>';
    }
    */
    public function easymap_setting_google_marker_address_template() {
        echo '<label for="easymap-google-marker-address-template"></label>';
        echo '<select name="easymap-google-marker-address-template" id="easymap-google-marker-address-template" data-custom-template="' . (int)EASYMAP_ADDRESS_TEMPLATE_CUSTOM . '">';
        $found_selected = false;
        foreach( $this->easymap_templates as $k => $v ) {
            echo '<option value="' . (int)$v['id'] . '" data-template="' . esc_attr( $v['data'] ) . '"';
            if ( ! $found_selected && $v['id'] == $this->easymap_google_marker_address_template ) {
                $found_selected = true;
                echo ' selected';
            }
            echo '>' . esc_html( $v['name'] ) . '</option>';
        }
        echo '</select>';
    }
    public function easymap_setting_google_marker_address_data() {
        echo '<label for="easymap-google-marker-address-data" id="easymap-google-marker-address-data-label"></label>';
        $template_str = str_replace( '{br}', "\n", $this->easymap_google_marker_address_data );
        echo '<textarea name="easymap-google-marker-address-data" id="easymap-google-marker-address-data" cols="60" rows="5">' .
             esc_textarea( $template_str ) .
             '</textarea>';
    }
    /**
     * Export
     *
     * Display locations as CSV and as JSON for easy copy&paste. Also display configuration as JSON.
     *
     * @since  1.0.0
     */
    protected function easymap_csv_text( string $value, bool $export ) : string {
        if ( ! $export && 0 !== strpos( $value, "'" ) ) {
            return( $value );
        }
        $text = $export ? $value : substr( $value, 1 );
        if ( ! preg_match( '/^(?:[\t\r\n\x27]|[\s\x{FEFF}]*[=+@\x{FF1D}\x{FF0B}\x{FF0D}\x{FF20}-])/u', $text ) ) {
            return( $value );
        }
        return( $export ? "'" . $text : $text );
    }

    protected function easymap_csv_columns() : array {
        return array(
            'id' => 'ID', 'al' => 'Alias', 'na' => 'Name', 'sa' => 'Street address',
            'sn' => 'Street number', 'ci' => 'City', 'st' => 'State', 'pc' => 'Zip',
            'ph' => 'Phone', 'em' => 'E-mail', 'ws' => 'Website', 'la' => 'Pos LAT',
            'lo' => 'Pos LONG', 'ac' => 'Active', 'no' => 'Description',
        );
    }

    protected function easymap_export_csv( array $locations ) : string {
        $columns = $this->easymap_csv_columns();
        $csv = new \SplTempFileObject( -1 );
        $csv->setCsvControl( ',', '"', '\\' );
        $csv->fputcsv( array_values( $columns ) );
        foreach ( $locations as $location ) {
            $row = array();
            foreach ( $columns as $key => $label ) {
                $value = $location[$key];
                switch ( $key ) {
                    case 'id':
                    case 'ac':
                        $value = (int)$value;
                        break;
                    case 'la':
                    case 'lo':
                        $value = $this->easymap_coordinate( $value, 'la' === $key ? 90 : 180 );
                        break;
                    default:
                        $value = $this->easymap_csv_text( $value, true );
                        break;
                }
                $row[] = $value;
            }
            $csv->fputcsv( $row );
        }
        $size = $csv->ftell();
        $csv->rewind();
        return( $csv->fread( $size ) );
    }

    protected function easymap_export_config() : array {
        $config = array();
        foreach ( easymap_options() as $name => $type ) {
            if ( 'key' === $type || 'tab' === $type ) {
                continue;
            }
            $value = 'provider' === $type ? $this->easymap_map_provider : $this->easymap_validate_setting( get_option( $name ), $type );
            if ( false !== $value ) {
                $config[] = ['option_name' => $name, 'option_value' => $value];
            }
        }
        $config[] = ['easymap' => $this->easymap_plugin_version];
        return( $config );
    }

    public function easymap_admin_export() {
        if ( ! is_admin( ) || ! is_user_logged_in() || ! current_user_can( 'administrator' ) )  {
            return;
        }
        //
        $locations = array();
        foreach( $this->easymap_location_list as $k => $v ) {
            if ( ! empty( $v ) && ! empty( $v['na'] ) ) {
                $locations[$k] = $v;
            }
        }
        //
        $html = '';
        $tab_header = '<div class="wrap">';
            $tab_header .= '<h1>' . wp_kses_post( $this->easymap_make_icon_html( 'appicon' ) ) . '&nbsp;&nbsp;' . esc_html( 'EasyMap' ) .
                           ': <small>' . esc_html__( 'Export', 'easymap' ) . '</small></h1>';
            $tab_header .= '<p>' . esc_html__( 'Export various data', 'easymap' ) . '</p>';
            $tab_header .= '<nav class="nav-tab-wrapper">';
            $tab_header .= '<a data-toggle="easymap-locations-export-json" href="#easymap-locations-export-json" class="easymap-tab nav-tab">' . esc_html__( 'Locations, JSON', 'easymap' ) . '</a>';
            $tab_header .= '<a data-toggle="easymap-locations-export-csv" href="#easymap-locations-export-csv" class="easymap-tab nav-tab">' . esc_html__( 'Locations, CSV', 'easymap' ) . '</a>';
            $tab_header .= '<a data-toggle="easymap-export-config" href="#easymap-export-config" class="easymap-tab nav-tab">' . esc_html__( 'Configuration, JSON', 'easymap' ) . '</a>';
            $tab_header .= '</nav>';

            $html .= '<div class="tab-content">';
            $html .= '<div class="easymap-config-header">';
            $html .= '<div id="easymap-locations-export-json" class="easymap-tab-content easymap-is-hidden">';
            $html .= esc_html__( 'Only locations with a non-empty "name" will be exported', 'easymap' );
            $html .= '<p>' . esc_html__( 'Copy and paste this Base64 data into another EasyMap installation', 'easymap' ) . '.</p>';
            if ( ! empty( $locations ) ) {
                $html .= '<textarea rows="10" cols="60" class="easymap-textarea-importexport" readonly>';
                $html .= esc_textarea( base64_encode( wp_json_encode( $locations ) ) );
                $html .= '</textarea>';
            } else {
                // Nothing to export
                $html .= '<div class="easymap-error">' .
                         esc_html__( 'There are no locations to export', 'easymap' ) .
                         '</div>';
            }
            $html .= '</div>';//easymap-locations-export-json
            $html .= '<div id="easymap-locations-export-csv" class="easymap-tab-content easymap-is-hidden">';
            $html .= esc_html__( 'Only locations with a non-empty "name" will be exported', 'easymap' );
            $html .= '<p>' . esc_html__( 'Copy and paste this CSV data into another application', 'easymap' ) . '. ' .
                     esc_html__( 'You can also save it to a .csv file and open it in your spreadsheet application', 'easymap' ) . '.</p>';
            if ( ! empty( $locations ) ) {
                $html .= '<div class="easymap-copytext-export"><pre>';
                $html .= esc_html( $this->easymap_export_csv( $locations ) );
                $html .= '</pre></div>';
            } else {
                // Nothing to export
                $html .= '<div class="easymap-error">' .
                         esc_html__( 'There are no locations to export', 'easymap' ) .
                         '</div>';
            }
            $html .= '</div>';//easymap-locations-export-csv
            $html .= '<div id="easymap-export-config" class="easymap-tab-content easymap-is-hidden">';
            $html .= esc_html__( 'Copy and paste this Base64 data into another EasyMap installation', 'easymap' );
            $html .= '<p>' . esc_html__( 'Locations and Google API keys are excluded from this export', 'easymap' ) . '</p>';
            $html .= '<textarea rows="10" cols="60" class="easymap-textarea-importexport" readonly>';
            $html .= esc_textarea( base64_encode( wp_json_encode( $this->easymap_export_config() ) ) );
            $html .= '</textarea>';
            $html .= '</div>';//easymap-export-config
            $html .= '</div>';//easymap-config-header
            $html .= '</div>';//tab-content
        $html .= '</div>'; // wrap
        //
        echo wp_kses_post( $tab_header . $html );
    }
    protected function easymap_import_json( string $input ) : array {
        $decoded = base64_decode( trim( $input ), true );
        if ( false === $decoded ) {
            return array();
        }
        $data = json_decode( $decoded, true, 10 );
        return( is_array( $data ) ? $data : array() );
    }

    protected function easymap_import_csv( string $input ) : array {
        if ( '' === trim( $input ) ) {
            return array();
        }
        $input = preg_replace( '/^\xEF\xBB\xBF/', '', $input );
        $csv = new \SplTempFileObject( -1 );
        $csv->setCsvControl( ',', '"', '\\' );
        $csv->fwrite( $input );
        $csv->rewind();
        $headers = $this->easymap_csv_columns();
        $columns = array_keys( $headers );
        $headers = array_values( $headers );
        $data = array();
        while ( ! $csv->eof() && count( $data ) <= 200 ) {
            $row = $csv->fgetcsv();
            if ( false === $row || [null] === $row || $headers === $row ) {
                continue;
            }
            if ( count( $row ) !== count( $columns ) ) {
                return array();
            }
            $row = array_combine( $columns, $row );
            foreach ( ['al', 'na', 'sa', 'sn', 'ci', 'st', 'pc', 'ph', 'em', 'ws', 'no'] as $key ) {
                $row[$key] = $this->easymap_csv_text( $row[$key], false );
            }
            $data[] = $row;
        }
        return( $data );
    }

    protected function easymap_import_locations( array $rows, bool $replace ) : array {
        if ( count( $rows ) > 200 ) {
            return [0, __( 'The specified import data contains more than 200 locations', 'easymap' )];
        }
        $locations = array();
        foreach ( $rows as $row ) {
            $location = is_array( $row ) ? $this->easymap_clean_location( $row ) : false;
            if ( false === $location || ( ! empty( $row['id'] ) && 0 === $location['id'] ) ) {
                return [0, __( 'Invalid location data', 'easymap' )];
            }
            if ( '' !== $location['na'] ) {
                $locations[] = $location;
            }
        }
        if ( empty( $locations ) ) {
            return [0, __( 'No locations with "Name" found in import data', 'easymap' )];
        }

        $list = $replace ? $this->easymap_load_locations() : $this->easymap_location_list;
        $available = array_keys( array_filter( $list, static function ( array $location ) {
            return( '' === $location['na'] );
        } ) );
        if ( empty( $available ) ) {
            return [0, __( 'No empty location slots to use for import', 'easymap' )];
        }
        if ( $replace ) {
            $ids = array_filter( array_column( $locations, 'id' ) );
            if ( count( $ids ) !== count( array_unique( $ids ) ) ) {
                return [0, __( 'Invalid location data', 'easymap' )];
            }
            $available = array_diff( $available, $ids );
        }

        $count = 0;
        foreach ( $locations as $location ) {
            $id = $replace ? $location['id'] : 0;
            if ( ! $id ) {
                $id = array_shift( $available );
            }
            if ( ! $id ) {
                break;
            }
            $location['id'] = $id;
            $list[$id] = $location;
            $count++;
        }
        $data = wp_json_encode( $list );
        if ( ! is_string( $data ) || ( ! update_option( 'easymap-location-list', $data ) && get_option( 'easymap-location-list' ) !== $data ) ) {
            return [0, __( 'Unable to save imported data', 'easymap' )];
        }
        $this->easymap_location_list = $list;
        return [$count, ''];
    }

    protected function easymap_import_config( array $rows ) : array {
        $options = easymap_options();
        $values = array();
        $has_version = false;
        foreach ( $rows as $row ) {
            if ( is_array( $row ) && isset( $row['easymap'] ) && is_string( $row['easymap'] ) && '' !== $row['easymap'] ) {
                $has_version = true;
                continue;
            }
            $name = $row['option_name'] ?? '';
            if ( ! is_string( $name ) ) {
                return [0, __( 'Invalid configuration data', 'easymap' )];
            }
            if ( in_array( $name, ['easymap-start-zoom', 'easymap-google-default-marker-color'], true ) ||
                 in_array( $options[$name] ?? '', ['key', 'tab'], true ) ) {
                continue;
            }
            if ( ! isset( $options[$name], $row['option_value'] ) || isset( $values[$name] ) ) {
                return [0, __( 'Invalid configuration data', 'easymap' )];
            }
            $value = $this->easymap_validate_setting( $row['option_value'], $options[$name] );
            if ( false === $value ) {
                return [0, __( 'Invalid configuration data', 'easymap' )];
            }
            $values[$name] = $value;
        }
        if ( ! $has_version || empty( $values ) ) {
            return [0, __( 'The specified import data does not seem to contain an exported configuration', 'easymap' )];
        }
        $previous = array();
        foreach ( $values as $name => $value ) {
            $old = get_option( $name );
            if ( $old === $value ) {
                continue;
            }
            if ( ! update_option( $name, $value ) && get_option( $name ) !== $value ) {
                foreach ( $previous as $saved_name => $saved_value ) {
                    if ( get_option( $saved_name ) !== $values[$saved_name] ) {
                        continue;
                    }
                    if ( false === $saved_value ) {
                        delete_option( $saved_name );
                    } else {
                        update_option( $saved_name, $saved_value );
                    }
                }
                return [0, __( 'Unable to save imported data', 'easymap' )];
            }
            $previous[$name] = $old;
        }
        return [count( $values ), ''];
    }

    public function easymap_process_import() {
        if ( ! is_admin() || ! current_user_can( 'administrator' ) || ! current_user_can( 'manage_options' ) ) {
            return;
        }
        if ( 'post' !== sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
            return;
        }
        check_admin_referer( 'easymap-import' );

        $tabs = array(
            'easymap-locations-import-json' => ['easymapjsondoimport', 'easymap-jsonimportdata', 'easymap-locations-import-json-replace'],
            'easymap-locations-import-csv'  => ['easymapcsvdoimport', 'easymap-csvimportdata', 'easymap-locations-import-csv-replace'],
            'easymap-import-config'         => ['easymapcfgdoimport', 'easymap-jsonimportconfig', ''],
        );
        $tab = isset( $_POST['easymap-form-tab'] ) && is_string( $_POST['easymap-form-tab'] ) ? sanitize_key( wp_unslash( $_POST['easymap-form-tab'] ) ) : '';
        if ( isset( $tabs[$tab] ) ) {
            $this->easymap_import_tab = $tab;
        }
        [$submit, $field, $replace_field] = $tabs[$this->easymap_import_tab];
        if ( ! isset( $_POST[$submit] ) ) {
            return;
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Parsed before validation.
        $input = isset( $_POST[$field] ) && is_string( $_POST[$field] ) ? wp_unslash( $_POST[$field] ) : '';
        $is_csv = 'easymap-locations-import-csv' === $this->easymap_import_tab;
        $is_config = 'easymap-import-config' === $this->easymap_import_tab;
        $rows = $is_csv ? $this->easymap_import_csv( $input ) : $this->easymap_import_json( $input );
        if ( empty( $rows ) ) {
            $error = $is_csv ? __( 'Please enter valid CSV encoded data', 'easymap' ) : __( 'Please enter valid Base64 encoded JSON data', 'easymap' );
        } elseif ( $is_config ) {
            [$count, $error] = $this->easymap_import_config( $rows );
        } else {
            $replace = 'replace' === sanitize_key( wp_unslash( $_POST[$replace_field] ?? '' ) );
            [$count, $error] = $this->easymap_import_locations( $rows, $replace );
        }
        if ( '' !== $error ) {
            $this->easymap_import_notice = '<div class="notice notice-error"><p>' . esc_html( $error ) . '</p></div>';
            return;
        }

        $message = $is_config ? __( 'configuration setting(s) imported', 'easymap' ) : __( 'location(s) imported', 'easymap' );
        $this->easymap_import_notice = '<div class="notice notice-success"><p>' . (int)$count . ' ' . esc_html( $message ) . '</p></div>';
        if ( ! $is_config && $count < count( array_filter( array_column( $rows, 'na' ) ) ) ) {
            $this->easymap_import_notice .= '<div class="notice notice-info"><p>' . esc_html__( 'No more empty location slots, all locations were not imported', 'easymap' ) . '</p></div>';
        }
    }

    public function easymap_admin_import() {
        if ( ! is_admin() || ! current_user_can( 'administrator' ) || ! current_user_can( 'manage_options' ) ) {
            return;
        }
        echo '<div class="wrap">' . wp_kses_post( $this->easymap_import_notice );
        echo '<h1>' . wp_kses_post( $this->easymap_make_icon_html( 'appicon' ) ) . '&nbsp;&nbsp;' . esc_html( 'EasyMap' ) .
             ': <small>' . esc_html__( 'Import', 'easymap' ) . '</small></h1>';
        echo '<p>' . esc_html__( 'Import data', 'easymap' ) . '</p>';
        echo '<nav class="nav-tab-wrapper">';
        echo '<a data-toggle="easymap-locations-import-json" href="#easymap-locations-import-json" class="easymap-tab nav-tab">' . esc_html__( 'Locations', 'easymap' ) . ', JSON</a>';
        echo '<a data-toggle="easymap-locations-import-csv" href="#easymap-locations-import-csv" class="easymap-tab nav-tab">' . esc_html__( 'Locations', 'easymap' ) . ', CSV</a>';
        echo '<a data-toggle="easymap-import-config" href="#easymap-import-config" class="easymap-tab nav-tab">' . esc_html__( 'Configuration', 'easymap' ) . ', JSON</a>';
        echo '</nav>';

        echo '<form method="post" action="' . esc_url( admin_url( 'admin.php?page=easymap-import' ) ) . '" id="easymap-tab-form">';
        wp_nonce_field( 'easymap-import' );
        echo '<input type="hidden" name="easymap-form-tab" id="easymap-form-tab" value="' . esc_attr( $this->easymap_import_tab ) . '" />';
        echo '<div class="tab-content">';
        echo '<div class="easymap-config-header">';
        echo '<div id="easymap-locations-import-json" class="easymap-tab-content easymap-is-hidden">';
        echo esc_html__( 'Only locations with a non-empty "name" will be imported. Identical IDs will be re-located unless "Replace locations" is selected.', 'easymap' );
        echo '<textarea rows="10" cols="60" style="margin-top:25px;" class="easymap-textarea-importexport" name="easymap-jsonimportdata"></textarea>';
        echo '<p class="description">' . esc_html__( 'Paste previously exported Base64 location data into this field', 'easymap' ) . '.</p>';
        echo '<p style="margin-top:25px;"><label for="easymap-locations-import-json-replace">' .
             '<input type="checkbox" name="easymap-locations-import-json-replace" id="easymap-locations-import-json-replace" value="replace" />' .
             esc_html__( 'Replace locations', 'easymap' ) .
             '</label>' .
             '<p class="description">' .
             esc_html__( 'This will REMOVE ALL PREVIOUS locations before doing the import', 'easymap' ) .
             '</p></p>';
        submit_button( esc_html__( 'Import', 'easymap' ), 'primary', 'easymapjsondoimport' );
        echo '</div>';//easymap-locations-import-json
        echo '<div id="easymap-locations-import-csv" class="easymap-tab-content easymap-is-hidden">';
        echo esc_html__( 'Only locations with a non-empty "name" will be imported. Identical IDs will be re-located unless "Replace locations" is selected.', 'easymap' );
        echo '<p>' .
             esc_html__( 'The column format must exactly match this syntax', 'easymap' ) . ':<br/><strong>' .
             esc_html__( 'ID,Alias,Name,Street address,Street number,City,State,Zip,Phone,E-mail,Website,Pos LAT,Pos LONG,Active,Description', 'easymap' ) .
             '</strong></p>';
        echo '<textarea rows="10" cols="60" style="margin-top:25px;" class="easymap-textarea-importexport" name="easymap-csvimportdata"></textarea>';
        echo '<p class="description">' . esc_html__( 'Paste previously exported CSV location data into this field', 'easymap' ) . '.</p>';
        echo '<p style="margin-top:25px;"><label for="easymap-locations-import-csv-replace">' .
             '<input type="checkbox" name="easymap-locations-import-csv-replace" id="easymap-locations-import-csv-replace" value="replace" />' .
             esc_html__( 'Replace locations', 'easymap' ) .
             '</label>' .
             '<p class="description">' .
             esc_html__( 'This will REMOVE ALL PREVIOUS locations before doing the import', 'easymap' ) .
             '</p></p>';
        submit_button( esc_html__( 'Import', 'easymap'), 'primary', 'easymapcsvdoimport' );
        echo '</div>';//easymap-locations-export-csv
        echo '<div id="easymap-import-config" class="easymap-tab-content easymap-is-hidden">';
        echo esc_html__( 'This will replace plugin settings. Locations and Google API keys are unchanged', 'easymap' ) . '.';
        echo '<textarea rows="10" cols="60" style="margin-top:25px;" class="easymap-textarea-importexport" name="easymap-jsonimportconfig"></textarea>';
        echo '<p class="description">' . esc_html__( 'Paste previously exported Base64 configuration data into this field', 'easymap' ) . '.</p>';
        submit_button( esc_html__( 'Import', 'easymap' ), 'primary', 'easymapcfgdoimport' );
        echo '</div>';//easymap-export-config
        echo '</div>';//easymap-config-header
        echo '</div>';//tab-content
        echo '</form>';
        echo '</div>'; // wrap
    }
    /**
     * Generate error for required field
     *
     * @since 1.0.0
     */
    protected function easymap_admin_required_field( $field_text ) {
        return( '<div class="notice notice-error is-dismissible"><p>'.
                $field_text . ' ' . esc_html__( 'is a required field', 'easymap' ) .
                '</p></div>' );
    }
    /**
     * Location list.
     *
     * Display list of locations using WordPress tables.
     *
     * @since  1.0.0
     */
    public function easymap_admin_locations_css() {
        echo '<style type="text/css">';
        echo '.wp-list-table .check-column { width:24px; align:center; }';
        echo '.wp-list-table .column-cb { width:24px; align:center; }';
        echo '.wp-list-table .column-id { width:60px; padding-right:10px; text-align:center; }';
        echo '.wp-list-table .column-name { width:200px; }';
        echo '.wp-list-table .column-color { width:100px; }';
        echo '.wp-list-table .column-active { width:100px; }';
        echo '</style>';
    }
    protected function easymap_location_fields() : array {
        check_admin_referer( 'easymap-location-edit', 'easymap_nonce' );
        $fields = [
            'al' => 'alias', 'na' => 'name', 'sa' => 'address', 'sn' => 'number',
            'ci' => 'city', 'st' => 'state', 'pc' => 'zip', 'ph' => 'phone', 'em' => 'email',
            'ws' => 'website', 'no' => 'description', 'la' => 'pos_lat', 'lo' => 'pos_long',
        ];
        $value = $this->easymap_init_location( false );
        foreach ( $fields as $key => $name ) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated on save and escaped on redisplay.
            $value[$key] = isset( $_POST[$name] ) && is_string( $_POST[$name] ) ? wp_unslash( $_POST[$name] ) : '';
        }
        $value['ac'] = isset( $_POST['active'] ) && '1' === $_POST['active'];
        return( $value );
    }

    protected function easymap_save_location( $location_id, array $form, int $override ) : string {
        $location = $this->easymap_clean_location( $form );
        if ( false === $location ) {
            return( __( 'Enter valid latitude and longitude values', 'easymap' ) );
        }
        if ( $this->Utility->x_strlen( $location['na'] ) < 2 ) {
            return( __( 'Location name must be two characters or more', 'easymap' ) );
        }
        if ( '' !== $location['al'] && ctype_digit( $location['al'][0] ) ) {
            return( __( 'Location alias must not begin with a number (0-9)', 'easymap' ) );
        }

        $id = 'new' === $location_id ? $override : $location_id;
        if ( ! $id || ( 'new' === $location_id && '' !== $this->easymap_location_list[$id]['na'] ) ) {
            return( __( 'Invalid or unavailable location ID', 'easymap' ) );
        }

        $list = $this->easymap_location_list;
        $location['id'] = $id;
        $list[$id] = $location;
        $data = wp_json_encode( $list );
        if ( ! is_string( $data ) || ( ! update_option( 'easymap-location-list', $data ) && get_option( 'easymap-location-list' ) !== $data ) ) {
            return( __( 'Unable to process location form data', 'easymap' ) );
        }
        $this->easymap_location_list = $list;
        return( '' );
    }

    public function easymap_admin_locations() {
        if ( ! is_admin() || ! current_user_can( 'administrator' ) || ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only edit route.
        $editing = isset( $_GET['action'] ) && 'edit' === $_GET['action'];
        if ( $editing ) {
            $saving = 'post' === sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) && isset( $_POST['submit_location'] );
            $form = $saving ? $this->easymap_location_fields() : null;
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- GET is read-only. IDs are validated below.
            $location = wp_unslash( $saving ? ( $_POST['location'] ?? null ) : ( $_GET['location'] ?? null ) );
            $id = 'new' === $location ? 'new' : $this->easymap_location_id( $location );
            if ( ! $id ) {
                echo '<div class="notice notice-error"><p>' . esc_html__( 'Invalid location ID, must be 1-200', 'easymap' ) . '</p></div>';
            } elseif ( $saving ) {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified with the form. Integer ID validation.
                $override = $this->easymap_location_id( wp_unslash( $_POST['location-override'] ?? null ) );
                $error = $this->easymap_save_location( $id, $form, $override );
                if ( '' !== $error ) {
                    echo '<div class="notice notice-error"><p>' . esc_html( $error ) . '</p></div>';
                    $this->easymap_admin_location_edit( $id, $form, $override );
                    return;
                }
                echo '<div class="notice notice-success"><p>' . esc_html__( 'Location saved', 'easymap' ) . '</p></div>';
            } else {
                $this->easymap_admin_location_edit( $id );
                return;
            }
        }

        require_once plugin_dir_path( __FILE__ ) . 'include/class_location_admin.inc.php';
        $location_list = EasyMap_Location_List::getInstance( $this->easymap_icon_style, $this->easymap_location_list,
                                                             $this->easymap_locale, $this->Utility, $this->easymap_location_navigation() );
        $location_list->prepare_items();

        $action = admin_url( 'admin.php' );
        echo '<div class="wrap">';
        echo '<h1>' . wp_kses_post( $this->easymap_make_icon_html( 'appicon' ) ) . '&nbsp;&nbsp;' . esc_html( 'EasyMap' ) .
             ': <small>' . esc_html__( 'Locations', 'easymap' ) . '</small></h1>';
        echo '<form name="easymap-location-form" method="get" action="' . esc_url( $action ) . '">';
        echo '<input type="hidden" name="page" value="' . esc_attr( EASYMAP_LOCATION_LIST_PAGE_NAME ) . '" />';
        $location_list->search_box( __( 'Search', 'easymap' ), 'easymap-location-search' );
        $location_list->display();
        echo '</form></div>';
    }

    protected function easymap_location_navigation() : array {
        $navigation = array();
        foreach ( ['orderby', 'order', 's', 'paged'] as $key ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- List navigation only.
            if ( ! isset( $_GET[$key] ) || ! is_string( $_GET[$key] ) ) {
                continue;
            }
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below.
            $value = wp_unslash( $_GET[$key] );
            $navigation[$key] = 's' === $key ? sanitize_text_field( $value ) : sanitize_key( $value );
        }
        return( $navigation );
    }

    /**
     * Edit location record.
     *
     * @since 1.0.0
     */
    public function easymap_admin_location_edit( $location_id, ?array $form = null, int $override = 0 ) {
        if ( ! is_admin() || ! current_user_can( 'administrator' ) || ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $cancel_url = admin_url( 'admin.php?page=' . EASYMAP_LOCATION_LIST_PAGE_NAME );
        $cancel_url = add_query_arg( array_map( 'rawurlencode', $this->easymap_location_navigation() ), $cancel_url );
        $action = add_query_arg( 'action', 'edit', $cancel_url );
        $pr = 'new' === $location_id ? $this->easymap_init_location( true ) : $this->easymap_location_list[$location_id];
        if ( null !== $form ) {
            $pr = $form;
            $pr['location_override'] = $override;
        }
        echo '<div class="wrap">';
        echo '<h1>' . wp_kses_post( $this->easymap_make_icon_html( 'appicon' ) ) . '&nbsp;&nbsp;' . esc_html( 'EasyMap' ) .
             ': <small>' . esc_html__( 'Location', 'easymap' ) . '</small></h1>';
        ob_start();
        echo '<div id="poststuff">';
        echo '<form method="post" name="easymap-location-edit-form" id="easymap-location-edit-form" action="' . esc_url( $action ) . '">';
        wp_nonce_field( 'easymap-location-edit', 'easymap_nonce' );
        echo '<input type="hidden" name="location" value="' . esc_attr( $location_id ) . '" />';
        echo '<div class="easymap-form-edit-twocol">';
        echo '<div class="easymap-form-edit-pricol" id="easymap-location-primary">';
        // Location name
        $addon_str = ' <small>(';
        if ( $location_id == 'new' ) {
            $addon_str .= esc_html__( 'new location', 'easymap' );
        } else {
            $addon_str .= esc_html__( 'location ID', 'easymap' ) . ' ' . (int)$location_id;
        }
        $addon_str .= ')</small>';
        echo '<h3>' . esc_html__( 'Location details', 'easymap' ) . wp_kses_post( $addon_str ) . '</h3>';
        // Row #1
        // Location name
        echo '<div class="easymap-form-row" style="padding-bottom:5px;">';
        echo '<div>';
        echo '<label for="name">' . esc_html__( 'Location name', 'easymap' ) . '</label><br/>';
        echo '<input type="text" name="name" id="name" size="58" maxlength="100" style="width:500px;" value="' . esc_attr( $pr['na'] ) . '" spellcheck="true" autocomplete="off" required />';
        echo '</div>';
        // Location ID
        if ( $location_id == 'new' ) {
            echo '<div>';
            $is_new_location = true;
            $available_loc = array();
            for( $i = 1; $i < 201; $i++ ) {
                if ( '' === $this->easymap_location_list[$i]['na'] ) {
                    $available_loc[] = $this->easymap_location_list[$i]['id'];
                }
            }
            if ( ! empty( $available_loc ) ) {
                echo '<label for="location-override" title="' . esc_html__( 'Location ID', 'easymap' ) . '">' .
                     esc_html__( 'ID', 'easymap' ) . '</label><br/>';
                echo '<select name="location-override" id="location-override" style="width:70px;" value="' . esc_attr( $available_loc[0] ) . '">';
                $have_selected = false;
                foreach( $available_loc as $c ) {
                    echo '<option value="' . esc_attr( $c ) . '"';
                    if ( ! $have_selected && ! empty( $pr['location_override'] ) && $pr['location_override'] == $c ) {
                        echo ' selected';
                        $have_selected = true;
                    }
                    echo '>' . esc_html( $c ). '</option>';
                }
                echo '</select>';
            } else {
                ob_end_clean();
                echo '<div class="notice notice-error is-dismissible"><p>'.
                     esc_html__( 'No available location IDs', 'easymap' ) .
                     '</p>';
                echo '<p>' .
                     esc_html__( 'Click the back button in your browser and try again', 'easymap' ) .
                     ', ' .
                     esc_html__( 'or', 'easymap' ) . ' ' .
                     '<a href="' . esc_url( $cancel_url ) . '">' .
                     esc_html__( 'go to list of location', 'easymap' ) .
                     '</a></p></div>';
                return;
            }
            echo '</div>';
        } else {
            $is_new_location = false;
        }
        // Location color
        /*
        echo '<div>';
        echo '<label for="color" title="' . esc_html__( 'Location color', 'easymap' ) . '">' . esc_html__( 'Color', 'easymap' ) . '</label><br/>';
        echo '<input type="text" name="color" id="color" size="8" maxlength="7" pattern="[#][a-fA-F\d]+" style="width:80px;" value="' . esc_attr( $pr['co'] ) . '" spellcheck="true" autocomplete="off" placeholder="#hhhhhh" required />';
        echo '&nbsp;<a href="https://www.w3schools.com/colors/colors_picker.asp" class="easymap-ext-link" target="_blank">' .
             esc_html__( 'Color picker', 'easymap' ) .
             '</a>';
        echo '</div>';
        */
        echo '</div>';
        // Row #2
        echo '<div class="easymap-form-row" style="padding-bottom:5px;">';
        echo '<div>';
        echo '<label for="address">' . esc_html__( 'Street address', 'easymap' ) . '</label><br/>';
        echo '<input type="text" name="address" id="address" size="58" maxlength="100" style="width:500px;" value="' . esc_attr( $pr['sa'] ) . '" spellcheck="true" autocomplete="off"';
        if ( 'google' === $this->easymap_map_provider ) {
            echo ' required';
        }
        echo ' />';
        echo '</div>';
        echo '<div>';
        echo '<label for="number" title="' . esc_html__( 'Street number', 'easymap' ) . '">&nbsp;#</label><br/>';
        echo '<input type="text" name="number" id="number" size="5" maxlength="20" style="width:72px;" value="' . esc_attr( $pr['sn'] ) . '" spellcheck="false" autocomplete="off" />';
        echo '</div>';
        echo '<div>';
        echo '<div style="padding-top:3px;">' . esc_html__( 'Active', 'easymap' ) . '</div>';
        echo '<fieldset style="padding-top:10px;display:flex;flex-direction:row;flex-wrap:wrap;">';
        echo '&nbsp;<input type="radio" name="active" id="active_yes" value="1" ' . ( $pr['ac'] ? 'checked="checked" ':'' ) . '/> ';
        echo '<label for="active_yes" style="padding-left:0px;padding-right:15px;">' . esc_html__( 'Yes', 'default' ) . '</label>';
        echo '<input type="radio" name="active" id="active_no" value="0" ' . ( empty( $pr['ac'] ) ? 'checked="checked" ':'' ) . '/> ';
        echo '<label for="active_no" style="padding-left:0px;">' . esc_html__( 'No', 'default' ) . '</label>';
        echo '</fieldset>';
        echo '</div>';
        echo '</div>';
        // Row #3
        echo '<div class="easymap-form-row" style="padding-bottom:5px;">';
        echo '<div>';
        echo '<label for="zip">' . esc_html__( 'Postal code', 'easymap' ) . '</label><br/>';
        echo '<input type="text" name="zip" id="zip" size="10" maxlength="100" style="width:114px;" value="' . esc_attr( $pr['pc'] ) . '" spellcheck="false" autocomplete="off" />';
        echo '</div>';
        echo '<div>';
        echo '<label for="city">' . esc_html__( 'City', 'easymap' ) . '</label><br/>';
        echo '<input type="text" name="city" id="city" size="31" maxlength="100" style="width:286px;" value="' . esc_attr( $pr['ci'] ) . '" spellcheck="false" autocomplete="off" />';
        echo '</div>';
        echo '<div>';
        echo '<label for="state">' . esc_html__( 'State', 'easymap' ) . '</label><br/>';
        echo '<input type="text" name="state" id="state" size="17" maxlength="100" style="width:170px;" value="' . esc_attr( $pr['st'] ) . '" spellcheck="false" autocomplete="off" />';
        echo '</div>';
        echo '</div>';
        // Row #4
        echo '<div class="easymap-form-row" style="padding-bottom:5px;">';
        echo '<div>';
        echo '<label for="email">' . esc_html__( 'E-mail', 'easymap' ) . '</label><br/>';
        echo '<input type="text" name="email" id="email" size="20" maxlength="100" style="width:200px;" value="' . esc_attr( $pr['em'] ) . '" spellcheck="false" autocomplete="off" />';
        echo '</div>';
        echo '<div>';
        echo '<label for="phone">' . esc_html__( 'Phone', 'easymap' ) . '</label><br/>';
        echo '<input type="text" name="phone" id="phone" size="20" maxlength="100" style="width:200px;" value="' . esc_attr( $pr['ph'] ) . '" spellcheck="false" autocomplete="off" />';
        echo '</div>';
        echo '<div>';
        echo '<label for="website">' . esc_html__( 'Website', 'easymap' ) . '</label><br/>';
        echo '<input type="text" name="website" id="website" size="28" maxlength="100" style="width:336px;" value="' . esc_attr( $pr['ws'] ) . '" spellcheck="false" autocomplete="off" />';
        echo '</div>';
        echo '</div>';
        // Row #5
        echo '<div class="easymap-form-row" style="padding-bottom:5px;">';
        echo '<div>';
        echo '<label for="pos_lat">' . esc_html__( 'Latitude', 'easymap' ) . '</label><br/>';
        echo '<input type="text" name="pos_lat" id="pos_lat" size="20" maxlength="32" style="width:200px;" value="' . esc_attr( $pr['la'] ) . '" spellcheck="false" autocomplete="off" />';
        echo '</div>';
        echo '<div>';
        echo '<label for="pos_long">' . esc_html__( 'Longitude', 'easymap' ) . '</label><br/>';
        echo '<input type="text" name="pos_long" id="pos_long" size="20" maxlength="32" style="width:200px;" value="' . esc_attr( $pr['lo'] ) . '" spellcheck="false" autocomplete="off" />';
        echo '</div>';
        echo '<div>';
        echo '<label for="alias">' . esc_html__( 'Location alias', 'easymap' ) . '</label><br/>';
        echo '<input type="text" name="alias" id="alias" size="28" maxlength="64" style="width:336px;" value="' . esc_attr( $pr['al'] ) . '" spellcheck="false" autocomplete="off" />';
        echo '</div>';
        echo '</div>';
        // Description
        echo '<div class="easymap-form-row" style="padding-bottom:5px;">';
        echo '<div style="flex: 1 !important;">';
        echo '<label for="description">' . esc_html__( 'Description (HTML allowed)', 'easymap' ) . '</label><br/>';
        echo '<textarea name="description" id="description" rows="6" style="width:100% !important;min-width:450px;">' .
             esc_textarea( $pr['no'] ) .
             '</textarea>';
        echo '</div>';
        echo '</div>';
        echo '<div class="easymap-form-row" style="padding-bottom:5px;">';
        echo '<div>';
        submit_button( __( 'Save', 'easymap' ), 'primary', 'submit_location', false );
        echo '&nbsp;';
        echo '<a href="' . esc_url( $cancel_url ) . '" class="button cancel">' . esc_html__( 'Cancel', 'easymap' ) . '</a>';
        echo '</div>';
        echo '<div style="margin-left:auto;">';
        echo '<input type="reset" name="reset_location" id="reset_location" class="button button-secondary" value="' . esc_html__( 'Reset form data', 'easymap' ) . '" />';
        echo '</div>';
        echo '</div>';
        echo '</div>';//easymap-form-edit-pricol

        echo '<div class="easymap-form-edit-seccol" id="easymap-location-secondary">';
        if ( 'google' === $this->easymap_map_provider ) {
            echo '<h2 style="padding-left:0;padding-bottom:0;">' . esc_html__( 'Google Maps lookup', 'easymap' ) . '</h2>';
            $this->easymap_location_geocoding( $pr );
        } else {
            echo '<p>' . esc_html__( 'Enter latitude and longitude from a source you can use with OpenStreetMap.', 'easymap' ) . '</p>';
        }
        echo '</div></div></form></div></div>';
        ob_end_flush();
    }

    protected function easymap_location_geocoding( array $location ) {
        if ( '' === $this->easymap_google_geocoding_api_key ) {
            echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=easymap' ) ) . '">' .
                 esc_html__( 'Configure a Google Geocoding API key to perform lookups', 'easymap' ) . '</a></p>';
            return;
        }
        if ( '' === trim( $location['sa'] ) ) {
            echo '<p>' . esc_html__( 'Please specify, as a minimum, the location street address to perform a Google Maps lookup', 'easymap' ) . '</p>';
            return;
        }

        $address = [
            trim( $location['sa'] . ' ' . $location['sn'] ),
            trim( $location['pc'] . ' ' . $location['ci'] ),
            trim( $location['st'] ),
            $this->easymap_google_country,
        ];
        $url = add_query_arg( array_map( 'rawurlencode', [
            'address' => implode( ',', array_filter( $address ) ),
            'key'     => $this->easymap_google_geocoding_api_key,
            'region'  => $this->easymap_google_region,
        ] ), 'https://maps.googleapis.com/maps/api/geocode/json' );
        $response = wp_safe_remote_get( $url, ['timeout' => 5, 'redirection' => 0] );
        $body = 200 === (int)wp_remote_retrieve_response_code( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
        $result = $body['results'][0] ?? null;
        $lat = $this->easymap_coordinate( $result['geometry']['location']['lat'] ?? null, 90 );
        $lng = $this->easymap_coordinate( $result['geometry']['location']['lng'] ?? null, 180 );
        if ( 'OK' !== ( $body['status'] ?? '' ) || false === $lat || false === $lng || '' === $lat || '' === $lng ) {
            echo '<div class="easymap-error">' . esc_html__( 'Unable to retrieve information from Google Maps', 'easymap' ) . '</div>';
            return;
        }

        if ( isset( $result['formatted_address'] ) && is_string( $result['formatted_address'] ) ) {
            echo '<p><strong>' . esc_html__( 'Address', 'easymap' ) . '</strong><br/>' .
                 esc_html( $result['formatted_address'] ) . '</p>';
        }
        echo '<p><strong>' . esc_html__( 'Geolocation', 'easymap' ) . '</strong><br/>' .
             esc_html( $lat . ', ' . $lng ) . '</p>';
        echo '<button type="button" class="button" id="easymap_copygeo" data-coord="' . esc_attr( $lat . ',' . $lng ) . '">' .
             esc_html__( 'Copy', 'easymap' ) . '&nbsp;' . wp_kses_post( $this->easymap_make_icon_html( 'copy' ) ) . '</button>';
    }

    protected function easymap_marker_content( array $location ) : string {
        $html = '<div id="easymap-info-window">';
        $html .= '<div class="easymap-info-title">' . esc_html( $location['na'] ) . '</div>';
        $contact = array(
            'website' => [$location['ws'], esc_url( $location['ws'], ['http', 'https'] )],
            'email'   => [$location['em'], esc_url( 'mailto:' . sanitize_email( $location['em'] ), ['mailto'] )],
            'phone'   => [$location['ph'], esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $location['ph'] ), ['tel'] )],
        );
        $links = '';
        foreach ( $contact as $class => [$label, $url] ) {
            if ( '' === $label ) {
                continue;
            }
            $text = esc_html( $label );
            if ( ! in_array( $url, ['', 'mailto:', 'tel:'], true ) ) {
                $target = 'website' === $class ? ' target="_blank" rel="noopener noreferrer"' : '';
                $text = '<a class="easymap-info-link" href="' . $url . '"' . $target . '>' . $text . '</a>';
            }
            $links .= '<div class="easymap-info-' . esc_attr( $class ) . '">' . $text . '</div>';
        }
        if ( '' !== $links ) {
            $html .= '<div class="easymap-info-contact">' . $links . '</div>';
        }
        if ( '' !== $location['sa'] || '' !== $location['ci'] || '' !== $location['st'] ) {
            $fields = [
                '{streetname}'   => esc_html( $location['sa'] ),
                '{streetnumber}' => esc_html( $location['sn'] ),
                '{city}'         => esc_html( $location['ci'] ),
                '{state}'        => esc_html( $location['st'] ),
                '{postalcode}'   => esc_html( $location['pc'] ),
                '{br}'           => '<br/>',
            ];
            $template = $this->easymap_template_to_data( (int)$this->easymap_google_marker_address_template );
            $address = preg_replace_callback( '/\{[\w+]+\}/', static function ( array $match ) use ( $fields ) {
                return( $fields[$match[0]] ?? '' );
            }, $template );
            $html .= '<div class="easymap-info-address">' . wp_kses_post( $address ) . '</div>';
        }
        if ( '' !== $location['no'] ) {
            $html .= '<div class="easymap-info-description"><div class="easymap-info-description-text">';
            $html .= wp_kses_post( nl2br( $location['no'] ) );
            $html .= '</div></div>';
        }
        return( $html . '</div>' );
    }

    protected function easymap_map_markers( string $selection ) : array {
        $locations = $this->easymap_location_list;
        if ( '' !== $selection ) {
            $aliases = array();
            foreach ( $locations as $id => $location ) {
                if ( '' !== $location['al'] ) {
                    $aliases[$this->Utility->x_strtolower( $location['al'] )] = $id;
                }
            }
            $selected = array();
            foreach ( explode( ',', $selection, 255 ) as $term ) {
                $term = trim( $this->Utility->x_strtolower( $term ) );
                $id = $this->easymap_location_id( $term ) ?: ( $aliases[$term] ?? 0 );
                if ( $id ) {
                    $selected[$id] = $locations[$id];
                }
            }
            $locations = $selected;
        }

        $markers = array();
        foreach ( $locations as $location ) {
            if ( ! $location['ac'] ) {
                continue;
            }
            $lat = $this->easymap_coordinate( $location['la'], 90 );
            $lng = $this->easymap_coordinate( $location['lo'], 180 );
            if ( ! is_string( $lat ) || '' === $lat || ! is_string( $lng ) || '' === $lng ) {
                continue;
            }
            $markers[] = [
                'title'    => $location['na'],
                'position' => ['lat' => (float)$lat, 'lng' => (float)$lng],
                'content'  => $this->easymap_marker_content( $location ),
            ];
        }
        return( $markers );
    }

    protected function easymap_leaflet_tiles() : array {
        $defaults = [
            'url' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
            'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        ];
        $layer = apply_filters( 'easymap_leaflet_tiles', $defaults );
        if ( ! is_array( $layer ) || ! is_string( $layer['url'] ?? null ) || ! is_string( $layer['attribution'] ?? null ) ) {
            return( $defaults );
        }

        $tokens = ['{z}' => '%7Bz%7D', '{x}' => '%7Bx%7D', '{y}' => '%7By%7D'];
        $template = strtr( $layer['url'], $tokens );
        if ( false !== strpbrk( $template, '{}' ) ) {
            return( $defaults );
        }
        $url = esc_url_raw( $template, ['https'] );
        $parts = wp_parse_url( $url );
        if ( 'https' !== ( $parts['scheme'] ?? '' ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ||
             'tile.openstreetmap.org' === strtolower( rtrim( $parts['host'], '.' ) ) ) {
            return( $defaults );
        }
        foreach ( $tokens as $token ) {
            if ( false === strpos( $url, $token ) ) {
                return( $defaults );
            }
        }
        $attribution = trim( wp_kses( $layer['attribution'], ['a' => ['href' => true]], ['https'] ) );
        if ( '' === $attribution ) {
            return( $defaults );
        }
        return( ['url' => strtr( $url, array_flip( $tokens ) ), 'attribution' => $attribution] );
    }

    protected function easymap_enqueue_leaflet() {
        $leaflet = plugin_dir_url( __FILE__ ) . 'externals/leaflet/';
        $version = '1.9.4';
        wp_enqueue_style( 'easymap-leaflet', $leaflet . 'leaflet.css', [], $version );
        wp_enqueue_script( 'easymap-leaflet', $leaflet . 'leaflet.js', [], $version, true );
        wp_enqueue_script( 'easymap-public-leaflet', plugin_dir_url( __FILE__ ) . 'js/easymap-public-leaflet.js',
                           ['easymap-leaflet'], $this->easymap_resource_mtime( __DIR__ . '/js/easymap-public-leaflet.js' ), true );
    }

    protected function easymap_enqueue_google_maps() {
        $url = add_query_arg( array_map( 'rawurlencode', [
            'key'      => $this->easymap_google_geodata_api_key,
            'callback' => 'easymap_initmap',
            'v'        => 'weekly',
            'region'   => $this->easymap_google_region,
            'language' => $this->easymap_google_language,
        ] ), 'https://maps.googleapis.com/maps/api/js' );
        wp_enqueue_script( 'easymap-public', plugin_dir_url( __FILE__ ) . 'js/easymap-public.js',
                           array(), $this->easymap_resource_mtime( __DIR__ . '/js/easymap-public.js' ), true );
        wp_enqueue_script( 'easymap-google-maps', esc_url_raw( $url ), ['easymap-public'], null, true );
    }

    /**
     * Render [easymap_map].
     *
     * @since 1.0.0
     */
    public function easymap_shortcode_map( $atts, $content, $tag ) {
        $google = 'google' === $this->easymap_map_provider;
        if ( $this->easymap_did_map_shortcode || ( $google && '' === $this->easymap_google_geodata_api_key ) ) {
            return( '' );
        }
        $this->easymap_did_map_shortcode = true;

        $atts = shortcode_atts( [
            'markers'    => '',
            'greedy'     => $this->easymap_google_greedy_control,
            'fullscreen' => $this->easymap_google_show_fullscreen,
            'streetview' => $this->easymap_google_show_streetview,
            'poi'        => $this->easymap_google_show_poi,
            'transit'    => $this->easymap_google_show_transit,
            'landscape'  => $this->easymap_google_show_landscape,
            'zoom'       => $this->easymap_google_start_zoom,
        ], $atts, 'easymap_map' );

        $center = null;
        $lat = $this->easymap_google_start_lat;
        $lng = $this->easymap_google_start_lng;
        if ( is_string( $lat ) && '' !== $lat && is_string( $lng ) && '' !== $lng ) {
            $center = ['lat' => (float)$lat, 'lng' => (float)$lng];
        }
        $settings = [
            'center'    => $center,
            'zoom'      => (int)$this->easymap_validate_setting( $atts['zoom'], 'zoom' ),
            'markers'   => $this->easymap_map_markers( (string)$atts['markers'] ),
        ];
        if ( $google ) {
            $settings += $this->easymap_google_map_settings( $atts );
        } else {
            $settings['tiles'] = $this->easymap_leaflet_tiles();
        }
        $data = wp_json_encode( $settings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
        if ( false === $data ) {
            return( '' );
        }

        if ( $google ) {
            $this->easymap_enqueue_google_maps();
        } else {
            $this->easymap_enqueue_leaflet();
        }
        return( '<div id="easymap-map" class="easymap-map" role="region" aria-label="' . esc_attr__( 'Location map', 'easymap' ) .
                '" data-easymap="' . esc_attr( $data ) . '"></div>' );
    }

    protected function easymap_google_map_settings( array $atts ) : array {
        foreach ( ['greedy', 'fullscreen', 'streetview', 'poi', 'transit', 'landscape'] as $key ) {
            $atts[$key] = in_array( strtolower( (string)$atts[$key] ), ['1', 'true'], true );
        }
        return [
            'greedy'    => $atts['greedy'],
            'fullscreen' => $atts['fullscreen'],
            'streetview' => $atts['streetview'],
            'type'      => $this->easymap_google_show_typeselector,
            'animate'   => $this->easymap_google_marker_animation,
            'hover'     => $this->easymap_google_marker_hovereffect,
            'styles'    => [
                ['featureType' => 'poi', 'elementType' => 'labels', 'stylers' => [['visibility' => $atts['poi'] ? 'on' : 'off']]],
                ['featureType' => 'transit', 'elementType' => 'labels', 'stylers' => [['visibility' => $atts['transit'] ? 'on' : 'off']]],
                ['featureType' => 'landscape', 'elementType' => 'labels', 'stylers' => [['visibility' => $atts['landscape'] ? 'on' : 'off']]],
            ],
        ];
    }
    /**
     * Init public facing side.
     *
     * @since 1.0.0
     */
    public function easymap_setup_public() {
        if ( is_admin() ) {
            return;
        }
        add_shortcode( 'easymap_map', [ $this, 'easymap_shortcode_map' ] );
    }
    /**
     * Setup language support.
     *
     * @since 1.0.0
     */
    public function setup_locale() {
        load_plugin_textdomain( 'easymap', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
    }
    /**
     * Run plugin.
     *
     * Basically "enqueues" WordPress actions and lets WordPress do its thing.
     *
     * @since 1.0.0
     */
    public function run() {
        add_action( 'init', [$this, 'setup_locale'] );
        if ( is_admin() ) {
            add_action( 'admin_enqueue_scripts', [$this, 'easymap_setup_admin_css'] );
            add_action( 'admin_head-easymap_page_easymap-locations', [$this, 'easymap_admin_locations_css'] );
            add_action( 'admin_menu', [$this, 'easymap_menu'] );
            add_action( 'admin_init', [$this, 'easymap_settings'] );
        } else {
            add_action( 'wp_enqueue_scripts', [$this, 'easymap_setup_public_css'] );
            add_action( 'wp_loaded', [$this, 'easymap_setup_public'] );
        }
    }

}// EasyMap


/**
 * Run plugin
 *
 * @since 1.0.0
 */
function run_easymaps() {
    $plugin = EasyMap::getInstance( EASYMAP_VERSION );
    $plugin->run();
}

function easymap_activate() {
    if ( ! get_option( 'easymap-location-list' ) && ! get_option( 'easymap-google-geodata-api-key' ) &&
         ! get_option( 'easymap-google-geocoding-api-key' ) ) {
        add_option( 'easymap-map-provider', 'leaflet' );
    }
}

register_activation_hook( __FILE__, __NAMESPACE__ . '\\easymap_activate' );
run_easymaps();
