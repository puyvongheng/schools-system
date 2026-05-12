<script setup>
import { ref, computed } from "vue";
import { Head } from '@inertiajs/vue3'
import Master from '@/Layouts/Public/Master.vue'
import Footer from '@/Layouts/Partials/Footer.vue'
import { theme } from 'ant-design-vue'
import { 
    QuestionCircleOutlined, 
    SearchOutlined,
    CustomerServiceOutlined
} from '@ant-design/icons-vue'
import Theme from '@/Layouts/Common/Theme.vue'

const { useToken } = theme
const { token } = useToken()

const lang = ref("kh"); // default to Khmer

const dict = {
    title: {
        en: "Help Center",
        kh: "មជ្ឈមណ្ឌលជំនួយ"
    },
    subtitle: {
        en: "Find answers to common questions about NMU",
        kh: "ស្វែងរកចម្លើយចំពោះសំណួរទូទៅអំពី NMU"
    },
    faq: [
        {
            qe: "How do I register for a course?",
            qk: "តើខ្ញុំត្រូវចុះឈ្មោះចូលរៀនដោយរបៀបណា?",
            ae: "You can register through our online portal or visit the Academic Office at the campus.",
            ak: "អ្នកអាចចុះឈ្មោះតាមរយៈគេហទំព័ររបស់យើង ឬមកកាន់ការិយាល័យសិក្សានៅក្នុងបរិវេណសាលាផ្ទាល់។"
        },
        {
            qe: "What are the scholarship requirements?",
            qk: "តើលក្ខខណ្ឌក្នុងការទទួលបានអាហារូបករណ៍មានអ្វីខ្លះ?",
            ae: "Scholarships are based on academic excellence and entrance exam results.",
            ak: "អាហារូបករណ៍គឺផ្អែកលើលទ្ធផលសិក្សាល្អ និងលទ្ធផលនៃការប្រឡងចូលរៀន។"
        },
        {
            qe: "How can I contact my professors?",
            qk: "តើខ្ញុំអាចទាក់ទងសាស្ត្រាចារ្យរបស់ខ្ញុំបានដោយរបៀបណា?",
            ae: "You can find professor contact info in your student dashboard or through the faculty office.",
            ak: "អ្នកអាចស្វែងរកព័ត៌មានទំនាក់ទំនងរបស់សាស្ត្រាចារ្យនៅក្នុងផ្ទាំងគ្រប់គ្រងសិស្ស ឬតាមរយៈការិយាល័យមហាវិទ្យាល័យ។"
        },
        {
            qe: "Where is the university located?",
            qk: "តើកន្លែងសាលាស្ថិតនៅឯណា?",
            ae: "NMU is located in Serey Sophorn City, Banteay Meanchey Province.",
            ak: "NMU ស្ថិតនៅក្នុងក្រុងសិរីសោភ័ណ ខេត្តបន្ទាយមានជ័យ។"
        }
    ]
};

const activeKey = ref(['0']);

const t = computed(() => ({
    title: dict.title[lang.value],
    subtitle: dict.subtitle[lang.value],
    faq: dict.faq.map((item) => ({
        q: lang.value === "en" ? item.qe : item.qk,
        a: lang.value === "en" ? item.ae : item.ak
    }))
}));
</script>

