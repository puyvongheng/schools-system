<template>
  <Head>
    <title>{{ d.title }}</title>
    <meta name="description" :content="`${d.title} | ឆ្នាំសិក្សា៖ ${d.academic_year?.name} ឆមាស៖ ${d.semester?.name}`" />
    
    <!-- Open Graph / Facebook / Telegram -->
    <meta property="og:type" content="website" />
    <meta property="og:title" :content="d.title" />
    <meta property="og:description" :content="`ឆ្នាំសិក្សា៖ ${d.academic_year?.name} | ឆមាស៖ ${d.semester?.name} | វាយតម្លៃ៖ ${d.category?.name}`" />
    <meta property="og:image" content="/img/school-logo.png" />
    <meta property="og:site_name" content="Educational Evaluation System" />

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" :content="d.title" />
    <meta name="twitter:description" :content="`ឆ្នាំសិក្សា៖ ${d.academic_year?.name} | ឆមាស៖ ${d.semester?.name}`" />
  </Head>
      
      <a-card >
      <div class="form-wrapper">
        <!-- Already Submitted View -->
        <EvaluationSubmitted v-if="d.hasAlreadySubmitted" />

        <!-- Main Header Card -->
        <EvaluationHeader 
          v-if="!d.hasAlreadySubmitted && currentStep === 0"
          :title="d.title"
          :categoryName="d.category?.name"
          :description="d.description"
          :expiresAt="d.expires_at"
          @finish="onFinish"
        />

        <a-form @submit.prevent="submit" layout="vertical" v-if="!d.hasAlreadySubmitted">
          
          <!-- STEP 0: Context Information -->
          <EvaluationContext 
            v-if="currentStep === 0"
            :data="d"
          />

          <!-- EVALUATION STEPS (Teachers) -->
          <div v-if="isEvaluating" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            <!-- LEFT SIDEBAR: Info & Progress -->
            <div class="lg:col-span-4 lg:sticky lg:top-4 space-y-6">
              
              <!-- Teacher Card -->
              <EvaluationTeacher :teacher="currentTeacher" />

              <!-- Progress Card -->
              <a-card 
                class="glass-card !bg-white/80 dark:!bg-antdark/80 backdrop-blur-xl !shadow-xl !border-white/20 dark:!border-white/10 !p-6" 
                :bordered="false"
                :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }"
              >
                <div class="progress-info flex justify-between items-center mb-4">
                  <div class="flex items-center gap-3">
                    <div class="w-2.5 h-2.5 rounded-full bg-[#030367] animate-pulse"></div>
                    <a-typography-text class="!text-slate-800 dark:!text-white !text-sm !italic">គ្រូបង្រៀន៖ {{ currentTeacher?.name }}</a-typography-text>
                  </div>
                </div>
                
                <div class="flex items-center justify-between mb-2">
                   <a-typography-text class="!text-[11px] !text-slate-400">Progress</a-typography-text>
                   <a-typography-text 
                     class="!text-[11px] !text-[#030367] !bg-[#030367]/10 !px-3 !py-1"
                     :style="{ borderRadius: token.borderRadiusLG + 'px' }"
                   >
                     {{ currentTeacherAnsweredCount }}/{{ d.criteria?.length || 0 }} Answered
                   </a-typography-text>
                </div>

                <div class="relative h-2.5 w-full bg-slate-100 dark:bg-white/5 rounded-full overflow-hidden">
                    <div class="absolute top-0 left-0 h-full bg-[#030367] transition-all duration-500 rounded-full shadow-[0_0_10px_rgba(3,3,103,0.3)]" 
                         :style="{ width: `${(currentTeacherAnsweredCount / (d.criteria?.length || 1)) * 100}%` }"></div>
                </div>
              </a-card>

              <!-- Academic Context Card -->
              <a-card 
                class="glass-card !bg-white/80 dark:!bg-antdark/80 backdrop-blur-xl !shadow-xl !border-white/20 dark:!border-white/10 !p-6" 
                :bordered="false"
                :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }"
              >
                <a-typography-text 
                    class="!inline-block !bg-slate-100 dark:!bg-white/5 !text-slate-600 dark:!text-slate-400 !text-[9px] !px-3 !py-1 !mb-4"
                    :style="{ borderRadius: token.borderRadiusLG + 'px' }"
                >
                    ការវាយតម្លៃ៖ {{ d.title }}
                </a-typography-text>
                
                <div class="space-y-4">
                  <div v-for="item in [
                    { label: 'មុខវិជ្ជា (Subject)', value: d.subject?.name },
                    { label: 'ឆ្នាំសិក្សា (Academic Year)', value: d.academic_year?.name },
                    { label: 'ឆមាស (Semester)', value: d.semester?.name ? `ឆមាសទី ${d.semester.name}` : null },
                    { label: 'ជំនាញ និងកម្រិតសិក្សា (Major & Level)', value: d.major_degree_level ? `${d.major_degree_level.major?.name} (${d.major_degree_level.degree_level?.name})` : null },
                    { label: 'វេនសិក្សា (Study Shift)', value: d.study_shift?.name },
                    { label: 'ឆ្នាំទី (Year Level)', value: d.year_level ? `ឆ្នាំទី ${d.year_level}` : null },
                  ].filter(i => i.value)" :key="item.label" class="info-row">
                    <a-typography-text class="!text-[9px] !text-slate-400 !mb-1 !block">{{ item.label }}</a-typography-text>
                    <a-typography-text class="!text-xs !text-slate-700 dark:!text-slate-300 !block">{{ item.value }}</a-typography-text>
                  </div>
                </div>
              </a-card>

              <!-- Privacy/Anonymity Card       in computeer  -->
              <a-card 
                class="glass-card !bg-[#519B06]/5 dark:!bg-[#519B06]/10 !border-[#519B06]/20 !p-6" 
                :bordered="false"
                :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }"
              >
                <div class="flex items-start gap-3">
                  <div 
                    class="w-10 h-10 shrink-0 bg-[#519B06]/10 flex items-center justify-center text-2xl shadow-inner"
                    :style="{ borderRadius: token.borderRadiusLG + 'px' }"
                  >
                    <SafetyCertificateTwoTone two-tone-color="#519B06" />
                  </div>
                  <div>
                    <a-typography-text class="!m-0 !text-xs !text-slate-900 dark:!text-white !italic">ការរក្សាការសម្ងាត់ខ្ពស់ (Strict Anonymity)</a-typography-text>
                    <a-typography-paragraph class="!m-0 !mt-2 !text-[10px] !leading-relaxed !text-slate-600 dark:!text-slate-400">
                      រាល់ការវាយតម្លៃរបស់អ្នកគឺ <a-typography-text class="!text-[#519B06]">អនាមិក ១០០%</a-typography-text>។ 
                      ទិន្នន័យត្រូវបានបំប្លែងជាកូដ (Data Encrypted)។
                    </a-typography-paragraph>
                  </div>
                </div>
              </a-card>

              
            </div>

            <!-- RIGHT COLUMN: Questions -->
            <div class="lg:col-span-8">
              <div class="criteria-list space-y-6">
                <EvaluationCriteria 
                  v-for="(c, index) in d.criteria" 
                  :key="c.id"
                  :id="'criteria-' + c.id"
                  :criteria="c"
                  :index="index"
                  :score="getScore(currentTeacher.id, c.id)"
                  :canStartCooldown="index === 0 || !!getScore(currentTeacher.id, d.criteria[index-1].id)"
                  :showError="showValidationErrors"
                  :settings="d.settings"
                  @update:score="(val) => setScore(currentTeacher.id, c.id, val)"
                />
              </div>

              <EvaluationFeedback 
                v-model:goodPoints="teacherEvaluations[currentTeacher.id].good_points"
                v-model:improvements="teacherEvaluations[currentTeacher.id].improvements"
              />
            </div>
          </div>

          <!-- FINAL STEP: Summary/Submit -->
          <EvaluationReview 
            v-if="currentStep === (d.teachers?.length || 0) + 1"
            :teachers="d.teachers"
            :isTeacherComplete="isTeacherComplete"
          />

          <!-- Navigation Footer -->
          <div class="footer-actions flex gap-4 mt-12">
            <Btn v-if="currentStep > 0" 
              size="large" 
              shape="round"
              @click="prevStep" 
              class="flex-1 !h-[54px]"
              :style="{ borderRadius: token.borderRadiusLG + 'px' }"
              text="ត្រឡប់ក្រោយ (Back)"
            />

            <Btn 
              v-if="currentStep < (d.teachers?.length || 0) + 1"
              gradient="primary"
              size="large" 
              shape="round"
              @click="nextStep"
              :disabled="cooldown > 0"
              class="flex-1 !h-[54px]"
              :style="{ borderRadius: token.borderRadiusLG + 'px' }"
              :text="cooldown > 0 ? `សូមរង់ចាំ... (${cooldown}s)` : (currentStep === 0 ? 'ចាប់ផ្តើមវាយតម្លៃ' : 'បន្តទៅមុខទៀត')"
              :iconName="cooldown > 0 ? null : ArrowRightOutlined"
            />

            <Btn 
              v-else
              size="large" 
              shape="round"
              @click="submit"
              :loading="isSubmitting"
              color="#519B06"
              class="flex-1 !h-[54px] !text-white shadow-lg shadow-green-200"
              :style="{ borderRadius: token.borderRadiusLG + 'px' }"
              text="បញ្ជូនមតិវាយតម្លៃ (Submit)"
              :iconName="SendOutlined"
            />
          </div>
        </a-form>
      </div>

    <!-- Success Modal -->
    <EvaluationSuccess 
      v-model:visible="showSuccess"
      :teachers="d.teachers"
      :settings="d.settings"
      :getPersonalAvg="getPersonalAvg"
      @finish="finishSession"
    />
    </a-card>
