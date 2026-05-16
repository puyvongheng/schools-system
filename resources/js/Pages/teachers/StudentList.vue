<script setup>
import {
  reactive,
  watch,
  ref,
  onMounted,
  onUnmounted
} from 'vue'

import { useI18n } from 'vue-i18n'
import { router } from '@inertiajs/vue3'

import dayjs from 'dayjs'
import relativeTime from 'dayjs/plugin/relativeTime'

dayjs.extend(relativeTime)

import { theme } from 'ant-design-vue'
const { useToken } = theme
const { token } = useToken()

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import Btn from '@/Pages/components/buttons/Btn.vue'

import {
  TeamOutlined,
  SearchOutlined,
  CalendarOutlined,
  SolutionOutlined,
  PhoneOutlined,
  MailOutlined,
  ManOutlined,
  WomanOutlined,
  BookOutlined,
  DownloadOutlined,
  FileExcelOutlined,
  FileTextOutlined,
  FilePdfOutlined
} from '@ant-design/icons-vue'

const { t } = useI18n()

const props = defineProps({
  students: Object,
  classes: Array,
  activeClass: Object,
  academicYears: Array,
  semesters: Array,
  filters: Object
})

/* -------------------------------------------------------------------------- */
/*                                   Filters                                  */
/* -------------------------------------------------------------------------- */

const filters = reactive({
  curriculum_id: props.filters.curriculum_id
    ? Number(props.filters.curriculum_id)
    : props.classes[0]?.id || null,

  academic_year_id: props.filters.academic_year_id
    ? Number(props.filters.academic_year_id)
    : null,

  semester_id: props.filters.semester_id
    ? Number(props.filters.semester_id)
    : null,

  search: props.filters.search || ''
})

const handleFilter = () => {
  router.get(
    route('teachers.students'),
    filters,
    {
      preserveState: true,
      preserveScroll: true
    }
  )
}

watch(
  () => filters.curriculum_id,
  handleFilter
)

watch(
  () => [
    filters.academic_year_id,
    filters.semester_id
  ],
  () => {
    filters.curriculum_id = null
    handleFilter()
  }
)

let searchTimeout = null

watch(
  () => filters.search,
  () => {
    clearTimeout(searchTimeout)

    searchTimeout = setTimeout(() => {
      handleFilter()
    }, 500)
  }
)

/* -------------------------------------------------------------------------- */
/*                                   Export                                   */
/* -------------------------------------------------------------------------- */

const handleExport = format => {
  window.open(
    route('teachers.students.export', {
      ...filters,
      format
    }),
    '_blank'
  )
}

/* -------------------------------------------------------------------------- */
/*                               Online Presence                              */
/* -------------------------------------------------------------------------- */

const activeUserIds = ref(new Set())

onMounted(() => {
  if (window.Echo) {
    window.Echo.join('presence.online')
      .here(users => {
        users.forEach(u =>
          activeUserIds.value.add(u.id)
        )
      })
      .joining(user => {
        activeUserIds.value.add(user.id)
      })
      .leaving(user => {
        activeUserIds.value.delete(user.id)
      })
  }
})

onUnmounted(() => {
  if (window.Echo) {
    window.Echo.leave('presence.online')
  }
})

/* -------------------------------------------------------------------------- */
/*                                   Table                                    */
/* -------------------------------------------------------------------------- */

const columns = [
  {
    title: '',
    key: 'avatar',
    width: 70,
    fixed: 'left'
  },

  {
    title: t('name') || 'Name',
    key: 'full_name',
    width: 220,
    fixed: 'left'
  },

  {
    title: t('id_code'),
    dataIndex: 'code',
    key: 'code',
    width: 140
  },

  {
    title: t('gender'),
    key: 'gender',
    width: 120,
    align: 'center'
  },

  {
    title: t('contact_info'),
    key: 'contact',
    width: 260
  }
]
</script>

