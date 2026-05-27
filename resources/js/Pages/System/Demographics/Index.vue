<script setup>
import { ref, watch, onMounted } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    EnvironmentOutlined,
    SearchOutlined,
    UserOutlined,
    FilterOutlined
} from '@ant-design/icons-vue';
import axios from 'axios';
import PageHeader from '@/Pages/components/PageHeader.vue';
import AvatarTable from '@/Pages/components/AvatarTable.vue';

const props = defineProps({
    users: Object,
    filters: Object,
    provinces: Array,
});

// Dropdown State
const districts = ref([]);
const communes = ref([]);
const villages = ref([]);

// Filter State
const search = ref(props.filters.search || '');
const userType = ref(props.filters.user_type || null);
const addressType = ref(props.filters.address_type || 'current');
const selectedProvince = ref(props.filters.province || null);
const selectedDistrict = ref(props.filters.district || null);
const selectedCommune = ref(props.filters.commune || null);
const selectedVillage = ref(props.filters.village || null);

const fetchDistricts = async (provinceCode) => {
    selectedDistrict.value = null;
    selectedCommune.value = null;
    selectedVillage.value = null;
    districts.value = [];
    communes.value = [];
    villages.value = [];
    if (!provinceCode) return;
    
    try {
        const res = await axios.get(`/geo/districts/${provinceCode}`);
        districts.value = res.data;
    } catch (e) {
        console.error('Failed to fetch districts', e);
    }
};

const fetchCommunes = async (districtCode) => {
    selectedCommune.value = null;
    selectedVillage.value = null;
    communes.value = [];
    villages.value = [];
    if (!districtCode) return;

    try {
        const res = await axios.get(`/geo/communes/${districtCode}`);
        communes.value = res.data;
    } catch (e) {
        console.error('Failed to fetch communes', e);
    }
};

const fetchVillages = async (communeCode) => {
    selectedVillage.value = null;
    villages.value = [];
    if (!communeCode) return;

    try {
        const res = await axios.get(`/geo/villages/${communeCode}`);
        villages.value = res.data;
    } catch (e) {
        console.error('Failed to fetch villages', e);
    }
};

// Initialization for prepopulated filters
onMounted(() => {
    if (selectedProvince.value) fetchDistricts(selectedProvince.value).then(() => {
        if (selectedDistrict.value) fetchCommunes(selectedDistrict.value).then(() => {
            if (selectedCommune.value) fetchVillages(selectedCommune.value);
        });
    });
});

const applyFilters = () => {
    router.get(route('system.demographics.index'), {
        search: search.value,
        user_type: userType.value,
        address_type: addressType.value,
        province: selectedProvince.value,
        district: selectedDistrict.value,
        commune: selectedCommune.value,
        village: selectedVillage.value,
    }, { preserveState: true, replace: true });
};

const resetFilters = () => {
    search.value = '';
    userType.value = null;
    addressType.value = 'current';
    selectedProvince.value = null;
    selectedDistrict.value = null;
    selectedCommune.value = null;
    selectedVillage.value = null;
    applyFilters();
};

const handleTableChange = (pagination, filters, sorter) => {
    router.get(route('system.demographics.index'), {
        page: pagination.current,
        per_page: pagination.pageSize,
        sort_field: sorter.field,
        sort_order: sorter.order,
        search: search.value,
        user_type: userType.value,
        address_type: addressType.value,
        province: selectedProvince.value,
        district: selectedDistrict.value,
        commune: selectedCommune.value,
        village: selectedVillage.value,
    }, { preserveState: true });
};

const columns = [
    { title: 'Name', dataIndex: 'name', key: 'name' },
    { title: 'Type', key: 'type', width: 100 },
    { title: 'Gender', dataIndex: 'gender', key: 'gender', width: 100 },
    { title: 'Phone', dataIndex: 'phone', key: 'phone' },
    { title: 'Province', key: 'province' },
    { title: 'District', key: 'district' },
    { title: 'Commune', key: 'commune' },
    { title: 'Village', key: 'village' },
];
</script>

