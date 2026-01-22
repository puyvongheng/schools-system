<script setup>
    import { ref } from 'vue'
    import { usePage } from '@inertiajs/vue3'

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import StudentHistory from '@/Pages/Educational/Student/StudentHistory.vue'
    import StudentTuitionManager from '@/Pages/Educational/Student/StudentTuitionManager.vue'

    // Inertia props
    const { props } = usePage()
    const user = props.auth.user

    // Modal state
    const showTuitionModal = ref(false)
    const showRegisterModal = ref(false)
</script>

<template>
    <!--  update ui to used antdv all not used css and not used boostap not used html update to moden ui -->
    <AuthenticatedLayout>
       <div v-if="user.student">
        <a-flex vertical gap="middle">

            <a-flex justify="space-between" align="start">
                <a-button type="primary"  @click="showTuitionModal = true">
                    ចុះឈ្មោះ
                </a-button>
                     <!-- Tuition modal -->
                <a-modal v-model:open="showTuitionModal" title="Student Tuition Manager" width="80%" :footer="null"
                    destroy-on-close>
                    <StudentTuitionManager v-if="showTuitionModal" :id="user.student.id" />
                </a-modal>
            </a-flex>

            <!-- Student history always visible -->
            <StudentHistory :id="user.student.id" />


       

        </a-flex>
        </div>
    </AuthenticatedLayout>
</template>



