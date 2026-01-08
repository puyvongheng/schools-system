<template>
    <AuthenticatedLayout :header-title="'🏫 គ្រប់គ្រងសាលា (School Management)'">
        <!-- Header Section -->
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
            <BtnCreate @click="openModal()" />

            <div class="d-flex gap-2 align-items-center">
                <!-- 🔍 Search -->
                <a-input-search v-model:value="searchText" placeholder="ស្វែងរកសាលា ឬ Brand..." allow-clear
                    style="width: 250px" />

                <!-- 🧩 Brand Filter -->
                <a-select v-model:value="brandFilter" placeholder="ជ្រើសរើសម៉ាក (Brand)" allow-clear
                    style="width: 200px">
                    <a-select-option v-for="brand in brandList" :key="brand.id" :value="brand.id">
                        {{ brand.name }}
                    </a-select-option>
                </a-select>

                <!-- 🏢 Main Branch Filter -->
                <a-select v-model:value="mainBranchFilter" placeholder="ជ្រើសរើសសាខា" allow-clear style="width: 180px">
                    <a-select-option value="main">សាខាមេ</a-select-option>
                    <a-select-option value="branch">សាខារង</a-select-option>
                </a-select>
            </div>
        </div>
        

        <!-- Schools Table -->
        <a-table :dataSource="schools" rowKey="id" class="mt-4">
            <a-table-column title="ID" dataIndex="id" key="id" />
            <a-table-column title="Name" dataIndex="name" key="name" />
            <a-table-column title="Code" dataIndex="code" key="code" />
            <a-table-column title="Main Branch" dataIndex="is_main_branch" key="is_main_branch" />
            <a-table-column title="Address" dataIndex="address" key="address" />
            <a-table-column title="Phone" dataIndex="phone" key="phone" />
            <a-table-column title="Email" dataIndex="email" key="email" />
            <a-table-column title="Brand" key="brand">
                <template #default="{ record }">
                    {{ record.brand?.name }} - {{ record.brand?.is_verified ? 'Verified' : 'Unverified' }}
                </template>
            </a-table-column>
            <a-table-column title="Actions" key="actions">
                <template #default="{ record }">
                    <a-space>

                        <BtnEdit @click="editSchool(record)" />
                        <BtnDelete @click="deleteSchool(record.id)" />
                    </a-space>
                </template>
            </a-table-column>
        </a-table>

        <!-- Add/Edit School Modal -->
        <a-modal :title="form.id ? 'Edit School' : 'Add School'" :visible="isModalVisible" @ok="submitForm"
            @cancel="closeModal" :confirmLoading="loading" okText="Save">
            <a-form layout="vertical">

                <InputField label="School Name" required v-model="form.name" placeholder="Enter school name" />




                <InputField label="Address" required v-model="form.address" placeholder="Enter Address" />


                <InputField label="Phone" required v-model="form.phone" placeholder="Phone" />


                <InputField label="Email" required v-model="form.email" placeholder="Email" />


                <InputField label="Website" required v-model="form.website" placeholder="Enter website URL" />


                <InputField label="Description" required v-model="form.description" placeholder="Enter description " />




            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>


    import InputField from '@/Pages/components/form/InputField.vue'
    import SelectField from '@/Pages/components/form/SelectField.vue'


    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
    import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';



    import { reactive, ref } from 'vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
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
                onSuccess: () => { message.success('School updated successfully'); closeModal() },
                onError: (err) => { Object.assign(errors, err); message.error('Failed to update school') },
                onFinish: () => { loading.value = false }
            })
        } else {
            router.post('/schools', payload, {
                onSuccess: () => { message.success('School added successfully'); closeModal() },
                onError: (err) => { Object.assign(errors, err); message.error('Failed to add school') },
                onFinish: () => { loading.value = false }
            })
        }
    }

    // Delete school with confirmation
    const deleteSchool = (id) => {
        Modal.confirm({
            title: 'Are you sure you want to delete this school?',
            onOk() {
                router.delete(`/schools/${id}`, {
                    onSuccess: () => message.success('School deleted successfully'),
                    onError: () => message.error('Failed to delete school')
                })
            }
        })
    }
</script>

<style scoped>
    .mb-4 {
        margin-bottom: 1rem;
    }

    .mt-4 {
        margin-top: 1rem;
    }
</style>
