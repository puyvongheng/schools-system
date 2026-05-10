<template>
  <a-card 
    :id="id"
    class="glass-card criteria-card !bg-white/90 dark:!bg-antdark/90 backdrop-blur-2xl !rounded-[2rem] !shadow-2xl !border-white/20 dark:!border-white/10 !p-2 transition-all hover:-translate-y-1" 
    :bordered="false" 
    :class="{ 
      '!border-[#519B06]/50 !bg-[#519B06]/5 dark:!bg-[#519B06]/10': score,
      '!border-[#F90019] !bg-[#F90019]/5 dark:!bg-[#F90019]/10': showError && !score
    }">
    <div class="criteria-header flex items-center justify-between mb-4">
      <div class="flex items-center">
        <span class="criteria-index bg-antdark dark:bg-white/10 text-white dark:text-slate-400 text-[10px] font-black px-2.5 py-1 rounded-lg mr-3">Q{{ index + 1 }}</span>
        <span class="criteria-code text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ criteria.code }}</span>
      </div>
      
      <div v-if="showError && !score" class="error-indicator flex items-center gap-1.5 text-[10px] font-black text-[#F90019] uppercase tracking-widest animate-pulse">
        <ExclamationCircleOutlined />
        Required
      </div>
    </div>
    <h3 class="criteria-question text-lg font-black text-slate-800 dark:text-slate-200 mb-6 leading-relaxed italic">{{ criteria.question }}</h3>
    
    <div class="rating-grid grid grid-cols-5 gap-3">
      <div v-for="n in (settings?.max_score || 5)" :key="n" 
           class="rating-option cursor-pointer group"
           @click="$emit('update:score', n)">
        <div :class="[
          'h-12 flex items-center justify-center rounded-2xl border-2 transition-all duration-300 text-lg font-black',
          score === n 
            ? 'bg-[#2d9bd9] border-[#2d9bd9] text-white shadow-lg shadow-[#2d9bd9]/40 selected-pop scale-110' 
            : 'bg-white dark:bg-white/5 border-slate-200 dark:border-white/10 text-slate-400 dark:text-slate-500 hover:border-[#2d9bd9] hover:text-[#2d9bd9]'
        ]">
          {{ n }}
        </div>
        <div class="text-[8px] font-black text-center mt-2 uppercase tracking-tighter opacity-0 group-hover:opacity-100 transition-opacity duration-300 text-slate-400">
           {{ settings?.score_labels?.[n] || n }}
        </div>
      </div>
    </div>
  </a-card>
</template>

<script setup>
import { ExclamationCircleOutlined } from '@ant-design/icons-vue';

defineProps({
  id: String,
  criteria: Object,
  index: Number,
  score: Number,
  showError: Boolean,
  settings: Object
});
defineEmits(['update:score']);
</script>






