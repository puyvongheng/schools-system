<template>
    <AuthenticatedLayout :header-title="t('teachers')">

        <!-- ── Compact Toolbar ── -->
        <a-page-header
            :title="t('teachers')"
            :sub-title="t('manage_teacher_staff')"
            class="responsive-header"
            style="padding: 0 0 16px 0;"
        >
            <template #extra>
                <a-space wrap class="mb-3 md:mb-0">
                    <BtnCreate @click="openAddModal" :title="t('add_teacher')" />

                    <PdfExporter :pdfUrl="exportPdfUrl">
                        <template #button-label><span>PDF</span></template>
                    </PdfExporter>

                    <PdfExporter :pdfUrl="exportXlsUrl" :show-drawer="false">
                        <template #button-label><span>Excel</span></template>
                    </PdfExporter>

                    <PdfExporter :pdfUrl="exportCsvUrl" :show-drawer="false">
                        <template #button-label><span>CSV</span></template>
                    </PdfExporter>

                    <a-divider type="vertical" class="hidden md:inline-block" />

                    <Link :href="route('teachers.subject.index')">
                        <a-button type="primary" ghost>
                            <BookOutlined /> {{ t('subject_control') }}
                        </a-button>
                    </Link>

                    <Link :href="route('teachers.teaching-time.index')">
                        <a-button type="primary" ghost>
                            <ClockCircleOutlined /> {{ t('teaching_time_control') }}
                        </a-button>
                    </Link>
                </a-space>
            </template>
        </a-page-header>

        

        <!-- ── Bulk-delete alert ── -->
        <a-alert
            v-if="selectedRowKeys.length > 0"
            type="warning"
            show-icon
            class="mb-3"
        >
            <template #message>
                <a-space>
                    <span>{{ selectedRowKeys.length }} {{ t('selected') }}</span>
                    <a-popconfirm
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
                    v-else-if="['position','gender'].includes(column.key)"
                    :style="{ color: filtered ? '#108ee9' : undefined }"
                />
            </template>

            <!-- ── Body Cells ── -->
            <template #bodyCell="{ column, record }">

                <!-- Avatar -->
                <template v-if="column.key === 'avatar'">
                    <a-image
                        v-if="record.user_information?.avatar"
                        :src="`/storage/${record.user_information.avatar}`"
                        :width="46"
                        style="border-radius: 4px; aspect-ratio: 1/1; object-fit: cover;"
                    />
                    <a-avatar
                        v-else
                        shape="square"
                        :size="46"
                        style="background-color: #1890ff"
                    >
                        {{ record.user_information?.first_name?.charAt(0).toUpperCase() }}
                    </a-avatar>
                </template>

                <!-- Code -->
                <template v-if="column.key === 'code'">
                    <a-typography-text strong>{{ record.code }}</a-typography-text>
                </template>

                <!-- Name with search highlight -->
                <template v-if="column.key === 'name'">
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
                </template>

                <!-- Gender -->
                <template v-if="column.key === 'gender'">
                    <span>{{ t(record.user_information?.gender) }}</span>
                </template>

                <!-- Position -->
                <template v-if="column.key === 'position'">
                    {{ t(record.position) }}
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
                        <a-button type="dashed" size="small" @click="openLoginModal(record)">
                            <UserAddOutlined /> Create Login
                        </a-button>
                    </div>
                </template>

                <!-- Contact -->
                <template v-if="column.key === 'contact'">
                    <div v-if="record.user_information?.phone">
                        {{ record.user_information.phone }}
                    </div>
                </template>

                <!-- Actions -->
                <template v-if="column.key === 'actions'">
                    <a-row justify="end">
                        <!-- Mobile: dropdown -->
                        <a-col :xs="24" :md="0">
                            <a-dropdown :trigger="['click']">
                                <a-button type="text">
                                    <template #icon><MoreOutlined /></template>
                                </a-button>
                                <template #overlay>
                                    <a-menu>
                                        <a-menu-item key="assign-subjects" @click="openSubjectModal(record)">
                                            <BookOutlined /> {{ t('assign_subjects') }}
                                        </a-menu-item>
                                        <a-menu-item key="edit-info" @click="openEditUserInformation(record.user_information?.id)">
                                            <BtnEdit size="small" /> {{ t('edit_user_info') }}
                                        </a-menu-item>
                                        <a-menu-item key="edit-teacher" @click="openEditModal(record)">
                                            <BtnEdit size="small" /> {{ t('edit_teacher') }}
                                        </a-menu-item>
                                        <a-menu-item key="view">
                                            <Link :href="`/teachers/${record.id}`">
                                                <BtnView size="small" /> {{ t('view_teacher') }}
                                            </Link>
                                        </a-menu-item>
                                        <a-menu-divider />
                                        <a-menu-item key="delete" danger>
                                            <a-popconfirm
                                                :title="t('delete_teacher_msg')"
                                                :ok-text="t('yes')"
                                                :cancel-text="t('no')"
                                                @confirm="deleteTeacher(record.id)"
                                            >
                                                <div style="display: flex; align-items: center; gap: 8px;">
                                                    <BtnDelete size="small" /> {{ t('delete') }}
                                                </div>
                                            </a-popconfirm>
                                        </a-menu-item>
                                    </a-menu>
                                </template>
                            </a-dropdown>
                        </a-col>

                        <!-- Desktop: inline -->
                        <a-col :xs="0" :md="24">
                            <a-space>
                                <a-tooltip :title="t('assign_subjects')">
                                    <a-button @click="openSubjectModal(record)" size="small">
                                        <template #icon><BookOutlined /></template>
                                    </a-button>
                                </a-tooltip>
                                <a-tooltip :title="t('edit_user_info')">
                                    <BtnEdit @click="openEditUserInformation(record.user_information?.id)" />
                                </a-tooltip>
                                <a-tooltip :title="t('edit_teacher')">
                                    <BtnEdit @click="openEditModal(record)" />
                                </a-tooltip>
                                <a-tooltip :title="t('view_teacher')">
                                    <Link :href="`/teachers/${record.id}`">
                                        <BtnView />
                                    </Link>
                                </a-tooltip>
                                <a-popconfirm
                                    :title="t('delete_teacher_msg')"
                                    :ok-text="t('yes')"
                                    :cancel-text="t('no')"
                                    @confirm="deleteTeacher(record.id)"
                                >
                                    <BtnDelete />
                                </a-popconfirm>
                            </a-space>
                        </a-col>
                    </a-row>
                </template>

            </template>
        </a-table>

        <!-- ── Modals & Drawers ── -->
        <TeacherFormModal
            v-model:open="isModalOpen"
            :teacher-data="editingTeacher"
        />

        <TeacherLoginModal
            :open="showLoginModal"
            :teacher="selectedTeacher"
            @close="showLoginModal = false"
            @success="refreshData"
        />

        <SubjectModal
            :open="showSubjectModal"
            :teacherId="selectedTeacher?.id"
            @close="showSubjectModal = false"
            @success="refreshData"
        />

        <a-drawer
            v-model:open="showUserInfoDrawer"
            width="min(100vw, 900px)"
            :title="t('edit_user_info')"
        >
            <UserInformationForm
                v-if="selectedUserInfoId"
                :user-information-id="selectedUserInfoId"
                mode="update"
                @cancel="showUserInfoDrawer = false"
                @updatesuccess="handleUserInfoSuccess"
            />
        </a-drawer>

        <a-drawer
            v-model:open="showAddressDrawer"
            width="600"
            title="Edit Teacher Address &amp; Location"
            destroy-on-close
            @close="selectedAddressUserInfoId = null"
        />

    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed, h } from 'vue';
