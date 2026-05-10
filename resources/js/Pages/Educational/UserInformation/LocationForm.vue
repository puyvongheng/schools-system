<template>
    <a-form layout="vertical" class="location-form-section">
        <a-divider orientation="left">Location Details</a-divider>
        
        <a-row :gutter="16">
            <a-col :xs="24" :md="12">
                <a-form-item label="Province" :validate-status="errors?.province_code ? 'error' : ''" :help="errors?.province_code">
                    <a-select :value="provinceCode" placeholder="Select Province" show-search
                        :filter-option="(input, option) => option.label.toLowerCase().indexOf(input.toLowerCase()) >= 0"
                        @change="handleProvinceChange">
                        <a-select-option v-for="p in provinces" :key="p.code" :value="p.code" :label="p.english">
                            {{ p.khmer }} ({{ p.english }})
                        </a-select-option>
                    </a-select>
                </a-form-item>
            </a-col>

            <a-col :xs="24" :md="12">
                <a-form-item label="District" :validate-status="errors?.district_code ? 'error' : ''" :help="errors?.district_code">
                    <a-select :value="districtCode" placeholder="Select District" show-search
                        :disabled="!provinceCode"
                        :filter-option="(input, option) => option.label.toLowerCase().indexOf(input.toLowerCase()) >= 0"
                        @change="handleDistrictChange">
                        <a-select-option v-for="d in districts" :key="d.code" :value="d.code" :label="d.english">
                            {{ d.khmer }} ({{ d.english }})
                        </a-select-option>
                    </a-select>
                </a-form-item>
            </a-col>
        </a-row>

        <a-row :gutter="16">
            <a-col :xs="24" :md="12">
                <a-form-item label="Commune" :validate-status="errors?.commune_code ? 'error' : ''" :help="errors?.commune_code">
                    <a-select :value="communeCode" placeholder="Select Commune" show-search
                        :disabled="!districtCode"
                        :filter-option="(input, option) => option.label.toLowerCase().indexOf(input.toLowerCase()) >= 0"
                        @change="handleCommuneChange">
                        <a-select-option v-for="c in communes" :key="c.code" :value="c.code" :label="c.english">
                            {{ c.khmer }} ({{ c.english }})
                        </a-select-option>
                    </a-select>
                </a-form-item>
            </a-col>

            <a-col :xs="24" :md="12">
                <a-form-item label="Village" :validate-status="errors?.village_code ? 'error' : ''" :help="errors?.village_code">
                    <a-select :value="villageCode" placeholder="Select Village" show-search
                        :disabled="!communeCode"
                        :filter-option="(input, option) => option.label.toLowerCase().indexOf(input.toLowerCase()) >= 0"
                        @change="val => $emit('update:villageCode', val)">
                        <a-select-option v-for="v in villages" :key="v.code" :value="v.code" :label="v.english">
                            {{ v.khmer }} ({{ v.english }})
                        </a-select-option>
                    </a-select>
                </a-form-item>
            </a-col>
        </a-row>
    </a-form>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import axios from 'axios'

const props = defineProps({
    provinceCode: [String, Number],
    districtCode: [String, Number],
    communeCode: [String, Number],
    villageCode: [String, Number],
    errors: Object
})

const emit = defineEmits([
    'update:provinceCode',
    'update:districtCode',
    'update:communeCode',
    'update:villageCode'
])

const provinces = ref([])
const districts = ref([])
const communes = ref([])
const villages = ref([])

const fetchProvinces = async () => {
    try {
        const { data } = await axios.get('/geo/provinces')
        provinces.value = data
    } catch (err) {
        console.error('Fetch provinces error', err)
    }
}

const fetchDistricts = async (code) => {
    if (!code) return
    try {
        const { data } = await axios.get(`/geo/districts/${code}`)
        districts.value = data
    } catch (err) {
        console.error('Fetch districts error', err)
    }
}

const fetchCommunes = async (code) => {
    if (!code) return
    try {
        const { data } = await axios.get(`/geo/communes/${code}`)
        communes.value = data
    } catch (err) {
        console.error('Fetch communes error', err)
    }
}

const fetchVillages = async (code) => {
    if (!code) return
    try {
        const { data } = await axios.get(`/geo/villages/${code}`)
        villages.value = data
    } catch (err) {
        console.error('Fetch villages error', err)
    }
}

// Initial Load
onMounted(() => {
    fetchProvinces()
    if (props.provinceCode) fetchDistricts(props.provinceCode)
    if (props.districtCode) fetchCommunes(props.districtCode)
    if (props.communeCode) fetchVillages(props.communeCode)
})

// Watch for external changes to re-fetch sub-lists (e.g. when record is loaded or switched)
watch(() => props.provinceCode, (newVal) => {
    if (newVal) fetchDistricts(newVal)
    else districts.value = []
})
watch(() => props.districtCode, (newVal) => {
    if (newVal) fetchCommunes(newVal)
    else communes.value = []
})
watch(() => props.communeCode, (newVal) => {
    if (newVal) fetchVillages(newVal)
    else villages.value = []
})


const handleProvinceChange = (val) => {
    emit('update:provinceCode', val)
    emit('update:districtCode', null)
    emit('update:communeCode', null)
    emit('update:villageCode', null)
    districts.value = []
    communes.value = []
    villages.value = []
    fetchDistricts(val)
}

const handleDistrictChange = (val) => {
    emit('update:districtCode', val)
    emit('update:communeCode', null)
    emit('update:villageCode', null)
    communes.value = []
    villages.value = []
    fetchCommunes(val)
}

const handleCommuneChange = (val) => {
    emit('update:communeCode', val)
    emit('update:villageCode', null)
    villages.value = []
    fetchVillages(val)
}
</script>

<style scoped>
.location-form-section {
    margin-top: 16px;
    padding-top: 16px;
}
</style>






