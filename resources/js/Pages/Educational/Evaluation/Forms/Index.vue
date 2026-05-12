<template>
      <CollaborationOverlay page-key="evaluation-forms-index" />

    <PageHeader title="គ្រប់គ្រងទម្រង់វាយតម្លៃ (Evaluation Forms)">
      <template #extra>
        <a-space>
          <Btn 
            gradient="success"
            @click="autoCreate" 
            :loading="autoCreating"
            :icon-name="SyncOutlined"
            text="បង្កើតដោយស្វ័យប្រវត្តិ (Auto Create)"
          />

             <a-dropdown>
            <template #overlay>
              <a-menu>
                <a-menu-item key="xlsx" @click="handleExport('xlsx')">
                  <FileExcelOutlined /> ទាញយកជា Excel (.xlsx)
                </a-menu-item>
                <a-menu-item key="csv" @click="handleExport('csv')">
                  <FileTextOutlined /> ទាញយកជា CSV (.csv)
                </a-menu-item>
              </a-menu>
            </template>
            <Btn gradient="primary" :icon-name="DownloadOutlined" text="នាំចេញទិន្នន័យ (Export)" />
          </a-dropdown>
          <BtnCreate @click="router.get(route('evaluation.forms.create'))" text="បង្កើតទម្រង់ថ្មី" />
        </a-space>
      </template>
    </PageHeader>

    <a-card class="mb-6 shadow-sm" :bordered="false">
      <a-form layout="vertical">
        <a-row :gutter="[16, 16]" align="bottom">
    
          <a-col :xs="24" :sm="12" :md="6" :lg="5">
            <a-form-item label="ឆ្នាំសិក្សា" class="mb-0">
              <a-select v-model:value="filterData.academic_year_id" class="w-full" placeholder="ឆ្នាំសិក្សា" allowClear @change="handleYearChange">
                <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
          <a-col :xs="24" :sm="12" :md="6" :lg="4">
            <a-form-item label="ឆមាស" class="mb-0">
              <a-select v-model:value="filterData.semester_id" class="w-full" placeholder="ឆមាស" allowClear @change="handleFilter">
                <a-select-option v-for="s in filteredSemesters" :key="s.id" :value="s.id">ឆមាសទី {{ s.name }}</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
          <a-col :xs="24" :sm="12" :md="6" :lg="3">
            <a-form-item label="ឆ្នាំទី" class="mb-0">
              <a-select v-model:value="filterData.year_level" class="w-full" placeholder="ឆ្នាំទី" allowClear @change="handleFilter">
                <a-select-option v-for="n in 5" :key="n" :value="n">ឆ្នាំទី {{ n }}</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
          <a-col>
            <BtnReset @click="resetFilters" text="លុបការចម្រាញ់" />
          </a-col>
        </a-row>
      </a-form>
    </a-card>

      <a-table :columns="columns" :data-source="forms" row-key="id">
        <template #bodyCell="{ column, record }">
          <template v-if="column.key === 'teachers'">
            <a-flex align="center" :gap="8" v-if="record.teachers_count > 0">
              <a-flex align="center" style="margin-left: 8px">
                <template v-for="(teacher, index) in (record.teachers || []).slice(0, 5)" :key="teacher.id">
                  <a-tooltip :title="teacher.user_information?.full_name || teacher.userInformation?.full_name || teacher.code">
                    <AvatarTable 
                      :avatar="teacher.user_information?.avatar || teacher.userInformation?.avatar" 
                      :first-name="teacher.user_information?.full_name || teacher.userInformation?.full_name || teacher.code" 
                      :size="32"
                    />
                  </a-tooltip>
                </template>

                
              </a-flex>
              <a-tag v-if="record.teachers_count > 5" color="blue" class="!m-0">
                +{{ record.teachers_count - 5 }}
              </a-tag>
            </a-flex>
            <a-typography-text type="secondary" italic v-else>មិនមាន (General)</a-typography-text>
          </template>

          <template v-if="column.key === 'academic_year'">
            <a-typography-text v-if="record.academic_year">{{ record.academic_year.name }}</a-typography-text>
            <a-typography-text type="secondary" v-else>-</a-typography-text>
          </template>

          <template v-if="column.key === 'semester'">
            <a-tag color="blue" v-if="record.semester" class="!m-0">ឆមាស {{ record.semester.name }}</a-tag>
            <a-typography-text type="secondary" v-else>-</a-typography-text>
          </template>

          <template v-if="column.key === 'year_level'">
            <a-tag color="purple" v-if="record.year_level" class="!m-0">ឆ្នាំទី {{ record.year_level }}</a-tag>
            <a-typography-text type="secondary" v-else>-</a-typography-text>
          </template>

          <template v-if="column.key === 'settings_info'">
            <a-space direction="vertical" :size="4">
              <a-tag :color="record.requires_login ? 'orange' : 'blue'" class="!m-0 text-[10px]">
                <UserOutlined /> {{ record.requires_login ? 'តម្រូវឱ្យចូលប្រើ' : 'សាធារណៈ (Public)' }}
              </a-tag>
              <a-tag v-if="record.response_limit" color="purple" class="!m-0 text-[10px]">
                <LockOutlined /> ដែនកំណត់៖ {{ record.response_limit }}
              </a-tag>
            </a-space>
          </template>

          <template v-if="column.key === 'expiry_info'">
            <div v-if="record.expires_at">
              <div v-if="!isExpired(record.expires_at)">
                <a-statistic-countdown
                  :value="dayjs(record.expires_at).valueOf()"
                  format="D [ថ្ងៃ] HH:mm:ss"
                  :value-style="{ fontSize: '12px', color: '#1890ff', fontWeight: 'bold' }"
                >
                  <template #title>
                    <a-typography-text type="secondary" class="text-[10px]"><ClockCircleOutlined /> ផុតកំណត់ក្នុងរយៈពេល៖</a-typography-text>
                  </template>
                </a-statistic-countdown>
              </div>
              <div v-else>
                <a-typography-text type="danger">
                  <ClockCircleOutlined /> {{ formatDate(record.expires_at) }}
                </a-typography-text>
                <a-tag color="error" class="mt-1 block text-[9px] w-fit">បានផុតកំណត់</a-tag>
              </div>
            </div>
            <a-typography-text type="secondary" v-else>-</a-typography-text>
          </template>

          <template v-if="column.key === 'evaluations_count'">
            <a-space direction="vertical" :size="4" align="center" class="w-full">
              <a-tag color="blue" class="!m-0">{{ record.evaluations_count }}</a-tag>
              <a-flex align="center" :gap="8" v-if="record.evaluations_count > 0">
                <a-progress 
                  :percent="(parseFloat(record.all_scores_avg_score || 0) / (record.settings?.max_score || 5)) * 100" 
                  :steps="record.settings?.max_score || 5" 
                  size="small" 
                  :stroke-color="getScoreHexColor(record.all_scores_avg_score)"
                  :show-info="false"
                  style="width: 60px"
                />
                <a-typography-text strong :style="{ color: getScoreHexColor(record.all_scores_avg_score) }" class="text-[11px]">
                   {{ parseFloat(record.all_scores_avg_score || 0).toFixed(1) }}
                </a-typography-text>
              </a-flex>
            </a-space>
          </template>

          <template v-if="column.key === 'is_active'">
            <a-switch 
              :checked="record.is_active" 
              @change="toggleStatus(record)" 
              checked-children="បើក" 
              un-checked-children="បិទ" 
            />
          </template>

          <template v-if="column.key === 'action'">
            <a-space>
              <BtnView @click="router.get(route('evaluation.forms.results', record.id))" :tooltip="'មើលលទ្ធផល'" />
              
              <Btn 
                :icon-name="LinkOutlined" 
                @click="copyLink(record)"
                gradient="primary"
                :tooltip="'ចម្លងតំណភ្ជាប់'"
              />
              
              <BtnEdit editRoute="evaluation.forms.edit" :id="record.id" :tooltip="'កែប្រែ'" />
              
              <BtnDelete deleteRoute="evaluation.forms.destroy" :id="record.id" :tooltip="'លុប'" />
            </a-space>
          </template>
        </template>
      </a-table>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { 
  EditOutlined, 
  LinkOutlined, 
  FilterOutlined, 
  DownloadOutlined, 
  FileExcelOutlined, 
  FileTextOutlined,
  UserOutlined,
  LockOutlined,
  ClockCircleOutlined,
  SyncOutlined,
  PlusOutlined,
  EyeOutlined,
  DeleteOutlined,
  ReloadOutlined
} from '@ant-design/icons-vue';
import dayjs from 'dayjs';
import { message } from 'ant-design-vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import AvatarTable from '@/Pages/components/AvatarTable.vue';
import Btn from '@/Pages/components/buttons/Btn.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import BtnView from '@/Pages/components/buttons/BtnView.vue';
import BtnReset from '@/Pages/components/buttons/BtnReset.vue';
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue';

