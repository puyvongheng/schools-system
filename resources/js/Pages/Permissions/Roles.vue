<template>
    <AuthenticatedLayout :header-title="'Role Management'">

        <!-- <a-card :bordered="false" class="mb-4 shadow-sm">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="m-0 fw-bold text-dark">Role Management</h2>
                    <span class="text-muted small">Manage system access levels and functional permissions</span>
                </div>
                <BtnCreate @click="openModal()" />
            </div>
        </a-card> -->

                  <a-page-header
        title=" Role"
        sub-title="Manage system access levels and functional permissions"
        style="padding: 0 0 24px 0;"
      >
        <template #extra>
          <a-space>
            <BtnCreate @click="openModal" />

          </a-space>
        </template>
        </a-page-header>





        <a-card :bordered="false" :body-style="{ padding: '0' }" class="shadow-sm">
            <a-table :dataSource="roles" rowKey="id" :pagination="{ pageSize: 10 }" size="middle">
                <a-table-column title="#" dataIndex="id" width="70" align="center" />

                <a-table-column title="Role Name" dataIndex="name" width="250">
                    <template #default="{ text }">
                        <span class="fw-bold text-primary">{{ text }}</span>
                    </template>
                </a-table-column>

                <a-table-column title="Permissions" key="permissions">
                    <template #default="{ record }">
                        <div class="d-flex flex-wrap gap-1">
                            <template v-if="record.permissions && record.permissions.length">
                                <a-tag v-for="perm in record.permissions.slice(0, 6)" :key="perm" color="blue"
                                    class="rounded-pill">
                                    {{ perm }}
                                </a-tag>
                                <a-tag v-if="record.permissions.length > 6" class="rounded-pill">
                                    +{{ record.permissions.length - 6 }} more
                                </a-tag>
                            </template>
                            <span v-else class="text-muted small fst-italic">No permissions assigned</span>
                        </div>
                    </template>
                </a-table-column>

                <a-table-column title="Actions" key="action" align="center" >
                    <template #default="{ record }">
                        <a-space>
                            <BtnEdit @click="openModal(record)" />
                            <a-popconfirm title="Are you sure to delete this role?" @confirm="deleteRole(record.id)"
                                ok-text="Yes" cancel-text="No">
                                <BtnDelete />
                            </a-popconfirm>
                        </a-space>
                    </template>
                </a-table-column>
            </a-table>
        </a-card>

        <a-modal v-model:open="modalVisible" :title="form.id ? 'Update Role' : 'Create New Role'" @ok="submitForm"
            :confirmLoading="form.processing" width="900px" centered>

            <a-form layout="vertical" class="mt-2">

                <a-form-item label="Role Name" required>
                    <a-input v-model:value="form.name" disabled placeholder="E.g. Administrator, Editor" size="large">
                        <template #prefix>
                            <SafetyCertificateOutlined class="text-muted" />
                        </template>
                    </a-input>
                    <small class="text-danger" v-if="form.errors.name">{{ form.errors.name }}</small>
                </a-form-item>


                <div class="d-flex align-items-center mb-2">
                    <a-divider orientation="left" style="font-size: 14px; margin: 0;">Permissions Assignment</a-divider>
                </div>

                <div class="permission-selector p-2"
                   >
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

    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, computed } from 'vue';
    import { useForm, router } from '@inertiajs/vue3';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import { message } from 'ant-design-vue';
    import { SafetyCertificateOutlined } from '@ant-design/icons-vue';
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';

    const props = defineProps({
        roles: Array,
        allPermissions: Array
    });

    const modalVisible = ref(false);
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
                message.success(`Role ${form.id ? 'updated' : 'created'} successfully`);
            }
        });
    };

    const deleteRole = (id) => {
        router.delete(route('roles.destroy', id), {
            onSuccess: () => message.success('Role deleted successfully')
        });
    };
</script>

<style scoped>

    /* បន្ថែមស្ទីលបន្តិចបន្តួចឱ្យមើលទៅរលូន */
    .permission-selector::-webkit-scrollbar {
        width: 6px;
    }

 

    .text-capitalize {
        text-transform: capitalize;
    }
</style>