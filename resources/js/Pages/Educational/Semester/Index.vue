<template>
   <AuthenticatedLayout>

            <!-- HEADER & TOOLBAR -->
       <a-typography-title :level="2">
            Semesters
        </a-typography-title>

      <a-typography-paragraph type="secondary">
            Manage academic terms and schedules
        </a-typography-paragraph>

      <div class="mb-3">
            <a-input v-model:value="searchForm.search" placeholder="Search..." allow-clear style="width: 250px">
                <template #prefix><search-outlined /></template>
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
            <!-- Index -->
            <a-table-column title="#" key="index">
                <template #default="{ index }">
                    {{ (semesters.current_page - 1) * semesters.per_page + index + 1 }}
                </template>
            </a-table-column>

            <!-- Semester Name -->
            <a-table-column title="Name" dataIndex="name" key="name" :sorter="true"
                :sortOrder="filters?.sort_field === 'name' ? filters.sort_order : null" />

            <!-- Academic Year -->
           <a-table-column title="Academic Year" dataIndex="academic_year_id" key="academic_year_id" :sorter="true"
                :filters="academicYearFilters"
                :filteredValue="filters?.academic_year_id ? [filters.academic_year_id] : null"
                :sortOrder="filters?.sort_field === 'academic_year_id' ? filters.sort_order : null">
                <template #default="{ record }">
                    <a-tag color="blue">

                        {{ record.academic_year?.name ?? '-' }}
                    </a-tag>
                </template>
           </a-table-column>

            <!-- Start Date -->
            <a-table-column title="Start Date" key="start_date" :sorter="true"
                :sortOrder="filters?.sort_field === 'start_date' ? filters.sort_order : null">
                <template #default="{ record }">
                    {{ record.start_date ? dayjs(record.start_date).format('DD/MM/YYYY') : '-' }}
                </template>
            </a-table-column>

            <!-- End Date -->
            <a-table-column title="End Date" key="end_date" :sorter="true"
                :sortOrder="filters?.sort_field === 'end_date' ? filters.sort_order : null">
                <template #default="{ record }">
                    {{ record.end_date ? dayjs(record.end_date).format('DD/MM/YYYY') : '-' }}
                </template>
            </a-table-column>

          <!-- Actions -->
           <a-table-column title="Actions" key="actions" align="right">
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


            <!-- ADD/EDIT MODAL -->
            <a-modal v-model:open="showModal" :title="isEditing ? 'Edit Semester' : 'Add Semester'" @ok="submitForm"
                :confirmLoading="form.processing" ok-text="Save" cancel-text="Cancel">
                <a-form layout="vertical">


                    <a-form-item label="Name" required v-bind="validate('name')">
                        <a-input v-model:value="form.name" placeholder="e.g. Semester 1" />
                    </a-form-item>

                    <a-form-item label="Academic Year" required v-bind="validate('academic_year_id')">
                        <a-select v-model:value="form.academic_year_id" placeholder="Select Academic Year">
                            <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                                {{ year.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>

                    <a-row :gutter="16">
                        <a-col :span="12">
                            <a-form-item label="Start Date" v-bind="validate('start_date')">
                                <a-date-picker v-model:value="form.start_date" style="width: 100%"
                                    value-format="YYYY-MM-DD" />
                            </a-form-item>
                        </a-col>
                        <a-col :span="12">
                            <a-form-item label="End Date" v-bind="validate('end_date')">
                                <a-date-picker v-model:value="form.end_date" style="width: 100%"
                                    value-format="YYYY-MM-DD" />
                            </a-form-item>
                        </a-col>
               </a-row>
                </a-form>

      </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, watch, computed } from "vue";
    import { useForm, router } from "@inertiajs/vue3";
    import { message } from "ant-design-vue";
    import { SearchOutlined } from '@ant-design/icons-vue';
    import { debounce } from 'lodash';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import dayjs from 'dayjs'

    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';

    const props = defineProps({
        semesters: Object,
        academicYears: Array,
        filters: Object
    });

    const showModal = ref(false);
    const isEditing = ref(false);
    const currentId = ref(null);
    const isLoading = ref(false);

    const searchForm = ref({
        search: props.filters?.search || '',

    });
    const selectedAcademicYear = ref(
        props.filters?.academic_year_id || null
    );

    const form = useForm({
        name: "",
        academic_year_id: null,
        start_date: null,
        end_date: null,
    });


    const academicYearFilters = computed(() =>
        props.academicYears.map(year => ({
            text: year.name,
            value: year.id,
        }))
    );

    watch(() => searchForm.value.search, debounce((val) => {
        isLoading.value = true;
        router.get(route('semesters.index'), { search: val }, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => isLoading.value = false
        });
    }, 300));

    watch(selectedAcademicYear, (val) => {
        isLoading.value = true;
        router.get(
            route('semesters.index'),
            {
                search: searchForm.value.search,
                academic_year_id: val,
            },
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => (isLoading.value = false),
            }
        );
    });


    const handleTableChange = (pagination, tableFilters, filters, sorter) => {
        isLoading.value = true;

        router.get(
            route('semesters.index'),
            {
                search: searchForm.value.search,
                // academic_year_id: selectedAcademicYear.value,
                academic_year_id: tableFilters.academic_year_id?.[0] ?? null,

                sort_field: sorter.field,
                sort_order: sorter.order,
            },
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => (isLoading.value = false),
            }
        );
    };




    function openModal(record = null) {
        form.clearErrors();
        if (record) {
            isEditing.value = true;
            currentId.value = record.id;
            form.name = record.name;
            form.academic_year_id = record.academic_year_id;
            form.start_date = record.start_date;
            form.end_date = record.end_date;
        } else {
            isEditing.value = false;
            currentId.value = null;
            form.reset();
        }
        showModal.value = true;
    }

    function submitForm() {
        const options = {
            onSuccess: () => {
                message.success(isEditing.value ? "Semester updated successfully" : "Semester created successfully");
                showModal.value = false;
                form.reset();
            },
            onError: () => message.error("Please check the form fields."),
        };

        if (isEditing.value) {
            form.put(route('semesters.update', currentId.value), options);
        } else {
            form.post(route('semesters.store'), options);
        }
    }
    function deleteSemester(id) {
        router.delete(route('semesters.destroy', id), {
            onSuccess: () => message.success("Semester deleted successfully"),
            onError: () => message.error("Failed to delete semester"),
        });
    }
    const validate = (field) => ({
        help: form.errors[field],
        validateStatus: form.errors[field] ? 'error' : ''
    });
</script>