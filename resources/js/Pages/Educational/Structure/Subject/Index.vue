<style scoped>


</style>

<template>
   <AuthenticatedLayout :header-title="t('subjects')">
        <Programs />


 

        <PageHeader 
            :title="t('subjects')"
            :subTitle="trashedFilter ? t('trash') : (currentFacultyName ? t('subjects_in') + ' ' + currentFacultyName + (currentTeacherName ? ` - ${t('taught_by')} ${currentTeacherName}` : '') : t('all_subjects'))"
        >
            <template #breadcrumb>
              <a-breadcrumb>
                <a-breadcrumb-item>
                  <Link :href="route('faculties.index')">{{ t('faculties') }}</Link>
                </a-breadcrumb-item>
                <a-breadcrumb-item>{{ t('subjects') }}</a-breadcrumb-item>
              </a-breadcrumb>
            </template>
             <template #extra>
                <a-space>
                    <a-popconfirm
                        v-if="selectedRowKeys.length > 0 && hasPermission('academic.structures.delete')"
                        :title="t('delete_multiple_confirm')"
                        @confirm="deleteMultiple"
                    >
                        <a-button type="primary" danger>
                            <template #icon><DeleteOutlined /></template>
                            {{ t('delete_selected') }} ({{ selectedRowKeys.length }})
                        </a-button>
                    </a-popconfirm>

                    <BtnCreate @click="openCreate" v-if="hasPermission('academic.structures.create')" />
                    
                    <a-button @click="isDisplayModal = true">
                        <template #icon><ControlOutlined /></template>
                    </a-button>

                    <BtnActivity @click="activityDrawer = true" />
                </a-space>
            </template>
        </PageHeader>

        <!-- External filters removed as requested -->





        <!-- Table -->
        <a-table 
            :data-source="subjects.data" 
            :columns="columns" 
            row-key="id" 
            bordered 
            :pagination="false" 
            :row-selection="rowSelection"
            @change="handleTableChange"
        >
            <template #headerCell="{ column }">
                <span v-if="(column.key === 'name' || column.key === 'code') && filters.search" style="color: #1890ff">
                    {{ column.title }}
                </span>
            </template>

            <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                <div style="padding: 8px">
                    <!-- Search Input for Name & Code -->
                    <template v-if="column.key === 'name' || column.key === 'code'">
                        <a-input
                            ref="searchInput"
                            :placeholder="`Search ${column.title}`"
                            :value="selectedKeys[0]"
                            style="width: 188px; margin-bottom: 8px; display: block"
                            @change="e => setSelectedKeys(e.target.value ? [e.target.value] : [])"
                            @pressEnter="handleSearch(selectedKeys, confirm, column.dataIndex)"
                        />
                        <a-button
                            type="primary"
                            size="small"
                            style="width: 90px; margin-right: 8px"
                            @click="handleSearch(selectedKeys, confirm, column.dataIndex)"
                        >
                            <template #icon><SearchOutlined /></template>
                            Search
                        </a-button>
                        <a-button size="small" style="width: 90px" @click="handleReset(clearFilters, confirm)">
                            Reset
                        </a-button>
                    </template>

                    <!-- Faculty Filter -->
                    <template v-if="column.key === 'faculty_id'">
                        <a-select
                            :value="selectedKeys[0]"
                            :placeholder="t('filter_faculty')"
                            allow-clear
                            style="width: 200px; margin-bottom: 8px; display: block"
                            @change="val => setSelectedKeys(val ? [val] : [])"
                        >
                            <a-select-option v-for="f in faculties" :key="f.id" :value="f.id">
                                {{ f.name }}
                            </a-select-option>
                        </a-select>
                        <a-button
                            type="primary"
                            size="small"
                            style="width: 90px; margin-right: 8px"
                            @click="confirm()"
                        >
                            OK
                        </a-button>
                        <a-button size="small" style="width: 90px" @click="handleResetFaculty(clearFilters, confirm)">
                            {{ t('show_all') }}
                        </a-button>
                    </template>
                </div>
            </template>

            <template #customFilterIcon="{ filtered, column }">
                <search-outlined v-if="column.key === 'name' || column.key === 'code'" :style="{ color: filtered ? '#108ee9' : undefined }" />
                <filter-outlined v-else :style="{ color: filtered ? '#108ee9' : undefined }" />
            </template>

            <template #bodyCell="{ text, record, column, index }">
                <template v-if="column.key === 'index'">
                    {{ (subjects.current_page - 1) * subjects.per_page + index + 1 }}
                </template>

                <template v-if="column.key === 'name' || column.key === 'code'">
                    <span v-if="filters.search">
                        <template
                            v-for="(fragment, i) in text
                                .toString()
                                .split(new RegExp(`(?<=${filters.search})|(?=${filters.search})`, 'i'))"
                        >
                            <mark
                                v-if="fragment.toLowerCase() === filters.search.toLowerCase()"
                                :key="i"
                                style="background-color: #ffc069; padding: 0px"
                            >
                                {{ fragment }}
                            </mark>
                            <template v-else>{{ fragment }}</template>
                        </template>
                    </span>
                    <template v-else>{{ text }}</template>
                </template>

                <template v-if="column.key === 'faculty_id'">
                    {{ record.faculty?.name || '-' }}
                </template>

                <template v-if="column.key === 'teachers'">
                    <Link v-for="t in record.teachers" :key="t.id" :href="`/teachers/${t.id}`">
                        <a-tag color="blue" class="cursor-pointer mb-1">
                            {{ t.user_information?.first_name }} {{ t.user_information?.last_name }}
                        </a-tag>
                    </Link>
                    <span v-if="!record.teachers?.length">-</span>
                </template>

                 <template v-if="column.key === 'actions'">
                    <a-space v-if="hasPermission(['academic.structures.edit', 'academic.structures.delete'])">
                        <a-tooltip :title="t('assign_teachers')" v-if="hasPermission('academic.structures.edit')">
                            <a-button type="primary" size="small" @click="openAssign(record)">
                                <template #icon><UserAddOutlined /></template>
                            </a-button>
                        </a-tooltip>
                        <BtnEdit @click="openEdit(record)" v-if="hasPermission('academic.structures.edit')" />
                        <a-popconfirm v-if="hasPermission('academic.structures.delete')" :title="t('delete_subject_msg')" :ok-text="t('yes')" :cancel-text="t('no')"
                            @confirm="destroy(record.id)">
                            <BtnDelete />
                        </a-popconfirm>
                    </a-space>
                </template>
            </template>
        </a-table>

      <!-- Pagination -->
        <div class="flex justify-end mt-4" v-if="subjects.links.length > 3">
            <a-pagination v-model:current="subjects.current_page" :total="subjects.total" :pageSize="subjects.per_page"
                show-less-items @change="handlePageChange" />
        </div>

        <!-- Modal -->
        <a-modal v-model:open="modalOpen" :title="isEdit ? t('edit_subject') : t('add_subject')" @ok="submit"
           :confirmLoading="form.processing" :okText="t('save')">
            <a-form layout="vertical">
                <a-row :gutter="16">
                                     <a-col :lg="12">
          <a-form-item :label="t('code')" required :validate-status="form.errors.code ? 'error' : ''" :help="form.errors.code">
                    <a-input v-model:value="form.code" :placeholder="t('ph_subject_code')" />
                </a-form-item>
       
                                                         </a-col>

                <a-col :lg="12">
                    <a-form-item :label="t('name')" required :validate-status="form.errors.name ? 'error' : ''" :help="form.errors.name">
                        <a-input v-model:value="form.name" :placeholder="t('ph_subject_name')" />
                    </a-form-item>
                </a-col>

                    <a-col :lg="24">
                        <a-form-item :label="t('faculty')" required :validate-status="form.errors.faculty_id ? 'error' : ''" :help="form.errors.faculty_id">
                            <a-select v-model:value="form.faculty_id" :placeholder="t('ph_select_faculty')" allow-clear show-search
                                :filter-option="(input, option) => option.label.toLowerCase().indexOf(input.toLowerCase()) >= 0">
                                <a-select-option v-for="f in faculties" :key="f.id" :value="f.id" :label="f.name">
                                    {{ f.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                             
                </a-row>
            </a-form>
        </a-modal>

        <!-- Teacher Assignment Modal -->
        <a-modal v-model:open="assignModalOpen" :title="t('assign_teachers')" @ok="submitAssign"
           :confirmLoading="assignForm.processing" :okText="t('save')">
            <a-form layout="vertical">
                <a-form-item :label="t('select_teachers')" :validate-status="assignForm.errors.teacher_ids ? 'error' : ''" :help="assignForm.errors.teacher_ids">
                    <a-select v-model:value="assignForm.teacher_ids" mode="multiple" :placeholder="t('ph_select_teachers')"
                        style="width: 100%" option-filter-prop="label" allow-clear>
                        <a-select-option v-for="t in teachers" :key="t.id" :value="t.id"
                            :label="`${t.user_information?.first_name} ${t.user_information?.last_name}`">
                            {{ t.user_information?.first_name }} {{ t.user_information?.last_name }} ({{ t.code }})
                        </a-select-option>
                    </a-select>
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            :title="t('subjects_activity_log_title')"
            placement="right"
            :width="480"
            v-model:open="activityDrawer"
        >
            <ActivityTimeline :activities="activities" :empty-text="t('no_activity')" />
        </a-drawer>

        <!-- ── MODAL: Display Settings ── -->
        <a-modal
            :title="t('settings')"
            v-model:open="isDisplayModal"
            :footer="null"
        >
            <a-space direction="vertical" :size="16" style="width: 100%">
                <PdfExporter :pdfUrl="exportPdfUrl">
                    <template #button-label><span>{{ $t('pdf') }}</span></template>
                </PdfExporter>

                <a-switch
                    v-model:checked="trashedFilter"
                    :checked-children="t('trash')"
                    :un-checked-children="t('no_trash')"
                    @change="handleTrashToggle"
                />
            </a-space>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>
    import Programs from '@/Pages/Educational/components/programs.vue'
    import PdfExporter from '@/Pages/components/PdfExporter.vue'
    import { ref, computed } from 'vue'
    import { useForm, router, Link } from '@inertiajs/vue3'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import PageHeader from '@/Pages/components/PageHeader.vue'
    import { useI18n } from 'vue-i18n'
    import {
        PlusCircleOutlined,
        EditOutlined,
        DeleteOutlined,
        UserAddOutlined,
        SearchOutlined,
        ControlOutlined,
        FilterOutlined,
    } from '@ant-design/icons-vue'
    import { message } from 'ant-design-vue'

    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
    import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue'
    import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue'
    import { usePermission } from '@/Pages/Permissions/usePermission'

    const { hasPermission } = usePermission()

    const props = defineProps({
        subjects: Object, // paginator
        faculties: Array,
        teachers: Array,
        filters: Object,
        activities: { type: Array, default: () => [] }
    })

    const { t } = useI18n()
    const searchInput = ref(null)

    const exportPdfUrl = computed(() => {
        const params = new URLSearchParams();
        if (props.filters?.search) params.append('search', props.filters.search);
        if (props.filters?.faculty_id) params.append('faculty_id', props.filters.faculty_id);
        if (props.filters?.teacher_id) params.append('teacher_id', props.filters.teacher_id);
        if (props.filters?.sort_field) params.append('sort_field', props.filters.sort_field);
        if (props.filters?.sort_order) params.append('sort_order', props.filters.sort_order);
        return `/educational/subjects-export-pdf?${params.toString()}`;
    });

    const columns = computed(() => [
        {
            title: '#',
            key: 'index',
        },
        {
            title: t('faculty'),
            key: 'faculty_id',
            customFilterDropdown: true,
            filteredValue: props.filters?.faculty_id ? [parseInt(props.filters.faculty_id)] : [],
        },
        {
            title: t('name'),
            dataIndex: 'name',
            key: 'name',
            sorter: true,
            sortOrder: props.filters?.sort_field === 'name' ? props.filters.sort_order : null,
            customFilterDropdown: true,
        },
        {
            title: t('code'),
            dataIndex: 'code',
            key: 'code',
            sorter: true,
            sortOrder: props.filters?.sort_field === 'code' ? props.filters.sort_order : null,
            customFilterDropdown: true,
        },
        {
            title: t('teachers'),
            key: 'teachers',
        },
         ...(hasPermission(['academic.structures.edit', 'academic.structures.delete']) ? [{
            title: t('actions'),
            key: 'actions',
        }] : []),
    ])

    // Filter state
    const selectedFaculty = ref(props.filters?.faculty_id || null)
    const selectedTeacher = ref(props.filters?.teacher_id || null)

    const currentTeacherName = computed(() => {
        if (!selectedTeacher.value || !props.teachers) return null
        const t = props.teachers.find(item => item.id == selectedTeacher.value)
        return t ? `${t.user_information?.first_name} ${t.user_information?.last_name}` : null
    })

    const currentFacultyName = computed(() => {
        if (!selectedFaculty.value || !props.faculties) return null
        const f = props.faculties.find(item => item.id == selectedFaculty.value)
        return f ? f.name : null
    })

    // Modal state
    const modalOpen = ref(false)
    const isDisplayModal  = ref(false)
    const isEdit = ref(false)
    const editingId = ref(null)
    const activityDrawer  = ref(false)
    const trashedFilter   = ref(props.filters?.trashed === 'true')

    const handleTrashToggle = (checked) => {
        router.get(route('subjects.index'), {
            ...props.filters,
            trashed: checked
        }, {
            preserveState: true,
            preserveScroll: true
        })
    }

    // Assign Modal state
    const assignModalOpen = ref(false)
    const selectedSubjectId = ref(null)

    // Form
    const form = useForm({
        name: '',
        code: '',
        faculty_id: null,
    })

    const assignForm = useForm({
        teacher_ids: [],
    })

    // ---------------- Multi-Selection Logic ----------------
    const selectedRowKeys = ref([])
    const rowSelection = computed(() => ({
        selectedRowKeys: selectedRowKeys.value,
        onChange: (keys) => {
            selectedRowKeys.value = keys
        },
    }))

    const deleteMultiple = () => {
        router.post(route('subjects.batch-destroy'), {
            ids: selectedRowKeys.value
        }, {
            onSuccess: () => {
                message.success(t('msg_multi_deleted'))
                selectedRowKeys.value = []
            },
            onError: () => message.error(t('msg_op_failed'))
        })
    }


    const handleSearch = (selectedKeys, confirm, dataIndex) => {
        confirm();
        router.get(
            route('subjects.index'),
            {
                ...props.filters,
                search: selectedKeys[0],
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleReset = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(
            route('subjects.index'),
            {
                ...props.filters,
                search: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleResetFaculty = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(
            route('subjects.index'),
            {
                ...props.filters,
                faculty_id: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    // ---------------- Table handlers ----------------

    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(
            route('subjects.index'),
            {
                faculty_id: tableFilters.faculty_id ? tableFilters.faculty_id[0] : props.filters?.faculty_id,
                search: props.filters?.search,
                sort_field: sorter.field,
                sort_order: sorter.order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    const handlePageChange = (page) => {
        router.get(
            route('subjects.index'),
            {
                page,
                faculty_id: props.filters?.faculty_id,
                search: props.filters?.search,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    // ---------------- Modal & CRUD ----------------

    function openCreate() {
        isEdit.value = false
        editingId.value = null
        form.reset()
        form.clearErrors()
        modalOpen.value = true
    }

    function openEdit(record) {
        isEdit.value = true
        editingId.value = record.id
        form.clearErrors()
        form.name = record.name
        form.code = record.code
        form.faculty_id = record.faculty_id
        modalOpen.value = true
    }

    function submit() {
        if (isEdit.value) {
            form.put(`/educational/subjects/${editingId.value}`, {
                onSuccess: () => {
                    message.success(t('msg_subject_updated'))
                    modalOpen.value = false
                    router.reload({ preserveScroll: true })
                },
                onError: (errors) => {
                    console.error('Update Error:', errors)
                    message.error(t('msg_op_failed'))
                }
            })
        } else {
            form.post('/educational/subjects', {
                onSuccess: () => {
                    message.success(t('msg_subject_added'))
                    modalOpen.value = false
                    router.reload({ preserveScroll: true })
                },
                onError: (errors) => {
                    console.error('Create Error:', errors)
                    message.error(t('msg_op_failed'))
                }
            })
        }
    }

    function destroy(id) {
        router.delete(`/educational/subjects/${id}`, {
            onSuccess: () => {
                message.success(t('msg_subject_deleted'))
                router.reload({ preserveScroll: true })
            },
            onError: (errors) => {
                console.error('Delete Error:', errors)
                message.error(t('msg_op_failed'))
            }
        })
    }

    // ---------------- Teacher Assignment ----------------

    function openAssign(record) {
        selectedSubjectId.value = record.id
        assignForm.clearErrors()
        assignForm.teacher_ids = record.teachers.map(t => t.id)
        assignModalOpen.value = true
    }

    function submitAssign() {
        assignForm.post(route('subjects.assign-teachers', selectedSubjectId.value), {
            onSuccess: () => {
                message.success(t('msg_teachers_assigned'))
                assignModalOpen.value = false
                router.reload({ preserveScroll: true })
            },
            onError: (errors) => {
                console.error('Assign Error:', errors)
                message.error(t('msg_op_failed'))
            }
        })
    }
</script>






