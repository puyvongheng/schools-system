<template>
  <a-form layout="vertical">
    <a-row :gutter="[16, 8]">
      <!-- ខេត្ត -->
      <a-col :xs="24" :sm="12">
        <a-form-item label="ខេត្ត">
          <a-select
            v-model:value="formLocation.province"
            placeholder="ជ្រើសខេត្ត"
            @change="onUserPickProvince"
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
            >{{ p.label }}</a-select-option>
          </a-select>
        </a-form-item>
      </a-col>

      <!-- ស្រុក -->
      <a-col :xs="24" :sm="12">
        <a-form-item label="ស្រុក / ខណ្ឌ">
          <a-select
            v-model:value="formLocation.district"
            placeholder="ជ្រើសស្រុក / ខណ្ឌ"
            @change="onUserPickDistrict"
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
            >{{ d.label }}</a-select-option>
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
            @change="onUserPickCommune"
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
            >{{ c.label }}</a-select-option>
          </a-select>
        </a-form-item>
      </a-col>

      <!-- ភូមិ -->
      <a-col :xs="24" :sm="12">
        <a-form-item label="ភូមិ">
          <a-select
            v-model:value="formLocation.village"
            placeholder="ជ្រើសភូមិ"
            @change="onUserPickVillage"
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
            >{{ v.label }}</a-select-option>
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
</template>

<script setup>
import { ref, reactive, onMounted, watch } from 'vue'
import axios from 'axios'
import { message } from 'ant-design-vue'

const props = defineProps({
  hideDetail: { type: Boolean, default: false },
  province:   { type: String, default: '' },
  district:   { type: String, default: '' },
  commune:    { type: String, default: '' },
  village:    { type: String, default: '' },
  detail:     { type: String, default: '' },
})

const emit = defineEmits(['data'])

// ─── state ────────────────────────────────────────────────────
const formLocation = reactive({
  province: '',
  district: '',
  commune:  '',
  village:  '',
  detail:   '',
})

const provinceOptions = ref([])
const districtOptions = ref([])
const communeOptions  = ref([])
const villageOptions  = ref([])

const loading = reactive({
  province: false,
  district: false,
  commune:  false,
  village:  false,
})

// emit whenever any field changes
watch(formLocation, (val) => emit('data', { ...val }), { deep: true })

// ─── fetch helpers ─────────────────────────────────────────────
async function fetchDistricts(code) {
  try {
    loading.district = true
    const res = await axios.get(`/geo/districts/${code}`)
    return res.data.map(d => ({
      label: d.khmer || d.district_name || d.english,
      value: d.district_code || d.code,
    }))
  } catch { message.error('មិនអាចទាញស្រុកបានទេ!'); return [] }
  finally   { loading.district = false }
}

async function fetchCommunes(code) {
  try {
    loading.commune = true
    const res = await axios.get(`/geo/communes/${code}`)
    return res.data.map(c => ({
      label: c.khmer || c.commune_name || c.english,
      value: c.commune_code || c.code,
    }))
  } catch { message.error('មិនអាចទាញឃុំបានទេ!'); return [] }
  finally   { loading.commune = false }
}

async function fetchVillages(code) {
  try {
    loading.village = true
    const res = await axios.get(`/geo/villages/${code}`)
    return res.data.map(v => ({
      label: v.khmer || v.village_name || v.english,
      value: v.village_code || v.code,
    }))
  } catch { message.error('មិនអាចទាញភូមិបានទេ!'); return [] }
  finally   { loading.village = false }
}

// ─── user interaction handlers ─────────────────────────────────
// When USER manually changes a select, clear children
async function onUserPickProvince(code) {
  formLocation.district = ''
  formLocation.commune  = ''
  formLocation.village  = ''
  formLocation.detail   = ''
  districtOptions.value = []
  communeOptions.value  = []
  villageOptions.value  = []
  if (!code) return
  districtOptions.value = await fetchDistricts(code)
}

async function onUserPickDistrict(code) {
  formLocation.commune  = ''
  formLocation.village  = ''
  formLocation.detail   = ''
  communeOptions.value  = []
  villageOptions.value  = []
  if (!code) return
  communeOptions.value = await fetchCommunes(code)
}

async function onUserPickCommune(code) {
  formLocation.village  = ''
  formLocation.detail   = ''
  villageOptions.value  = []
  if (!code) return
  villageOptions.value = await fetchVillages(code)
}

function onUserPickVillage(code) {
  buildDetail()
}

function buildDetail() {
  const vItem = villageOptions.value.find(x => x.value === formLocation.village)
  const cItem = communeOptions.value.find(x  => x.value === formLocation.commune)
  const dItem = districtOptions.value.find(x => x.value === formLocation.district)
  const pItem = provinceOptions.value.find(x => x.value === formLocation.province)
  formLocation.detail = [
    vItem?.label ? `ភូមិ ${vItem.label}` : '',
    cItem?.label ? `ឃុំ ${cItem.label}` : '',
    dItem?.label ? `ស្រុក ${dItem.label}` : '',
    pItem?.label ? `ខេត្ត ${pItem.label}` : '',
  ].filter(Boolean).join(', ')
}

// ─── cascade hydration from props ─────────────────────────────
/**
 * Called once when DB data arrives via props.
 * Loads the entire cascade in sequence so every <select> is populated
 * before its value is set.
 */
async function hydrateFromProps(prov, dist, comm, vill, det) {
  // Province
  if (prov) {
    formLocation.province = prov
    districtOptions.value = await fetchDistricts(prov)
  }
  // District
  if (dist && districtOptions.value.length) {
    formLocation.district = dist
    communeOptions.value  = await fetchCommunes(dist)
  }
  // Commune
  if (comm && communeOptions.value.length) {
    formLocation.commune  = comm
    villageOptions.value  = await fetchVillages(comm)
  }
  // Village
  if (vill && villageOptions.value.length) {
    formLocation.village = vill
  }
  // Detail (prefer saved text; fall back to auto-built)
  if (det) {
    formLocation.detail = det
  } else if (formLocation.village) {
    buildDetail()
  }
}

// ─── mount: load provinces, then hydrate if props already set ──
onMounted(async () => {
  try {
    loading.province = true
    const res = await axios.get('/geo/provinces')
    provinceOptions.value = res.data.map(p => ({
      label: p.khmer || p.english,
      value: p.code,
    }))
  } catch {
    message.error('មិនអាចទាញខេត្តបានទេ!')
    provinceOptions.value = []
  } finally {
    loading.province = false
  }

  // If props already have data (e.g. passed synchronously), hydrate now
  if (props.province) {
    await hydrateFromProps(props.province, props.district, props.commune, props.village, props.detail)
  }
})

// ─── watch for LATE prop arrival (async loadStudent in parent) ─
// Watch all 5 props together; when province finally becomes non-empty
// and is different from what we have, run the full cascade.
watch(
  () => [props.province, props.district, props.commune, props.village, props.detail],
  async ([prov, dist, comm, vill, det]) => {
    // Only re-hydrate when the incoming province is different
    // (prevents re-running on every keystroke in the parent form)
    if (prov && prov !== formLocation.province) {
      // Reset everything first
      formLocation.province = ''
      formLocation.district = ''
      formLocation.commune  = ''
      formLocation.village  = ''
      formLocation.detail   = ''
      districtOptions.value = []
      communeOptions.value  = []
      villageOptions.value  = []

      await hydrateFromProps(prov, dist, comm, vill, det)
    }
    // If only detail changed from outside (textarea edit in parent)
    if (!prov && det && det !== formLocation.detail) {
      formLocation.detail = det
    }
  }
)
</script>






