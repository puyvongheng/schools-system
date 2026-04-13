<template>
    <AuthenticatedLayout :header-title="t('academic_calendar_visualizer')">
        <div class="calendar-visualizer">
            <!-- Page Header -->
            <a-page-header 
              
                :title="t('academic_calendar_timeline')"
                :sub-title="t('academic_calendar_subtitle')"
            >
                <template #extra>
                    <a-space size="large">
                        <a-badge status="success" :text="t('active')" />
                        <a-badge status="default" :text="t('inactive')" />
                    </a-space>
                </template>
            </a-page-header>

            <!-- Main Content -->
            <div class="content-body">
                <a-empty v-if="!academicYears.length" :description="t('msg_no_academic_years')" />

                <a-timeline v-else>
                    <a-timeline-item v-for="year in academicYears" :key="year.id">
                        <!-- Custom Timeline Dot -->
                        <template #dot>
                            <div :class="['year-dot', { 'active-dot': year.status }]">
                                <CalendarOutlined v-if="year.status" />
                            </div>
                        </template>

                        <!-- Year Header -->
                        <div class="year-header">
                            <a-space align="center">
                                <a-typography-title :level="4" style="margin: 0">
                                    {{ year.name }}
                                </a-typography-title>
                                <a-tag v-if="year.status" color="success">{{ t('current') }}</a-tag>
                                <a-tag v-if="year.generations" color="processing">
                                    {{ t('generation') }} {{ year.generations }}
                                </a-tag>
                            </a-space>
                            <div class="year-dates text-secondary">
                                <CalendarOutlined /> 
                                {{ formatDate(year.start_date) }} — {{ formatDate(year.end_date) }}
                            </div>
                        </div>

                        <!-- Semesters Grid -->
                        <a-row :gutter="[16, 16]" class="semester-grid">
                            <a-col v-for="semester in year.semesters" :key="semester.id" :xs="24" :sm="12" :lg="8" :xl="6">
                                <a-card 
                                    size="small" 
                                    :hoverable="true"
                                    :class="['semester-card', { 'active-semester-border': semester.status }]"
                                >
                                    <template #title>
                                        <a-space>
                                            <a-badge :status="semester.status ? 'success' : 'default'" />
                                            <span class="sem-name">{{ semester.name }}</span>
                                        </a-space>
                                    </template>

                                    <div class="semester-body">
                                        <div class="date-row">
                                            <span class="label">{{ t('start_label') }}:</span>
                                            <span class="value">{{ formatDate(semester.start_date) }}</span>
                                        </div>
                                        <div class="date-row">
                                            <span class="label">{{ t('end_label') }}:</span>
                                            <span class="value">{{ formatDate(semester.end_date) }}</span>
                                        </div>

                                        <div v-if="semester.status" class="progress-wrapper">
                                            <div class="progress-info">
                                                <small>{{ t('current_progress') }}</small>
                                                <small>{{ getProgress(semester) }}%</small>
                                            </div>
                                            <a-progress 
                                                :percent="getProgress(semester)" 
                                                size="small" 
                                                :show-info="false" 
                                                stroke-color="#3b82f6"
                                            />
                                        </div>
                                    </div>
                                </a-card>
                            </a-col>
                            
                            <!-- Fallback for empty semesters -->
                            <a-col v-if="!year.semesters?.length" :span="24">
                                <a-alert :message="t('msg_no_semesters_defined')" type="info" ghost />
                            </a-col>
                        </a-row>
                    </a-timeline-item>
                </a-timeline>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { CalendarOutlined } from '@ant-design/icons-vue'
import dayjs from 'dayjs'

const { t } = useI18n()

const props = defineProps({
    academicYears: {
        type: Array,
        default: () => []
    }
})

const formatDate = (date) => {
    if (!date) return '—'
    return dayjs(date).format('MMM D, YYYY')
}

const getProgress = (semester) => {
    if (!semester.start_date || !semester.end_date) return 0
    const start = dayjs(semester.start_date)
    const end = dayjs(semester.end_date)
    const now = dayjs()
    
    if (now.isBefore(start)) return 0
    if (now.isAfter(end)) return 100
    
    const total = end.diff(start)
    const elapsed = now.diff(start)
    return Math.round((elapsed / total) * 100)
}
</script>
