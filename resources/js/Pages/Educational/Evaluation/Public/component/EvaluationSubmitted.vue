<template>
<div class="already-submitted-view flex flex-col items-center justify-center min-h-[70vh] p-6 text-center">
      <div class="flex justify-center mb-6">
        <div 
            class="w-24 h-24 bg-emerald-500/10 flex items-center justify-center text-6xl shadow-inner"
            :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }"
        >
          <CheckCircleTwoTone two-tone-color="#519B06" />
        </div>
      </div>
      <a-typography-title :level="2" class="!text-3xl dark:!text-white !mb-4">អ្នកបានវាយតម្លៃរួចរាល់ហើយ!</a-typography-title>
      <a-typography-paragraph class="!text-slate-500 dark:!text-slate-400 !text-lg !mb-8">
        អរគុណសម្រាប់ការចូលរួម! មតិវាយតម្លៃរបស់អ្នកសម្រាប់ទម្រង់នេះត្រូវបានរក្សាទុកដោយជោគជ័យរួចហើយ។ 
      </a-typography-paragraph>
      <Btn 
        size="large" 
        @click="goHome" 
        text="ត្រឡប់ទៅទំព័រដើម" 
      />
  </div>
</template>

<script setup>
import { CheckCircleTwoTone } from '@ant-design/icons-vue';
import { theme } from 'ant-design-vue';
import Btn from '@/Pages/components/buttons/Btn.vue';

const { useToken } = theme;
const { token } = useToken();

const goHome = () => {
  window.location.href = '/';
};
</script>






