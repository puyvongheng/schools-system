<template>
    <AuthenticatedLayout :header-title="t('nav.teachers') || 'Teacher Management'">

            <a-flex  align="center" gap="middle" wrap="wrap">

                <div style="flex: 1; min-width: 250px; max-width: 400px;">
                    <a-input v-model:value="searchQuery" :placeholder="t('search_teacher') || 'Search Name, Code...'"
                        allow-clear @change="handleSearch">
                        <template #prefix>
                            <SearchOutlined />
                        </template>
                    </a-input>
                </div>
                <a-space>
                    <a-popconfirm v-if="selectedRowKeys.length > 0"
                        :title="`លុបគ្រូទាំង ${selectedRowKeys.length} នាក់នេះមែនទេ?`" @confirm="handleBulkDelete">
                        <a-button type="primary" danger>
                            <DeleteOutlined /> លុបដែលបានរើស ({{ selectedRowKeys.length }})
                        </a-button>
                    </a-popconfirm>

                    <a-button type="primary" @click="openAddModal1">
                        <PlusOutlined /> Add Teacher
                    </a-button>
                </a-space>

                <TeacherFormModal v-model:open="isModalOpen" :teacher-data="editingTeacher" />
            </a-flex>

            <br>
            <a-table 
            :row-selection="rowSelection" 
            :data-source="teachers.data" 
            :columns="columns" 
            row-key="id"
            size="small"
            bordered
            :scroll="{ x: 'max-content' }"
              :pagination="paginationConfig" 
                :loading="isLoading" @change="handleTableChange">

                                <a-table-column title="រូបតំណាង " key="avatar">
                                    <template #default="{ record }">
                                            <a-avatar :size="40" :style="{ backgroundColor: token.colorPrimary }"
                                                :src="record.user_information?.avatar ? `/storage/${record.user_information.avatar}` : null">
                                                {{ record.user_information?.first_name?.[0] || 'T' }}
                                            </a-avatar>
                                    </template>
                                </a-table-column>

                                <a-table-column title="name" key="name" :sorter="true">
                                        <template #default="{ record }">
                                                    <a-typography-text strong class="cursor-pointer" @click="openViewDrawer(record)">
                                                        {{ record.user_information?.last_name }} {{
                                                            record.user_information?.first_name }}
                                                    </a-typography-text>
                                        </template>
                                </a-table-column>


                                <a-table-column title="Position" key="position" >
                                    <template #default="{ record }">
                                        <a-tag color="blue" class="text-capitalize">
                                            {{ record.position.replace('_', ' ') }}
                                        </a-tag>


                                    </template>
                                </a-table-column>

                                <a-table-column title="Role" key="role">
                                <template #default="{ record }">
                   {{ record.user_information?.user?.email ?? '-' }}
                   <br>
                                    <a-space v-if="record.user_information?.user?.roles?.length" wrap :size="[0, 4]">
                                        <a-tag v-for="role in record.user_information.user.roles" :key="role.id"
                                            :color="role.name === 'Super-Admin' ? 'red' : 'blue'" class="text-uppercase"
                                            style="font-weight: 500;">
                                            {{ role.name }}
                                        </a-tag>
                                    </a-space>

                                    <span v-else class="text-muted" style="font-size: 11px;">
                                        No Role
                                    </span>
                                </template>
                            </a-table-column>

                                <a-table-column key="contact">
                                <template #title>
                                 <PhoneOutlined /> Contact
                                </template>

                                    <template #default="{ record }">
                                        <a-space direction="vertical" :size="0">
                                            <span v-if="record.user_information?.phone">
                                              {{ record.user_information.phone }}
                                            </span>
                                            <span v-if="record.user_information?.email" class="text-muted small">
                                                {{ record.user_information.email }}
                                            </span>
                                        </a-space>
                                    </template>
                                </a-table-column>

                                <a-table-column title="គណនី" key="status">
                                    <template #default="{ record }">
                                        <div v-if="record.user_information?.user">
                                            <a-tag color="success">
                                                <template #icon>
                                                    <CheckCircleOutlined />
                                                </template>
                                                គណនី
                                            </a-tag>

                                        </div>
                                        <a-button v-else type="dashed" size="small" @click="openLoginModal1(record)">
                                            <UserAddOutlined /> Create Login
                                        </a-button>
                                    </template>
                                </a-table-column>

                                <a-table-column title="Actions" key="actions">
                                    <template #default="{ record }">
                                        <a-space>
                                            <a-tooltip title="Assign Subjects">
                                                <a-button type="default" size="small" @click="openSubjectModal(record)">
                                                    <BookOutlined />
                                                </a-button>
                                            </a-tooltip>

                      <BtnEdit @click="openEditUserInformation(record.user_information.id)" />
                                            <BtnEdit @click="openEditModal1(record)" />
                                            <BtnView @click="openViewDrawer(record)" />

                                            <a-popconfirm title="Delete this teacher?"
                                                @confirm="deleteTeacher(record.id)">
                                                <BtnDelete />
                                            </a-popconfirm>
                                        </a-space>
                                    </template>
                                </a-table-column>
            </a-table>

        <a-drawer v-model:open="modals.view" title="Teacher Profile" width="400">
            <div v-if="selectedTeacher" class="text-center mb-4">
                <a-avatar :size="80" :style="{ backgroundColor: token.colorPrimary }"
                    :src="selectedTeacher.user_information?.avatar ? `/storage/${selectedTeacher.user_information.avatar}` : null">
                    {{ selectedTeacher.user_information?.first_name?.[0] }}
                </a-avatar>
                <h3 class="mt-3">
                    {{ selectedTeacher.user_information?.last_name }} {{ selectedTeacher.user_information?.first_name }}
                </h3>
                <a-tag color="blue">{{ selectedTeacher.position }}</a-tag>
            </div>

            <a-descriptions v-if="selectedTeacher" :column="1" bordered size="small" class="mb-4">
                <a-descriptions-item label="Code">{{ selectedTeacher.code }}</a-descriptions-item>
                <a-descriptions-item label="Gender">{{ selectedTeacher.user_information?.gender }}</a-descriptions-item>
                <a-descriptions-item label="Phone">{{ selectedTeacher.user_information?.phone || '-'
                    }}</a-descriptions-item>
                <a-descriptions-item label="Email">{{ selectedTeacher.user_information?.email || '-'
                    }}</a-descriptions-item>
                <a-descriptions-item label="Joined">{{ dayjs(selectedTeacher.created_at).format('DD MMM YYYY')
                    }}</a-descriptions-item>
            </a-descriptions>

            <Link v-if="selectedTeacher" :href="`/teachers/${selectedTeacher.id}`">
                <a-button block type="primary">View Full Profile</a-button>
            </Link>
        </a-drawer>

        <TeacherLoginModal :open="showLoginModal" :teacher="selectedTeacher" @close="showLoginModal = false"
            @success="fetchTeachers(paginationConfig.current)" />
        <SubjectModal :open="showSubjectModal" :teacherId="selectedTeacher?.id" @close="showSubjectModal = false"
            @success="fetchTeachers(paginationConfig.current)" />

      <a-drawer v-model:open="showUserInfoDrawer" width="520">
            <UserInformationForm v-if="selectedUserInfoId" :user-information-id="selectedUserInfoId" mode="update"
                @cancel="showUserInfoDrawer = false" @updatesuccess="updatesuccess" ; " />
        </a-drawer>



    </AuthenticatedLayout>
