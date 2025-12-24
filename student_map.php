<?php
session_start();
if (!isset($_SESSION['student_id'])) { header('Location: student_login.php'); exit(); }
require_once __DIR__ . '/i18n.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('map.title'); ?></title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    <?php include __DIR__ . '/ui_toggles.php'; ?>
    
    <!-- Theme Manager - Load early to prevent flash -->
    <script src="assets/theme-manager.js"></script>
    
    <style>
        /* === THEME: Blue & White (Light) / Black & Blue (Dark) === */
        :root {
            --accent-blue: #0d6efd;
            --transition-fast: 180ms;
            --radius: 12px;

            /* Light mode */
            --bg: #f8f9fa;
            --surface: #ffffff;
            --text: #1a202c;
            --muted: #64748b;
            --card-shadow: 0 4px 12px rgba(0,0,0,0.08);
            --button-text: #ffffff;
            --border-color: rgba(0,0,0,0.1);
        }

        [data-theme="dark"] {
            --bg: #1a1d23;
            --surface: #252932;
            --text: #e2e8f0;
            --muted: #94a3b8;
            --card-shadow: 0 4px 12px rgba(0,0,0,0.3);
            --button-text: #ffffff;
            --border-color: rgba(255,255,255,0.12);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body { 
            font-family: 'Cairo', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
            transition: background var(--transition-fast) ease, color var(--transition-fast) ease;
        }
        #map { height: calc(100vh - 80px); margin: 80px 12px 12px; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,.2); }
        .map-legend { position: fixed; inset-inline-end: 16px; inset-block-start: 90px; z-index: 1000; }
        .map-legend .card { 
            padding: 10px 12px; 
            background: var(--surface) !important; 
            color: var(--text); 
            border: 1px solid var(--border-color); 
            border-radius: var(--radius); 
            box-shadow: var(--card-shadow); 
        }
        .route-controls { position: fixed; inset-inline-end: 16px; inset-block-start: 16px; z-index: 1000; }
        .route-controls .card { 
            padding: 10px 12px; 
            background: var(--surface) !important; 
            border-radius: var(--radius); 
            box-shadow: var(--card-shadow); 
            color: var(--text); 
            border: 1px solid var(--border-color); 
            min-width: 200px; 
        }
        .route-dropdown { position: relative; display: inline-block; }
        .route-dropdown-btn { 
            padding: 10px 14px; 
            background: var(--accent-blue); 
            color: var(--button-text); 
            border: none; 
            border-radius: var(--radius); 
            cursor: pointer; 
            font-weight: 600; 
            box-shadow: 0 3px 10px rgba(13,110,253,0.3); 
            transition: all var(--transition-fast) ease;
        }
        .route-dropdown-btn:hover { 
            opacity: 0.85;
            transform: translateY(-2px); 
            box-shadow: 0 5px 15px rgba(13,110,253,0.4); 
        }
        .route-dropdown-content { 
            display: none; 
            position: absolute; 
            background: var(--surface) !important; 
            min-width: 200px; 
            box-shadow: var(--card-shadow); 
            border-radius: var(--radius); 
            z-index: 1001; 
            top: 100%; 
            left: 0; 
            margin-top: 5px; 
            border: 1px solid var(--border-color); 
        }
        
        /* RTL support for Arabic */
        [dir="rtl"] .route-dropdown-content {
            left: auto;
            right: 0;
        }
        
        /* Responsive positioning to prevent overflow */
        @media (max-width: 768px) {
            .route-dropdown-content {
                left: auto;
                right: 0;
                min-width: 180px;
            }
            .route-controls {
                inset-inline-end: 8px;
                inset-block-start: 16px;
            }
        }
        .route-dropdown-content.show { display: block !important; }
        .route-dropdown-content .card { 
            margin: 0; 
            box-shadow: none; 
            border: none; 
            background: var(--surface) !important; 
            color: var(--text); 
        }
        .route-controls strong { color: var(--text); font-size: 1rem; }
        .route-btn { 
            padding: 8px 14px; 
            margin: 6px 0; 
            border: none; 
            border-radius: var(--radius); 
            color: var(--button-text); 
            cursor: pointer; 
            font-size: 0.9rem; 
            width: 100%; 
            font-weight: 600; 
            transition: all var(--transition-fast) ease; 
        }
        #findClosestBtn { 
            background: var(--accent-blue); 
            box-shadow: 0 3px 10px rgba(13,110,253,0.3); 
        }
        #findClosestBtn:hover { 
            opacity: 0.85;
            transform: translateY(-2px); 
            box-shadow: 0 5px 15px rgba(13,110,253,0.4); 
        }
        #clearRouteBtn { 
            background: #e74c3c; 
            color: white;
            box-shadow: 0 3px 10px rgba(231, 76, 60, 0.3); 
        }
        #clearRouteBtn:hover { 
            background: #c0392b; 
            transform: translateY(-2px); 
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4); 
        }
        .route-btn:disabled { 
            background: #95a5a6 !important; 
            opacity: 0.7; 
            cursor: not-allowed; 
            transform: none !important; 
            box-shadow: none !important; 
        }
        .route-info { 
            font-size: 0.85rem; 
            color: var(--muted); 
            margin-top: 8px; 
        }
        @keyframes pulse {
            0% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.2); opacity: 0.7; }
            100% { transform: scale(1); opacity: 1; }
        }

        /* Fix positioning conflicts */
        .map-legend {
            inset-block-start: 140px !important;
        }

        /* Ensure proper contrast for disabled buttons */
        .route-btn:disabled {
            color: #666 !important;
        }
    </style>
