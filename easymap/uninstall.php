<?php
/**
 * EasyMap is uninstalled.
 *
 * @link              https://code.webbplatsen.net/wordpress/easymap/
 * @since             1.0.0
 * @package           EasyMap
 * @author            Joaquim Homrighausen <joho@webbplatsen.se>
 *
 * uninstall.php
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

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

if ( '1' !== (string)get_option( 'easymap-settings-remove', '0' ) ) {
    return;
}

require_once __DIR__ . '/include/easymap-options.inc.php';

foreach ( array_keys( easymap_options() ) as $easymap_option ) {
    delete_option( $easymap_option );
}
delete_option( 'easymap-location-list' );
delete_option( 'easymap-start-zoom' );
delete_option( 'easymap-google-default-marker-color' );
