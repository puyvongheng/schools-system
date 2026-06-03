<template>
    <AuthenticatedLayout :header-title="t('majors')">
        <Programs />
        <PageHeader 
            :title="t('majors')"
            :subTitle="trashedFilter ? t('trash') : (currentFacultyName ? t('majors_in') + ' ' + currentFacultyName : (currentDepartmentName ? t('majors_in') + ' ' + currentDepartmentName : t('all_majors')))"
        >
            <template #breadcrumb>
              <a-breadcrumb>
                <a-breadcrumb-item>
                  <Link :href="route('faculties.index')">{{ t('faculties') }}</Link>
                </a-breadcrumb-item>
                <a-breadcrumb-item>
                  <Link :href="route('departments.index')">{{ t('departments') }}</Link>
                </a-breadcrumb-item>
                <a-breadcrumb-item v-if="currentDepartmentName">
                  {{ currentDepartmentName }}
                </a-breadcrumb-item>
                <a-breadcrumb-item>{{ t('majors') }}</a-breadcrumb-item>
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

                    <BtnCreate @click="openModal" v-if="hasPermission('academic.structures.create')" />
                    
                    <a-button @click="isDisplayModal = true">
                        <template #icon><ControlOutlined /></template>
                    </a-button>

                    <BtnActivity v-if="hasPermission('system.activitylogs.view')" @click="activityDrawer = true" />
                </a-space>
            </template>
        </PageHeader>

        <!-- Table -->
       <a-table 
            :data-source="majors.data" 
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
                    <!-- Name & Code Search -->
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

                    <!-- Faculty Filter (Custom Dropdown) -->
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

                    <!-- Department Filter (Custom Dropdown) -->
                    <template v-if="column.key === 'department_id'">
                        <a-select
                            :value="selectedKeys[0]"
                            :placeholder="t('filter_department')"
                            allow-clear
                            style="width: 200px; margin-bottom: 8px; display: block"
                            @change="val => setSelectedKeys(val ? [val] : [])"
                        >
                            <a-select-option v-for="dep in filteredDepartments" :key="dep.id" :value="dep.id">
                                {{ dep.name }}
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
                        <a-button size="small" style="width: 90px" @click="handleResetDepartment(clearFilters, confirm)">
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
                    {{ (majors.current_page - 1) * majors.per_page + index + 1 }}
                </template>
                <template v-if="column.key === 'name' || column.key === 'code'">
                    <span v-if="filters.search">
                        <template
                            v-for="(fragment, i) in text
                                .toString()
                                .split(new RegExp(`(?<=${filters.search})|(?=${filters.search})`, 'i'))" >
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
                    {{ record.department?.faculty?.name || '-' }}
                </template>

                <template v-if="column.key === 'department_id'">
                    {{ record.department?.name || '-' }}
                </template>

                <template v-if="column.key === 'actions'">
                    <a-space v-if="hasPermission(['academic.structures.edit', 'academic.structures.delete'])">
                        <BtnEdit @click="editMajor(record)" v-if="hasPermission('academic.structures.edit')" />
                        <BtnDelete @click="destroy(record.id)" v-if="hasPermission('academic.structures.delete')" />
                    </a-space>
                </template>
            </template>
        </a-table>
      <!-- Pagination -->
        <div class="flex justify-end mt-4" v-if="majors.links.length > 3">
            <a-pagination v-model:current="majors.current_page" :total="majors.total" :pageSize="majors.per_page"
                show-less-items @change="handlePageChange" />
        </div>
        <!-- Modal -->
        <a-modal :title="form.id ? t('edit_major') : t('add_major')" :open="isModalVisible" @ok="submitForm"
            @cancel="closeModal" :confirmLoading="form.processing" :okText="t('save')">
            <a-form layout="vertical">
               <a-form-item :label="t('name')" required :validate-status="form.errors.name ? 'error' : ''" :help="form.errors.name">
                    <a-input v-model:value="form.name" :placeholder="t('ph_major_name')" />
                </a-form-item>

              <a-form-item :label="t('department')" required :validate-status="form.errors.department_id ? 'error' : ''" :help="form.errors.department_id">
                    <a-select v-model:value="form.department_id" :placeholder="t('ph_select_department')" show-search
                        :filter-option="(input, option) => option.label.toLowerCase().indexOf(input.toLowerCase()) >= 0">
                        <a-select-option v-for="dep in departments" :key="dep.id" :value="dep.id" :label="dep.name">
                            {{ dep.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>
           </a-form>
        </a-modal>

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
        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            :title="t('majors_activity_log_title')"
            placement="right"
            :width="480"
            v-model:open="activityDrawer"
        >
            <Deferred data="activities">
                <template #fallback>
                    <a-skeleton active :paragraph="{ rows: 4 }" />
                </template>
                <ActivityTimeline :activities="activities" :empty-text="t('no_activity')" />
            </Deferred>
        </a-drawer>

    </AuthenticatedLayout>


    
</template>

<script setup>
    import Programs from '@/Pages/Educational/components/programs.vue'
    import PdfExporter from '@/Pages/components/PdfExporter.vue'
    import { ref, computed } from 'vue'
    import { router, useForm, Link } from '@inertiajs/vue3'
    import PageHeader from '@/Pages/components/PageHeader.vue'
    import { Modal, message } from 'ant-design-vue'
    import { useI18n } from 'vue-i18n'
    import {
            SearchOutlined,
            ControlOutlined,
        FilterOutlined,
        DeleteOutlined,
    } from '@ant-design/icons-vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
    import { Deferred } from '@inertiajs/vue3'
    import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue'
    import { usePermission } from '@/Pages/Permissions/usePermission'

    const { hasPermission } = usePermission()

    const props = defineProps({
        majors: Object,       // paginator
        departments: Array,
        faculties: Array,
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
        if (props.filters?.sort_field) params.append('sort_field', props.filters.sort_field);
        if (props.filters?.sort_order) params.append('sort_order', props.filters.sort_order);
        return `/educational/majors-export-pdf?${params.toString()}`;
    });

    const columns = computed(() => [
        {
            title: '#',
            key: 'index',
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
            title: t('name'),
            dataIndex: 'name',
            key: 'name',
            sorter: true,
            sortOrder: props.filters?.sort_field === 'name' ? props.filters.sort_order : null,
            customFilterDropdown: true,
        },
   
        {
            title: t('faculty'),
            key: 'faculty_name',
            customFilterDropdown: true,
            filteredValue: props.filters?.faculty_id ? [parseInt(props.filters.faculty_id)] : [],
        },
        {
            title: t('department'),
            dataIndex: 'department_id',
            key: 'department_id',
            customFilterDropdown: true,
            filteredValue: props.filters?.department_id ? [parseInt(props.filters.department_id)] : [],
        },
         ...(hasPermission(['academic.structures.edit', 'academic.structures.delete']) ? [{
            title: t('actions'),
            key: 'actions',
        }] : []),
    ])

    // Filter state
    const selectedFaculty = ref(props.filters?.faculty_id || null)
    const selectedDepartment = ref(props.filters?.department_id || null)

    const filteredDepartments = computed(() => {
        if (!selectedFaculty.value || !props.departments) return props.departments || []
        return props.departments.filter(d => d.faculty_id == selectedFaculty.value)
    })

    const currentDepartmentName = computed(() => {
        if (!selectedDepartment.value || !props.departments) return null
        const d = props.departments.find(item => item.id == selectedDepartment.value)
        return d ? d.name : null
    })

    const currentFacultyName = computed(() => {
        if (!selectedFaculty.value || !props.faculties) return null
        const f = props.faculties.find(item => item.id == selectedFaculty.value)
        return f ? f.name : null
    })

    // Modal state
    const isModalVisible = ref(false)
    const isDisplayModal  = ref(false)
    const activityDrawer  = ref(false)
    const trashedFilter   = ref(props.filters?.trashed === 'true')

    const handleTrashToggle = (checked) => {
        router.get(route('majors.index'), {
            ...props.filters,
            trashed: checked
        }, {
            preserveState: true,
            preserveScroll: true
        })
    }

    const form = useForm({
        id: null,
        name: '',
        department_id: null,
    })

    // -------------------- Multi-Selection Logic --------------------
    const selectedRowKeys = ref([])
    const rowSelection = computed(() => ({
        selectedRowKeys: selectedRowKeys.value,
        onChange: (keys) => {
            selectedRowKeys.value = keys
        },
    }))

    const deleteMultiple = () => {
        router.post(route('majors.batch-destroy'), {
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
            route('majors.index'),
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
            route('majors.index'),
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
            route('majors.index'),
            {
                ...props.filters,
                faculty_id: null,
                department_id: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleResetDepartment = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(
            route('majors.index'),
            {
                ...props.filters,
                department_id: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleFacultyChangeCustom = (selectedKeys, confirm) => {
        confirm();
        router.get(
            route('majors.index'),
            {
                ...props.filters,
                faculty_id: selectedKeys[0],
                department_id: null, // Reset department when faculty changes
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    // -------------------- Table handlers --------------------

    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(
            route('majors.index'),
            {
                faculty_id: tableFilters.faculty_name ? tableFilters.faculty_name[0] : props.filters?.faculty_id,
                department_id: tableFilters.department_id ? tableFilters.department_id[0] : props.filters?.department_id,
                search: props.filters?.search,
                sort_field: sorter.field,
                sort_order: sorter.order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    const handlePageChange = (page) => {
        router.get(
            route('majors.index'),
            {
                page,
                faculty_id: props.filters?.faculty_id,
                department_id: props.filters?.department_id,
                search: props.filters?.search,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    // -------------------- Modal logic --------------------

    function openModal() {
        form.reset()
        form.clearErrors()
        isModalVisible.value = true
    }

    function editMajor(record) {
        form.clearErrors()
        form.id = record.id
        form.name = record.name
        form.department_id = record.department_id
        isModalVisible.value = true
    }

    function closeModal() {
        isModalVisible.value = false
        form.reset()
        form.clearErrors()
    }

    // -------------------- CRUD --------------------

    function submitForm() {
        if (form.id) {
            form.put(route('majors.update', form.id), {
                onSuccess: () => {
                    message.success(t('msg_major_updated'))
                    closeModal()
                },
                onError: (errors) => {
                    console.error('Update Error:', errors)
                    message.error(t('msg_op_failed'))
                }
            })
        } else {
            form.post(route('majors.store'), {
                onSuccess: () => {
                    message.success(t('msg_major_added'))
                    closeModal()
                },
                onError: (errors) => {
                    console.error('Store Error:', errors)
                    message.error(t('msg_op_failed'))
                }
            })
        }
    }

    function destroy(id) {
        Modal.confirm({
            title: t('delete_major_msg'),
            okType: 'danger',
            onOk: () => {
                router.delete(route('majors.destroy', id), {
                    onSuccess: () => {
                        message.success(t('msg_major_deleted'))
                    },
                    onError: (errors) => {
                        console.error('Delete Error:', errors)
                        message.error(t('msg_op_failed'))
                    }
                })
            },
        })
    }
</script>






