<script setup>
import { ref, onMounted, onUnmounted, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { SearchOutlined, TableOutlined, EnvironmentOutlined } from '@ant-design/icons-vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import axios from 'axios';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const props = defineProps({
    mapData: Array,
    filters: Object,
    provinces: Array,
});

// Fix leaflet default icon path issues
delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png',
    iconUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png',
    shadowUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
});

// Filter State
const userType       = ref(props.filters.user_type    || null);
const addressType    = ref(props.filters.address_type || 'current');
const selectedProvince = ref(props.filters.province   || null);
const selectedDistrict = ref(props.filters.district   || null);
const selectedCommune  = ref(props.filters.commune    || null);
const selectedVillage  = ref(props.filters.village    || null);

const districts = ref([]);
const communes  = ref([]);
const villages  = ref([]);

const fetchDistricts = async (provinceCode) => {
    selectedDistrict.value = null;
    selectedCommune.value  = null;
    selectedVillage.value  = null;
    districts.value = [];
    communes.value  = [];
    villages.value  = [];
    if (!provinceCode) return;
    const res = await axios.get(`/geo/districts/${provinceCode}`);
    districts.value = res.data;
};

const fetchCommunes = async (districtCode) => {
    selectedCommune.value = null;
    selectedVillage.value = null;
    communes.value  = [];
    villages.value  = [];
    if (!districtCode) return;
    const res = await axios.get(`/geo/communes/${districtCode}`);
    communes.value = res.data;
};

const fetchVillages = async (communeCode) => {
    selectedVillage.value = null;
    villages.value = [];
    if (!communeCode) return;
    const res = await axios.get(`/geo/villages/${communeCode}`);
    villages.value = res.data;
};

// Re-initialize dropdowns when returning to page with pre-set filters
onMounted(async () => {
    if (selectedProvince.value) {
        await fetchDistricts(selectedProvince.value);
        if (selectedDistrict.value) {
            await fetchCommunes(selectedDistrict.value);
            if (selectedCommune.value) {
                await fetchVillages(selectedCommune.value);
            }
        }
    }
    initMap();
});

const applyFilters = () => {
    router.get(route('system.demographics.map'), {
        user_type:    userType.value,
        address_type: addressType.value,
        province:     selectedProvince.value,
        district:     selectedDistrict.value,
        commune:      selectedCommune.value,
        village:      selectedVillage.value,
    }, { preserveState: true, replace: true });
};

const resetFilters = () => {
    userType.value         = null;
    addressType.value      = 'current';
    selectedProvince.value = null;
    selectedDistrict.value = null;
    selectedCommune.value  = null;
    selectedVillage.value  = null;
    districts.value = [];
    communes.value  = [];
    villages.value  = [];
    applyFilters();
};

// ---- MAP LOGIC ----
let map = null;
let circleLayer = [];

const buildPopupHTML = (province) => {
    let html = `
        <div style="min-width:260px;font-family:sans-serif;">
            <div style="background:#1890ff;color:#fff;padding:8px 12px;border-radius:6px 6px 0 0;margin:-10px -12px 10px;font-size:14px;font-weight:700;">
                ${province.khmer}
                <span style="font-size:11px;font-weight:400;opacity:.85;"> (${province.english})</span>
            </div>

            <table style="width:100%;border-collapse:collapse;margin-bottom:8px;">
                <tr>
                    <td style="padding:4px 6px;color:#555;">សរុប / Total</td>
                    <td style="padding:4px 6px;font-weight:700;color:#1890ff;">${province.total}</td>
                </tr>
                <tr style="background:#f0f8ff;">
                    <td style="padding:4px 6px;color:#2563eb;">👦 ប្រុស (Male)</td>
                    <td style="padding:4px 6px;font-weight:600;color:#2563eb;">${province.male}</td>
                </tr>
                <tr>
                    <td style="padding:4px 6px;color:#db2777;">👧 ស្រី (Female)</td>
                    <td style="padding:4px 6px;font-weight:600;color:#db2777;">${province.female}</td>
                </tr>
                ${province.other > 0 ? `
                <tr style="background:#fafafa;">
                    <td style="padding:4px 6px;color:#666;">Other</td>
                    <td style="padding:4px 6px;color:#666;">${province.other}</td>
                </tr>` : ''}
            </table>
    `;

    if (province.districts && province.districts.length > 0) {
        html += `
            <div style="border-top:1px solid #e8e8e8;padding-top:8px;margin-top:4px;">
                <div style="font-size:12px;font-weight:600;color:#444;margin-bottom:6px;">ស្រុក / Districts</div>
                <table style="width:100%;border-collapse:collapse;font-size:12px;">
                    <thead>
                        <tr style="background:#f5f5f5;">
                            <th style="padding:3px 6px;text-align:left;color:#666;">ស្រុក</th>
                            <th style="padding:3px 6px;text-align:center;color:#2563eb;">👦</th>
                            <th style="padding:3px 6px;text-align:center;color:#db2777;">👧</th>
                            <th style="padding:3px 6px;text-align:center;color:#444;">សរុប</th>
                        </tr>
                    </thead>
                    <tbody>
        `;
        province.districts.forEach((d, i) => {
            html += `
                <tr style="${i % 2 === 0 ? '' : 'background:#fafafa;'}">
                    <td style="padding:3px 6px;color:#333;">${d.name}</td>
                    <td style="padding:3px 6px;text-align:center;color:#2563eb;">${d.male}</td>
                    <td style="padding:3px 6px;text-align:center;color:#db2777;">${d.female}</td>
                    <td style="padding:3px 6px;text-align:center;font-weight:600;">${d.total}</td>
                </tr>
            `;
        });
        html += `</tbody></table></div>`;
    }

    html += `</div>`;
    return html;
};

