<template>
  <a-modal v-model:visible="internalVisible" :footer="null" :closable="false" centered width="500px">
    <div 
        class="success-content py-8 text-center bg-white dark:bg-antdark overflow-hidden"
        :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }"
    >
      <div class="flex justify-center mb-6">
        <div 
            class="w-24 h-24 bg-amber-500/10 flex items-center justify-center text-6xl shadow-inner"
            :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }"
        >
          <TrophyTwoTone two-tone-color="#F3CC57" />
        </div>
      </div>
      <a-typography-title :level="2" class="!text-3xl dark:!text-white !mb-2">អរគុណច្រើន! (Thank You)</a-typography-title>
      <a-typography-paragraph class="!text-slate-500 dark:!text-slate-400 !text-sm !mb-8 !px-10">មតិវាយតម្លៃរបស់អ្នកត្រូវបានរក្សាទុកដោយជោគជ័យ។ នេះគឺជាសេចក្តីសង្ខេបនៃពិន្ទុដែលអ្នកបានផ្តល់៖</a-typography-paragraph>
      
      <div class="summary-results px-6 mb-10 space-y-4">
        <div 
            v-for="t in teachers" :key="t.id" 
            class="p-4 bg-slate-50 dark:bg-white/5 border dark:border-white/10 text-left"
            :style="{ borderRadius: token.borderRadiusLG * 2 + 'px' }"
        >
          <div class="flex justify-between items-center mb-3">
            <div class="flex items-center">
              <a-avatar :src="t.avatar" size="small" class="!bg-[#2d9bd9] mr-2">{{ t.name.charAt(0) }}</a-avatar>
              <a-typography-text class="!text-slate-800 dark:!text-white !text-sm">{{ t.name }}</a-typography-text>
            </div>
            <div class="flex flex-col items-end">
              <a-typography-text class="!text-[9px] !text-slate-400 !block">Your Rating</a-typography-text>
              <a-typography-text class="!text-lg !text-[#2d9bd9] dark:!text-indigo-400">{{ getPersonalAvg(t.id) }} / {{ settings?.max_score || 5 }}</a-typography-text>
            </div>
          </div>
          <div class="pt-3 border-t dark:border-white/5 flex justify-between items-center">
            <a-typography-text class="!text-[10px] !text-slate-400 !block">Global Reviews Average</a-typography-text>
            <div class="flex items-center gap-2">
              <a-rate :value="Number(t.global_avg)" disabled size="small" style="font-size: 10px;" />
              <a-typography-text class="!text-xs !text-slate-600 dark:!text-slate-300">{{ t.global_avg }}</a-typography-text>
            </div>
          </div>
        </div>
      </div>

      <div class="px-10">
        <Btn 
            color="#2d9bd9" 
            size="large" 
            block 
            shape="round" 
            class="!h-[54px] !text-lg shadow-xl shadow-[#2d9bd9]/30" 
            :style="{ borderRadius: token.borderRadiusLG + 'px' }"
            @click="$emit('finish')" 
            text="បិទ (Close)" 
        />
      </div>
    </div>
  </a-modal>
</template>

<script setup>
import { computed } from 'vue';
import { TrophyTwoTone } from '@ant-design/icons-vue';
import { theme } from 'ant-design-vue';
import Btn from '@/Pages/components/buttons/Btn.vue';

const { useToken } = theme;
const { token } = useToken();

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






