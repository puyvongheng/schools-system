<template>
  <div class="already-submitted-view">
    <a-card class="glass-card !bg-white/90 dark:!bg-antdark/90 backdrop-blur-2xl !rounded-[2.5rem] !shadow-2xl !border-white/20 dark:!border-white/10 !p-12 text-center" :bordered="false">
      <div class="flex justify-center mb-6">
        <div class="w-24 h-24 rounded-[2rem] bg-emerald-500/10 flex items-center justify-center text-6xl shadow-inner">
          <CheckCircleTwoTone two-tone-color="#519B06" />
        </div>
      </div>
      <a-typography-title :level="2" class="!font-black !text-3xl dark:!text-white !mb-4 italic">អ្នកបានវាយតម្លៃរួចរាល់ហើយ!</a-typography-title>
      <a-typography-paragraph class="!text-slate-500 dark:!text-slate-400 !text-lg !mb-8">
        អរគុណសម្រាប់ការចូលរួម! មតិវាយតម្លៃរបស់អ្នកសម្រាប់ទម្រង់នេះត្រូវបានរក្សាទុកដោយជោគជ័យរួចហើយ។ 
        <br>
        (You have already submitted this evaluation form successfully.)
      </a-typography-paragraph>
      <Btn gradient="primary" size="large" shape="round" class="!h-[54px] !px-12 !rounded-2xl !font-black shadow-xl shadow-indigo-500/30" @click="goHome" text="ត្រឡប់ទៅទំព័រដើម" />
    </a-card>
  </div>
</template>

<script setup>
import { CheckCircleTwoTone } from '@ant-design/icons-vue';
import Btn from '@/Pages/components/buttons/Btn.vue';

const goHome = () => {
  window.location.href = '/';
};
</script>






