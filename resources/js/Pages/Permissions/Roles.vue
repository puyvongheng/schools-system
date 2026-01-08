<template>
    <AuthenticatedLayout :header-title="t('nav.roles') || 'Role Management'">

        <div class="page-wrapper" :style="{ backgroundColor: token.colorBgLayout }">
            <div class="content-container">

                <!-- 💠 Header & Actions -->
                <div class="control-bar mb-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="page-title m-0">
                            <SafetyCertificateOutlined /> {{ t('nav.roles') }}
                        </h2>
                        <span class="text-muted small">Manage access levels and permissions</span>
                    </div>
                    <BtnCreate @click="showModal" />
                </div>

                <!-- 📋 Roles Table -->
                <a-card :bordered="false" class="shadow-sm" :body-style="{ padding: '0' }">
                    <a-table :dataSource="roles" rowKey="id" :loading="loading" :pagination="{ pageSize: 10 }"
                        size="middle">
                        <!-- ID -->
                        <a-table-column title="#" dataIndex="id" key="id" width="60" align="center" />

                        <!-- Name -->
                        <a-table-column :title="t('name')" dataIndex="name" key="name" width="150">
                            <template #default="{ text }">
                                <span class="fw-bold text-primary">{{ text }}</span>
                            </template>
                        </a-table-column>

                        <!-- Permissions (Grouped View) -->
                        <a-table-column :title="t('nav.permissions')" key="permissions">
                            <template #default="{ record }">
                                <div class="permission-grid">
                                    <template v-if="record.permissions && record.permissions.length">
                                        <div v-for="(actions, resource) in groupRolePermissions(record.permissions)"
                                            :key="resource" class="perm-group"
                                            :style="{ backgroundColor: token.colorFillQuaternary }">
                                            <span class="perm-resource">{{ resource.toUpperCase() }}</span>
                                            <div class="perm-actions">
                                                <a-tag v-for="action in actions" :key="resource + action"
                                                    :color="getActionColor(action)" class="m-0">
                                                    {{ t('action.' + action.toLowerCase()) || action }}
                                                </a-tag>
                                            </div>
                                        </div>
                                    </template>
                                    <span v-else class="text-muted italic">No permissions assigned</span>
                                </div>
                            </template>
                        </a-table-column>

                        <!-- Actions -->
                        <a-table-column :title="t('tables.actions')" key="action" width="120" align="right">
                            <template #default="{ record }">
                                <a-space>
                                    <a-tooltip title="Edit">
                                        <a-button type="text" size="small" class="text-primary"
                                            @click="editRole(record)">
                                            <EditOutlined />
                                        </a-button>
                                    </a-tooltip>

                                    <a-popconfirm :title="t('confirm_delete') || 'Delete this role?'"
                                        @confirm="deleteRole(record.id)" ok-text="Yes" cancel-text="No">
                                        <a-button type="text" size="small" danger>
                                            <DeleteOutlined />
                                        </a-button>
                                    </a-popconfirm>
                                </a-space>
                            </template>
                        </a-table-column>

                    </a-table>
                </a-card>

            </div>
        </div>

        <!-- 🛡️ Modal: Add/Edit Role -->
        <a-modal v-model:open="modalVisible" :title="editMode ? t('actions.edit_role') : t('actions.create_role')"
            @ok="submitForm" :confirmLoading="submitting" width="800px" centered>
            <a-form layout="vertical" class="mt-3">
                <a-form-item :label="t('form.role_name')" required>
                    <a-input v-model:value="form.name" placeholder="E.g. Manager, Editor..." size="large">
                        <template #prefix><idcard-outlined class="text-muted" /></template>
                    </a-input>
                </a-form-item>

                <a-divider orientation="left" class="small-divider">{{ t('nav.permissions') }}</a-divider>

                <!-- Permission Selection Grid -->
                <!-- <div class="permission-selector">
                    <a-row :gutter="[16, 16]">
                        <a-col v-for="(actions, resource) in groupedPermissions" :key="resource" :xs="24" :sm="12"
                            :md="8">

                            <a-card size="small" class="perm-select-card" :hoverable="true">
                                <template #title>
                                    <span class="fw-bold">{{ resource.toUpperCase() }}</span>
                                </template>
                                <a-checkbox-group v-model:value="form.permissions" class="d-flex flex-column gap-2">
                                    <a-checkbox v-for="action in actions" :key="`${action}_${resource}`"
                                        :value="`${action}_${resource}`">
                                        {{ t('action.' + action.toLowerCase()) || action }}
                                    </a-checkbox>
                                </a-checkbox-group>
                            </a-card>
                            
                        </a-col>
                    </a-row>
                </div> -->



                <div class="permission-selector">
                    <a-row :gutter="[16, 16]">
                        <a-col v-for="(actions, resource) in groupedPermissions" :key="resource" :xs="24" :sm="12"
                            :md="8">
                            <a-card size="small" class="perm-select-card" :hoverable="true">
                                <template #title>
                                    <span class="fw-bold">{{ resource.toUpperCase() }}</span>
                                </template>

                                <div class="d-flex flex-column gap-2">
                                    <a-checkbox v-for="action in actions" :key="`${action}_${resource}`"
                                        :checked="form.permissions.includes(`${action}_${resource}`)"
                                        @change="(e) => handlePermissionChange(e.target.checked, `${action}_${resource}`)">
                                        {{ t('action.' + action.toLowerCase()) || action }}
                                    </a-checkbox>
                                </div>
                            </a-card>
                        </a-col>
                    </a-row>
                </div>


            </a-form>
        </a-modal>


        

    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, onMounted, computed } from 'vue';
    import axios from 'axios';
    import { useI18n } from 'vue-i18n';
    import { theme, message } from 'ant-design-vue';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

    // Icons & Components
    import {
        SafetyCertificateOutlined, EditOutlined, DeleteOutlined, IdcardOutlined
    } from '@ant-design/icons-vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';

    const { t } = useI18n();
    const { useToken } = theme;
    const { token } = useToken();

    // State
    const roles = ref([]);
    const permissions = ref([]);
    const loading = ref(false);
    const submitting = ref(false);
    const modalVisible = ref(false);
    const editMode = ref(false);
    const editRoleId = ref(null);

    const form = ref({
        name: '',
        permissions: [],
        active: true
    });

    // --- Fetch Data ---
    const fetchData = async () => {
        loading.value = true;
        try {
            const [permRes, rolesRes] = await Promise.all([
                axios.get('/api/permissions'),
                axios.get('/api/roles')
            ]);

            permissions.value = permRes.data;
            roles.value = rolesRes.data.map(r => ({ ...r, active: r.active ?? true }));
        } catch (e) {
            message.error('Failed to load data');
        } finally {
            loading.value = false;
        }
    };

    // --- Helpers ---

    // Group raw permissions for the Modal (Resource -> [Actions])
    const groupedPermissions = computed(() => {
        const groups = {};
        permissions.value.forEach(p => {
            // Assuming format: "create_user" -> action="create", resource="user"
            const parts = p.name.split('_');
            const resource = parts.length > 1 ? parts[1] : 'global';
            const action = parts[0];

            if (!groups[resource]) groups[resource] = [];
            groups[resource].push(action);
        });
        return groups;
    });

    // Group assigned permissions for the Table display
    const groupRolePermissions = (perms) => {
        const groups = {};
        perms.forEach(p => {
            const parts = p.name.split('_');
            const resource = parts.length > 1 ? parts[1] : 'global';
            const action = parts[0];

            if (!groups[resource]) groups[resource] = [];
            groups[resource].push(action);
        });
        return groups;
    };


    // Color coding for common actions
    const getActionColor = (action) => {
        const map = {
            'create': 'green',
            'read': 'blue',
            'view': 'blue',
            'update': 'orange',
            'edit': 'orange',
            'delete': 'red',
            'destroy': 'red'
        };
        return map[action.toLowerCase()] || 'default';
    };

    // --- Actions ---

    const showModal = () => {
        modalVisible.value = true;
        editMode.value = false;
        form.value = { name: '', permissions: [], active: true };
    };

    const editRole = (role) => {
        form.value = {
            name: role.name,
            permissions: role.permissions.map(p => p.name),
            active: role.active
        };
        editRoleId.value = role.id;
        editMode.value = true;
        modalVisible.value = true;
    };

    const submitForm = async () => {
        if (!form.value.name) {
            return message.warning('Role name is required');
        }

        submitting.value = true;
        try {
            if (editMode.value) {
                const res = await axios.put(`/api/roles/${editRoleId.value}`, form.value);
                // Optimistic update
                const index = roles.value.findIndex(r => r.id === editRoleId.value);
                roles.value[index] = { ...res.data.role, permissions: res.data.role.permissions };
                message.success('Role updated successfully');
            } else {
                const res = await axios.post('/api/roles', form.value);
                roles.value.push(res.data.role);
                message.success('Role created successfully');
            }
            modalVisible.value = false;
            fetchData(); // Refresh to ensure data consistency
        } catch (err) {
            console.error(err);
            message.error('Failed to save role');
        } finally {
            submitting.value = false;
        }
    };

    const deleteRole = async (id) => {
        try {
            await axios.delete(`/api/roles/${id}`);
            roles.value = roles.value.filter(r => r.id !== id);
            message.success('Role deleted');
        } catch (e) {
            message.error('Failed to delete role');
        }
    };


    const handlePermissionChange = (checked, permissionName) => {
        if (checked) {
            // បើ Check គឺថែមចូល Array
            if (!form.value.permissions.includes(permissionName)) {
                form.value.permissions.push(permissionName);
            }
        } else {
            // បើដក Check គឺលុបចេញពី Array
            form.value.permissions = form.value.permissions.filter(p => p !== permissionName);
        }
    };

    onMounted(fetchData);
</script>

<style scoped>
    .page-wrapper {
        min-height: 100vh;
        padding: 24px 0;
    }

    .content-container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 0 16px;
    }

    .page-title {
        font-size: 20px;
        font-weight: 700;
        color: inherit;
    }

    /* Permission Grid in Table */
    .permission-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .perm-group {
        display: flex;
        align-items: center;
        border-radius: 6px;
        padding: 2px 8px 2px 2px;
        border: 1px solid rgba(0, 0, 0, 0.05);
    }

    .perm-resource {
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        padding: 2px 6px;
        margin-right: 6px;
        color: #666;
        letter-spacing: 0.5px;
    }

    .perm-actions {
        display: flex;
        gap: 4px;
    }

    /* Permission Card in Modal */
    .permission-selector {
        max-height: 400px;
        overflow-y: auto;
        padding: 4px;
    }

    .perm-select-card {
        height: 100%;
        border: 1px solid #f0f0f0;
        transition: all 0.2s;
    }

    .perm-select-card:hover {
        border-color: #1890ff;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    }

    .small-divider {
        font-size: 12px;
        color: #999;
    }
</style>