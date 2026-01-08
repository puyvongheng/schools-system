<template>
    <AuthenticatedLayout :header-title="t('nav.roles.user') || 'User Management'">

            <a-card :bordered="false" class="mb-4 shadow-sm">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h2 class="m-0 fw-bold">អ្នកប្រើប្រាស់ប្រព័ន្ធ</h2>
                        <span class=" small">គ្រប់គ្រងគណនី និងសិទ្ធិប្រើប្រាស់</span>
                    </div>

                    <div class="d-flex gap-2 align-items-center">
                        <a-input-search v-model:value="filters.search"
                            :placeholder="t('search_users') || 'ស្វែងរកឈ្មោះ ឬអ៊ីមែល...'" allow-clear
                            @input="handleSearch" style="width: 300px" class="modern-search" />
                        <a-button type="primary" size="large" @click="showCreateUserModal"
                            class="d-flex align-items-center">
                            <template #icon>
                                <UserAddOutlined />
                            </template>
                            {{ t('create_user') || 'បង្កើតអ្នកប្រើប្រាស់' }}
                        </a-button>
                    </div>
                </div>
            </a-card>

            <a-card :bordered="false" class="shadow-sm overflow-hidden" :body-style="{ padding: '0' }">
                <a-table :data-source="users" row-key="id" :loading="loading" :pagination="paginationConfig"
                    @change="handleTableChange" size="middle">
                    <a-table-column title="ព័ត៌មានអ្នកប្រើប្រាស់" key="user" :sorter="true">
                        <template #default="{ record }">
                            <div class="d-flex align-items-center gap-3 py-1">
                                <a-avatar :size="45" :style="{ backgroundColor: token.colorPrimary, color: '#fff' }">
                                    {{ record.name?.charAt(0).toUpperCase() }}
                                </a-avatar>
                                <div>
                                    <div class="fw-bold ">{{ record.name }}</div>
                                    <div class=" small">
                                        <MailOutlined class="me-1" />{{ record.email }}
                                    </div>
                                </div>
                            </div>
                        </template>
                    </a-table-column>

                    <a-table-column title="តួនាទី (Roles)" key="roles">
                        <template #default="{ record }">
                            <div class="d-flex flex-wrap gap-1">
                                <a-tag v-for="role in record.roles" :key="role.id" :color="getRoleColor(role.name)"
                                    class="rounded-pill px-3">
                                    {{ role.name }}
                                </a-tag>
                                <span v-if="!record.roles?.length" class=" small italic">- គ្មានតួនាទី
                                    -</span>
                            </div>
                        </template>
                    </a-table-column>

                    <a-table-column title="ថ្ងៃចូលរួម" dataIndex="created_at" key="created_at" :sorter="true">
                        <template #default="{ text }">
                            <span class="">{{ dayjs(text).format('DD-MM-YYYY') }}</span>
                        </template>
                    </a-table-column>

                    <a-table-column title="សកម្មភាព" key="action" align="right">
                        <template #default="{ record }">
                            <a-space>
                                <a-tooltip title="កែប្រែសិទ្ធិ">
                                    <a-button type="light" shape="circle" @click="openRolesModal(record)">
                                        <template #icon>
                                            <SettingOutlined />
                                        </template>
                                    </a-button>
                                </a-tooltip>
                                <a-popconfirm title="លុបអ្នកប្រើប្រាស់នេះ?" @confirm="deleteUser(record.id)">
                                    <a-button type="light" danger shape="circle">
                                        <template #icon>
                                            <DeleteOutlined />
                                        </template>
                                    </a-button>
                                </a-popconfirm>
                            </a-space>
                        </template>
                    </a-table-column>
                </a-table>
            </a-card>

        <a-modal v-model:open="modalVisible" title="គ្រប់គ្រងសិទ្ធិអ្នកប្រើប្រាស់" @ok="saveRoles" width="500px">
            <div v-if="selectedUser" class="mb-4 d-flex align-items-center gap-3 p-3 rounded shadow-sm"
                :style="{ background: token.colorFillAlter }">
                <a-avatar :size="50" :style="{ backgroundColor: token.colorPrimary }">
                    {{ selectedUser.name?.charAt(0) }}
                </a-avatar>
                <div>
                    <h5 class="m-0 fw-bold">{{ selectedUser.name }}</h5>
                    <span class="">{{ selectedUser.email }}</span>
                </div>
            </div>
            <a-divider orientation="left">ជ្រើសរើសតួនាទី</a-divider>
            <a-checkbox-group v-model:value="selectedRoles" class="w-100">
                <a-row :gutter="[12, 12]">
                    <a-col v-for="role in allRoles" :key="role.id" :span="12">
                        <div class="role-selection-item" :class="{ 'active': selectedRoles.includes(role.id) }">
                            <a-checkbox :value="role.id">{{ role.name }}</a-checkbox>
                        </div>
                    </a-col>
                </a-row>
            </a-checkbox-group>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, reactive, onMounted, computed, h } from 'vue';
    import { router } from '@inertiajs/vue3';
    import axios from 'axios';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import { useI18n } from 'vue-i18n';
    import { theme, message } from 'ant-design-vue';
    import dayjs from 'dayjs';
    import { debounce } from 'lodash';
    import {
        UserAddOutlined, SettingOutlined, MailOutlined, DeleteOutlined
    } from '@ant-design/icons-vue';

    const { t } = useI18n();
    const { token } = theme.useToken();

    // --- State ---
    const users = ref([]);
    const totalUsers = ref(0);
    const allRoles = ref([]);
    const loading = ref(false);

    const filters = reactive({
        search: '',
        page: 1,
        pageSize: 10,
        sort_field: 'id',
        sort_order: 'desc',
    });

    // --- Pagination Config ---
    const paginationConfig = computed(() => ({
        total: totalUsers.value,
        current: filters.page,
        pageSize: filters.pageSize,
        showSizeChanger: true,
        showTotal: (total) => `សរុបទាំងអស់: ${total} នាក់`,
    }));

    // --- Fetch Data ---
    const fetchUsers = async () => {
        loading.value = true;
        try {
            const res = await axios.get('/api/users', {
                params: {
                    search: filters.search,
                    page: filters.page,
                    per_page: filters.pageSize,
                    sort_field: filters.sort_field,
                    sort_order: filters.sort_order
                }
            });
            users.value = res.data.data;
            totalUsers.value = res.data.total;
        } catch (e) {
            message.error('មិនអាចទាញយកទិន្នន័យបានទេ');
        } finally {
            loading.value = false;
        }
    };

    const handleSearch = debounce(() => {
        filters.page = 1;
        fetchUsers();
    }, 500);

    const handleTableChange = (pag, _filters, sorter) => {
        filters.page = pag.current;
        filters.pageSize = pag.pageSize;
        if (sorter.field) {
            filters.sort_field = sorter.field;
            filters.sort_order = sorter.order === 'ascend' ? 'asc' : 'desc';
        }
        fetchUsers();
    };

    const getRoleColor = (roleName) => {
        const colors = {
            'Admin': 'blue',
            'Super-Admin': 'red',
            'Teacher': 'cyan',
            'Student': 'green'
        };
        return colors[roleName] || 'orange';
    };

    // ... (Logic ផ្សេងៗសម្រាប់ Modals និង Roles រក្សាទុកដដែល) ...

    // --- 🛡️ Roles Modal Logic ---
    const modalVisible = ref(false);
    const selectedUser = ref(null);
    const selectedRoles = ref([]);

    // ១. Function សម្រាប់បើក Modal និងកំណត់តម្លៃដើម
    const openRolesModal = (record) => {
        selectedUser.value = record;
        // ទាញយកតែ ID របស់ Roles ដែល User មានស្រាប់
        selectedRoles.value = record.roles ? record.roles.map(r => r.id) : [];
        modalVisible.value = true;
    };

    // ២. Function សម្រាប់ទាញយក Roles ទាំងអស់មកបង្ហាញក្នុង Checkbox
    const fetchAllRoles = async () => {
        try {
            const res = await axios.get('/api/users/roles');
            allRoles.value = res.data;
        } catch (e) {
            console.error("Failed to fetch roles:", e);
        }
    };

    // ៣. Function សម្រាប់រក្សាទុកការកែប្រែ
    const saveRoles = async () => {
        if (!selectedUser.value) return;

        try {
            loading.value = true;
            await axios.post(`/api/users/${selectedUser.value.id}/roles`, {
                roles: selectedRoles.value,
            });
            message.success('បានកែប្រែសិទ្ធិជោគជ័យ');
            modalVisible.value = false;
            fetchUsers(); // Refresh តារាងឡើងវិញ
        } catch (e) {
            message.error('មិនអាចរក្សាទុកសិទ្ធិបានទេ');
        } finally {
            loading.value = false;
        }
    };

    // កុំភ្លេចហៅ fetchAllRoles ពេល Component ចាប់ផ្តើម
    onMounted(() => {
        fetchUsers();
        fetchAllRoles();
    });
</script>

