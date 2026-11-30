<?php
/**
 * EasyMap options.
 *
 * @package EasyMap
 */
namespace easymap;

defined( 'ABSPATH' ) || exit;

function easymap_options() : array {
    return array(
        'easymap-map-provider'                           => 'provider',
        'easymap-google-disable-notifications'           => 'toggle',
        'easymap-google-geodata-api-key'                 => 'key',
        'easymap-google-geocoding-api-key'               => 'key',
        'easymap-google-language'                        => 'locale',
        'easymap-google-region'                          => 'locale',
        'easymap-google-country'                         => 'country',
        'easymap-google-start-lat'                       => 'latitude',
        'easymap-google-start-lng'                       => 'longitude',
        'easymap-google-start-zoom'                      => 'zoom',
        'easymap-google-show-poi'                        => 'toggle',
        'easymap-google-show-transit'                    => 'toggle',
        'easymap-google-show-landscape'                  => 'toggle',
        'easymap-google-show-typeselector'               => 'toggle',
        'easymap-google-show-fullscreen'                 => 'toggle',
        'easymap-google-show-streetview'                 => 'toggle',
        'easymap-google-greedy-control'                  => 'toggle',
        'easymap-google-marker-animation'                => 'toggle',
        'easymap-google-marker-hovereffect'               => 'toggle',
        'easymap-google-marker-address-template'         => 'template_id',
        'easymap-google-marker-address-data'             => 'template',
        'easymap-settings-remove'                       => 'toggle',
        'easymap-form-tab'                              => 'tab',
    );
}
