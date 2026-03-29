<style scoped>
.activity-tag-created  { background: #f6ffed; color: #52c41a; border-color: #b7eb8f; }
.activity-tag-updated  { background: #e6f4ff; color: #1677ff; border-color: #91caff; }
.activity-tag-deleted  { background: #fff2f0; color: #ff4d4f; border-color: #ffccc7; }
.activity-tag-restored { background: #fff7e6; color: #fa8c16; border-color: #ffd591; }
.activity-tag-default  { background: #f5f5f5; color: #595959; border-color: #d9d9d9; }
</style>

<template>
    <AuthenticatedLayout :header-title="'User Management'">

        <a-page-header
            title=" អ្នកប្រើប្រាស់ប្រព័ន្ធ"
            sub-title="គ្រប់គ្រងគណនី និងកម្រិតសិទ្ធិប្រើប្រាស់"
            style="padding: 0 0 24px 0;"
        >
            <template #extra>
                <a-space>
                    <BtnCreate @click="openCreateModal" />
                    <!-- Activity Log button -->
                    <a-tooltip title="Activity Log">
                        <a-button type="default" @click="activityDrawer = true">
                            <template #icon><HistoryOutlined /></template>
                            Activity
                        </a-button>
                    </a-tooltip>
                </a-space>
            </template>
        </a-page-header>

        <a-input-search v-model:value="search" placeholder="ស្វែងរកឈ្មោះ ឬអ៊ីមែល..." allow-clear
            @search="handleSearch" size="large" class="mb-4" />

        <a-table :data-source="users.data" :pagination="paginationConfig" :loading="loading"
            @change="handleTableChange" row-key="id" bordered size="small"
            :scroll="{ x: 'max-content' }">

            <a-table-column title="អ្នកប្រើប្រាស់" key="name" data-index="name" :sorter="true">
                <template #default="{ record }">
                    <div class="d-flex align-items-center gap-3 py-1">
                        <a-avatar :size="40"
                            :style="{ backgroundColor: record.roles?.length ? '#1890ff' : '#d9d9d9' }">
                            {{ record.name?.charAt(0).toUpperCase() }}
                        </a-avatar>
                        <div>
                            <div class="fw-bold ">{{ record.name }}</div>
                            <a-typography-text type="secondary" class="small">{{ record.email }}</a-typography-text>
                        </div>
                    </div>
                </template>
            </a-table-column>

            <a-table-column title="តួនាទី" key="roles" :filters="roleFilters">
                <template #default="{ record }">
                    <div class="d-flex flex-wrap gap-1">
                        <a-tag v-for="role in record.roles" :key="role.id" :color="getRoleColor(role.name)"
                            class="rounded-pill">
                            {{ role.name }}
                        </a-tag>
                        <span v-if="!record.roles?.length"
                            class=" small fst-italic">មិនទាន់មានតួនាទី</span>
                    </div>
                </template>
            </a-table-column>


            <a-table-column title="ថ្ងៃបង្កើត" dataIndex="created_at" key="created_at" :sorter="true">
                <template #default="{ text }">
                    <span class="">{{ dayjs(text).format('DD MMM YYYY') }}</span>
                </template>
            </a-table-column>


            <a-table-column title="សកម្មភាព" key="action" align="center">
                <template #default="{ record }">
                    <a-space>
                        <a-tooltip title="កែប្រែតួនាទី">
                            <BtnEdit @click="openRoleModal(record)" />
                        </a-tooltip>
                        <a-popconfirm title="លុបអ្នកប្រើប្រាស់នេះ?" @confirm="deleteUser(record.id)" ok-text="លុប"
                            cancel-text="បោះបង់">
                            <BtnDelete />
                        </a-popconfirm>
                    </a-space>
                </template>
            </a-table-column>

        </a-table>

        <a-modal v-model:open="createModalVisible" title="បង្កើតអ្នកប្រើប្រាស់ថ្មី" @ok="submitCreate"
            :confirmLoading="createForm.processing" width="600px" centered>
            <a-form layout="vertical" class="mt-3">
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item label="ឈ្មោះ">
                            <a-input v-model:value="createForm.name" placeholder="បញ្ជាក់ឈ្មោះពេញ" />
                            <small class="text-danger" v-if="createForm.errors.name">{{ createForm.errors.name
                                }}</small>
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="អ៊ីមែល">
                            <a-input v-model:value="createForm.email" placeholder="example@mail.com" />
                            <small class="text-danger" v-if="createForm.errors.email">{{ createForm.errors.email
                                }}</small>
                        </a-form-item>
                    </a-col>
                    <a-col :span="24">
                        <a-form-item label="ពាក្យសម្ងាត់">
                            <a-input-password v-model:value="createForm.password" placeholder="យ៉ាងតិច ៦ ខ្ទង់" />
                            <small class="text-danger" v-if="createForm.errors.password">{{ createForm.errors.password
                                }}</small>
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-divider orientation="left"><span class="small text-muted">កំណត់តួនាទីដំបូង</span></a-divider>

                <div class=" p-3 rounded">
                    <a-row :gutter="[16, 16]">
                        <a-col :span="12" v-for="role in allRoles" :key="role.id">
                            <div
                                class="d-flex justify-content-between align-items-center  p-2 border rounded shadow-sm">
                                <span>{{ role.name }}</span>
                                <a-switch size="small" :checked="createForm.roles.includes(role.id)"
                                    @change="(checked) => toggleRoleInCreate(checked, role.id)" />
                            </div>
                        </a-col>
                    </a-row>
                </div>
            </a-form>
        </a-modal>

        <a-modal v-model:open="roleModalVisible" title="គ្រប់គ្រងតួនាទីអ្នកប្រើប្រាស់" @ok="submitRoles"
            :confirmLoading="roleForm.processing" width="500px" centered>

            <div v-if="selectedUser" class="d-flex align-items-center gap-2 mb-4 p-2 rounded">
                <a-avatar :size="32" style="background-color: #87d068">
                    {{ selectedUser.name?.charAt(0).toUpperCase() }}
                </a-avatar>
                <div>
                    <div class="fw-bold leading-tight">{{ selectedUser.name }}</div>
                    <div class="small text-muted">{{ selectedUser.email }}</div>
                </div>
            </div>

            <div class="role-grid">
                <a-row :gutter="[12, 12]">
                    <a-col :span="24" v-for="role in allRoles" :key="role.id">
                        <div
                            class="d-flex justify-content-between align-items-center p-3 border rounded  transition-all">
                            <div class="d-flex flex-column">
                                <span class="fw-bold">{{ role.name }}</span>
                                <span class=" extra-small">ផ្ដល់សិទ្ធិជា {{ role.name }}
                                    ដល់អ្នកប្រើប្រាស់នេះ</span>
                            </div>
                            <a-switch :checked="roleForm.roles.includes(role.id)"
                                @change="(checked) => handleRoleSwitch(checked, role.id)" />
                        </div>
                    </a-col>
                </a-row>
            </div>
        </a-modal>

        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            title="Activity Log — User Management"
            placement="right"
            :width="480"
            v-model:open="activityDrawer"
        >
            <a-empty v-if="!activities || activities.length === 0" description="No activity recorded yet." />

            <a-timeline v-else>
                <a-timeline-item
                    v-for="act in activities"
                    :key="act.id"
                    :color="timelineColor(act.event)"
                >
                    <template #dot>
                        <component :is="eventIcon(act.event)" style="font-size: 14px;" />
                    </template>

                    <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                        <div>
                            <!-- Event badge -->
                            <a-tag :class="eventTagClass(act.event)" style="border-radius:4px; margin-bottom:4px; text-transform:capitalize;">
                                {{ act.event || 'action' }}
                            </a-tag>
                            <p style="margin:0; font-size:13px;">{{ act.description }}</p>
                            <p style="margin:2px 0 0; font-size:11px; color:#8c8c8c;">
                                by <strong>{{ act.causer_name }}</strong>
                            </p>

                            <!-- Changed properties -->
                            <div v-if="act.properties?.attributes || act.properties?.old" style="margin-top:6px;">
                                <a-descriptions size="small" bordered :column="1" style="font-size:11px;">
                                    <a-descriptions-item
                                        v-for="(val, key) in act.properties?.attributes"
                                        :key="key"
                                        :label="key"
                                    >
                                        <span style="color:#ff4d4f; text-decoration:line-through; margin-right:4px;">
                                            {{ act.properties?.old?.[key] ?? '—' }}
                                        </span>
                                        <span style="color:#52c41a;">{{ val }}</span>
                                    </a-descriptions-item>
                                </a-descriptions>
                            </div>
                        </div>
                        <span style="font-size:11px; color:#8c8c8c; white-space:nowrap; margin-left:8px;">{{ act.created_at }}</span>
                    </div>
                </a-timeline-item>
            </a-timeline>
        </a-drawer>

    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, computed, watch } from 'vue';
    import { router, useForm } from '@inertiajs/vue3';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import { message } from 'ant-design-vue';
    import dayjs from 'dayjs';
    import { debounce } from 'lodash';
    import { 
        HistoryOutlined, 
        PlusCircleOutlined, 
        EditOutlined, 
        DeleteOutlined, 
        RollbackOutlined, 
        SwapOutlined 
    } from '@ant-design/icons-vue';

    // Components
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';

    const props = defineProps({
        users: Object,
        allRoles: Array,
        filters: Object,
        activities: Array
    });

    const search = ref(props.filters.search || '');
    const loading = ref(false);
    const createModalVisible = ref(false);
    const roleModalVisible = ref(false);
    const activityDrawer = ref(false);
    const selectedUser = ref(null);

    const createForm = useForm({
        name: '', email: '', password: '', roles: []
    });

    const roleForm = useForm({
        roles: []
    });

    const paginationConfig = computed(() => ({
        total: props.users.total,
        current: props.users.current_page,
        pageSize: props.users.per_page,
        showSizeChanger: false,
        showTotal: (total) => `សរុប: ${total} នាក់`,
    }));

    const roleFilters = computed(() => props.allRoles.map(role => ({ text: role.name, value: role.id })));

    // Logic for Switch in Create Modal
    const toggleRoleInCreate = (checked, roleId) => {
        if (checked) createForm.roles.push(roleId);
        else createForm.roles = createForm.roles.filter(id => id !== roleId);
    };

    // Logic for Switch in Update Modal
    const handleRoleSwitch = (checked, roleId) => {
        if (checked) {
            if (!roleForm.roles.includes(roleId)) roleForm.roles.push(roleId);
        } else {
            roleForm.roles = roleForm.roles.filter(id => id !== roleId);
        }
    };

    const handleTableChange = (pagination, filters, sorter) => {
        router.get(route('users.index'), {
            page: pagination.current,
            search: search.value,
            role_filter: filters.roles,
            sort_field: sorter.field,
            sort_order: sorter.order === 'ascend' ? 'asc' : (sorter.order === 'descend' ? 'desc' : null)
        }, {
            preserveState: true,
            replace: true,
            onStart: () => loading.value = true,
            onFinish: () => loading.value = false
        });
    };

    const handleSearch = () => {
        router.get(route('users.index'), { search: search.value }, { preserveState: true });
    };

    watch(search, debounce((value) => {
        router.get(route('users.index'), { search: value }, { preserveState: true, replace: true });
    }, 500));

    const openCreateModal = () => {
        createForm.reset();
        createModalVisible.value = true;
    };

    const submitCreate = () => {
        createForm.post(route('users.store'), {
            onSuccess: () => {
                createModalVisible.value = false;
                message.success('បានបង្កើតអ្នកប្រើប្រាស់ជោគជ័យ');
            }
        });
    };

    const openRoleModal = (user) => {
        selectedUser.value = user;
        roleForm.roles = user.roles.map(r => r.id);
        roleModalVisible.value = true;
    };

    const submitRoles = () => {
        roleForm.put(route('users.updateRoles', selectedUser.value.id), {
            onSuccess: () => {
                roleModalVisible.value = false;
                message.success('បានកែប្រែសិទ្ធិជោគជ័យ');
            }
        });
    };

    const deleteUser = (id) => {
        router.delete(route('users.destroy', id), {
            onSuccess: () => message.success('បានលុបអ្នកប្រើប្រាស់ជោគជ័យ')
        });
    };

    const getRoleColor = (name) => {
        const colors = { 'Admin': 'blue', 'Super-Admin': 'red', 'Manager': 'purple' };
        return colors[name] || 'orange';
    };

    // ── Activity Log helpers ───────────────────────────────────
    const timelineColor = (event) => {
        const map = { created: 'green', updated: 'blue', deleted: 'red', restored: 'orange' }
        return map[event] ?? 'gray'
    }

    const eventIcon = (event) => {
        const map = {
            created:  PlusCircleOutlined,
            updated:  EditOutlined,
            deleted:  DeleteOutlined,
            restored: RollbackOutlined,
        }
        return map[event] ?? SwapOutlined
    }

    const eventTagClass = (event) => {
        const map = {
            created:  'activity-tag-created',
            updated:  'activity-tag-updated',
            deleted:  'activity-tag-deleted',
            restored: 'activity-tag-restored',
        }
        return map[event] ?? 'activity-tag-default'
    }
</script>