const props = defineProps({
  forms: Array,
  filters: Object,
  academicYears: Array,
  semesters: Array
});

const autoCreating = ref(false);
const autoCreate = () => {
    autoCreating.value = true;
    router.post(route('evaluation.forms.auto-create'), {}, {
        onSuccess: () => {
            autoCreating.value = false;
        },
        onError: () => {
            autoCreating.value = false;
        }
    });
};

const filterData = reactive({
  academic_year_id: props.filters.academic_year_id ? parseInt(props.filters.academic_year_id) : null,
  semester_id: props.filters.semester_id ? parseInt(props.filters.semester_id) : null,
  year_level: props.filters.year_level ? parseInt(props.filters.year_level) : null,
});

const filteredSemesters = computed(() => {
  if (!filterData.academic_year_id) return props.semesters;
  return props.semesters.filter(s => Number(s.academic_year_id) === Number(filterData.academic_year_id));
});

const handleYearChange = () => {
    filterData.semester_id = null;
    handleFilter();
};

const handleFilter = () => {
  router.get(route('evaluation.forms.index'), filterData, {
    preserveState: true,
    replace: true
  });
};

const resetFilters = () => {
  filterData.academic_year_id = null;
  filterData.semester_id = null;
  filterData.year_level = null;
  handleFilter();
};

