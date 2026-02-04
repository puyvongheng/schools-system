<template>
  <a-form layout="vertical">
    <a-row :gutter="[16, 8]">
      <!-- ខេត្ត -->
      <a-col :xs="24" :sm="12">
        <a-form-item label="ខេត្ត">
          <a-select
            v-model:value="formLocation.province"
            placeholder="ជ្រើសខេត្ត"
            @change="handleProvinceChange"
            allow-clear
            show-search
            option-filter-prop="label"
            :loading="loading.province"
          >
            <a-select-option
              v-for="p in provinceOptions"
              :key="p.value"
              :value="p.value"
              :label="p.label"
            >
              {{ p.label }}
            </a-select-option>
          </a-select>
        </a-form-item>
      </a-col>
      <!-- ស្រុក -->
      <a-col :xs="24" :sm="12">
        <a-form-item label="ស្រុក / ខណ្ឌ">
          <a-select
            v-model:value="formLocation.district"
            placeholder="ជ្រើសស្រុក / ខណ្ឌ"
            @change="handleDistrictChange"
            :disabled="!districtOptions.length"
            allow-clear
            show-search
            option-filter-prop="label"
            :loading="loading.district"
          >
            <a-select-option
              v-for="d in districtOptions"
              :key="d.value"
              :value="d.value"
              :label="d.label"
            >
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
          <a-select
            v-model:value="formLocation.commune"
            placeholder="ជ្រើសឃុំ / សង្កាត់"
            @change="handleCommuneChange"
            :disabled="!communeOptions.length"
            allow-clear
            show-search
            option-filter-prop="label"
            :loading="loading.commune"
          >
            <a-select-option
              v-for="c in communeOptions"
              :key="c.value"
              :value="c.value"
              :label="c.label"
            >
              {{ c.label }}
            </a-select-option>
          </a-select>
        </a-form-item>
      </a-col>
      <!-- ភូមិ -->
      <a-col :xs="24" :sm="12">
        <a-form-item label="ភូមិ">
          <a-select
            v-model:value="formLocation.village"
            placeholder="ជ្រើសភូមិ"
            @change="handleVillageChange"
            :disabled="!villageOptions.length"
            allow-clear
            show-search
            option-filter-prop="label"
            :loading="loading.village"
          >
            <a-select-option
              v-for="v in villageOptions"
              :key="v.value"
              :value="v.value"
              :label="v.label"
            >
              {{ v.label }}
            </a-select-option>
          </a-select>
        </a-form-item>
      </a-col>
    </a-row>

    <!-- អាសយដ្ឋានលម្អិត -->
    <template v-if="!props.hideDetail">
      <a-row v-if="formLocation.detail" :gutter="[16, 8]">
        <a-col :span="24">
          <a-form-item label="អាសយដ្ឋានលម្អិត (បន្ថែម)">
            <a-textarea
              v-model:value="formLocation.detail"
              rows="3"
              placeholder="សូមបញ្ចូលអាសយដ្ឋានលម្អិត..."
            />
          </a-form-item>
        </a-col>
      </a-row>
    </template>
  </a-form>

  {{ props }}
</template>

<script setup>
import { ref, reactive, onMounted, watch, nextTick } from 'vue'
import axios from 'axios'
import { message } from 'ant-design-vue'

const props = defineProps({
  hideDetail: {
    type: Boolean,
    default: false,
  },
  province: { type: String, default: '' },
  district: { type: String, default: '' },
  commune: { type: String, default: '' },
  village: { type: String, default: '' },
  detail: { type: String, default: '' },
})

// Main location state
const formLocation = reactive({
  province: '',
  district: '',
  commune: '',
  village: '',
  detail: '',
})

const emit = defineEmits(['data'])

watch(
  formLocation,
  (newVal) => {
    emit('data', { ...newVal })
  },
  { deep: true }
)

// Option lists
const provinceOptions = ref([])
const districtOptions = ref([])
const communeOptions = ref([])
const villageOptions = ref([])

// Loading state
const loading = reactive({
  province: false,
  district: false,
  commune: false,
  village: false,
})

// Helpers for fetching lists by parent code
async function fetchDistricts(provinceCode) {
  try {
    loading.district = true
    const res = await axios.get(`/geo/districts/${provinceCode}`)
    return res.data.map((d) => ({
      label: d.khmer || d.district_name || d.english,
      value: d.district_code || d.code,
    }))
  } catch (err) {
    console.error(err)
    message.error('មិនអាចទាញស្រុកបានទេ!')
    return []
  } finally {
    loading.district = false
  }
}

async function fetchCommunes(districtCode) {
  try {
    loading.commune = true
    const res = await axios.get(`/geo/communes/${districtCode}`)
    return res.data.map((c) => ({
      label: c.khmer || c.commune_name || c.english,
      value: c.commune_code || c.code,
    }))
  } catch (err) {
    console.error(err)
    message.error('មិនអាចទាញឃុំបានទេ!')
    return []
  } finally {
    loading.commune = false
  }
}

