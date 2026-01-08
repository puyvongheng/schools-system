<template>
    <AuthenticatedLayout>
        <span v-if="user.student">
            <StudentHistory :id="user.student.id" />
            <StudentTuitionManager :id="user.student.id" />
        </span>
    </AuthenticatedLayout>

</template>

<script setup>
    import { usePage } from '@inertiajs/vue3'
    const { props } = usePage()
    const user = props.auth.user
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import StudentHistory from '@/Pages/Educational/Student/StudentHistory.vue'
    import StudentTuitionManager from '@/Pages/Educational/Student/StudentTuitionManager.vue'
</script> 