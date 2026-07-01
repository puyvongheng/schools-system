<script setup>
    import { ref, computed } from 'vue'
    import { useI18n } from 'vue-i18n'
    import { isDarkMode } from '@/theme/store/theme'
    import { router } from '@inertiajs/vue3'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue'
    import { 
        BookOutlined,
        CalendarOutlined,
        IdcardOutlined,
        SmileOutlined,
    } from '@ant-design/icons-vue'
    import Btn from '@/Pages/components/buttons/Btn.vue'

    const { t } = useI18n()

    const props = defineProps({
        financials: { type: Object, default: () => ({}) },
        student: { type: Object, default: () => ({}) }
    })

    const studentUser = props.student?.user_information || {}

    const academicStats = computed(() => [
        {
            title: t('academic_status'),
            value: 'Bachelor',
            icon: BookOutlined,
            color: '#6366f1',
            trend: 'Degree',
            bg: isDarkMode.value ? 'linear-gradient(135deg, #1a1b3a 0%, #111827 100%)' : 'linear-gradient(135deg, #eef2ff 0%, #ffffff 100%)'
        },
        {
            title: t('academic_year'),
            value: props.student.academic_year?.name || '2024-2025',
            icon: CalendarOutlined,
            color: '#10b981',
            trend: 'Year',
            bg: isDarkMode.value ? 'linear-gradient(135deg, #10231d 0%, #111827 100%)' : 'linear-gradient(135deg, #ecfdf5 0%, #ffffff 100%)'
        },
        {
            title: t('student_id_label'),
            value: props.student.code,
            icon: IdcardOutlined,
            color: '#f59e0b',
            trend: 'ID',
            bg: isDarkMode.value ? 'linear-gradient(135deg, #2b2111 0%, #111827 100%)' : 'linear-gradient(135deg, #fffbeb 0%, #ffffff 100%)'
        }
    ]);
</script>

<template>
    <AuthenticatedLayout :header-title="t('student_portal') || 'Student Portal'">
        <div class="container-fluid py-4">
            <!-- Header section -->
            <div class="row align-items-center mb-5 g-4">
                <div class="col-12">
                    <h1 class="fw-bold text-dark mb-1">
                        {{ t('hello') }}, {{ studentUser.first_name }}! <SmileOutlined class="text-warning" />
                    </h1>
                    <p class="text-muted text-uppercase fw-bold small tracking-wider mb-0">
                        {{ t('welcome_portal_desc') }}
                    </p>
                </div>
            </div>

            <!-- Academic Dashboard Summary -->
            <div class="mb-5">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <h4 class="fw-bold text-secondary mb-0">{{ t('academic_overview') || 'Academic Overview' }}</h4>
                    <a-tag color="processing" class="rounded-pill px-3">Student Info</a-tag>
                </div>
                <DashboardStats :stats="academicStats" :lg="8" :xl="8" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