const drawMarkers = () => {
    if (!map) return;
    // Remove old circles
    circleLayer.forEach(l => map.removeLayer(l));
    circleLayer = [];

    if (!props.mapData || props.mapData.length === 0) return;

    const maxCount = Math.max(...props.mapData.map(d => d.total), 1);

    props.mapData.forEach((province) => {
        const lat = parseFloat(province.latitude);
        const lng = parseFloat(province.longitude);
        if (isNaN(lat) || isNaN(lng)) return;

        const radius = 12 + (province.total / maxCount) * 38;

        const circle = L.circleMarker([lat, lng], {
            color:       '#1890ff',
            fillColor:   '#1890ff',
            fillOpacity: 0.55,
            weight:      2,
            radius:      radius,
        }).addTo(map);

        // Label inside circle
        const label = L.divIcon({
            className: '',
            html: `<div style="background:rgba(24,144,255,0.9);color:#fff;border-radius:50%;width:${radius*2}px;height:${radius*2}px;display:flex;align-items:center;justify-content:center;font-size:${radius > 20 ? 13 : 10}px;font-weight:700;pointer-events:none;">${province.total}</div>`,
            iconSize: [radius*2, radius*2],
            iconAnchor: [radius, radius],
        });
        const labelMarker = L.marker([lat, lng], { icon: label, interactive: false }).addTo(map);

        circle.bindPopup(buildPopupHTML(province), {
            maxWidth: 320,
            className: 'demographics-popup',
        });

        circleLayer.push(circle);
        circleLayer.push(labelMarker);
    });
};

const initMap = () => {
    if (map) {
        drawMarkers();
        return;
    }
    map = L.map('demographics-map').setView([12.5657, 104.9910], 7);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    drawMarkers();
};

watch(() => props.mapData, () => {
    drawMarkers();
}, { deep: true });

onUnmounted(() => {
    if (map) { map.remove(); map = null; }
});
</script>

