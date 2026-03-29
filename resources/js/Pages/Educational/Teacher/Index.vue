<template>
    <AuthenticatedLayout :header-title="t('nav.teachers') || 'Teacher Management'">

        <div class="mb-3">
            <a-form layout="vertical">
                <a-row :gutter="16">
                    <!-- Search Input -->
                    <a-col :xs="24" :sm="24" :md="12" :lg="6">
                        <a-form-item label="Search Teacher">
                            <a-input 
                                v-model:value="filters.search" 
                                :placeholder="t('search_teacher') || 'Search Name, Code...'"
                                allow-clear 
                                @change="handleSearch"
                            >
                                <template #prefix>
                                    <SearchOutlined />
                                </template>
                            </a-input>
                        </a-form-item>
                    </a-col>

                    <!-- Filter Subject -->
                    <a-col :xs="24" :sm="24" :md="12" :lg="6">
                        <a-form-item label="Filter Subject">
                            <a-select 
                                v-model:value="filters.subject_id" 
                                allow-clear 
                                placeholder="Select subject"
                                @change="handleFilterChange"
                            >
                                <a-select-option v-for="s in allSubjects" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>


                    <!-- Filter Position -->
                    <a-col :xs="24" :sm="24" :md="12" :lg="6">
                        <a-form-item label="Filter Position">
                            <a-select 
                                v-model:value="filters.position" 
                                allow-clear 
                                placeholder="Select position"
                                @change="handleFilterChange"
                            >
                                <a-select-option value="teacher">Teacher</a-select-option>
                                <a-select-option value="principal">Principal</a-select-option>
                                <a-select-option value="head_of_department">Head of Dept</a-select-option>
                                <a-select-option value="vice_principal">Vice Principal</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                      <a-col :xs="24" :sm="24" :md="12" :lg="10">
                        <a-form-item label=" ">
                            <a-space wrap>
                                <BtnCreate @click="openAddModal" title="Add Teacher" />
                                
                                <PdfExporter :pdfUrl="exportPdfUrl">
                                    <template #button-label><span>PDF</span></template>
                                </PdfExporter>

                                <PdfExporter :pdfUrl="exportXlsUrl" :show-drawer="false">
                                    <template #button-label><span>Excel</span></template>
                                </PdfExporter>

                                <PdfExporter :pdfUrl="exportCsvUrl" :show-drawer="false">
                                    <template #button-label><span>CSV</span></template>
                                </PdfExporter>
                            </a-space>
                        </a-form-item>
                    </a-col>



                </a-row>
            </a-form>
        </div>



        <div class="filters-info text-center" >
            <a-flex>  
                  <a-flex-item >   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">មុខវិជ្ជា:</span>

                    {{ selectedNames?.subject_name || '............' }}
                </a-flex-item>

                <a-flex-item >   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">តួនាទី:</span>

                    {{ filters.position || '............' }}
                </a-flex-item>
           </a-flex>
        </div> 

        <!-- Table -->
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
            @change="handleTableChange">
            <!-- Avatar Column -->
            <template #bodyCell="{ column, record }">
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
                <template v-if="column.key === 'code'">
                    <a-typography-text strong>{{ record.code }}</a-typography-text>
                </template>
                <template v-if="column.key === 'name'">
                    <a-typography-text strong>
                        {{ record.user_information?.last_name }} {{ record.user_information?.first_name }}
                    </a-typography-text>
                </template>
                <template v-if="column.key === 'gender'">
                   <span style="text-transform: capitalize;">{{ record.user_information?.gender }}</span>
                </template>
                <template v-if="column.key === 'position'">
                    {{ record.position?.replace(/_/g, ' ') }}
                </template>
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

                <!-- Contact Column -->
                <template v-if="column.key === 'contact'">
                    <div v-if="record.user_information?.phone">
                    {{ record.user_information.phone }}
                    </div>
                </template>






    <template v-if="column.key === 'actions'">
  <a-row justify="end">
    <a-col :xs="24" :md="0">
      <a-dropdown :trigger="['click']">
        <a-button type="text">
          <template #icon><MoreOutlined /></template>
        </a-button>
        <template #overlay>
          <a-menu>
            <a-menu-item key="edit-info" @click="openEditUserInformation(record.user_information?.id)">
              <BtnEdit size="small" /> កែព័ត៌មានអ្នកប្រើប្រាស់
            </a-menu-item>
            <a-menu-item key="edit-teacher" @click="openEditModal(record)">
              <BtnEdit size="small" /> កែប្រែគ្រូបង្រៀន
            </a-menu-item>
            <a-menu-item key="view">
              <Link :href="`/teachers/${record.id}`">
                <BtnView size="small" /> មើលលម្អិត
              </Link>
            </a-menu-item>
            <a-menu-divider />
            <a-menu-item key="delete" danger>
              <a-popconfirm 
                title="Delete this teacher?" 
                ok-text="Yes" 
                cancel-text="No" 
                @confirm="deleteTeacher(record.id)"
              >
                <div style="display: flex; align-items: center; gap: 8px;">
                   <BtnDelete size="small" /> លុបគ្រូបង្រៀន
                </div>
              </a-popconfirm>
            </a-menu-item>
          </a-menu>
        </template>
      </a-dropdown>
    </a-col>

    <a-col :xs="0" :md="24">
      <a-space>
        <a-tooltip title="Edit User Information">
          <BtnEdit @click="openEditUserInformation(record.user_information?.id)" />
        </a-tooltip>
        
        <a-tooltip title="Edit Teacher">
          <BtnEdit @click="openEditModal(record)" />
        </a-tooltip>

        <a-tooltip title="View Teacher">
          <Link :href="`/teachers/${record.id}`">
            <BtnView />
          </Link>
        </a-tooltip>

        <a-popconfirm 
          title="Delete this teacher?" 
          ok-text="Yes" 
          cancel-text="No" 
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
        <!-- Modals -->
        <TeacherFormModal 
            v-model:open="isModalOpen" 
            :teacher-data="editingTeacher" 
        />

        <TeacherLoginModal 
            :open="showLoginModal" 
            :teacher="selectedTeacher" 
            @close="showLoginModal = false"
            @success="refreshData" />
        <SubjectModal 
            :open="showSubjectModal" 
            :teacherId="selectedTeacher?.id" 
            @close="showSubjectModal = false"
            @success="refreshData" />
        <a-drawer 
            v-model:open="showUserInfoDrawer" 
            width="520" 
            title="Edit User Information">
            <UserInformationForm 
                v-if="selectedUserInfoId" 
                :user-information-id="selectedUserInfoId" 
                mode="update"
                @cancel="showUserInfoDrawer = false" 
                @updatesuccess="handleUserInfoSuccess"/>
        </a-drawer>
        <a-drawer 
            v-model:open="showAddressDrawer" 
            width="600" 
            title="Edit Teacher Address & Location"
            destroy-on-close
            @close="selectedAddressUserInfoId = null" >
        </a-drawer>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, computed, h, nextTick } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import { debounce } from 'lodash';
    import PdfExporter from '@/Pages/components/PdfExporter.vue'

