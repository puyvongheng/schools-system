<template>
  <div class="context-info-section">
    <div class="section-badge inline-block bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-400 font-black text-[10px] px-4 py-1.5 rounded-full uppercase tracking-[0.2em] mb-4">ព័ត៌មានទូទៅ (General Information)</div>
    <a-card class="glass-card context-card !bg-white/90 dark:!bg-antdark/90 backdrop-blur-2xl !rounded-[2rem] !shadow-2xl !border-white/20 dark:!border-white/10 !p-6" :bordered="false">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div class="info-item" v-for="item in displayItems" :key="item.label">
          <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">{{ item.label }}</div>
          <div class="px-4 py-3 bg-slate-100 dark:bg-white/5 rounded-2xl text-xs font-bold text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-white/5 shadow-inner">
            {{ item.value || '-' }}
          </div>
        </div>
      </div>

      <!-- Privacy Assurance -->
      <div class="privacy-assurance-section mt-6 p-6 rounded-3xl border-2 border-dashed border-[#2d9bd9]/30 bg-[#2d9bd9]/5 dark:bg-[#2d9bd9]/10 transition-all">
        <div class="flex items-start gap-4">
          <div class="w-12 h-12 shrink-0 bg-white/80 dark:bg-antdark/80 rounded-2xl flex items-center justify-center text-3xl shadow-xl border border-white/40 dark:border-white/10">
            <SafetyCertificateTwoTone two-tone-color="#2d9bd9" />
          </div>
          <div>
            <a-typography-title :level="4" class="m-0 !font-black !text-slate-900 dark:!text-white !text-base italic uppercase tracking-tight">ការរក្សាការសម្ងាត់ខ្ពស់ (Strict Anonymity)</a-typography-title>
            <a-typography-paragraph class="m-0 !text-xs !text-slate-600 dark:!text-slate-400 !mt-2 !leading-relaxed">
              រាល់ការវាយតម្លៃរបស់អ្នកគឺ <span class="text-[#2d9bd9] dark:text-[#253982] font-black">អនាមិក ១០០%</span>។ 
              ប្រព័ន្ធរបស់យើងប្រើបច្ចេកវិទ្យា <span class="font-bold underline">One-Way Hashing</span> ដើម្បីការពារអត្តសញ្ញាណរបស់អ្នក។ 
              ទោះបីជាអ្នកគ្រប់គ្រង (Admin) ក៏មិនអាចដឹងថាអ្នកជានរណាដែរ។
            </a-typography-paragraph>
            <div class="mt-3 flex items-center gap-2">
               <div class="w-2 h-2 rounded-full bg-[#519B06] animate-ping"></div>
               <span class="text-[10px] font-black text-[#519B06] uppercase tracking-widest">ទិន្នន័យត្រូវបានបំប្លែងជាកូដ (Data Encrypted)</span>
            </div>
          </div>
        </div>
      </div>
    </a-card>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { SafetyCertificateTwoTone } from '@ant-design/icons-vue';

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