import { Link } from '@inertiajs/vue3';

// Icons
import {
    SearchOutlined,
    FilterOutlined,
    UserAddOutlined,
    MoreOutlined,
    BookOutlined,
    ClockCircleOutlined,
} from '@ant-design/icons-vue';

// Page components
import TeacherFormModal    from './Partials/TeacherForm.vue';
import TeacherLoginModal   from './Partials/TeacherLoginModal.vue';
import SubjectModal        from './Partials/SubjectModal.vue';
import UserInformationForm from '@/Pages/Educational/UserInformation/Form.vue';

// ── Props ───────────────────────────────────────────────────────
const props = defineProps({
    teachers:    Object,
    filters:     Object,
    stats: {
        type:    Object,
        default: () => ({ total: 0, male: 0, female: 0 }),
    },
});

// ── Local state ─────────────────────────────────────────────────
const isLoading             = ref(false);
const searchInput           = ref(null);
const selectedRowKeys       = ref([]);
const isModalOpen           = ref(false);
const editingTeacher        = ref(null);
const showLoginModal        = ref(false);
const showSubjectModal      = ref(false);
const selectedTeacher       = ref(null);
const showUserInfoDrawer    = ref(false);
const selectedUserInfoId    = ref(null);
const showAddressDrawer     = ref(false);
const selectedAddressUserInfoId = ref(null);

