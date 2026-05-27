<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { Link, Deferred } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import StudentRegistrationForm from './components/Registration/StudentRegistrationForm.vue'
import StudentScholarshipManager from './components/Scholarship/StudentScholarshipManager.vue'
import { Card, Tabs, TabPane } from 'ant-design-vue'

const { t } = useI18n()

const props = defineProps({
    student: Object,
    scholarships: Array,
    allScholarships: Array,
    majorDegreeLevels: Array,
})

const activeKey = ref('1')
</script>

<template>
    <AuthenticatedLayout :header-title="t('registration_and_scholarship')">
        <PageHeader 
            :title="t('registration_and_scholarship')" 
            :sub-title="student.code + ' - ' + student.name"
        >
            <template #extra>
             
            </template>
        </PageHeader>

        <Deferred :data="['scholarships', 'allScholarships', 'majorDegreeLevels']">
            <template #fallback>
                <div class="p-8 text-center text-gray-500">
                    <div class="animate-pulse space-y-4">
                        <div class="h-8 bg-gray-200 dark:bg-gray-700 rounded w-1/4"></div>
                        <div class="h-64 bg-gray-200 dark:bg-gray-700 rounded"></div>
                    </div>
                </div>
            </template>
            <a-tabs v-model:activeKey="activeKey">
                <a-tab-pane key="1" tab="Financial Flow (Registration New)">
                    <StudentRegistrationForm :student-id="student.id" :scholarships="scholarships" />
                </a-tab-pane>

                <a-tab-pane key="2" :tab="t('scholarships')">
                    <StudentScholarshipManager 
                        :student-id="student.id" 
                        :scholarships="scholarships" 
                        :all-scholarships="allScholarships" 
                        :major-degree-levels="majorDegreeLevels"
                    />
                </a-tab-pane>
            </a-tabs>
        </Deferred>
           
    </AuthenticatedLayout>
</template>






