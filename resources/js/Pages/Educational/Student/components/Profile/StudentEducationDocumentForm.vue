<script setup>
import { ref, onMounted } from 'vue'
import { message } from 'ant-design-vue'
import axios from 'axios'
import ImageUploader from '@/Pages/ImageUploader.vue'

const props = defineProps({
    studentId: {
        type: Number,
        required: true,
    },
})

/* -------------------------
   STATE
-------------------------- */
const loading = ref(false)

const documentForm = ref({
    identity_card_no: '',
    identity_card_photo: null,
    high_school_diploma_image: null,
})

const identity_card_photo_preview = ref(null)
const diploma_preview = ref(null)

/* -------------------------
   LOAD DATA (SHOW)
-------------------------- */
const loadData = async () => {
    try {
        const docRes = await axios.get(`/students/${props.studentId}/documents`)

        if (docRes.data.data) {
            const doc = docRes.data.data
            documentForm.value.identity_card_no = doc.identity_card_no || ''
            identity_card_photo_preview.value = doc.identity_card_photo
                ? `/storage/${doc.identity_card_photo}`
                : null
            diploma_preview.value = doc.high_school_diploma_image
                ? `/storage/${doc.high_school_diploma_image}`
                : null
        }
    } catch (e) {
        message.error('បរាជ័យក្នុងការទាញយកទិន្នន័យ')
    }
}

onMounted(loadData)

/* -------------------------
   SUBMIT
-------------------------- */
const submit = async () => {
    loading.value = true
    try {
        // Must use POST + _method=PUT for file uploads (PHP can't read files from PUT)
        const fd = new FormData()
        fd.append('_method', 'PUT')
        fd.append('identity_card_no', documentForm.value.identity_card_no || '')

        if (documentForm.value.identity_card_photo instanceof File) {
            fd.append('identity_card_photo', documentForm.value.identity_card_photo)
        }

        if (documentForm.value.high_school_diploma_image instanceof File) {
            fd.append('high_school_diploma_image', documentForm.value.high_school_diploma_image)
        }

        await axios.post(
            `/students/${props.studentId}/documents`,
            fd,
            { headers: { 'Content-Type': 'multipart/form-data' } }
        )

        message.success('ឯកសារត្រូវបានរក្សាទុកដោយជោគជ័យ!')
    } catch (e) {
        console.error(e)
        message.error('សូមពិនិត្យទិន្នន័យម្តងទៀត')
    } finally {
        loading.value = false
    }
}
</script>

<template>
    <a-card title="ឯកសារ" :bordered="false">
        <a-form layout="vertical">

            <a-form-item label="រូបអត្តសញ្ញាណប័ណ្ណ">
                <ImageUploader
                    v-model="documentForm.identity_card_photo"
                    name-prefix="identity_card"
                    :preview="identity_card_photo_preview"
                    style="width:120px"
                    @optimized="(file) => (documentForm.identity_card_photo = file)"
                />
            </a-form-item>

            <a-form-item label="រូបសញ្ញាបត្រ">
                <ImageUploader
                    v-model="documentForm.high_school_diploma_image"
                    name-prefix="diploma"
                    :preview="diploma_preview"
                    style="width:120px"
                    @optimized="(file) => (documentForm.high_school_diploma_image = file)"
                />
            </a-form-item>

        </a-form>

        <!-- ACTION -->
        <div class="flex justify-end mt-4">
            <a-button type="primary" :loading="loading" @click="submit">
                រក្សាទុក
            </a-button>
        </div>

    </a-card>
</template>
