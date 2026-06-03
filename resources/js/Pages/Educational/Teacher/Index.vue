<template>
    <AuthenticatedLayout :header-title="t('teachers')">
        <div class="no-print">
            <!-- ── Compact Toolbar ── -->
            <PageHeader 
                :title="t('teachers')" 
                :subTitle="trashedFilter ? t('trash') : t('manage_teacher_staff')"
            >
                <template #extra>
                    <a-space wrap class="mb-3 md:mb-0">
                        <BtnCreate @click="openAddModal" :title="t('add_teacher')" v-if="hasPermission('academic.teachers.create')" />
            
                        <a-button @click="isDisplayModal = true">
                            <template #icon><ControlOutlined /></template>
                        </a-button>

                    
     
                        <BtnActivity @click="activityDrawer = true" v-if="hasPermission('system.activitylogs.view')" />
                    </a-space>
                </template>
            </PageHeader>

            <!-- ── Bulk-delete alert ── -->
            <a-alert v-if="selectedRowKeys.length > 0" type="warning" show-icon class="mb-3">
                <template #message>
                    <a-space>
                        <span>{{ selectedRowKeys.length }} {{ t('selected') }}</span>
                        <a-popconfirm
                            v-if="hasPermission('academic.teachers.delete')"
                            :title="t('msg_bulk_delete_confirm')"
                            :ok-text="t('yes')"
                            :cancel-text="t('no')"
                            @confirm="handleBulkDelete"
                        >
                            <a-button type="primary" danger size="small">{{ t('delete_selected') }}</a-button>
                        </a-popconfirm>
                        <a-button size="small" @click="selectedRowKeys = []">{{ t('cancel') }}</a-button>
                    </a-space>
                </template>
            </a-alert>

        <!-- ── Main Table ── -->
        <a-table
            :row-selection="rowSelection"
            :data-source="teachers.data"
            :columns="columns"
            row-key="id"
            size="small"
            bordered
            :scroll="{ x: 'max-content' }"
            :pagination="paginationConfig"
            :loading="isLoading"
            @change="handleTableChange"
        >
            <!-- Blue column title when filter is active -->
            <template #headerCell="{ column }">
                <span v-if="column.key === 'name' && filters.search" style="color: #1890ff">
                    {{ column.title }}
                </span>
                <span v-else-if="column.key === 'position' && filters.position" style="color: #1890ff">
                    {{ column.title }}
                </span>
                <span v-else-if="column.key === 'gender' && filters.gender" style="color: #1890ff">
                    {{ column.title }}
                </span>
            </template>

            <!-- ── Custom Search Dropdown (Name / Code / Phone) ── -->
            <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                <div style="padding: 8px">
                    <a-input
                        ref="searchInput"
                        :placeholder="t('ph_search_teacher')"
                        :value="selectedKeys[0]"
                        style="width: 210px; margin-bottom: 8px; display: block"
                        @change="e => setSelectedKeys(e.target.value ? [e.target.value] : [])"
                        @pressEnter="handleSearchCustom(selectedKeys, confirm)"
                    />
                    <a-button
                        type="primary"
                        size="small"
                        style="width: 90px; margin-right: 8px"
                        @click="handleSearchCustom(selectedKeys, confirm)"
                    >
                        <template #icon><SearchOutlined /></template>
                        {{ t('search') }}
                    </a-button>
                    <a-button size="small" style="width: 90px" @click="handleReset(clearFilters, confirm)">
                        {{ t('reset') }}
                    </a-button>
                </div>
            </template>

            <!-- ── Filter Icons ── -->
            <template #customFilterIcon="{ filtered, column }">
                <search-outlined
                    v-if="column.key === 'name'"
                    :style="{ color: filtered ? '#108ee9' : undefined }"
                />
                <filter-outlined
                    v-else-if="['position', 'gender', 'department'].includes(column.key)"
                    :style="{ color: filtered ? '#108ee9' : undefined }"
                />
            </template>

            <!-- ── Body Cells ── -->
            <template #bodyCell="{ column, record }">
                <!-- Avatar -->
                <template v-if="column.key === 'avatar'">
                    <AvatarTable 
                        :avatar="record.user_information?.avatar" 
                        :name="record.user_information?.first_name + ' ' + record.user_information?.last_name"
                        :is-online="activeUserIds.has(record.user_information?.user_id)"
                        :last-seen-at="record.last_seen_at"
                     
                    />
                </template>

                <!-- Code -->
                <template v-if="column.key === 'code'">
                    <a-typography-text strong>{{ record.code }}</a-typography-text>
                </template>

                <!-- Name with search highlight and online status -->
                <template v-if="column.key === 'name'">
                    <div class="flex flex-col">
                        <div class="flex items-center gap-2">
                            <a-typography-text strong>
                                <template v-if="filters.search">
                                    <template
                                        v-for="(fragment, i) in `${record.user_information?.last_name} ${record.user_information?.first_name}`
                                            .trim()
                                            .split(new RegExp(`(?<=${filters.search})|(?=${filters.search})`, 'i'))"
                                        :key="i"
                                    >
                                        <mark
                                            v-if="fragment.toLowerCase() === filters.search.toLowerCase()"
                                            style="background-color: #ffc069; padding: 0"
                                        >{{ fragment }}</mark>
                                        <template v-else>{{ fragment }}</template>
                                    </template>
                                </template>
                                <template v-else>
                                    {{ record.user_information?.last_name }} {{ record.user_information?.first_name }}
                                </template>
                            </a-typography-text>

                            <a-tooltip v-if="activeUserIds.has(record.user_information?.user_id)" :title="t('user_is_online')">
                                <a-tag color="success" class="!border-none !bg-emerald-500/10 !text-emerald-600 !px-1.5 !rounded-full !text-[8px] font-black uppercase">
                                    <template #icon><span class="inline-block w-1 h-1 rounded-full bg-emerald-500 animate-pulse mr-1"></span></template>
                                    Online
                                </a-tag>
                            </a-tooltip>
                        </div>

                        <!-- Last Active Tag for Teachers -->
                        <template v-if="!activeUserIds.has(record.user_information?.user_id) && record.last_seen_at">
                            <a-tag :bordered="false" class="!bg-slate-100 dark:!bg-white/5 !text-slate-500 !px-1.5 !rounded-full !text-[8px] font-medium w-fit mt-0.5">
                                <template #icon><span class="inline-block w-1 h-1 rounded-full bg-slate-400 mr-1"></span></template>
                                {{ t('active') || 'Active' }} {{ dayjs(record.last_seen_at).fromNow() }}
                                <span v-show="false">{{ currentTime }}</span>
                            </a-tag>
                        </template>
                    </div>
                </template>

                <!-- Gender -->
                <template v-if="column.key === 'gender'">
                    <span>{{ t(record.user_information?.gender) }}</span>
                </template>

                <!-- DOB -->
                <template v-if="column.key === 'dob'">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                        {{ record.user_information?.dob ? dayjs(record.user_information.dob).format('DD/MM/YYYY') : '-' }}
                    </span>
                </template>

                <!-- Position -->
                <template v-if="column.key === 'position'">
                    {{ t(record.position) }}
                </template>
                
                <!-- Department -->
                <template v-if="column.key === 'department'">
                    <a-tag v-if="record.department" color="blue" class="rounded-pill border-0">
                        {{ record.department.name }}
                    </a-tag>
                    <span v-else class="text-muted small italic">N/A</span>
                </template>

                <!-- Account / Role -->
                <template v-if="column.key === 'role'">
                    <div v-if="record.user_information?.user">
                        <div>{{ record.user_information?.user?.email }}</div>
                        <a-space :size="[0, 4]" wrap style="margin-top: 4px;">
                            <a-tag
                                v-for="role in record.user_information.user.roles"
                                :key="role.id"
                                :color="role.name === 'Super-Admin' ? 'red' : 'green'"
                            >
                                {{ role.name }}
                            </a-tag>
                        </a-space>
                    </div>
                    <div v-else>
                        <a-button type="dashed" size="small" @click="openLoginModal(record)" v-if="hasPermission('academic.teachers.edit')">
                            <UserAddOutlined /> Create Login
                        </a-button>
                    </div>
                </template>

                <template v-if="column.key === 'expiry'">
                    <a-tag color="orange">
                        {{ 30 - dayjs().diff(dayjs(record.deleted_at), 'day') }} {{ t('days_left') }}
                    </a-tag>
                </template>

                <template v-if="column.key === 'contact'">
                    <div v-if="record.user_information?.phone">
                        {{ record.user_information.phone }}
                    </div>
                </template>

                <!-- Actions -->
                <template v-if="column.key === 'actions'">
               
                        <a-space v-if="hasPermission(['academic.teachers.view', 'academic.teachers.edit', 'academic.teachers.delete'])">
                                <template v-if="record.deleted_at">
                                    <a-tooltip :title="t('restore')" v-if="hasPermission('academic.teachers.delete')">
                                        <a-button type="primary" size="small" @click="restore(record.id)" :loading="restoreLoadingId === record.id">
                                            <template #icon><UndoOutlined /></template>
                                        </a-button>
                                    </a-tooltip>
                                    <a-popconfirm
                                        v-if="hasPermission('academic.teachers.delete')"
                                        :title="t('delete_permanent_msg')"
                                        @confirm="deleteTeacher(record.id)"
                                    >
                                        <BtnDelete />
                                    </a-popconfirm>
                                </template>
                                <template v-else>

                                        <BtnEdit @click="openEditModal(record)" v-if="hasPermission('academic.teachers.edit')" />
                                        <Link :href="`/teachers/${record.id}`"  v-if="hasPermission('academic.teachers.view')">
                                            <BtnView />
                                        </Link>
                                    <a-popconfirm
                                        v-if="hasPermission('academic.teachers.delete')"
                                        :title="t('delete_teacher_msg')"
                                        :ok-text="t('yes')"
                                        :cancel-text="t('no')"
                                        @confirm="deleteTeacher(record.id)"
                                    >
                                        <BtnDelete />
                                    </a-popconfirm>
                                </template>
                            </a-space>
                            
                </template>
            </template>
            <template #summary>
                <a-table-summary fixed>
                    <a-table-summary-row class="bg-slate-50 dark:bg-slate-800/50">
                        <a-table-summary-cell :index="0" :col-span="3" class="text-right">
                            <a-typography-text strong>{{ t('summary') || 'Summary' }}:</a-typography-text>
                        </a-table-summary-cell>
                        <a-table-summary-cell :index="1" :col-span="4">
                            <a-space size="large">
                                <a-typography-text strong class="text-indigo-600">{{ t('total_teachers') || 'Total Teachers' }}: {{ stats.total }}</a-typography-text>
                                <a-typography-text class="text-blue-600">({{ t('male') || 'M' }}: {{ stats.male }}</a-typography-text>
                                <a-typography-text class="text-pink-600">{{ t('female') || 'F' }}: {{ stats.female }})</a-typography-text>
                            </a-space>
                        </a-table-summary-cell>
                        <a-table-summary-cell :index="2" :col-span="5">
                            <a-typography-text strong class="text-emerald-600">{{ t('total_departments') || 'Total Departments' }}: {{ departments.length }}</a-typography-text>
                        </a-table-summary-cell>
                    </a-table-summary-row>
                </a-table-summary>
            </template>
        </a-table>

        <!-- ── Modals & Drawers ── -->
        <TeacherFormModal v-model:open="isModalOpen" :teacher-data="editingTeacher" :departments="departments" />
        <TeacherLoginModal :open="showLoginModal" :teacher="selectedTeacher" @close="showLoginModal = false" @success="refreshData" />
        <SubjectModal :open="showSubjectModal" :teacherId="selectedTeacher?.id" @close="showSubjectModal = false" @success="refreshData" />
        <a-drawer v-model:open="showUserInfoDrawer" width="min(100vw, 900px)" :title="t('edit_user_info')">
            <UserInformationForm v-if="selectedUserInfoId" :user-information-id="selectedUserInfoId" mode="update" @cancel="showUserInfoDrawer = false" @updatesuccess="handleUserInfoSuccess" />
        </a-drawer>
        <a-drawer v-model:open="showAddressDrawer" width="600" title="Edit Teacher Address &amp; Location" destroy-on-close @close="selectedAddressUserInfoId = null" />

        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            :title="t('teachers_activity_log_title')"
            placement="right"
            :width="480"
            v-model:open="activityDrawer"
        >
            <ActivityTimeline :activities="activities" :empty-text="t('no_activity')" />
        </a-drawer>

        <!-- ── MODAL: Display Settings ── -->
        <a-modal
            :title="t('settings')"
            v-model:open="isDisplayModal"
            :footer="null"
        >
            <a-space direction="vertical" :size="16" style="width: 100%">
                <a-row :gutter="[8, 8]">
                    <a-col :span="8">
                        <PdfExporter :pdfUrl="exportXlsUrl" :show-drawer="false">
                            <template #button-label><span>Excel</span></template>
                        </PdfExporter>
                    </a-col>
                    <a-col :span="8">
                        <PdfExporter :pdfUrl="exportCsvUrl" :show-drawer="false">
                            <template #button-label><span>CSV</span></template>
                        </PdfExporter>
                    </a-col>
                    <a-col :span="8">
                        <PdfExporter :pdfUrl="exportPdfUrl">
                            <template #button-label><span>PDF</span></template>
                        </PdfExporter>
                    </a-col>
                </a-row>

                <a-divider />
                <a-switch
                    v-model:checked="trashedFilter"
                    :checked-children="t('trash')"
                    :un-checked-children="t('no_trash')"
                    @change="handleTrashToggle"
                />
            </a-space>
        </a-modal>
        </div>

        <!-- DEDICATED PRINT LAYOUT (only shows when printing) -->
        <PrintReportLayout
            title="បញ្ជីរាយនាមសាស្ត្រាចារ្យ និងបុគ្គលិកអប់រំ (Academic Faculty & Staff Directory)"
            :sub-title="[
                filters.gender ? `ភេទ៖ ${t(filters.gender)}` : '',
                filters.position ? `តួនាទី៖ ${t(filters.position)}` : '',
                filters.departments_id ? `ដេប៉ាតឺម៉ង់៖ ${selectedDepartmentName}` : ''
            ].filter(Boolean).join(' | ')"
            :department-name="''"
        >
            <div class="print-section mb-12">
                <table class="print-table w-full">
                    <thead>
                        <tr>
                            <th style="width: 50px;">ល.រ</th>
                            <th style="width: 100px;">អត្តលេខ</th>
                            <th>គោត្តនាម-នាមខ្លួន</th>
                            <th style="width: 70px;">ភេទ</th>
                            <th style="width: 120px;">ថ្ងៃខែឆ្នាំកំណើត</th>
                            <th style="width: 150px;">តួនាទី/ឋានៈ</th>
                            <th>ដេប៉ាតឺម៉ង់</th>
                            <th>គណនីអ៊ីមែល</th>
                            <th style="width: 120px;">លេខទូរស័ព្ទ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(teacher, index) in teachers.data" :key="teacher.id">
                            <td class="text-center">{{ index + 1 }}</td>
                            <td class="text-center font-bold">{{ teacher.code }}</td>
                            <td class="font-bold">{{ teacher.user_information?.last_name }} {{ teacher.user_information?.first_name }}</td>
                            <td class="text-center">{{ t(teacher.user_information?.gender) }}</td>
                            <td class="text-center">
                                {{ teacher.user_information?.dob ? dayjs(teacher.user_information.dob).format('DD/MM/YYYY') : '—' }}
                            </td>
                            <td class="text-center font-medium">{{ t(teacher.position) }}</td>
                            <td class="text-center">{{ teacher.department ? teacher.department.name : '—' }}</td>
                            <td>{{ teacher.user_information?.user?.email || '—' }}</td>
                            <td class="text-center">{{ teacher.user_information?.phone || '—' }}</td>
                        </tr>
                        <tr v-if="teachers.data.length === 0">
                            <td colspan="9" class="text-center py-4 text-slate-400">គ្មានទិន្នន័យ</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </PrintReportLayout>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed, h, onMounted, onUnmounted } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { message } from 'ant-design-vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import AvatarTable from '@/Pages/components/AvatarTable.vue';

