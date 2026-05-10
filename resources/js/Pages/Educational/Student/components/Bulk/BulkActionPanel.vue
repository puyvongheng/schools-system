<template>
    <div v-if="selectedRowKeys.length > 0" class="mt-2">
        <a-button type="primary" danger size="small" @click="handleBulkEnroll">
            ចុះឈ្មោះ + បង់ប្រាក់សិស្សដែលជ្រើសរើស ({{ selectedRowKeys.length }})
        </a-button>
    </div>
</template>

<script setup>
    import { ref } from 'vue'
    import axios from 'axios'
    const props = defineProps({
        selectedRowKeys: Array,
    })
    
    const emit = defineEmits(['enrollCompleted'])
    const handleBulkEnroll = async () => {
        if (!props.selectedRowKeys.length) return
        try {
            const res = await axios.post('/students/enrollWithPaymentMultiple', {
                student_ids: props.selectedRowKeys,
                tuition_fee: 500,
                academic_year_id: 1,
                major_pricing_id: 1,
                major_id: null,
                shift_id: 1,
                student_type: 'normal',
            })

            alert('Enrollment result:\n' + JSON.stringify(res.data.results, null, 2))
            emit('enrollCompleted')
        } catch (err) {
            console.error(err)
        }
    }
</script>