</template>

<script setup>
import { ref, computed, reactive, onMounted } from 'vue';
import { useForm, router, Head } from '@inertiajs/vue3';
import { message, theme } from 'ant-design-vue';
import { ArrowRightOutlined, SendOutlined, SafetyCertificateTwoTone } from '@ant-design/icons-vue';
import Btn from '@/Pages/components/buttons/Btn.vue';

// Sub-components
import EvaluationSubmitted from './component/EvaluationSubmitted.vue';
import EvaluationHeader from './component/EvaluationHeader.vue';
import EvaluationContext from './component/EvaluationContext.vue';
import EvaluationTeacher from './component/EvaluationTeacher.vue';
import EvaluationCriteria from './component/EvaluationCriteria.vue';
import EvaluationFeedback from './component/EvaluationFeedback.vue';
import EvaluationReview from './component/EvaluationReview.vue';
import EvaluationSuccess from './component/EvaluationSuccess.vue';

const { useToken } = theme;
const { token } = useToken();

const props = defineProps({
  data: Object
});

const d = computed(() => props.data || {});
const currentStep = ref(0);
const showSuccess = ref(false);
const isSubmitting = ref(false);
const showValidationErrors = ref(false);
const cooldown = ref(0);
let cooldownInterval = null;

const isEvaluating = computed(() => currentStep.value > 0 && currentStep.value <= (d.value.teachers?.length || 0));
const currentTeacher = computed(() => d.value.teachers?.[currentStep.value - 1] || null);