</template>

<script setup>


    import { ref, reactive, computed, h } from 'vue';
    import { router, Link } from '@inertiajs/vue3';
    import { message, theme } from 'ant-design-vue';
    import { useI18n } from 'vue-i18n';
    import dayjs from 'dayjs';
    import { debounce } from 'lodash';

    // Layout & Components
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import TeacherFormModal from './Partials/TeacherForm.vue';
    import TeacherLoginModal from './Partials/TeacherLoginModal.vue';
    import SubjectModal from './Partials/SubjectModal.vue';
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';


    import UserInformationForm from '@/Pages/Educational/UserInformation/Form.vue'

    const selectedUserInfoId = ref(null)
    const showUserInfoDrawer = ref(false)
    const openEditUserInformation = (id) => {
        selectedUserInfoId.value = id
        showUserInfoDrawer.value = true
    }
    const updatesuccess = () => {
        showUserInfoDrawer.value = false
        fetchTeachers()
    }





    // Icons
    import {
        SearchOutlined, PlusOutlined, PhoneOutlined, BookOutlined,
        CheckCircleOutlined, UserAddOutlined, DeleteOutlined
    } from '@ant-design/icons-vue';

    const props = defineProps({
        teachers: Object,
        allSubjects: Array,
        filters: Object,
        stats: Object // បងត្រូវបោះមកពី Backend: total, male, female
    });

    const { t } = useI18n();
    const { token } = theme.useToken();

    // --- 1. State Management ---
    const searchQuery = ref(props.filters?.search || '');
    const isLoading = ref(false);
    const selectedTeacher = ref(null);
    const isModalOpen = ref(false);
    const editingTeacher = ref(null);
    const showLoginModal = ref(false);
    const showSubjectModal = ref(false);
    const modals = reactive({ view: false });

    // Row Selection State
    const selectedRowKeys = ref([]);
    const onSelectChange = (keys) => {
        selectedRowKeys.value = keys;
    };

    // --- 2. Table Configurations ---


    const rowSelection = computed(() => ({
        selectedRowKeys: selectedRowKeys.value,
        onChange: onSelectChange,
    }));

    const paginationConfig = computed(() => ({
        total: props.teachers.total,
        current: props.teachers.current_page,
        pageSize: props.teachers.per_page,
        showSizeChanger: true,
        pageSizeOptions: ['10', '20', '50', '100'],
        showTotal: (total) => {
            const male = props.stats?.male || 0;
            const female = props.stats?.female || 0;
            const selected = selectedRowKeys.value.length;

            return h('div', { class: 'custom-total-text' }, [
                h('span', 'សរុប: '),
                h('b', { style: 'color: #1890ff' }, total),
                h('span', ` (ប្រុស: ${male}, ស្រី: ${female})`),
                selected > 0 ? h('span', [
                    h('span', ' | បានជ្រើសរើស: '),
                    h('b', { style: 'color: #fa8c16' }, selected)
                ]) : null
            ]);
        },
    }));

    // --- 3. Core Functions ---
    const fetchTeachers = (page = 1, extraParams = {}) => {
        isLoading.value = true;
        router.get('/teachers', {
            search: searchQuery.value,
            page: page,
            per_page: paginationConfig.value.pageSize,
            ...extraParams
        }, {
            preserveState: true,
            preserveScroll: true,
            only: ['teachers', 'stats'],
            onFinish: () => isLoading.value = false
        });
    };

    const handleSearch = debounce(() => {
        fetchTeachers(1);
    }, 300);

    const handleTableChange = (pag, filters, sorter) => {
        const extraParams = {};
        if (sorter.field) {
            extraParams.sort_field = sorter.field;
            extraParams.sort_order = sorter.order === 'ascend' ? 'asc' : 'desc';
        }
        fetchTeachers(pag.current, extraParams);
    };

    // Actions
    const openAddModal1 = () => {
        editingTeacher.value = null;
        isModalOpen.value = true;
    };

    const openEditModal1 = (record) => {
        editingTeacher.value = record;
        isModalOpen.value = true;
    };

    const openViewDrawer = (record) => {
        selectedTeacher.value = record;
        modals.view = true;
    };

    const openLoginModal1 = (record) => {
        selectedTeacher.value = record;
        showLoginModal.value = true;
    };

    const openSubjectModal = (record) => {
        selectedTeacher.value = record;
        showSubjectModal.value = true;
    };

    const deleteTeacher = (id) => {
        router.delete(`/teachers/${id}`, {
            onSuccess: () => message.success('Teacher deleted successfully')
        });
    };

    const handleBulkDelete = () => {
        router.post('/teachers/bulk-delete', { ids: selectedRowKeys.value }, {
            onSuccess: () => {
                message.success(`បានលុបគ្រូទាំង ${selectedRowKeys.value.length} នាក់រួចរាល់`);
                selectedRowKeys.value = [];
            }
        });
    };
</script>

