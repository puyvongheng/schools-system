<template>
  <a-card 
    :id="id"
    class="glass-card criteria-card !bg-white/90 dark:!bg-antdark/90 backdrop-blur-2xl !shadow-2xl !border-white/20 dark:!border-white/10 !p-2 transition-all hover:-translate-y-1" 
    :bordered="false" 
    :class="{ 
      '!border-[#519B06]/50 !bg-[#519B06]/5 dark:!bg-[#519B06]/10': score,
      '!border-[#F90019] !bg-[#F90019]/5 dark:!bg-[#F90019]/10': showError && !score
    }"
    :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }"
  >
    <div class="criteria-header flex items-center justify-between mb-4">
      <div class="flex items-center">
        <a-typography-text 
            class="criteria-index !bg-antdark dark:!bg-white/10 !text-white dark:!text-slate-400 !text-[10px] !px-2.5 !py-1 !mr-3"
            :style="{ borderRadius: token.borderRadius + 'px' }"
        >
            Q{{ index + 1 }}
        </a-typography-text>
        <a-typography-text class="criteria-code !text-[10px] !text-slate-400">{{ criteria.code }}</a-typography-text>
      </div>
      
      <a-typography-text v-if="showError && !score" class="error-indicator !flex !items-center !gap-1.5 !text-[10px] !text-[#F90019] !animate-pulse">
        <ExclamationCircleOutlined />
        Required
      </a-typography-text>
    </div>


    <a-typography-title :level="3" >{{ criteria.question }}</a-typography-title>
    <div class="rating-grid grid grid-cols-5 gap-3" :class="{ 'opacity-50 pointer-events-none grayscale': isLocked }">
      <div v-for="n in (settings?.max_score || 5)" :key="n" 
           class="rating-option cursor-pointer group"
           @click="!isLocked && $emit('update:score', n)">
        <div 
            :class="[
                'h-12 flex items-center justify-center border-2 transition-all duration-300 text-lg',
                score === n 
                ? 'bg-[#2d9bd9] border-[#2d9bd9] text-white shadow-lg shadow-[#2d9bd9]/40 selected-pop scale-110' 
                : 'bg-white dark:bg-white/5 border-slate-200 dark:border-white/10 text-slate-400 dark:text-slate-500 hover:border-[#2d9bd9] hover:text-[#2d9bd9]'
            ]"
            :style="{ borderRadius: token.borderRadiusLG + 'px' }"
        >
          {{ n }}
        </div>
        <a-typography-text class="!text-[8px] !text-center !mt-2 !opacity-0 group-hover:!opacity-100 !transition-opacity !duration-300 !text-slate-400 !block">
           {{ settings?.score_labels?.[n] || n }}
        </a-typography-text>
      </div>
    </div>
    <div v-if="isLocked" class="mt-2 text-center">
       <a-typography-text class="!text-[9px] !text-slate-400 !italic animate-pulse">
          សូមអានសំណួរ... (Please read carefully)
       </a-typography-text>
    </div>
  </a-card>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue';
import { ExclamationCircleOutlined } from '@ant-design/icons-vue';
import { theme } from 'ant-design-vue';

const { useToken } = theme;
const { token } = useToken();

const props = defineProps({
  id: String,
  criteria: Object,
  index: Number,
  score: Number,
  showError: Boolean,
  settings: Object,
  canStartCooldown: Boolean
});
defineEmits(['update:score']);

const isLocked = ref(true);
const isCooldownRunning = ref(false);

const runCooldown = () => {
  if (isCooldownRunning.value || !isLocked.value) return;
  isCooldownRunning.value = true;
  
  const delay = 2000; // 2 seconds per question after previous is answered
  setTimeout(() => {
    isLocked.value = false;
    isCooldownRunning.value = false;
  }, delay);
};

onMounted(() => {
  if (props.canStartCooldown) {
    runCooldown();
  }
});

// Watch for when it's allowed to start cooldown
watch(() => props.canStartCooldown, (newVal) => {
  if (newVal) {
    runCooldown();
  }
}, { immediate: true });
</script>