// Icons
import {
    SearchOutlined,
    FilterOutlined,
    UserAddOutlined,
    ClockCircleOutlined,
    MoreOutlined,
    ControlOutlined,
    UndoOutlined,
    PrinterOutlined,
} from '@ant-design/icons-vue';
import { usePermission } from '@/Pages/Permissions/usePermission';
import PrintReportLayout from '../Evaluation/Reports/components/PrintReportLayout.vue';

const { hasPermission } = usePermission();

// Page components
import TeacherFormModal    from './Partials/TeacherForm.vue';
import TeacherLoginModal   from './Partials/TeacherLoginModal.vue';
import SubjectModal        from './Partials/SubjectModal.vue';
import UserInformationForm from '@/Pages/Educational/UserInformation/Form.vue';
import PdfExporter from '@/Pages/components/PdfExporter.vue';
import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue';
import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue';

const { t } = useI18n();

const props = defineProps({
    teachers:    Object,
    filters:     Object,
    stats: {
        type:    Object,
        default: () => ({ total: 0, male: 0, female: 0 }),
    },
    activities: {
        type: Array,
        default: () => [],
    },
    departments: {
        type: Array,
        default: () => [],
    },
});

const isLoading             = ref(false);
const activityDrawer        = ref(false);
const searchInput           = ref(null);
const selectedRowKeys       = ref([]);
const isModalOpen           = ref(false);
const isDisplayModal       = ref(false);
const editingTeacher        = ref(null);
const restoreLoadingId      = ref(null);
const trashedFilter         = ref(props.filters?.trashed === 'true');
const showLoginModal        = ref(false);
const showSubjectModal      = ref(false);
const selectedTeacher       = ref(null);
const showUserInfoDrawer    = ref(false);
const selectedUserInfoId    = ref(null);
const showAddressDrawer     = ref(false);
const selectedAddressUserInfoId = ref(null);

