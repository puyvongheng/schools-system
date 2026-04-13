<template>
    <AuthenticatedLayout :header-title="'🏫 ' + t('school_management')">
       <!-- Header Section -->
       <div class="mb-3">
            <div class="d-flex gap-2 align-items-center">
                <!-- 🔍 Search -->
                <a-input-search v-model:value="searchText" :placeholder="t('ph_search_school_brand')" allow-clear
                    style="width: 250px" />

                <!-- 🧩 Brand Filter -->
                <a-select v-model:value="brandFilter" :placeholder="t('ph_select_brand')" allow-clear
                    style="width: 200px">
                    <a-select-option v-for="brand in brandList" :key="brand.id" :value="brand.id">
                        {{ brand.name }}
                    </a-select-option>
                </a-select>

                <!-- 🏢 Main Branch Filter -->
                <a-select v-model:value="mainBranchFilter" :placeholder="t('ph_select_branch')" allow-clear style="width: 180px">
                    <a-select-option value="main">{{ t('main_branch') }}</a-select-option>
                    <a-select-option value="branch">{{ t('sub_branch') }}</a-select-option>
                </a-select>
               <BtnCreate @click="openModal()" />
            </div>
        </div>


        <!-- Schools Table -->
        <a-table :dataSource="schools" rowKey="id" class="mt-4">
            <a-table-column title="ID" dataIndex="id" key="id" />
            <a-table-column :title="t('name')" dataIndex="name" key="name" />
            <a-table-column :title="t('code')" dataIndex="code" key="code" />
            <a-table-column :title="t('main_branch_label')" dataIndex="is_main_branch" key="is_main_branch" />
            <a-table-column :title="t('address')" dataIndex="address" key="address" />
            <a-table-column :title="t('phone')" dataIndex="phone" key="phone" />
            <a-table-column :title="t('email')" dataIndex="email" key="email" />
            <a-table-column :title="t('brand')" key="brand">
                <template #default="{ record }">
                    {{ record.brand?.name }} - {{ record.brand?.is_verified ? t('verified') : t('unverified') }}
                </template>
            </a-table-column>
            <a-table-column :title="t('action')" key="actions">
                <template #default="{ record }">
                    <a-space>

                        <BtnEdit @click="editSchool(record)" />
                        <BtnDelete @click="deleteSchool(record.id)" />
                    </a-space>
                </template>
            </a-table-column>
        </a-table>

        <!-- Add/Edit School Modal -->
        <a-modal :title="form.id ? t('edit_school') : t('add_school')" :visible="isModalVisible" @ok="submitForm"
            @cancel="closeModal" :confirmLoading="loading" :okText="t('save')">
           <a-form layout="vertical">
               <InputField :label="t('school_name')" required v-model="form.name" :placeholder="t('ph_enter_school_name')" />
               <InputField :label="t('address')" required v-model="form.address" :placeholder="t('ph_enter_address')" />
               <InputField :label="t('phone')" required v-model="form.phone" :placeholder="t('phone')" />
               <InputField :label="t('email')" required v-model="form.email" :placeholder="t('email')" />
               <InputField :label="t('website')" required v-model="form.website" :placeholder="t('website')" />
               <InputField :label="t('description')" required v-model="form.description" :placeholder="t('description')" />
            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>


    import InputField from '@/Pages/components/form/InputField.vue'


    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
    import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';



    import { reactive, ref } from 'vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { useI18n } from 'vue-i18n'
    const { t } = useI18n()
    import { message, Modal } from 'ant-design-vue'
    import { router } from '@inertiajs/vue3'

    defineProps({
        schools: Array
    })

    const isModalVisible = ref(false)
    const loading = ref(false)
    const errors = reactive({})

    const form = reactive({
        id: null,
        name: '',
        address: '',
        phone: '',
        email: '',
        website: '',
        description: '',
    })

    // Open modal for new school
    const openModal = () => {
        resetForm()
        isModalVisible.value = true
    }

    // Open modal for editing
    const editSchool = (school) => {
        form.id = school.id
        form.name = school.name
        form.address = school.address
        form.phone = school.phone
        form.email = school.email
        form.website = school.website
        form.description = school.description
        isModalVisible.value = true
    }

    // Close modal and reset form
    const closeModal = () => {
        isModalVisible.value = false
        resetForm()
    }

    const resetForm = () => {
        form.id = null
        form.name = ''
        form.address = ''
        form.phone = ''
        form.email = ''
        form.website = ''
        form.description = ''
        Object.keys(errors).forEach(key => errors[key] = '')
    }

    // Submit form (create or update)
    const submitForm = () => {
        loading.value = true
        const payload = { ...form }

        if (form.id) {
            router.put(`/schools/${form.id}`, payload, {
                onSuccess: () => { message.success(t('msg_school_updated')); closeModal() },
                onError: (err) => { Object.assign(errors, err); message.error(t('msg_op_failed')) },
                onFinish: () => { loading.value = false }
            })
        } else {
            router.post('/schools', payload, {
                onSuccess: () => { message.success(t('msg_school_added')); closeModal() },
                onError: (err) => { Object.assign(errors, err); message.error(t('msg_op_failed')) },
                onFinish: () => { loading.value = false }
            })
        }
    }

    // Delete school with confirmation
    const deleteSchool = (id) => {
        Modal.confirm({
            title: t('msg_confirm_delete_school'),
            onOk() {
                router.delete(`/schools/${id}`, {
                    onSuccess: () => message.success(t('msg_school_deleted')),
                    onError: () => message.error(t('msg_op_failed'))
                })
            }
        })
    }
</script>