const teacherEvaluations = reactive({});

onMounted(() => {
  if (d.value.teachers) {
    d.value.teachers.forEach(t => {
      teacherEvaluations[t.id] = {
        scores: [],
        good_points: '',
        improvements: ''
      };
    });
  }
  startCooldown(3); // Initial cooldown for welcome page
});

const startCooldown = (seconds) => {
  cooldown.value = seconds;
  if (cooldownInterval) clearInterval(cooldownInterval);
  cooldownInterval = setInterval(() => {
    cooldown.value--;
    if (cooldown.value <= 0) {
      clearInterval(cooldownInterval);
    }
  }, 1000);
};

const currentTeacherAnsweredCount = computed(() => {
  if (!currentTeacher.value) return 0;
  return teacherEvaluations[currentTeacher.value.id]?.scores.length || 0;
});

const getScore = (teacherId, criteriaId) => {
  const item = teacherEvaluations[teacherId]?.scores.find(s => s.criteria_id === criteriaId);
  return item ? item.score : null;
};

const setScore = (teacherId, criteriaId, score) => {
  const t = teacherEvaluations[teacherId];
  const idx = t.scores.findIndex(s => s.criteria_id === criteriaId);
  if (idx > -1) {
    t.scores[idx].score = score;
  } else {
    t.scores.push({ criteria_id: criteriaId, score: score });
  }
};

