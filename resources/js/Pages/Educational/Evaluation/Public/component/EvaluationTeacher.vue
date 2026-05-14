<template>
  <a-card 
    class="glass-card mb-8 !bg-indigo-500/10 !border-indigo-500/20 !p-6" 
    :bordered="false"
    :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }"
  >
     <div class="flex items-center">
        <a-avatar :src="teacher.avatar" :size="72" class="teacher-avatar !bg-[#2d9bd9] !shadow-xl !shadow-[#2d9bd9]/40 mr-6 !text-2xl">{{ teacher.name.charAt(0) }}</a-avatar>
        <div>
           <div class="flex items-center gap-3 mb-1">
             <a-typography-title :level="2" class="m-0 !text-2xl !text-slate-900 dark:!text-white">{{ teacher.name }}</a-typography-title>
             <a-typography-text v-if="teacher.gender" class="!text-[9px] !bg-antdark/5 dark:!bg-white/5 !px-2 !py-0.5 !rounded-lg !border !border-slate-900/10 dark:!border-white/10 !text-slate-500 dark:!text-slate-400">
               {{ teacher.gender }}
             </a-typography-text>
           </div>
          <div v-if="teacher.subject_name" class="mb-2">
            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-black bg-indigo-500 text-white uppercase tracking-wider">
               {{ teacher.subject_name }}
            </span>
          </div>
          <a-typography-paragraph class="m-0 !text-slate-500 dark:!text-slate-400 !text-xs">សូមបោះឆ្នោត និងផ្តល់មតិកែលម្អសម្រាប់គ្រូនេះ</a-typography-paragraph>
        </div>
     </div>
  </a-card>
</template>

<script setup>
import { theme } from 'ant-design-vue';

const { useToken } = theme;
const { token } = useToken();

defineProps({
  teacher: Object
});
</script>
