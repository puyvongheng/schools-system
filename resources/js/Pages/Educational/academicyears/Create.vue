<template>
    <AuthenticatedLayout>

        <Head title="Create Academic Year" />

            <h1 class="text-2xl font-bold mb-6">Create Academic Year</h1>

            <a-form layout="vertical" @submit.prevent="submit" :model="form" :rules="rules" ref="formRef">
                <!-- Name -->
                <a-form-item label="Name" name="name" :rules="[rules.name]">
                    <a-input v-model:value="form.name" placeholder="e.g. 2025-2026" />
                </a-form-item>

                <!-- Start Date -->
                <a-form-item label="Start Date" name="start_date" :rules="[rules.start_date]">
                    <a-date-picker v-model:value="form.start_date" style="width: 100%;" />
                </a-form-item>

                <!-- End Date -->
                <a-form-item label="End Date" name="end_date" :rules="[rules.end_date]">
                    <a-date-picker v-model:value="form.end_date" style="width: 100%;" />
                </a-form-item>

                <!-- Active -->
                <a-form-item label="Active">
                    <a-switch v-model:checked="form.is_active" />
                </a-form-item>

                <!-- Submit buttons -->
                <a-form-item>
                    <a-space>
                        <a-button type="primary" @click="submit">Save</a-button>
                        <Link :href="route('academic-years.index')">
                        <a-button>Cancel</a-button>
                        </Link>
                    </a-space>
                </a-form-item>

                <!-- Success/Error message -->
                <div v-if="message" class="text-green-600 font-semibold mb-2">{{ message }}</div>
                <div v-if="error" class="text-red-600 font-semibold mb-2">{{ error }}</div>
            </a-form>
    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

    import { Head, Link } from '@inertiajs/vue3'
    import { reactive, ref } from 'vue'
    import { Inertia } from '@inertiajs/inertia'
    import { message as antdMessage } from 'ant-design-vue'

    const form = reactive({
        name: '',
        start_date: null,
        end_date: null,
        is_active: false,
    })

    const message = ref('')
    const error = ref('')

    const rules = {
        name: { required: true, message: 'Name is required', trigger: 'blur' },
        start_date: { required: true, message: 'Start date is required', trigger: 'change' },
        end_date: { required: true, message: 'End date is required', trigger: 'change' },
    }

    const formRef = ref(null)

    function submit() {
        formRef.value
            .validate()
            .then(() => {
                // Convert dates to string format 'YYYY-MM-DD' if using moment
                const payload = {
                    ...form,
                    start_date: form.start_date ? form.start_date.format('YYYY-MM-DD') : null,
                    end_date: form.end_date ? form.end_date.format('YYYY-MM-DD') : null,
                }

                Inertia.post(route('academic-years.store'), payload, {
                    onSuccess: (res) => {
                        message.value = res.props?.message || 'Academic year created successfully'
                        antdMessage.success(message.value)
                        window.location.href = route('academic-years.index')
                    },
                    onError: (errors) => {
                        error.value = Object.values(errors).flat().join(', ')
                        antdMessage.error(error.value)
                    },
                })
            })
            .catch((err) => {
                console.log('Validation failed', err)
            })
    }
</script>

