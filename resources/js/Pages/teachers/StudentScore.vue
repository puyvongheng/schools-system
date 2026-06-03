<script setup>
import { reactive, watch, computed, ref, onMounted, onUnmounted } from 'vue'
import dayjs from 'dayjs'
import relativeTime from 'dayjs/plugin/relativeTime'
dayjs.extend(relativeTime)
import { useI18n } from 'vue-i18n'
import { Head, router, useForm } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'
import { 
    BookOutlined,
    SaveOutlined,
    CheckCircleOutlined,
    CalendarOutlined,
    SolutionOutlined,
    DownloadOutlined,
    FileExcelOutlined,
    FileTextOutlined,
    FilePdfOutlined
} from '@ant-design/icons-vue'
import Btn from '@/Pages/components/buttons/Btn.vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    students: Array,
    scoreTypes: Array,
    classes: Array,
    activeClass: Object,
    academicYears: Array,
    semesters: Array,
    filters: Object
})

const filters = reactive({
    curriculum_subject_id: props.filters.curriculum_subject_id ? Number(props.filters.curriculum_subject_id) : (props.classes[0]?.id || null),
    academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : null,
    semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null
})

const form = useForm({
    curriculum_subject_id: filters.curriculum_subject_id,
    scores: {}
})

// Initialize form scores when students or activeClass changes
const initForm = () => {
    form.curriculum_subject_id = filters.curriculum_subject_id
    form.scores = {}
    props.students.forEach(student => {
        form.scores[student.id] = {}
        props.scoreTypes.forEach(type => {
            form.scores[student.id][type.id] = student.scores[type.id] || null
        })
    })
}

initForm()

watch(() => props.students, initForm, { deep: true })

const handleFilter = () => {
    router.get(route('teachers.students.score'), filters, {
        preserveState: true,
        preserveScroll: true
    })
}

watch(() => filters.curriculum_subject_id, handleFilter)
watch(() => [filters.academic_year_id, filters.semester_id], () => {
    filters.curriculum_subject_id = null
    handleFilter()
})

const calculateTotal = (studentId) => {
    const studentScores = form.scores[studentId]
    if (!studentScores) return 0
    return Object.values(studentScores).reduce((acc, val) => acc + (Number(val) || 0), 0).toFixed(2)
}

const columns = computed(() => {
    const cols = [
        { title: '', key: 'avatar', width: 60, align: 'center', fixed: 'left' },
        { title: t('name') || 'Name', key: 'full_name', minWidth: 180, fixed: 'left' },
        { title: t('id_code') || 'ID', key: 'code', width: 100, align: 'center' },
    ]
    
    props.scoreTypes.forEach(type => {
        cols.push({ 
            title: `${type.name} (${type.max_score})`, 
            key: `type_${type.id}`, 
            dataIndex: ['scores', type.id], 
            width: 120, 
            align: 'center' 
        })
    })
    
    cols.push({ title: t('total') || 'Total', key: 'total', width: 100, align: 'center', fixed: 'right' })
    
    return cols
})

const submit = () => {
    form.post(route('teachers.students.score.store'), {
        preserveScroll: true,
        onSuccess: () => {
            message.success(t('scores_updated') || 'Scores updated successfully')
        }
    })
}

const handleExport = (format) => {
    window.open(route('teachers.students.score.export', { ...filters, format }), '_blank')
}

const getExportUrl = (format) => {
    let url = route('teachers.students.score.export') + '?format=' + format
    if (filters.curriculum_subject_id) url += '&curriculum_subject_id=' + filters.curriculum_subject_id
    if (filters.academic_year_id) url += '&academic_year_id=' + filters.academic_year_id
    if (filters.semester_id) url += '&semester_id=' + filters.semester_id
    return url
}

const activeUserIds = ref(new Set());
const currentTime = ref(Date.now());

