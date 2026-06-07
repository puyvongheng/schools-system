
<template>
    <AuthenticatedLayout>

        <Programs/>

        <!-- ── TOOLBAR ── -->
        <PageHeader
            :title="t('academic_years')"
            :subTitle="trashedFilter ? t('trash') : ''"
        >
            <template #extra>
                <a-space>
                    <a-popconfirm
                        v-if="selectedRowKeys.length > 0 && hasPermission('academic.academic_years.delete')"
                        :title="t('delete_multiple_confirm')"
                        @confirm="deleteMultiple"
                    >
                        <a-button type="primary" danger>
                            <template #icon><DeleteOutlined /></template>
                            {{ t('delete_selected') }} ({{ selectedRowKeys.length }})
                        </a-button>
                    </a-popconfirm>

                    <BtnCreate @click="openModal()" v-if="hasPermission('academic.academic_years.create')" />

                    <!-- <a-button @click="isDisplayModal = true">
                        <template #icon><ControlOutlined /></template>
                    </a-button> -->

                    <BtnActivity v-if="hasPermission('system.activitylogs.view')" @click="activityDrawer = true" />
                </a-space>
            </template>
        </PageHeader>

        <!-- ── TABLE ── -->
        <a-table
            :dataSource="academicYears.data"
            :columns="columns"
            :pagination="false"
            rowKey="id"
            :loading="isLoading"
            :row-selection="rowSelection"
            @change="handleTableChange"
            :scroll="{ x: 'max-content' }"
        >
            <template #headerCell="{ column }">
                <span v-if="(column.key === 'name' || column.key === 'generations') && filters.search" style="color: #1890ff">
                    {{ column.title }}
                </span>
            </template>

            <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                <div style="padding: 8px">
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
                </div>
            </template>

            <template #customFilterIcon="{ filtered, column }">
                <search-outlined v-if="column.key === 'name' || column.key === 'generations'" :style="{ color: filtered ? '#108ee9' : undefined }" />
                <filter-outlined v-else :style="{ color: filtered ? '#108ee9' : undefined }" />
            </template>

            <template #bodyCell="{ text, record, column, index }">
                <template v-if="column.key === 'index'">
                    {{ (academicYears.current_page - 1) * academicYears.per_page + index + 1 }}
                </template>

                <template v-if="column.key === 'name_start'">
                    <span class="font-bold text-blue-600">{{ record.name.split('-')[0] }}</span>
                </template>

                <template v-if="column.key === 'name_end'">
                    <span class="font-bold text-indigo-600">{{ record.name.split('-')[1] || '-' }}</span>
                </template>

                <template v-if="column.key === 'generations'">
                    <a-tag color="cyan">{{ text }}</a-tag>
                </template>

                <template v-if="column.key === 'start_date'">
                    {{ record.start_date ? dayjs(record.start_date).format('DD/MM/YYYY') : '-' }}
                </template>

                <template v-if="column.key === 'end_date'">
                    {{ record.end_date ? dayjs(record.end_date).format('DD/MM/YYYY') : '-' }}
                </template>

                <template v-if="column.key === 'expiry'">
                    <a-tag color="orange">
                        {{ 30 - dayjs().diff(dayjs(record.deleted_at), 'day') }} {{ t('days_left') }}
                    </a-tag>
                </template>

                <template v-if="column.key === 'status'">
                    <a-switch
                        :checked="record.status === true"
                        :loading="statusLoadingId === record.id"
                        :disabled="statusLoadingId === record.id || !hasPermission('academic.academic_years.edit')"
                        @change="(checked) => toggleStatus(record, checked)"
                    />
                </template>

                <template v-if="column.key === 'actions'">
                    <a-space>
                        <template v-if="record.deleted_at">
                            <a-tooltip :title="t('restore')" v-if="hasPermission('academic.academic_years.delete')">
                                <a-button type="primary" size="small" @click="restore(record.id)" :loading="restoreLoadingId === record.id">
                                    <template #icon><UndoOutlined /></template>
                                </a-button>
                            </a-tooltip>
                            <a-popconfirm
                                v-if="hasPermission('academic.academic_years.delete')"
                                :title="t('delete_permanent_msg')"
                                :ok-text="t('delete_permanent')"
                                :cancel-text="t('no')"
                                @confirm="destroy(record.id)"
                            >
                                <BtnDelete />
                            </a-popconfirm>
                        </template>
                        <template v-else>
                            <BtnEdit @click="editAcademicYear(record)" v-if="hasPermission('academic.academic_years.edit')" />
                            <a-popconfirm
                                v-if="hasPermission('academic.academic_years.delete')"
                                :title="t('move_trash_msg')"
                                :ok-text="t('move_trash')"
                                :cancel-text="t('no')"
                                @confirm="destroy(record.id)"
                            >
                                <BtnDelete />
                            </a-popconfirm>
                        </template>
                    </a-space>
                </template>
            </template>
        </a-table>

        <!-- ── PAGINATION ── -->
        <div class="flex justify-end mt-4" v-if="academicYears.links.length > 3">
            <a-pagination
                v-model:current="academicYears.current_page"
                :total="academicYears.total"
                :pageSize="academicYears.per_page"
                show-less-items
                @change="handlePageChange"
            />
        </div>

        <!-- ── MODAL: Create / Edit ── -->
        <a-modal
            :title="isEditing ? t('edit_academic_year') : t('add_academic_year')"
            v-model:open="isModalVisible"
            @ok="submitForm"
            @cancel="closeModal"
            :confirmLoading="form.processing"
            :okText="t('save')"
        >
            <a-form layout="vertical">
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item :label="t('name') + ' (' + t('start') + ')'" required v-bind="validate('name')">
                            <a-input-number v-model:value="form.startYear" :placeholder="'2024'" style="width: 100%" @change="updateNameFromYears" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('name') + ' (' + t('end') + ')'" required v-bind="validate('name')">
                            <a-input-number v-model:value="form.endYear" :placeholder="'2025'" style="width: 100%" @change="updateNameFromYears" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('generation')" required v-bind="validate('generations')">
                            <a-input v-model:value="form.generations" :placeholder="t('ph_gen')" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="24">
                        <a-row :gutter="16">
                            <a-col :span="12">
                                <a-form-item :label="t('start_date')" required v-bind="validate('start_date')">
                                    <a-date-picker v-model:value="form.start_date" style="width: 100%" value-format="YYYY-MM-DD" />
                                </a-form-item>
                            </a-col>
                            <a-col :span="12">
                                <a-form-item :label="t('end_date')" required v-bind="validate('end_date')">
                                    <a-date-picker v-model:value="form.end_date" style="width: 100%" value-format="YYYY-MM-DD" />
                                </a-form-item>
                            </a-col>
                        </a-row>
                    </a-col>
                </a-row>
            </a-form>
        </a-modal>

        <!-- ── MODAL: Display Settings ── -->
        <a-modal
            :title="t('settings')"
            v-model:open="isDisplayModal"
            :footer="null"
        >
            <a-space direction="vertical" :size="16" style="width: 100%">

                
                <PdfExporter :pdfUrl="exportXlsUrl" :show-drawer="false">
                    <template #button-label><span>Excel</span></template>
                </PdfExporter>

                <PdfExporter :pdfUrl="exportCsvUrl" :show-drawer="false">
                    <template #button-label><span>CSV</span></template>
                </PdfExporter>
                              <PdfExporter :pdfUrl="exportPdfUrl">
                    <template #button-label><span>PDF</span></template>
                </PdfExporter>
                <a-upload
                    v-if="hasPermission('academic.academic_years.create')"
                    name="file"
                    :show-upload-list="false"
                    :customRequest="handleImport"
                    accept=".csv"
                >
                    <a-button type="dashed">
                        <template #icon><UploadOutlined /></template>
                        {{ t('import_csv') }}
                    </a-button>
                </a-upload>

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
            :title="t('ay_activity_log_title')"
            placement="right"
 width="min(100vw, 900px)"            v-model:open="activityDrawer"
        >
            <ActivityTimeline :activities="activities" :empty-text="t('no_activity')" />
        </a-drawer>

    </AuthenticatedLayout>