<template>
    <Head title="Demographics Map" />
    <a-config-provider>
        <PageHeader
            title="User Demographics Map"
            sub-title="Geographical distribution of users across Cambodia."
        >
            <template #extra>
                <a-space>
                    <Link :href="route('system.demographics.index')">
                        <a-button>
                            <template #icon><TableOutlined /></template>
                            Table View
                        </a-button>
                    </Link>
                    <a-button @click="resetFilters">Reset</a-button>
                    <a-button type="primary" @click="applyFilters">
                        <template #icon><SearchOutlined /></template>
                        Search
                    </a-button>
                </a-space>
            </template>
        </PageHeader>

        <div style="padding: 24px">
            <!-- Filters Card -->
            <a-card :bordered="false" class="filter-card">
                <!-- Row 1: User Type + Address Type -->
                <a-row :gutter="[16, 12]" align="middle" style="margin-bottom:12px">
                    <a-col :xs="24" :sm="12" :md="8">
                        <a-select
                            v-model:value="userType"
                            style="width:100%"
                            placeholder="Select User Type"
                            allow-clear
                            @change="applyFilters"
                        >
                            <a-select-option value="student">Student</a-select-option>
                            <a-select-option value="teacher">Teacher</a-select-option>
                            <a-select-option value="general">General User</a-select-option>
                        </a-select>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="16">
                        <a-radio-group v-model:value="addressType" button-style="solid" @change="applyFilters">
                            <a-radio-button value="current">ទីលំនៅបច្ចុប្បន្ន (Current)</a-radio-button>
                            <a-radio-button value="birth">ទីកន្លែងកំណើត (Birth)</a-radio-button>
                        </a-radio-group>
                    </a-col>
                </a-row>

                <a-divider dashed style="margin:12px 0" />

                <!-- Row 2: Cascading Geo Filters -->
                <a-row :gutter="[16, 12]">
                    <a-col :xs="24" :sm="12" :md="6">
                        <a-select
                            v-model:value="selectedProvince"
                            style="width:100%"
                            placeholder="ខេត្ត / Province"
                            allow-clear show-search option-filter-prop="label"
                            :options="provinces.map(p => ({ value: p.code, label: p.khmer }))"
                            @change="(v) => { fetchDistricts(v); applyFilters(); }"
                        />
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="6">
                        <a-select
                            v-model:value="selectedDistrict"
                            style="width:100%"
                            placeholder="ស្រុក / District"
                            allow-clear show-search option-filter-prop="label"
                            :options="districts.map(d => ({ value: d.code, label: d.khmer }))"
                            :disabled="!selectedProvince"
                            @change="(v) => { fetchCommunes(v); applyFilters(); }"
                        />
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="6">
                        <a-select
                            v-model:value="selectedCommune"
                            style="width:100%"
                            placeholder="ឃុំ / Commune"
                            allow-clear show-search option-filter-prop="label"
                            :options="communes.map(c => ({ value: c.code, label: c.khmer }))"
                            :disabled="!selectedDistrict"
                            @change="(v) => { fetchVillages(v); applyFilters(); }"
                        />
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="6">
                        <a-select
                            v-model:value="selectedVillage"
                            style="width:100%"
                            placeholder="ភូមិ / Village"
                            allow-clear show-search option-filter-prop="label"
                            :options="villages.map(v => ({ value: v.code, label: v.khmer }))"
                            :disabled="!selectedCommune"
                            @change="applyFilters"
                        />
                    </a-col>
                </a-row>
            </a-card>

            <!-- Summary Row -->
            <a-row :gutter="[16, 16]" class="summary-row">
                <a-col v-if="mapData.length === 0" :span="24">
                    <a-empty description="No data found for selected filters." />
                </a-col>
                <template v-else>
                    <a-col :xs="24" :sm="8" :md="6" v-for="province in mapData" :key="province.code">
                        <a-card size="small" :bordered="false" class="province-stat-card">
                            <div class="stat-province-name">{{ province.khmer }}</div>
                            <a-space class="stat-row">
                                <a-tag color="blue">สรุป {{ province.total }}</a-tag>
                                <a-tag color="geekblue">👦 {{ province.male }}</a-tag>
                                <a-tag color="magenta">👧 {{ province.female }}</a-tag>
                            </a-space>
                        </a-card>
                    </a-col>
                </template>
            </a-row>

            <!-- Map Card -->
            <a-card :bordered="false" style="margin-top:0">
                <div id="demographics-map" style="height:580px;width:100%;border-radius:8px;"></div>
            </a-card>
        </div>
    </a-config-provider>
</template>

<style scoped>
.filter-card {
    margin-bottom: 16px;
}
.summary-row {
    margin-bottom: 16px;
}
.province-stat-card {
    background: linear-gradient(135deg, #f0f5ff, #e6f4ff);
    border-radius: 8px;
}
.stat-province-name {
    font-weight: 700;
    font-size: 13px;
    color: #1d3557;
    margin-bottom: 6px;
}
.stat-row {
    flex-wrap: wrap;
    gap: 4px;
}
</style>

<style>
.demographics-popup .leaflet-popup-content-wrapper {
    border-radius: 8px;
    padding: 0;
    overflow: hidden;
    box-shadow: 0 6px 24px rgba(0,0,0,0.15);
}
.demographics-popup .leaflet-popup-content {
    margin: 10px 12px;
}
</style>
