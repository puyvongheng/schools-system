<template>
    <AuthenticatedLayout :header-title="t('announcement_management')">


                <a-page-header
        class="responsive-header"
        :title="t('announcements')"
        :sub-title="t('announcement_management')"
        style="padding: 0 0 24px 0;"
      >
        <template #extra>
          <a-space wrap>
            <BtnCreate @click="openModal" />

          </a-space>
        </template>
        </a-page-header>


            <a-table :dataSource="announcements.data" rowKey="id" :pagination="false" @change="handleTableChange"   :scroll="{ x: 'max-content' }">

                <a-table-column title="#" key="index" :width="70" align="center">
                    <template #default="{ index }">
                        <span class="text-gray-500">{{ index + 1 }}</span>
                    </template>
                </a-table-column>

                <a-table-column :title="t('image')" key="image" :width="100">
                    <template #default="{ record }">
                        <a-image :width="60" :height="45" class="rounded shadow-sm object-cover"
                            :src="record.image ? `/storage/${record.image}` : '/img/Load_failed.png'" />
                            
                    </template>
                </a-table-column>


                <a-table-column :title="t('title')" dataIndex="title" key="title" :sorter="true"
                :width="300"
                    :sortOrder="filters?.sort_field === 'title' ? filters.sort_order : null">
                    <template #default="{ record }">
                        <div class="font-medium text-blue-600">{{ record.title }}</div>
                        <div class="text-xs text-gray-400 line-clamp-1">{{ record.content }}</div>
                    </template>
                </a-table-column>


                <a-table-column :title="t('type')" dataIndex="type" key="type">
                    <template #default="{ record }">
                        <a-tag :color="record.type === 'global' ? 'blue' : 'orange'" class="rounded-full px-3">
                            {{ record.type.toUpperCase() }}
                        </a-tag>
                    </template>
                </a-table-column>

                <a-table-column :title="t('publish_date')" dataIndex="publish_date" key="publish_date">
                    <template #default="{ record }">
                        <span class="text-gray-600">
                        
                        {{ record.publish_date ? dayjs(record.publish_date).format('DD/MM/YYYY') : '-' }}
                    </span>
                    </template>
                </a-table-column>

                <a-table-column :title="t('actions')" key="actions" align="right">
                    <template #default="{ record }">
                        <a-space>
                            <BtnEdit @click="editAnnouncement(record)" />
                            <BtnDelete @click="destroy(record.id)" />
                        </a-space>
                    </template>
                </a-table-column>
            </a-table>

        <a-modal :title="form.id ? t('edit_announcement') : t('add_announcement')" :visible="isModalVisible"
            @ok="submitForm" @cancel="closeModal" :confirmLoading="form.processing" :okText="t('save')"
            :cancelText="t('cancel')" :width="650">
            <a-form layout="vertical" class="mt-4">

                <a-row>
             

                    <a-col :lg="24">
                <a-form-item :label="t('title')" required :validate-status="form.errors.title ? 'error' : ''"
                    :help="form.errors.title">
                    <a-input v-model:value="form.title" :placeholder="t('ph_enter_title')" size="large" />
                </a-form-item>
                </a-col>
                                       <a-col :lg="24">


                <a-form-item :label="t('content')" required :validate-status="form.errors.content ? 'error' : ''"
                    :help="form.errors.content">
                    <a-textarea v-model:value="form.content" :rows="6" :placeholder="t('ph_body_content')" />
                </a-form-item>
                                    </a-col>

                                    <a-col :lg="12">


                    <a-form-item :label="t('info_type')">
                        <a-select v-model:value="form.type" size="large">
                            <a-select-option value="global">{{ t('global_general') }}</a-select-option>
                            <a-select-option value="group">{{ t('group_by_team') }}</a-select-option>
                        </a-select>
                    </a-form-item>
                    </a-col>
                                        <a-col :lg="12">


                    <a-form-item :label="t('publish_date')">
                        <a-date-picker v-model:value="form.publish_date" style="width:100%" size="large"
                            value-format="YYYY-MM-DD" />
                    </a-form-item>
                                        </a-col>

                 

                                           <a-col :lg="12">

                <a-form-item :label="t('featured_image')">
                    <div class="flex flex-col items-center justify-center">
                        <ImageUploader v-model="form.image" :preview="imagePreview" 
                            @optimized="(file) => (form.image = file)" />
                        <div v-if="form.errors.image" class="text-red-500 text-xs mt-2">{{ form.errors.image }}</div>
                    </div>
                </a-form-item>
                 </a-col>

                </a-row>
            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>
    import { ref } from 'vue'
    import { router, useForm } from '@inertiajs/vue3'
    import { message, Modal } from 'ant-design-vue'
    import { useI18n } from 'vue-i18n'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import PageHeader from '@/Pages/components/PageHeader.vue'
    import ImageUploader from '@/Pages/ImageUploader.vue'
    import dayjs from 'dayjs'

    const { t } = useI18n()

    // Custom Components
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'

    const props = defineProps({
        announcements: Object,
        filters: Object,
    })

    const isModalVisible = ref(false)
    const imagePreview = ref(null)

    // ប្រើ useForm ងាយស្រួលគ្រប់គ្រង state និងការផ្ញើ file
    const form = useForm({
        id: null,
        title: '',
        content: '',
        type: 'global',
        publish_date: null,
        image: null,
    })

    const openModal = () => {
        form.reset()
        form.clearErrors()
        imagePreview.value = null
        isModalVisible.value = true
    }

    const editAnnouncement = (record) => {
        form.clearErrors()
        form.id = record.id
        form.title = record.title
        form.content = record.content
        form.type = record.type
        form.publish_date = record.publish_date
        form.image = null // reset file input ដើម្បីកុំឲ្យជាន់រូបចាស់

        imagePreview.value = record.image ? `/storage/${record.image}` : null
        isModalVisible.value = true
    }

    const closeModal = () => {
        isModalVisible.value = false
    }

    const handleTableChange = (pagination, filters, sorter) => {
        router.get(route('announcements.index'), {
            sort_field: sorter.field,
            sort_order: sorter.order,
        }, {
            preserveState: true,
            preserveScroll: true
        })
    }

    const submitForm = () => {
        if (form.id) {
            // ប្រើ router.post ផ្ទាល់ដើម្បីផ្ញើ FormData
            router.post(route('announcements.update', form.id), {
                ...form,            // រាល់ទិន្នន័យក្នុង form
                _method: 'PUT',      // បន្លំថាជា PUT method
                image: form.image,   // ត្រូវប្រាកដថា image ជា File object
            }, {
                forceFormData: true,
                onSuccess: () => {
                    message.success(t('msg_updated_successfully'));
                    closeModal();
                },
                onError: (err) => Object.assign(form.errors, err),
            });
        } else {
            // បង្កើតថ្មីប្រើ POST ធម្មតា
            form.post(route('announcements.store'));
        }
    }

    const destroy = (id) => {
        Modal.confirm({
            title: t('msg_confirm_delete'),
            content: t('msg_delete_warning'),
            okText: t('ok_delete'),
            okType: 'danger',
            cancelText: t('cancel'),
            onOk() {
                router.delete(route('announcements.destroy', id), {
                    onSuccess: () => message.success(t('msg_deleted')),
                })
            },
        })
    }
</script>

<style scoped>
@media (max-width: 576px) {
  .responsive-header :deep(.ant-page-header-heading) {
    flex-direction: column;
    align-items: flex-start;
  }
  .responsive-header :deep(.ant-page-header-heading-extra) {
    margin-top: 16px;
    width: 100%;
  }
  .responsive-header :deep(.ant-page-header-heading-extra .ant-space) {
    width: 100%;
  }
}
</style>






