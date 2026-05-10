<script setup>
import { ref, onMounted } from 'vue'
import { message } from 'ant-design-vue'
import axios from 'axios'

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

const educationForm = ref({
    high_school_name: '',
    high_school_year: '',
    diploma_no: '',
    diploma_grade: '',
})

const documentForm = ref({
    identity_card_no: '',
    identity_card_photo: null,
    high_school_diploma_image: null,
})
const identity_card_photo_preview = ref(null);

/* -------------------------
   LOAD DATA (SHOW)
-------------------------- */
const loadData = async () => {
    try {
        const [eduRes, docRes] = await Promise.all([
            axios.get(`/students/${props.studentId}/education`),
            axios.get(`/students/${props.studentId}/documents`),
        ])

        if (eduRes.data.data) {
            Object.assign(educationForm.value, eduRes.data.data)
        }

        identity_card_photo_preview.value = docRes.identity_card_photo ? `/storage/${docRes.identity_card_photo}` : null


        if (docRes.data.data) {
            documentForm.value.identity_card_no =
                docRes.data.data.identity_card_no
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
        // 1️⃣ Update education
        await axios.put(
            `/students/${props.studentId}/education`,
            educationForm.value
        )

        // 2️⃣ Update documents (FormData)
        const fd = new FormData()
        fd.append('identity_card_no', documentForm.value.identity_card_no)

        if (documentForm.value.identity_card_photo) {
            fd.append(
                'identity_card_photo',
                documentForm.value.identity_card_photo
            )
        }

        if (documentForm.value.high_school_diploma_image) {
            fd.append(
                'high_school_diploma_image',
                documentForm.value.high_school_diploma_image
            )
        }

        await axios.post(
            `/students/${props.studentId}/documents`,
            fd,
            {
                headers: { 'Content-Type': 'multipart/form-data' },
            }
        )

        message.success('ព័ត៌មានត្រូវបានរក្សាទុកដោយជោគជ័យ!')
    } catch (e) {
        message.error('សូមពិនិត្យទិន្នន័យម្តងទៀត')
    } finally {
        loading.value = false
    }
    }

    import ImageUploader from '@/Pages/ImageUploader.vue'


</script>

<template>
    <a-card title="ព័ត៌មានការសិក្សា និងឯកសារ" :bordered="false">

        <!-- EDUCATION -->
        <a-divider orientation="left">ព័ត៌មានការសិក្សា</a-divider>

        <a-form layout="vertical">
            <a-form-item label="ឈ្មោះវិទ្យាល័យ">
                <a-input v-model:value="educationForm.high_school_name" />
            </a-form-item>

            <a-form-item label="ឆ្នាំបញ្ចប់វិទ្យាល័យ">
                <a-input v-model:value="educationForm.high_school_year" />
            </a-form-item>

           

            <a-form-item label="និទ្ទេស">
                <a-input v-model:value="educationForm.diploma_grade" />
            </a-form-item>
        </a-form>

        <!-- DOCUMENT -->
        <a-divider orientation="left">ឯកសារ</a-divider>

        <a-form layout="vertical">
        

   
            <a-form-item label="រូបអត្តសញ្ញាណប័ណ្ណ">
                <!-- <input
                    type="file"
                    accept="image/*"
                    @change="e => documentForm.identity_card_photo = e.target.files[0]"
                /> -->

                <ImageUploader v-model="documentForm.identity_card_photo" name-prefix="avatar" :preview="identity_card_photo_preview" style="width:120px"
                    @optimized="(file) => (documentForm.identity_card_photo = file)" />
            </a-form-item>

            <a-form-item label="រូបសញ្ញាបត្រ">
                <input
                    type="file"
                    accept="image/*"
                    @change="e => documentForm.high_school_diploma_image = e.target.files[0]"
                />
            </a-form-item>
        </a-form>

        <!-- ACTION -->
        <div class="flex justify-end mt-4">
            <a-button
                type="primary"
                :loading="loading"
                @click="submit"
            >
                រក្សាទុក
            </a-button>
        </div>

    </a-card>
</template>






