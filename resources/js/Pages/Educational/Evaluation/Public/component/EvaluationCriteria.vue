<template>
  <a-card 
    :id="id"
    :class="{ 
      '!border-[#519B06]/50 !bg-[#519B06]/5 dark:!bg-[#519B06]/10': score,
      '!border-[#F90019] !bg-[#F90019]/5 dark:!bg-[#F90019]/10': showError && !score
    }"
  >
    <div class="criteria-header flex items-center justify-between mb-4">
      <div class="flex items-center">

   <!-- Modern Question Badge -->
    <span 
      style="border-radius: 1px 4px 50px 0px;"
      class="absolute -top-1 -left-1 inline-flex items-center justify-center px-3 py-1.5 bg-[#2d9bd9] text-white dark:text-slate-300 z-10"
    >
      Q{{ index + 1 }}
      |
      {{ criteria.code }}
    </span>

      </div>
      
      <a-typography-text v-if="showError && !score" class="error-indicator !flex !items-center !gap-1.5 !text-[10px] !text-[#F90019] !animate-pulse">
        <ExclamationCircleOutlined />
        Required
      </a-typography-text>
    </div>

    <a-typography-title :level="4">
      <a-avatar shape="square" size="small">
        {{ criteria.code }}
      </a-avatar>
      {{ criteria.question }}
    </a-typography-title>

    <!-- Star Rating (ផ្កាយ) -->
    <div>
      <div class="flex flex-col items-start gap-2 evenly">
        <a-rate
          :value="score"
          :count="settings?.max_score || 5"
          :tooltips="starTooltips"
          allow-clear
          @change="(val) => $emit('update:score', val)"
          class=" text-5xl"
        />

        <!-- <a-typography-text v-if="score" class="!text-sm !text-amber-500 !font-semibold">
          ★ {{ starTooltips[score - 1] }}
        </a-typography-text> -->
      </div>
    </div>
  </a-card>
</template>

<script setup>
import { ref, computed } from 'vue';
import { ExclamationCircleOutlined } from '@ant-design/icons-vue';

const props = defineProps({
  id: String,
  criteria: Object,
  index: Number,
  score: Number,
  showError: Boolean,
  settings: Object,
});
defineEmits(['update:score']);

// Khmer star tooltips: ផ្កាយ១ ... ផ្កាយ N
const khmerNums = ['១', '២', '៣', '៤', '៥', '៦', '៧', '៨', '៩', '១០'];
const starTooltips = computed(() => {
  const max = props.settings?.max_score || 5;
  return Array.from({ length: max }, (_, i) => `${khmerNums[i] || (i + 1)} ពិន្ទុក`);
});
</script>