<template>
    <Head title="User Demographics" />
    <a-config-provider>
        <PageHeader
            title="User Demographics"
            sub-title="Filter and analyze system users by geographical locations."
        >
            <template #extra>
                <a-space>
                    <a-button @click="resetFilters">
                        Reset
                    </a-button>
                    <a-button type="primary" @click="applyFilters">
                        <template #icon><SearchOutlined /></template>
                        Search
                    </a-button>
                </a-space>
            </template>
        </PageHeader>

        <div style="padding: 24px">
            <a-card :bordered="false" class="mb-4">
                <a-row :gutter="[16, 16]">
                    <a-col :xs="24" :sm="12" :md="8">
                        <a-input v-model:value="search" placeholder="Search by name or phone" allow-clear @pressEnter="applyFilters">
                            <template #prefix><SearchOutlined /></template>
                        </a-input>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="8">
                        <a-select v-model:value="userType" style="width: 100%" placeholder="Select User Type" allow-clear @change="applyFilters">
                            <a-select-option value="student">Student</a-select-option>
                            <a-select-option value="teacher">Teacher</a-select-option>
                            <a-select-option value="general">General User</a-select-option>
                        </a-select>
                    </a-col>
                </a-row>
                
                <a-divider dashed />

                <div class="mb-4">
                    <a-radio-group v-model:value="addressType" @change="applyFilters" button-style="solid">
                        <a-radio-button value="current">ទីលំនៅបច្ចុប្បន្ន (Current Place)</a-radio-button>
                        <a-radio-button value="birth">ទីកន្លែងកំណើត (Birth Place)</a-radio-button>
                    </a-radio-group>
                </div>

                <a-row :gutter="[16, 16]">
                    <a-col :xs="24" :sm="12" :md="6">
                        <a-select 
                            v-model:value="selectedProvince" 
                            style="width: 100%" 
                            placeholder="Select Province" 
                            allow-clear 
                            show-search
                            option-filter-prop="label"
                            @change="(val) => { fetchDistricts(val); applyFilters(); }"
                            :options="provinces.map(p => ({value: p.code, label: p.khmer}))"
                        />
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="6">
                        <a-select 
                            v-model:value="selectedDistrict" 
                            style="width: 100%" 
                            placeholder="Select District" 
                            allow-clear 
                            show-search
                            option-filter-prop="label"
                            @change="(val) => { fetchCommunes(val); applyFilters(); }"
                            :options="districts.map(d => ({value: d.code, label: d.khmer}))"
                            :disabled="!selectedProvince"
                        />
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="6">
                        <a-select 
                            v-model:value="selectedCommune" 
                            style="width: 100%" 
                            placeholder="Select Commune" 
                            allow-clear 
                            show-search
                            option-filter-prop="label"
                            @change="(val) => { fetchVillages(val); applyFilters(); }"
                            :options="communes.map(c => ({value: c.code, label: c.khmer}))"
                            :disabled="!selectedDistrict"
                        />
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="6">
                        <a-select 
                            v-model:value="selectedVillage" 
                            style="width: 100%" 
                            placeholder="Select Village" 
                            allow-clear 
                            show-search
                            option-filter-prop="label"
                            @change="applyFilters"
                            :options="villages.map(v => ({value: v.code, label: v.khmer}))"
                            :disabled="!selectedCommune"
                        />
                    </a-col>
                </a-row>
            </a-card>

            <a-card :bordered="false">
                <a-table 
                    :columns="columns" 
                    :data-source="users.data" 
                    :pagination="{
                        current: users.current_page,
                        pageSize: users.per_page,
                        total: users.total,
                        showSizeChanger: true,
                    }"
                    @change="handleTableChange"
                    size="middle"
                    :scroll="{ x: 1000 }"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'name'">
                            <a-space>
                                <AvatarTable 
                                    :avatar="record.avatar" 
                                    :first-name="record.first_name" 
                                    :name="`${record.first_name} ${record.last_name}`" 
                                />
                                <div>
                                    <div style="font-weight: 500">{{ record.first_name }} {{ record.last_name }}</div>
                                    <div style="font-size: 12px; color: gray;" v-if="record.latin_first_name || record.latin_last_name">
                                        {{ record.latin_first_name }} {{ record.latin_last_name }}
                                    </div>
                                </div>
                            </a-space>
                        </template>

                        <template v-if="column.key === 'type'">
                            <a-tag v-if="record.student" color="blue">Student</a-tag>
                            <a-tag v-else-if="record.teacher" color="green">Teacher</a-tag>
                            <a-tag v-else color="default">General</a-tag>
                        </template>

                        <template v-if="column.key === 'gender'">
                            {{ record.gender === 'male' ? 'ប្រុស' : (record.gender === 'female' ? 'ស្រី' : 'ផ្សេងៗ') }}
                        </template>

                        <template v-if="column.key === 'province'">
                            {{ addressType === 'birth' ? (record.birth_address?.province_model?.khmer || '-') : (record.current_address?.province_model?.khmer || '-') }}
                        </template>

                        <template v-if="column.key === 'district'">
                            {{ addressType === 'birth' ? (record.birth_address?.district_model?.khmer || '-') : (record.current_address?.district_model?.khmer || '-') }}
                        </template>

                        <template v-if="column.key === 'commune'">
                            {{ addressType === 'birth' ? (record.birth_address?.commune_model?.khmer || '-') : (record.current_address?.commune_model?.khmer || '-') }}
                        </template>

                        <template v-if="column.key === 'village'">
                            {{ addressType === 'birth' ? (record.birth_address?.village_model?.khmer || '-') : (record.current_address?.village_model?.khmer || '-') }}
                        </template>
                    </template>
                </a-table>
            </a-card>
        </div>
    </a-config-provider>
</template>

<style scoped>
.mb-4 {
    margin-bottom: 24px;
}
</style>
