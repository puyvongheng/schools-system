<style scoped>
.activity-tag-created  { background: #f6ffed; color: #52c41a; border-color: #b7eb8f; }
.activity-tag-updated  { background: #e6f4ff; color: #1677ff; border-color: #91caff; }
.activity-tag-deleted  { background: #fff2f0; color: #ff4d4f; border-color: #ffccc7; }
.activity-tag-restored { background: #fff7e6; color: #fa8c16; border-color: #ffd591; }
.activity-tag-default  { background: #f5f5f5; color: #595959; border-color: #d9d9d9; }

/* បន្ថែមស្ទីលបន្តិចបន្តួចឱ្យមើលទៅរលូន */
.permission-selector::-webkit-scrollbar {
    width: 6px;
}

.text-capitalize {
    text-transform: capitalize;
}
</style>

<template>
    <AuthenticatedLayout :header-title="t('role_management')">

        <a-page-header
            :title="t('role')"
            :sub-title="t('manage_roles_permissions')"
            style="padding: 0 0 24px 0;"
        >
            <template #extra>
                <a-space>
                    <BtnCreate @click="openModal" />
                    <!-- Activity Log button -->
                    <a-tooltip :title="t('activity_log')">
                        <a-button type="default" @click="activityDrawer = true">
                            <template #icon><HistoryOutlined /></template>
                            {{ t('activity') }}
                        </a-button>
                    </a-tooltip>
                </a-space>
            </template>
        </a-page-header>

        <a-card :bordered="false" :body-style="{ padding: '16px' }" class="shadow-sm">
            <a-table 
                :dataSource="roles.data" 
                :columns="columns" 
                rowKey="id" 
                :pagination="paginationConfig" 
                @change="handleTableChange" 
                size="middle"
                :scroll="{ x: 'max-content' }"
            >
                <template #headerCell="{ column }">
                    <span v-if="column.key === 'name' && filters.search" style="color: #1890ff">
                        {{ column.title }}
                    </span>
                </template>

                <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                    <div style="padding: 8px">
                        <a-input
                            ref="searchInput"
                            :placeholder="`Search ${column.title}`"
                            :value="selectedKeys[0]"
                            style="width: 188px; margin-bottom: 8px; display: block"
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

                <template #customFilterIcon="{ filtered, column }">
                    <search-outlined v-if="column.key === 'name'" :style="{ color: filtered ? '#108ee9' : undefined }" />
                </template>

                <template #bodyCell="{ text, record, column, index }">
                    <template v-if="column.key === 'index'">
                        {{ (roles.current_page - 1) * roles.per_page + index + 1 }}
                    </template>

                    <template v-if="column.key === 'name'">
                        <span v-if="filters.search">
                            <template
                                v-for="(fragment, i) in text
                                    .toString()
                                    .split(new RegExp(`(?<=${filters.search})|(?=${filters.search})`, 'i'))"
                            >
                                <mark
                                    v-if="fragment.toLowerCase() === filters.search.toLowerCase()"
                                    :key="i"
                                    style="background-color: #ffc069; padding: 0px"
                                >
                                    {{ fragment }}
                                </mark>
                                <template v-else>{{ fragment }}</template>
                            </template>
                        </span>
                        <span v-else class="fw-bold text-primary">{{ text }}</span>
                    </template>

                    <template v-if="column.key === 'permissions'">
                        <div class="d-flex flex-wrap gap-1">
                            <template v-if="record.permissions && record.permissions.length">
                                <a-tag v-for="perm in record.permissions.slice(0, 6)" :key="perm" color="blue"
                                    class="rounded-pill">
                                    {{ perm }}
                                </a-tag>
                                <a-tag v-if="record.permissions.length > 6" class="rounded-pill">
                                    {{ t('plus_more', { count: record.permissions.length - 6 }) }}
                                </a-tag>
                            </template>
                            <span v-else class="text-muted small fst-italic">{{ t('no_permissions_assigned') }}</span>
                        </div>
                    </template>

                    <template v-if="column.key === 'action'">
                        <a-space>
                            <BtnEdit @click="openModal(record)" />
                            <a-popconfirm :title="t('msg_delete_role_confirm')" @confirm="deleteRole(record.id)"
                                :ok-text="t('yes')" :cancel-text="t('no')">
                                <BtnDelete />
                            </a-popconfirm>
                        </a-space>
                    </template>
                </template>
            </a-table>
        </a-card>

        <a-modal v-model:open="modalVisible" :title="form.id ? t('update_role') : t('create_new_role')" @ok="submitForm"
            :confirmLoading="form.processing" width="900px" centered>

            <a-form layout="vertical" class="mt-2">

                <a-form-item :label="t('role_name')" required>
                    <a-input v-model:value="form.name" :disabled="form.id && form.name === 'Administrator'" :placeholder="t('ph_role_example')" size="large">
                        <template #prefix>
                            <SafetyCertificateOutlined class="text-muted" />
                        </template>
                    </a-input>
                    <small class="text-danger" v-if="form.errors.name">{{ form.errors.name }}</small>
                </a-form-item>


                <div class="d-flex align-items-center mb-2">
                    <a-divider orientation="left" style="font-size: 14px; margin: 0;">{{ t('permissions_assignment') }}</a-divider>
                </div>

                <div class="permission-selector p-2">
                    <a-row :gutter="[16, 16]">
                        <a-col v-for="(actions, resource) in groupedPermissions" :key="resource" :xs="24" :sm="12"
                            :md="8">
                            <a-card size="small" class="h-100 border-0 shadow-sm">
                                <template #title>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-dark" style="font-size: 0.85rem;">{{
                                            resource.toUpperCase() }}</span>
                                        <a-switch size="small" :checked="isAllSelected(actions)"
                                            @change="(checked) => toggleAllInGroup(checked, actions)" />
                                    </div>
                                </template>
                                <div class="d-flex flex-column gap-2">
                                    <a-checkbox v-for="action in actions" :key="action"
                                        :checked="form.permissions.includes(action)"
                                        @change="(e) => togglePermission(e.target.checked, action)">
                                        <span class="text-capitalize" style="font-size: 0.9rem;">
                                            {{ action.split('_')[0] }}
                                        </span>
                                    </a-checkbox>
                                </div>
                            </a-card>
                        </a-col>
                    </a-row>
                </div>
            </a-form>
        </a-modal>

        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            :title="t('activity_log_roles')"
            placement="right"
 width="min(100vw, 900px)"
             v-model:open="activityDrawer"
        >
            <a-empty v-if="!activities || activities.length === 0" :description="t('msg_no_activity_recorded')" />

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
    import { ref, computed } from 'vue';
    import { useForm, router } from '@inertiajs/vue3';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import { message } from 'ant-design-vue';
    import { useI18n } from 'vue-i18n';
    import { 
        SafetyCertificateOutlined, 
        HistoryOutlined, 
        PlusCircleOutlined, 
        EditOutlined, 
        DeleteOutlined, 
        RollbackOutlined, 
        SwapOutlined,
        SearchOutlined,
    } from '@ant-design/icons-vue';
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';

    const props = defineProps({
        roles: Object,
        filters: Object,
        allPermissions: Array,
        activities: Array
    });

    const { t } = useI18n();
    const modalVisible = ref(false);
    const activityDrawer = ref(false);
    const searchInput = ref(null);

    const columns = computed(() => [
        {
            title: '#',
            key: 'index',
            width: '70px',
            align: 'center',
        },
        {
            title: t('role_name'),
            dataIndex: 'name',
            key: 'name',
            width: '250px',
            customFilterDropdown: true,
        },
        {
            title: t('permissions'),
            key: 'permissions',
        },
        {
            title: t('actions'),
            key: 'action',
            align: 'center',
            width: '120px',
        },
    ]);

    const paginationConfig = computed(() => ({
        total: props.roles.total,
        current: props.roles.current_page,
        pageSize: props.roles.per_page,
        showTotal: (total) => `Total ${total} items`,
    }));

    const handleSearchCustom = (selectedKeys, confirm, dataIndex) => {
        confirm();
        router.get(route('roles.index'), { search: selectedKeys[0] }, { preserveState: true, replace: true });
    };

    const handleReset = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(route('roles.index'), { search: null }, { preserveState: true, replace: true });
    };

    const handleTableChange = (pagination) => {
        router.get(route('roles.index'), { page: pagination.current, search: props.filters?.search }, { preserveState: true });
    };
    
    const form = useForm({
        id: null,
        name: '',
        permissions: []
    });

    // Grouping Logic
    const groupedPermissions = computed(() => {
        const groups = {};
        props.allPermissions.forEach(p => {
            const parts = p.name.split('_');
            const resource = parts.length > 1 ? parts.slice(1).join(' ') : 'Global';
            if (!groups[resource]) groups[resource] = [];
            groups[resource].push(p.name);
        });
        return groups;
    });

    // Helper: Check if all permissions in a group are selected
    const isAllSelected = (actions) => {
        return actions.every(action => form.permissions.includes(action));
    };

    // Action: Toggle all in group
    const toggleAllInGroup = (checked, actions) => {
        if (checked) {
            actions.forEach(action => {
                if (!form.permissions.includes(action)) {
                    form.permissions.push(action);
                }
            });
        } else {
            form.permissions = form.permissions.filter(p => !actions.includes(p));
        }
    };

    const openModal = (role = null) => {
        form.clearErrors();
        if (role) {
            form.id = role.id;
            form.name = role.name;
            form.permissions = [...role.permissions];
        } else {
            form.reset();
            form.permissions = [];
            form.id = null;
        }
        modalVisible.value = true;
    };

    const togglePermission = (checked, permName) => {
        if (checked) {
            form.permissions.push(permName);
        } else {
            form.permissions = form.permissions.filter(p => p !== permName);
        }
    };

    const submitForm = () => {
        const action = form.id ? route('roles.update', form.id) : route('roles.store');
        const method = form.id ? 'put' : 'post';

        form[method](action, {
            onSuccess: () => {
                modalVisible.value = false;
                message.success(t(form.id ? 'msg_role_updated_successfully' : 'msg_role_created_successfully'));
            }
        });
    };

    const deleteRole = (id) => {
        router.delete(route('roles.destroy', id), {
            onSuccess: () => message.success(t('msg_role_deleted_successfully'))
        });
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