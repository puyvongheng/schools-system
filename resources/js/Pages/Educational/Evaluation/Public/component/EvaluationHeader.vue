<template>
  <div class=" dark:!bg-antdark/90 backdrop-blur-2xl dark:!border-white/10 !mb-8 text-center !p-8" :bordered="false">
    <div class="school-logo mb-6 flex justify-center">
       <img src="/img/logo/logo.png" alt="School Logo" class="h-20 w-auto object-contain drop-shadow-xl" />
    </div>
    <!-- CATEGORY BADGE -->
    <div v-if="categoryName" class="mb-4">
       <a-tag color="blue" class="!px-4 !py-1 !text-xs !font-black !uppercase !tracking-widest !rounded-full !border-0 shadow-sm">{{ categoryName }}</a-tag>
    </div>

    <a-typography-title :level="1" class="portal-title !text-3xl !text-slate-900 dark:!text-white !mb-3 italic">{{ title || 'Teacher Performance Evaluation' }}</a-typography-title>
    <a-typography-paragraph class="portal-desc !text-slate-500 dark:!text-slate-400 !text-base !max-w-xl !mx-auto !mb-8 !leading-relaxed">{{ description || 'Your feedback helps us maintain educational excellence. Please evaluate each criterion honestly.' }}</a-typography-paragraph>
    
    <div class="expiry-section flex flex-col items-center gap-4" v-if="expiresAt">
      <div 
        class="countdown-wrapper bg-red-50 dark:bg-red-500/10 border border-red-100 dark:border-red-500/20 px-8 py-4 shadow-inner"
        :style="{ borderRadius: token.borderRadiusLG * 2 + 'px' }"
      >
        <a-typography-text class="!text-[10px] !text-[#F90019] !mb-1 !block">Time Remaining (ពេលវេលានៅសល់):</a-typography-text>
        <a-statistic-countdown
          v-if="expiresAt"
          :value="new Date(expiresAt).getTime()"
          format="D [Days] H [Hrs] m [Min] s [Sec]"
          value-style="color: #F90019; font-size: 20px;"
          @finish="$emit('finish')"
        />
      </div>
    </div>
    </div>
</template>

<script setup>
import { theme } from 'ant-design-vue';

const { useToken } = theme;
const { token } = useToken();

defineProps({
  title: String,
  categoryName: String,
  description: String,
  expiresAt: String
});
defineEmits(['finish']);
</script>






