<template>
    <div class="map-container" :class="themeClass">
        <div id="map" ref="mapRef"></div>

        <!-- 🧠 Control Panel -->
        <div class="control-panel" v-if="props.showControls" hidden>
            <h4>🗺️ ផែនទីខេត្តកម្ពុជា</h4>

            <div class="switch-group">
                <label>ភាសា / Language:</label>
                <a-select v-model:value="language" style="width: 160px">
                    <a-select-option value="kh">ខ្មែរ</a-select-option>
                    <a-select-option value="en">English</a-select-option>
                </a-select>
            </div>

            <div class="switch-group">
                <label>Theme:</label>
                <a-select v-model:value="localTheme" style="width: 160px">
                    <a-select-option value="default">🟢 Default</a-select-option>
                    <a-select-option value="dark">🖤 Hacker Dark</a-select-option>
                    <a-select-option value="light">💡 Light</a-select-option>
                </a-select>
            </div>
        </div>

        <!-- 📊 Footer Summary -->
        <div class="footermap" v-if="props.showFooter">
            <div class="items">
                <div v-for="p in validPoints" :key="p.province || p.en || p.kh" class="footermap-item"
                    @click="focusOn(p)">
                    <span class="leg-dot"></span>
                    <span>{{ displayName(p) }} — {{ p.count.toLocaleString() }} នាក់</span>
                </div>
            </div>
            <div class="footermap-total">
                <b>សរុប:</b> {{ totalCount.toLocaleString() }} នាក់ ({{ validPoints.length }} ខេត្ត)
            </div>
        </div>
    </div>
</template>

