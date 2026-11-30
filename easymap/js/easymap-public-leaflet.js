/**
 * EasyMap Leaflet map.
 */
(function() {
    'use strict';

    const container = document.getElementById( 'easymap-map' );
    if ( ! container || ! window.L ) {
        return;
    }
    const leaflet = window.L.noConflict();
    const settings = JSON.parse( container.getAttribute( 'data-easymap' ) );
    const map = leaflet.map( container, {scrollWheelZoom: false} );
    const bounds = leaflet.latLngBounds( [] );
    const popupWidth = Math.max( 120, Math.min( 360, container.clientWidth - 70 ) );
    settings.markers.forEach( function( marker ) {
        leaflet.marker( marker.position, {title: marker.title, alt: marker.title} )
            .addTo( map )
            .bindPopup( marker.content, {maxWidth: popupWidth} );
        bounds.extend( marker.position );
    } );

    if ( settings.center ) {
        map.setView( settings.center, settings.zoom || 12 );
    } else if ( bounds.isValid() ) {
        map.fitBounds( bounds, {maxZoom: 16, padding: [24, 24]} );
        if ( settings.zoom ) {
            map.setZoom( settings.zoom );
        }
    } else {
        map.setView( [0, 0], settings.zoom || 2 );
    }

    leaflet.tileLayer( settings.tiles.url, {maxZoom: 19, attribution: settings.tiles.attribution} ).addTo( map );
})();