<template>
  <AuthenticatedLayout
    :header-title="t('my_students')"
  >
    <a-space
      direction="vertical"
      :size="24"
      class="w-full"
    >

      <!-- Header -->
      <PageHeader
        :title="
          t('student_directory_kh') ||
          'Student Directory'
        "
        :sub-title="
          activeClass
            ? `${activeClass.major_degree_level?.major?.name}
              (Y${activeClass.year_level})`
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
                <TeamOutlined />
              </template>
            </a-avatar>

            <a-typography-title
              :level="4"
              class="m-0"
            >
              {{ t('my_students') }}
            </a-typography-title>

          </a-space>

        </template>

        <template #extra>

          <a-space wrap>

            <!-- Export -->
            <a-dropdown v-if="activeClass">

              <a-button type="primary">
                <template #icon>
                  <DownloadOutlined />
                </template>

                Export
              </a-button>

              <template #overlay>
                <a-menu>

                  <a-menu-item
                    @click="
                      handleExport('xlsx')
                    "
                  >
                    <FileExcelOutlined />
                    Excel (.xlsx)
                  </a-menu-item>

                  <a-menu-item
                    @click="
                      handleExport('csv')
                    "
                  >
                    <FileTextOutlined />
                    CSV (.csv)
                  </a-menu-item>

                  <a-menu-item
                    @click="
                      handleExport('pdf')
                    "
                  >
                    <FilePdfOutlined />
                    PDF (.pdf)
                  </a-menu-item>

                </a-menu>
              </template>
            </a-dropdown>

            <!-- Search -->
            <a-input
              v-model:value="filters.search"
              :placeholder="
                t('search_students')
              "
              allow-clear
              style="width: 300px"
            >
              <template #prefix>
                <SearchOutlined />
              </template>
            </a-input>

          </a-space>

        </template>
      </PageHeader>

      <!-- Filters -->
      <a-card :bordered="false">

        <a-space
          wrap
          size="large"
        >

          <!-- Academic Year -->
          <a-space>

            <CalendarOutlined />

            <a-select
              v-model:value="
                filters.academic_year_id
              "
              style="width: 220px"
              :placeholder="
                t('all_academic_years')
              "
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

          <!-- Semester -->
          <a-space>

            <SolutionOutlined />

            <a-select
              v-model:value="
                filters.semester_id
              "
              style="width: 200px"
              :placeholder="
                t('all_semesters')
              "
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

      <!-- Curriculum List -->
      <a-card
        :bordered="false"
        title="Curriculum List"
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
                :class="{ 'active-curriculum': filters.curriculum_id === c.id }"
                @click="
                  filters.curriculum_id = c.id
                "
              >

                <a-space
                  direction="vertical"
                  class="w-full"
                >

                  <div
                    class="flex items-start justify-between"
                  >
                    <a-typography-text
                      type="secondary"
                    >
                      {{
                        c.major_degree_level?.major
                          ?.name
                      }}
                    </a-typography-text>

                    <a-tag color="processing">
                      Y{{ c.year_level }}
                    </a-tag>
                  </div>

                  <a-typography-title
                    :level="5"
                    class="m-0"
                  >
                    {{
                      c.name ||
                      t(
                        'unnamed_curriculum'
                      )
                    }}
                  </a-typography-title>

                  <a-space
                    direction="vertical"
                    size="small"
                  >

                    <a-typography-text
                      type="secondary"
                    >
                      Semester:
                      {{
                        c.semester?.name
                      }}
                    </a-typography-text>

                    <a-typography-text
                      type="secondary"
                    >
                      Shift:
                      {{
                        c.study_shift?.name
                      }}
                    </a-typography-text>

                  </a-space>

                </a-space>

              </a-card>

            </a-col>

          </a-row>

        </template>

        <a-empty v-else />

      </a-card>

      <!-- Active Curriculum -->
      <a-card
        v-if="activeClass"
        :bordered="false"
        title="Curriculum Information"
      >

        <a-row :gutter="[24, 24]">

          <a-col :xs="12" :md="8" :xl="4">
            <a-statistic
              :title="t('academic_year')"
              :value="
                activeClass.academic_year?.name
              "
            />
          </a-col>

          <a-col :xs="12" :md="8" :xl="4">
            <a-statistic
              :title="t('semester')"
              :value="
                activeClass.semester?.name
              "
            />
          </a-col>

          <a-col :xs="12" :md="8" :xl="4">
            <a-statistic
              :title="t('generation')"
              :value="
                activeClass.generation?.name
              "
            />
          </a-col>

          <a-col :xs="12" :md="8" :xl="4">
            <a-statistic
              :title="t('major')"
              :value="
                activeClass.major_degree_level
                  ?.major?.name
              "
            />
          </a-col>

          <a-col :xs="12" :md="8" :xl="4">
            <a-statistic
              :title="t('study_shift')"
              :value="
                activeClass.study_shift?.name
              "
            />
          </a-col>

          <a-col :xs="12" :md="8" :xl="4">
            <a-statistic
              title="Year Level"
              :value="activeClass.year_level"
              prefix="Y"
            />
          </a-col>

        </a-row>

      </a-card>

      <!-- Empty -->
      <a-empty
        v-if="!activeClass"
        :description="
          t('no_curriculum_selected')
        "
      />

      <!-- Students Table -->
      <a-card
        v-else
        :bordered="false"
      >

        <a-table
          :columns="columns"
          :data-source="students.data"
          :pagination="{
            total: students.total,
            current: students.current_page,
            pageSize: students.per_page,
            showSizeChanger: false
          }"
          row-key="id"
          scroll="{ x: 1000 }"
          @change="
            pag =>
              router.get(
                route('teachers.students'),
                {
                  ...filters,
                  page: pag.current
                },
                {
                  preserveState: true
                }
              )
          "
        >

          <template
            #bodyCell="{
              column,
              record
            }"
          >

            <!-- Avatar -->
            <template
              v-if="
                column.key === 'avatar'
              "
            >

              <AvatarTable
                :avatar="
                  record.user_information
                    ?.avatar
                "
                :name="
                  record.user_information
                    ?.full_name
                "
                :is-online="
                  activeUserIds.has(
                    record.user_information
                      ?.user_id
                  )
                "
              />

            </template>

            <!-- Name -->
            <template
              v-else-if="
                column.key ===
                'full_name'
              "
            >

              <a-space
                direction="vertical"
                :size="0"
              >

                <a-typography-text strong>
                  {{
                    record.user_information
                      ?.full_name
                  }}
                </a-typography-text>

                <a-typography-text
                  type="secondary"
                >
                  {{
                    record.user_information
                      ?.latin_full_name
                  }}
                </a-typography-text>

              </a-space>

            </template>

            <!-- Gender -->
            <template
              v-else-if="
                column.key === 'gender'
              "
            >

              <a-tag
                :color="
                  record.user_information
                    ?.gender ===
                  'female'
                    ? 'pink'
                    : 'blue'
                "
              >

                <template #icon>

                  <WomanOutlined
                    v-if="
                      record.user_information
                        ?.gender ===
                      'female'
                    "
                  />

                  <ManOutlined v-else />

                </template>

                {{
                  record.user_information
                    ?.gender ===
                  'female'
                    ? 'Female'
                    : 'Male'
                }}

              </a-tag>

            </template>

            <!-- Contact -->
            <template
              v-else-if="
                column.key === 'contact'
              "
            >

              <a-space
                direction="vertical"
                :size="4"
              >

                <a-space
                  v-if="
                    record.user_information
                      ?.phone
                  "
                  size="small"
                >

                  <PhoneOutlined />

                  <span>
                    {{
                      record.user_information
                        .phone
                    }}
                  </span>

                </a-space>

                <a-space
                  v-if="
                    record.user_information
                      ?.email
                  "
                  size="small"
                >

                  <MailOutlined />

                  <span>
                    {{
                      record.user_information
                        .email
                    }}
                  </span>

                </a-space>

              </a-space>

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