// Icons
import {
    SearchOutlined, PlusOutlined, PhoneOutlined, BookOutlined,
    UserAddOutlined, DeleteOutlined, EnvironmentOutlined,
    MoreOutlined
} from '@ant-design/icons-vue';

// Components
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TeacherFormModal from './Partials/TeacherForm.vue';
import TeacherLoginModal from './Partials/TeacherLoginModal.vue';
import SubjectModal from './Partials/SubjectModal.vue';
import UserInformationForm from '@/Pages/Educational/UserInformation/Form.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnView from '@/Pages/components/buttons/BtnView.vue';

const props = defineProps({
    teachers: Object, // Paginated object
    allSubjects: Array,
    filters: Object,
    stats: {
        type: Object,
        default: () => ({ total: 0, male: 0, female: 0 })
    }
});

const { t } = useI18n();

// --- State ---
const isLoading = ref(false);
const selectedRowKeys = ref([]);
const isModalOpen = ref(false);
const editingTeacher = ref(null);
const showLoginModal = ref(false);
const showSubjectModal = ref(false);
const selectedTeacher = ref(null);
const showUserInfoDrawer = ref(false);
const selectedUserInfoId = ref(null);

// Reactive Filters (Sync with Props initially)
const filters = reactive({
    search: props.filters?.search || '',
    subject_id: props.filters?.subject_id ? Number(props.filters.subject_id) : undefined,
    position: props.filters?.position || undefined,
});

// --- Table Columns ---
const columns = [
    { title: '', key: 'avatar', align: 'center' },
    { title: 'ID', dataIndex: 'id', key: 'id', sorter: true},
    { title: 'Code', dataIndex: 'code', key: 'code', sorter: true },
    { title: 'Name', key: 'name', sorter: true },
    { title: 'Gender', key: 'gender', sorter: true },
    { title: 'Position', key: 'position', sorter: true },
    { title: 'Account / Role', key: 'role' },
    { title: 'Contact', key: 'contact' },
    { title: 'Actions', key: 'actions',fixed: 'right',align: 'center' },
];

