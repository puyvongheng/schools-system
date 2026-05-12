<template>
  <AuthenticatedLayout :title="t('dms_dashboard') || 'DMS Dashboard'">
    <div class="font-['Kantumruy_Pro'] space-y-8 pb-12">
      <PageHeader :title="t('dms_dashboard_kh') || 'ផ្ទាំងគ្រប់គ្រងអន្តេវាសិកដ្ឋាន (DMS Dashboard)'">
        <template #extra>
          <div class="flex items-center gap-4">
            <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2"
              :style="{ '--tw-ring-color': token.colorPrimary + '20' }">
              <FilterOutlined class="text-slate-400" />
              <a-select 
                v-model:value="filter.academic_year_id" 
                class="min-w-[180px] text-xs" 
                placeholder="ជ្រើសរើសឆ្នាំសិក្សា"
                @change="handleFilter"
                :bordered="false"
              >
                <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">
                  {{ ay.name }}
                </a-select-option>
              </a-select>
            </div>
          </div>
        </template>
      </PageHeader>

      <DashboardStats :stats="kpiStats" :lg="6" :xl="6" class="mb-6" />

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Recent Activity -->
        <div class="lg:col-span-8 space-y-8">
          <div class="bg-white dark:bg-antdark rounded-[2.5rem] shadow-xl border dark:border-slate-800 overflow-hidden">
            <div class="p-8 border-b dark:border-slate-800 flex items-center justify-between bg-slate-50/50 dark:bg-white/5">
               <a-typography-text class="!text-base">{{ t('recent_logs_kh') || 'សកម្មភាពចុងក្រោយ (Recent Logs)' }}</a-typography-text>
              <Link :href="route('educational.dms.logs')" 
                class="text-xs text-primary hover:gap-3 transition-all flex items-center gap-2"
                :style="{ color: token.colorPrimary }">
                មើលកំណត់ហេតុ <ArrowRightOutlined />
              </Link>
            </div>
            
            <a-table 
              :columns="logColumns" 
              :data-source="recentLogs" 
              :pagination="false"
              row-key="id"
              class="premium-table"
            >
              <template #bodyCell="{ column, record }">
                <template v-if="column.key === 'student'">
                  <div class="flex items-center gap-3">
                    <AvatarTable 
                      :avatar="record.student?.user_information?.avatar" 
                      :first-name="record.student?.user_information?.full_name" 
                      :size="36"
                    />
                     <div class="flex flex-col gap-0.5 min-w-0">
                      <a-typography-text class="!text-xs !leading-tight truncate">
                        {{ record.student?.user_information?.full_name }}
                      </a-typography-text>
                      <a-typography-text type="secondary" class="!text-[10px]">{{ record.student?.code }}</a-typography-text>
                    </div>
                  </div>
                </template>
                <template v-if="column.key === 'room'">
                   <a-typography-text type="secondary" class="!text-xs">
                    {{ record.bed?.room?.dormitory?.name }} — Room {{ record.bed?.room?.room_number }}
                  </a-typography-text>
                </template>
                <template v-if="column.key === 'status'">
                   <a-typography-text v-if="record.check_in && !record.check_out" class="!px-3 !py-1 !rounded-full !bg-emerald-500/10 !text-emerald-500 !text-[10px]">
                    Check In
                  </a-typography-text>
                  <a-typography-text v-else class="!px-3 !py-1 !rounded-full !bg-orange-500/10 !text-orange-500 !text-[10px]">
                    Check Out
                  </a-typography-text>
                </template>
                <template v-if="column.key === 'time'">
                   <a-typography-text type="secondary" class="!text-[10px]">{{ formatDate(record.check_in || record.check_out) }}</a-typography-text>
                </template>
              </template>
            </a-table>
          </div>
        </div>

        <!-- Dormitory Stats -->
        <div class="lg:col-span-4 space-y-8">
          <div class="bg-white dark:bg-antdark rounded-[2.5rem] p-8 shadow-xl border dark:border-slate-800 space-y-8">
             <a-typography-text type="secondary" class="!text-[10px] !block !mb-6 flex items-center gap-2">
              <HomeOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
              ស្ថិតិតាមអគារ (Dormitory Stats)
            </a-typography-text>
            
            <div class="space-y-4">
              <div v-for="item in dormitoryStats" :key="item.id"
                class="group p-5 rounded-3xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800 transition-all hover:translate-x-1">
                <div class="flex items-center gap-4 mb-3">
                  <div class="w-12 h-12 rounded-2xl flex items-center justify-center bg-primary/10 text-primary transition-transform group-hover:scale-110"
                    :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                    <HomeOutlined />
                  </div>
                   <div>
                    <a-typography-text class="!text-sm !block">{{ item.name }}</a-typography-text>
                    <a-typography-text type="secondary" class="!text-[10px] !mt-1 !block">
                      {{ item.rooms_count }} បន្ទប់ | {{ item.beds_count }} គ្រែ
                    </a-typography-text>
                  </div>
                </div>
                
                <div class="space-y-3">
                   <div class="flex justify-between items-center">
                    <a-typography-text type="secondary" class="!text-[10px]">Occupancy</a-typography-text>
                    <a-typography-text type="primary" class="!text-[10px]">{{ ((item.beds_occupied_count / item.beds_count) * 100).toFixed(0) }}%</a-typography-text>
                  </div>
                  <div class="h-1.5 w-full bg-slate-200 dark:bg-slate-800 rounded-full overflow-hidden">
                    <div class="h-full bg-primary transition-all duration-1000 ease-out" 
                      :style="{ width: ((item.beds_occupied_count / item.beds_count) * 100) + '%', background: token.colorPrimary }" />
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { reactive, computed, markRaw } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import { 
  HomeOutlined, 
  CheckCircleOutlined, 
  UserOutlined, 
  DollarOutlined,
  FilterOutlined,
  ArrowRightOutlined
} from '@ant-design/icons-vue';
import dayjs from 'dayjs';
import { theme } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import { isDarkMode } from '@/theme/store/theme'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
  stats: Object,
  recentLogs: Array,
  dormitoryStats: Array,
  academicYears: Array,
  selectedAyId: Number,
});

