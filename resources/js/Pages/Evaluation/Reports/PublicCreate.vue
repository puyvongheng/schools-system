<template>
  <div class="report-portal">
    <div class="vibrant-bg"></div>
    <div class="glass-container">
      <a-row justify="center">
        <a-col :xs="23" :sm="22" :md="18" :lg="12">
          
          <div class="mb-6" v-if="$page.props.auth.user">
            <Btn 
              type="link" 
              @click="$inertia.visit('/')" 
              class="!text-white/70 hover:!text-white transition-all hover:translate-x-[-4px]"
              :iconName="ArrowLeftOutlined"
              text="ត្រឡប់ទៅកាន់ទំព័រដើម (Back to Dashboard)"
            />
          </div>

          <div class="text-center mb-10">
            <div class="school-logo mb-6">
              <div class="logo-placeholder">📫</div>
            </div>
            <a-typography-title :level="1" class="portal-title">ប្រអប់មតិយោបល់ និងការរាយការណ៍</a-typography-title>
            <a-typography-paragraph class="portal-desc">Suggestion Box & Issue Reporting</a-typography-paragraph>
            <div class="divider"></div>
            <a-typography-text class="text-white/80 block max-w-lg mx-auto">
              សូមបញ្ចេញមតិ ឬរាយការណ៍អំពីបញ្ហាផ្សេងៗដែលអ្នកបានជួបប្រទះ ដើម្បីឱ្យពួកយើងអាចកែលម្អកាន់តែប្រសើរឡើង។
            </a-typography-text>
          </div>

          <a-card class="glass-card main-card" :bordered="false">
            <a-form layout="vertical" @submit.prevent="submit" class="custom-form">
              
              <a-form-item label="ប្រធានបទ (Subject/Title)" required :validate-status="form.errors.title ? 'error' : ''" :help="form.errors.title">
                <a-input v-model:value="form.title" placeholder="ឧទាហរណ៍៖ ម៉ាស៊ីនត្រជាក់បន្ទប់ A ខូច" class="custom-input">
                  <template #prefix><EditOutlined class="text-blue-400" /></template>
                </a-input>
              </a-form-item>

              <a-row :gutter="[24, 0]">
                <a-col :xs="24" :md="12">
                  <a-form-item label="ប្រភេទ (Category)" required>
                    <a-select v-model:value="form.category" class="custom-select w-full">
                      <a-select-option value="facility">សម្ភារៈបរិក្ខារ (Facility)</a-select-option>
                      <a-select-option value="academic">ការសិក្សា (Academic)</a-select-option>
                      <a-select-option value="teacher">គ្រូបង្រៀន (Teacher)</a-select-option>
                      <a-select-option value="general">ទូទៅ (General)</a-select-option>
                    </a-select>
                  </a-form-item>
                </a-col>

                <a-col :xs="24" :md="12">
                  <a-form-item label="កម្រិតអាទិភាព (Priority)" required>
                    <a-select v-model:value="form.priority" class="custom-select w-full">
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
                  class="custom-textarea"
                />
              </a-form-item>

              <!-- Encryption Toggle -->
              <div class="mb-6 p-4 rounded-2xl bg-white/5 border border-white/10 flex justify-between items-center">
                <div>
                  <div class="text-xs font-bold text-white mb-1">បំប្លែងជាកូដសម្ងាត់ (Encrypted Report)</div>
                  <div class="text-[10px] text-white/50 italic leading-tight">របាយការណ៍របស់អ្នកនឹងត្រូវបានការពារដោយកូដសម្ងាត់។</div>
                </div>
                <a-switch v-model:checked="form.is_encrypted" checked-children="បើក" un-checked-children="បិទ" />
              </div>

              <div class="mt-8">
                <Btn 
                  block 
                  size="large"
                  shape="round"
                  gradient="primary"
                  @click="submit"
                  :loading="form.processing"
                  :iconName="SendOutlined"
                  text="បញ្ជូនរបាយការណ៍ (Submit Report)"
                  class="!h-[54px] !rounded-xl !font-bold shadow-xl shadow-primary/30"
                />
              </div>
            </a-form>
          </a-card>

          <div class="text-center mt-10" v-if="!myReports || myReports.length === 0">
            <a-tag color="rgba(255,255,255,0.1)" class="text-white border-white/20 px-4 py-1 rounded-full italic">
              ព័ត៌មានរបស់អ្នកនឹងត្រូវបានរក្សាសម្ងាត់ (Confidential)
            </a-tag>
          </div>

          <!-- My Reports History -->
          <div v-if="myReports && myReports.length > 0" class="mt-16">
            <a-space size="middle" class="mb-6">
              <HistoryOutlined class="text-blue-400 text-2xl" />
              <a-typography-title :level="2" class="text-white m-0">ប្រវត្តិនៃការរាយការណ៍របស់ខ្ញុំ (My History)</a-typography-title>
            </a-space>

            <div class="space-y-6">
              <a-card v-for="report in myReports" :key="report.id" class="glass-card history-card" :bordered="false">
                <a-row :gutter="[24, 24]" align="middle">
                  <a-col :xs="24" :md="18">
                    <a-space direction="vertical" size="small" class="w-full">
                      <a-space>
                        <a-typography-title :level="4" class="text-white m-0">{{ report.title }}</a-typography-title>
                        <a-tag :color="getPriorityColor(report.priority)" class="text-[10px]">{{ report.priority.toUpperCase() }}</a-tag>
                      </a-space>
                      <a-typography-paragraph class="text-white/60 text-sm mb-4 line-clamp-2">
                        {{ report.description }}
                      </a-typography-paragraph>
                      
                      <div class="bg-white/5 rounded-xl p-4 mt-2">
                        <a-typography-title :level="5" class="text-blue-400 uppercase mb-4 tracking-wider text-[10px]">ដំណើរការដោះស្រាយ (Processing Timeline)</a-typography-title>
                        <a-timeline class="custom-timeline">
                          <a-timeline-item color="green">
                            <template #dot><CheckCircleOutlined /></template>
                            <a-space direction="vertical" size="0">
                              <a-typography-text strong class="text-white text-xs">បានបញ្ជូន (Submitted)</a-typography-text>
                              <a-typography-text class="text-white/40 text-[10px]">{{ dayjs(report.created_at).format('DD-MM-YYYY HH:mm') }}</a-typography-text>
                            </a-space>
                          </a-timeline-item>

                          <a-timeline-item v-if="report.status !== 'pending'" :color="report.status === 'rejected' ? 'red' : 'blue'">
                            <template #dot>
                              <LoadingOutlined v-if="report.status === 'processing'" />
                              <InfoCircleOutlined v-else />
                            </template>
                            <a-space direction="vertical" size="small" class="w-full">
                              <a-space direction="vertical" size="0">
                                <a-typography-text strong class="text-white text-xs">{{ getStatusText(report.status) }}</a-typography-text>
                                <a-typography-text class="text-white/40 text-[10px]">{{ dayjs(report.updated_at).format('DD-MM-YYYY HH:mm') }}</a-typography-text>
                              </a-space>
                              <div v-if="report.resolution_note" class="resolution-box p-2 bg-blue-500/10 border border-blue-500/20 rounded-lg text-blue-300 text-[11px]">
                                <a-typography-text strong class="text-blue-300">កំណត់ចំណាំ៖</a-typography-text> {{ report.resolution_note }}
                              </div>
                            </a-space>
                          </a-timeline-item>

                          <a-timeline-item v-if="report.status === 'completed'" color="green">
                            <template #dot><TrophyOutlined /></template>
                            <a-space direction="vertical" size="0">
                              <a-typography-text strong class="text-white text-xs">ដោះស្រាយរួចរាល់ (Resolved)</a-typography-text>
                              <a-typography-text class="text-white/40 text-[10px]">{{ dayjs(report.updated_at).format('DD-MM-YYYY HH:mm') }}</a-typography-text>
                            </a-space>
                          </a-timeline-item>
                        </a-timeline>
                      </div>
                    </a-space>
                  </a-col>
                  
                  <a-col :xs="24" :md="6" class="text-right flex flex-col justify-between items-end h-full">
                    <a-typography-text class="text-[10px] text-white/40 font-mono">ID: #{{ report.id }}</a-typography-text>
                    <a-tag :color="getStatusColor(report.status)" class="m-0 rounded-full px-4 border-none font-bold uppercase text-[10px]">
                      {{ getStatusText(report.status) }}
                    </a-tag>
                  </a-col>
                </a-row>
              </a-card>
            </div>
          </div>
        </a-col>
      </a-row>
    </div>
  </div>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';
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
import Btn from '@/Pages/components/buttons/Btn.vue';
import { message } from 'ant-design-vue';
import dayjs from 'dayjs';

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





