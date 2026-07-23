
<template>

        <PageHeader
            :title="t('role')"
            :sub-title="t('manage_roles_permissions')" >
            <template #extra>
                <a-space v-if="hasPermission('system.roles.create')">
                    <BtnCreate @click="openModal" />
                    <A_log :activities="activities" />
                </a-space>
            </template>
        </PageHeader>


            <a-table 
                :dataSource="roles.data" 
                :columns="columns" 
                rowKey="id" 
                :pagination="paginationConfig" 
                @change="handleTableChange" 
                size="middle":scroll="{ x: 'max-content' }" >
                <template #headerCell="{ column }">
                    <span v-if="column.key === 'display_name' && filters.search" style="color: #1890ff">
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
                    <search-outlined v-if="column.key === 'display_name'" :style="{ color: filtered ? '#108ee9' : undefined }" />
                </template>

                <template #bodyCell="{ text, record, column, index }">
                    <template v-if="column.key === 'index'">
                        {{ (roles.current_page - 1) * roles.per_page + index + 1 }}
                    </template>

                    <template v-if="column.key === 'display_name'">
                       <div class="flex items-center gap-2">
                            <span
                                class="inline-block w-2 h-2 rounded-full"
                                :style="{ backgroundColor: record.color || '#1890ff' }"
                            />
                            <span class="font-bold text-dark">{{ record.display_name || record.name }}</span>
                        </div>
                    </template>

                    <template v-if="column.key === 'name'">
                        <a-tag :color="['Admin', 'Teacher', 'Student'].includes(text) ? 'processing' : undefined" class="font-mono">{{ text }}</a-tag>
                    </template>

                    <template v-if="column.key === 'permissions'">
                        <div class="d-flex flex-wrap gap-1">
                            <template v-if="record.permissions && record.permissions.length">
                                <a-tag v-for="perm in record.permissions.slice(0, 0)" :key="perm" 
                                    :color="getActionColor(perm)"
                                    class="rounded-pill" style="font-size: 0.7rem;">
                                    {{ getPermissionLabel(perm) }}
                                </a-tag>
                                <a-tag v-if="record.permissions.length > 2" class="rounded-pill" style="font-size: 0.7rem;">
                                    +{{ record.permissions.length - 2 }}
                                </a-tag>
                            </template>
                            <span v-else class="text-muted small fst-italic">{{ t('no_permissions_assigned') }}</span>
                        </div>
                    </template>

                    <template v-if="column.key === 'level'">
                       
                         <Level
                    :level="text"
                    class="inline-block"
                />
                    </template>

                    <template v-if="column.key === 'default_route'">
                        <div v-if="text" >
                             {{ text }}
                    </div>
                        <span v-else class="text-muted small fst-italic" style="font-size: 0.75rem;">/dashboard</span>
                    </template>

                    <template v-if="column.key === 'action'">
                        <a-space v-if="hasPermission('system.roles.edit')">
                            <template v-if="Number(record.level ?? 0) <= myMaxLevel || myMaxLevel >= 100">
                                <BtnEdit @click="openModal(record)" />
                                <a-popconfirm 
                                    v-if="!['Admin', 'Teacher', 'Student'].includes(record.name)"
                                    :title="t('msg_delete_role_confirm')" 
                                    @confirm="deleteRole(record.id)"
                                    :ok-text="t('yes')" :cancel-text="t('no')"
                                >
                                    <BtnDelete />
                                </a-popconfirm>
                            </template>
                            <template v-else>
                                <a-tooltip title="អ្នកមិនមានសិទ្ធិកែប្រែ Role ដែលមាន Level ធំជាងខ្លួនទេ">
                                    <LockOutlined style="color: #ff4d4f; font-size: 16px;" />
                                </a-tooltip>
                            </template>
                        </a-space>
                    </template>
                </template>
            </a-table>


         <a-drawer v-model:open="modalVisible" @ok="submitForm"
            :confirmLoading="form.processing"  :width=" 'min(100vw, 920px)' " centered>
            <template #title>
          {{ form.id ? t('update_role') : t('create_new_role') }}
                 
            </template>
            
           <template #extra>
                        <a-space>
                           <a-button size="large" @click="modalVisible = false">{{ t('cancel') || 'Cancel' }}</a-button>
                    <a-button type="primary" size="large" @click="submitForm" :loading="form.processing" class="px-5">
                        {{ form.id ? t('update') : t('create') }}
                    </a-button>
                    </a-space>
            </template>
            

       
            <div class="px-4 pb-4">

                <a-form layout="vertical">
                            <div class="section-block mb-4">
                                <h6 class="section-title mb-3"><IdcardOutlined class="me-2 text-primary"/>{{ t('role_identity') || 'Role Identity' }}</h6>
                                
                                <a-form-item :label="t('role_name')" required>
                                    <a-input v-model:value="form.name" :disabled="form.id && ['Admin', 'Teacher', 'Student', 'Administrator'].includes(form.name)" :placeholder="t('ph_role_example')" size="large">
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
                                    <a-input-number 
                                        v-model:value="form.level" 
                                        :min="0" 
                                        :max="myMaxLevel"
                                        style="width: 100%" 
                                        size="large" 
                                    />
                                    <small class="text-muted">អ្នកអាចកំណត់ Level ត្រឹមអតិបរមា: {{ myMaxLevel }} (Your Max Level)</small>
                                </a-form-item>

                                <a-form-item :label="t('default_route') || 'Default Route'">
                                    <a-input v-model:value="form.default_route" placeholder="/dashboard" size="large">
                                        <template #prefix><LinkOutlined class="text-muted" /></template>
                                    </a-input>
                                </a-form-item>
                            </div>
                    

                            <div class="section-block">
                               

                                <div class="mb-3 d-flex gap-2 justify-content-between  p-2 rounded border">
                                    <a-space>
                                        <a-button size="small" @click="selectAllPermissions" type="dashed">{{ t('select_all') || 'Select All' }}</a-button>
                                        <a-button size="small" @click="form.permissions = []" type="dashed">{{ t('deselect_all') || 'Deselect All' }}</a-button>
                                    </a-space>
                                    <a-radio-group v-model:value="activeModule" size="small" button-style="solid">
                                     <!-- ── គន្លឹះដោះស្រាយ៖ Filter លាក់ module 'cms' បើមិនមែនជា Admin ── -->
        <a-radio-button 
        v-for="module in visibleModules"
            :key="module" 
            :value="module"
        >
            {{ module.toUpperCase() }}
        </a-radio-button>

                                    </a-radio-group>
                                </div>

                                    <template v-if="activeModule && filteredGroupedPermissions[activeModule]">

                                        <!-- Warning banner when Admin edits SYSTEM module -->
                                        <a-alert
                                            v-if="isAdminRole && activeModule === 'system'"
                                            type="warning"
                                            show-icon
                                            class="mb-3"
                                            message="ការពារប្រព័ន្ធ (System Protected)"
                                            description="សិទ្ធ SYSTEM មិនអាចដកចេញពី Admin បានទេ ដើម្បីការពារមិនឱ្យប្រព័ន្ធខូច។ (System permissions are locked for Admin to prevent system lockout.)"
                                        />

                                        <a-row :gutter="[16, 16]">

                                            <a-col v-for="(actions, resource) in filteredGroupedPermissions[activeModule]" :key="resource" :xs="24" :sm="12" :md="12" :lg="6">
                                                <a-card size="small"  >
                                                  

                                                    <template #title>

                                                        {{ getLocalizedModule(resource) }}
                                                            <a-switch 
                                                                size="small" 
                                                                :checked="isAllSelected(actions)" 
                                                                @change="(checked) => toggleAllInGroup(checked, actions)"
                                                                :disabled="isGroupDisabled(actions)"
                                                            />
                                                      
                                                    </template>

                                                  <a-space direction="vertical" class="w-full">

                                                   <a-checkbox v-for="perm in actions" :key="perm.name"
                                                        :checked="form.permissions.includes(perm.name)"
                                                        @change="(e) => togglePermission(e.target.checked, perm.name)"
                                                        :disabled="isPermissionDisabled(perm.name)">
                                                        <a-tag :color="getActionColor(perm.name)"
                                                            class="pointer-events-none">
                                                            {{ getLocalizedAction(perm) }}
                                                        </a-tag>
                                                    </a-checkbox>
                                                </a-space>

                                                </a-card>
                                            </a-col>
                                        </a-row>
                                    </template>
                                    <div v-else class="text-center p-5 text-muted">
                                        <a-empty :description="t('no_permissions_found') || 'No permissions found matching your search.'" />
                                    </div>
                            </div>
                  
                </a-form>
         
       
         
            </div>
        </a-drawer>




     
