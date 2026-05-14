<template>
 
        
        <PageHeader 
          :title="t('evaluation.report_title') || 'ប្រអប់មតិយោបល់ និងការរាយការណ៍'"
          subTitle="Suggestion Box & Issue Reporting"
        >
          <template #breadcrumb>
            <a-breadcrumb>
              <a-breadcrumb-item><Link href="/">Dashboard</Link></a-breadcrumb-item>
              <a-breadcrumb-item>Evaluation Report</a-breadcrumb-item>
            </a-breadcrumb>
          </template>
          <template #extra>
             <a-button 
               v-if="$page.props.auth.user"
               type="link" 
               @click="$inertia.visit('/')" 
               class="transition-all"
               :style="{ color: token.colorTextDescription }"
             >
               <template #icon><ArrowLeftOutlined /></template>
               ត្រឡប់ក្រោយ
             </a-button>
          </template>
        </PageHeader>

        <div class="mb-12">
          <a-typography-text type="secondary" class="block">
            សូមបញ្ចេញមតិ ឬរាយការណ៍អំពីបញ្ហាផ្សេងៗដែលអ្នកបានជួបប្រទះ ដើម្បីឱ្យពួកយើងអាចកែលម្អកាន់តែប្រសើរឡើង។
          </a-typography-text>
        </div>

        <a-row :gutter="[48, 48]" justify="center">
          <!-- Left Column: Form -->
          <a-col :xs="24" :lg="12">
            <a-card class="glass-card main-card" :bordered="false" :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }">
              <template #title>
                <a-space>
                  <EditOutlined :style="{ color: token.colorPrimary }" />
                  <span>ផ្ញើមតិយោបល់ថ្មី (Submit New Report)</span>
                </a-space>
              </template>
              <a-form layout="vertical" @submit.prevent="submit">
                
                <a-form-item label="ប្រធានបទ (Subject/Title)" required :validate-status="form.errors.title ? 'error' : ''" :help="form.errors.title">
                  <a-input v-model:value="form.title" placeholder="ឧទាហរណ៍៖ ម៉ាស៊ីនត្រជាក់បន្ទប់ A ខូច" />
                </a-form-item>

                <a-row :gutter="[24, 0]">
                  <a-col :xs="24" :md="12">
                    <a-form-item label="ប្រភេទ (Category)" required>
                      <a-select v-model:value="form.category" class="w-full">
                        <a-select-option value="facility">សម្ភារៈបរិក្ខារ (Facility)</a-select-option>
                        <a-select-option value="academic">ការសិក្សា (Academic)</a-select-option>
                        <a-select-option value="teacher">គ្រូបង្រៀន (Teacher)</a-select-option>
                        <a-select-option value="general">ទូទៅ (General)</a-select-option>
                      </a-select>
                    </a-form-item>
                  </a-col>

                  <a-col :xs="24" :md="12">
                    <a-form-item label="កម្រិតអាទិភាព (Priority)" required>
                      <a-select v-model:value="form.priority" class="w-full">
                        <a-select-option value="low">ទាប (Low)</a-select-option>
                        <a-select-option value="medium">មធ្យម (Medium)</a-select-option>
                        <a-select-option value="high">ខ្ពស់ (High)</a-select-option>
                      </a-select>
                    </a-form-item>
                  </a-col>
                </a-row>

                <a-form-item label="រៀបរាប់លម្អិត (Detailed Description)" required :validate-status="form.errors.description ? 'error' : ''" :help="form.errors.description">
                  <a-textarea 
                    v-model:value="form.description" 
                    placeholder="សូមរៀបរាប់អំពីបញ្ហា ឬមតិយោបល់របស់អ្នក..." 
                    :rows="6" 
                  />
                </a-form-item>

                <!-- Encryption Toggle -->
                <div class="mb-6 p-4 flex justify-between items-center" 
                  :style="{ background: token.colorFillAlter, borderRadius: token.borderRadiusLG + 'px', border: `1px solid ${token.colorBorderSecondary}` }">
                  <div>
                    <a-typography-text strong class="!block">បំប្លែងជាកូដសម្ងាត់ (Encrypted Report)</a-typography-text>
                    <a-typography-text type="secondary" class="!text-[10px] !leading-tight !block">របាយការណ៍របស់អ្នកនឹងត្រូវបានការពារដោយកូដសម្ងាត់។</a-typography-text>
                  </div>
                  <a-switch v-model:checked="form.is_encrypted" />
                </div>

                <div class="mt-8">
                  <a-button 
                    block 
                    size="large"
                    type="primary"
                    @click="submit"
                    :loading="form.processing"
                    class="!h-[54px] !rounded-2xl shadow-md"
                  >
                    <template #icon><SendOutlined /></template>
                    បញ្ជូនរបាយការណ៍ (Submit Report)
                  </a-button>
                </div>
              </a-form>
            </a-card>
          </a-col>

          <!-- Right Column: History -->
          <a-col :xs="24" :lg="12">
            <div v-if="myReports && myReports.length > 0" class="history-section">
              <a-space size="middle" class="mb-8">
                <HistoryOutlined :style="{ color: token.colorPrimary, fontSize: '24px' }" />
                <a-typography-title :level="2" class="m-0 !text-2xl">ប្រវត្តិនៃការរាយការណ៍ (My History)</a-typography-title>
              </a-space>

              <div class="space-y-6 max-h-[800px] overflow-y-auto pr-4 custom-scrollbar">
                <a-card v-for="report in myReports" :key="report.id" class="glass-card history-card" :bordered="false" 
                  :style="{ borderRadius: token.borderRadiusLG * 2 + 'px' }">
                  <div class="flex justify-between items-start mb-4">
                    <a-space direction="vertical" size="0">
                      <a-typography-title :level="4" class="m-0 !text-base">{{ report.title }}</a-typography-title>
                      <a-typography-text type="secondary" class="text-[10px]">ID: #{{ report.id }} • {{ dayjs(report.created_at).format('DD-MM-YYYY') }}</a-typography-text>
                    </a-space>
                    <a-tag :color="getStatusColor(report.status)" class="m-0 rounded-full px-3 border-none text-[10px]">
                      {{ getStatusText(report.status) }}
                    </a-tag>
                  </div>

                  <a-typography-paragraph type="secondary" class="text-sm mb-6 line-clamp-2">
                    {{ report.description }}
                  </a-typography-paragraph>
                  
                  <div class="rounded-xl p-4" :style="{ background: token.colorFillAlter }">
                    <a-typography-title :level="5" class="!mb-4 !text-[10px] uppercase tracking-wider" :style="{ color: token.colorPrimary }">ស្ថានភាពបច្ចុប្បន្ន (Current Status)</a-typography-title>
                    <a-timeline class="custom-timeline">
                      <a-timeline-item color="green">
                        <template #dot><CheckCircleOutlined /></template>
                        <a-typography-text class="!text-xs">បានបញ្ជូន (Submitted)</a-typography-text>
                      </a-timeline-item>

                      <a-timeline-item v-if="report.status !== 'pending'" :color="report.status === 'rejected' ? 'red' : 'blue'">
                        <template #dot>
                          <LoadingOutlined v-if="report.status === 'processing'" />
                          <InfoCircleOutlined v-else />
                        </template>
                        <a-space direction="vertical" size="small" class="w-full">
                          <a-typography-text class="!text-xs">{{ getStatusText(report.status) }}</a-typography-text>
                          <div v-if="report.resolution_note" class="resolution-box p-3 rounded-lg text-[11px]"
                            :style="{ background: `${token.colorPrimary}10`, border: `1px solid ${token.colorPrimary}20`, color: token.colorPrimary }">
                            <a-typography-text :style="{ color: token.colorPrimary }">កំណត់ចំណាំ៖ {{ report.resolution_note }}</a-typography-text>
                          </div>
                        </a-space>
                      </a-timeline-item>

                      <a-timeline-item v-if="report.status === 'completed'" color="green">
                        <template #dot><TrophyOutlined /></template>
                        <a-typography-text class="!text-xs">ដោះស្រាយរួចរាល់ (Resolved)</a-typography-text>
                      </a-timeline-item>
                    </a-timeline>
                  </div>
                </a-card>
              </div>
            </div>

            <div v-else class="h-full flex flex-col items-center justify-center py-24 glass-card" 
              :style="{ border: `2px dashed ${token.colorBorderSecondary}`, borderRadius: token.borderRadiusLG * 3 + 'px' }">
              <div class="text-6xl mb-6 opacity-20">📂</div>
              <a-typography-title :level="3" type="secondary" class="!m-0">មិនទាន់មានប្រវត្តិ (No History)</a-typography-title>
              <a-typography-text type="secondary">រាល់របាយការណ៍របស់អ្នកនឹងបង្ហាញនៅទីនេះ។</a-typography-text>
            </div>
          </a-col>
        </a-row>

