<script setup>
    import { onMounted, onUnmounted, ref, nextTick, watch, computed } from 'vue';
    import 'leaflet/dist/leaflet.css';
    import L from 'leaflet';
    import { message } from 'ant-design-vue';
    import {
        AimOutlined,
        EnvironmentOutlined,
        GoogleOutlined,
        MenuOutlined,
        CloseOutlined,
    } from '@ant-design/icons-vue';

    // --- DATA ---
    const rawShops = [
        { id: 1, name: 'KoyKoy Central Market', category: 'food', lat: 11.5696, lng: 104.9210, address: 'Central Market, PP', image: 'https://cdn-icons-png.flaticon.com/512/3081/3081559.png' },
        { id: 2, name: 'KoyKoy BKK1 Fashion', category: 'fashion', lat: 11.5500, lng: 104.9250, address: 'St 278, BKK1', image: 'https://cdn-icons-png.flaticon.com/512/433/433087.png' },
        { id: 3, name: 'KoyKoy TK Electronics', category: 'electronics', lat: 11.5850, lng: 104.8950, address: 'St 315, TK', image: 'https://cdn-icons-png.flaticon.com/512/123/123403.png' },
        { id: 4, name: 'KoyKoy Riverside Food', category: 'food', lat: 11.5650, lng: 104.9350, address: 'Sisowath Quay', image: 'https://cdn-icons-png.flaticon.com/512/2921/2921822.png' },
        { id: 5, name: 'Aeon 2 Fashion', category: 'fashion', lat: 11.5900, lng: 104.8850, address: 'Sen Sok', image: 'https://cdn-icons-png.flaticon.com/512/3081/3081559.png' },
        { id: 6, name: 'Chbar Ampov Phones', category: 'electronics', lat: 11.5300, lng: 104.9500, address: 'National Road 1', image: 'https://cdn-icons-png.flaticon.com/512/433/433087.png' },
    ];

    // --- STATE ---
    const mapContainer = ref(null);
    const map = ref(null);
    const userLocation = ref(null);
    const markersGroup = ref(null);
    const userMarker = ref(null);
    const loadingLoc = ref(false);
    const showDrawer = ref(true);

    // Filters
    const filterNearby = ref(false);
    const selectedCategory = ref('all');

    // Responsive State
    const drawerPlacement = ref('right'); // Desktop = Right
    const isDesktop = ref(true);
    const drawerWidth = ref(350);
    const drawerHeight = ref('100%');

    // --- LIFECYCLE ---
    onMounted(async () => {
        checkScreenSize();
        window.addEventListener('resize', checkScreenSize);

        await nextTick();
        initMap();
    });

    onUnmounted(() => {
        window.removeEventListener('resize', checkScreenSize);
    });

    // --- 1. INIT MAP ---
    function initMap() {
        if (!mapContainer.value) return;

        map.value = L.map(mapContainer.value, { zoomControl: false })
            .setView([11.5564, 104.9282], 13);

        L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
            attribution: '&copy; OpenStreetMap'
        }).addTo(map.value);

        markersGroup.value = L.featureGroup().addTo(map.value);

        // Initial Render
        applyFilters();
    }

    // --- 2. UTILITY FUNCTIONS ---
    const getDistance = (lat1, lon1, lat2, lon2) => {
        const R = 6371;
        const toRad = (value) => value * Math.PI / 180;
        const dLat = toRad(lat2 - lat1);
        const dLon = toRad(lon2 - lon1);
        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
            Math.sin(dLon / 2) * Math.sin(dLon / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return R * c;
    };

    const getCategoryIcon = (category) => {
        const iconMapping = {
            food: { icon: 'fas fa-utensils', color: '#FF6B00' },
            fashion: { icon: 'fas fa-tshirt', color: '#9b59b6' },
            electronics: { icon: 'fas fa-mobile-alt', color: '#3498db' },
        };
        return iconMapping[category] || { icon: 'fas fa-store', color: '#7f8c8d' };
    };

    // --- 3. GET USER LOCATION ---
    function locateUser() {
        if (!navigator.geolocation) return message.error("GPS not supported");
        loadingLoc.value = true;
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const { latitude, longitude } = pos.coords;
                userLocation.value = { lat: latitude, lng: longitude };

                if (userMarker.value) map.value.removeLayer(userMarker.value);
                const userIcon = L.divIcon({ html: '<div class="user-pulse"></div>', className: 'custom-div', iconSize: [20, 20] });

                userMarker.value = L.marker([latitude, longitude], { icon: userIcon }).addTo(map.value);
                map.value.flyTo([latitude, longitude], 14);
                loadingLoc.value = false;

                if (filterNearby.value) applyFilters();
            },
            () => { message.error("Unable to get location"); loadingLoc.value = false; }
        );
    }

    // --- 4. SHOP FILTERING ---
    function applyFilters() {
        if (!map.value) return;

        let filteredShops = rawShops.map(shop => ({
            ...shop,
            distance: userLocation.value ? getDistance(userLocation.value.lat, userLocation.value.lng, shop.lat, shop.lng) : null
        }));

        if (filterNearby.value && !userLocation.value) {
            message.warning("Click 'Locate Me' first.");
            filterNearby.value = false;
            return;
        }

        if (filterNearby.value && userLocation.value) {
            filteredShops = filteredShops.filter(s => s.distance && s.distance <= 5);
        }

        if (selectedCategory.value !== 'all') {
            filteredShops = filteredShops.filter(shop => shop.category === selectedCategory.value);
        }

        markersGroup.value.clearLayers();

        filteredShops.forEach(shop => {
            const iconConfig = getCategoryIcon(shop.category);
            const customIcon = L.divIcon({
                html: `<div class="shop-pin" style="background:${iconConfig.color}">
                     <i class="${iconConfig.icon}"></i>
                   </div>`,
                className: 'custom-div',
                iconSize: [40, 40],
                iconAnchor: [20, 20],
                popupAnchor: [0, -20]
            });

            const googleUrl = `https://www.google.com/maps/dir/?api=1&destination=${shop.lat},${shop.lng}`;

            const popupContent = `
            <div class="modern-popup">
                <div class="popup-header">
                    <img src="${shop.image}" class="popup-img">
                    <div>
                        <h4 style="color:${iconConfig.color}">${shop.name}</h4>
                        <span class="badge">${shop.category.toUpperCase()}</span>
                    </div>
                </div>
                <p style="margin:5px 0; font-size:12px; color:#666;">${shop.address}</p>
                <a href="${googleUrl}" target="_blank" class="btn-google">Get Directions</a>
            </div>
        `;

            L.marker([shop.lat, shop.lng], { icon: customIcon })
                .bindPopup(popupContent)
                .addTo(markersGroup.value);
        });

        if (filteredShops.length > 0) {
            map.value.fitBounds(markersGroup.value.getBounds(), { padding: [50, 50] });
        } else if (rawShops.length > 0) {
            message.info("No shops found.");
        }
    }

    // Watch filters
    watch([filterNearby, selectedCategory], applyFilters);

    // --- 5. RESPONSIVE LOGIC ---
    const checkScreenSize = () => {
        isDesktop.value = window.innerWidth >= 768;

        if (isDesktop.value) {
            drawerPlacement.value = 'right';
            drawerWidth.value = 350;
            drawerHeight.value = '100%';
        } else {
            drawerPlacement.value = 'bottom';
            drawerWidth.value = '100%';
            drawerHeight.value = 'auto';
        }
    };
