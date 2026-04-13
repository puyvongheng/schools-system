<template>
    <AuthenticatedLayout>
        <div class="container mx-auto py-6">
            <h1 class="text-2xl font-bold mb-4">Create Major</h1>

            <form @submit.prevent="submit">
                <a-form-item label="Name">
                    <a-input v-model:value="form.name" placeholder="Major Name" />
                </a-form-item>

                <a-form-item label="Department">
                    <a-select v-model:value="form.department_id" placeholder="Select Department">
                        <a-select-option v-for="dept in departments" :key="dept.id" :value="dept.id">
                            {{ dept.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <a-form-item label="Duration (Years)">
                    <a-input-number v-model:value="form.duration_years" min="1" />
                </a-form-item>

                <a-button type="primary" html-type="submit">Save</a-button>
                <Link :href="route('majors.index')">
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

    const props = defineProps({ departments: Array })

    const form = ref({
        name: '',
        department_id: '',
        duration_years: 1
    })

    function submit() {
        Inertia.post(route('majors.store'), form.value)
    }
</script>
