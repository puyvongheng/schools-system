<script setup>
import { reactive, ref, watch, onMounted } from 'vue'
import axios from 'axios'
import { message } from 'ant-design-vue'

const props = defineProps({
  id: {
    type: Number,
    required: true
  }
})

const loading = reactive({
  initial: false,
  saving: false
})

// Reactive form state
const formState = reactive({
  province: '',
  district: '',
  commune: '',
  village: '',
  address_line1: '',
  city: '',
  country: 'Cambodia'
})

// Geographical data
const provinces = ref([])
const districts = ref([])
const communes = ref([])
const villages = ref([])

// Fetch all provinces
const fetchProvinces = async () => {
  try {
    const { data } = await axios.get('/geo/provinces')
    provinces.value = data
  } catch (err) {
    console.error(err)
    message.error('Failed to load provinces')
  }
}

// Fetch dependent data
const fetchDistricts = async (provinceCode, clearState = true) => {
  if (clearState) {
    formState.district = ''
    formState.commune = ''
    formState.village = ''
    communes.value = []
    villages.value = []
  }

  if (!provinceCode) return

  try {
    const { data } = await axios.get(`/geo/districts/${provinceCode}`)
    districts.value = data
  } catch (err) {
    console.error(err)
    message.error('Failed to load districts')
  }
}

const fetchCommunes = async (districtCode, clearState = true) => {
  if (clearState) {
    formState.commune = ''
    formState.village = ''
    villages.value = []
  }

  if (!districtCode) return

  try {
    const { data } = await axios.get(`/geo/communes/${districtCode}`)
    communes.value = data
  } catch (err) {
    console.error(err)
    message.error('Failed to load communes')
  }
}

const fetchVillages = async (communeCode, clearState = true) => {
  if (clearState) {
    formState.village = ''
  }

  if (!communeCode) return

  try {
    const { data } = await axios.get(`/geo/villages/${communeCode}`)
    villages.value = data
  } catch (err) {
    console.error(err)
    message.error('Failed to load villages')
  }
}

// Fetch user address
const fetchAddress = async () => {
  if (!props.id) return
  loading.initial = true
  try {
    const { data } = await axios.get(`/userinformation/${props.id}/addresses`)
    const address = data.address || {}

    formState.province = address.province || ''
    formState.district = address.district || ''
    formState.commune = address.commune || ''
    formState.village = address.village || ''
    formState.city = address.city || ''
    formState.country = address.country || 'Cambodia'

    // Pre-fetch dependent dropdowns without clearing the loaded state
    if (formState.province) await fetchDistricts(formState.province, false)
    if (formState.district) await fetchCommunes(formState.district, false)
    if (formState.commune) await fetchVillages(formState.commune, false)
  } catch (err) {
    console.error(err)
    message.error('Failed to load address')
  } finally {
    loading.initial = false
  }
}

// Auto-generate address_line1 using English names from the selection
watch(
  () => [formState.province, formState.district, formState.commune, formState.village, provinces.value, districts.value, communes.value, villages.value],
  () => {
    const p = provinces.value.find(i => i.code === formState.province)?.english || ''
    const d = districts.value.find(i => i.code === formState.district)?.english || ''
    const c = communes.value.find(i => i.code === formState.commune)?.english || ''
    const v = villages.value.find(i => i.code === formState.village)?.english || ''

    // Ordered as Province, District, Commune, Village as requested
    formState.address_line1 = [p, d, c, v].filter(Boolean).join(', ')
  }
)

// Update address
const updateAddress = async () => {
  loading.saving = true
  try {
    await axios.post(`/userinformation/${props.id}/addresses`, formState)
    message.success('Address updated successfully!')
  } catch (err) {
    console.error(err)
    message.error('Update failed!')
  } finally {
    loading.saving = false
  }
}

watch(
  () => props.id,
  () => fetchAddress(),
  { immediate: true }
)

onMounted(() => {
  fetchProvinces()
  fetchAddress()
})
</script>

<template>
  <a-spin :spinning="loading.initial">
    <a-form layout="vertical" :model="formState" @finish="updateAddress">
      <!-- Province -->
      <a-form-item label="Province">
        <a-select
          v-model:value="formState.province"
          placeholder="Select Province"
          :options="provinces"
          :field-names="{ label: 'english', value: 'code' }"
          @change="fetchDistricts"
          show-search
          :filter-option="(input, option) => option.label.toLowerCase().includes(input.toLowerCase())"
        />
      </a-form-item>

      <!-- District -->
      <a-form-item label="District">
        <a-select
          v-model:value="formState.district"
          placeholder="Select District"
          :options="districts"
          :field-names="{ label: 'english', value: 'code' }"
          @change="fetchCommunes"
          :disabled="!formState.province"
          show-search
        />
      </a-form-item>

      <!-- Commune -->
      <a-form-item label="Commune">
        <a-select
          v-model:value="formState.commune"
          placeholder="Select Commune"
          :options="communes"
          :field-names="{ label: 'english', value: 'code' }"
          @change="fetchVillages"
          :disabled="!formState.district"
          show-search
        />
      </a-form-item>

      <!-- Village -->
      <a-form-item label="Village">
        <a-select
          v-model:value="formState.village"
          placeholder="Select Village"
          :options="villages"
          :field-names="{ label: 'english', value: 'code' }"
          :disabled="!formState.commune"
          show-search
        />
      </a-form-item>

      <!-- Address Line 1 -->
      <a-form-item label="Address Line 1">
        <a-input v-model:value="formState.address_line1" disabled />
      </a-form-item>

      <!-- City -->
      <a-form-item label="City">
        <a-input v-model:value="formState.city" />
      </a-form-item>

      <!-- Country -->
      <a-form-item label="Country">
        <a-input v-model:value="formState.country" />
      </a-form-item>

      <a-form-item>
        <a-button type="primary" html-type="submit" :loading="loading.saving" block>
          Save Address
        </a-button>
      </a-form-item>
    </a-form>

    <pre>
{{        formState
}}    </pre>
  </a-spin>
</template>






