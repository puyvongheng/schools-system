<template>
            <!-- ── Compact Toolbar ── -->
            <PageHeader 
                :title="t('teacher')" 
            >
                <template #extra>
                        <a-select 
                            :value="filters.faculty_id ? Number(filters.faculty_id) : undefined" 
                            :placeholder="t('faculty') || 'Select Faculty'" 
                            style="width: 250px" 
                            allowClear 
                            show-search
                            option-filter-prop="label"
                            @change="v => go({ ...filters, faculty_id: v, page: 1 })"
                        >
                            <a-select-option v-for="f in faculties" :key="f.id" :value="f.id" :label="f.name">{{ f.name }}</a-select-option>
                        </a-select>

                    

                        <PdfExporter :pdfUrl="exportXlsUrl" :show-drawer="false" v-if="hasPermission('academic.teachers.view')" />
                        <PdfExporter :pdfUrl="exportPdfUrl" v-if="hasPermission('academic.teachers.view')" />

                        <a-button type="primary" @click="showImportModal = true" v-if="hasPermission('academic.teachers.create')">
                            <template #icon><UploadOutlined /></template>
                            Import Excel
                        </a-button>

                        <BtnCreate @click="openAddModal" :title="t('add_teacher')" v-if="hasPermission('academic.teachers.create')" />

     
                    <A_log :activities="activities" />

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

            <!-- Column Visibility Settings -->
            <Collapse>
                <div class="p-3 bg-slate-50/50 dark:bg-white/5 rounded-lg border border-gray-100 dark:border-white/10 mb-4">
                    <a-row :gutter="[16, 12]" align="middle">
                        <a-col v-for="(val, key) in visibleColumns" :key="key" :xs="24" :sm="12" :md="12" :lg="4">
                            <a-checkbox v-model:checked="visibleColumns[key]">
                                {{ getColumnLabel(key) }}
                            </a-checkbox>
                        </a-col>
                    </a-row>
                </div>
            </Collapse>

        <!-- ── Main Table ── -->
        <a-table
            :row-selection="rowSelection"
            :data-source="teachers.data"
            :columns="columns"
            row-key="id"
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
                     
                    />
                </template>

                <!-- Code -->
                <template v-if="column.key === 'code'">
                    <!-- <pre>
                        {{record}}
                    </pre> -->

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

                 
                    </div>
                </template>

                <!-- Gender -->
                <template v-if="column.key === 'gender'">
                    <span>{{ t(record.user_information?.gender) }}</span>
                </template>

                <!-- DOB -->
                <template v-if="column.key === 'dob'">
                        {{ record.user_information?.dob ? dayjs(record.user_information.dob).format('DD/MM/YYYY') : '-' }}
                </template>

                <!-- Position -->
                <template v-if="column.key === 'position'">
                    <a-select
                        v-if="hasPermission('academic.teachers.edit')"
                        :value="record.position"
                        style="width: 140px"
                        size="small"
                        :loading="updatingPositionId === record.id"
                        @change="val => handlePositionChange(record.id, val)"
                    >
                        <a-select-option value="teacher">{{ t('teacher') || 'Teacher' }}</a-select-option>
                        <a-select-option value="management">{{ t('management') || 'Management' }}</a-select-option>
                    </a-select>
                    <span v-else>{{ t(record.position) || record.position }}</span>
                </template>
                
                <!-- Faculty -->
                <template v-if="column.key === 'faculty'">
                    <div v-if="record.user_information?.user">
                        <div v-if="hasPermission('academic.teachers.edit')">
                            <span v-if="record.position === 'management'" class="text-xs text-amber-700 font-bold mr-1">
                                ថ្នាក់ដឹកនាំ :
                            </span>
                            <a-select
                                :value="record.user_information?.user?.faculty_id"
                                style="width: 180px"
                                size="small"
                                :loading="updatingFacultyId === record.id"
                                @change="val => handleFacultyChange(record.id, val)"
                                placeholder="ជ្រើសរើសមហាវិទ្យាល័យ"
                                allow-clear
                            >
                                <a-select-option v-for="f in faculties" :key="f.id" :value="f.id">
                                    {{ f.name }}
                                </a-select-option>
                            </a-select>

                        </div>


                        <div v-else>

                            <span v-if="record.position === 'management'" class="text-xs text-amber-700 font-bold mr-1">
                                ថ្នាក់ដឹកនាំ :
                            </span>
                            <a-tag v-if="record.user_information?.user?.faculty_id" color="purple" class="rounded-pill border-0">
                                {{ faculties.find(f => f.id === record.user_information.user.faculty_id)?.name }}
                            </a-tag>
                            <span v-else>—nouser</span>
                        </div>
                    </div>
                    <div v-else>
                        <span class="text-gray-400">—</span>
                    </div>
                </template>
                
                <!-- Department -->
                <template v-if="column.key === 'department'">
                    <div v-if="hasPermission('academic.teachers.edit')">
                        <span v-if="record.position === 'management'" class="text-xs text-amber-700 font-bold mr-1">
                            ថ្នាក់ដឹកនាំ :
                        </span>
                        <span v-else>
                            <span v-if="record.position !== 'management'" class="text-xs  font-bold mr-1">
                                ដេប៉ាតឺម៉ង់ :
                            </span>
                        </span>
                

                        <a-select
                            :value="record.departments_id"
                            style="width: 180px"
                            size="small"
                            :loading="updatingDepartmentId === record.id"
                            @change="val => handleDepartmentChange(record.id, val)"
                            placeholder="ជ្រើសរើសដេប៉ាតឺម៉ង់"
                            show-search
                            option-filter-prop="label"
                        >

                            <a-select-option v-for="d in filteredDepartmentsForRecord(record)" :key="d.id" :value="d.id" :label="d.name">
                                {{ d.name }}
                            </a-select-option>
                        </a-select>
                    </div>
                    <div v-else>
                        <a-tag v-if="record.department" color="blue" class="rounded-pill border-0">
                            {{ record.department.name }}
                        </a-tag>
                        <span v-else>—</span>
                    </div>
                </template>

                <!-- Account / Role -->
                <template v-if="column.key === 'role'">
                    <div v-if="record.user_information?.user">

                                    <a-typography-paragraph :copyable="{ tooltip: false }" class="m-0 d-inline-block">

                        {{ record.user_information?.user?.email }}
                        </a-typography-paragraph>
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
          
        </a-table>

        <!-- ── Modals & Drawers ── -->
        <TeacherFormModal v-model:open="isModalOpen" :teacher-data="editingTeacher" :departments="departments" />
        <TeacherLoginModal :open="showLoginModal" :teacher="selectedTeacher" @close="showLoginModal = false" @success="refreshData" />
        <SubjectModal :open="showSubjectModal" :teacherId="selectedTeacher?.id" @close="showSubjectModal = false" @success="refreshData" />
        <TeacherImportModal v-model:open="showImportModal" :departments="departments" :roles="roles" @success="refreshData" />
        <a-drawer v-model:open="showUserInfoDrawer" width="min(100vw, 900px)" :title="t('edit_user_info')">
            <UserInformationForm v-if="selectedUserInfoId" :user-information-id="selectedUserInfoId" mode="update" @cancel="showUserInfoDrawer = false" @updatesuccess="handleUserInfoSuccess" />
        </a-drawer>
        <a-drawer v-model:open="showAddressDrawer" width="600" title="Edit Teacher Address &amp; Location" destroy-on-close @close="selectedAddressUserInfoId = null" />

       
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

