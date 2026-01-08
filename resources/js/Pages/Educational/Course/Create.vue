<template>
    <AuthenticatedLayout>
        <div class="container mx-auto py-6">
            <h1 class="text-2xl font-bold mb-4">Create Course</h1>

            <form @submit.prevent="submit">
                <a-form-item label="Name">
                    <a-input v-model:value="form.name" placeholder="Course Name" />
                </a-form-item>

                <a-form-item label="Major">
                    <a-select v-model:value="form.major_id" placeholder="Select Major">
                        <a-select-option v-for="major in majors" :key="major.id" :value="major.id">
                            {{ major.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <a-form-item label="Price">
                    <a-input-number v-model:value="form.price" min="0" />
                </a-form-item>

                <a-form-item label="Duration Weeks">
                    <a-input-number v-model:value="form.duration_weeks" min="1" />
                </a-form-item>

                <a-form-item label="Duration Text">
                    <a-input v-model:value="form.duration_text" placeholder="e.g., 3 months" />
                </a-form-item>

                <a-form-item label="Type">
                    <a-input v-model:value="form.type" placeholder="Course Type" />
                </a-form-item>

                <a-form-item label="Description">
                    <a-textarea v-model:value="form.description" placeholder="Course Description" />
                </a-form-item>

                <a-button type="primary" html-type="submit">Save</a-button>
                <Link :href="route('courses.index')">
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

    const props = defineProps({ majors: Array })

    const form = ref({
        name: '',
        major_id: '',
        school_id: null,
        price: 0,
        duration_weeks: 1,
        duration_text: '',
        type: '',
        description: ''
    })

    function submit() {
        Inertia.post(route('courses.store'), form.value)
    }
</script>