const columns = computed(() => [
    { title: '',              key: 'avatar',   align: 'center', width: 60 },
    { title: 'ID',           dataIndex: 'id', key: 'id',       sorter: true, width: 70 },
    { title: t('code'),      dataIndex: 'code', key: 'code',   sorter: true },
    {
        title: t('name'),
        key: 'name',
        sorter: true,
        customFilterDropdown: true,
        filteredValue: props.filters.search ? [props.filters.search] : null,
    },
    {
        title: t('gender'),
        key: 'gender',
        sorter: true,
        filters: [
            { text: t('male'),   value: 'male' },
            { text: t('female'), value: 'female' },
        ],
        filteredValue: props.filters.gender ? [props.filters.gender] : null,
        filterMultiple: false,
    },
    {
        title: t('dob') || 'Date of Birth',
        key: 'dob',
        sorter: true,
        width: 110
    },
    {
        title: t('position'),
        key: 'position',
        sorter: true,
        filters: [
            { text: t('teacher'),            value: 'teacher' },
            { text: t('principal'),          value: 'principal' },
            { text: t('head_of_department'), value: 'head_of_department' },
            { text: t('vice_principal'),     value: 'vice_principal' },
        ],
        filteredValue: props.filters.position ? [props.filters.position] : null,
        filterMultiple: false,
    },
    {
        title: t('department') || 'Department',
        key: 'department',
        sorter: true,
        filters: props.departments.map(f => ({ text: f.name, value: String(f.id) })),
        filteredValue: props.filters.departments_id ? [String(props.filters.departments_id)] : null,
        filterMultiple: false,
    },
    { title: t('account_role'), key: 'role' },
    { title: t('contact'),      key: 'contact' },
    ...(trashedFilter.value ? [{
        title: t('expires_in'),
        key: 'expiry',
        width: 120,
    }] : []),
    ...(hasPermission(['academic.teachers.view', 'academic.teachers.edit', 'academic.teachers.delete']) ? [{
        title: t('actions'),
        key: 'actions',
        fixed: 'right',
        align: 'center'
    }] : []),
]);

