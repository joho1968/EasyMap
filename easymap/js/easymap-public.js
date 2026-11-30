/**
 * EasyMap public map.
 */
(function() {
    'use strict';

    const markerDefault = {url: 'https://maps.google.com/mapfiles/ms/icons/red-dot.png'};
    const markerHover = {url: 'https://maps.google.com/mapfiles/ms/icons/yellow-dot.png'};

    function addMarker(map, info, marker, settings) {
        const pin = new google.maps.Marker({
            map: map,
            position: marker.position,
            title: marker.title,
            icon: markerDefault
        });
        let bounceTimer;

        if (settings.hover || settings.animate) {
            pin.addListener('mouseover', function() {
                if (settings.hover) {
                    pin.setIcon(markerHover);
                }
                if (settings.animate && !pin.getAnimation()) {
                    clearTimeout(bounceTimer);
                    bounceTimer = setTimeout(function() {
                        pin.setAnimation(google.maps.Animation.BOUNCE);
                    }, 250);
                }
            });
            pin.addListener('mouseout', function() {
                if (settings.hover) {
                    pin.setIcon(markerDefault);
                }
                if (settings.animate) {
                    clearTimeout(bounceTimer);
                    pin.setAnimation(null);
                }
            });
        }

        pin.addListener('click', function() {
            info.setContent(marker.content);
            info.open(map, pin);
        });
    }

    window.easymap_initmap = function() {
        const container = document.getElementById('easymap-map');
        if (!container) {
            return;
        }
        const settings = JSON.parse(container.getAttribute('data-easymap'));
        const options = {
            center: settings.center || {lat: 0, lng: 0},
            zoom: settings.zoom || 2,
            zoomControl: true,
            mapTypeControl: settings.type,
            streetViewControl: settings.streetview,
            fullscreenControl: settings.fullscreen,
            styles: settings.styles
        };
        if (!settings.fullscreen) {
            options.zoomControlOptions = {position: google.maps.ControlPosition.TOP_RIGHT};
        }
        if (settings.greedy) {
            options.gestureHandling = 'greedy';
        }

        const map = new google.maps.Map(container, options);
        const info = new google.maps.InfoWindow();
        const bounds = new google.maps.LatLngBounds();
        map.addListener('click', function() {
            info.close();
        });
        settings.markers.forEach(function(marker) {
            addMarker(map, info, marker, settings);
            bounds.extend(marker.position);
        });
        if (settings.markers.length) {
            if (settings.zoom) {
                google.maps.event.addListenerOnce(map, 'idle', function() {
                    map.setZoom(settings.zoom);
                });
            }
            map.fitBounds(bounds);
            map.panToBounds(bounds);
        }
    };
})();