</template>

<script setup>
import { useForm, Link } from '@inertiajs/vue3';
import PageHeader from '@/Pages/components/PageHeader.vue';
import { 
  EditOutlined, 
  ArrowLeftOutlined, 
  HistoryOutlined,
  CheckCircleOutlined,
  LoadingOutlined,
  InfoCircleOutlined,
  TrophyOutlined,
  SendOutlined
} from '@ant-design/icons-vue';
import { message, theme } from 'ant-design-vue';
import dayjs from 'dayjs';
import { useI18n } from 'vue-i18n';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
  myReports: Array
});
const form = useForm({
  title: '',
  description: '',
  category: 'general',
  priority: 'medium',
  is_encrypted: true,
});

const getStatusText = (status) => {
  const texts = { 
    pending: 'រង់ចាំ (Pending)', 
    received: 'បានទទួល (Received)', 
    processing: 'កំពុងដោះស្រាយ (Processing)', 
    completed: 'រួចរាល់ (Completed)', 
    rejected: 'បដិសេធ (Rejected)' 
  };
  return texts[status] || status;
};

const getStatusColor = (status) => {
  const colors = { pending: 'orange', received: 'blue', processing: 'processing', completed: 'success', rejected: 'error' };
  return colors[status] || 'default';
};

const getPriorityColor = (prio) => {
  const colors = { low: 'green', medium: 'orange', high: 'red' };
  return colors[prio] || 'blue';
};

const submit = () => {
  form.post(route('evaluation.reports.store'), {
    onSuccess: () => {
      message.success('របាយការណ៍របស់អ្នកត្រូវបានបញ្ជូនដោយជោគជ័យ។');
      form.reset();
    },
  });
};
</script>
