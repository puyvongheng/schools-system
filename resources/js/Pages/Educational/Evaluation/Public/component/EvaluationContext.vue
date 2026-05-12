<template>
    <a-typography-text 
        class="!inline-block !bg-slate-100 dark:!bg-white/5 !text-slate-600 dark:!text-slate-400 !text-[10px] !mb-4 !px-4 !py-1"
        :style="{ borderRadius: token.borderRadiusLG + 'px' }"
    >
        ព័ត៌មានទូទៅ (General Information)
    </a-typography-text>
    <a-card :bordered="false" :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }">

      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div class="info-item" v-for="item in displayItems" :key="item.label">
          <a-typography-text class="!text-[10px] !text-slate-400 !mb-1 !block">{{ item.label }}         </a-typography-text>
          <a-typography-text 
            class="!px-4 !py-3 !bg-slate-100 dark:!bg-white/5 !text-xs !text-slate-700 dark:!text-slate-300 !border !border-slate-200 dark:!border-white/5 !shadow-inner !block"
            :style="{ borderRadius: token.borderRadiusLG + 'px' }"
          >
            {{ item.value || '-' }}
          </a-typography-text>
        </div>
      </div>


      

      <!-- Privacy Assurance -->
      <div 
        class="privacy-assurance-section mt-6 p-6 border-2 border-dashed border-[#2d9bd9]/30 bg-[#2d9bd9]/5 dark:bg-[#2d9bd9]/10 transition-all"
        :style="{ borderRadius: token.borderRadiusLG * 2 + 'px' }"
      >
        <div class="flex items-start gap-4">
          <div 
            class="w-12 h-12 shrink-0 bg-white/80 dark:bg-antdark/80 flex items-center justify-center text-3xl shadow-xl border border-white/40 dark:border-white/10"
            :style="{ borderRadius: token.borderRadiusLG + 'px' }"
          >
            <SafetyCertificateTwoTone two-tone-color="#2d9bd9" />
          </div>
          <div>
            <a-typography-title :level="4" class="m-0 !text-slate-900 dark:!text-white !text-base">ការរក្សាការសម្ងាត់ខ្ពស់ (Strict Anonymity)</a-typography-title>
            <a-typography-paragraph class="m-0 !text-xs !text-slate-600 dark:!text-slate-400 !mt-2 !leading-relaxed">
              រាល់ការវាយតម្លៃរបស់អ្នកគឺ <a-typography-text class="!text-[#2d9bd9] dark:!text-[#253982]">អនាមិក ១០០%</a-typography-text>។ 
              ប្រព័ន្ធរបស់យើងប្រើបច្ចេកវិទ្យា <a-typography-text class="!underline">One-Way Hashing</a-typography-text> ដើម្បីការពារអត្តសញ្ញាណរបស់អ្នក។ 
              ទោះបីជាអ្នកគ្រប់គ្រង (Admin) ក៏មិនអាចដឹងថាអ្នកជានរណាដែរ។
            </a-typography-paragraph>
            <div class="mt-3 flex items-center gap-2">
               <div class="w-2 h-2 rounded-full bg-[#519B06] animate-ping"></div>
               <a-typography-text class="!text-[10px] !text-[#519B06]">ទិន្នន័យត្រូវបានបំប្លែងជាកូដ (Data Encrypted)</a-typography-text>
            </div>
          </div>
        </div>
      </div>
    </a-card>
</template>

<script setup>
import { computed } from 'vue';
import { SafetyCertificateTwoTone } from '@ant-design/icons-vue';
import { theme } from 'ant-design-vue';

const { useToken } = theme;
const { token } = useToken();

const props = defineProps({
  data: Object
});

const displayItems = computed(() => [
  { label: 'ឆ្នាំសិក្សា (Academic Year)', value: props.data.academic_year?.name },
  { label: 'ឆមាស (Semester)', value: props.data.semester?.name ? `ឆមាសទី ${props.data.semester.name}` : null },
  { label: 'ជំនាញ និងកម្រិតសិក្សា (Major & Level)', value: props.data.major_degree_level ? `${props.data.major_degree_level.major?.name} (${props.data.major_degree_level.degree_level?.name})` : null },
  { label: 'វេនសិក្សា (Study Shift)', value: props.data.study_shift?.name },
  { label: 'ឆ្នាំទី (Year Level)', value: props.data.year_level ? `ឆ្នាំទី ${props.data.year_level}` : null },
]);
</script>






