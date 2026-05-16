<style scoped>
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

        <PageHeader
            :title="t('role')"
            :sub-title="t('manage_roles_permissions')"
        >
            <template #extra>
                <a-space v-if="hasPermission('system.monitor.edit')">
                    <BtnCreate @click="openModal" />
                    <BtnActivity @click="activityDrawer = true" />
                </a-space>
            </template>
        </PageHeader>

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
                        <div class="d-flex align-items-center">
                            <a-avatar 
                                :style="{ backgroundColor: record.color || '#1890ff' }" 
                                class="me-2 shadow-sm" 
                                size="small"
                            >
                                {{ record.name?.charAt(0).toUpperCase() }}
                            </a-avatar>
                            <div class="d-flex flex-column">
                                <span class="fw-bold text-primary">{{ getLocalizedRoleName(record) }}</span>
                                <small class="text-muted" style="font-size: 0.7rem;">ID: {{ text }}</small>
                            </div>
                        </div>
                    </template>

                    <template v-if="column.key === 'permissions'">
                        <div class="d-flex flex-wrap gap-1">
                            <template v-if="record.permissions && record.permissions.length">
                                <a-tag v-for="perm in record.permissions.slice(0, 4)" :key="perm" 
                                    :color="getActionColor(perm)"
                                    class="rounded-pill" style="font-size: 0.7rem;">
                                    {{ getPermissionLabel(perm) }}
                                </a-tag>
                                <a-tag v-if="record.permissions.length > 4" class="rounded-pill" style="font-size: 0.7rem;">
                                    +{{ record.permissions.length - 4 }}
                                </a-tag>
                            </template>
                            <span v-else class="text-muted small fst-italic">{{ t('no_permissions_assigned') }}</span>
                        </div>
                    </template>

                    <template v-if="column.key === 'level'">
                        <a-badge :count="text" :number-style="{ backgroundColor: '#d9d9d9' }" />
                    </template>

                    <template v-if="column.key === 'default_route'">
                        <a-tag v-if="text" color="orange" class="rounded-pill" style="font-size: 0.75rem;">
                            <LinkOutlined class="me-1" /> {{ text }}
                        </a-tag>
                        <span v-else class="text-muted small fst-italic" style="font-size: 0.75rem;">/dashboard</span>
                    </template>

                    <template v-if="column.key === 'action'">
                        <a-space v-if="hasPermission('system.monitor.edit')">
                            <BtnEdit @click="openModal(record)" />
                            <a-popconfirm 
                                v-if="!['Admin', 'Teacher', 'Student'].includes(record.name)"
                                :title="t('msg_delete_role_confirm')" 
                                @confirm="deleteRole(record.id)"
                                :ok-text="t('yes')" :cancel-text="t('no')"
                            >
                                <BtnDelete />
                            </a-popconfirm>
                        </a-space>
                    </template>
                </template>
            </a-table>
        </a-card>

         <a-drawer v-model:open="modalVisible" @ok="submitForm"
            :confirmLoading="form.processing" width="min(100vw, 1250px)" centered>
            <template #title>
                <a-row type="flex" justify="space-between" align="middle" class="w-100">
                    <a-col>
                        <h4 class="mb-1 text-primary fw-bold">{{ form.id ? t('update_role') : t('create_new_role') }}</h4>
                        <p class="mb-0 text-muted small fw-normal">{{ t('configure_role_metadata_and_permissions') || 'Configure role identification and access control levels.' }}</p>
                    </a-col>
                    <a-col>
                        <a-card size="small" class="role-preview-card shadow-sm" :bodyStyle="{ padding: '12px' }">
                            <a-space size="middle">
                                <a-avatar :style="{ backgroundColor: form.color || '#1890ff' }" size="large" class="shadow-sm">
                                    {{ form.name?.charAt(0).toUpperCase() || 'R' }}
                                </a-avatar>
                                <div class="d-flex flex-column">
                                    <span class="fw-bold text-dark">{{ getLocalizedRoleName(form) || 'Role Preview' }}</span>
                                    <a-tag :color="form.color" class="m-0 rounded-pill" style="font-size: 0.7rem;">LEVEL {{ form.level }}</a-tag>
                                </div>
                            </a-space>
                        </a-card>
                    </a-col>
                </a-row>
            </template>

            <template #footer>
                <div class="d-flex justify-content-end gap-2 px-3 py-2">
                    <a-button size="large" @click="modalVisible = false">{{ t('cancel') || 'Cancel' }}</a-button>
                    <a-button type="primary" size="large" @click="submitForm" :loading="form.processing" class="px-5">
                        {{ form.id ? t('update') : t('create') }}
                    </a-button>
                </div>
            </template>

            <div class="px-4 pb-4">
                <a-form layout="vertical">
                    <a-row :gutter="32">
                        <a-col :xs="24" :lg="8">
                            <div class="section-block mb-4">
                                <h6 class="section-title mb-3"><IdcardOutlined class="me-2 text-primary"/>{{ t('role_identity') || 'Role Identity' }}</h6>
                                
                                <a-form-item :label="t('role_name')" required>
                                    <a-input v-model:value="form.name" :disabled="form.id && form.name === 'Administrator'" :placeholder="t('ph_role_example')" size="large">
                                        <template #prefix><TagOutlined class="text-muted" /></template>
                                    </a-input>
                                    <small class="text-danger" v-if="form.errors.name">{{ form.errors.name }}</small>
                                </a-form-item>

                                <a-form-item :label="t('display_name') + ' (Override)'">
                                    <a-input v-model:value="form.display_name" placeholder="eg. គ្រូបង្រៀន (Teacher)" size="large">
                                        <template #prefix><FontSizeOutlined class="text-muted" /></template>
                                    </a-input>
                                </a-form-item>

                                <a-row :gutter="12">
                                    <a-col :span="24">
                                        <a-form-item :label="t('color') || 'UI Color'">
                                            <div class="d-flex align-items-center border rounded p-1 " style="height: 40px;">
                                                <input type="color" v-model="form.color" class="border-0 bg-transparent ms-1" style="width: 32px; height: 32px; cursor: pointer;" />
                                                <span class="ms-2 small text-muted mono">{{ form.color }}</span>
                                            </div>
                                        </a-form-item>
                                    </a-col>
                                </a-row>

                                <a-form-item :label="t('level') || 'Hierarchy Level'">
                                    <a-input-number v-model:value="form.level" :min="0" style="width: 100%" size="large" />
                                </a-form-item>

                                <a-form-item :label="t('default_route') || 'Default Route'">
                                    <a-input v-model:value="form.default_route" placeholder="/dashboard" size="large">
                                        <template #prefix><LinkOutlined class="text-muted" /></template>
                                    </a-input>
                                </a-form-item>
                            </div>
                        </a-col>

                        <a-col :xs="24" :lg="16">
                            <div class="section-block">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <h6 class="section-title mb-0"><LockOutlined class="me-2 text-primary"/>{{ t('permissions_assignment') }}</h6>
                                    <a-input-search 
                                        v-model:value="permissionSearch" 
                                        :placeholder="t('search_permissions') || 'Search permissions...'" 
                                        style="width: 250px" 
                                        size="small"
                                        allow-clear
                                    />
                                </div>

                                <div class="mb-3 d-flex gap-2 justify-content-between  p-2 rounded border">
                                    <a-space>
                                        <a-button size="small" @click="selectAllPermissions" type="dashed">{{ t('select_all') || 'Select All' }}</a-button>
                                        <a-button size="small" @click="form.permissions = []" type="dashed">{{ t('deselect_all') || 'Deselect All' }}</a-button>
                                    </a-space>
                                    <a-radio-group v-model:value="activeModule" size="small" button-style="solid">
                                        <a-radio-button v-for="module in Object.keys(filteredGroupedPermissions)" :key="module" :value="module">
                                            {{ module.toUpperCase() }}
                                        </a-radio-button>
                                    </a-radio-group>
                                </div>

                                <div class="permission-selector p-3 border rounded  shadow-inner" style="max-height: 550px; overflow-y: auto;">
                                    <template v-if="activeModule && filteredGroupedPermissions[activeModule]">
                                        <a-row :gutter="[16, 16]">
                                            <a-col v-for="(actions, resource) in filteredGroupedPermissions[activeModule]" :key="resource" :xs="24" :sm="12" :md="12">
                                                <a-card size="small" class="h-100 border-dashed hover-shadow-sm transition-all" style="border-radius: 8px;">
                                                    <template #title>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <span class="fw-bold text-dark" style="font-size: 0.8rem;">{{ getLocalizedModule(resource) }}</span>
                                                            <a-switch size="small" :checked="isAllSelected(actions)" @change="(checked) => toggleAllInGroup(checked, actions)" />
                                                        </div>
                                                    </template>
                                                    <div class="d-flex flex-wrap gap-2">
                                                        <a-checkbox v-for="perm in actions" :key="perm.name" :checked="form.permissions.includes(perm.name)" @change="(e) => togglePermission(e.target.checked, perm.name)">
                                                            <a-tag :color="getActionColor(perm.name)" class="m-0 cursor-pointer" style="font-size: 0.7rem; border: none;">
                                                                {{ getLocalizedAction(perm) }}
                                                            </a-tag>
                                                        </a-checkbox>
                                                    </div>
                                                </a-card>
                                            </a-col>
                                        </a-row>
                                    </template>
                                    <div v-else class="text-center p-5 text-muted">
                                        <a-empty :description="t('no_permissions_found') || 'No permissions found matching your search.'" />
                                    </div>
                                </div>
                            </div>
                        </a-col>
                    </a-row>
                </a-form>
            </div>
        </a-drawer>

        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            :title="t('activity_log_roles')"
            placement="right"
 width="min(100vw, 900px)"
             v-model:open="activityDrawer"
        >
            <ActivityTimeline :activities="activities" :empty-text="t('msg_no_activity_recorded')" />
        </a-drawer>

    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, computed } from 'vue';
    import { useForm, router } from '@inertiajs/vue3';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import PageHeader from '@/Pages/components/PageHeader.vue'
    import { message } from 'ant-design-vue';
    import { useI18n } from 'vue-i18n';
    import { 
        LinkOutlined,
        TagOutlined,
        FontSizeOutlined,
        SmileOutlined,
        UserOutlined,
        ReadOutlined,
        TeamOutlined,
        IdcardOutlined,
        BankOutlined,
        StarOutlined,
        ThunderboltOutlined,
        GlobalOutlined,
        SafetyCertificateOutlined,
        LockOutlined
    } from '@ant-design/icons-vue';
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
    import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue';
    import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue';
    import { usePermission } from '@/Pages/Permissions/usePermission';

    const { hasPermission } = usePermission();

    const props = defineProps({
        roles: Object,
        filters: Object,
        allPermissions: Array,
        activities: Array
    });

    const { t, locale } = useI18n();
    const modalVisible = ref(false);
    const activityDrawer = ref(false);
    const searchInput = ref(null);
    const permissionSearch = ref('');
    const activeModule = ref(null);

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
            width: '280px',
        },
        {
            title: t('level') || 'Level',
            dataIndex: 'level',
            key: 'level',
            width: '80px',
            align: 'center',
            sorter: (a, b) => a.level - b.level,
        },
        {
            title: t('permissions'),
            key: 'permissions',
        },
        {
            title: t('default_route') || 'Default Route',
            dataIndex: 'default_route',
            key: 'default_route',
            width: '180px',
        },
        ...(hasPermission('system.monitor.edit') ? [{
            title: t('actions'),
            key: 'action',
            align: 'center',
            width: '120px',
        }] : []),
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
        display_name: '',
        color: '#1890ff',
        level: 0,
        default_route: '',
        permissions: []
    });

    // Grouping Logic
    const groupedPermissions = computed(() => {
        const groups = {};
        props.allPermissions.forEach(p => {
            const parts = p.name.split('.');
            let moduleName = 'Global';
            let resourceKey = parts[1] || 'Misc';

            if (parts.length === 3) {
                // group.resource.action
                moduleName = parts[0];
            }

            if (!groups[moduleName]) groups[moduleName] = {};
            if (!groups[moduleName][resourceKey]) groups[moduleName][resourceKey] = [];
            groups[moduleName][resourceKey].push({
                name: p.name,
                module: p.module,
                action: p.action,
                display_name: p.display_name || p.name
            });
        });

        // Set default active module
        if (!activeModule.value && Object.keys(groups).length > 0) {
            activeModule.value = Object.keys(groups).includes('academic') ? 'academic' : Object.keys(groups)[0];
        }

        return groups;
    });

    const getActionColor = (permName) => {
        if (permName.includes('delete')) return 'red';
        if (permName.includes('edit')) return 'warning';
        if (permName.includes('create')) return 'success';
        if (permName.includes('view')) return 'blue';
        return 'default';
    };

    const getPermissionLabel = (permName) => {
        const p = props.allPermissions.find(p => p.name === permName);
        if (!p) return permName;

        const isKh = locale.value === 'km' || locale.value === 'kh';
        if (isKh) {
            return p.display_name || permName;
        }

        // English localization
        const parts = permName.split('.');
        const resourceKey = parts[1] || '';
        const actionKey = parts[parts.length - 1] || '';

        const action = t(actionKey) !== actionKey ? t(actionKey) : actionKey;
        const resource = t(resourceKey) !== resourceKey ? t(resourceKey) : resourceKey;

        return `${action.charAt(0).toUpperCase() + action.slice(1)} ${resource.charAt(0).toUpperCase() + resource.slice(1)}`;
    };

    const getLocalizedModule = (resourceKey) => {
        const isKh = locale.value === 'km' || locale.value === 'kh';
        if (isKh) {
            // Find a permission in this group to get the Khmer module name from DB
            const p = props.allPermissions.find(p => p.name.split('.')[1] === resourceKey);
            if (p && p.module && p.module !== resourceKey) return p.module;
        }
        
        const translated = t(resourceKey);
        return translated !== resourceKey ? translated : resourceKey.charAt(0).toUpperCase() + resourceKey.slice(1).replace(/_/g, ' ');
    };

    const getLocalizedAction = (perm) => {
        const isKh = locale.value === 'km' || locale.value === 'kh';
        if (isKh) {
            if (perm.action && perm.action !== perm.name.split('.').pop()) return perm.action;
            return perm.display_name.split(' ')[0];
        }
        
        const actionKey = perm.name.split('.').pop();
        const translated = t(actionKey);
        return translated !== actionKey ? translated : actionKey.charAt(0).toUpperCase() + actionKey.slice(1).replace(/_/g, ' ');
    };

    const getLocalizedRoleName = (record) => {
        if (!record) return '';
        const isKh = locale.value === 'km' || locale.value === 'kh';
        
        // Try translation key role_Admin etc.
        const key = `role_${record.name}`;
        const translated = t(key);
        if (translated !== key) return translated;

        // Special handling for the seeder's "Khmer (English)" format
        if (record.display_name && record.display_name.includes(' (')) {
            const parts = record.display_name.split(' (');
            const khName = parts[0];
            const enName = parts[1].replace(')', '');
            return isKh ? khName : enName;
        }

        return record.display_name || record.name;
    };

    const filteredGroupedPermissions = computed(() => {
        if (!permissionSearch.value) return groupedPermissions.value;
        
        const search = permissionSearch.value.toLowerCase();
        const filtered = {};
        
        Object.entries(groupedPermissions.value).forEach(([moduleName, resources]) => {
            const filteredResources = {};
            let hasMatch = false;

            Object.entries(resources).forEach(([resourceName, actions]) => {
                const matchedActions = actions.filter(a => 
                    a.name.toLowerCase().includes(search) || 
                    (a.display_name && a.display_name.toLowerCase().includes(search)) ||
                    (a.module && a.module.toLowerCase().includes(search)) ||
                    (a.action && a.action.toLowerCase().includes(search))
                );
                if (resourceName.toLowerCase().includes(search) || matchedActions.length > 0) {
                    filteredResources[resourceName] = actions;
                    hasMatch = true;
                }
            });

            if (moduleName.toLowerCase().includes(search) || hasMatch) {
                filtered[moduleName] = hasMatch ? filteredResources : resources;
            }
        });
        
        return filtered;
    });

    const selectAllPermissions = () => {
        form.permissions = props.allPermissions.map(p => p.name);
    };

    // Helper: Check if all permissions in a group are selected
    const isAllSelected = (actions) => {
        return actions.every(perm => form.permissions.includes(perm.name));
    };

    // Action: Toggle all in group
    const toggleAllInGroup = (checked, actions) => {
        if (checked) {
            actions.forEach(perm => {
                if (!form.permissions.includes(perm.name)) {
                    form.permissions.push(perm.name);
                }
            });
        } else {
            const names = actions.map(p => p.name);
            form.permissions = form.permissions.filter(p => !names.includes(p));
        }
    };

    const openModal = (role = null) => {
        form.clearErrors();
        if (role) {
            form.id = role.id;
            form.name = role.name;
            form.display_name = role.display_name || '';
            form.color = role.color || '#1890ff';
            form.level = role.level || 0;
            form.default_route = role.default_route || '';
            form.permissions = [...role.permissions];
        } else {
            form.reset();
            form.display_name = '';
            form.color = '#1890ff';
            form.level = 0;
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


</script>




