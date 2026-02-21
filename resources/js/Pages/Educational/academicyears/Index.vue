<template>
    <AuthenticatedLayout>
        <AcademicYears />

        <Head title="Academic Years" />

        <a-typography-title :level="2">Academic Years</a-typography-title>
        <a-typography-paragraph type="secondary">
            Manage school years and sessions
        </a-typography-paragraph>

        <div class="mb-3 flex gap-2">
            <a-input v-model:value="searchForm.search" placeholder="Search..." allow-clear style="width: 250px">
                <template #prefix>
                    <SearchOutlined />
                </template>
            </a-input>
            <BtnCreate @click="openModal()" />

        </div>

        <!-- TABLE -->
        <a-table :dataSource="academicYears.data" :pagination="false" rowKey="id" :loading="isLoading"
            @change="handleTableChange">

            <a-table-column title="#" key="index">
                <template #default="{ index }">
                    {{ (academicYears.current_page - 1) * academicYears.per_page + index + 1 }}
                </template>
            </a-table-column>

            <a-table-column title="Name" dataIndex="name" key="name" :sorter="true" />
            <a-table-column title="Generation" dataIndex="generations" key="generations" :sorter="true" />

            <a-table-column title="Start Date" key="start_date" :sorter="true">
                <template #default="{ record }">
                    {{ record.start_date ? dayjs(record.start_date).format('DD/MM/YYYY') : '-' }}
                </template>
            </a-table-column>

            <a-table-column title="End Date" key="end_date" :sorter="true">
                <template #default="{ record }">
                    {{ record.end_date ? dayjs(record.end_date).format('DD/MM/YYYY') : '-' }}
                </template>
            </a-table-column>

            <!-- ✅ STATUS -->
            <a-table-column title="Status" align="center" key="status">
                <template #default="{ record }">
                    <a-switch :checked="record.status === true" :loading="statusLoadingId === record.id"
                        :disabled="statusLoadingId === record.id"
                        @change="(checked) => toggleStatus(record, checked)" />
                </template>
            </a-table-column>

            <!-- ACTIONS -->
            <a-table-column title="Actions" align="right">
                <template #default="{ record }">
                    <a-space>
                        <BtnEdit @click="editAcademicYear(record)" />
                        <a-popconfirm title="Delete this academic year?" ok-text="Yes" cancel-text="No"
                            @confirm="destroy(record.id)">
                            <BtnDelete />
                        </a-popconfirm>
                    </a-space>
                </template>
            </a-table-column>

        </a-table>

        <!-- PAGINATION -->
        <div class="flex justify-end mt-4" v-if="academicYears.links.length > 3">
            <a-pagination v-model:current="academicYears.current_page" :total="academicYears.total"
                :pageSize="academicYears.per_page" show-less-items @change="handlePageChange" />
        </div>

        <!-- MODAL -->
        <a-modal :title="isEditing ? 'Edit Academic Year' : 'Add Academic Year'" v-model:open="isModalVisible"
            @ok="submitForm" @cancel="closeModal" :confirmLoading="form.processing" okText="Save">
            <a-form layout="vertical">

                <a-row  :gutter="16" >
                 <a-col :span="12">

                <a-form-item label="Name" required v-bind="validate('name')">
                    <a-input v-model:value="form.name" placeholder="e.g. 2023-2024" />
                </a-form-item>
                </a-col>
                                 <a-col :span="12">


                <a-form-item label="Generation" required v-bind="validate('generations')">
                    <a-input v-model:value="form.generations" placeholder="e.g. 16" />
                </a-form-item>
                </a-col>


                                 <a-col :span="24">

                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item label="Start Date" required v-bind="validate('start_date')">
                            <a-date-picker v-model:value="form.start_date" style="width: 100%"
                                value-format="YYYY-MM-DD" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="End Date" required v-bind="validate('end_date')">
                            <a-date-picker v-model:value="form.end_date" style="width: 100%"
                                value-format="YYYY-MM-DD" />
                        </a-form-item>
                    </a-col>
                </a-row>
                </a-col>
                </a-row>

            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>
    import AcademicYears from '@/Pages/Educational/components/academicyears.vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { Head, useForm, router } from '@inertiajs/vue3'
    import { ref, watch } from 'vue'
    import { message } from 'ant-design-vue'
    import { SearchOutlined } from '@ant-design/icons-vue'
    import { debounce } from 'lodash'
    import dayjs from 'dayjs'

    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'

    const props = defineProps({
        academicYears: Object,
        filters: Object
    })

    const isModalVisible = ref(false)
    const isEditing = ref(false)
    const currentId = ref(null)
    const isLoading = ref(false)
    const statusLoadingId = ref(null)

    const searchForm = ref({ search: props.filters?.search || '' })

    const form = useForm({
        name: '',
        generations: '',
        start_date: null,
        end_date: null,
    })

    watch(() => searchForm.value.search, debounce((val) => {
        isLoading.value = true
        router.get(route('academic-years.index'), { search: val }, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => isLoading.value = false
        })
    }, 300))

    const handleTableChange = (pagination, filters, sorter) => {
        isLoading.value = true
        router.get(route('academic-years.index'), {
            search: searchForm.value.search,
            sort_field: sorter.field,
            sort_order: sorter.order,
        }, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => isLoading.value = false
        })
    }

    const openModal = () => {
        isEditing.value = false
        currentId.value = null
        form.reset()
        form.clearErrors()
        isModalVisible.value = true
    }

    const editAcademicYear = (record) => {
        isEditing.value = true
        currentId.value = record.id
        form.clearErrors()
        form.name = record.name
        form.generations = record.generations
        form.start_date = record.start_date
        form.end_date = record.end_date
        isModalVisible.value = true
    }

    const closeModal = () => {
        isModalVisible.value = false
        form.reset()
    }

    const submitForm = () => {
        const options = {
            onSuccess: () => {
                message.success(isEditing.value ? 'Updated successfully' : 'Created successfully')
                closeModal()
            },
            onError: () => message.error('Please fix validation errors')
        }

        if (isEditing.value) {
            form.put(route('academic-years.update', currentId.value), options)
        } else {
            form.post(route('academic-years.store'), options)
        }
    }

    const destroy = (id) => {
        router.delete(route('academic-years.destroy', id), {
            onSuccess: () => message.success('Deleted successfully'),
            onError: () => message.error('Failed to delete')
        })
    }

    const toggleStatus = (record, checked) => {
        statusLoadingId.value = record.id

        router.patch(
            route('academic-years.update-status', record.id),
            { status: checked },
            {
                preserveScroll: true,
                onSuccess: () => message.success('Status updated'),
                onError: () => message.error('Failed to update status'),
                onFinish: () => statusLoadingId.value = null
            }
        )
    }

    const validate = (field) => ({
        help: form.errors[field],
        validateStatus: form.errors[field] ? 'error' : ''
    })
</script>