const isTeacherComplete = (teacherId) => {
  return (teacherEvaluations[teacherId]?.scores.length || 0) === (d.value.criteria?.length || 0);
};

const getPersonalAvg = (teacherId) => {
  const scores = teacherEvaluations[teacherId]?.scores.map(s => s.score) || [];
  if (scores.length === 0) return 0;
  return (scores.reduce((a, b) => a + b, 0) / scores.length).toFixed(1);
};

const nextStep = () => {
  if (isEvaluating.value) {
    if (!isTeacherComplete(currentTeacher.value.id)) {
      showValidationErrors.value = true;
      message.warning('សូមបំពេញការវាយតម្លៃឱ្យបានគ្រប់សំណួរសម្រាប់គ្រូនេះ។');
      
      // Auto-scroll to the first unanswered criteria
      const firstUnanswered = d.value.criteria.find(c => !getScore(currentTeacher.value.id, c.id));
      if (firstUnanswered) {
        const el = document.getElementById(`criteria-${firstUnanswered.id}`);
        if (el) {
          el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      }
      return;
    }
    showValidationErrors.value = false;
  }
  currentStep.value++;
  window.scrollTo({ top: 0, behavior: 'smooth' });
  
  // Start cooldown for new step
  if (currentStep.value <= (d.value.teachers?.length || 0)) {
     startCooldown(5); // 5 seconds for evaluation steps
  } else {
     startCooldown(2); // 2 seconds for summary step
  }
};

const prevStep = () => {
  if (currentStep.value > 0) currentStep.value--;
};

const submit = async () => {
  isSubmitting.value = true;
  try {
    for (const t of d.value.teachers) {
      const payload = {
        form_id: d.value.id,
        teacher_id: t.id,
        ...teacherEvaluations[t.id]
      };
      await new Promise((resolve, reject) => {
        router.post(route('evaluation.store'), payload, {
          preserveScroll: true,
          onSuccess: () => resolve(),
          onError: (err) => reject(err)
        });
      });
    }
    showSuccess.value = true;
  } catch (err) {
    message.error('មានបញ្ហាក្នុងការបញ្ជូនមតិវាយតម្លៃ។');
  } finally {
    isSubmitting.value = false;
  }
};

const onFinish = () => {
  message.error('ការវាយតម្លៃត្រូវបានបញ្ចប់។');
  setTimeout(() => window.location.reload(), 2000);
};

const finishSession = () => {
  window.location.reload();
};
</script>
<style scoped>
.evaluation-portal {
  --primary-color: #2d9bd9;
  --accent-color: #253982;
  --yellow-color: #F3CC57;
  --green-color: #519B06;
  --red-color: #F90019;
}

.vibrant-bg {
  background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
}

:deep(.custom-steps .ant-steps-item-process .ant-steps-item-icon) {
  background-color: var(--primary-color);
  border-color: var(--primary-color);
  color: white;
}

:deep(.custom-steps .ant-steps-item-finish .ant-steps-item-icon) {
  border-color: var(--primary-color);
  color: var(--primary-color);
}

:deep(.custom-steps .ant-steps-item-finish > .ant-steps-item-container > .ant-steps-item-content > .ant-steps-item-title::after) {
  background-color: var(--primary-color);
}
</style>






