<template>
    <AuthenticatedLayout header-title="Payment Methods">
        <div>
            <div class="flex justify-between items-center mb-4">
                <a-typography-title :level="3" style="margin: 0">Payment Methods</a-typography-title>
                <btn-create @click="openCreate" />
            </div>

            <!-- TABLE -->
            <a-table :data-source="methods" :columns="columns" row-key="id" bordered>
                <template #bodyCell="{ column, record }">

                    <!-- ICON -->
                    <template v-if="column.key === 'icon'">
                        <a-avatar :src="record.icon" shape="square" size="large" style="background-color: #f0f2f5">
                            <template #icon v-if="!record.icon">
                                <span class="text-xs">No Icon</span>
                            </template>
                        </a-avatar>
                    </template>

                    <!-- STATUS -->
                    <template v-if="column.key === 'status'">
                        <a-tag :color="record.status === 'active' ? 'green' : 'red'">
                            {{ record.status.toUpperCase() }}
                        </a-tag>
                    </template>

                    <!-- ACTIONS -->
                    <template v-if="column.key === 'actions'">
                        <a-space>
                            <BtnEdit @click="openEdit(record)" />
                            <a-popconfirm title="Delete this payment method?" ok-text="Yes" cancel-text="No"
                                @confirm="deleteItem(record.id)">
                                <btn-delete />
                            </a-popconfirm>
                        </a-space>
                    </template>

                </template>
            </a-table>

            <!-- MODAL -->
            <a-modal :title="isEdit ? 'Edit Payment Method' : 'Create Payment Method'" v-model:open="modalOpen"
                @ok="handleSubmit" ok-text="Save" :confirmLoading="form.processing">
                <a-form layout="vertical">

                    <a-form-item label="Name" required :help="form.errors.name"
                        :validate-status="form.errors.name ? 'error' : ''">
                        <a-input v-model:value="form.name" @input="generateSlug" placeholder="e.g. ABA Pay" />
                    </a-form-item>

                    <a-form-item label="Slug" required :help="form.errors.slug"
                        :validate-status="form.errors.slug ? 'error' : ''">
                        <a-input v-model:value="form.slug" placeholder="e.g. aba-pay" />
                    </a-form-item>

                    <a-form-item label="Icon URL" :help="form.errors.icon">
                        <a-input v-model:value="form.icon" placeholder="https://example.com/icon.png" />
                    </a-form-item>

                    <!-- PREVIEW -->
                    <div v-if="form.icon" class="mb-4 text-center">
                        <a-image :src="form.icon" width="80"
                            style="object-fit: contain; border: 1px solid #ddd; padding: 5px; border-radius: 4px;" />
                    </div>

                    <a-form-item label="Status">
                        <a-select v-model:value="form.status">
                            <a-select-option value="active">Active</a-select-option>
                            <a-select-option value="inactive">Inactive</a-select-option>
                        </a-select>
                    </a-form-item>

                    <a-form-item label="Description">
                        <a-textarea rows="3" v-model:value="form.description" />
                    </a-form-item>

                </a-form>
            </a-modal>

        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    // Components
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';

    import { ref } from "vue";
    import { useForm, router } from "@inertiajs/vue3"; // Import useForm
    import { message } from 'ant-design-vue';

    const props = defineProps({
        methods: Array,
    });

    const columns = [
        { title: "Icon", key: "icon", width: 80, align: 'center' },
        { title: "Name", dataIndex: "name" },
        { title: "Slug", dataIndex: "slug" },
        { title: "Status", key: "status" },
        { title: "Actions", key: "actions", width: 150, align: 'right' },
    ];

    const modalOpen = ref(false);
    const isEdit = ref(false);
    const editId = ref(null);

    // Inertia Form (Handling errors & processing state)
    const form = useForm({
        name: "",
        slug: "",
        icon: "",
        status: "active",
        description: "",
    });

    // Helper: Auto-generate slug
    const generateSlug = () => {
        if (!isEdit.value) {
            form.slug = form.name.toLowerCase().replace(/ /g, '-').replace(/[^\w-]+/g, '');
        }
    };

    const openCreate = () => {
        isEdit.value = false;
        editId.value = null;
        form.reset();
        form.clearErrors();
        modalOpen.value = true;
    };

    const openEdit = (item) => {
        isEdit.value = true;
        editId.value = item.id;
        form.clearErrors();

        form.name = item.name;
        form.slug = item.slug;
        form.icon = item.icon;
        form.status = item.status;
        form.description = item.description;

        modalOpen.value = true;
    };

    const handleSubmit = () => {
        if (isEdit.value) {
            form.put(route('payment-methods.update', editId.value), {
                onSuccess: () => {
                    modalOpen.value = false;
                    message.success('Updated successfully');
                }
            });
        } else {
            form.post(route('payment-methods.store'), {
                onSuccess: () => {
                    modalOpen.value = false;
                    message.success('Created successfully');
                    form.reset();
                }
            });
        }
    };

    const deleteItem = (id) => {
        router.delete(route('payment-methods.destroy', id), {
            onSuccess: () => message.success('Deleted successfully')
        });
    };
</script>