<script setup>
    import { ref, computed, onMounted, watch } from 'vue'
    import L from 'leaflet'
    import 'leaflet/dist/leaflet.css'
    import { Select as ASelect } from 'ant-design-vue'

    // ✅ Props
    const props = defineProps({
        data: { type: Array, default: () => [] },
        theme: { type: String, default: 'dark' },
        showControls: { type: Boolean, default: true },
        showFooter: { type: Boolean, default: true },
        location: { type: Object, default: () => ({ name: 'Phnom Penh', coords: [11.562108, 104.888535] }) },

    })

    // 🌍 Province coordinates
    const provinceCoords = {

        
        'Phnom Penh': [11.562108, 104.888535],
        'ខេត្ត ខេត្តភ្នំពេញ': [11.562108, 104.888535],

        'Kandal': [11.205, 105.0],
        'ខេត្ត ខេត្តកណ្ដាល': [11.205, 105.0],

        'Takeo': [10.9875, 104.785],
        'ខេត្ត ខេត្តតាកែវ': [10.9875, 104.785],

        'Kampot': [10.6104, 104.181],
        'ខេត្ត ខេត្តកំពត': [10.6104, 104.181],

        'Kep': [10.4833, 104.3333],
        'ខេត្ត ខេត្តកែប': [10.4833, 104.3333],

        'Preah Sihanouk': [10.627, 103.522],
        'ខេត្ត ខេត្តព្រះសីហនុ': [10.627, 103.522],

        'Koh Kong': [11.615, 103.0],
        'ខេត្ត ខេត្តកោះកុង': [11.615, 103.0],

        'Kampong Speu': [11.45, 104.53],
        'ខេត្ត ខេត្តកំពង់ស្ពឺ': [11.45, 104.53],

        'Kampong Chhnang': [12.25, 104.667],
        'ខេត្ត ខេត្តកំពង់ឆ្នាំង': [12.25, 104.667],

        'Kampong Thom': [12.7119, 104.888],
        'ខេត្ត ខេត្តកំពង់ធំ': [12.7119, 104.888],

        'Kampong Cham': [12.0, 105.45],
        'ខេត្ត ខេត្តកំពង់ចាម': [12.0, 105.45],

        'Tboung Khmum': [12.4856, 105.1666],
        'ខេត្ត ខេត្តត្បូងឃ្មុំ': [12.4856, 105.1666],

        'Prey Veng': [11.485, 105.325],
        'ខេត្ត ខេត្តព្រៃវែង': [11.485, 105.325],

        'Svay Rieng': [11.087, 105.8],
        'ខេត្ត ខេត្តស្វាយរៀង': [11.087, 105.8],

        'Kratie': [12.5, 106.0],
        'ខេត្ត ខេត្តក្រចេះ': [12.5, 106.0],

        'Stung Treng': [13.525, 105.97],
        'ខេត្ត ខេត្តស្ទឹងត្រែង': [13.525, 105.97],

        'Ratanakiri': [13.737, 107.0],
        'ខេត្ត ខេត្តរតនគិរី': [13.737, 107.0],

        'Mondulkiri': [12.45, 107.2],
        'ខេត្ត ខេត្តមណ្ឌលគិរី': [12.45, 107.2],

        'Siem Reap': [13.3591, 103.857],
        'ខេត្ត ខេត្តសៀមរាប': [13.3591, 103.857],

        'Banteay Meanchey': [13.533854, 103.020596],
        'ខេត្ត ខេត្តបន្ទាយមានជ័យ': [13.533854, 103.020596],

        'Battambang': [13.0951, 103.2036],
        'ខេត្ត ខេត្តបាត់ដំបង': [13.0951, 103.2036],

        'Pailin': [12.848, 102.61],
        'ខេត្ត ខេត្តប៉ៃលិន': [12.848, 102.61],

        'Pursat': [12.533, 103.917],
        'ខេត្ត ខេត្តពោធិ៍សាត់': [12.533, 103.917],

        'Oddar Meanchey': [14.167, 103.5],
        'ខេត្ត ខេត្តឧត្ដរមានជ័យ': [14.167, 103.5],

        'Preah Vihear': [13.8, 104.97],
        'ខេត្ត ខេត្តព្រះវិហារ': [13.8, 104.97],
    }

 
    const mapRef = ref(null)
    let map = null
    let dotsLayer = null
    let tileLayer = null

    const language = ref('kh')
    const localTheme = ref(props.theme)

    // 🧠 Watch
    watch(() => props.theme, (val) => (localTheme.value = val), { immediate: true })
    watch([language, localTheme, () => props.data], reloadMap)

    // ✅ Compute valid points
    const validPoints = computed(() =>

    
        props.data
            .map((p) => {
                const name = p.en || p.kh || p.province
                const coords = provinceCoords[name]
                if (!coords && (!p.lat || !p.lng)) return null
                return {
                    ...p,
                    lat: p.lat || (coords ? coords[0] : null),
                    lng: p.lng || (coords ? coords[1] : null),
                }
            })
            .filter((p) => p && p.lat && p.lng && p.count)
    )

    const totalCount = computed(() => validPoints.value.reduce((sum, p) => sum + (p.count || 0), 0))

    const themeClass = computed(() =>
        localTheme.value === 'dark'
            ? 'theme-dark'
            : localTheme.value === 'light'
                ? 'theme-light'
                : 'theme-default'
    )

    onMounted(() => initMap())

    function initMap() {
    



        map = L.map(mapRef.value, {
            zoomControl: false,
            attributionControl: false,
        }).setView([12.5657, 104.991], 6)

        loadBaseLayer()
        dotsLayer = L.layerGroup().addTo(map)
        renderDots()
    }

    function loadBaseLayer() {
        if (tileLayer) map.removeLayer(tileLayer)
        const urls = {
            dark: 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png',
            light: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
            default: 'https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png',
        }
        tileLayer = L.tileLayer(urls[localTheme.value], { maxZoom: 19, className: 'map-tiles' })
        tileLayer.addTo(map)
    }

    function reloadMap() {
        if (!map) return
        loadBaseLayer()
        renderDots()
        renderRelationshipsChain()



    }


    let relationshipLayer = null

    function renderRelationshipsChain() {
        if (relationshipLayer) relationshipLayer.clearLayers()
        else relationshipLayer = L.layerGroup().addTo(map)

        // 🔢 តម្រៀបតាម count ឬតាមឈ្មោះ
        const ordered = [...validPoints.value].sort((a, b) => a.count - b.count)

        for (let i = 0; i < ordered.length - 1; i++) {
            const from = ordered[i]
            const to = ordered[i + 1]
            if (!from.lat || !from.lng || !to.lat || !to.lng) continue

            const latlngs = [
                [from.lat, from.lng],
                [to.lat, to.lng]
            ]

            const avgCount = (from.count + to.count) / 2
            const weight = Math.min(8, Math.max(1, avgCount / 200))
            const opacity = 0.6
            const color = '#00FF62FF'

            const polyline = L.polyline(latlngs, {
                color,
                weight,
                opacity,
                dashArray: '4, 6',
                lineCap: 'round'
            }).addTo(relationshipLayer)

            polyline.bindTooltip(
                `${displayName(from)} ➜ ${displayName(to)}<br>👥 ${avgCount.toFixed(0)} នាក់`,
                { direction: 'center', permanent: false }
            )
        }
    }

    function renderDots() {
        dotsLayer.clearLayers()
        validPoints.value.forEach((p) => {
            const radius = Math.max(6, Math.sqrt(p.count) * 2)
            const circle = L.circleMarker([p.lat, p.lng], {
                radius,
                fillColor:
                    localTheme.value === 'dark'
                        ? '#00FF8051'
                        : localTheme.value === 'light'
                            ? '#1890ff'
                            : '#faad14',
                color:
                    localTheme.value === 'dark'
                        ? '#39ff14'
                        : localTheme.value === 'light'
                            ? '#0050b3'
                            : '#faad14',
                weight: 0.05,
                fillOpacity: 0.1,
            })


            const pulse = L.marker([p.lat, p.lng], {
                icon: createPulseIcon(localTheme.value === 'dark' ? '#39ff14' : '#1890ff'),
            })


            circle.bindPopup(`<b>${displayName(p)}</b><br>👥 ${p.count} នាក់`)
            pulse.bindTooltip(`${displayName(p)}: ${p.count}`, { direction: 'top', offset: [0, -10] })
            dotsLayer.addLayer(circle)
            dotsLayer.addLayer(pulse)
        })
    }

    function createPulseIcon(color = '#1414FFFF') {
        const el = document.createElement('div');
        el.className = 'pulse';
        el.style.background = color;

        // 🌟 បន្ថែម animation delay ចៃដន្យ (រវាង 0s - 1.5s)
        const delay = (Math.random() * 1.5).toFixed(2);
        el.style.setProperty('--pulse-delay', `${delay}s`);

        return L.divIcon({
            html: el.outerHTML,
            className: '',
            iconSize: [16, 16],
            iconAnchor: [8, 8],
        });
    }


    function displayName(p) {
        return language.value === 'kh' ? p.kh || p.province || p.en : p.en || p.province || p.kh
    }

    function focusOn(p) {
        if (p.lat && p.lng) {
            map.setView([p.lat, p.lng], 10, { animate: true })
        }
    }
