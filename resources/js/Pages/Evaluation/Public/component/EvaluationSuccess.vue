<template>
  <a-modal v-model:visible="internalVisible" :footer="null" :closable="false" centered width="500px">
    <div class="success-content py-8 text-center bg-white dark:bg-antdark rounded-[2.5rem] overflow-hidden">
      <div class="flex justify-center mb-6">
        <div class="w-24 h-24 rounded-[2rem] bg-amber-500/10 flex items-center justify-center text-6xl shadow-inner">
          <TrophyTwoTone two-tone-color="#F3CC57" />
        </div>
      </div>
      <a-typography-title :level="2" class="!font-black !text-3xl dark:!text-white !mb-2 italic">អរគុណច្រើន! (Thank You)</a-typography-title>
      <a-typography-paragraph class="!text-slate-500 dark:!text-slate-400 !text-sm !mb-8 !px-10">មតិវាយតម្លៃរបស់អ្នកត្រូវបានរក្សាទុកដោយជោគជ័យ។ នេះគឺជាសេចក្តីសង្ខេបនៃពិន្ទុដែលអ្នកបានផ្តល់៖</a-typography-paragraph>
      
      <div class="summary-results px-6 mb-10 space-y-4">
        <div v-for="t in teachers" :key="t.id" class="p-4 bg-slate-50 dark:bg-white/5 border dark:border-white/10 rounded-3xl text-left">
          <div class="flex justify-between items-center mb-3">
            <div class="flex items-center">
              <a-avatar :src="t.avatar" size="small" class="!bg-[#2d9bd9] mr-2 font-bold">{{ t.name.charAt(0) }}</a-avatar>
              <span class="font-black text-slate-800 dark:text-white text-sm">{{ t.name }}</span>
            </div>
            <div class="flex flex-col items-end">
              <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Your Rating</span>
              <span class="text-lg font-black text-[#2d9bd9] dark:text-indigo-400">{{ getPersonalAvg(t.id) }} / {{ settings?.max_score || 5 }}</span>
            </div>
          </div>
          <div class="pt-3 border-t dark:border-white/5 flex justify-between items-center">
            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Global Reviews Average</span>
            <div class="flex items-center gap-2">
              <a-rate :value="Number(t.global_avg)" disabled size="small" style="font-size: 10px;" />
              <span class="text-xs font-black text-slate-600 dark:text-slate-300 italic">{{ t.global_avg }}</span>
            </div>
          </div>
        </div>
      </div>

      <div class="px-10">
        <Btn color="#2d9bd9" size="large" block shape="round" class="!h-[54px] !rounded-2xl !font-black !text-lg shadow-xl shadow-[#2d9bd9]/30" @click="$emit('finish')" text="បិទ (Close)" />
      </div>
    </div>
  </a-modal>
</template>

<script setup>
import { computed } from 'vue';
import { TrophyTwoTone } from '@ant-design/icons-vue';
import Btn from '@/Pages/components/buttons/Btn.vue';

const props = defineProps({
  visible: Boolean,
  teachers: Array,
  settings: Object,
  getPersonalAvg: Function
});

const emit = defineEmits(['update:visible', 'finish']);

const internalVisible = computed({
  get: () => props.visible,
  set: (val) => emit('update:visible', val)
});
</script>






