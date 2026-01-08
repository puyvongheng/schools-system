<template>
    <AuthenticatedLayout>
        <div class="container mx-auto py-6">
            <h1 class="text-2xl font-bold mb-6">Add New Term</h1>

            <a-form :model="form" :layout="'vertical'" @submit.prevent="submit">
                <a-form-item label="Name" :rules="[{ required: true, message: 'Name is required' }]">
                    <a-input v-model:value="form.name" placeholder="Term Name" />
                </a-form-item>

                <a-form-item label="Semester" :rules="[{ required: true, message: 'Semester is required' }]">
                    <a-select v-model:value="form.semester_id" placeholder="Select Semester">
                        <a-select-option v-for="semester in semesters" :key="semester.id" :value="semester.id">
                            {{ semester.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <a-form-item label="Start Date" :rules="[{ required: true }]">
                    <a-date-picker v-model:value="form.start_date" style="width:100%;" />
                </a-form-item>

                <a-form-item label="End Date" :rules="[{ required: true }]">
                    <a-date-picker v-model:value="form.end_date" style="width:100%;" />
                </a-form-item>

                <a-form-item>
                    <a-button type="primary" html-type="submit">Save</a-button>
                    <Link :href="route('terms.index')">
                    <a-button type="default" class="ml-2">Cancel</a-button>
                    </Link>
                </a-form-item>
            </a-form>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { ref } from 'vue'
    import { Inertia } from '@inertiajs/inertia'
    import { Link } from '@inertiajs/vue3'

    const props = defineProps({
        semesters: Array
    })

    const form = ref({
        name: '',
        semester_id: null,
        start_date: null,
        end_date: null,
    })

    function submit() {
        Inertia.post(route('terms.store'), form.value)
    }
</script>

<style scoped>
    .container {
        max-width: 900px;
    }
</style>