</script>

<style>

    /* ✅ Hide zoom control */
    .leaflet-control-zoom {
        display: none !important;
    }

    .map-container {
        position: relative;
        width: 100%;
        height: 500px;
        border-radius: 10px;
        overflow: hidden;
        transition: all 0.4s ease;
    }

    .leaflet-container {
        width: 100%;
        height: 100%;
    }

    /* THEMES */
    .theme-dark {
        background: radial-gradient(circle, #001a00, #000);
    }

    .theme-light {
        border: 2px solid #69c0ff;
        background: #f5faff;
    }

    .theme-default {
        border: 2px solid #faad14;
        background: #fff7e6;
    }

    /* 🧠 Control Panel */
    .control-panel {
        position: absolute;
        top: 10px;
        left: 10px;
        background: rgba(255, 255, 255, 0.9);
        padding: 12px;
        border-radius: 10px;
        z-index: 9999;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
    }

    .switch-group {
        margin-top: 8px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    /* 📊 Footer */
    .footermap {
        position: absolute;
        top: 1px;
        width: 200px;
        left: 1px;
        background: rgba(255, 255, 255, 0.075);
        border-radius: 10px;
        padding: 10px;
        font-size: 10px;
        z-index: 9999;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
    }

    .footermap .items {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .footermap-item {
        display: flex;
        align-items: center;
        cursor: pointer;
        padding: 4px 8px;
        border-radius: 6px;
        transition: all 0.3s;
    }

    .footermap-item:hover {
        background: #e6f7ff3f;
    }

    .leg-dot {
        width: 8px;
        height: 8px;
        background: #1890ff;
        border-radius: 50%;
        margin-right: 5px;
    }

    /* 🔥 Pulse Marker */
    .pulse {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        position: relative;
        z-index: 9999;
        background: radial-gradient(circle, #00ff80 0%, #0077ff 80%, transparent 100%);

    }

    .pulse::after {
        content: '';
        position: absolute;
        left: 50%;
        top: 50%;
        width: 16px;
        height: 16px;
        transform: translate(-50%, -50%);
        border-radius: 50%;
        background: radial-gradient(circle, rgba(0, 255, 255, 0.7) 0%, rgba(0, 128, 255, 0.3) 60%, rgba(0, 255, 255, 0) 100%);
        animation: pulse 1.6s infinite;
        animation: pulse 1.6s infinite;
        animation-delay: var(--pulse-delay, 0s);
        /* ✅ Add random delay */
        z-index: 10000;
    }

    @keyframes pulse {
        0% {
            transform: translate(-50%, -50%) scale(1);
            opacity: 0.9;
        }

        70% {
            transform: translate(-50%, -50%) scale(2.6);
            opacity: 0;
        }

        100% {
            transform: translate(-50%, -50%) scale(1);
            opacity: 0;
        }
    }

</style>
outline ពណ៌បៃតង មានreletionship ពីខតូចទីធំ (count)





