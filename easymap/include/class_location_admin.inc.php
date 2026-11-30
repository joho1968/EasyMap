<?php
/**
 * EasyMap Location List Admin Class
 *
 * @since      1.0.0
 * @package    EasyMap
 * @subpackage easymap/includes
 * @author     Joaquim Homrighausen <joho@webbplatsen.se>
 *
 * class_location_admin.inc.php
 * Copyright 2021-2025 Joaquim Homrighausen where applicable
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
if ( ! defined( 'EASYMAP_WORDPRESS_PLUGIN' ) ) {
    die( '-1' );
}

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once( ABSPATH . 'wp-admin/includes/class-wp-list-table.php' );
}
if ( ! defined( 'EASYMAP_LOCATION_LIST_PAGE_NAME' ) ) {
    define( 'EASYMAP_LOCATION_LIST_PAGE_NAME', 'easymap-locations'   );
}

class EasyMap_Location_List extends \WP_List_Table {
    public static $instance = null;
    protected $Utility;                                         // @since 1.0.1
    protected int $easymap_icon_style;                          // @since 1.0.0
    protected $easymap_location_list;                           // @since 1.0.0
    protected $collator;                                        // @since 1.0.0
    protected $locale;                                          // @since 1.0.0
    protected array $navigation;

    public static function getInstance( int $icon_style, array $location_list, string $locale, $Utility, array $navigation = array() ) {
        null === self::$instance AND self::$instance = new self( $icon_style, $location_list, $locale, $Utility, $navigation );
        return( self::$instance );
    }
    /**
    * Start me up ...
    */
    public function __construct( int $icon_style, array $location_list, string $locale, $Utility, array $navigation = array() ) {
        parent::__construct( array(
                                'singular' => 'easymap-location',
                                'plural'   => 'easymap-locations',
                                'ajax'     => false,
                                )
                            );
        $this->Utility = $Utility;
        $this->easymap_icon_style = $icon_style;
        $this->easymap_location_list = $location_list;
        $this->navigation = $navigation;
        if ( empty( $locale ) ) {
            $locale = 'en_US.UTF-8';
        }
        $this->locale = $locale;
        if ( function_exists( 'collator_create' ) ) {
            $this->collator = collator_create( $this->locale );
            if ( ! is_object( $this->collator ) ) {
                error_log( basename(__FILE__) . ' (' . __FUNCTION__ . '): Unable to create collator ("' . intl_get_error_message() . '")');
                $this->collator = false;
            }
        } else {
            $this->collator = false;
        }
    }

    /**
     * Text displayed when no items are available
     *
     * @since 1.0.0
     */
    public function no_items() {
        echo esc_html__( 'No locations', 'easymap' );
    }
    /**
     * Define our table columns.
     *
     * @since 1.0.0
     * @return array $columns, array of columns in table
     */
    public function get_columns() : array {
        $table_columns = array(
            //'cb'           =>   '<input type="checkbox" />',
            'id'   => __( 'ID', 'easymap' ),
            'al'   => __( 'Alias', 'easymap' ),
            'na'   => __( 'Name', 'easymap' ),
            'ci'   => __( 'City', 'easymap' ),
            'ac'   => __( 'Active', 'easymap' ),
            );
        return( $table_columns );
    }
     /**
     * Defined sortable columns.
     *
     * @since 1.0.0
     * @return array $sortable, the columns that can be sorted by.
     */
    protected function get_sortable_columns() : array {
        $sortable = array(
                'id' => array( 'id', true  ),
                'al' => array( 'al', true  ),
                'na' => array( 'na', true  ),
                'ci' => array( 'ci', true  ),
                'ac' => array( 'ac', true  ),
        );
        return( $sortable );
    }
    protected function location_edit_url( $location ) : string {
        $args = $this->navigation + ['page' => EASYMAP_LOCATION_LIST_PAGE_NAME, 'action' => 'edit', 'location' => $location];
        return( add_query_arg( array_map( 'rawurlencode', $args ), admin_url( 'admin.php' ) ) );
    }

    public function extra_tablenav( $which ) {
        if ( 'top' === $which ) {
            echo '<a href="' . esc_url( $this->location_edit_url( 'new' ) ) . '" class="button">' .
                 esc_html__( 'Add new location', 'easymap' ) . '</a>';
        }
    }

    public function column_default( $item, $column_name ) {
        switch ( $column_name ) {
            case 'id':
            case 'al':
            case 'na':
            case 'ci':
                if ( '' !== (string)$item[$column_name] ) {
                    return( '<a href="' . esc_url( $this->location_edit_url( (string)$item['id'] ) ) . '">' .
                            esc_html( $item[$column_name] ) . '</a>' );
                }
                break;
            case 'ac':
                return( $item['ac'] ? esc_html__( 'Yes', 'default' ) : esc_html__( 'No', 'default' ) );
        }
        return( '' );
    }

    /**
     * Setup data
     *
     * @since 1.0.0
     */
    public function prepare_items() {
        $this->_column_headers = array(
            $this->get_columns(),
            array(),
            $this->get_sortable_columns(),
        );
        $locations = $this->get_locations( $this->navigation['s'] ?? '' );
        // Handle pagination
        $locations_per_page = $this->get_items_per_page( 'locations_per_page' );
        $list_page = $this->get_pagenum();
        // Hand it over to WP
        // We need to manually slice the data based on the current pagination
        $this->items = array_slice( $locations, ( ( $list_page - 1 ) * $locations_per_page ), $locations_per_page );
        // set the pagination arguments
        $total_locations = count( $locations );
        $this->set_pagination_args( array (
            'total_items' => $total_locations,
            'per_page'    => $locations_per_page,
            'total_pages' => ceil( $total_locations / $locations_per_page )
        ) );
    }

    /**
     * Fetch locations from "DB".
     *
     * Since we don't store locations in the database, we fetch them from memory.
     *
     * @since 1.0.0
     */
    protected function get_locations( string $search_string ) : array {
        $db_results = array();
        if ( ! empty( $search_string ) ) {
            $is_numeric = is_numeric( $search_string );
            foreach( $this->easymap_location_list as $k => $v ) {
                if ( empty( $v['na'] ) ) {
                    continue;
                }
                if ( $is_numeric ) {
                    // This will match '11' with '11', '110', '115', etc.
                    $match = $this->Utility->x_strpos( (string)$v['id'], $search_string ) === 0;
                } else {
                    // This will match anywhere in the string, insensitively
                    $match = ( $this->Utility->x_stripos( $v['na'], $search_string ) !== false
                               ||
                               $this->Utility->x_stripos( $v['al'], $search_string ) !== false
                               ||
                               $this->Utility->x_stripos( $v['ci'], $search_string ) !== false );
                }
                if ( $match ) {
                    $db_results[] = $v;
                }
            }
        } else {
            foreach( $this->easymap_location_list as $k => $v ) {
                if ( empty( $v['na'] ) ) {
                    continue;
                }
            $db_results[] = $v;
            }
        }
        //error_log(print_r($db_results, true));
        // Possibly execute sorting
        if ( count( $db_results ) > 0 ) {
            uasort( $db_results, array( $this, 'handle_sorting' ) );
        }
        return( $db_results );
    }

    /**
     * Handle sorting
     */
    public function handle_sorting( $a, $b ) {
        $order_by = $this->navigation['orderby'] ?? 'id';
        $order_how = $this->navigation['order'] ?? 'asc';
        $result = 0;

        switch( $order_by ) {
            case 'na':// Name
            case 'al':// Alias
            case 'ci':// City
                // Do actual comparison
                if ( is_object( $this->collator ) ) {
                    $result = collator_compare( $this->collator, $a[$order_by], $b[$order_by] );
                    if ( $result === false ) {
                        error_log( basename( __FILE__ ) . ' (' . __FUNCTION__ .'): ' . collator_get_error_message( $this->collator ) );
                        $this->collator = false;
                        $result = strcoll( $a[$order_by], $b[$order_by] );
                    }
                } else {
                    $result = strcoll( $a[$order_by], $b[$order_by] );
                }
                break;
            case 'id':
                $result = (int)$a[$order_by] - (int)$b[$order_by];
                break;
            case 'ac':// Active, @since 1.1.0
                $result = (int)$a[$order_by] - (int)$b[$order_by];
                if ( $result === 0 ) {
                    // Make search result less jumpy on equal status
                    $result = (int)$a['id'] - (int)$b['id'];
                }
                break;
            default:
                break;
        }
        return( ( $order_how === 'asc' ) ? $result : -$result );
    }

}// EasyMap_Location_List
