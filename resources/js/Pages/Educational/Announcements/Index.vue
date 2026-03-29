<template>
    <AuthenticatedLayout header-title="ការគ្រប់គ្រងសេចក្ដីជូនដំណឹង">


                <a-page-header
        title=" សេចក្ដីជូនដំណឹង"
        sub-title="ការគ្រប់គ្រងសេចក្ដីជូនដំណឹង"
        style="padding: 0 0 24px 0;"
      >
        <template #extra>
          <a-space>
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

                <a-table-column title="រូបភាព" key="image" :width="100">
                    <template #default="{ record }">
                        <a-image :width="60" :height="45" class="rounded shadow-sm object-cover"
                            :src="record.image ? `/storage/${record.image}` : '/images/placeholder.png'" />
                    </template>
                </a-table-column>


                <a-table-column title="ចំណងជើង" dataIndex="title" key="title" :sorter="true"
                :width="300"
                    :sortOrder="filters?.sort_field === 'title' ? filters.sort_order : null">
                    <template #default="{ record }">
                        <div class="font-medium text-blue-600">{{ record.title }}</div>
                        <div class="text-xs text-gray-400 line-clamp-1">{{ record.content }}</div>
                    </template>
                </a-table-column>


                <a-table-column title="ប្រភេទ" dataIndex="type" key="type">
                    <template #default="{ record }">
                        <a-tag :color="record.type === 'global' ? 'blue' : 'orange'" class="rounded-full px-3">
                            {{ record.type.toUpperCase() }}
                        </a-tag>
                    </template>
                </a-table-column>

                <a-table-column title="ថ្ងៃចេញផ្សាយ" dataIndex="publish_date" key="publish_date">
                    <template #default="{ record }">
                        <span class="text-gray-600">
                        
                        {{ record.publish_date ? dayjs(record.publish_date).format('DD/MM/YYYY') : '-' }}
                    </span>
                    </template>
                </a-table-column>

                <a-table-column title="សកម្មភាព" key="actions" align="right">
                    <template #default="{ record }">
                        <a-space>
                            <BtnEdit @click="editAnnouncement(record)" />
                            <BtnDelete @click="destroy(record.id)" />
                        </a-space>
                    </template>
                </a-table-column>
            </a-table>

        <a-modal :title="form.id ? 'កែប្រែសេចក្ដីជូនដំណឹង' : 'បន្ថែមសេចក្ដីជូនដំណឹង'" :visible="isModalVisible"
            @ok="submitForm" @cancel="closeModal" :confirmLoading="form.processing" okText="រក្សាទុក"
            cancelText="បោះបង់" :width="650">
            <a-form layout="vertical" class="mt-4">

                <a-row>
             

                    <a-col :lg="24">
                <a-form-item label="ចំណងជើង" required :validate-status="form.errors.title ? 'error' : ''"
                    :help="form.errors.title">
                    <a-input v-model:value="form.title" placeholder="បញ្ចូលចំណងជើង..." size="large" />
                </a-form-item>
                </a-col>
                                       <a-col :lg="24">


                <a-form-item label="ខ្លឹមសារអត្ថបទ" required :validate-status="form.errors.content ? 'error' : ''"
                    :help="form.errors.content">
                    <a-textarea v-model:value="form.content" :rows="6" placeholder="សរសេរខ្លឹមសារនៅទីនេះ..." />
                </a-form-item>
                                    </a-col>

                                    <a-col :lg="12">


                    <a-form-item label="ប្រភេទព័ត៌មាន">
                        <a-select v-model:value="form.type" size="large">
                            <a-select-option value="global">Global (ទូទៅ)</a-select-option>
                            <a-select-option value="group">Group (តាមក្រុម)</a-select-option>
                        </a-select>
                    </a-form-item>
                    </a-col>
                                        <a-col :lg="12">


                    <a-form-item label="ថ្ងៃចេញផ្សាយ">
                        <a-date-picker v-model:value="form.publish_date" style="width:100%" size="large"
                            value-format="YYYY-MM-DD" />
                    </a-form-item>
                                        </a-col>

                 

                                           <a-col :lg="12">

                <a-form-item label="រូបភាពតំណាង">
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
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import ImageUploader from '@/Pages/ImageUploader.vue'
    import dayjs from 'dayjs'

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
                    message.success('កែប្រែបានជោគជ័យ');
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
            title: 'តើអ្នកច្បាស់ទេថានឹងលុបទិន្នន័យនេះ?',
            content: 'រាល់ទិន្នន័យដែលលុបហើយមិនអាចយកមកវិញបានទេ។',
            okText: 'យល់ព្រមលុប',
            okType: 'danger',
            cancelText: 'បោះបង់',
            onOk() {
                router.delete(route('announcements.destroy', id), {
                    onSuccess: () => message.success('លុបទិន្នន័យបានសម្រេច'),
                })
            },
        })
    }
</script>