</head>
<body>
    <?php include 'components/sidebar_include.php'; ?>
    
    <div class="main-content">
    <div id="map"></div>
    <div class="map-legend">
        <div class="panel-common card">
            <strong><?php echo t('map.bus_stops'); ?></strong>
            <div style="font-size:.9rem; color:var(--muted)"><?php echo t('map.click_marker'); ?></div>
        </div>
    </div>
    
    <div class="route-controls">
        <div class="route-dropdown">
            <button class="route-dropdown-btn" onclick="toggleRouteDropdown()">
                <i class="fas fa-route"></i> <?php echo t('map.route_controls'); ?>
            </button>
            <div class="route-dropdown-content" id="routeDropdown">
                <div class="card">
                    <strong><?php echo t('map.route_controls'); ?></strong>
                    <button id="findClosestBtn" class="route-btn" onclick="findClosestStop()"><?php echo t('map.find_closest'); ?></button>
                    <button id="clearRouteBtn" class="route-btn" onclick="clearRoute()" disabled><?php echo t('map.clear_route'); ?></button>
                    <div id="routeInfo" class="route-info"></div>
                    <div id="locationInfo" class="route-info"></div>
                </div>
            </div>
        </div>
    </div>
    



    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    
    <!-- Leaflet Routing Machine for street-based routing -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.css" />
    <script src="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.js"></script>
    <script>
        // Translation variables for JavaScript
        const translations = {
            showRouteToUniversity: '<?php echo t("map.show_route_to_university"); ?>',
            finalDestination: '<?php echo t("map.final_destination"); ?>',
            loadingRoute: '<?php echo t("map.loading_route"); ?>',
            route: '<?php echo t("map.route"); ?>',
            from: '<?php echo t("map.from"); ?>',
            to: '<?php echo t("map.to"); ?>',
            stops: '<?php echo t("map.stops"); ?>',
            noRouteFound: '<?php echo t("map.no_route_found"); ?>',
            errorLoadingRoute: '<?php echo t("map.error_loading_route"); ?>',
            startingPoint: '<?php echo t("map.starting_point"); ?>',
            zarqaUniversity: '<?php echo t("map.zarqa_university"); ?>',
            busRoute: '<?php echo t("map.bus_route"); ?>',
            distance: '<?php echo t("map.distance"); ?>',
            time: '<?php echo t("map.time"); ?>',
            gettingLocation: '<?php echo t("map.getting_location"); ?>',
            geolocationNotSupported: '<?php echo t("map.geolocation_not_supported"); ?>',
            yourLocation: '<?php echo t("map.your_location"); ?>',
            currentPosition: '<?php echo t("map.current_position"); ?>',
            closestStop: '<?php echo t("map.closest_stop"); ?>',
            getDirections: '<?php echo t("map.get_directions"); ?>',
            noStopsNearby: '<?php echo t("map.no_stops_nearby"); ?>',
            allowLocation: '<?php echo t("map.allow_location"); ?>',
            locationUnavailable: '<?php echo t("map.location_unavailable"); ?>',
            locationTimeout: '<?php echo t("map.location_timeout"); ?>',
            unknownError: '<?php echo t("map.unknown_error"); ?>',
            unableToGetLocation: '<?php echo t("map.unable_to_get_location"); ?>',
            studentLocationNotAvailable: '<?php echo t("map.student_location_not_available"); ?>',
            busStopNotFound: '<?php echo t("map.bus_stop_not_found"); ?>',
            calculatingRoute: '<?php echo t("map.calculating_route"); ?>',
            walkingRoute: '<?php echo t("map.walking_route"); ?>',
            walkingTime: '<?php echo t("map.walking_time"); ?>'
        };

        // Dropdown toggle function - define early
        function toggleRouteDropdown() {
            const dropdown = document.getElementById('routeDropdown');
            if (dropdown) {
                dropdown.classList.toggle('show');
                
                // Adjust position if dropdown goes outside viewport
                if (dropdown.classList.contains('show')) {
                    setTimeout(() => {
                        const rect = dropdown.getBoundingClientRect();
                        const viewportWidth = window.innerWidth;
                        const viewportHeight = window.innerHeight;
                        
                        // Check if dropdown goes outside right edge
                        if (rect.right > viewportWidth) {
                            dropdown.style.left = 'auto';
                            dropdown.style.right = '0';
                        }
                        
                        // Check if dropdown goes outside left edge
                        if (rect.left < 0) {
                            dropdown.style.left = '0';
                            dropdown.style.right = 'auto';
                        }
                        
                        // Check if dropdown goes outside bottom edge
                        if (rect.bottom > viewportHeight) {
                            dropdown.style.top = 'auto';
                            dropdown.style.bottom = '100%';
                            dropdown.style.marginTop = '0';
                            dropdown.style.marginBottom = '5px';
                        }
                    }, 10);
                } else {
                    // Reset styles when closing
                    dropdown.style.left = '';
                    dropdown.style.right = '';
                    dropdown.style.top = '';
                    dropdown.style.bottom = '';
                    dropdown.style.marginTop = '';
                    dropdown.style.marginBottom = '';
                }
            }
        }

        // Close dropdown when clicking outside
        document.addEventListener('DOMContentLoaded', function() {
            document.addEventListener('click', function(event) {
                const dropdown = document.getElementById('routeDropdown');
                const button = document.querySelector('.route-dropdown-btn');
                
                if (dropdown && button && !dropdown.contains(event.target) && !button.contains(event.target)) {
                    dropdown.classList.remove('show');
                }
            });
        });
    </script>
    <script>
        const map = L.map('map').setView([32.0409, 36.0869], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);


        let allStops = [];
        let currentRoute = null;
        let routeMarkers = [];
        let routingControl = null;
        let studentLocation = null;
        let studentMarker = null;


        // Custom icons for different stop types
        const regularIcon = L.divIcon({
            className: 'bus-stop-marker',
            html: '<div style="width: 30px; height: 30px; border: 3px solid white; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.3); overflow: hidden; display: flex; align-items: center; justify-content: center; background: transparent;"><img src="assets/animated logo/location.gif" style="width: 120%; height: 120%; object-fit: cover; transform: scale(1.1);"></div>',
            iconSize: [30, 30],
            iconAnchor: [15, 15]
        });


        const finalIcon = L.divIcon({
            className: 'final-stop-marker',
            html: '<div style="width: 32px; height: 32px; border: 3px solid white; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.3); overflow: hidden; display: flex; align-items: center; justify-content: center; background: transparent;"><img src="assets/animated logo/campus.gif" style="width: 120%; height: 120%; object-fit: cover; transform: scale(1.1);"></div>',
            iconSize: [32, 32],
            iconAnchor: [16, 16]
        });


        const routeIcon = L.divIcon({
            className: 'route-stop-marker',
            html: '<div style="background: #2ecc71; width: 22px; height: 22px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3);"></div>',
            iconSize: [22, 22],
            iconAnchor: [11, 11]
        });


        const studentIcon = L.divIcon({
            className: 'student-location-marker',
            html: '<div style="background: #9b59b6; width: 16px; height: 16px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3); animation: pulse 2s infinite;"></div>',
            iconSize: [16, 16],
            iconAnchor: [8, 8]
        });


        function loadBusStops() {
            fetch('bus_api.php')
                .then(r=>r.json())
                .then(res=>{
                    if(res.success){
                        allStops = res.data;
                        res.data.forEach(s=>{
                            if(!s.lat || !s.lng) return;
                            
                            const isFinal = parseInt(s.is_final) === 1;
                            const icon = isFinal ? finalIcon : regularIcon;
                            
                            const marker = L.marker([parseFloat(s.lat), parseFloat(s.lng)], {icon: icon}).addTo(map);
                            const name = s.name || 'Stop';
                            const desc = s.description || '';
                            const stopType = isFinal ? ` ${translations.finalDestination}` : '';
                            
                            marker.bindPopup(`
                                <div style="text-align: center;">
                                    <strong>${name}${stopType}</strong><br>
                                    ${desc}<br><br>
                                    <button onclick="showRouteFromStop(${s.id})" 
                                    style="padding: 6px 12px; background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer;">
                                ${translations.showRouteToUniversity}
                            </button>
                                </div>
                            `);
                            
                            // Store stop ID in marker for reference
                            marker.stopData = s;
                        });
                    }
                });
        }


        function showRouteFromStop(stopId) {
            // Clear any existing route
            clearRoute();
            
            document.getElementById('routeInfo').innerHTML = translations.loadingRoute;
            
            fetch(`bus_api.php?action=route&stop_id=${stopId}`)
                .then(r=>r.json())
                .then(res=>{
                    if(res.success && res.data.length > 0){
                        currentRoute = res.data;
                        displayRoute(res.data);
                        
                        const startStop = res.data[0];
                        const finalStop = res.data[res.data.length - 1];
                        
                        document.getElementById('routeInfo').innerHTML = `
                            <strong>${translations.route}:</strong><br>
                            ${translations.from}: ${startStop.name}<br>
                            ${translations.to}: ${finalStop.name}<br>
                            ${translations.stops}: ${res.data.length}
                        `;
                        
                        document.getElementById('clearRouteBtn').disabled = false;
                    } else {
                        document.getElementById('routeInfo').innerHTML = translations.noRouteFound;
                    }
                })
                .catch(err => {
                    console.error('Error loading route:', err);
                    document.getElementById('routeInfo').innerHTML = translations.errorLoadingRoute;
                });
        }


        function displayRoute(routeStops) {
            if (routeStops.length === 0) return;
            
            // Only show route from clicked stop to final destination (Zarqa University)
            // Filter to get only the clicked stop and final destination
            const startStop = routeStops[0]; // First stop is the clicked one
            const finalStop = routeStops[routeStops.length - 1]; // Last stop is Zarqa University
            
            // Create waypoints for routing - only start and end
            const waypoints = [
                L.latLng(parseFloat(startStop.lat), parseFloat(startStop.lng)),
                L.latLng(parseFloat(finalStop.lat), parseFloat(finalStop.lng))
            ];
            
            // Create routing control with street-based routing
            routingControl = L.Routing.control({
                waypoints: waypoints,
                routeWhileDragging: false,
                addWaypoints: false,
                createMarker: function(i, waypoint, n) {
                    // Don't create default markers, we'll add our custom ones
                    return null;
                },
                lineOptions: {
                    styles: [{
                        color: '#2ecc71',
                        weight: 6,
                        opacity: 0.8
                    }]
                },
                show: false, // Hide the routing instructions panel
                router: L.Routing.osrmv1({
                    serviceUrl: 'https://router.project-osrm.org/route/v1'
                })
            }).addTo(map);
            
            // Add custom markers only for start and end points
            // Starting point marker
            const startIcon = L.divIcon({
                className: 'start-stop-marker',
                html: '<div style="background: #f39c12; width: 22px; height: 22px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3);"></div>',
                iconSize: [22, 22],
                iconAnchor: [11, 11]
            });
            
            const startMarker = L.marker([parseFloat(startStop.lat), parseFloat(startStop.lng)], {icon: startIcon}).addTo(map);
            startMarker.bindPopup(`<strong>${startStop.name}</strong><br>${translations.startingPoint}<br>${startStop.description || ''}`);
            routeMarkers.push(startMarker);
            
            // Final destination marker (Zarqa University)
            const finalMarker = L.marker([parseFloat(finalStop.lat), parseFloat(finalStop.lng)], {icon: finalIcon}).addTo(map);
            finalMarker.bindPopup(`<strong>${finalStop.name}</strong><br>${translations.zarqaUniversity} - ${translations.finalDestination}<br>${finalStop.description || ''}`);
            routeMarkers.push(finalMarker);
            
            // Fit map to show entire route after routing is complete
            routingControl.on('routesfound', function(e) {
                const routes = e.routes;
                const summary = routes[0].summary;
                
                // Update route info with distance and time
                const startStop = routeStops[0];
                const finalStop = routeStops[routeStops.length - 1];
                const distance = (summary.totalDistance / 1000).toFixed(1); // Convert to km
                const time = Math.round(summary.totalTime / 60); // Convert to minutes
                
                document.getElementById('routeInfo').innerHTML = `
                    <strong>${translations.busRoute}:</strong><br>
                    ${translations.from}: ${startStop.name}<br>
                    ${translations.to}: ${translations.zarqaUniversity}<br>
                    ${translations.distance}: ${distance} km<br>
                    ${translations.time}: ~${time} min
                `;
            });
        }


        function clearRoute() {
            // Remove routing control
            if (routingControl) {
                map.removeControl(routingControl);
                routingControl = null;
            }
            
            // Remove route markers
            routeMarkers.forEach(marker => {
                map.removeLayer(marker);
            });
            routeMarkers = [];
            
            // Clear route info
            document.getElementById('routeInfo').innerHTML = '';
            document.getElementById('clearRouteBtn').disabled = true;
            
            currentRoute = null;
            
            // Reset map view
            map.setView([32.0409, 36.0869], 12);
        }


        // Calculate distance between two coordinates using Haversine formula
        function calculateDistance(lat1, lng1, lat2, lng2) {
            const R = 6371; // Earth's radius in kilometers
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLng = (lng2 - lng1) * Math.PI / 180;
            const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                     Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                     Math.sin(dLng/2) * Math.sin(dLng/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            return R * c; // Distance in kilometers
        }


        // Find closest bus stop to student location
        function findClosestBusStop(studentLat, studentLng) {
            let closestStop = null;
            let minDistance = Infinity;
            
            allStops.forEach(stop => {
                if (!stop.lat || !stop.lng) return;
                const distance = calculateDistance(studentLat, studentLng, parseFloat(stop.lat), parseFloat(stop.lng));
                if (distance < minDistance) {
                    minDistance = distance;
                    closestStop = { ...stop, distance: distance };
                }
            });
            
            return closestStop;
        }


        // Get student's current location and find closest stop
        function findClosestStop() {
            document.getElementById('locationInfo').innerHTML = translations.gettingLocation;
            
            if (!navigator.geolocation) {
                document.getElementById('locationInfo').innerHTML = translations.geolocationNotSupported;
                return;
            }
            
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    
                    studentLocation = { lat: lat, lng: lng };
                    
                    // Remove existing student marker
                    if (studentMarker) {
                        map.removeLayer(studentMarker);
                    }
                    
                    // Add student location marker
                    studentMarker = L.marker([lat, lng], {icon: studentIcon}).addTo(map);
                    studentMarker.bindPopup(`<strong>${translations.yourLocation}</strong><br>${translations.currentPosition}`);
                    
                    // Find closest bus stop
                    const closestStop = findClosestBusStop(lat, lng);
                    
                    if (closestStop) {
                        document.getElementById('locationInfo').innerHTML = `
                            <strong>${translations.closestStop}:</strong><br>
                            ${closestStop.name}<br>
                            ${translations.distance}: ${closestStop.distance.toFixed(2)} km<br>
                            <button onclick="routeToClosestStop(${closestStop.id})" 
                                    style="padding: 4px 8px; background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer; margin-top: 4px;">
                                ${translations.getDirections}
                            </button>
                        `;
                        
                        // Highlight the closest stop
                        const closestMarker = L.marker([parseFloat(closestStop.lat), parseFloat(closestStop.lng)], {
                            icon: L.divIcon({
                                className: 'closest-stop-marker',
                                html: '<div style="background: #e67e22; width: 24px; height: 24px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3); animation: pulse 2s infinite;"></div>',
                                iconSize: [24, 24],
                                iconAnchor: [12, 12]
                            })
                        }).addTo(map);
                        
                        closestMarker.bindPopup(`
                            <div style="text-align: center;">
                                <strong>${closestStop.name}</strong><br>
                                <span style="color: #e67e22;">${translations.closestStop}</span><br>
                                ${closestStop.description || ''}<br>
                                ${translations.distance}: ${closestStop.distance.toFixed(2)} km<br><br>
                                <button onclick="routeToClosestStop(${closestStop.id})" 
                                        style="padding: 6px 12px; background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer;">
                                    ${translations.getDirections}
                                </button>
                            </div>
                        `);
                        
                        routeMarkers.push(closestMarker);
                        
                        // Fit map to show both student location and closest stop
                        const group = new L.featureGroup([studentMarker, closestMarker]);
                        map.fitBounds(group.getBounds().pad(0.1));
                        
                    } else {
                        document.getElementById('locationInfo').innerHTML = translations.noStopsNearby;
                    }
                },
                function(error) {
                    let errorMessage = translations.unableToGetLocation;
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            errorMessage += translations.allowLocation;
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errorMessage += translations.locationUnavailable;
                            break;
                        case error.TIMEOUT:
                            errorMessage += translations.locationTimeout;
                            break;
                        default:
                            errorMessage += translations.unknownError;
                            break;
                    }
                    document.getElementById('locationInfo').innerHTML = errorMessage;
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 60000
                }
            );
        }


        // Route from student location to closest bus stop
        function routeToClosestStop(stopId) {
            if (!studentLocation) {
                document.getElementById('locationInfo').innerHTML = translations.studentLocationNotAvailable;
                return;
            }
            
            // Clear existing route
            clearRoute();
            
            // Find the stop data
            const stop = allStops.find(s => s.id == stopId);
            if (!stop) {
                document.getElementById('locationInfo').innerHTML = translations.busStopNotFound;
                return;
            }
            
            document.getElementById('routeInfo').innerHTML = translations.calculatingRoute;
            
            // Create waypoints: student location -> bus stop
            const waypoints = [
                L.latLng(studentLocation.lat, studentLocation.lng),
                L.latLng(parseFloat(stop.lat), parseFloat(stop.lng))
            ];
            
            // Create routing control
            routingControl = L.Routing.control({
                waypoints: waypoints,
                routeWhileDragging: false,
                addWaypoints: false,
                createMarker: function(i, waypoint, n) {
                    return null; // We'll use our custom markers
                },
                lineOptions: {
                    styles: [{
                        color: '#e67e22',
                        weight: 6,
                        opacity: 0.8
                    }]
                },
                show: false,
                router: L.Routing.osrmv1({
                    serviceUrl: 'https://router.project-osrm.org/route/v1'
                })
            }).addTo(map);
            
            // Handle route calculation
            routingControl.on('routesfound', function(e) {
                const routes = e.routes;
                const summary = routes[0].summary;
                const distance = (summary.totalDistance / 1000).toFixed(2);
                const time = Math.round(summary.totalTime / 60);
                
                document.getElementById('routeInfo').innerHTML = `
                    <strong>${translations.walkingRoute}:</strong><br>
                    ${translations.to}: ${stop.name}<br>
                    ${translations.distance}: ${distance} km<br>
                    ${translations.walkingTime}: ~${time} min
                `;
                
                document.getElementById('clearRouteBtn').disabled = false;
            });
        }


        // Make functions globally available
        window.showRouteFromStop = showRouteFromStop;
        window.clearRoute = clearRoute;
        window.findClosestStop = findClosestStop;
        window.routeToClosestStop = routeToClosestStop;


        // Load initial bus stops
        loadBusStops();
    </script>

    <script>
        // Theme initialization and icon management
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize theme icon
            function updateThemeIcon() {
                const themeIcon = document.getElementById('theme-icon');
                const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
                
                if (themeIcon) {
                    if (currentTheme === 'dark') {
                        themeIcon.className = 'fas fa-sun';
                    } else {
                        themeIcon.className = 'fas fa-moon';
                    }
                }
            }

            // Update icon on initial load
            updateThemeIcon();

            // Listen for theme changes
            const observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    if (mutation.type === 'attributes' && mutation.attributeName === 'data-theme') {
                        updateThemeIcon();
                    }
                });
            });

            observer.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['data-theme']
            });
        });
    </script>

    <?php include 'chatbot_widget.php'; ?>
    </div>
</body>
</html>