</script>

<template>
    <div class="map-wrapper">
        <div ref="mapContainer" class="map-container"></div>

        <!-- 1. Toggle Button (Desktop Only) -->
        <a-button v-if="isDesktop" class="toggle-drawer-btn" @click="showDrawer = !showDrawer">
            <template #icon>
                <CloseOutlined v-if="showDrawer" />
                <MenuOutlined v-else />
            </template>
            {{ showDrawer ? 'Hide Filters' : 'Show Filters' }}
        </a-button>

        <!-- 2. Responsive Drawer -->
        <a-drawer :placement="drawerPlacement" :open="showDrawer" :width="drawerWidth" :height="drawerHeight"
            :closable="false" :mask="false" root-class-name="shop-list-drawer">
            <!-- Drawer Content -->
            <div class="drawer-inner">
                <h3>Find a Shop</h3>

                <!-- Category Filter -->
                <div class="filter-group">
                    <span class="filter-label">Category:</span>
                    <div class="cat-pills">
                        <button :class="{ active: selectedCategory === 'all' }"
                            @click="selectedCategory = 'all'">All</button>
                        <button :class="{ active: selectedCategory === 'food' }" @click="selectedCategory = 'food'">🍔
                            Food</button>
                        <button :class="{ active: selectedCategory === 'fashion' }"
                            @click="selectedCategory = 'fashion'">👕
                            Fashion</button>
                        <button :class="{ active: selectedCategory === 'electronics' }"
                            @click="selectedCategory = 'electronics'">📱 Tech</button>
                    </div>
                </div>

                <a-divider style="margin: 15px 0" />

                <!-- Nearby Switch -->
                <div class="panel-row">
                    <span class="filter-label">
                        <EnvironmentOutlined /> Nearby Shops (5km)
                    </span>
                    <a-switch v-model:checked="filterNearby" size="small" />
                </div>

                <a-divider style="margin: 15px 0" />

                <!-- GPS Button -->
                <a-button type="primary" block shape="round" :loading="loadingLoc" @click="locateUser">
                    <template #icon>
                        <AimOutlined />
                    </template> Use My Location
                </a-button>

                <!-- Mobile Close Handle -->
                <div v-if="!isDesktop" class="mobile-close" @click="showDrawer = false">
                    <CloseOutlined /> Close
                </div>
            </div>
        </a-drawer>
    </div>
