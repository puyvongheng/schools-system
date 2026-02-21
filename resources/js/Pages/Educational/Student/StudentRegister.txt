<template>
    <AuthenticatedLayout>
        <a-card class="max-w-5xl mx-auto mt-8 shadow-md">
            <template #title>
                <h2 class="text-2xl font-bold text-blue-600">📚 ចុះឈ្មោះសិស្សថ្មី</h2>
            </template>

            <a-form layout="vertical" @submit.prevent="submitEnrollment" :model="form">
                <a-row :gutter="[16, 8]">
                    <!-- 🔹 Column 1 -->
                    <a-col :xs="24" :sm="12">
                        <a-form-item label="លេខសិស្ស (Student ID)">
                            <a-input-number v-model:value="form.student_id" class="w-full" />
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12">
                        <a-form-item label="ជំនាញ (Major ID)">
                            <a-input-number v-model:value="form.major_id" class="w-full" />
                        </a-form-item>
                    </a-col>

                    <!-- 🔹 Column 2 -->
                    <a-col :xs="24" :sm="12">
                        <a-form-item label="ឆ្នាំសិក្សា (Academic Year ID)">
                            <a-input-number v-model:value="form.academic_year_id" class="w-full" />
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12">
                        <a-form-item label="ជំនាន់ (Generation ID)">
                            <a-input-number v-model:value="form.generation_id" class="w-full" />
                        </a-form-item>
                    </a-col>

                    <!-- 🔹 Column 3 -->
                    <a-col :xs="24" :sm="12">
                        <a-form-item label="វេនសិក្សា (Shift ID)">
                            <a-input-number v-model:value="form.shift_id" class="w-full" />
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12">
                        <a-form-item label="តម្លៃសិក្សា (Major Pricing ID)">
                            <a-input-number v-model:value="form.major_pricing_id" class="w-full" />
                        </a-form-item>
                    </a-col>

                    <!-- 🔹 Column 4 -->
                    <a-col :xs="24" :sm="12">
                        <a-form-item label="ឆ្នាំសិក្សា (Year Level)">
                            <a-input v-model:value="form.year_level" placeholder="ឧ. ឆ្នាំទី១" />
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12">
                        <a-form-item label="ប្រភេទសិស្ស (Student Type)">
                            <a-select v-model:value="form.student_type" placeholder="ជ្រើសប្រភេទសិស្ស">
                                <a-select-option value="normal">ធម្មតា</a-select-option>
                                <a-select-option value="scholarship">អាហារូបករណ៍</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- 🔹 Submit Button -->
                    <a-col :span="24">
                        <a-form-item>
                            <a-button type="primary" html-type="submit" :loading="loading" class="w-full">
                                ចុះឈ្មោះ
                            </a-button>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>

            <!-- 🔹 Alerts -->
            <a-alert v-if="success" type="success" show-icon class="mt-4" :message="success" />
            <a-alert v-if="error" type="error" show-icon class="mt-4" :message="error" />
        </a-card>
    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { ref } from 'vue'
    import axios from 'axios'
    import { message } from 'ant-design-vue'

    const form = ref({
        student_id: null,
        major_id: null,
        academic_year_id: null,
        generation_id: null,
        shift_id: null,
        major_pricing_id: null,
        year_level: '1',
        student_type: 'normal'
    })

    const loading = ref(false)
    const success = ref('')
    const error = ref('')

    async function submitEnrollment() {
        loading.value = true
        success.value = ''
        error.value = ''
        try {
            const res = await axios.post('/api/enrollments', form.value)
            success.value = res.data.message
            message.success('សិស្សបានចុះឈ្មោះជោគជ័យ!')
        } catch (err) {
            error.value = err.response?.data?.error || 'មានបញ្ហាក្នុងការចុះឈ្មោះ!'
            message.error(error.value)
        } finally {
            loading.value = false
        }
    }
</script>

<style scoped>
    .max-w-5xl {
        max-width: 960px;
    }
</style>
