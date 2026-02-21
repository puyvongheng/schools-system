<template>
    <AuthenticatedLayout header-title="Academic Calendar Visualizer">
        <div class="calendar-visualizer">
            <a-page-header style="padding: 0 0 24px 0;">
                <template #title>
                    <span class="calendar-gradient-text">Academic Calendar Timeline</span>
                </template>
                <template #subTitle>
                    Explore Academic Years and their Semesters
                </template>
                <template #extra>
                    <a-space>
                         <a-badge status="success" text="Active" />
                         <a-badge status="default" text="Inactive" />
                    </a-space>
                </template>
            </a-page-header>

            <div class="timeline-container">
                <div v-if="!academicYears.length" class="empty-state">
                    <a-empty description="No Academic Years found" />
                </div>

                <div v-else class="timeline">
                    <div v-for="year in academicYears" :key="year.id" class="year-block">
                        <!-- Year Header -->
                        <div class="year-marker">
                            <div class="marker-dot" :class="{ 'active': year.status }"></div>
                            <div class="year-info">
                                <div class="year-title">
                                    <h3>{{ year.name }}</h3>
                                    <a-tag v-if="year.status" color="green">Current</a-tag>
                                    <a-tag color="blue" v-if="year.generations">Gen {{ year.generations }}</a-tag>
                                </div>
                                <div class="year-dates">
                                    <CalendarOutlined /> 
                                    {{ formatDate(year.start_date) }} — {{ formatDate(year.end_date) }}
                                </div>
                            </div>
                        </div>

                        <!-- Semesters Grid -->
                        <div class="semesters-row">
                            <div v-for="semester in year.semesters" :key="semester.id" class="semester-card" :class="{ 'sem-active': semester.status }">
                                <div class="sem-header">
                                    <span class="sem-name">{{ semester.name }}</span>
                                    <a-badge :status="semester.status ? 'success' : 'default'" />
                                </div>
                                <div class="sem-body">
                                    <div class="date-item">
                                        <span class="label">Start:</span>
                                        <span class="value">{{ formatDate(semester.start_date) }}</span>
                                    </div>
                                    <div class="date-item">
                                        <span class="label">End:</span>
                                        <span class="value">{{ formatDate(semester.end_date) }}</span>
                                    </div>
                                </div>
                                <div class="progress-container" v-if="semester.status">
                                    <div class="progress-bar" :style="{ width: getProgress(semester) + '%' }"></div>
                                </div>
                            </div>
                            <div v-if="!year.semesters?.length" class="no-semesters">
                                <span class="dimmed">No semesters defined for this year.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { computed } from 'vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { CalendarOutlined } from '@ant-design/icons-vue'
import dayjs from 'dayjs'

const props = defineProps({
    academicYears: Array
})

const formatDate = (date) => {
    if (!date) return 'N/A'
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

<style scoped>
.calendar-visualizer {
    padding: 24px;
    background: #f8fafc;
    min-height: calc(100vh - 64px);
}

.calendar-gradient-text {
    background: linear-gradient(135deg, #1e293b 0%, #3b82f6 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    font-weight: 800;
}

.timeline-container {
    padding: 20px;
}

.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 7px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #e2e8f0;
}

.year-block {
    margin-bottom: 50px;
    position: relative;
}

.year-marker {
    display: flex;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 20px;
}

.marker-dot {
    position: absolute;
    left: -30px;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: #cbd5e1;
    border: 3px solid white;
    box-shadow: 0 0 0 2px #e2e8f0;
    z-index: 2;
}

.marker-dot.active {
    background: #22c55e;
    box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.2);
}

.year-info {
    flex: 1;
}

.year-title {
    display: flex;
    align-items: center;
    gap: 12px;
}

.year-title h3 {
    margin: 0;
    font-size: 20px;
    font-weight: 700;
    color: #0f172a;
}

.year-dates {
    font-size: 13px;
    color: #64748b;
    margin-top: 4px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.semesters-row {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
    padding-left: 0;
}

.semester-card {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 16px;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.semester-card:hover {
    border-color: #3b82f6;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

.sem-active {
    border-color: #3b82f6;
    background: #f0f9ff;
}

.sem-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.sem-name {
    font-weight: 600;
    font-size: 15px;
    color: #1e293b;
}

.sem-body {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.date-item {
    display: flex;
    justify-content: space-between;
    font-size: 13px;
}

.label {
    color: #94a3b8;
}

.value {
    color: #334155;
    font-weight: 500;
}

.progress-container {
    margin-top: 15px;
    height: 4px;
    background: #e2e8f0;
    border-radius: 2px;
    overflow: hidden;
}

.progress-bar {
    height: 100%;
    background: #3b82f6;
    transition: width 0.5s ease-in-out;
}

.no-semesters {
    background: #f1f5f9;
    border: 1px dashed #cbd5e1;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
}

.dimmed {
    color: #94a3b8;
    font-style: italic;
    font-size: 13px;
}

.empty-state {
    padding: 60px 0;
}

@media (max-width: 640px) {
    .semesters-row {
        grid-template-columns: 1fr;
    }
}
</style>