</template>

<style scoped>

    /* MAP */
    .map-wrapper {
        position: relative;
        width: 100%;
        height: 100%;
        overflow: hidden;
    }

    .map-container {
        width: 100%;
        height: 100%;
        z-index: 0;
    }

    /* DESKTOP TOGGLE BUTTON */
    .toggle-drawer-btn {
        position: absolute;
        top: 20px;
        right: 20px;
        background: white;
        border: none;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        z-index: 1000;
        font-weight: 600;
    }

    /* DRAWER CUSTOMIZATION */
    :deep(.shop-list-drawer .ant-drawer-content) {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
    }

    /* Specific style for Bottom Drawer (Mobile) */
    :deep(.shop-list-drawer.ant-drawer-bottom .ant-drawer-content-wrapper) {
        box-shadow: 0 -5px 20px rgba(0, 0, 0, 0.1);
        border-top-left-radius: 20px;
        border-top-right-radius: 20px;
    }

    /* Specific style for Right Drawer (Desktop) */
    :deep(.shop-list-drawer.ant-drawer-right .ant-drawer-content-wrapper) {
        box-shadow: -5px 0 20px rgba(0, 0, 0, 0.05);
    }

    .drawer-inner {
        padding: 10px;
    }

    .drawer-inner h3 {
        margin-bottom: 20px;
        font-weight: 700;
        color: #333;
    }

    /* FILTERS */
    .filter-group {
        margin-bottom: 10px;
    }

    .filter-label {
        font-weight: 600;
        font-size: 12px;
        color: #888;
        display: block;
        margin-bottom: 8px;
    }

    .cat-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .cat-pills button {
        border: 1px solid #eee;
        background: white;
        border-radius: 20px;
        padding: 6px 12px;
        font-size: 12px;
        cursor: pointer;
        transition: 0.2s;
        color: #555;
    }

    .cat-pills button:hover {
        background: #f9f9f9;
    }

    .cat-pills button.active {
        background: #333;
        color: white;
        border-color: #333;
    }

    .panel-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .mobile-close {
        text-align: center;
        margin-top: 20px;
        color: #999;
        cursor: pointer;
        padding: 10px;
    }

    /* LEAFLET POPUP & MARKERS */
    :deep(.custom-div) {
        background: transparent;
        border: none;
    }

    :deep(.shop-pin) {
        width: 40px;
        height: 40px;
        border: 3px solid white;
        border-radius: 50%;
        display: flex;
        justify-content: center;
        align-items: center;
        color: white;
        font-size: 16px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
        transition: transform 0.2s;
    }

    :deep(.shop-pin:hover) {
        transform: scale(1.1);
    }

    :deep(.user-pulse) {
        width: 20px;
        height: 20px;
        background: #1890ff;
        border: 3px solid white;
        border-radius: 50%;
        animation: pulse 1.5s infinite;
    }

    @keyframes pulse {
        0% {
            box-shadow: 0 0 0 0 rgba(24, 144, 255, 0.7);
        }

        100% {
            box-shadow: 0 0 0 15px rgba(24, 144, 255, 0);
        }
    }

    :deep(.modern-popup) {
        width: 200px;
    }

    :deep(.popup-header) {
        display: flex;
        align-items: center;
        margin-bottom: 5px;
    }

    :deep(.popup-img) {
        width: 35px;
        height: 35px;
        margin-right: 10px;
    }

    :deep(.popup-header h4) {
        margin: 0;
        font-size: 14px;
        font-weight: bold;
    }

    :deep(.badge) {
        font-size: 9px;
        background: #eee;
        padding: 2px 5px;
        border-radius: 4px;
    }

    :deep(.btn-google) {
        display: block;
        text-align: center;
        margin-top: 8px;
        background: #e6f7ff;
        color: #1890ff;
        text-decoration: none;
        padding: 6px;
        border-radius: 6px;
        font-weight: 600;
        font-size: 12px;
    }
</style>