const paginationConfig = computed(() => ({
    total:           props.teachers.total,
    current:         props.teachers.current_page,
    pageSize:        props.teachers.per_page,
    showSizeChanger: true,
    pageSizeOptions: ['10', '20', '50', '100'],
    showTotal: (total) => {
        const { male, female } = props.stats;
        return h('span', [
            `${t('total')}: ${total} (${t('male_short')}: ${male}, ${t('female_short')}: ${female})`,
            selectedRowKeys.value.length > 0 ? ` | ${t('selected')}: ${selectedRowKeys.value.length}` : '',
        ]);
    },
}));

const rowSelection = computed(() => ({
    selectedRowKeys: selectedRowKeys.value,
    onChange: (keys) => (selectedRowKeys.value = keys),
}));

const getExportParams = () => {
    const params = new URLSearchParams();
    const f = props.filters;
    if (f.search)     params.append('search',     f.search);
    if (f.position)   params.append('position',   f.position);
    if (f.subject_id) params.append('subject_id', f.subject_id);
    if (f.gender)     params.append('gender',     f.gender);
    if (f.departments_id)  params.append('departments_id', f.departments_id);
    return params.toString();
};
const exportPdfUrl = computed(() => `/teachers/export/pdf?${getExportParams()}`);
const exportXlsUrl = computed(() => `/teachers/export/excle?${getExportParams()}`);
const exportCsvUrl = computed(() => `/teachers/export/csv?${getExportParams()}`);