</template>




<script setup>
    import AcademicYears from '@/Pages/Educational/components/academicyears.vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import PageHeader from '@/Pages/components/PageHeader.vue'
    import { Head, useForm, router } from '@inertiajs/vue3'
    import { ref, computed, onMounted, onUnmounted } from 'vue'
    import { message } from 'ant-design-vue'
    import { useI18n } from 'vue-i18n'
    import {
        SearchOutlined,
        UploadOutlined,
        UndoOutlined,
        ControlOutlined,
        FilterOutlined,
        DeleteOutlined,
    } from '@ant-design/icons-vue'
    import dayjs from 'dayjs'

    import Programs from '@/Pages/Educational/components/programs.vue'

    import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue'
    import PdfExporter from '@/Pages/components/PdfExporter.vue'
    import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue'
    import { usePermission } from '@/Pages/Permissions/usePermission';
    
    const { hasPermission } = usePermission();
    const { t } = useI18n()
    const searchInput = ref(null)

    const columns = computed(() => [
        {
            title: '#',
            key: 'index',
            width: '60px',
        },
        {
            title: t('name') + ' (' + t('start') + ')',
            key: 'name_start',
            sorter: (a, b) => a.name.split('-')[0].localeCompare(b.name.split('-')[0]),
        },
        {
            title: t('name') + ' (' + t('end') + ')',
            key: 'name_end',
            sorter: (a, b) => a.name.split('-')[1]?.localeCompare(b.name.split('-')[1]),
        },
        {
            title: t('generation'),
            dataIndex: 'generations',
            key: 'generations',
            sorter: true,
            sortOrder: props.filters?.sort_field === 'generations' ? props.filters.sort_order : null,
            customFilterDropdown: true,
        },
        {
            title: t('start_date'),
            key: 'start_date',
            sorter: true,
            sortOrder: props.filters?.sort_field === 'start_date' ? props.filters.sort_order : null,
        },
        {
            title: t('end_date'),
            key: 'end_date',
            sorter: true,
            sortOrder: props.filters?.sort_field === 'end_date' ? props.filters.sort_order : null,
        },

        ...(trashedFilter.value ? [{
            title: t('expires_in'),
            key: 'expiry',
        }] : []),
        ...(hasPermission('academic.academic_years.edit') ? [{
            title: t('status'),
            key: 'status',
            align: 'center',
        }] : []),
        ...(hasPermission(['academic.academic_years.edit', 'academic.academic_years.delete']) ? [{
            title: t('actions'),
            key: 'actions',
            align: 'right',
        }] : []),

        
    ])

    // ── Props ──────────────────────────────────────────────────
    const props = defineProps({
        academicYears: Object,
        filters: Object,
        activities: { type: Array, default: () => [] },
    })

    // ── State ──────────────────────────────────────────────────
    const isModalVisible  = ref(false)
    const isEditing       = ref(false)
    const currentId       = ref(null)
    const isLoading       = ref(false)
    const statusLoadingId = ref(null)
    const restoreLoadingId= ref(null)
    const activityDrawer  = ref(false)
    const isDisplayModal  = ref(false)

    const trashedFilter = ref(props.filters?.trashed === 'true')
    const searchForm    = ref({ search: props.filters?.search || '' })

    const sortState = ref({
        field: props.filters?.sort_field || null,
        order: props.filters?.sort_order || null,
    })

    const form = useForm({
        name: '',
        startYear: null,
        endYear: null,
        generations: '',
        start_date: null,
        end_date: null,
    })

    // ── Global Keyboard Shortcuts ──────────────────────────────
    const handleGlobalShortcuts = (e) => {
        // Shift + N: Open Create Modal
        if (e.shiftKey && (e.key === 'N' || e.key === 'n')) {
            const isTyping = document.activeElement.tagName === 'INPUT' || 
                           document.activeElement.tagName === 'TEXTAREA' || 
                           document.activeElement.isContentEditable;
                           
            if (!isTyping) {
                e.preventDefault();
                if (hasPermission('academic.academic_years.create')) {
                    openModal();
                }
            }
        }
        
        // Ctrl + A: Toggle Select All Rows
        if ((e.ctrlKey || e.metaKey) && e.key === 'a') {
            const isTyping = document.activeElement.tagName === 'INPUT' || 
                           document.activeElement.tagName === 'TEXTAREA' || 
                           document.activeElement.isContentEditable;
                           
            if (!isTyping) {
                e.preventDefault();
                const allIds = props.academicYears.data.map(item => item.id);
                
                if (selectedRowKeys.value.length === allIds.length) {
                    selectedRowKeys.value = [];
                    message.info(t('selection_cleared') || 'Selection cleared');
                } else {
                    selectedRowKeys.value = allIds;
                    message.info(t('all_rows_selected') || 'All rows selected');
                }
            }
        }


        // Ctrl + S: Save / Submit Form
        if ((e.ctrlKey || e.metaKey) && e.key === 's') {
            e.preventDefault();
            if (isModalVisible.value) {
                submitForm();
            }
        }

        // Ctrl + L: Toggle Activity Drawer (Log)
        if ((e.ctrlKey || e.metaKey) && e.key === 'l') {
            e.preventDefault();
            activityDrawer.value = !activityDrawer.value;
        }
    };

    onMounted(() => {
        window.addEventListener('keydown', handleGlobalShortcuts);
    });

    onUnmounted(() => {
        window.removeEventListener('keydown', handleGlobalShortcuts);
    });

    // -------------------- Multi-Selection Logic --------------------
    const selectedRowKeys = ref([])
    const rowSelection = computed(() => ({
        selectedRowKeys: selectedRowKeys.value,
        onChange: (keys) => {
            selectedRowKeys.value = keys
        },
    }))

    const deleteMultiple = () => {
        router.post(route('academic-years.batch-destroy'), {
            ids: selectedRowKeys.value
        }, {
            onSuccess: () => {
                message.success(t('msg_multi_deleted'))
                selectedRowKeys.value = []
            },
            onError: () => message.error(t('msg_op_failed'))
        })
    }

    const updateNameFromYears = () => {
        if (form.startYear && form.endYear) {
            form.name = `${form.startYear}-${form.endYear}`
        } else if (form.startYear) {
            form.name = `${form.startYear}`
        }
    }

    // ── Export URLs ────────────────────────────────────────────
    const getCleanQueryString = () => {
        const params = new URLSearchParams()
        if (searchForm.value.search) params.append('search', searchForm.value.search)
        if (sortState.value.field) {
            params.append('sort_field', sortState.value.field)
            params.append('sort_order', sortState.value.order)
        }
        return params.toString()
    }

    const exportPdfUrl = computed(() => `/academic-years/export/pdf?${getCleanQueryString()}`)
    const exportXlsUrl = computed(() => `/academic-years/export/excle?${getCleanQueryString()}`)
    const exportCsvUrl = computed(() => `/academic-years/export/csv?${getCleanQueryString()}`)


    // ── Watchers ───────────────────────────────────────────────
    const handleSearch = (selectedKeys, confirm, dataIndex) => {
        confirm();
        router.get(
            route('academic-years.index'),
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
            route('academic-years.index'),
            {
                ...props.filters,
                search: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    // ── Handlers ───────────────────────────────────────────────
    const handleTrashToggle = (checked) => {
        isLoading.value = true
        router.get(route('academic-years.index'), {
            search: searchForm.value.search,
            trashed: checked
        }, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => isLoading.value = false
        })
    }

    const handlePageChange = (page) => {
        isLoading.value = true
        router.get(route('academic-years.index'), {
            page: page,
            search: searchForm.value.search,
            sort_field: sortState.value.field,
            sort_order: sortState.value.order,
        }, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => isLoading.value = false
        })
    }

    const handleTableChange = (pagination, filters, sorter) => {
        sortState.value.field = sorter.field
        sortState.value.order = sorter.order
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

    const handleImport = ({ file }) => {
        const formData = new FormData()
        formData.append('file', file)
        isLoading.value = true
        router.post(route('academic-years.import'), formData, {
            forceFormData: true,
            onSuccess: () => message.success(t('msg_import_success')),
            onError: (err) => message.error(Object.values(err)[0] || t('msg_import_failed')),
            onFinish: () => isLoading.value = false
        })
    }

    // ── Modal ──────────────────────────────────────────────────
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
        form.name        = record.name
        
        const years = record.name.split('-')
        form.startYear = years[0] ? parseInt(years[0]) : null
        form.endYear = years[1] ? parseInt(years[1]) : null

        form.generations = record.generations
        form.start_date  = record.start_date
        form.end_date    = record.end_date
        isModalVisible.value = true
    }

    const closeModal = () => {
        isModalVisible.value = false
        form.reset()
    }

    const submitForm = () => {
        const options = {
            onSuccess: () => {
                message.success(isEditing.value ? t('msg_update_success') : t('msg_create_success'))
                closeModal()
            },
            onError: () => message.error(t('msg_val_error'))
        }

        if (isEditing.value) {
            form.put(route('academic-years.update', currentId.value), options)
        } else {
            form.post(route('academic-years.store'), options)
        }
    }

    // ── CRUD ───────────────────────────────────────────────────
    const destroy = (id) => {
        router.delete(route('academic-years.destroy', id), {
            onSuccess: (page) => message.success(page.props.flash.success || t('msg_action_success')),
            onError: (err) => message.error(Object.values(err)[0] || t('msg_op_failed'))
        })
    }

    const restore = (id) => {
        restoreLoadingId.value = id
        router.post(route('academic-years.restore', id), {}, {
            onSuccess: () => message.success(t('msg_restore_success')),
            onError:   () => message.error(t('msg_restore_failed')),
            onFinish:  () => restoreLoadingId.value = null
        })
    }

    const toggleStatus = (record, checked) => {
        statusLoadingId.value = record.id
        router.patch(
            route('academic-years.update-status', record.id),
            { status: checked },
            {
                preserveScroll: true,
                onSuccess: () => message.success(t('msg_status_updated')),
                onError:   () => message.error(t('msg_status_failed')),
                onFinish:  () => statusLoadingId.value = null
            }
        )
    }

    // ── Validation helper ──────────────────────────────────────
    const validate = (field) => ({
        help: form.errors[field],
        validateStatus: form.errors[field] ? 'error' : ''
    })
</script>