// --- Pagination Configuration ---
const paginationConfig = computed(() => ({
    total: props.teachers.total,
    current: props.teachers.current_page,
    pageSize: props.teachers.per_page,
    showSizeChanger: true,
    pageSizeOptions: ['10', '20', '50', '100'],
    showTotal: (total) => {
        const { male, female } = props.stats;
        return h('span', [
            `Total: ${total} (M: ${male}, F: ${female})`,
            selectedRowKeys.value.length > 0 ? ` | Selected: ${selectedRowKeys.value.length}` : ''
        ]);
    },
}));

const rowSelection = computed(() => ({
    selectedRowKeys: selectedRowKeys.value,
    onChange: (keys) => selectedRowKeys.value = keys,
}));

// --- Data Fetching ---
const fetchTeachers = (page = 1, pageSize = 10, extraParams = {}) => {
    isLoading.value = true;
    
    router.get('/teachers', {
        page: page,
        per_page: pageSize,
        search: filters.search,
        subject_id: filters.subject_id,
        position: filters.position,
        ...extraParams
    }, {
        preserveState: true,
        preserveScroll: true,
        only: ['teachers', 'stats', 'filters'],
        onFinish: () => isLoading.value = false
    });
};

const handleSearch = debounce(() => {
    fetchTeachers(1, paginationConfig.value.pageSize);
}, 300);

const handleFilterChange = () => {
    fetchTeachers(1, paginationConfig.value.pageSize);
};

const handleTableChange = (pagination, filters, sorter) => {
    const extraParams = {};
    if (sorter.field) {
        extraParams.sort_field = sorter.field;
        extraParams.sort_order = sorter.order === 'ascend' ? 'asc' : 'desc';
    }
    fetchTeachers(pagination.current, pagination.pageSize, extraParams);
};

// Helper to refresh current view
const refreshData = () => {
    fetchTeachers(paginationConfig.value.current, paginationConfig.value.pageSize);
};

// --- Actions ---

const openAddModal = () => {
    editingTeacher.value = null;
    isModalOpen.value = true;
};

const openEditModal = (record) => {
    editingTeacher.value = record;
    isModalOpen.value = true;
};

const openLoginModal = (record) => {
    selectedTeacher.value = record;
    showLoginModal.value = true;
};



const openEditUserInformation = (id) => {
    selectedUserInfoId.value = id;
    showUserInfoDrawer.value = true;
};

const handleUserInfoSuccess = () => {
    showUserInfoDrawer.value = false;
    refreshData();
};


const handleAddressSuccess = () => {
    showAddressDrawer.value = false;
    nextTick(() => {
        refreshData();
    });
};


const deleteTeacher = (id) => {
    router.delete(`/teachers/${id}`, {
        onSuccess: () => {
            message.success('Teacher deleted successfully');
            // Check if page became empty, go back 1 page if so
            if(props.teachers.data.length === 1 && props.teachers.current_page > 1) {
                fetchTeachers(props.teachers.current_page - 1, paginationConfig.value.pageSize);
            }
        },
        onError: () => message.error('Failed to delete teacher')
    });
};

const handleBulkDelete = () => {
    router.post('/teachers/bulk-delete', { ids: selectedRowKeys.value }, {
        onSuccess: () => {
            message.success(`Deleted ${selectedRowKeys.value.length} teachers.`);
            selectedRowKeys.value = []; // Clear selection
        },
        onError: () => message.error('Bulk delete failed')
    });
};






    
const findNameById = (list, id, key = 'name') => {
    if (!id || !Array.isArray(list)) return null
    const item = list.find(i => i.id === Number(id))
    return item ? item[key] : null
}


const selectedNames = computed(() => ({
  subject_name: findNameById(
    props.allSubjects,
    filters.subject_id,
    'name'
  ),

}))



const getCleanQueryString = () => {
    const params = new URLSearchParams();
    for (const key in filters) {
        const value = filters[key];
        if (value !== null && value !== undefined && value !== '' && value !== 'null') {
            params.append(key, value);
        }
    }
    return params.toString();
};

const exportPdfUrl = computed(() => `/teachers/export/pdf?${getCleanQueryString()}`);
const exportXlsUrl = computed(() => `/teachers/export/excle?${getCleanQueryString()}`);
const exportCsvUrl = computed(() => `/teachers/export/csv?${getCleanQueryString()}`);
</script>