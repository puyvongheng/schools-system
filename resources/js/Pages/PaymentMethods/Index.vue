

<template>
    <AuthenticatedLayout >

        <PageHeader
            :title="t('payment_methods')"
            :sub-title="t('manage_payment_methods')"
        >
            <template #extra>
                <a-space>
                    <BtnCreate @click="openCreate" />
                    <A_log :activities="activities" />
                </a-space>
            </template>
        </PageHeader>

        <!-- TABLE ... existing table content ... -->
        <a-table :data-source="methods" row-key="id" bordered size="small">
            <a-table-column :title="t('icon')" align="center" >
                <template #default="{ record }">
                    <a-image v-if="record.icon" :src="record.icon" :width="46" :height="46"
                        style="border-radius: 30%; object-fit: cover; aspect-ratio: 1/1;" />
                    <a-avatar v-else :size="46" shape="square">
                        {{ record.name?.charAt(0) }}
                    </a-avatar>
                </template>
            </a-table-column>

            <a-table-column :title="t('name')" data-index="name" />
            <a-table-column :title="t('slug')" data-index="slug" />

            <a-table-column :title="t('status')" align="center">
                <template #default="{ record }">
                    <a-switch :checked="record.status" :loading="form.processing"
                       :disabled="form.processing"
                        @change="(checked) => toggleStatus(record, checked)" />
                </template>
            </a-table-column>

            <a-table-column :title="t('actions')" align="center">
                <template #default="{ record }">
                    <a-space>
                        <BtnEdit @click="openEdit(record)" />

                        <a-popconfirm :title="t('msg_delete_payment_method_confirm')"
                            @confirm="deleteItem(record.id)">
                            <BtnDelete />
                        </a-popconfirm>
                    </a-space>
                </template>
            </a-table-column>
        </a-table>

        <!-- MODAL ... existing modal content ... -->
        <a-modal :title="isEdit ? t('edit_payment_method') : t('create_payment_method')" v-model:open="modalOpen"
            @ok="handleSubmit" :confirmLoading="form.processing">
            <a-form layout="vertical">
                <a-row>
                    <a-col :span="24">
                        <a-form-item :label="t('name')" required :help="form.errors.name"
                            :validate-status="form.errors.name ? 'error' : ''">
                            <a-input v-model:value="form.name" @input="generateSlug" placeholder="e.g. ABA Pay" />
                        </a-form-item>
                    </a-col>

                    <a-col :span="24">
                        <a-form-item :label="t('description')">
                            <a-textarea rows="3" v-model:value="form.description" />
                        </a-form-item>
                    </a-col>
                
                    <a-col :span="24">
                        <a-form-item :label="t('icon_url_file')" :help="form.errors.icon">
                            <a-row>
                                <a-col :span="12">
                                    <ImageUploader v-model="form.icon_file" :preview="iconPreview" style="width:120px"
                                        @optimized="(file) => (form.icon_file = file)" />
                                </a-col>
                                <a-col :span="12">
                                    <div class="text-gray-400">{{ t('or') }}</div>
                                    <a-input v-model:value="form.icon_url" placeholder="https://example.com/icon.png" />
                                </a-col>
                            </a-row>
                        </a-form-item>
                    </a-col>
                
                    <a-col :span="12">
                        <a-form-item :label="t('slug')" required :help="form.errors.slug"
                            :validate-status="form.errors.slug ? 'error' : ''">
                            <a-input v-model:value="form.slug" :disabled="isEdit" placeholder="e.g. aba-pay" />
                        </a-form-item>
                    </a-col>

                    <a-col :span="12">
                        <a-form-item :label="t('status')">
                            <a-switch v-model:checked="form.status" :checked-children="t('use')"
                                class="square-switch" :un-checked-children="t('expired')" />
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>
<script setup>
    import { ref } from 'vue'
    import { useForm, router } from '@inertiajs/vue3'
    import { useI18n } from 'vue-i18n'
    import A_log from '@/Pages/components/drawerActivity_log.vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import PageHeader from '@/Pages/components/PageHeader.vue'
    import ImageUploader from '@/Pages/ImageUploader.vue'
    const props = defineProps({
        methods: Array,
        activities: Array
    })

    const { t } = useI18n()
    const modalOpen = ref(false)
    const isEdit = ref(false)
    const editId = ref(null)
    const iconPreview = ref(null)

    const form = useForm({
        name: '',
        slug: '',
        icon_url: '',
        icon_file: null,
        status: true,
        description: '',
    })

    const generateSlug = () => {
        if (!isEdit.value) {
            form.slug = form.name
                .toLowerCase()
                .replace(/ /g, '-')
                .replace(/[^\w-]+/g, '')
        }
    }

    const toggleStatus = (record, checked) => {
        router.patch(
            route('payment-methods.update-status', record.id),
            { status: checked },
            {
                preserveScroll: true,
      
            }
        )
    }


    const openCreate = () => {
        isEdit.value = false
        editId.value = null
        form.reset()
        form.clearErrors()
        modalOpen.value = true
    }

    const openEdit = (item) => {
        isEdit.value = true
        editId.value = item.id
        form.clearErrors()

        form.name = item.name
        form.slug = item.slug
        form.icon_url = item.icon
        form.icon_file = null
        iconPreview.value = item.icon

        modalOpen.value = true
    }

    const handleSubmit = () => {
        const url = isEdit.value
            ? route('payment-methods.update', editId.value)
            : route('payment-methods.store')

        if (isEdit.value) {
            form.transform(data => ({
                ...data,
                _method: 'PUT',
            })).post(url, {
                onSuccess: () => {
                    modalOpen.value = false
                },
            })
        } else {
            form.post(url, {
                onSuccess: () => {
                    modalOpen.value = false

                    form.reset()
                },
            })
        }
    }

    const deleteItem = (id) => {
        router.delete(route('payment-methods.destroy', id), {
          
        }
    )
    }


</script>






