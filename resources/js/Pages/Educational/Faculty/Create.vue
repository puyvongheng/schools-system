<template>
    <AuthenticatedLayout>
        <div class="container mx-auto py-6">
            <h1 class="text-2xl font-bold mb-4">Create Faculty</h1>

            <form @submit.prevent="submit">
                <a-form-item label="Name">
                    <a-input v-model:value="form.name" placeholder="Faculty Name" />
                </a-form-item>

                <a-form-item label="Education Level">
                    <a-select v-model:value="form.education_level_id" placeholder="Select Education Level">
                        <a-select-option v-for="level in educationLevels" :key="level.id" :value="level.id">
                            {{ level.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <a-button type="primary" html-type="submit">Save</a-button>
                <Link :href="route('faculties.index')">
                <a-button>Cancel</a-button>
                </Link>
            </form>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { ref } from 'vue'
    import { Inertia } from '@inertiajs/inertia'
    import { Link } from '@inertiajs/vue3'

    const props = defineProps({
        educationLevels: Array
    })

    const form = ref({
        name: '',
        education_level_id: ''
    })

    function submit() {
        Inertia.post(route('faculties.store'), form.value)
    }
</script>
