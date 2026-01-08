<template>
    <AuthenticatedLayout>
        <div class="container mx-auto py-6">
            <h1 class="text-2xl font-bold mb-6">Add New Semester</h1>

            <a-form :model="form" :layout="'vertical'" @submit.prevent="submit">
                <a-form-item label="Name" :rules="[{ required: true, message: 'Name is required' }]">
                    <a-input v-model:value="form.name" placeholder="Semester Name" />
                </a-form-item>

                <a-form-item label="Academic Year" :rules="[{ required: true, message: 'Academic Year is required' }]">
                    <a-select v-model:value="form.academic_year_id" placeholder="Select Academic Year">
                        <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                            {{ year.name }}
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
                    <Link :href="route('semesters.index')">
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
        academicYears: Array
    })

    const form = ref({
        name: '',
        academic_year_id: null,
        start_date: null,
        end_date: null,
    })

    function submit() {
        Inertia.post(route('semesters.store'), form.value)
    }
</script>

<style scoped>
    .container {
        max-width: 900px;
    }
</style>