const filter = reactive({
  academic_year_id: props.selectedAyId
});

const kpiStats = computed(() => [
    {
        title: 'អគារសរុប',
        value: props.stats.totalDormitories,
        icon: markRaw(HomeOutlined),
        color: '#1890ff',
        trend: 'Live',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #1e1b4b 0%, #111827 100%)' : 'linear-gradient(135deg, #e0e7ff 0%, #ffffff 100%)'
    },
    {
        title: 'គ្រែដែលទំនេរ',
        value: props.stats.availableBeds,
        suffix: `/ ${props.stats.totalBeds}`,
        icon: markRaw(CheckCircleOutlined),
        color: '#52c41a',
        trend: 'Available',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #064e3b 0%, #111827 100%)' : 'linear-gradient(135deg, #d1fae5 0%, #ffffff 100%)'
    },
    {
        title: 'គ្រែដែលមានមនុស្ស',
        value: props.stats.occupiedBeds,
        suffix: `${props.stats.totalBeds > 0 ? ((props.stats.occupiedBeds / props.stats.totalBeds) * 100).toFixed(0) : 0}%`,
        icon: markRaw(UserOutlined),
        color: '#faad14',
        trend: 'Occupied',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #451a03 0%, #111827 100%)' : 'linear-gradient(135deg, #fef3c7 0%, #ffffff 100%)'
    },
    {
        title: 'ចំណូលសរុប',
        value: '$' + Number(props.stats.totalRevenue).toLocaleString(),
        icon: markRaw(DollarOutlined),
        color: '#13c2c2',
        trend: 'Revenue',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #164e63 0%, #111827 100%)' : 'linear-gradient(135deg, #cffafe 0%, #ffffff 100%)'
    }
]);

const handleFilter = () => {
  router.get(route('educational.dms.dashboard'), filter, { preserveState: true });
};

const logColumns = [
  { title: 'និស្សិត', key: 'student' },
  { title: 'អគារ/បន្ទប់', key: 'room' },
  { title: 'ស្ថានភាព', key: 'status', align: 'center' },
  { title: 'ពេលវេលា', key: 'time', align: 'center' },
];

const formatDate = (date) => {
  return dayjs(date).format('DD-MM-YYYY HH:mm');
};
</script>

<style scoped>
 :deep(.ant-table-thead > tr > th) {
    @apply !bg-slate-50 dark:!bg-slate-800/50 !text-slate-400 !text-[10px] !border-b dark:!border-slate-800;
}
:deep(.ant-table-row) {
    @apply hover:!bg-slate-50/50 dark:hover:!bg-white/5;
}
:deep(.ant-table-cell) {
    @apply dark:!text-slate-300 dark:!border-slate-800 !py-4;
}

:deep(.ant-select-selector) {
    @apply !rounded-xl !bg-slate-50 dark:!bg-white/5 !border-none !px-4 !py-1 dark:!text-white;
}
</style>






