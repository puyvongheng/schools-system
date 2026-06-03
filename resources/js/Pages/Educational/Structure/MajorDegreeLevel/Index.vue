<style scoped>


</style>

<template>
    <AuthenticatedLayout :header-title="t('major_degree_levels')">
        <Programs />




        <PageHeader 
            :title="t('major_degree_levels')"
            :subTitle="trashedFilter ? t('trash') : (currentFacultyName ? t('majors_in') + ' ' + currentFacultyName + (currentDepartmentName ? ` - ${currentDepartmentName}` : '') + (currentMajorName ? ` - ${currentMajorName}` : '') : t('all_major_degree_levels'))"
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
                <a-breadcrumb-item>{{ t('degree_level') }}</a-breadcrumb-item>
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

                    <BtnCreate v-if="hasPermission('academic.structures.create')" @click="openModal" />
                    
                    <a-button @click="isDisplayModal = true">
                        <template #icon><ControlOutlined /></template>
                    </a-button>

                    <BtnActivity v-if="hasPermission('system.activitylogs.view')" @click="activityDrawer = true" />
                </a-space>
            </template>
        </PageHeader>

        <!-- External filters removed as requested -->



        <!-- Table -->
       <a-table 
            :data-source="data.data" 
            :columns="columns" 
            row-key="id" 
            bordered 
            :pagination="false" 
            :row-selection="rowSelection"
            @change="handleTableChange"
        >
            <template #headerCell="{ column }">
                <span v-if="column.key === 'major_id' && filters.search" style="color: #1890ff">
                    {{ column.title }}
                </span>
            </template>

            <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                <div style="padding: 8px">
                    <!-- Major Search -->
                    <template v-if="column.key === 'major_id'">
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

                    <!-- Degree Level Filter -->
                    <template v-if="column.key === 'degree_level_id'">
                        <a-select
                            :value="selectedKeys[0]"
                            :placeholder="t('degree_level')"
                            allow-clear
                            style="width: 200px; margin-bottom: 8px; display: block"
                            @change="val => setSelectedKeys(val ? [val] : [])"
                        >
                            <a-select-option v-for="d in degreeLevels" :key="d.id" :value="d.id">
                                {{ d.name }}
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
                        <a-button size="small" style="width: 90px" @click="handleResetDegreeLevel(clearFilters, confirm)">
                            {{ t('show_all') }}
                        </a-button>
                    </template>
                </div>
            </template>

            <template #customFilterIcon="{ filtered, column }">
                <search-outlined v-if="column.key === 'major_id'" :style="{ color: filtered ? '#108ee9' : undefined }" />
                <filter-outlined v-else :style="{ color: filtered ? '#108ee9' : undefined }" />
            </template>

            <template #bodyCell="{ text, record, column, index }">
                <template v-if="column.key === 'index'">
                    {{ (data.current_page - 1) * data.per_page + index + 1 }}
                </template>

                <template v-if="column.key === 'major_id'">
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
                    <template v-else>{{ record.major?.name || '-' }}</template>
                </template>

                <template v-if="column.key === 'faculty_name'">
                    {{ record.major?.department?.faculty?.name || '-' }}
                </template>

                <template v-if="column.key === 'department_name'">
                    {{ record.major?.department?.name || '-' }}
                </template>

                <template v-if="column.key === 'degree_level_id'">
                    {{ record.degree_level?.name || '-' }}
                </template>

                <template v-if="column.key === 'actions'">
                    <a-space v-if="hasPermission(['academic.structures.edit', 'academic.structures.delete'])">
                        <BtnEdit @click="editRecord(record)" v-if="hasPermission('academic.structures.edit')" />
                        <a-popconfirm v-if="hasPermission('academic.structures.delete')" :title="t('delete_mdl_msg')" :ok-text="t('yes')" :cancel-text="t('no')"
                            @confirm="deleteRecord(record.id)">
                            <BtnDelete />
                        </a-popconfirm>
                    </a-space>
                </template>
            </template>
        </a-table>

      <!-- Pagination -->
        <div class="flex justify-end mt-4" v-if="data.links.length > 3">
            <a-pagination v-model:current="data.current_page" :total="data.total" :pageSize="data.per_page"
                show-less-items @change="handlePageChange" />
        </div>
        <!-- Modal -->
       <a-modal v-model:open="modalVisible" :title="form.id ? t('edit_major_degree_level') : t('add_major_degree_level')"
            @ok="submitForm" :confirmLoading="form.processing" :okText="t('save')">
            <a-form layout="vertical">
                <!-- Create New Major Toggle (Only on Create) -->
                <div v-if="!form.id" class="mb-4">
                    <a-checkbox v-model:checked="form.create_new_major">{{ t('create_new_major') }}</a-checkbox>
                </div>

                <!-- Existing Major Selection -->
               <a-form-item v-if="!form.create_new_major" :label="t('major')" required :validate-status="form.errors.major_id ? 'error' : ''"
                    :help="form.errors.major_id">
                    <a-select v-model:value="form.major_id" show-search :placeholder="t('ph_select_major')"
                        :filter-option="(input, option) => option.label.toLowerCase().indexOf(input.toLowerCase()) >= 0">
                        <a-select-option v-for="m in majors" :key="m.id" :value="m.id" :label="m.name">
                            {{ m.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <!-- New Major Fields -->
                <template v-else>
                    <a-form-item :label="t('new_major_name')" required :validate-status="form.errors.major_name ? 'error' : ''" :help="form.errors.major_name">
                        <a-input v-model:value="form.major_name" :placeholder="t('ph_new_major_name')" />
                    </a-form-item>

                    <a-form-item :label="t('department')" required :validate-status="form.errors.department_id ? 'error' : ''" :help="form.errors.department_id">
                        <a-select v-model:value="form.department_id" show-search :placeholder="t('ph_select_department')"
                            :filter-option="(input, option) => option.label.toLowerCase().indexOf(input.toLowerCase()) >= 0">
                            <a-select-option v-for="d in departments" :key="d.id" :value="d.id" :label="d.name">
                                {{ d.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                </template>

              <a-form-item :label="t('degree_level')" required :validate-status="form.errors.degree_level_id ? 'error' : ''"
                    :help="form.errors.degree_level_id">
                    <a-select v-model:value="form.degree_level_id" show-search :placeholder="t('ph_select_degree_level')"
                        :filter-option="(input, option) => option.label.toLowerCase().indexOf(input.toLowerCase()) >= 0">
                        <a-select-option v-for="d in degreeLevels" :key="d.id" :value="d.id" :label="d.name">
                            {{ d.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            :title="t('major_degree_levels_activity_log_title')"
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
    import { router, useForm, Link } from '@inertiajs/vue3'
    import PageHeader from '@/Pages/components/PageHeader.vue'
    import { message } from 'ant-design-vue'
    import { useI18n } from 'vue-i18n'
    import {
        PlusCircleOutlined,
        EditOutlined,
        DeleteOutlined,
        SearchOutlined,
        ControlOutlined,
        FilterOutlined,
    } from '@ant-design/icons-vue'

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
    import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue'
    import { Deferred } from '@inertiajs/vue3'
    import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue'
    import { usePermission } from '@/Pages/Permissions/usePermission'

    const { hasPermission } = usePermission()

    const props = defineProps({
        data: Object,          // paginator
        majors: Array,
        departments: Array,
        faculties: Array,
        degreeLevels: Array,
        filters: Object,
        activities: { type: Array, default: () => [] }
    })

    const { t } = useI18n()
    const searchInput = ref(null)

    const columns = computed(() => [
        {
            title: '#',
            key: 'index',
        },

        {
            title: t('major'),
            dataIndex: 'name',
            key: 'major_id',
            sorter: true,
            sortOrder: props.filters?.sort_field === 'major_id' ? props.filters.sort_order : null,
            customFilterDropdown: true,
        },
        {
            title: t('degree_level'),
            dataIndex: 'degree_level_id',
            key: 'degree_level_id',
            sorter: true,
            sortOrder: props.filters?.sort_field === 'degree_level_id' ? props.filters.sort_order : null,
            customFilterDropdown: true,
            filteredValue: props.filters?.degree_level_id ? [parseInt(props.filters.degree_level_id)] : [],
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
        
        ...(hasPermission(['academic.structures.edit', 'academic.structures.delete']) ? [{
            title: t('actions'),
            key: 'actions',
        }] : []),
    ])

    const exportPdfUrl = computed(() => {
        const params = new URLSearchParams();
        if (props.filters?.search) params.append('search', props.filters.search);
        if (props.filters?.faculty_id) params.append('faculty_id', props.filters.faculty_id);
        if (props.filters?.department_id) params.append('department_id', props.filters.department_id);
        if (props.filters?.major_id) params.append('major_id', props.filters.major_id);
        if (props.filters?.degree_level_id) params.append('degree_level_id', props.filters.degree_level_id);
        if (props.filters?.sort_field) params.append('sort_field', props.filters.sort_field);
        if (props.filters?.sort_order) params.append('sort_order', props.filters.sort_order);
        return `/educational/major-degree-levels-export-pdf?${params.toString()}`;
    });

    const selectedFaculty = ref(props.filters?.faculty_id || null)
    const selectedDepartment = ref(props.filters?.department_id || null)
    const selectedMajor = ref(props.filters?.major_id || null)
    const selectedDegreeLevel = ref(props.filters?.degree_level_id || null)

    const filteredDepartments = computed(() => {
        if (!selectedFaculty.value) return props.departments
        return props.departments.filter(d => d.faculty_id == selectedFaculty.value)
    })

    const filteredMajors = computed(() => {
        let list = props.majors
        if (selectedDepartment.value) {
            list = list.filter(m => m.department_id == selectedDepartment.value)
        } else if (selectedFaculty.value) {
            const depIds = filteredDepartments.value.map(d => d.id)
            list = list.filter(m => depIds.includes(m.department_id))
        }
        return list
    })

    const currentFacultyName = computed(() => {
        if (!selectedFaculty.value) return null
        const f = props.faculties.find(item => item.id == selectedFaculty.value)
        return f ? f.name : null
    })

    const currentDepartmentName = computed(() => {
        if (!selectedDepartment.value) return null
        const d = props.departments.find(item => item.id == selectedDepartment.value)
        return d ? d.name : null
    })

    const currentMajorName = computed(() => {
        if (!selectedMajor.value) return null
        const m = props.majors.find(item => item.id == selectedMajor.value)
        return m ? m.name : null
    })

    const modalVisible = ref(false)
    const isDisplayModal  = ref(false)
    const activityDrawer  = ref(false)
    const trashedFilter   = ref(props.filters?.trashed === 'true')

    const handleTrashToggle = (checked) => {
        router.get(route('major-degree-levels.index'), {
            ...props.filters,
            trashed: checked
        }, {
            preserveState: true,
            preserveScroll: true
        })
    }

    const form = useForm({
        id: null,
        major_id: null,
        degree_level_id: null,
        // Fields for creating new major
        create_new_major: false,
        major_name: '',
        department_id: null,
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
        router.post(route('major-degree-levels.batch-destroy'), {
            ids: selectedRowKeys.value
        }, {
            onSuccess: () => {
                message.success(t('msg_multi_deleted'))
                selectedRowKeys.value = []
            },
            onError: () => message.error(t('msg_op_failed'))
        })
    }


    // ---------------- Table logic ----------------

    const handleSearch = (selectedKeys, confirm, dataIndex) => {
        confirm();
        router.get(
            route('major-degree-levels.index'),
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
            route('major-degree-levels.index'),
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
            route('major-degree-levels.index'),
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
            route('major-degree-levels.index'),
            {
                ...props.filters,
                department_id: null,
                major_id: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleResetDegreeLevel = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(
            route('major-degree-levels.index'),
            {
                ...props.filters,
                degree_level_id: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleFacultyChangeCustom = (selectedKeys, confirm) => {
        confirm();
        router.get(
            route('major-degree-levels.index'),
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
            route('major-degree-levels.index'),
            {
                ...props.filters,
                department_id: selectedKeys[0],
                major_id: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    // ---------------- Table logic ----------------

    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(
            route('major-degree-levels.index'),
            {
                faculty_id: tableFilters.faculty_name ? tableFilters.faculty_name[0] : props.filters?.faculty_id,
                department_id: tableFilters.department_name ? tableFilters.department_name[0] : props.filters?.department_id,
                degree_level_id: tableFilters.degree_level_id ? tableFilters.degree_level_id[0] : props.filters?.degree_level_id,
                search: props.filters?.search,
                sort_field: sorter.field,
                sort_order: sorter.order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    const handlePageChange = (page) => {
        router.get(
            route('major-degree-levels.index'),
            {
                page,
                faculty_id: props.filters?.faculty_id,
                department_id: props.filters?.department_id,
                major_id: props.filters?.major_id,
                degree_level_id: props.filters?.degree_level_id,
                search: props.filters?.search,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    // ---------------- Modal & CRUD ----------------

    const openModal = () => {
        form.reset()
        form.clearErrors()
        modalVisible.value = true
    }

    const editRecord = (record) => {
        form.clearErrors()
        form.reset() // Reset to defaults
        form.id = record.id
        form.major_id = record.major_id
        form.degree_level_id = record.degree_level_id
        modalVisible.value = true
    }

    const closeModal = () => {
        modalVisible.value = false
        form.reset()
        form.clearErrors()
    }

    const submitForm = () => {
        if (form.id) {
            form.put(route('major-degree-levels.update', form.id), {
                onSuccess: () => {
                    message.success(t('msg_mdl_updated'))
                    closeModal()
                },
                onError: (errors) => {
                    console.error('Update Error:', errors)
                    message.error(t('msg_op_failed'))
                }
            })
        } else {
            form.post(route('major-degree-levels.store'), {
                onSuccess: () => {
                    message.success(t('msg_mdl_added'))
                    closeModal()
                },
                onError: (errors) => {
                    console.error('Store Error:', errors)
                    message.error(t('msg_op_failed'))
                }
            })
        }
    }

    const deleteRecord = (id) => {
        router.delete(route('major-degree-levels.destroy', id), {
            onSuccess: () => {
                message.success(t('msg_mdl_deleted'))
            },
            onError: (errors) => {
                console.error('Delete Error:', errors)
                message.error(t('msg_op_failed'))
            }
        })
    }
</script>







