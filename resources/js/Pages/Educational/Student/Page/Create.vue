<script setup>
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { message } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import StudentForm from '@/Pages/Educational/Student/StudentForm.vue'

const props = defineProps({
    mode:          { type: String, default: 'create' },
    student:       { type: Object, default: null },
    academicYears: { type: Array,  default: () => [] },
})

const isEdit   = computed(() => props.mode === 'edit')
const pageTitle = computed(() => isEdit.value ? 'Edit Student' : 'Create Student')
const breadcrumbs = computed(() => [
    { title: 'Students', href: route('students.index') },
    { title: pageTitle.value },
])

const onSaved = () => {
    message.success(isEdit.value ? 'Student updated!' : 'Student created!')
    router.visit(route('students.index'))
}

const onCancel = () => {
    router.visit(route('students.index'))
}
</script>

<template>
    <AuthenticatedLayout :header-title="pageTitle">

        <!-- ===== Breadcrumb ===== -->
        <div class="px-6 pt-4">
            <a-breadcrumb>
                <a-breadcrumb-item
                    v-for="(bc, i) in breadcrumbs"
                    :key="i"
                >
                    <a v-if="bc.href" :href="bc.href">{{ bc.title }}</a>
                    <span v-else>{{ bc.title }}</span>
                </a-breadcrumb-item>
            </a-breadcrumb>
        </div>

        
            <a-button @click="onCancel">
                ← Back to List
            </a-button>



        <!-- ===== Form (reuse existing StudentForm component) ===== -->
        <div class="px-6 pb-10">
            <StudentForm
                :mode="mode"
                :id="student?.id ?? null"
                :student="student"
                :academic-years="academicYears"
                @saved="onSaved"
                @cancel="onCancel"
            />
        </div>

    </AuthenticatedLayout>
</template>
