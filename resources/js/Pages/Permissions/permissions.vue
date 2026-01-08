<template>
    <AuthenticatedLayout :header-title="t('nav.permissions') || 'Permissions'">

        <div class="page-wrapper" :style="{ backgroundColor: token.colorBgLayout }">
            <div class="content-container">

                <!-- 💠 Control Bar: Search & Quick Add -->
                <div class="control-bar mb-4">
                    <a-card :bordered="false" class="shadow-sm" :body-style="{ padding: '16px' }">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

                            <!-- Search -->
                            <div class="flex-grow-1" style="max-width: 300px;">
                                <a-input v-model:value="searchText" :placeholder="t('search') || 'Search...'"
                                    allow-clear>
                                    <template #prefix>
                                        <SearchOutlined class="text-muted" />
                                    </template>
                                </a-input>
                            </div>

                            <!-- Quick Add (Protected) -->
                            <Can :can="['create_permissions']">
                                <a-form layout="inline" @submit.prevent="submitForm" class="d-flex gap-2">
                                    <a-input v-model:value="name"
                                        :placeholder="t('form.permission_name') || 'e.g. create_users'"
                                        style="width: 250px" />
                                    <a-button type="primary" html-type="submit" :loading="creating" :disabled="!name">
                                        <PlusOutlined /> {{ t('actions.add') }}
                                    </a-button>
                                </a-form>
                            </Can>
                        </div>
                    </a-card>
                </div>

                <!-- 📋 Permissions Table -->
                <a-card :bordered="false" class="shadow-sm" :body-style="{ padding: '0' }">
                    <a-table :dataSource="filteredPermissions" rowKey="id" :loading="loading"
                        :pagination="{ pageSize: 10, showSizeChanger: true }" size="middle">
                        <!-- ID -->
                        <a-table-column :title="t('id')" dataIndex="id" key="id" width="80" align="center" />

                        <!-- Name -->
                        <a-table-column :title="t('name')" key="name">
                            <template #default="{ record }">
                                <div class="d-flex align-items-center justify-content-between"
                                    style="max-width: 300px;">
                                    <a-tag color="blue" class="m-0 font-monospace">{{ record.name }}</a-tag>
                                    <a-typography-text copyable :content="record.name" class="text-muted"
                                        style="font-size: 12px;" />
                                </div>
                            </template>
                        </a-table-column>

                        <!-- Actions -->
                        <a-table-column v-if="hasPermission(['edit_permissions', 'delete_permissions'])"
                            :title="t('tables.actions')" key="action" align="right" width="120">
                            <template #default="{ record }">
                                <a-space>
                                    <Can :can="['edit_permissions']">
                                        <a-tooltip :title="t('actions.edit')">
                                            <BtnEdit @click="editPermission(record)" />
                                        </a-tooltip>
                                    </Can>

                                    <Can :can="['delete_permissions']">
                                        <a-popconfirm :title="t('confirm_delete') || 'Are you sure?'" ok-text="Yes"
                                            cancel-text="No" @confirm="deletePermission(record.id)">
                                            <BtnDelete />
                                        </a-popconfirm>
                                    </Can>
                                </a-space>
                            </template>
                        </a-table-column>
                    </a-table>
                </a-card>

            </div>
        </div>

        <!-- ✏️ Modal: Edit Permission -->
        <a-modal v-model:open="modalVisible" :title="t('actions.edit') + ' ' + t('nav.permissions')"
            @ok="updatePermission" :confirmLoading="updating">
            <a-form layout="vertical" class="mt-3">
                <a-form-item :label="t('name')" required>
                    <a-input v-model:value="editForm.name" size="large">
                        <template #prefix>
                            <SafetyCertificateOutlined class="text-muted" />
                        </template>
                    </a-input>
                </a-form-item>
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
    import { SearchOutlined, PlusOutlined, SafetyCertificateOutlined } from '@ant-design/icons-vue';
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import Can from '@/Pages/Permissions/CanPermission.vue';
    import { usePermission } from '@/Pages/Permissions/usePermission';

    // Hooks
    const { t } = useI18n();
    const { hasPermission } = usePermission();
    const { useToken } = theme;
    const { token } = useToken();

    // State
    const permissions = ref([]);
    const loading = ref(false);
    const creating = ref(false);
    const updating = ref(false);
    const searchText = ref('');

    // Forms
    const name = ref('');
    const modalVisible = ref(false);
    const editForm = ref({ id: null, name: '' });

    // Computed: Filter
    const filteredPermissions = computed(() => {
        if (!searchText.value) return permissions.value;
        const lower = searchText.value.toLowerCase();
        return permissions.value.filter(p => p.name.toLowerCase().includes(lower));
    });

    // --- Actions ---

    const fetchPermissions = async () => {
        loading.value = true;
        try {
            const res = await axios.get('/api/permissions');
            permissions.value = res.data;
        } catch (err) {
            message.error('Failed to load permissions');
        } finally {
            loading.value = false;
        }
    };

    const submitForm = async () => {
        if (!name.value.trim()) return;
        creating.value = true;
        try {
            const res = await axios.post('/api/permissions', { name: name.value });
            permissions.value.push(res.data.permission);
            name.value = '';
            message.success('Permission created successfully');
        } catch (err) {
            message.error(err.response?.data?.message || 'Failed to create permission');
        } finally {
            creating.value = false;
        }
    };

    const editPermission = (record) => {
        editForm.value = { id: record.id, name: record.name };
        modalVisible.value = true;
    };

    const updatePermission = async () => {
        if (!editForm.value.name) return;
        updating.value = true;
        try {
            const res = await axios.put(`/api/permissions/${editForm.value.id}`, {
                name: editForm.value.name
            });
            const index = permissions.value.findIndex(p => p.id === editForm.value.id);
            if (index !== -1) permissions.value[index] = res.data.permission;
            modalVisible.value = false;
            message.success('Permission updated');
        } catch (err) {
            message.error('Failed to update permission');
        } finally {
            updating.value = false;
        }
    };

    const deletePermission = async (id) => {
        try {
            await axios.delete(`/api/permissions/${id}`);
            permissions.value = permissions.value.filter(p => p.id !== id);
            message.success('Permission deleted');
        } catch (err) {
            message.error('Failed to delete permission');
        }
    };

    onMounted(fetchPermissions);
</script>

<style scoped>
    .page-wrapper {
        min-height: 100vh;
        padding: 24px 0;
    }

    .content-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 16px;
    }
</style>