const columns = [
  { title: 'ID', dataIndex: 'id', key: 'id', width: 60 },
  { title: 'ចំណងជើង', dataIndex: 'title', key: 'title' },
  { title: 'គ្រូបង្រៀន (Teachers)', key: 'teachers' },
  { title: 'ឆ្នាំសិក្សា', key: 'academic_year' },
  { title: 'ឆមាស', key: 'semester' },
  { title: 'ឆ្នាំទី', key: 'year_level' },
  { title: 'ការកំណត់ (Settings)', key: 'settings_info' },
  { title: 'ផុតកំណត់ (Expiry)', key: 'expiry_info' },
  { title: 'ចំនួនសំណួរ', dataIndex: 'criteria_count', key: 'criteria_count', align: 'center' },
  { title: 'សរុបវាយតម្លៃ', dataIndex: 'evaluations_count', key: 'evaluations_count', align: 'center' },
  { title: 'ស្ថានភាព', key: 'is_active', dataIndex: 'is_active', align: 'center' },
  { title: 'សកម្មភាព', key: 'action', align: 'center' },
];

const handleExport = (format) => {
  window.open(route('evaluation.forms.export', { format }), '_blank');
};

const copyLink = (record) => {
  // Using Base64 encoded ID as requested for "sharing link"
  const encodedId = btoa(record.id.toString());
  const url = window.location.origin + '/evaluation/f/' + encodedId;
  
  navigator.clipboard.writeText(url);
  message.success('បានចម្លងតំណភ្ជាប់ (Base64) រួចរាល់!');
};

const deleteForm = (id) => {
  router.delete(route('evaluation.forms.destroy', id), {
    onSuccess: () => message.success('បានលុបដោយជោគជ័យ')
  });
};

const toggleStatus = (record) => {
  router.patch(route('evaluation.forms.toggle-status', record.id), {}, {
    preserveScroll: true,
    onSuccess: () => message.success('ស្ថានភាពត្រូវបានផ្លាស់ប្តូរ')
  });
};

const formatDate = (date) => {
  return dayjs(date).format('DD-MM-YYYY HH:mm');
};

const isExpired = (date) => {
  if (!date) return false;
  return dayjs().isAfter(dayjs(date));
};

const getScoreHexColor = (score) => {
  const s = parseFloat(score);
  if (s >= 4) return '#52c41a'; // Green
  if (s >= 3) return '#1890ff'; // Blue
  if (s >= 2) return '#faad14'; // Orange/Yellow
  return '#f5222d'; // Red
};
</script>






