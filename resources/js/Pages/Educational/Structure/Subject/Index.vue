<style scoped>


</style>

<template>
   <AuthenticatedLayout :header-title="t('subjects')">
        <Programs />


 

        <PageHeader 
            :title="t('subjects')"
            :subTitle="trashedFilter ? t('trash') : (currentFacultyName ? t('subjects_in') + ' ' + currentFacultyName + (currentDepartmentName ? ` - ${currentDepartmentName}` : '') + (currentMajorName ? ` - ${currentMajorName}` : '') + (currentTeacherName ? ` - ${t('taught_by')} ${currentTeacherName}` : '') : t('all_subjects'))"
        >
            <template #breadcrumb>
              <a-breadcrumb>
                <a-breadcrumb-item>
                  <Link :href="route('faculties.index')">{{ t('faculties') }}</Link>
                </a-breadcrumb-item>
                <a-breadcrumb-item>
                  <Link :href="route('departments.index')">{{ t('departments') }}</Link>
                </a-breadcrumb-item>
                <a-breadcrumb-item>
                  <Link :href="route('majors.index')">{{ t('majors') }}</Link>
                </a-breadcrumb-item>
                <a-breadcrumb-item v-if="currentMajorName">
                     {{ currentMajorName }}
                </a-breadcrumb-item>
                <a-breadcrumb-item>{{ t('subjects') }}</a-breadcrumb-item>
              </a-breadcrumb>
            </template>
             <template #extra>
                <a-space>
                    <a-popconfirm
                        v-if="selectedRowKeys.length > 0 && hasPermission('delete_structure')"
                        :title="t('delete_multiple_confirm')"
                        @confirm="deleteMultiple"
                    >
                        <a-button type="primary" danger>
                            <template #icon><DeleteOutlined /></template>
                            {{ t('delete_selected') }} ({{ selectedRowKeys.length }})
                        </a-button>
                    </a-popconfirm>

                    <BtnCreate @click="openCreate" v-if="hasPermission('create_structure')" />
                    
                    <a-button @click="isDisplayModal = true">
                        <template #icon><ControlOutlined /></template>
                    </a-button>

                    <BtnActivity @click="activityDrawer = true" v-if="hasPermission('view_activitylog')" />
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
                    <template v-if="column.key === 'faculty_name'">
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
                            @click="handleFacultyChangeCustom(selectedKeys, confirm)"
                        >
                            OK
                        </a-button>
                        <a-button size="small" style="width: 90px" @click="handleResetFaculty(clearFilters, confirm)">
                            {{ t('show_all') }}
                        </a-button>
                    </template>

                    <!-- Department Filter -->
                    <template v-if="column.key === 'department_name'">
                        <a-select
                            :value="selectedKeys[0]"
                            :placeholder="t('filter_department')"
                            allow-clear
                            style="width: 200px; margin-bottom: 8px; display: block"
                            @change="val => setSelectedKeys(val ? [val] : [])"
                        >
                            <a-select-option v-for="d in filteredDepartments" :key="d.id" :value="d.id">
                                {{ d.name }}
                            </a-select-option>
                        </a-select>
                        <a-button
                            type="primary"
                            size="small"
                            style="width: 90px; margin-right: 8px"
                            @click="handleDepartmentChangeCustom(selectedKeys, confirm)"
                        >
                            OK
                        </a-button>
                        <a-button size="small" style="width: 90px" @click="handleResetDepartment(clearFilters, confirm)">
                            {{ t('show_all') }}
                        </a-button>
                    </template>

                    <!-- Major Filter -->
                    <template v-if="column.key === 'major_id'">
                        <a-select
                            :value="selectedKeys[0]"
                            :placeholder="t('filter_major')"
                            allow-clear
                            style="width: 200px; margin-bottom: 8px; display: block"
                            @change="val => setSelectedKeys(val ? [val] : [])"
                        >
                            <a-select-option v-for="m in filteredMajors" :key="m.id" :value="m.id">
                                {{ m.name }}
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
                        <a-button size="small" style="width: 90px" @click="handleResetMajor(clearFilters, confirm)">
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

                <template v-if="column.key === 'faculty_name'">
                    {{ record.major?.department?.faculty?.name || '-' }}
                </template>

                <template v-if="column.key === 'department_name'">
                    {{ record.major?.department?.name || '-' }}
                </template>

                <template v-if="column.key === 'major_id'">
                    {{ record.major?.name || '-' }}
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
                    <a-space v-if="hasPermission(['edit_structure', 'delete_structure'])">
                        <a-tooltip :title="t('assign_teachers')" v-if="hasPermission('edit_structure')">
                            <a-button type="primary" size="small" @click="openAssign(record)">
                                <template #icon><UserAddOutlined /></template>
                            </a-button>
                        </a-tooltip>
                        <BtnEdit @click="openEdit(record)" v-if="hasPermission('edit_structure')" />
                        <a-popconfirm v-if="hasPermission('delete_structure')" :title="t('delete_subject_msg')" :ok-text="t('yes')" :cancel-text="t('no')"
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

                     <a-col :lg="12">


              <a-form-item :label="t('major')" :validate-status="form.errors.major_id ? 'error' : ''" :help="form.errors.major_id">
                   <a-select v-model:value="form.major_id" :placeholder="t('ph_select_major')" allow-clear>
                        <a-select-option v-for="m in majors" :key="m.id" :value="m.id">
                            {{ m.name }}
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
        majors: Array,
        departments: Array,
        faculties: Array,
        degreeLevels: Array,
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
        if (props.filters?.department_id) params.append('department_id', props.filters.department_id);
        if (props.filters?.major_id) params.append('major_id', props.filters.major_id);
        if (props.filters?.degree_level_id) params.append('degree_level_id', props.filters.degree_level_id);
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
            key: 'faculty_name',
            customFilterDropdown: true,
            filteredValue: props.filters?.faculty_id ? [parseInt(props.filters.faculty_id)] : [],
        },
        {
            title: t('department'),
            key: 'department_name',
            customFilterDropdown: true,
            filteredValue: props.filters?.department_id ? [parseInt(props.filters.department_id)] : [],
        },
        {
            title: t('major'),
            key: 'major_id',
            customFilterDropdown: true,
            filteredValue: props.filters?.major_id ? [parseInt(props.filters.major_id)] : [],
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
         ...(hasPermission(['edit_structure', 'delete_structure']) ? [{
            title: t('actions'),
            key: 'actions',
        }] : []),
    ])

    // Filter state
    const selectedFaculty = ref(props.filters?.faculty_id || null)
    const selectedDepartment = ref(props.filters?.department_id || null)
    const selectedMajor = ref(props.filters?.major_id || null)
    const selectedDegreeLevel = ref(props.filters?.degree_level_id || null)
    const selectedTeacher = ref(props.filters?.teacher_id || null)

    const filteredDepartments = computed(() => {
        if (!selectedFaculty.value || !props.departments) return props.departments || []
        return props.departments.filter(d => d.faculty_id == selectedFaculty.value)
    })

    const filteredMajors = computed(() => {
        let list = props.majors || []
        if (selectedDepartment.value) {
            list = list.filter(m => m.department_id == selectedDepartment.value)
        } else if (selectedFaculty.value) {
            const depIds = (filteredDepartments.value || []).map(d => d.id)
            list = list.filter(m => depIds.includes(m.department_id))
        }
        return list
    })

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

    const currentDepartmentName = computed(() => {
        if (!selectedDepartment.value || !props.departments) return null
        const d = props.departments.find(item => item.id == selectedDepartment.value)
        return d ? d.name : null
    })

    const currentMajorName = computed(() => {
        if (!selectedMajor.value || !props.majors) return null
        const m = props.majors.find(item => item.id == selectedMajor.value)
        return m ? m.name : null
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
        major_id: null,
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
                department_id: null,
                major_id: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleResetDepartment = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(
            route('subjects.index'),
            {
                ...props.filters,
                department_id: null,
                major_id: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleResetMajor = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(
            route('subjects.index'),
            {
                ...props.filters,
                major_id: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleFacultyChangeCustom = (selectedKeys, confirm) => {
        confirm();
        router.get(
            route('subjects.index'),
            {
                ...props.filters,
                faculty_id: selectedKeys[0],
                department_id: null,
                major_id: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleDepartmentChangeCustom = (selectedKeys, confirm) => {
        confirm();
        router.get(
            route('subjects.index'),
            {
                ...props.filters,
                department_id: selectedKeys[0],
                major_id: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    // ---------------- Table handlers ----------------

    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(
            route('subjects.index'),
            {
                faculty_id: tableFilters.faculty_name ? tableFilters.faculty_name[0] : props.filters?.faculty_id,
                department_id: tableFilters.department_name ? tableFilters.department_name[0] : props.filters?.department_id,
                major_id: tableFilters.major_id ? tableFilters.major_id[0] : props.filters?.major_id,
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
                department_id: props.filters?.department_id,
                major_id: props.filters?.major_id,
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
        form.major_id = record.major_id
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