</template>

<script setup>
    import { ref, computed } from 'vue';
    import { useForm, router } from '@inertiajs/vue3';
    import PageHeader from '@/Pages/components/PageHeader.vue'
    import { useI18n } from 'vue-i18n';
    import { 
        LinkOutlined,
        TagOutlined,
        FontSizeOutlined,
        IdcardOutlined,
           LockOutlined
    } from '@ant-design/icons-vue';
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
    import { usePermission } from '@/Pages/Permissions/usePermission';
    import A_log from '@/Pages/components/drawerActivity_log.vue';
    import Level from '@/Pages/Permissions/level.vue'
import { Popup } from 'leaflet';
    const { hasPermission } = usePermission();
    const page = usePage();
    const myMaxLevel = computed(() => Number(page.props.auth?.max_role_level ?? 0));
    const props = defineProps({
        roles: Object,
        filters: Object,
        allPermissions: Array,
        activities: Array
    });

    const { t, locale } = useI18n();
    const modalVisible = ref(false);

    const permissionSearch = ref('');
    const activeModule = ref(null);

    // True when editing the Admin role — used to lock SYSTEM permissions
    const isAdminRole = computed(() => form.name === 'Admin' || form.name === 'Administrator');

    const columns = computed(() => [
        {
            title: '#',
            key: 'index',
            align: 'center',
            sorter: (a, b) => a.id - b.id,
        },
        {
            title: t('display_name') || 'Display Name',
            dataIndex: 'display_name',
            key: 'display_name',
            customFilterDropdown: true,
            sorter: (a, b) => (a.display_name || '').localeCompare(b.display_name || ''),
        },
        {
            title: t('role_name') || 'Role Name',
            dataIndex: 'name',
            key: 'name',
            sorter: (a, b) => (a.name || '').localeCompare(b.name || ''),
        },
        {
            title: t('level') || 'Level',
            dataIndex: 'level',
            key: 'level',
            align: 'center',
            sorter: (a, b) => a.level - b.level,
        },
        {
            title: t('permissions'),
            key: 'permissions',
            sorter: (a, b) => (a.permissions?.length || 0) - (b.permissions?.length || 0),
        },
        {
            title: t('default_route') || 'Default Route',
            dataIndex: 'default_route',
            key: 'default_route',
            sorter: (a, b) => (a.default_route || '').localeCompare(b.default_route || ''),
        },
        ...(hasPermission('system.roles.edit') ? [{
            title: t('actions'),
            key: 'action',
            align: 'center',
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


    // ── គន្លឹះដោះស្រាយ៖ Filter លាក់ module 'cms' បើមិនមែនជា Admin ── 
    const visibleModules = computed(() => {
  const modules = Object.keys(filteredGroupedPermissions.value || {});

// ប្រើ ?. เพื่อការពារ Error បើ User គ្មាន Role (Array ទទេ)
  const roleName = page.props.auth?.roles?.[0]?.name;

  // បើជា Admin ឲ្យឃើញទាំងអស់
  if (roleName === 'Admin') {
    return modules;
  }
  
  
  // បើមិនមែន Admin ទេ លុប 'cms' និង 'timetables' ចេញ
  return modules.filter(m => m !== 'cms' && m !== 'timetables');
});

    
    const isPermissionDisabled = (permName) => {

        if (isAdminRole.value && activeModule.value === 'system') {
            return true;
        }
        // បើមិនមែនជា Admin ទេ ហើយ permission ដែលកំពុងរៀបចំនេះ មិនស្ថិតនៅក្នុងបញ្ជីសិទ្ធិរបស់គាត់មានឡើយ
        if (!isAdminRole.value) {
            const userPermissions = page.props.auth?.permissions || [];
            
            // បើគាត់អត់មានសិទ្ធិនឹងទេ គឺមិនអនុញ្ញាតឱ្យគាត់ទៅ Check/Uncheck ឱ្យគេកើតឡើយ
            if (!userPermissions.includes(permName)) {
                return true;
            }
        }


        return false;
    };

    const isGroupDisabled = (actions) => {
        if (isAdminRole.value && activeModule.value === 'system') return true;
        return actions.every(perm => isPermissionDisabled(perm.name));
    };

    const selectAllPermissions = () => {
        form.permissions = props.allPermissions
            .filter(p => !isPermissionDisabled(p.name))
            .map(p => p.name);
    };

    const isAllSelected = (actions) => {
        return actions.every(perm => form.permissions.includes(perm.name));
    };

    // Action: Toggle all in group
    const toggleAllInGroup = (checked, actions) => {
        if (checked) {
            actions.forEach(perm => {
                if (isPermissionDisabled(perm.name)) return;
                if (!form.permissions.includes(perm.name)) {
                    form.permissions.push(perm.name);
                }
            });
        } else {
            const names = actions.map(p => p.name).filter(name => !isPermissionDisabled(name));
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
            }
        });
    };

    const deleteRole = (id) => {
        router.delete(route('roles.destroy', id), {
        });
    };


</script>