</template>

<script setup>
import { ref, computed, h, onMounted, onUnmounted } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { message } from 'ant-design-vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import AvatarTable from '@/Pages/components/AvatarTable.vue';
import Collapse from '@/Pages/components/Collapse.vue';

// Icons
import {
    SearchOutlined,
    FilterOutlined,
    UserAddOutlined,
  
    UndoOutlined,
    UploadOutlined,
    DownloadOutlined,
} from '@ant-design/icons-vue';
import { usePermission } from '@/Pages/Permissions/usePermission';
import PrintReportLayout from '../Evaluation/Reports/components/PrintReportLayout.vue';

const { hasPermission } = usePermission();
import A_log from '@/Pages/components/drawerActivity_log.vue'

// Page components
import TeacherFormModal    from './Partials/TeacherForm.vue';
import TeacherLoginModal   from './Partials/TeacherLoginModal.vue';
import SubjectModal        from './Partials/SubjectModal.vue';
import UserInformationForm from '@/Pages/Educational/UserInformation/Form.vue';
import PdfExporter from '@/Pages/components/PdfExporter.vue';
import TeacherImportModal  from './Partials/TeacherImportModal.vue';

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
    faculties: {
        type: Array,
        default: () => [],
    },
    roles: {
        type: Array,
        default: () => [],
    },
});

