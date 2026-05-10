<template>
  <a-tabs :activeKey="activeKey" @change="handleChange">
    <a-tab-pane key="/academic-years" tab="Academic Years" />
    <a-tab-pane key="/semesters" tab="Semesters" />
    <a-tab-pane key="/educational/calendar-diagram" tab="Visualize" />
  </a-tabs>
</template>

<script setup>
import { computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

const page = usePage()

// Active tab follows current URL
const activeKey = computed(() => {
  const path = page.url.split('?')[0]
  return path
})

// When user clicks tab → navigate using Inertia
const handleChange = (key) => {
  router.get(key)
}
</script>