const go = (params = {}) => {
    router.get('/teachers', params, {
        preserveState:  true,
        preserveScroll: true,
        only:           ['teachers', 'stats', 'filters', 'departments'],
        onStart:  () => (isLoading.value = true),
        onFinish: () => (isLoading.value = false),
    });
};

const handleSearchCustom = (selectedKeys, confirm) => {
    confirm();
    go({
        ...props.filters,
        search:     selectedKeys[0] ?? null,
        page: 1
    });
};

const handleReset = (clearFilters, confirm) => {
    clearFilters();
    confirm();
    go({
        ...props.filters,
        search:     null,
        page: 1
    });
};

const handleTableChange = (pagination, tableFilters, sorter) => {
    go({
        page:       pagination.current,
        per_page:   pagination.pageSize,
        search:     props.filters.search ?? null,
        position:   tableFilters.position?.[0]  ?? null,
        subject_id: tableFilters.subjects?.[0]  ?? null,
        gender:     tableFilters.gender?.[0]    ?? null,
        departments_id: tableFilters.department?.[0]   ?? null,
        sort_field: sorter.field ?? null,
        sort_order: sorter.order === 'ascend' ? 'asc' : sorter.order === 'descend' ? 'desc' : null,
    });
};

const refreshData = () => {
    go({
        page:       paginationConfig.value.current,
        per_page:   paginationConfig.value.pageSize,
        search:     props.filters.search,
        position:   props.filters.position,
        subject_id: props.filters.subject_id,
        gender:     props.filters.gender,
        departments_id: props.filters.departments_id,
        trashed:    trashedFilter.value,
    });
};

