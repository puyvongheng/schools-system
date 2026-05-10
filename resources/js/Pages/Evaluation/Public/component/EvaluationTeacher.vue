<template>
  <a-card class="glass-card mb-8 !bg-indigo-500/10 !border-indigo-500/20 !rounded-[2rem] !p-6" :bordered="false">
     <div class="flex items-center">
        <a-avatar :src="teacher.avatar" :size="72" class="teacher-avatar !bg-[#2d9bd9] !shadow-xl !shadow-[#2d9bd9]/40 mr-6 font-black !text-2xl">{{ teacher.name.charAt(0) }}</a-avatar>
        <div>
           <div class="flex items-center gap-3 mb-1">
             <a-typography-title :level="2" class="m-0 !font-black !text-2xl !text-slate-900 dark:!text-white italic tracking-tight">{{ teacher.name }}</a-typography-title>
             <span v-if="teacher.gender" class="text-[9px] bg-antdark/5 dark:bg-white/5 px-2 py-0.5 rounded-lg border border-slate-900/10 dark:border-white/10 font-black uppercase text-slate-500 dark:text-slate-400">
               {{ teacher.gender }}
             </span>
           </div>
          <a-typography-paragraph class="m-0 !text-slate-500 dark:!text-slate-400 !text-xs !font-bold">សូមបោះឆ្នោត និងផ្តល់មតិកែលម្អសម្រាប់គ្រូនេះ</a-typography-paragraph>
        </div>
     </div>
  </a-card>
</template>

<script setup>
defineProps({
  teacher: Object
});
</script>






