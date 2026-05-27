<style scoped>


</style>

<template>
    <AuthenticatedLayout :header-title="t('departments')">
        <Programs />
        <Head :title="t('departments')" />
        
        <PageHeader 
            :title="t('departments')"
            :subTitle="trashedFilter ? t('trash') : (currentFacultyName ? t('departments_in') + ' ' + currentFacultyName : t('all_departments'))"
        >
            <template #breadcrumb>
                <a-breadcrumb>
                    <a-breadcrumb-item>
                        <Link :href="route('faculties.index')">{{ t('faculties') }}</Link>
                    </a-breadcrumb-item>
                    <a-breadcrumb-item v-if="currentFacultyName">
                        {{ currentFacultyName }}
                    </a-breadcrumb-item>
                    <a-breadcrumb-item>{{ t('departments') }}</a-breadcrumb-item>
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
            :data-source="departments.data" 
            :columns="columns" 
            row-key="id" 
            bordered 
            :pagination="false" 
            :row-selection="rowSelection"
            @change="handleTableChange"
        >
            <template #headerCell="{ column }">
                <span v-if="column.key === 'name' && filters.search" style="color: #1890ff">{{ t('name') }}</span>
            </template>

            <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                <div style="padding: 8px">
                    <!-- Name Search Dropdown -->
                    <template v-if="column.key === 'name'">
                        <a-input
                            ref="searchInput"
                            :placeholder="`Search ${column.dataIndex}`"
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

                    <!-- Faculty Select Dropdown -->
                    <template v-if="column.key === 'faculty_id'">
                        <a-select
                            :value="selectedKeys[0]"
                            :placeholder="t('filter_faculty')"
                            allow-clear
                            style="width: 200px; margin-bottom: 8px; display: block"
                            @change="val => setSelectedKeys(val ? [val] : [])"
                        >
                            <a-select-option v-for="faculty in faculties" :key="faculty.id" :value="faculty.id">
                                {{ faculty.name }}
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
                <search-outlined v-if="column.key === 'name'" :style="{ color: filtered ? '#108ee9' : undefined }" />
                <filter-outlined v-else :style="{ color: filtered ? '#108ee9' : undefined }" />
            </template>

            <template #bodyCell="{ text, record, column, index }">
                <template v-if="column.key === 'index'">
                    {{ (departments.current_page - 1) * departments.per_page + index + 1 }}
                </template>

                <template v-if="column.key === 'name'">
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

                <template v-if="column.key === 'actions'">
                    <a-space v-if="hasPermission(['academic.structures.edit', 'academic.structures.delete'])">
                        <BtnEdit @click="editDepartment(record)" v-if="hasPermission('academic.structures.edit')" />
                        <BtnDelete @click="deleteDepartment(record.id)" v-if="hasPermission('academic.structures.delete')" />
                    </a-space>
                </template>
            </template>
        </a-table>

      <!-- Pagination -->
        <div class="flex justify-end mt-4" v-if="departments.links.length > 3">
            <a-pagination v-model:current="departments.current_page" :total="departments.total"
                :pageSize="departments.per_page" show-less-items @change="handlePageChange" />
        </div>
        <!-- Modal -->
        <a-modal :title="form.id ? t('edit_department') : t('add_department')" :open="isModalVisible" @ok="submitForm"
            @cancel="closeModal" :confirmLoading="form.processing" :okText="t('save')">
            <a-form layout="vertical">
                <a-form-item :label="t('name')" :validate-status="form.errors.name ? 'error' : ''" :help="form.errors.name">
                    <a-input v-model:value="form.name" :placeholder="t('ph_department_name')" />
                </a-form-item>

                <a-form-item :label="t('faculty')" :validate-status="form.errors.faculty_id ? 'error' : ''" :help="form.errors.faculty_id">
                    <a-select v-model:value="form.faculty_id" :placeholder="t('ph_select_faculty')" show-search
                        :filter-option="(input, option) => option.label.toLowerCase().indexOf(input.toLowerCase()) >= 0">
                        <a-select-option v-for="faculty in faculties" :key="faculty.id" :value="faculty.id" :label="faculty.name">
                            {{ faculty.name }}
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
            :title="t('departments_activity_log_title')"
            placement="right"
 width="min(100vw, 900px)"            v-model:open="activityDrawer"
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
    import { router, useForm, Link, Head } from '@inertiajs/vue3'
    import PageHeader from '@/Pages/components/PageHeader.vue'
    import { message, Modal } from 'ant-design-vue'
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
    import { Deferred } from '@inertiajs/vue3'
    import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue'
    import { usePermission } from '@/Pages/Permissions/usePermission'

    const { hasPermission } = usePermission()

    const props = defineProps({
        departments: Object, // paginator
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
        if (props.filters?.sort_field) params.append('sort_field', props.filters.sort_field);
        if (props.filters?.sort_order) params.append('sort_order', props.filters.sort_order);
        return `/educational/departments-export-pdf?${params.toString()}`;
    });

    const columns = computed(() => [
        {
            title: '#',
            key: 'index',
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
            dataIndex: 'faculty_id',
            key: 'faculty_id',
            customFilterDropdown: true,
            filterMultiple: false,
            filteredValue: props.filters?.faculty_id ? [parseInt(props.filters.faculty_id)] : [],
        },
         ...(hasPermission(['academic.structures.edit', 'academic.structures.delete']) ? [{
            title: t('actions'),
            key: 'actions',
        }] : []),
    ])

    const currentFacultyName = computed(() => {
        if (!props.filters?.faculty_id) return null
        const f = props.faculties.find(item => item.id == props.filters.faculty_id)
        return f ? f.name : null
    })

    // Modal state
    const isModalVisible = ref(false)
    const isDisplayModal  = ref(false)
    const activityDrawer  = ref(false)
    const trashedFilter   = ref(props.filters?.trashed === 'true')

    const handleTrashToggle = (checked) => {
        router.get(route('departments.index'), {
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
        faculty_id: null,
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
        router.post(route('departments.batch-destroy'), {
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
            route('departments.index'),
            {
                ...props.filters,
                search: selectedKeys[0],
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        );
    };

    const handleReset = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(
            route('departments.index'),
            {
                ...props.filters,
                search: null,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        );
    };

    const handleResetFaculty = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(
            route('departments.index'),
            {
                ...props.filters,
                faculty_id: null,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        );
    };

    // -------------------- Table handlers --------------------

    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(
            route('departments.index'),
            {
                faculty_id: tableFilters.faculty_id ? tableFilters.faculty_id[0] : props.filters?.faculty_id,
                search: props.filters?.search,
                sort_field: sorter.field,
                sort_order: sorter.order,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        )
    }

    const handlePageChange = (page) => {
        router.get(
            route('departments.index'),
            {
                page,
                faculty_id: props.filters?.faculty_id,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        )
    }

    // -------------------- Modal logic --------------------

    function openModal() {
        form.reset()
        form.clearErrors()
        isModalVisible.value = true
    }

    function editDepartment(record) {
        form.clearErrors()
        form.id = record.id
        form.name = record.name
        form.faculty_id = record.faculty_id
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
            form.put(route('departments.update', form.id), {
                onSuccess: () => {
                    message.success(t('msg_department_updated'))
                    closeModal()
                },
                onError: (errors) => {
                    console.error('Update Error:', errors)
                    message.error(t('msg_op_failed'))
                }
            })
        } else {
            form.post(route('departments.store'), {
                onSuccess: () => {
                    message.success(t('msg_department_added'))
                    closeModal()
                },
                onError: (errors) => {
                    console.error('Store Error:', errors)
                    message.error(t('msg_op_failed'))
                }
            })
        }
    }

    function deleteDepartment(id) {
        Modal.confirm({
            title: t('delete_department_msg'),
            okType: 'danger',
            onOk: () => {
                router.delete(route('departments.destroy', id), {
                    onSuccess: () => {
                        message.success(t('msg_department_deleted'))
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







