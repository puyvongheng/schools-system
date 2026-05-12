<template>
  <div class="review-step">
    <a-typography-text 
        class="!inline-block !bg-slate-100 dark:!bg-white/5 !text-slate-600 dark:!text-slate-400 !text-[10px] !px-4 !py-1.5 !mb-4"
        :style="{ borderRadius: token.borderRadiusLG + 'px' }"
    >
        ពិនិត្យឡើងវិញ និងបញ្ជូន (Review & Submit)
    </a-typography-text>
    <a-card 
        class="glass-card !bg-white/90 dark:!bg-antdark/90 backdrop-blur-2xl !shadow-2xl !border-white/20 dark:!border-white/10 !p-10" 
        :bordered="false"
        :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }"
    >
        <div class="text-center py-4">
          <div class="flex justify-center mb-6">
            <div 
                class="w-20 h-20 bg-primary/10 flex items-center justify-center text-5xl"
                :style="{ borderRadius: token.borderRadiusLG * 2 + 'px' }"
            >
              <RocketTwoTone :two-tone-color="'#2d9bd9'" />
            </div>
          </div>
          <a-typography-title :level="2" class="!text-3xl dark:!text-white !mb-3">រួចរាល់ហើយ!</a-typography-title>
          <a-typography-paragraph class="!text-slate-500 dark:!text-slate-400 !text-base">សូមពិនិត្យមើលឡើងវិញនូវអ្វីដែលអ្នកបានបំពេញ រួចចុចប៊ូតុងខាងក្រោមដើម្បីបញ្ជូន។</a-typography-paragraph>
          
          <div 
            class="mt-10 text-left border dark:border-white/10 overflow-hidden shadow-inner"
            :style="{ borderRadius: token.borderRadiusLG * 2 + 'px' }"
          >
             <div v-for="t in teachers" :key="t.id" class="p-5 border-b last:border-0 dark:border-white/5 flex justify-between items-center bg-slate-50/50 dark:bg-white/5">
                <div class="flex items-center">
                   <a-avatar :src="t.avatar" size="small" class="!bg-[#2d9bd9] mr-3">{{ t.name.charAt(0) }}</a-avatar>
                   <a-typography-text class="!text-slate-700 dark:!text-slate-200">{{ t.name }}</a-typography-text>
                </div>
                <a-tag color="green" v-if="isTeacherComplete(t.id)" class="!px-3 !text-[10px]" :style="{ borderRadius: token.borderRadius + 'px' }">បំពេញរួចរាល់</a-tag>
                <a-tag color="error" v-else class="!px-3 !text-[10px]" :style="{ borderRadius: token.borderRadius + 'px' }">មិនទាន់គ្រប់គ្រាន់</a-tag>
             </div>
          </div>
       </div>
    </a-card>
  </div>
</template>

<script setup>
import { RocketTwoTone } from '@ant-design/icons-vue';
import { theme } from 'ant-design-vue';

const { useToken } = theme;
const { token } = useToken();

defineProps({
  teachers: Array,
  isTeacherComplete: Function
});
</script>






