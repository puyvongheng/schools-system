<template>
    <AuthenticatedLayout :header-title="t('permissions')">
        <PageHeader :title="t('permissions')" :sub-title="t('manage_access_control')">
            <template #extra>
                <a-space>
                    <a-radio-group v-model:value="viewMode" size="small" button-style="solid">
                        <a-radio-button value="table"><TableOutlined /></a-radio-button>
                        <a-radio-button value="grid"><AppstoreOutlined /></a-radio-button>
                    </a-radio-group>
                    <a-divider type="vertical" />
                    <a-switch 
                        v-model:checked="useKhmerDisplay" 
                        :checked-children="t('display_name')" 
                        :un-checked-children="t('technical_name') || 'Technical'"
                    />
                    <a-input-search 
                        v-model:value="filters.search" 
                        :placeholder="t('search_permissions') || 'Search permissions...'" 
                        style="width: 250px"
                        allow-clear
                        @search="handleGlobalSearch"
                    />
                </a-space>
            </template>
        </PageHeader>

        <div v-if="hasPermission('system.monitor.edit')" class="mb-4 bg-white p-3 rounded shadow-sm border">
            <h6 class="mb-3 text-primary fw-bold"><PlusCircleOutlined class="me-2"/>{{ t('add_new_permission') || 'Add New Permission' }}</h6>
                <a-row :gutter="12">
                    <a-col :xs="24" :sm="12" :md="6">
                        <a-form-item :label="t('technical_name') || 'Technical Name'" :help="createForm.errors.name" :validate-status="createForm.errors.name ? 'error' : ''" class="mb-2 w-100">
                            <a-input v-model:value="createForm.name" placeholder="academic.students.view" size="large">
                                <template #prefix><LockOutlined class="text-muted"/></template>
                            </a-input>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :md="6">
                        <a-form-item :label="t('module') + ' (Khmer)'" class="mb-2 w-100">
                            <a-input v-model:value="createForm.module" placeholder="ការគ្រប់គ្រងសិស្ស" size="large">
                                <template #prefix><TagOutlined class="text-muted"/></template>
                            </a-input>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :md="6">
                        <a-form-item :label="t('action') + ' (Khmer)'" class="mb-2 w-100">
                            <a-input v-model:value="createForm.action" placeholder="មើល" size="large">
                                <template #prefix><FontSizeOutlined class="text-muted"/></template>
                            </a-input>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :md="6">
                        <a-form-item :label="t('display_name') + ' (Override)'" class="mb-2 w-100">
                            <a-input v-model:value="createForm.display_name" placeholder="Leave empty for auto" size="large">
                                <template #prefix><FontSizeOutlined class="text-muted" /></template>
                            </a-input>
                        </a-form-item>
                    </a-col>
                </a-row>
                <div class="d-flex justify-content-end mt-2">
                    <BtnCreate @click="submitCreate" :loading="createForm.processing" size="large" class="px-5"/>
                </div>
        </div>

        <template v-if="viewMode === 'table'">
            <a-card :bordered="false" :body-style="{ padding: '0' }">
                <a-table :dataSource="permissions.data" :columns="columns" :pagination="paginationConfig" @change="handleTableChange"
                    rowKey="id" size="middle">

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
                                Search
                            </a-button>
                            <a-button size="small" style="width: 90px" @click="handleReset(clearFilters, confirm)">
                                Reset
                            </a-button>
                        </div>
                    </template>

                    <template #customFilterIcon="{ filtered, column }">
                        <search-outlined v-if="column.key === 'name'" :style="{ color: filtered ? '#108ee9' : undefined }" />
                    </template>

                    <template #bodyCell="{ text, record, column, index }">
                        <template v-if="column.key === 'index'">
                            {{ (permissions.current_page - 1) * permissions.per_page + index + 1 }}
                        </template>

                        <template v-if="column.key === 'name'">
                            <div class="d-flex flex-column">
                                <span class="fw-bold text-dark">{{ record.name }}</span>
                                <small class="text-muted" v-if="record.display_name">{{ record.display_name }}</small>
                            </div>
                        </template>

                        <template v-if="column.key === 'module'">
                            <a-tag color="blue">{{ text || '---' }}</a-tag>
                        </template>

                        <template v-if="column.key === 'action'">
                            <a-tag :color="getActionColor(record.name)">{{ text || record.name.split('.').pop() }}</a-tag>
                        </template>

                        <template v-if="column.key === 'display_name'">
                            <span class="text-primary fw-medium">{{ text || '---' }}</span>
                        </template>

                        <template v-if="column.key === 'created_at'">
                            {{ dayjs(text).format('DD-MMM-YYYY') }}
                        </template>

                        <template v-if="column.key === 'management'">
                            <a-space v-if="hasPermission('system.monitor.edit')">
                                <BtnEdit @click="openEditModal(record)" />
                                <a-popconfirm title="Delete this permission?" @confirm="deletePermission(record.id)">
                                    <BtnDelete />
                                </a-popconfirm>
                            </a-space>
                        </template>
                    </template>
                </a-table>
            </a-card>
        </template>

        <template v-else>
            <div class="grouped-permissions-container">
                <div v-for="(resources, moduleName) in groupedPermissions" :key="moduleName" class="mb-5">
                    <h5 class="module-title border-start border-primary border-4 ps-3 mb-4 text-primary fw-bold text-uppercase" style="letter-spacing: 1px;">
                        {{ moduleName }}
                    </h5>
                    <a-row :gutter="[16, 16]">
                        <a-col v-for="(actions, resourceName) in resources" :key="resourceName" :xs="24" :sm="12" :md="8" :lg="6">
                            <a-card size="small" class="h-100 shadow-sm border-dashed hover-shadow-md transition-all">
                                <template #title>
                                    <span class="fw-bold text-dark" style="font-size: 0.85rem;">{{ resourceName }}</span>
                                </template>
                                <div class="d-flex flex-wrap gap-2">
                                    <div v-for="perm in actions" :key="perm.id" class="permission-item p-1 border rounded bg-light-hover d-flex align-items-center justify-content-between w-100">
                                        <div class="d-flex align-items-center gap-2">
                                            <a-tag :color="getActionColor(perm.name)" class="m-0" style="font-size: 0.7rem;">
                                                {{ perm.action || perm.name.split('.').pop() }}
                                            </a-tag>
                                            <small class="text-muted text-truncate" style="max-width: 120px;">{{ useKhmerDisplay ? perm.display_name : perm.name }}</small>
                                        </div>
                                        <a-space size="small">
                                            <a-button type="text" size="small" @click="openEditModal(perm)" class="text-primary p-0">
                                                <template #icon><EditOutlined style="font-size: 10px;"/></template>
                                            </a-button>
                                            <a-popconfirm title="Delete?" @confirm="deletePermission(perm.id)">
                                                <a-button type="text" size="small" danger class="p-0">
                                                    <template #icon><DeleteOutlined style="font-size: 10px;"/></template>
                                                </a-button>
                                            </a-popconfirm>
                                        </a-space>
                                    </div>
                                </div>
                            </a-card>
                        </a-col>
                    </a-row>
                </div>
            </div>
            
            <!-- Pagination for Grouped View -->
            <div class="mt-4 d-flex justify-content-center">
                <a-pagination v-bind="paginationConfig" @change="(page) => handleTableChange({current: page})" />
            </div>
        </template>

        <a-modal v-model:open="editModalVisible" title="Edit Permission" @ok="submitEdit"
            :confirmLoading="editForm.processing">
            <a-form layout="vertical" class="mt-3">
                <a-form-item label="Technical Name (id)" required>
                    <a-input v-model:value="editForm.name" placeholder="e.g. academic.students.view" />
                    <small class="text-danger" v-if="editForm.errors.name">{{ editForm.errors.name }}</small>
                </a-form-item>
                <a-row :gutter="12">
                    <a-col :span="12">
                        <a-form-item :label="t('module') + ' (Khmer)'">
                            <a-input v-model:value="editForm.module" placeholder="e.g. ការគ្រប់គ្រងសិស្ស" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('action') + ' (Khmer)'">
                            <a-input v-model:value="editForm.action" placeholder="e.g. មើល" />
                        </a-form-item>
                    </a-col>
                </a-row>
                <a-form-item :label="t('display_name') + ' (Override)'">
                    <a-input v-model:value="editForm.display_name" placeholder="Leave empty to auto-generate" />
                </a-form-item>
            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, watch, computed } from 'vue';
    import { useI18n } from 'vue-i18n';

    const { t } = useI18n();
    import { usePermission } from '@/Pages/Permissions/usePermission';

    const { hasPermission } = usePermission();
    import { useForm, router } from '@inertiajs/vue3';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
    import { message } from 'ant-design-vue';
    import { 
        PlusCircleOutlined, 
        SearchOutlined, 
        LockOutlined, 
        FontSizeOutlined,
        TagOutlined,
        EditOutlined,
        DeleteOutlined,
        TableOutlined,
        AppstoreOutlined
    } from '@ant-design/icons-vue';
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
    import dayjs from 'dayjs';
    import { debounce } from 'lodash';

    // 1. Props
    const props = defineProps({
        permissions: Object, // Paginated object
        filters: Object
    });

    // 2. State
    const searchInput = ref(null);
    const editModalVisible = ref(false);
    const useKhmerDisplay = ref(localStorage.getItem('perm_display_mode') === 'khmer');
    const viewMode = ref(localStorage.getItem('perm_view_mode') || 'table');

    watch(useKhmerDisplay, (val) => {
        localStorage.setItem('perm_display_mode', val ? 'khmer' : 'tech');
    });

    watch(viewMode, (val) => {
        localStorage.setItem('perm_view_mode', val);
    });

    const columns = computed(() => {
        const baseColumns = [
            {
                title: '#',
                key: 'index',
                width: '60px',
                align: 'center',
            },
            {
                title: t('technical_name') || 'Technical Name',
                dataIndex: 'name',
                key: 'name',
            },
            {
                title: t('module'),
                dataIndex: 'module',
                key: 'module',
            },
            {
                title: t('action'),
                dataIndex: 'action',
                key: 'action',
            },
            {
                title: t('display_name'),
                dataIndex: 'display_name',
                key: 'display_name',
            },
            ...(hasPermission('system.monitor.edit') ? [{
                title: t('actions'),
                key: 'management',
                align: 'right',
                width: '120px',
            }] : []),
        ];

        if (useKhmerDisplay.value) {
            return baseColumns.filter(col => col.key !== 'name');
        }
        return baseColumns;
    });

    const createForm = useForm({ 
        name: '',
        module: '',
        action: '',
        display_name: '' 
    });
    const editForm = useForm({ 
        id: null, 
        name: '',
        module: '',
        action: '',
        display_name: ''
    });

    // Grouping Logic
    const groupedPermissions = computed(() => {
        const groups = {};
        props.permissions.data.forEach(p => {
            const parts = p.name.split('.');
            let moduleName = 'Global';
            let resourceName = 'Misc';

            if (parts.length === 3) {
                moduleName = parts[0];
                resourceName = p.module || parts[1];
            } else if (parts.length === 2) {
                resourceName = p.module || parts[0];
            }

            if (!groups[moduleName]) groups[moduleName] = {};
            if (!groups[moduleName][resourceName]) groups[moduleName][resourceName] = [];
            groups[moduleName][resourceName].push(p);
        });
        return groups;
    });

    const getActionColor = (permName) => {
        if (permName.includes('delete')) return 'red';
        if (permName.includes('edit')) return 'orange';
        if (permName.includes('create')) return 'green';
        if (permName.includes('view')) return 'blue';
        return 'default';
    };

    // 3. Computed Pagination
    const paginationConfig = computed(() => ({
        total: props.permissions.total,
        current: props.permissions.current_page,
        pageSize: props.permissions.per_page,
        showSizeChanger: false,
        showTotal: (total) => `Total: ${total}`,
    }));

    // 4. Actions

    // Search Logic
    const handleGlobalSearch = (val) => {
        router.get(route('permissions.index'), { search: val }, { preserveState: true, replace: true });
    };

    const handleSearchCustom = (selectedKeys, confirm, dataIndex) => {
        confirm();
        router.get(route('permissions.index'), { search: selectedKeys[0] }, { preserveState: true, replace: true });
    };

    const handleReset = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(route('permissions.index'), { search: null }, { preserveState: true, replace: true });
    };

    const handleTableChange = (pagination) => {
        router.get(route('permissions.index'), { page: pagination.current, search: props.filters.search }, { preserveState: true });
    };

    // Create
    const submitCreate = () => {
        if (!createForm.name) return;
        createForm.post(route('permissions.store'), {
            onSuccess: () => {
                message.success('Permission Added');
                createForm.reset();
            }
        });
    };

    // Edit
    const openEditModal = (record) => {
        editForm.id = record.id;
        editForm.name = record.name;
        editForm.module = record.module || '';
        editForm.action = record.action || '';
        editForm.display_name = record.display_name || '';
        editForm.clearErrors();
        editModalVisible.value = true;
    };

    const submitEdit = () => {
        editForm.put(route('permissions.update', editForm.id), {
            onSuccess: () => {
                editModalVisible.value = false;
                message.success('Permission Updated');
            }
        });
    };

    // Delete
    const deletePermission = (id) => {
        router.delete(route('permissions.destroy', id), {
            onSuccess: () => message.success('Permission Deleted')
        });
    };
</script>

<style scoped>
.module-title {
    font-size: 1.1rem;
    color: #1890ff;
}

.border-dashed {
    border-style: dashed !important;
}

.hover-shadow-md:hover {
    box-shadow: 0 4px 12px rgba(0,0,0,0.1) !important;
    border-color: #1890ff !important;
}

.transition-all {
    transition: all 0.3s ease;
}

.bg-light-hover:hover {
    background-color: #f0f7ff !important;
}

.permission-item {
    transition: background-color 0.2s;
}
</style>





