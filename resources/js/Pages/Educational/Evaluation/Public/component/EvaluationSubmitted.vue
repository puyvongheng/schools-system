<template>
  <div class="already-submitted-view">
    <a-card 
        class="glass-card !bg-white/90 dark:!bg-antdark/90 backdrop-blur-2xl !shadow-2xl !border-white/20 dark:!border-white/10 !p-12 text-center" 
        :bordered="false"
        :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }"
    >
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
        <br>
        (You have already submitted this evaluation form successfully.)
      </a-typography-paragraph>
      <Btn 
        gradient="primary" 
        size="large" 
        shape="round" 
        class="!h-[54px] !px-12 shadow-xl shadow-indigo-500/30" 
        :style="{ borderRadius: token.borderRadiusLG + 'px' }"
        @click="goHome" 
        text="ត្រឡប់ទៅទំព័រដើម" 
      />
    </a-card>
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