onMounted(() => {
    if (window.Echo) {
        window.Echo.join('presence.online')
            .here((users) => {
                users.forEach(u => activeUserIds.value.add(u.id));
            })
            .joining((user) => {
                activeUserIds.value.add(user.id);
            })
            .leaving((user) => {
                activeUserIds.value.delete(user.id);
            });
    }

    const timer = setInterval(() => {
        currentTime.value = Date.now();
    }, 60000);

    onUnmounted(() => {
        clearInterval(timer);
        if (window.Echo) {
            window.Echo.leave('presence.online');
        }
    });
});
</script>

<template>
  <AuthenticatedLayout
    :header-title="t('student_scores')"
  >
    <a-space
      direction="vertical"
      :size="24"
      class="w-full"
    >

      <!-- Header -->
      <PageHeader
        :title="
          t('score_entry_kh') ||
          'Score Entry'
        "
        :sub-title="
          activeClass
            ? `${activeClass.curriculum?.major_degree_level?.major?.name} - ${activeClass.subject?.name}`
            : ''
        "
      >
        <template #title>
          <a-space align="center">
            <a-avatar
              :size="48"
              shape="square"
            >
              <template #icon>
                <BookOutlined />
              </template>
            </a-avatar>
            <a-typography-title
              :level="4"
              class="m-0"
            >
              {{ t('student_scores') }}
            </a-typography-title>
          </a-space>
        </template>

        <template #extra>
          <a-space wrap>
            <template v-if="activeClass">
              <PdfExporter
                :pdf-url="getExportUrl('pdf')"
                :show-drawer="true"
              />
              <PdfExporter
                :pdf-url="getExportUrl('xlsx')"
                :show-drawer="false"
              />
              <a-button @click="handleExport('csv')">
                <template #icon><FileTextOutlined /></template>
                CSV
              </a-button>
            </template>

            <Btn
              v-if="activeClass"
              @click="submit"
              :icon-name="SaveOutlined"
              :text="t('save_scores') || 'Save Scores'"
              gradient="primary"
              :loading="form.processing"
            />
          </a-space>
        </template>
      </PageHeader>

      <!-- Filters -->
      <a-card :bordered="false">
        <a-space
          wrap
          size="large"
        >
          <a-space>
            <CalendarOutlined />
            <a-select
              v-model:value="filters.academic_year_id"
              style="width: 220px"
              :placeholder="t('all_academic_years')"
              allow-clear
            >
              <a-select-option
                v-for="y in academicYears"
                :key="y.id"
                :value="y.id"
              >
                {{ y.name }}
              </a-select-option>
            </a-select>
          </a-space>

          <a-space>
            <SolutionOutlined />
            <a-select
              v-model:value="filters.semester_id"
              style="width: 200px"
              :placeholder="t('all_semesters')"
              allow-clear
            >
              <a-select-option
                v-for="s in semesters"
                :key="s.id"
                :value="s.id"
              >
                {{ s.name }}
              </a-select-option>
            </a-select>
          </a-space>
        </a-space>
      </a-card>

      <!-- Class Selection Grid -->
      <a-card
        :bordered="false"
        title="Class List"
      >
        <template v-if="classes.length">
          <a-row :gutter="[24, 24]">
            <a-col
              v-for="c in classes"
              :key="c.id"
              :xs="24"
              :md="12"
              :xl="6"
            >
              <a-card
                hoverable
                :class="{ 'active-curriculum': filters.curriculum_subject_id === c.id }"
                @click="filters.curriculum_subject_id = c.id"
              >
                <a-space
                  direction="vertical"
                  class="w-full"
                >
                  <div class="flex items-start justify-between">
                    <a-typography-text type="secondary">
                      {{ c.curriculum?.major_degree_level?.major?.name }}
                    </a-typography-text>
                    <a-tag color="processing">
                      Y{{ c.curriculum?.year_level }}
                    </a-tag>
                  </div>
                  <a-typography-title
                    :level="5"
                    class="m-0"
                  >
                    {{ c.subject?.name || t('unnamed_subject') }}
                  </a-typography-title>
                  <a-space
                    direction="vertical"
                    size="small"
                  >
                    <a-typography-text type="secondary">
                      Semester: {{ c.curriculum?.semester?.name }}
                    </a-typography-text>
                    <a-typography-text type="secondary">
                      Shift: {{ c.curriculum?.study_shift?.name }}
                    </a-typography-text>
                  </a-space>
                </a-space>
              </a-card>
            </a-col>
          </a-row>
        </template>
        <a-empty v-else />
      </a-card>

      <!-- Active Class Info -->
      <a-card
        v-if="activeClass"
        :bordered="false"
        title="Class Information"
      >
        <a-row :gutter="[24, 24]">
          <a-col :xs="12" :md="8" :xl="4">
            <a-statistic
              :title="t('academic_year')"
              :value="activeClass.curriculum?.academic_year?.name"
            />
          </a-col>
          <a-col :xs="12" :md="8" :xl="4">
            <a-statistic
              :title="t('semester')"
              :value="activeClass.curriculum?.semester?.name"
            />
          </a-col>
          <a-col :xs="12" :md="8" :xl="4">
            <a-statistic
              :title="t('generation')"
              :value="activeClass.curriculum?.generation?.name"
            />
          </a-col>
          <a-col :xs="12" :md="8" :xl="4">
            <a-statistic
              :title="t('major')"
              :value="activeClass.curriculum?.major_degree_level?.major?.name"
            />
          </a-col>
          <a-col :xs="12" :md="8" :xl="4">
            <a-statistic
              :title="t('study_shift')"
              :value="activeClass.curriculum?.study_shift?.name"
            />
          </a-col>
          <a-col :xs="12" :md="8" :xl="4">
            <a-statistic
              title="Year Level"
              :value="activeClass.curriculum?.year_level"
              prefix="Y"
            />
          </a-col>
        </a-row>
      </a-card>

      <!-- Empty State -->
      <a-empty
        v-if="!activeClass"
        :description="t('no_class_selected')"
      />

      <!-- Score Entry Table -->
      <a-card
        v-else
        :bordered="false"
      >
        <a-table
          :columns="columns"
          :data-source="students"
          :pagination="false"
          row-key="id"
          :scroll="{ x: 1000 }"
        >
          <template #bodyCell="{ column, record }">
            <template v-if="column.key === 'avatar'">
              <AvatarTable
                :avatar="record.avatar"
                :name="record.full_name"
                :is-online="activeUserIds.has(record.user_id)"
              />
            </template>

            <template v-else-if="column.key === 'full_name'">
              <a-typography-text strong>
                {{ record.full_name }}
              </a-typography-text>
            </template>

            <template v-else-if="column.key === 'code'">
              <a-typography-text type="secondary">
                {{ record.code }}
              </a-typography-text>
            </template>

            <template v-for="type in scoreTypes" :key="type.id">
              <template v-if="column.key === `type_${type.id}`">
                <a-input-number
                  v-model:value="form.scores[record.id][type.id]"
                  :min="0"
                  :max="type.max_score"
                  :step="0.01"
                  class="!w-full !rounded-lg"
                  placeholder="0.00"
                />
              </template>
            </template>

            <template v-if="column.key === 'total'">
              <a-typography-text strong class="!text-primary" :style="{ color: token.colorPrimary }">
                {{ calculateTotal(record.id) }}
              </a-typography-text>
            </template>
          </template>
        </a-table>
      </a-card>
    </a-space>
  </AuthenticatedLayout>
</template>

<style scoped>
:deep(.ant-card) {
  border-radius: 20px;
}

:deep(.ant-table-wrapper) {
  overflow: hidden;
}

:deep(.ant-input),
:deep(.ant-input-number),
:deep(.ant-select-selector) {
  border-radius: 12px !important;
}

.active-curriculum {
  border-color: v-bind('token.colorPrimary') !important;
  background-color: v-bind('token.colorPrimary + "08"') !important;
}

.active-curriculum :deep(.ant-typography) {
  color: v-bind('token.colorPrimary') !important;
}
</style>