const handleTrashToggle = (checked) => {
    go({
        ...props.filters,
        trashed: checked
    })
}

const openAddModal  = () => { editingTeacher.value = null; isModalOpen.value = true; };
const openEditModal = (record) => { editingTeacher.value = record; isModalOpen.value = true; };
const openLoginModal = (record) => { selectedTeacher.value = record; showLoginModal.value = true; };


const handleUserInfoSuccess = () => {
    showUserInfoDrawer.value = false;
    refreshData();
};

const deleteTeacher = (id) => {
    router.delete(`/teachers/${id}`, {
        onSuccess: () => {
            message.success(t('msg_teacher_deleted'));
            if (props.teachers.data.length === 1 && props.teachers.current_page > 1) {
                go({ page: props.teachers.current_page - 1, per_page: paginationConfig.value.pageSize });
            }
        },
        onError: () => message.error(t('msg_op_failed')),
    });
};

const handleBulkDelete = () => {
    router.post('/teachers/bulk-delete', { ids: selectedRowKeys.value }, {
        onSuccess: () => {
            message.success(t('msg_op_success'));
            selectedRowKeys.value = [];
        },
        onError: () => message.error(t('msg_op_failed')),
    });
};

const restore = (id) => {
    restoreLoadingId.value = id
    router.post(`/teachers/${id}/restore`, {}, {
        onSuccess: () => message.success(t('msg_restore_success')),
        onError:   () => message.error(t('msg_restore_failed')),
        onFinish:  () => restoreLoadingId.value = null
    })
}

import dayjs from 'dayjs'
import relativeTime from 'dayjs/plugin/relativeTime'
dayjs.extend(relativeTime)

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

const selectedDepartmentName = computed(() => {
  const item = props.departments?.find(f => Number(f.id) === Number(props.filters.departments_id));
  return item ? item.name : '';
});

const handlePrint = () => {
  window.print();
};
</script>