<template>
  <Master>
    <div class="min-h-screen relative overflow-hidden bg-slate-50 dark:bg-[#0f172a]">
      <Head :title="t.title" />

      <!-- Animated Background Blobs -->
      <div class="absolute top-[-10%] left-[-10%] w-[40%] h-[40%] bg-[#2d9bd9]/10 rounded-full blur-[120px] animate-pulse"></div>
      <div class="absolute bottom-[-10%] right-[-10%] w-[40%] h-[40%] bg-[#253982]/10 rounded-full blur-[120px] animate-pulse" style="animation-delay: 2s;"></div>

      <!-- Hero Header -->
      <section class="relative z-10 pt-32 pb-20 text-center px-6">
          <div class="max-w-3xl mx-auto">
              <div class="inline-flex items-center gap-3 px-5 py-2 rounded-full border text-[11px] mb-8 transition-all bg-white/10 dark:bg-white/5 backdrop-blur-md border-white/20">
                  <CustomerServiceOutlined class="text-[#2d9bd9]" />
                  <a-typography-text class="!text-[11px] !text-slate-600 dark:!text-slate-300">{{ lang === 'en' ? 'Support Center' : 'មជ្ឈមណ្ឌលគាំទ្រ' }}</a-typography-text>
              </div>

              <a-typography-title :level="1" class="!text-4xl md:!text-6xl dark:!text-white !mb-6">
                  {{ t.title }}
              </a-typography-title>
              <a-typography-paragraph class="text-lg text-slate-500 dark:text-slate-400 leading-relaxed max-w-2xl mx-auto">
                  {{ t.subtitle }}
              </a-typography-paragraph>

              <!-- Language Switcher -->
              <div class="mt-8 flex justify-center gap-3">
                  <button 
                    @click="lang = 'kh'"
                    class="px-6 py-2 rounded-xl text-sm transition-all"
                    :class="lang === 'kh' ? 'bg-[#2d9bd9] text-white shadow-lg' : 'bg-white/50 dark:bg-white/5 text-slate-500'"
                  >ភាសាខ្មែរ</button>
                  <button 
                    @click="lang = 'en'"
                    class="px-6 py-2 rounded-xl text-sm transition-all"
                    :class="lang === 'en' ? 'bg-[#2d9bd9] text-white shadow-lg' : 'bg-white/50 dark:bg-white/5 text-slate-500'"
                  >English</button>
              </div>
          </div>
      </section>

      <!-- Main Content -->
      <div class="max-w-4xl mx-auto px-6 pb-24 relative z-10">
          <div class="bg-white/70 dark:bg-slate-900/70 backdrop-blur-xl rounded-[2.5rem] shadow-2xl border border-white/20 dark:border-slate-700/50 p-8 md:p-12">
              
              <div class="mb-10 flex items-center gap-4">
                  <div class="w-12 h-12 rounded-2xl flex items-center justify-center text-white bg-gradient-to-br from-[#2d9bd9] to-[#253982] shadow-lg">
                      <QuestionCircleOutlined class="text-xl" />
                  </div>
                  <a-typography-title :level="2" class="!text-2xl !text-slate-800 dark:!text-white !m-0">{{ lang === 'en' ? 'Common Questions' : 'សំណួរទូទៅ' }}</a-typography-title>
              </div>

              <a-collapse v-model:activeKey="activeKey" ghost expand-icon-position="right">
                <a-collapse-panel v-for="(item, index) in t.faq" :key="String(index)" class="custom-collapse-panel">
                  <template #header>
                    <a-typography-text class="!text-lg !text-slate-700 dark:!text-slate-200">{{ item.q }}</a-typography-text>
                  </template>
                  <a-typography-paragraph class="text-slate-600 dark:text-slate-400 leading-relaxed text-lg pb-4">
                    {{ item.a }}
                  </a-typography-paragraph>
                </a-collapse-panel>
              </a-collapse>

              <div class="mt-12 p-8 rounded-3xl bg-slate-50/50 dark:bg-white/5 border border-slate-100 dark:border-slate-800 text-center">
                  <a-typography-title :level="3" class="!text-xl !text-slate-800 dark:!text-white !mb-3">{{ lang === 'en' ? 'Still need help?' : 'នៅតែត្រូវការជំនួយ?' }}</a-typography-title>
                  <a-typography-paragraph class="text-slate-500 dark:text-slate-400 mb-6">{{ lang === 'en' ? 'Contact our support team for further assistance.' : 'សូមទាក់ទងមកក្រុមការងារគាំទ្ររបស់យើងសម្រាប់ព័ត៌មានបន្ថែម។' }}</a-typography-paragraph>
                  <a href="/contact">
                      <a-button type="primary" size="large" class="h-12 px-8 rounded-xl bg-[#2d9bd9] border-none">
                          {{ lang === 'en' ? 'Contact Us' : 'ទាក់ទងមកយើង' }}
                      </a-button>
                  </a>
              </div>
          </div>
      </div>

      <Footer />
    </div>
  </Master>
</template>

<style scoped>
:deep(.custom-collapse-panel) {
  @apply mb-4 border-b border-slate-100 dark:border-slate-800 last:border-none !px-0;
}

:deep(.ant-collapse-header) {
  @apply !px-0 !py-6 transition-all;
}

:deep(.ant-collapse-header:hover) {
  @apply !translate-x-2;
}

:deep(.ant-collapse-content-box) {
  @apply !px-0;
}
</style>
