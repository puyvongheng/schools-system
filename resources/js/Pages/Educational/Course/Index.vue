<template>
    <AuthenticatedLayout header-title="Courses">


        <a-card class="filter-bar mb-4">
            <BtnCreate @click="openModal" />
        </a-card>


        <!-- Courses Table -->
        <a-table :data-source="courses" row-key="id">
            <a-table-column title="#" key="index">
                <template #default="{ index }">{{ index + 1 }}</template>
            </a-table-column>

            <a-table-column title="Name" dataIndex="name" key="name" />
            <a-table-column title="Major" key="major">
                <template #default="{ record }">
                    {{ record.major?.name }}
                </template>
            </a-table-column>
            <a-table-column title="Price" dataIndex="price" key="price" />
            <a-table-column title="Duration" key="duration">
                <template #default="{ record }">
                    {{ record.duration_weeks }} weeks ({{ record.duration_text }})
                </template>
            </a-table-column>

            <a-table-column title="Actions" key="actions">
                <template #default="{ record }">

                    <BtnEdit @click="openModal(record)" />
                    <BtnDelete @click="destroy(record.id)" />
                </template>
            </a-table-column>
        </a-table>

        <!-- Add/Edit Modal -->
        <a-modal v-model:visible="showModal" :title="currentCourse ? 'Edit Course' : 'Add New Course'" @ok="submitForm"
            ok-text="Save" cancel-text="Cancel" width="600px">
            <a-form layout="vertical">

                {{ form }}

                <a-row gutter="16">
                    <a-col :span="12">
                        <a-form-item label="Name" required>
                            <a-input v-model:value="form.name" placeholder="Course Name" />
                        </a-form-item>
                    </a-col>

                    <a-col :span="12">
                        <a-form-item label="Major" required>
                            <a-select v-model:value="form.major_id" placeholder="Select Major">
                                <a-select-option v-for="major in majors" :key="major.id" :value="major.id">
                                    {{ major.name }} ({{ major.department?.name }})
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-row gutter="16">
                    <a-col :span="12">
                        <a-form-item label="Price">
                            <a-input-number v-model:value="form.price" :style="{ width: '100%' }" />
                        </a-form-item>
                    </a-col>

                    <a-col :span="12">
                        <a-form-item label="Duration Weeks">
                            <a-input-number v-model:value="form.duration_weeks" :style="{ width: '100%' }" min="1" />
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-row gutter="16">
                    <a-col :span="12">
                        <a-form-item label="Duration Text">
                            <a-input v-model:value="form.duration_text" placeholder="e.g., 2 months" />
                        </a-form-item>
                    </a-col>

                    <a-col :span="12">
                        <a-form-item label="Type" required>
                            <a-select v-model:value="form.type" placeholder="Select type">
                                <a-select-option value="full_time">Full Time</a-select-option>
                                <a-select-option value="short_course">Short Course</a-select-option>
                                <a-select-option value="online">Online</a-select-option>
                                <a-select-option value="offline">Offline</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-form-item label="Description">
                    <a-input.TextArea v-model:value="form.description" rows="3" placeholder="Course description" />
                </a-form-item>
            </a-form>
        </a-modal>



      
    </AuthenticatedLayout>
</template>

<script setup>


    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
    import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';




    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { ref, reactive } from 'vue'
    import { Inertia } from '@inertiajs/inertia'

    const props = defineProps({
        courses: Array,
        majors: Array
    })

    const showModal = ref(false)
    const currentCourse = ref(null)

    const form = reactive({
        name: '',
        major_id: '',
        price: '',
        duration_weeks: '',
        duration_text: '',
        type: '',
        description: ''
    })

    // Open modal for add or edit
    function openModal(course = null) {
        currentCourse.value = course
        if (course) {
            // Edit mode
            form.name = course.name
            form.major_id = course.major_id
            form.price = course.price
            form.duration_weeks = course.duration_weeks
            form.duration_text = course.duration_text
            form.type = course.type
            form.description = course.description
        } else {
            // Add mode, reset form
            form.name = ''
            form.major_id = ''
            form.price = ''
            form.duration_weeks = ''
            form.duration_text = ''
            form.type = ''
            form.description = ''
        }
        showModal.value = true
    }

    // Submit form
    function submitForm() {
        if (currentCourse.value) {
            Inertia.put(route('courses.update', currentCourse.value.id), form, { preserveScroll: true })
        } else {
            Inertia.post(route('courses.store'), form, { preserveScroll: true })
        }
        showModal.value = false
    }

    // Delete course
    function destroy(id) {
        if (confirm('Are you sure you want to delete this course?')) {
            Inertia.delete(route('courses.destroy', id))
        }
    }
</script>