const isLoading             = ref(false);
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
const showImportModal       = ref(false);
const visibleColumns = ref({
    avatar: true,
    id: true,
    code: true,
    name: true,
    gender: true,
    dob: true,
    position: true,
    faculty: true,
    department: true,
    role: true,
    contact: true
});

const getColumnLabel = (key) => {
    const labels = {
        id: 'ID',
        avatar: 'Avatar',
        code: t('code') || 'Code',
        name: t('name') || 'Name',
        gender: t('gender') || 'Gender',
        dob: t('dob') || 'Date of Birth',
        position: t('position') || 'Position',
        faculty: t('faculty') || 'Faculty',
        department: t('department') || 'Department',
        role: t('account_role') || 'Account/Role',
        contact: t('contact') || 'Contact'
    };
    return labels[key] || key;
};

const columns = computed(() => [
    ...(visibleColumns.value.avatar ? [{ title: 'Avatar',              key: 'avatar',   align: 'center', width: 60 }] : []),
    ...(visibleColumns.value.id ? [{ title: 'ID',           dataIndex: 'id', key: 'id',       sorter: true, width: 70 }] : []),
    ...(visibleColumns.value.code ? [{ title: t('code'),      dataIndex: 'code', key: 'code',   sorter: true }] : []),
    ...(visibleColumns.value.name ? [{
        title: t('name'),
        key: 'name',
        sorter: true,
        customFilterDropdown: true,
        filteredValue: props.filters.search ? [props.filters.search] : null,
    }] : []),
    ...(visibleColumns.value.gender ? [{
        title: t('gender'),
        key: 'gender',
        sorter: true,
        filters: [
            { text: t('male'),   value: 'male' },
            { text: t('female'), value: 'female' },
        ],
        filteredValue: props.filters.gender ? [props.filters.gender] : null,
        filterMultiple: false,
    }] : []),
    ...(visibleColumns.value.dob ? [{
        title: t('dob') || 'Date of Birth',
        key: 'dob',
        sorter: true,
        width: 110
    }] : []),
    ...(visibleColumns.value.position ? [{
        title: t('position'),
        key: 'position',
        sorter: true,
        filters: [
            { text: t('teacher') || 'Teacher',              value: 'teacher' },
            { text: t('management') || 'Management',        value: 'management' },
        ],
        filteredValue: props.filters.position ? [props.filters.position] : null,
        filterMultiple: false,
    }] : []),
    ...(visibleColumns.value.faculty ? [{
        title: t('faculty') || 'Faculty',
        key: 'faculty',
        sorter: true,
        filters: props.faculties.map(f => ({ text: f.name, value: String(f.id) })),
        filteredValue: props.filters.faculty_id ? [String(props.filters.faculty_id)] : null,
        filterMultiple: false,
    }] : []),
    ...(visibleColumns.value.department ? [{
        title: t('department') || 'Department',
        key: 'department',
        sorter: true,
        filters: props.departments.map(f => ({ text: f.name, value: String(f.id) })),
        filteredValue: props.filters.departments_id ? [String(props.filters.departments_id)] : null,
        filterMultiple: false,
    }] : []),
    ...(visibleColumns.value.role ? [{ title: t('account_role'), key: 'role' }] : []),
    ...(visibleColumns.value.contact ? [{ title: t('contact'),      key: 'contact' }] : []),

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
    if (f.faculty_id)      params.append('faculty_id', f.faculty_id);
    return params.toString();
};
const exportPdfUrl = computed(() => `/teachers/export/pdf?${getExportParams()}`);
const exportXlsUrl = computed(() => `/teachers/export/excle?${getExportParams()}`);
const exportCsvUrl = computed(() => `/teachers/export/csv?${getExportParams()}`);

const go = (params = {}) => {
    router.get('/teachers', params, {
        preserveState:  true,
        preserveScroll: true,
        only:           ['teachers', 'stats', 'filters', 'departments', 'faculties'],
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
        faculty_id: tableFilters.faculty?.[0] ?? null,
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
        faculty_id: props.filters.faculty_id,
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

const updatingPositionId = ref(null);
const handlePositionChange = (id, newPosition) => {
    updatingPositionId.value = id;
    router.post(`/teachers/${id}/update-position`, { position: newPosition }, {
        preserveScroll: true,
        onSuccess: () => message.success(t('msg_op_success') || 'Position updated successfully'),
        onError: () => message.error(t('msg_op_failed') || 'Failed to update position'),
        onFinish: () => updatingPositionId.value = null
    });
};

const updatingFacultyId = ref(null);
const handleFacultyChange = (id, newFacultyId) => {
    updatingFacultyId.value = id;
    router.post(`/teachers/${id}/update-faculty`, { faculty_id: newFacultyId ?? null }, {
        preserveScroll: true,
        onSuccess: () => message.success(t('msg_op_success') || 'Faculty updated successfully'),
        onError: () => message.error(t('msg_op_failed') || 'Failed to update faculty'),
        onFinish: () => updatingFacultyId.value = null
    });
};

const updatingDepartmentId = ref(null);
const handleDepartmentChange = (id, newDeptId) => {
    updatingDepartmentId.value = id;
    router.post(`/teachers/${id}/update-department`, { department_id: newDeptId ?? null }, {
        preserveScroll: true,
        onSuccess: () => message.success(t('msg_op_success') || 'Department updated successfully'),
        onError: () => message.error(t('msg_op_failed') || 'Failed to update department'),
        onFinish: () => updatingDepartmentId.value = null
    });
};

const filteredDepartmentsForRecord = (record) => {
    const facultyId = record.department?.faculty_id;
    if (!facultyId) return props.departments;
    return props.departments.filter(d => d.faculty_id === facultyId);
};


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


<!-- 
update can change តូរនានទីគ្រុរ if not == teacher គាត់គីជា ថ្នាក់ដិននាំ
and update 

E:\laravel\laravel _vue\New folder\myapp\resources\js\Pages\teachers\DashboardTeacher.vue      can see  Evaluation form like student but itsee one form  if it not teacher and have   faculty_id it auto find form  faculty_id = teahder faculty_id  if teacher not  faculty_id   make get Department -id -> faculty_id    have faculty_id  got to find form no no form show panding form       if have show btn go to form and in form if excmapel teacher a have  in form     if teacher a go to form have self cannot input  score    but can you វាតតម្លែគ្រុរដទែលើលេងតែ ខ្លួន    and update auto create form management   for limit get form get teacher not តួនាទី =teacher and teacher have   faculty or 
Department 



, and update  E:\laravel\laravel _vue\New folder\myapp\resources\js\Pages\Educational\Student\Index.vue cna export xls form for admin can input data student and user  email and major ... and can import to system  no duplicate 



and update can upset calss excapel me have enfroment yeaer 2025 2026  sumer 1 year 4 when me clik btn uupad studnet == up me to  enfroment yeaer 2025 2026  sumer 2 year 4

clik agan == up to  

update in colom tbale this add comom emial  cna see email if have 




update E:\laravel\laravel _vue\New folder\myapp\resources\js\Pages\students\DashboardStudent.vue  excmaple me stuant  a  in 2025 2026 sumer 1 have 2 major make to show 2    desbord 






-->






