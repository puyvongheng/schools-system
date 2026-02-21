<template>
    <AuthenticatedLayout>
        <AcademicYears />

        <!-- HEADER -->
        <a-typography-title :level="2">Semesters</a-typography-title>
        <a-typography-paragraph type="secondary">
            Manage academic terms and schedules
        </a-typography-paragraph>

        <!-- TOOLBAR -->
        <div class="mb-3 flex gap-2">
            <a-input v-model:value="searchForm.search" placeholder="Search..." allow-clear style="width: 250px">
                <template #prefix>
                    <SearchOutlined />
                </template>
            </a-input>

            <a-select v-model:value="selectedAcademicYear" placeholder="Filter by Academic Year" allow-clear
                style="width: 220px">
                <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                    {{ year.name }}
                </a-select-option>
            </a-select>

            <BtnCreate @click="openModal()" />
        </div>

        <!-- TABLE -->
        <a-table :dataSource="semesters.data" :pagination="false" rowKey="id" :loading="isLoading"
            @change="handleTableChange">
            <!-- INDEX -->
            <a-table-column title="#" key="index">
                <template #default="{ index }">
                    {{ (semesters.current_page - 1) * semesters.per_page + index + 1 }}
                </template>
            </a-table-column>

            <!-- NAME -->
            <a-table-column title="Name" dataIndex="name" key="name" :sorter="true" />

            <!-- ACADEMIC YEAR -->
            <a-table-column title="Academic Year" key="academic_year_id" :filters="academicYearFilters"
                :filteredValue="filters?.academic_year_id ? [filters.academic_year_id] : null">
                <template #default="{ record }">
                    <a-tag color="blue">
                        {{ record.academic_year?.name ?? '-' }}
                    </a-tag>
                </template>
            </a-table-column>

            <!-- START DATE -->
            <a-table-column title="Start Date" key="start_date" :sorter="true">
                <template #default="{ record }">
                    {{ record.start_date ? dayjs(record.start_date).format('DD/MM/YYYY') : '-' }}
                </template>
            </a-table-column>

            <!-- END DATE -->
            <a-table-column title="End Date" key="end_date" :sorter="true">
                <template #default="{ record }">
                    {{ record.end_date ? dayjs(record.end_date).format('DD/MM/YYYY') : '-' }}
                </template>
            </a-table-column>

            <!-- ✅ STATUS -->
            <a-table-column title="Status" align="center">
                <template #default="{ record }">
                    <a-switch :checked="record.status === true" :loading="statusLoadingId === record.id"
                        :disabled="statusLoadingId === record.id"  @change="(checked) => toggleStatus(record, checked)" />
                </template>
            </a-table-column>

            <!-- ACTIONS -->
            <a-table-column title="Actions" align="right">
                <template #default="{ record }">
                    <a-space>
                        <BtnEdit @click="openModal(record)" />
                        <a-popconfirm title="Delete this semester?" @confirm="deleteSemester(record.id)">
                            <BtnDelete />
                        </a-popconfirm>
                    </a-space>
                </template>
            </a-table-column>
        </a-table>

        <!-- PAGINATION -->
        <div class="flex justify-end mt-4" v-if="semesters.links.length > 3">
            <a-pagination v-model:current="semesters.current_page" :total="semesters.total"
                :pageSize="semesters.per_page" show-less-items @change="handlePageChange" />
        </div>

        <!-- MODAL -->
        <a-modal v-model:open="showModal" :title="isEditing ? 'Edit Semester' : 'Add Semester'" @ok="submitForm"
            :confirmLoading="form.processing" ok-text="Save">
            <a-form layout="vertical">

                <a-row  :gutter="16" >

                                        <a-col :span="12">

                <a-form-item label="Name" required v-bind="validate('name')">
                    <a-input v-model:value="form.name" placeholder="e.g. Semester 1" />
                </a-form-item>
                </a-col>

                                    <a-col :span="12">

                <a-form-item label="Academic Year" required v-bind="validate('academic_year_id')">
                    <a-select v-model:value="form.academic_year_id">
                        <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                            {{ year.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>
                                </a-col>


                 <a-col :span="24">

                <a-row :gutter="16">
                    <a-col :lg="12">
                        <a-form-item label="Start Date" v-bind="validate('start_date')">
                            <a-date-picker v-model:value="form.start_date" value-format="YYYY-MM-DD" style="width: 100%"/>
                        </a-form-item>
                    </a-col>
                    <a-col :lg="12">
                        <a-form-item label="End Date" v-bind="validate('end_date')">
                            <a-date-picker v-model:value="form.end_date" value-format="YYYY-MM-DD" style="width: 100%"/>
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
    import { ref, watch, computed } from 'vue'
    import { useForm, router } from '@inertiajs/vue3'
    import { message } from 'ant-design-vue'
    import { SearchOutlined } from '@ant-design/icons-vue'
    import { debounce } from 'lodash'
    import dayjs from 'dayjs'

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'

    const props = defineProps({
        semesters: Object,
        academicYears: Array,
        filters: Object,
    })

    const showModal = ref(false)
    const isEditing = ref(false)
    const currentId = ref(null)
    const isLoading = ref(false)
    const statusLoadingId = ref(null)

    const searchForm = ref({ search: props.filters?.search || '' })
    const selectedAcademicYear = ref(props.filters?.academic_year_id || null)

    const form = useForm({
        name: '',
        academic_year_id: null,
        start_date: null,
        end_date: null,
    })

    const academicYearFilters = computed(() =>
        props.academicYears.map(y => ({ text: y.name, value: y.id }))
    )

    /* SEARCH */
    watch(
        () => searchForm.value.search,
        debounce(val => {
            isLoading.value = true
            router.get(route('semesters.index'), { search: val }, {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => (isLoading.value = false),
            })
        }, 300)
    )

    /* FILTER */
    watch(selectedAcademicYear, val => {
        isLoading.value = true
        router.get(route('semesters.index'), {
            search: searchForm.value.search,
            academic_year_id: val,
        }, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => (isLoading.value = false),
        })
    })

    /* STATUS TOGGLE */
    const toggleStatus = (record, checked) => {
        statusLoadingId.value = record.id
        router.patch(
            route('semesters.update-status', record.id),
            { status: checked },
            {
                preserveScroll: true,
                onSuccess: () => {
                    record.status = checked
                    message.success('Status updated')
                },
                onFinish: () => (statusLoadingId.value = null),
            }
        )
    }

    /* MODAL */
    const openModal = (record = null) => {
        form.clearErrors()
        if (record) {
            isEditing.value = true
            currentId.value = record.id
            Object.assign(form, record)
        } else {
            isEditing.value = false
            currentId.value = null
            form.reset()
        }
        showModal.value = true
    }

    const submitForm = () => {
        const options = {
            onSuccess: () => {
                message.success(isEditing.value ? 'Updated' : 'Created')
                showModal.value = false
                form.reset()
            },
        }
        isEditing.value
            ? form.put(route('semesters.update', currentId.value), options)
            : form.post(route('semesters.store'), options)
    }

    const deleteSemester = id => {
        router.delete(route('semesters.destroy', id), {
            onSuccess: () => message.success('Deleted'),
        })
    }

    const validate = field => ({
        help: form.errors[field],
        validateStatus: form.errors[field] ? 'error' : '',
    })
</script>
