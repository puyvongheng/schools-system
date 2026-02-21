<script setup>
    import { onMounted, ref, nextTick } from 'vue';
    import 'leaflet/dist/leaflet.css';
    import L from 'leaflet';

    // Props with Fallback Defaults
    const props = defineProps({
        startLat: { type: Number, default: 11.5696 },
        startLng: { type: Number, default: 104.9210 },
        endLat: { type: Number, default: 11.5564 },
        endLng: { type: Number, default: 104.9282 },
    });

    const mapContainer = ref(null);
    const mapInstance = ref(null);
    const emit = defineEmits(['status-update', 'time-update']);

    onMounted(async () => {
        // Wait for DOM to be fully updated
        await nextTick();
        initMap();
    });

    function initMap() {
        // 1. Safety Check: Ensure container exists
        if (!mapContainer.value) return;

        // 2. Initialize Map
        // We explicitly set the size to ensure it renders
        mapInstance.value = L.map(mapContainer.value, {
            zoomControl: false
        }).setView([props.startLat, props.startLng], 14);

        // 3. Add Tiles (CartoDB Voyager for clean look)
        L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
            attribution: '&copy; OpenStreetMap &copy; CARTO',
            maxZoom: 20
        }).addTo(mapInstance.value);

        // 4. Force map to update size (Fixes gray/partial map issues)
        setTimeout(() => {
            mapInstance.value.invalidateSize();
        }, 100);

        // 5. Define Icons
        // Ensure you have FontAwesome installed/linked for these classes to work
        const bikeIcon = L.divIcon({
            html: '<div class="marker-pin bike"><i class="fas fa-motorcycle"></i></div>',
            className: 'custom-div-icon',
            iconSize: [40, 40],
            iconAnchor: [20, 20]
        });

        const homeIcon = L.divIcon({
            html: '<div class="marker-pin home"><i class="fas fa-home"></i></div>',
            className: 'custom-div-icon',
            iconSize: [30, 30],
            iconAnchor: [15, 15]
        });

        // 6. Add Markers
        const driverMarker = L.marker([props.startLat, props.startLng], { icon: bikeIcon }).addTo(mapInstance.value);
        L.marker([props.endLat, props.endLng], { icon: homeIcon }).addTo(mapInstance.value);

        // 7. Get Route
        fetchRoute(mapInstance.value, driverMarker);
    }

    function fetchRoute(map, marker) {
        const url = `https://router.project-osrm.org/route/v1/driving/${props.startLng},${props.startLat};${props.endLng},${props.endLat}?overview=full&geometries=geojson`;

        fetch(url)
            .then(res => res.json())
            .then(data => {
                if (!data.routes || data.routes.length === 0) return;

                const route = data.routes[0];
                const coords = route.geometry.coordinates.map(c => [c[1], c[0]]);

                // Draw Route Line
                const polyline = L.polyline(coords, { color: '#FF6B00', weight: 5 }).addTo(map);

                // Fit Map to Route
                map.fitBounds(polyline.getBounds(), { padding: [50, 50, 150, 50] });

                emit('time-update', Math.ceil(route.duration / 60));
                animateMarker(marker, coords);
            })
            .catch(err => console.error("OSRM Error:", err));
    }

    function animateMarker(marker, path) {
        let i = 0;
        emit('status-update', 'picked_up');

        function move() {
            if (i >= path.length) {
                emit('status-update', 'arrived');
                return;
            }
            marker.setLatLng(path[i]);
            i++;
            setTimeout(move, 50);
        }
        move();
    }
</script>

<template>
    <!-- ADDED: Explicit inline style for height as a backup -->
    <div ref="mapContainer" class="map-container" style="height: 100vh; width: 100%; z-index: 0;"></div>
</template>

<style scoped>

    /* 1. Ensure Map Container has height */
    .map-container {
        height: 100vh;
        width: 100%;
        background-color: #f0f0f0;
        /* Light gray background to see if container exists */
    }

    /* 2. Custom Marker Styles */
    :deep(.custom-div-icon) {
        background: transparent;
        border: none;
    }

    :deep(.marker-pin) {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 3px 6px rgba(0, 0, 0, 0.3);
        color: white;
    }

    :deep(.marker-pin.bike) {
        background-color: #FF6B00;
        /* Orange */
        font-size: 20px;
        border: 2px solid white;
    }

    :deep(.marker-pin.home) {
        background-color: #2d3436;
        /* Dark Gray */
        font-size: 16px;
        border: 2px solid white;
    }
</style>
