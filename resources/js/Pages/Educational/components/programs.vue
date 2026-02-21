<template>
  <a-tabs :activeKey="activeKey" @change="handleChange">
    <a-tab-pane key="/faculties" tab="Faculties" />
    <a-tab-pane key="/departments" tab="Departments" />
    <a-tab-pane key="/majors" tab="Majors" />
    <a-tab-pane key="/major-degree-levels" tab="Major Degree Levels" />
    <a-tab-pane key="/educational/subjects" tab="Subjects" />
    <a-tab-pane key="/major-pricings" tab="Pricing" />

    <a-tab-pane key="/educational/curriculums" >
      <template #tab>
        <a-badge :offset="[10, -2]" count="Dev" color="cyan">
          <span>Curriculums</span>
        </a-badge>
      </template>
    </a-tab-pane>

    <a-tab-pane key="/educational/structure-diagram" tab="Visualize" />
  </a-tabs>
</template>


<script setup>
import { computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

const page = usePage()

// Active tab follows current URL
const activeKey = computed(() => page.url.split('?')[0])

// When user clicks tab → navigate using Inertia
const handleChange = (key) => {
  router.get(key)
}
</script>
