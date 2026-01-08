<template>
  <div class="go-back-wrapper">

    <!-- Modern Round Button -->
    <a-button type="text" class="back-btn" @click="handleGoBack">
      <ArrowLeftOutlined />
    </a-button>

    <!-- Text Container -->
    <div class="text-content" v-if="headerTitle || showLabel">
      <span class="back-label" @click="handleGoBack">
        {{ t('actions.back') || 'Back' }}
      </span>

      <span v-if="headerTitle" class="separator">/</span>

      <span v-if="headerTitle" class="page-title">
        {{ headerTitle }}
      </span>
    </div>

  </div>
</template>

<script setup>
  import { useI18n } from 'vue-i18n'
  import { ArrowLeftOutlined } from '@ant-design/icons-vue'
  import { router } from '@inertiajs/vue3' // Optional: If using Inertia

  const props = defineProps({
    headerTitle: {
      type: String,
      default: ''
    },
    showLabel: {
      type: Boolean,
      default: true
    }
  })

  const { t } = useI18n()

  function handleGoBack() {
    if (window.history.length > 1) {
      window.history.back()
    } else {
      // Fallback: Go to dashboard/home if no history
      router.visit('/')
      // OR: window.location.href = '/'
    }
  }
</script>

<style scoped>
  .go-back-wrapper {
    display: flex;
    align-items: center;
    gap: 8px;
  }

  /* 🔙 Button Styling */
  .back-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    /* Circle shape */
    transition: all 0.3s ease;
    color: inherit;
    padding: 0;
  }

  .back-btn:hover {
    background-color: rgba(0, 0, 0, 0.05);
    color: #1890ff;
    transform: translateX(-2px);
    /* Subtle slide left */
  }

  /* 🌙 Dark mode support for hover */
  :deep([data-theme='dark']) .back-btn:hover {
    background-color: rgba(255, 255, 255, 0.1);
  }

  /* 📝 Text Styling */
  .text-content {
    display: flex;
    align-items: center;
    font-size: 14px;
    line-height: 1;
  }

  .back-label {
    cursor: pointer;
    font-weight: 500;
    opacity: 0.7;
    transition: opacity 0.2s;
  }

  .back-label:hover {
    opacity: 1;
    color: #1890ff;
  }

  .separator {
    margin: 0 6px;
    color: #ccc;
    font-size: 12px;
  }

  /* 🎨 Gradient Title (Matching your Header) */
  .page-title {
    font-weight: 600;
    background: linear-gradient(90deg, #007aff, #00c6ff);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    letter-spacing: 0.3px;
  }
</style>