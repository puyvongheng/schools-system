<style scoped>
</style>

<template>
    <AuthenticatedLayout :header-title="t('user_management')">

        <PageHeader
            :title="t('system_users')"
            :sub-title="t('manage_accounts_permissions')"
        >
            <template #extra>
                <a-space>
                    <BtnCreate @click="openCreateModal" />
                    <BtnActivity @click="activityDrawer = true" />
                </a-space>
            </template>
        </PageHeader>

        <a-table
            :data-source="users.data"
            :columns="columns"
            :pagination="paginationConfig"
            :loading="loading"
            @change="handleTableChange"
            row-key="id"
            bordered
            size="small"
            :scroll="{ x: 'max-content' }"
        >
            <!-- Highlight active-filter column title in blue -->
            <template #headerCell="{ column }">
                <span v-if="column.key === 'name' && filters.search" style="color: #1890ff">
                    {{ column.title }}
                </span>
                <span v-else-if="column.key === 'roles' && filters.role_filter?.length" style="color: #1890ff">
                    {{ column.title }}
                </span>
            </template>

            <!-- ── Custom Search Dropdown for Name / Email ── -->
            <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                <div style="padding: 8px">
                    <a-input
                        ref="searchInput"
                        :placeholder="`Search ${column.title}`"
                        :value="selectedKeys[0]"
                        style="width: 200px; margin-bottom: 8px; display: block"
                        @change="e => setSelectedKeys(e.target.value ? [e.target.value] : [])"
                        @pressEnter="handleSearchCustom(selectedKeys, confirm, column.dataIndex)"
                    />
                    <a-button
                        type="primary"
                        size="small"
                        style="width: 90px; margin-right: 8px"
                        @click="handleSearchCustom(selectedKeys, confirm, column.dataIndex)"
                    >
                        <template #icon><SearchOutlined /></template>
                        {{ t('search') }}
                    </a-button>
                    <a-button size="small" style="width: 90px" @click="handleReset(clearFilters, confirm)">
                        {{ t('reset') }}
                    </a-button>
                </div>
            </template>

            <!-- ── Custom Filter Icon ── -->
            <template #customFilterIcon="{ filtered, column }">
                <search-outlined
                    v-if="column.key === 'name'"
                    :style="{ color: filtered ? '#108ee9' : undefined }"
                />
                <filter-outlined
                    v-else-if="column.key === 'roles'"
                    :style="{ color: filtered ? '#108ee9' : undefined }"
                />
            </template>

            <!-- ── Body Cell Renderer ── -->
            <template #bodyCell="{ text, record, column, index }">

                <!-- Row number -->
                <template v-if="column.key === 'index'">
                    {{ (users.current_page - 1) * users.per_page + index + 1 }}
                </template>

                <!-- Avatar Column -->
                <template v-if="column.key === 'avatar'">
                    <AvatarTable
                        :avatar="record.avatar"
                        :name="record.name"
                        :is-online="activeUserIds.has(record.id)"
                        :last-seen-at="record.last_seen_at"
                        :size="40"
                        shape="circle"
                        border-radius="50%"
                    />
                </template>

                <!-- User Name Column -->
                <template v-if="column.key === 'name'">
                    <div>
                        <!-- Highlighted name -->
                        <div class="fw-bold d-flex align-items-center gap-2">
                            <template v-if="filters.search">
                                <template
                                    v-for="(fragment, i) in record.name
                                        .toString()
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
                            <template v-else>{{ record.name }}</template>

                            <a-tooltip v-if="activeUserIds.has(record.id)" :title="t('user_is_online') || 'User is online'">
                                <a-tag color="success" class="!border-none !bg-emerald-500/10 !text-emerald-600 !px-2 !rounded-full !text-[9px] font-black uppercase tracking-tighter">
                                    <template #icon>
                                        <span class="inline-block w-1 h-1 rounded-full bg-emerald-500 animate-pulse mr-1 mb-0.5"></span>
                                    </template>
                                    Online
                                </a-tag>
                            </a-tooltip>
                        </div>
                        
                        <!-- Last Active Ant Design Tag -->
                        <template v-if="!activeUserIds.has(record.id) && record.last_seen_at">
                            <a-tag :bordered="false" class="!bg-slate-100 dark:!bg-white/5 !text-slate-500 !px-2 !rounded-full !text-[9px] font-medium mt-1">
                          
                                {{ t('active') || 'Active' }} {{ dayjs(record.last_seen_at).fromNow() }}
                                <!-- Reactive key to force update -->
                                <span v-show="false">{{ currentTime }}</span>
                            </a-tag>
                        </template>
                    </div>
                </template>

                <!-- Email Column -->
                <template v-if="column.key === 'email'">
                    <a-typography-text type="secondary" class="text-[12px]">
                        <template v-if="filters.search">
                            <template
                                v-for="(fragment, i) in record.email
                                    .toString()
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
                        <template v-else>{{ record.email }}</template>
                    </a-typography-text>
                </template>

                <!-- Email Verification Column -->
                <template v-if="column.key === 'email_verified_at'">
                    <a-tooltip v-if="record.email_verified_at" :title="dayjs(record.email_verified_at).format('YYYY-MM-DD HH:mm:ss')">
                        <a-tag color="success" class="rounded-pill">
                            <template #icon><check-circle-outlined /></template>
                            Verified
                        </a-tag>
                    </a-tooltip>
                    <a-tag v-else color="error" class="rounded-pill">
                        <template #icon><close-circle-outlined /></template>
                        Unverified
                    </a-tag>
                </template>

                <!-- Roles column -->
                <template v-if="column.key === 'roles'">
                    <div class="d-flex flex-wrap gap-1">
                        <a-tag
                            v-for="role in record.roles"
                            :key="role.id"
                            :color="getRoleColor(role.name)"
                            class="rounded-pill"
                        >
                            {{ role.name }}
                        </a-tag>
                        <span v-if="!record.roles?.length" class="small fst-italic text-muted">
                            {{ t('no_role_assigned') }}
                        </span>
                    </div>
                </template>

                <!-- Created date -->
                <template v-if="column.key === 'created_at'">
                    <span>{{ dayjs(text).format('DD MMM YYYY') }}</span>
                </template>

                <!-- Actions -->
                <template v-if="column.key === 'action'">
                    <a-space>
                        <a-tooltip :title="t('view_user_details')">
                            <a-button type="text" shape="circle" size="small" @click="viewUser(record.id)">
                                <template #icon><EyeOutlined /></template>
                            </a-button>
                        </a-tooltip>
                        <a-tooltip :title="t('edit_role')">
                            <BtnEdit @click="openRoleModal(record)" />
                        </a-tooltip>
                        <a-popconfirm
                            :title="t('msg_delete_user_confirm')"
                            @confirm="deleteUser(record.id)"
                            :ok-text="t('delete')"
                            :cancel-text="t('cancel')"
                        >
                            <BtnDelete />
                        </a-popconfirm>
                    </a-space>
                </template>

            </template>
        </a-table>

        <!-- ── Create User Modal ── -->
        <a-modal v-model:open="createModalVisible" :title="t('create_new_user')" @ok="submitCreate"
            :confirmLoading="createForm.processing" width="600px" centered>
            <a-form layout="vertical" class="mt-3">
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item :label="t('name')">
                            <a-input v-model:value="createForm.name" :placeholder="t('ph_full_name')" />
                            <small class="text-danger" v-if="createForm.errors.name">{{ createForm.errors.name }}</small>
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('email')">
                            <a-input v-model:value="createForm.email" placeholder="example@mail.com" />
                            <small class="text-danger" v-if="createForm.errors.email">{{ createForm.errors.email }}</small>
                        </a-form-item>
                    </a-col>
                    <a-col :span="24">
                        <a-form-item :label="t('password')">
                            <a-input-password v-model:value="createForm.password" :placeholder="t('ph_password_min')" />
                            <small class="text-danger" v-if="createForm.errors.password">{{ createForm.errors.password }}</small>
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-divider orientation="left"><span class="small text-muted">{{ t('set_initial_role') }}</span></a-divider>

                <div class="p-3 rounded">
                    <a-row :gutter="[16, 16]">
                        <a-col :span="12" v-for="role in allRoles" :key="role.id">
                            <div class="d-flex justify-content-between align-items-center p-2 border rounded shadow-sm">
                                <span>{{ role.name }}</span>
                                <a-switch
                                    size="small"
                                    :checked="createForm.roles.includes(role.id)"
                                    @change="(checked) => toggleRoleInCreate(checked, role.id)"
                                />
                            </div>
                        </a-col>
                    </a-row>
                </div>
            </a-form>
        </a-modal>

        <!-- ── Edit Roles Modal ── -->
        <a-modal v-model:open="roleModalVisible" :title="t('manage_user_roles')" @ok="submitRoles"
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
                        <div class="d-flex justify-content-between align-items-center p-3 border rounded transition-all">
                            <div class="d-flex flex-column">
                                <span class="fw-bold">{{ role.name }}</span>
                                <span class="extra-small">{{ t('grant_permission_as') }} {{ role.name }} {{ t('to_this_user') }}</span>
                            </div>
                            <a-switch
                                :checked="roleForm.roles.includes(role.id)"
                                @change="(checked) => handleRoleSwitch(checked, role.id)"
                            />
                        </div>
                    </a-col>
                </a-row>
            </div>
        </a-modal>

        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            :title="t('activity_log_user_management')"
            placement="right"
            width="min(100vw, 900px)"
            v-model:open="activityDrawer"
        >
            <ActivityTimeline :activities="activities" :empty-text="t('msg_no_activity_recorded')" />
        </a-drawer>

    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, computed, onMounted, onUnmounted } from 'vue';
    import { router, useForm } from '@inertiajs/vue3';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import PageHeader from '@/Pages/components/PageHeader.vue';
    import { message } from 'ant-design-vue';
    import { useI18n } from 'vue-i18n';
    import dayjs from 'dayjs';
    import relativeTime from 'dayjs/plugin/relativeTime';
    dayjs.extend(relativeTime);
    import {
        PlusCircleOutlined,
        EditOutlined,
        DeleteOutlined,
        RollbackOutlined,
        SwapOutlined,
        SearchOutlined,
        FilterOutlined,
        CheckCircleOutlined,
        CloseCircleOutlined,
        EyeOutlined,
    } from '@ant-design/icons-vue';

    // Components
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
    import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue';
    import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue';
    import AvatarTable from '@/Pages/components/AvatarTable.vue';

    const props = defineProps({
        users: Object,
        allRoles: Array,
        filters: Object,
        activities: Array
    });

    const { t } = useI18n();
    const loading = ref(false);
    const searchInput = ref(null);
    const createModalVisible = ref(false);
    const roleModalVisible = ref(false);
    const activityDrawer = ref(false);
    const selectedUser = ref(null);

    // ── Real-time Active Users ────────────────────────────────
    const activeUserIds = ref(new Set());
    const currentTime = ref(Date.now());
    let presenceChannel = null;
    let timeTicker = null;

    onMounted(() => {
        if (window.Echo) {
            // Listen to global online status
            presenceChannel = window.Echo.join(`presence.online`)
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

        // Ticker to force relative time updates every minute
        timeTicker = setInterval(() => {
            currentTime.value = Date.now();
        }, 60000);
    });

    onUnmounted(() => {
        if (presenceChannel) {
            window.Echo.leave(`presence.online`);
        }
        if (timeTicker) clearInterval(timeTicker);
    });

    const createForm = useForm({
        name: '', email: '', password: '', roles: []
    });

    const roleForm = useForm({
        roles: []
    });

    // ── Columns definition ──────────────────────────────────────
    const columns = computed(() => [
        {
            title: '#',
            key: 'index',
            width: '60px',
            align: 'center',
        },
        {
            title: '',
            key: 'avatar',
            width: '70px',
            align: 'center',
        },
        {
            title: t('user'),
            key: 'name',
            dataIndex: 'name',
            sorter: true,
            customFilterDropdown: true,
            defaultSortOrder: props.filters.sort_field === 'name'
                ? (props.filters.sort_order === 'asc' ? 'ascend' : 'descend')
                : null,
        },
        {
            title: t('email') || 'Email',
            key: 'email',
            dataIndex: 'email',
            sorter: true,
            customFilterDropdown: true,
            defaultSortOrder: props.filters.sort_field === 'email'
                ? (props.filters.sort_order === 'asc' ? 'ascend' : 'descend')
                : null,
        },
        {
            title: 'Verification',
            key: 'email_verified_at',
            align: 'center',
            width: '130px',
        },
        {
            title: t('role'),
            key: 'roles',
            filters: props.allRoles.map(r => ({ text: r.name, value: r.id })),
            filteredValue: props.filters.role_filter
                ? (Array.isArray(props.filters.role_filter) ? props.filters.role_filter : [props.filters.role_filter])
                : null,
            filterMultiple: true,
        },
        {
            title: t('created_date'),
            dataIndex: 'created_at',
            key: 'created_at',
            sorter: true,
            defaultSortOrder: props.filters.sort_field === 'created_at'
                ? (props.filters.sort_order === 'asc' ? 'ascend' : 'descend')
                : null,
        },
        {
            title: t('actions'),
            key: 'action',
            align: 'center',
            width: '120px',
        },
    ]);

    // ── Pagination ──────────────────────────────────────────────
    const paginationConfig = computed(() => ({
        total: props.users.total,
        current: props.users.current_page,
        pageSize: props.users.per_page,
        showSizeChanger: false,
        showTotal: (total) => t('total_users', { total }),
    }));

    // ── Search (custom column dropdown) ───────────────────────
    const handleSearchCustom = (selectedKeys, confirm, dataIndex) => {
        confirm();
        router.get(route('users.index'), { search: selectedKeys[0] }, { preserveState: true, replace: true });
    };

    const handleReset = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(route('users.index'), { search: null }, { preserveState: true, replace: true });
    };

    // ── Table Change (pagination + built-in role filter + sorter) ──
    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(route('users.index'), {
            page: pagination.current,
            search: props.filters.search,
            role_filter: tableFilters.roles ?? null,
            sort_field: sorter.field ?? null,
            sort_order: sorter.order === 'ascend' ? 'asc' : (sorter.order === 'descend' ? 'desc' : null),
        }, {
            preserveState: true,
            replace: true,
            onStart:  () => loading.value = true,
            onFinish: () => loading.value = false,
        });
    };

    // ── Role toggle helpers ────────────────────────────────────
    const toggleRoleInCreate = (checked, roleId) => {
        if (checked) createForm.roles.push(roleId);
        else createForm.roles = createForm.roles.filter(id => id !== roleId);
    };

    const handleRoleSwitch = (checked, roleId) => {
        if (checked) {
            if (!roleForm.roles.includes(roleId)) roleForm.roles.push(roleId);
        } else {
            roleForm.roles = roleForm.roles.filter(id => id !== roleId);
        }
    };

    // ── Modal methods ──────────────────────────────────────────
    const openCreateModal = () => {
        createForm.reset();
        createModalVisible.value = true;
    };

    const submitCreate = () => {
        createForm.post(route('users.store'), {
            onSuccess: () => {
                createModalVisible.value = false;
                message.success(t('msg_user_created_successfully'));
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
                message.success(t('msg_permissions_updated_successfully'));
            }
        });
    };

    const deleteUser = (id) => {
        router.delete(route('users.destroy', id), {
            onSuccess: () => message.success(t('msg_user_deleted_successfully'))
        });
    };

    const viewUser = (id) => {
        router.visit(route('users.show', id));
    };

    const getRoleColor = (name) => {
        const colors = { 'Admin': 'blue', 'Super-Admin': 'red', 'Manager': 'purple' };
        return colors[name] || 'orange';
    };


</script>






