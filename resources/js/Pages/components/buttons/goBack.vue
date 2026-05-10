<template>
 <a-page-header :title="headerTitle || t('actions.back') || 'Back'"
    :sub-title="headerTitle ? (t('actions.back') || 'Back') : ''" @back="handleGoBack" />
</template>
<script setup>
  import { useI18n } from 'vue-i18n'
  import { router } from '@inertiajs/vue3'
  defineProps({
    headerTitle: {
      type: String,
      default: ''
    }
  })
  const { t } = useI18n()
  function handleGoBack() {
    if (window.history.length > 1) {
      window.history.back()
    } else {
      router.visit('/')
    }
  }
</script>









