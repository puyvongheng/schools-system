<script setup>
    import { ref, onMounted, watch } from 'vue'
    import axios from 'axios'
    import { message } from 'ant-design-vue'

    const props = defineProps({
        studentId: {
            type: Number,
            required: true,
        },
    })

    const emit = defineEmits(['saved'])

    /* -------------------------
       STATE
    -------------------------- */
    const loading = ref(false)

    const form = ref({
        high_school_name: '',
        high_school_year: '',
        diploma_no: '',
        diploma_grade: '',
    })

    /* -------------------------
       LOAD DATA (SHOW)
    -------------------------- */
    const loadEducation = async () => {
        if (!props.studentId) return

        try {
            const res = await axios.get(
                `/students/${props.studentId}/education`
            )

            if (res.data.data) {
                Object.assign(form.value, res.data.data)
            }
        } catch (e) {
            message.error('បរាជ័យក្នុងការទាញយកព័ត៌មានការសិក្សា')
        }
    }

    onMounted(loadEducation)
    watch(() => props.studentId, loadEducation)

    /* -------------------------
       SUBMIT (UPDATE)
    -------------------------- */
    const submit = async () => {
        loading.value = true
        try {
            await axios.put(
                `/students/${props.studentId}/education`,
                form.value
            )

            message.success('ព័ត៌មានការសិក្សាត្រូវបានរក្សាទុកដោយជោគជ័យ!')
            emit('saved')
        } catch (e) {
            message.error('សូមពិនិត្យទិន្នន័យម្តងទៀត')
        } finally {
            loading.value = false
        }
    }
</script>

<template>
    <a-card title="ព័ត៌មានការសិក្សា" :bordered="false" class="w-full">
        <a-form layout="vertical">

            <a-form-item label="ឈ្មោះវិទ្យាល័យ">
                <a-input v-model:value="form.high_school_name" placeholder="បញ្ចូលឈ្មោះវិទ្យាល័យ" />
            </a-form-item>

            <a-form-item label="ឆ្នាំបញ្ចប់វិទ្យាល័យ">
                <a-input v-model:value="form.high_school_year" placeholder="ឧ. 2022" />
            </a-form-item>

            <a-form-item label="លេខសញ្ញាបត្រ">
                <a-input v-model:value="form.diploma_no" placeholder="បើមាន" />
            </a-form-item>

            <a-form-item label="និទ្ទេស">
                <a-input v-model:value="form.diploma_grade" placeholder="ឧ. A, B, C" />
            </a-form-item>

            <div class="flex justify-end pt-4 border-t">
                <a-button type="primary" :loading="loading" @click="submit">
                    រក្សាទុក
                </a-button>
            </div>

        </a-form>
    </a-card>
</template>