async function fetchVillages(communeCode) {
  try {
    loading.village = true
    const res = await axios.get(`/geo/villages/${communeCode}`)
    return res.data.map((v) => ({
      label: v.khmer || v.village_name || v.english,
      value: v.village_code || v.code,
    }))
  } catch (err) {
    console.error(err)
    message.error('មិនអាចទាញភូមិបានទេ!')
    return []
  } finally {
    loading.village = false
  }
}

// Main load function for provinces
async function loadProvinces() {
  try {
    loading.province = true
    const res = await axios.get('/geo/provinces')
    provinceOptions.value = res.data.map((p) => ({
      label: p.khmer || p.english,
      value: p.code,
    }))
    // Auto select if props given (handled by initializeFromProps)
    // Or: auto-select the only option if exists and no prop set
    await nextTick()
    if (
      !props.province &&
      provinceOptions.value.length === 1 &&
      !formLocation.province
    ) {
      formLocation.province = provinceOptions.value[0].value
      await handleProvinceChange(formLocation.province)
    }
  } catch (err) {
    console.error('❌ loadProvinces Error:', err)
    message.error('មិនអាចទាញខេត្តបានទេ!')
    provinceOptions.value = []
  } finally {
    loading.province = false
  }
}

// Handlers for user selection - clear dependent fields/options
async function handleProvinceChange(provinceCode) {
  formLocation.district = ''
  formLocation.commune = ''
  formLocation.village = ''
  formLocation.detail = ''
  districtOptions.value = []
  communeOptions.value = []
  villageOptions.value = []

  if (!provinceCode) return

  districtOptions.value = await fetchDistricts(provinceCode)
  // auto-select if only 1 option and no prop or selection yet
  await nextTick()
  if (
    districtOptions.value.length === 1 &&
    !props.district &&
    !formLocation.district
  ) {
    formLocation.district = districtOptions.value[0].value
    await handleDistrictChange(formLocation.district)
  }
}

async function handleDistrictChange(districtCode) {
  formLocation.commune = ''
  formLocation.village = ''
  formLocation.detail = ''
  communeOptions.value = []
  villageOptions.value = []

  if (!districtCode) return

  communeOptions.value = await fetchCommunes(districtCode)
  // auto-select if only 1 option and no prop or selection yet
  await nextTick()
  if (
    communeOptions.value.length === 1 &&
    !props.commune &&
    !formLocation.commune
  ) {
    formLocation.commune = communeOptions.value[0].value
    await handleCommuneChange(formLocation.commune)
  }
}

async function handleCommuneChange(communeCode) {
  formLocation.village = ''
  formLocation.detail = ''
  villageOptions.value = []

  if (!communeCode) return

  villageOptions.value = await fetchVillages(communeCode)
  // auto-select if only 1 option and no prop or selection yet
  await nextTick()
  if (
    villageOptions.value.length === 1 &&
    !props.village &&
    !formLocation.village
  ) {
    formLocation.village = villageOptions.value[0].value
    handleVillageChange(formLocation.village)
  }
}

function handleVillageChange(villageCode) {
  const village = villageOptions.value.find((v) => v.value === villageCode)
  const commune = communeOptions.value.find((c) => c.value === formLocation.commune)
  const district = districtOptions.value.find((d) => d.value === formLocation.district)
  const province = provinceOptions.value.find((p) => p.value === formLocation.province)
  // Compose detail address
  formLocation.detail = [
    village?.label ? `ភូមិ ${village.label}` : '',
    commune?.label ? `ឃុំ ${commune.label}` : '',
    district?.label ? `ស្រុក ${district.label}` : '',
    province?.label ? `ខេត្ត ${province.label}` : '',
  ]
    .filter(Boolean)
    .join(', ')
}

// Auto-initialize on mount, respecting incoming props
onMounted(async () => {
  await loadProvinces()
  await initializeFromProps()
})

async function initializeFromProps() {
  // Province
  if (props.province) {
    formLocation.province = props.province
    districtOptions.value = await fetchDistricts(props.province)
  } else if (provinceOptions.value.length === 1) {
    formLocation.province = provinceOptions.value[0].value
    districtOptions.value = await fetchDistricts(formLocation.province)
  }
  // District
  if (props.district && districtOptions.value.length > 0) {
    formLocation.district = props.district
    communeOptions.value = await fetchCommunes(props.district)
  } else if (districtOptions.value.length === 1 && !formLocation.district) {
    formLocation.district = districtOptions.value[0].value
    communeOptions.value = await fetchCommunes(formLocation.district)
  }
  // Commune
  if (props.commune && communeOptions.value.length > 0) {
    formLocation.commune = props.commune
    villageOptions.value = await fetchVillages(props.commune)
  } else if (communeOptions.value.length === 1 && !formLocation.commune) {
    formLocation.commune = communeOptions.value[0].value
    villageOptions.value = await fetchVillages(formLocation.commune)
  }
  // Village
  if (props.village && villageOptions.value.length > 0) {
    formLocation.village = props.village
  } else if (villageOptions.value.length === 1 && !formLocation.village) {
    formLocation.village = villageOptions.value[0].value
    handleVillageChange(formLocation.village)
  }
  // Detail
  if (props.detail) {
    formLocation.detail = props.detail
  }
}
</script>
