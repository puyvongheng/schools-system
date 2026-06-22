<template>
  <!-- <a-tabs :activeKey="activeKey" class="programs-tabs">
    <a-tab-pane key="/academic-years">
      <template #tab>
        <Link href="/academic-years" preserve-scroll preserve-state replace prefetch="click">{{ t('academic_years') || 'Academic Years' }}</Link>
      </template>
    </a-tab-pane>

    <a-tab-pane key="/semesters">
      <template #tab>
        <Link href="/semesters" preserve-scroll preserve-state replace prefetch="click">{{ labels.semesters }}</Link>
      </template>
    </a-tab-pane>

    <a-tab-pane key="/faculties">
      <template #tab>
        <Link href="/faculties" preserve-scroll preserve-state replace prefetch="click">{{ labels.faculties }}</Link>
      </template>
    </a-tab-pane>

    <a-tab-pane key="/departments">
      <template #tab>
        <Link href="/departments" preserve-scroll preserve-state replace prefetch="click">{{ labels.departments }}</Link>
      </template>
    </a-tab-pane>

    <a-tab-pane key="/degree-levels">
      <template #tab>
        <Link href="/degree-levels" preserve-scroll preserve-state replace prefetch="click">{{ labels.degree_levels }}</Link>
      </template>
    </a-tab-pane>

    <a-tab-pane key="/majors">
      <template #tab>
        <Link href="/majors" preserve-scroll preserve-state replace prefetch="click">{{ labels.majors }}</Link>
      </template>
    </a-tab-pane>

    <a-tab-pane key="/major-degree-levels">
      <template #tab>
        <Link href="/major-degree-levels" preserve-scroll preserve-state replace prefetch="click">{{ labels.major_degree_levels }}</Link>
      </template>
    </a-tab-pane>

    <a-tab-pane key="/educational/subjects">
      <template #tab>
        <Link href="/educational/subjects" preserve-scroll preserve-state replace prefetch="click">{{ t('subjects') }}</Link>
      </template>
    </a-tab-pane>

    <a-tab-pane key="/educational/curriculums">
      <template #tab>
        <Link href="/educational/curriculums" preserve-scroll preserve-state replace prefetch="click">
            {{ t('curriculums') }}
        </Link>
      </template>
    </a-tab-pane>

    <a-tab-pane key="/educational/structure/tuition-fees">
      <template #tab>
        <Link href="/educational/structure/tuition-fees" preserve-scroll preserve-state replace prefetch="click">{{ t('tuition-fees') }}</Link>
      </template>
    </a-tab-pane>

  </a-tabs> -->
</template>

<script setup>
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { useI18n } from 'vue-i18n'

const page = usePage()
const { t } = useI18n()

// school_type is fixed as 'university' — labels are hardcoded
const labels = {
    majors:              t('majors')               || 'ជំនាញ',
    major_degree_levels: t('major_degree_levels')  || 'ជំនាញ & កម្រិតសិក្សា',
    degree_levels:       t('degree_levels')        || 'កម្រិតសិក្សា',
    semesters:           t('semesters')            || 'ឆមាស',
    faculties:           t('faculties')            || 'មហាវិទ្យាល័យ',
    departments:         t('departments')          || 'ដេប៉ាតឺម៉ង់',
}

// Active tab follows current URL
const activeKey = computed(() => page.url.split('?')[0])
</script>

<style scoped>
.programs-tabs :deep(.ant-tabs-tab) {
  padding: 0 !important;
}

.programs-tabs :deep(.ant-tabs-tab-btn) {
  display: block;
}

.programs-tabs :deep(.ant-tabs-tab-btn) a {
  display: block;
  padding: 5px 5px;
  color: inherit;
  text-decoration: none;
}

.programs-tabs :deep(.ant-tabs-tab-active) a {
  color: var(--ant-primary-color);
}
</style>






