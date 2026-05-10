<template>
    <div class="location-edit-create">
        <a-tabs v-model:activeKey="activeTab">
            <!-- CURRENT ADDRESS -->
            <a-tab-pane key="current" tab="🏠 អាសយដ្ឋានបច្ចុប្បន្ន (Current Address)">
                <LocationForm 
                    v-model:provinceCode="form.current_address.province"
                    v-model:districtCode="form.current_address.district"
                    v-model:communeCode="form.current_address.commune"
                    v-model:villageCode="form.current_address.village"
                    :errors="form.errors"
                />
            </a-tab-pane>

            <!-- BIRTH ADDRESS -->
            <a-tab-pane key="birth" tab="👶 ទីកន្លែងកំណើត (Birth Address)">
                <LocationForm 
                    v-model:provinceCode="form.birth_address.province"
                    v-model:districtCode="form.birth_address.district"
                    v-model:communeCode="form.birth_address.commune"
                    v-model:villageCode="form.birth_address.village"
                    :errors="form.errors"
                />
            </a-tab-pane>
        </a-tabs>

        <div class="flex justify-end gap-2 mt-6 pt-4 border-t">
            <a-button @click="$emit('cancel')">Cancel</a-button>
            <a-button type="primary" :loading="loading" @click="saveAddresses">
                <SaveOutlined /> រក្សាទុកអាសយដ្ឋាន
            </a-button>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, watch } from 'vue'
import axios from 'axios'
import { message } from 'ant-design-vue'
import { SaveOutlined } from '@ant-design/icons-vue'
import LocationForm from './LocationForm.vue'

const props = defineProps({
    userInformationId: { type: Number, required: true }
})

const emit = defineEmits(['saved', 'cancel'])

const activeTab = ref('current')
const loading = ref(false)


const form = reactive({
    birth_address: {
        province: null,
        district: null,
        commune: null,
        village: null
    },
    current_address: {
        province: null,
        district: null,
        commune: null,
        village: null
    },
    errors: {}
})


const resetForm = () => {
    form.birth_address = { province: null, district: null, commune: null, village: null }
    form.current_address = { province: null, district: null, commune: null, village: null }
    form.errors = {}
}

const loadAddresses = async () => {
    if (!props.userInformationId) return
    resetForm()
    loading.value = true
    try {
        const { data } = await axios.get(`/userinformation/${props.userInformationId}/addresses`)
        
        if (data.birth_address) {
            form.birth_address.province = data.birth_address.province
            form.birth_address.district = data.birth_address.district
            form.birth_address.commune = data.birth_address.commune
            form.birth_address.village = data.birth_address.village
        }

        if (data.current_address) {
            form.current_address.province = data.current_address.province
            form.current_address.district = data.current_address.district
            form.current_address.commune = data.current_address.commune
            form.current_address.village = data.current_address.village
        }
    } catch (err) {
        message.error('មានបញ្ហាក្នុងការទាញយកទិន្នន័យអាសយដ្ឋាន!')
    } finally {
        loading.value = false
    }
}

const saveAddresses = async () => {
    loading.value = true
    try {
        await axios.post(`/userinformation/${props.userInformationId}/addresses`, form)
        message.success('អាសយដ្ឋានត្រូវបានរក្សាទុកដោយជោគជ័យ!')
        emit('saved')
    } catch (err) {
        if (err.response?.data?.errors) {
            form.errors = err.response.data.errors
            message.error('សូមពិនិត្យមើលទិន្នន័យម្តងទៀត!')
        } else {
            message.error('មានបញ្ហាក្នុងការរក្សាទុកទិន្នន័យ!')
        }
    } finally {
        loading.value = false
    }
}

watch(() => props.userInformationId, (newId) => {
    if (newId) loadAddresses()
}, { immediate: true })

</script>






