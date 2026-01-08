<template>

    <a-collapse accordion expand-icon-position="end">
        <a-collapse-panel header="អាសយដ្ឋាន">

            <a-form layout="vertical">

                <a-row :gutter="[16, 8]">

                    <!-- ខេត្ត -->
                    <a-col :xs="24" :sm="12">
                        <a-form-item label="ខេត្ត">
                            <a-select v-model:value="Formlocation.province" placeholder="ជ្រើសខេត្ត"
                                @change="onProvinceChange" allow-clear show-search option-filter-prop="label"
                                :loading="loading.province">
                                <a-select-option v-for="p in provinceOptions" :key="p.value" :value="p.value"
                                    :label="p.label">
                                    {{ p.label }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- ស្រុក -->
                    <a-col :xs="24" :sm="12">
                        <a-form-item label="ស្រុក / ខណ្ឌ">
                            <a-select v-model:value="Formlocation.district" placeholder="ជ្រើសស្រុក / ខណ្ឌ"
                                @change="onDistrictChange" :disabled="!districtOptions.length" allow-clear show-search
                                option-filter-prop="label" :loading="loading.district">
                                <a-select-option v-for="d in districtOptions" :key="d.value" :value="d.value"
                                    :label="d.label">
                                    {{ d.label }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                </a-row>

                <a-row :gutter="[16, 8]">

                    <!-- ឃុំ / សង្កាត់ -->
                    <a-col :xs="24" :sm="12">
                        <a-form-item label="ឃុំ / សង្កាត់">
                            <a-select v-model:value="Formlocation.commune" placeholder="ជ្រើសឃុំ / សង្កាត់"
                                @change="onCommuneChange" :disabled="!communeOptions.length" allow-clear show-search
                                option-filter-prop="label" :loading="loading.commune">
                                <a-select-option v-for="c in communeOptions" :key="c.value" :value="c.value"
                                    :label="c.label">
                                    {{ c.label }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- ភូមិ -->
                    <a-col :xs="24" :sm="12">
                        <a-form-item label="ភូមិ">
                            <a-select v-model:value="Formlocation.village" placeholder="ជ្រើសភូមិ"
                                @change="onVillageChange" :disabled="!villageOptions.length" allow-clear show-search
                                option-filter-prop="label" :loading="loading.village">
                                <a-select-option v-for="v in villageOptions" :key="v.value" :value="v.value"
                                    :label="v.label">
                                    {{ v.label }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                </a-row>

                <!-- អាសយដ្ឋានលម្អិត -->
                 <span v-if="!props.hideDetail">
                <a-row v-if="Formlocation.detail" :gutter="[16, 8]">
                    <a-col :span="24">
                        <a-form-item label="អាសយដ្ឋានលម្អិត (បន្ថែម)">
                            <a-textarea v-model:value="Formlocation.detail" rows="3"
                                placeholder="សូមបញ្ចូលអាសយដ្ឋានលម្អិត..." />
                        </a-form-item>
                    </a-col>
                </a-row>
                </span>

            </a-form>

        </a-collapse-panel>
    </a-collapse>

</template>

<script setup>



    import InputField from '@/Pages/components/form/InputField.vue'
    import SelectField from '@/Pages/components/form/SelectField.vue'


    import { ref, reactive, onMounted, watch } from 'vue'
    import axios from 'axios'
    import { message } from 'ant-design-vue'

    // 🔥 ១. បន្ថែម Props ដើម្បីទទួលបញ្ជាពីក្រៅ
    const props = defineProps({
        hideDetail: {
            type: Boolean,
            default: false // ធម្មតាគឺឱ្យបង្ហាញ (មិនលាក់)
        }
    })
  


    // 🏠 ទិន្នន័យទីតាំង
    const Formlocation = reactive({
        province: '',
        district: '',
        commune: '',
        village: '',
        detail: ''
    })


    // ✅ បញ្ជាក់ emit
    const emit = defineEmits(['data'])

    // ✅ Emit ស្វ័យប្រវត្តិពេល Formlocation ផ្លាស់ប្តូរ
    watch(
        Formlocation,
        (newVal) => {
            emit('data', { ...newVal })
        },
        { deep: true }
    )


    // 🧩 Options
    const provinceOptions = ref([])
    const districtOptions = ref([])
    const communeOptions = ref([])
    const villageOptions = ref([])

    // ⏳ Loading
    const loading = reactive({
        province: false,
        district: false,
        commune: false,
        village: false
    })

    // ⚙️ Load Provinces នៅពេល mount
    onMounted(() => {
        loadProvinces()
    })

    // ===========================
    // 📍 Load Provinces
    // ===========================
    async function loadProvinces() {
        try {
            loading.province = true
            const res = await axios.get('/geo/provinces')
            provinceOptions.value = res.data.map(p => ({
                label: p.khmer || p.english,
                value: p.code
            }))
        } catch (err) {
            console.error('❌ loadProvinces Error:', err)
            message.error('មិនអាចទាញខេត្តបានទេ!')
        } finally {
            loading.province = false
        }
    }



    // ===========================
    // 📍 On Province Change
    // ===========================
    async function onProvinceChange(provinceCode) {
        Formlocation.district = ''
        Formlocation.commune = ''
        Formlocation.village = ''
        Formlocation.detail = ''
        districtOptions.value = []
        communeOptions.value = []
        villageOptions.value = []

        if (!provinceCode) return

        try {
            loading.district = true
            const res = await axios.get(`/geo/districts/${provinceCode}`)
            districtOptions.value = res.data.map(d => ({
                label: d.khmer || d.district_name || d.english,
                value: d.district_code || d.code
            }))
        } catch (err) {
            console.error(err)
            message.error('មិនអាចទាញស្រុកបានទេ!')
        } finally {
            loading.district = false
        }
    }

    // ===========================
    // 🏘️ On District Change
    // ===========================
    async function onDistrictChange(districtCode) {
        Formlocation.commune = ''
        Formlocation.village = ''
        Formlocation.detail = ''
        communeOptions.value = []
        villageOptions.value = []

        if (!districtCode) return

        try {
            loading.commune = true
            const res = await axios.get(`/geo/communes/${districtCode}`)
            communeOptions.value = res.data.map(c => ({
                label: c.khmer || c.commune_name || c.english,
                value: c.commune_code || c.code
            }))
        } catch (err) {
            console.error(err)
            message.error('មិនអាចទាញឃុំបានទេ!')
        } finally {
            loading.commune = false
        }
    }

    // ===========================
    // 🏡 On Commune Change
    // ===========================
    async function onCommuneChange(communeCode) {
        Formlocation.village = ''
        Formlocation.detail = ''
        villageOptions.value = []

        if (!communeCode) return

        try {
            loading.village = true
            const res = await axios.get(`/geo/villages/${communeCode}`)
            villageOptions.value = res.data.map(v => ({
                label: v.khmer || v.village_name || v.english,
                value: v.village_code || v.code
            }))
        } catch (err) {
            console.error(err)
            message.error('មិនអាចទាញភូមិបានទេ!')
        } finally {
            loading.village = false
        }
    }

    // ===========================
    // 🏠 On Village Change → បង្កើតអាសយដ្ឋានលម្អិត
    // ===========================
    function onVillageChange(villageCode) {
        const village = villageOptions.value.find(v => v.value === villageCode)
        const commune = communeOptions.value.find(c => c.value === Formlocation.commune)
        const district = districtOptions.value.find(d => d.value === Formlocation.district)
        const province = provinceOptions.value.find(p => p.value === Formlocation.province)

        // បង្កើតអាសយដ្ឋានលម្អិតស្វ័យប្រវត្តិ
        Formlocation.detail = [
            village?.label ? `ភូមិ ${village.label}` : '',
            commune?.label ? `ឃុំ ${commune.label}` : '',
            district?.label ? `ស្រុក ${district.label}` : '',
            province?.label ? `ខេត្ត ${province.label}` : ''
        ].filter(Boolean).join(', ')
    }
</script>

