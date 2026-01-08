<template>
    <AuthenticatedLayout>

        <Head title="Add Education Level" />

        <div class="container mx-auto py-6">
            <h1 class="text-2xl font-bold mb-6">Add New Education Level</h1>

            <a-form :model="form" :layout="'vertical'" @submit.prevent="submit">
                <!-- Name -->
                <a-form-item label="Name" :rules="[{ required: true, message: 'Please enter name' }]">
                    <a-input v-model:value="form.name" placeholder="Enter education level name" />
                </a-form-item>

                <!-- Code -->
                <a-form-item label="Code">
                    <a-input v-model:value="form.code" placeholder="Optional code" />
                </a-form-item>

                <!-- Description -->
                <a-form-item label="Description">
                    <a-textarea v-model:value="form.description" rows="4" placeholder="Optional description" />
                </a-form-item>

                <!-- Submit Button -->
                <a-form-item>
                    <a-button type="primary" html-type="submit" :loading="loading">
                        Save
                    </a-button>
                    <Link :href="route('education-levels.index')">
                    <a-button style="margin-left: 8px">Cancel</a-button>
                    </Link>
                </a-form-item>
            </a-form>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import { reactive, ref } from 'vue'
    import { Inertia } from '@inertiajs/inertia'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { Head, Link } from '@inertiajs/vue3'

    // Form data
    const form = reactive({
        name: '',
        code: '',
        description: ''
    })

    // Loading state
    const loading = ref(false)

    // Submit form
    function submit() {
        loading.value = true
        Inertia.post(route('education-levels.store'), form, {
            onFinish: () => {
                loading.value = false
            },
            onError: () => {
                loading.value = false
            }
        })
    }
</script>

<style scoped>
    .container {
        max-width: 600px;
    }
</style>