// ── Columns ─────────────────────────────────────────────────────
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
    { title: t('account_role'), key: 'role' },
    { title: t('contact'),      key: 'contact' },
    { title: t('actions'),      key: 'actions', fixed: 'right', align: 'center' },
]);

// ── Pagination ───────────────────────────────────────────────────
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
            selectedRowKeys.value.length > 0
                ? ` | ${t('selected')}: ${selectedRowKeys.value.length}`
                : '',
        ]);
    },
}));

const rowSelection = computed(() => ({
    selectedRowKeys: selectedRowKeys.value,
    onChange: (keys) => (selectedRowKeys.value = keys),
}));

// ── Export URLs (read from live filters prop so they stay in sync) ─
const getExportParams = () => {
    const params = new URLSearchParams();
    const f = props.filters;
    if (f.search)     params.append('search',     f.search);
    if (f.position)   params.append('position',   f.position);
    if (f.subject_id) params.append('subject_id', f.subject_id);
    if (f.gender)     params.append('gender',     f.gender);
    return params.toString();
};
const exportPdfUrl = computed(() => `/teachers/export/pdf?${getExportParams()}`);
const exportXlsUrl = computed(() => `/teachers/export/excle?${getExportParams()}`);
const exportCsvUrl = computed(() => `/teachers/export/csv?${getExportParams()}`);

// ── Data fetching helpers ────────────────────────────────────────
const go = (params = {}) => {
    router.get('/teachers', params, {
        preserveState:  true,
        preserveScroll: true,
        only:           ['teachers', 'stats', 'filters'],
        onStart:  () => (isLoading.value = true),
        onFinish: () => (isLoading.value = false),
    });
};

// ── Custom name/code search dropdown ────────────────────────────
const handleSearchCustom = (selectedKeys, confirm) => {
    confirm();
    go({
        search:     selectedKeys[0] ?? null,
        position:   props.filters.position ?? null,
        subject_id: props.filters.subject_id ?? null,
        gender:     props.filters.gender ?? null,
    });
};

const handleReset = (clearFilters, confirm) => {
    clearFilters();
    confirm();
    go({
        search:     null,
        position:   props.filters.position ?? null,
        subject_id: props.filters.subject_id ?? null,
        gender:     props.filters.gender ?? null,
    });
};

// ── Table change (pagination + built-in filters + sorter) ────────
const handleTableChange = (pagination, tableFilters, sorter) => {
    go({
        page:       pagination.current,
        per_page:   pagination.pageSize,
        search:     props.filters.search ?? null,
        position:   tableFilters.position?.[0]  ?? null,
        subject_id: tableFilters.subjects?.[0]  ?? null,
        gender:     tableFilters.gender?.[0]    ?? null,
        sort_field: sorter.field ?? null,
        sort_order: sorter.order === 'ascend'
            ? 'asc'
            : sorter.order === 'descend' ? 'desc' : null,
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
    });
};

// ── Modal / Drawer actions ───────────────────────────────────────
const openAddModal  = () => { editingTeacher.value = null; isModalOpen.value = true; };
const openEditModal = (record) => { editingTeacher.value = record; isModalOpen.value = true; };
const openLoginModal = (record) => { selectedTeacher.value = record; showLoginModal.value = true; };
const openSubjectModal = (record) => { selectedTeacher.value = record; showSubjectModal.value = true; };

const openEditUserInformation = (id) => {
    selectedUserInfoId.value = id;
    showUserInfoDrawer.value = true;
};
const handleUserInfoSuccess = () => {
    showUserInfoDrawer.value = false;
    refreshData();
};

// ── Delete ───────────────────────────────────────────────────────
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
</script>

<style scoped>
@media (max-width: 576px) {
  .responsive-header :deep(.ant-page-header-heading) {
    flex-direction: column;
    align-items: flex-start;
  }
  .responsive-header :deep(.ant-page-header-heading-extra) {
    margin-top: 16px;
    width: 100%;
  }
  .responsive-header :deep(.ant-page-header-heading-extra .ant-space) {
    width: 100%;
  }
}
</style>