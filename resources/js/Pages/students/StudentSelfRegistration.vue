<template>
    <!-- ប្រើ a-layout សម្រាប់ស្រោប Background ជំនួសឱ្យ style -->
        <!-- ក្បាលទំព័រប្រើ Typography -->
        <a-space direction="vertical" size="large"  >
          <div>
            <a-typography-title :level="2">
              <star-filled /> ទម្រង់ចុះឈ្មោះចូលរៀន
            </a-typography-title>
            <a-typography-text type="secondary">
              សូមបំពេញព័ត៌មានខាងក្រោមដើម្បីបញ្ចប់ការចុះឈ្មោះសិក្សា
            </a-typography-text>
          </div>

          <a-tabs v-model:activeKey="activeTab" type="card" >
            <!-- ផ្នែកចុះឈ្មោះថ្មី -->
            <a-tab-pane key="new">
              <template #tab>
                <plus-outlined /> ចុះឈ្មោះសិក្សា
              </template>

              <a-form layout="vertical">
                <a-row :gutter="[24, 24]">
                  <!-- បំពេញព័ត៌មាន -->
                  <a-col :span="24">
                    <a-space direction="vertical" size="middle" fill>
                      
                      <!-- កាតព័ត៌មានសិក្សា -->
                      <a-card title="ព័ត៌មានសិក្សា (Academic Information)">
                        <template #extra><book-outlined /></template>
                        <a-row :gutter="16">
                          <a-col :xs="24" :md="12">
                            <a-form-item label="ឆ្នាំសិក្សា">
                              <a-select
                                v-model:value="regForm.academic_year_id"
                                placeholder="ជ្រើសរើសឆ្នាំសិក្សា"
                                size="large"
                              >
                                <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">
                                  {{ ay.name }}
                                </a-select-option>
                              </a-select>
                            </a-form-item>
                          </a-col>
                          <a-col :xs="24" :md="12">
                            <a-form-item label="ជំនាញ">
                              <a-select
                                v-model:value="regForm.major_degree_level_id"
                                placeholder="ជ្រើសរើសជំនាញ"
                                size="large"
                                show-search
                              >
                                <a-select-option v-for="mdl in majorDegreeLevels" :key="mdl.id" :value="mdl.id">
                                  {{ mdl.major?.name }} - {{ mdl.degree_level?.name }}
                                </a-select-option>
                              </a-select>
                            </a-form-item>
                          </a-col>
                          <a-col :span="24">
                            <a-form-item label="ឆ្នាំទី">
                              <a-radio-group v-model:value="regForm.year_level" button-style="solid" size="large">
                                <a-radio-button :value="1">ឆ្នាំទី ១</a-radio-button>
                                <a-radio-button :value="2">ឆ្នាំទី ២</a-radio-button>
                                <a-radio-button :value="3">ឆ្នាំទី ៣</a-radio-button>
                                <a-radio-button :value="4">ឆ្នាំទី ៤</a-radio-button>
                              </a-radio-group>
                            </a-form-item>
                          </a-col>
                        </a-row>

                        <a-divider />

                        <Btn 
                          type="primary" 
                          size="large" 
                          @click="submitAll" 
                          :loading="loading" 
                          :disabled="!regForm.academic_year_id || !regForm.major_degree_level_id"
                          class="w-full md:w-auto px-8 py-3"
                          text="រក្សាទុកការចុះឈ្មោះ"
                        />
                      </a-card>
                    </a-space>
                  </a-col>
                </a-row>
              </a-form>
            </a-tab-pane>

            <!-- ផ្នែកប្រវត្តិចុះឈ្មោះ -->
            <a-tab-pane key="history">
              <template #tab>
                <history-outlined /> ប្រវត្តិចុះឈ្មោះ
              </template>
                <StudentSelfRegistrationHistoryStep 
                  :history="registrationHistory" 
                />
            </a-tab-pane>
          </a-tabs>
        </a-space>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { 
  PlusOutlined, HistoryOutlined, StarFilled, BookOutlined 
} from '@ant-design/icons-vue'
import StudentSelfRegistrationHistoryStep from './StudentSelfRegistrationHistoryStep.vue'
import Btn from '@/Pages/components/buttons/Btn.vue'

const props = defineProps({
  studentId: { type: Number, required: true },
  initialTab: { type: String, default: 'new' }
})
const emit = defineEmits(['success'])

const activeTab = ref(props.initialTab)
const loading = ref(false)
const academicYears = ref([])
const majorDegreeLevels = ref([])
const registrationHistory = ref([])

const regForm = reactive({
  academic_year_id: null,
  major_degree_level_id: null,
  year_level: 1
})

onMounted(async () => {
  fetchHistory()
  try {
    const res = await axios.get('/educational/api/registration-dependencies')
    academicYears.value = res.data.academic_years
    majorDegreeLevels.value = res.data.major_degree_levels
  } catch (e) {
    message.error('មានបញ្ហាទាញយកទិន្នន័យ')
  }
})

const fetchHistory = async () => {
  try {
    const res = await axios.get('/educational/api/registrations', { params: { student_id: props.studentId } })
    registrationHistory.value = res.data.data
  } catch (e) { console.error(e) }
}

const submitAll = async () => {
  loading.value = true
  try {
    await axios.post('/educational/student-registration', { ...regForm, student_id: props.studentId })
    message.success('ចុះឈ្មោះបានជោគជ័យ');
    fetchHistory();
    activeTab.value = 'history';
  } catch (e) {
    message.error(e.response?.data?.message || 'បរាជ័យ');
  } finally {
    loading.value = false
  }
}
</script>
