<template>
    <AuthenticatedLayout header-title="Payment Methods">
       <div class=" mb-3">
                <btn-create @click="openCreate" />
            </div>

            <a-table :data-source="methods" :columns="columns" row-key="id" bordered>
           <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'icon'">
                   <a-image v-if="record.icon" :src="record.icon" :preview="false" :lazy="false" width="40"
                        height="40" />
                </template>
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

          

                <a-form-item label="Icon (URL or File)" :help="form.errors.icon">
                    <div class="flex flex-col gap-4">
                        <ImageUploader v-model="form.icon_file" :preview="iconPreview" style="width:120px"
                            @optimized="(file) => (form.icon_file = file)" />


                        <div class="text-gray-400">OR</div>

                        <a-input v-model:value="form.icon_url" placeholder="https://example.com/icon.png" />
                    </div>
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


    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import ImageUploader from '@/Pages/ImageUploader.vue'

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
    const iconPreview = ref(null);
    // Inertia Form (Handling errors & processing state)
    const form = useForm({
        name: "",
        slug: "",
        icon_url: "",   // សម្រាប់ URL ស្រាប់
        icon_file: null, // សម្រាប់ File ថ្មី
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
        form.icon_url = item.icon; // ដាក់រូបចាស់ចូល URL field
        form.icon_file = null;
        iconPreview.value = item.icon; // បង្ហាញរូបចាស់ក្នុង uploader

        modalOpen.value = true;
    };
    const handleSubmit = () => {
        // បង្កើត Object ទិន្នន័យដើម្បីផ្ញើ
        const url = isEdit.value ? route('payment-methods.update', editId.value) : route('payment-methods.store');

        // ប្រសិនបើជា Edit យើងត្រូវប្រើ POST រួចបន្លំជា PUT ទើប Laravel ទទួល File បានស្រួល
        if (isEdit.value) {
            form.transform((data) => ({
                ...data,
                _method: 'PUT',
            })).post(url, {
                onSuccess: () => {
                    modalOpen.value = false;
                    message.success('Updated successfully');
                }
            });
        } else {
            form.post(url, {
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