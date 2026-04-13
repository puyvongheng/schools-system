<template>
  <a-tabs :activeKey="activeKey" @change="handleChange">
    <a-tab-pane key="/faculties" :tab="t('faculties')" />
    <a-tab-pane key="/departments" :tab="t('departments')" />
    <a-tab-pane key="/majors" :tab="t('majors')" />
    <a-tab-pane key="/major-degree-levels" :tab="t('major_degree_levels')" />
    <a-tab-pane key="/educational/subjects" :tab="t('subjects')" />
    <a-tab-pane key="/major-pricings" :tab="t('pricing')" />

    <a-tab-pane key="/educational/curriculums" >
      <template #tab>
        <a-badge :offset="[10, -2]" count="Dev" color="cyan"> 
          <span>{{ t('curriculums') }}</span>
        </a-badge>
      </template>
    </a-tab-pane>

    <a-tab-pane key="/educational/structure-diagram" :tab="t('visualize')" />
  </a-tabs>
</template>


<script setup>
import { computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { useI18n } from 'vue-i18n'

const page = usePage()
const { t } = useI18n()

// Active tab follows current URL
const activeKey = computed(() => page.url.split('?')[0])

// When user clicks tab → navigate using Inertia
const handleChange = (key) => {
  router.get(key)
}
</script>
