
<template>
    <AuthenticatedLayout>
        <Programs/>

        <PageHeader 
            :title="t('semester')"
            :subTitle="trashedFilter ? t('trash') : ''"
        >
            <template #extra>
                <a-space>
                    <a-popconfirm
                        v-if="selectedRowKeys.length > 0 && hasPermission('delete_semesters')"
                        :title="t('delete_multiple_confirm')"
                        @confirm="deleteMultiple"
                    >
                        <a-button type="primary" danger>
                            <template #icon><DeleteOutlined /></template>
                            {{ t('delete_selected') }} ({{ selectedRowKeys.length }})
                        </a-button>
                    </a-popconfirm>

                    <BtnCreate @click="openModal()" v-if="hasPermission('create_semesters')" />
                    
                    <a-button @click="isDisplayModal = true">
                        <template #icon><ControlOutlined /></template>
                    </a-button>

                    <BtnActivity @click="activityDrawer = true" />
                </a-space>
            </template>
        </PageHeader>
        <!-- TABLE -->
        <a-table 
            :dataSource="semesters.data" 
            :columns="columns" 
            :pagination="false" 
            rowKey="id" 
            :loading="isLoading"
            :row-selection="rowSelection"
            :scroll="{ x: 'max-content' }"
            @change="handleTableChange"
        >

            <template #headerCell="{ column }">
                <span v-if="column.key === 'name' && filters.search" style="color: #1890ff">
                    {{ column.title }}
                </span>
            </template>

            <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                <div style="padding: 8px">
                    <!-- Search Input for Name -->
                    <template v-if="column.key === 'name'">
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
                                {{ t('search') }}
                        </a-button>
                        <a-button size="small" style="width: 90px" @click="handleReset(clearFilters, confirm)">
                                {{ t('reset') }}
                        </a-button>
                    </template>

                    <!-- Academic Year Filter -->
                    <template v-if="column.key === 'academic_year_id'">
                        <a-select
                            :value="selectedKeys[0]"
                            :placeholder="t('filter_academic_year')"
                            allow-clear
                            style="width: 200px; margin-bottom: 8px; display: block"
                            @change="val => setSelectedKeys(val ? [val] : [])"
                        >
                            <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                                {{ year.name }}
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
                        <a-button size="small" style="width: 90px" @click="handleResetYear(clearFilters, confirm)">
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
                    {{ (semesters.current_page - 1) * semesters.per_page + index + 1 }}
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

                <template v-if="column.key === 'academic_year_id'">
                    {{ record.academic_year?.name ?? '-' }}
                </template>

                <template v-if="column.key === 'start_date'">
                    {{ record.start_date ? dayjs(record.start_date).format('DD/MM/YYYY') : '-' }}
                </template>

                <template v-if="column.key === 'end_date'">
                    {{ record.end_date ? dayjs(record.end_date).format('DD/MM/YYYY') : '-' }}
                </template>

                <template v-if="column.key === 'status'">
                    <a-switch :checked="record.status === true" :loading="statusLoadingId === record.id"
                        :disabled="statusLoadingId === record.id || !hasPermission('edit_semesters')" @change="(checked) => toggleStatus(record, checked)" />
                </template>

                <template v-if="column.key === 'expiry'">
                    <a-tag color="orange">
                        {{ 30 - dayjs().diff(dayjs(record.deleted_at), 'day') }} {{ t('days_left') }}
                    </a-tag>
                </template>

                <template v-if="column.key === 'actions'">
                    <a-space>
                        <template v-if="record.deleted_at">
                            <a-tooltip :title="t('restore')" v-if="hasPermission('delete_semesters')">
                                <a-button type="primary" size="small" @click="restore(record.id)" :loading="restoreLoadingId === record.id">
                                    <template #icon><UndoOutlined /></template>
                                </a-button>
                            </a-tooltip>
                            <a-popconfirm
                                v-if="hasPermission('delete_semesters')"
                                :title="t('delete_permanent_msg')"
                                @confirm="deleteSemester(record.id)"
                            >
                                <BtnDelete />
                            </a-popconfirm>
                        </template>
                        <template v-else>
                            <BtnEdit @click="openModal(record)" v-if="hasPermission('edit_semesters')" />
                            <a-popconfirm v-if="hasPermission('delete_semesters')" :title="t('delete_semester_msg')" @confirm="deleteSemester(record.id)">
                                <BtnDelete />
                            </a-popconfirm>
                        </template>
                    </a-space>
                </template>
            </template>
        </a-table>

        <!-- PAGINATION -->
        <div class="flex justify-end mt-4" v-if="semesters.links.length > 3">
            <a-pagination v-model:current="semesters.current_page" :total="semesters.total"
                :pageSize="semesters.per_page" show-less-items @change="handlePageChange" />
        </div>

        <!-- MODAL -->
        <a-modal v-model:open="showModal" :title="isEditing ? t('edit_semester') : t('add_semester')" @ok="submitForm"
            :confirmLoading="form.processing" :ok-text="t('save')">
            <a-form layout="vertical">

                <a-row  :gutter="16" >

                                        <a-col :span="12">

                <a-form-item :label="t('name')" required v-bind="validate('name')">
                    <a-input v-model:value="form.name" :placeholder="t('ph_semester')" />
                </a-form-item>
                </a-col>

                                    <a-col :span="12">

                <a-form-item :label="t('academic_year')" required v-bind="validate('academic_year_id')">
                    <a-select v-model:value="form.academic_year_id" >
                        <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                            {{ year.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>
                                </a-col>


                 <a-col :span="24">

                <a-row :gutter="16">
                    <a-col :lg="12">
                        <a-form-item :label="t('start_date')" v-bind="validate('start_date')">
                            <a-date-picker v-model:value="form.start_date" value-format="YYYY-MM-DD" style="width: 100%"/>
                        </a-form-item>
                    </a-col>
                    <a-col :lg="12">
                        <a-form-item :label="t('end_date')" v-bind="validate('end_date')">
                            <a-date-picker v-model:value="form.end_date" value-format="YYYY-MM-DD" style="width: 100%"/>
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
                    v-if="hasPermission('create_semesters')"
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
            :title="t('se_activity_log_title')"
            placement="right"
 width="min(100vw, 900px)"   v-model:open="activityDrawer"
        >
            <ActivityTimeline :activities="activities" :empty-text="t('no_activity')" />
        </a-drawer>

    </AuthenticatedLayout>
</template>

<script setup>
    import AcademicYears from '@/Pages/Educational/components/academicyears.vue'
    import { ref, watch, computed } from 'vue'
    import { useForm, router } from '@inertiajs/vue3'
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
    import { debounce } from 'lodash'
    import dayjs from 'dayjs'

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import PageHeader from '@/Pages/components/PageHeader.vue'
    import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue'
    import PdfExporter from '@/Pages/components/PdfExporter.vue'
    import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue'
    import { usePermission } from '@/Pages/Permissions/usePermission';
    import Programs from '@/Pages/Educational/components/programs.vue'

    const { hasPermission } = usePermission();

    const props = defineProps({
        semesters: Object,
        academicYears: Array,
        filters: Object,
        activities: { type: Array, default: () => [] },
    })

    const { t } = useI18n()
    const searchInput = ref(null)

    const columns = computed(() => [
        {
            title: '#',
            key: 'index',
            width: '60px',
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
            title: t('academic_year'),
            key: 'academic_year_id',
            customFilterDropdown: true,
            filteredValue: props.filters?.academic_year_id ? [parseInt(props.filters.academic_year_id)] : [],
        },
        {
            title: t('start_date'),
            dataIndex: 'start_date',
            key: 'start_date',
            sorter: true,
            sortOrder: props.filters?.sort_field === 'start_date' ? props.filters.sort_order : null,
        },
        {
            title: t('end_date'),
            dataIndex: 'end_date',
            key: 'end_date',
            sorter: true,
            sortOrder: props.filters?.sort_field === 'end_date' ? props.filters.sort_order : null,
        },
        ...(trashedFilter.value ? [{
            title: t('expires_in'),
            key: 'expiry',
        }] : []),
        ...(hasPermission('edit_semesters') ? [{
            title: t('status'),
            key: 'status',
            align: 'center',
        }] : []),
        ...(hasPermission(['edit_semesters', 'delete_semesters']) ? [{
            title: t('actions'),
            key: 'actions',
            align: 'right',
        }] : []),
    ])

    const sortState = ref({
        field: props.filters?.sort_field || null,
        order: props.filters?.sort_order || null
    })

    const handleImport = ({ file }) => {
        const formData = new FormData();
        formData.append('file', file);
        
        isLoading.value = true;
        router.post(route('semesters.import'), formData, {
            forceFormData: true,
            onSuccess: () => {
                message.success(t('msg_import_success'));
                isLoading.value = false;
            },
            onError: (err) => {
                const errorMsg = Object.values(err)[0] || t('msg_import_failed');
                message.error(errorMsg);
                isLoading.value = false;
            },
            onFinish: () => isLoading.value = false
        });
    };

    const getCleanQueryString = () => {
        const params = new URLSearchParams();
        if (searchForm.value.search) params.append('search', searchForm.value.search);
        if (selectedAcademicYear.value) params.append('academic_year_id', selectedAcademicYear.value);
        if (sortState.value.field) {
            params.append('sort_field', sortState.value.field);
            params.append('sort_order', sortState.value.order);
        }
        return params.toString();
    };

    const exportPdfUrl = computed(() => `/semesters/export/pdf?${getCleanQueryString()}`);
    const exportXlsUrl = computed(() => `/semesters/export/excle?${getCleanQueryString()}`);
    const exportCsvUrl = computed(() => `/semesters/export/csv?${getCleanQueryString()}`);

    const showModal = ref(false)
    const isEditing = ref(false)
    const currentId = ref(null)
    const isLoading = ref(false)
    const statusLoadingId = ref(null)
    const restoreLoadingId= ref(null)
    const activityDrawer  = ref(false)

    const searchForm = ref({ search: props.filters?.search || '' })
    const selectedAcademicYear = ref(props.filters?.academic_year_id || null)
    const isDisplayModal  = ref(false)
    const trashedFilter   = ref(props.filters?.trashed === 'true')

    const handleTrashToggle = (checked) => {
        isLoading.value = true
        router.get(route('semesters.index'), {
            ...props.filters,
            trashed: checked
        }, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => isLoading.value = false
        })
    }

    const form = useForm({
        name: '',
        academic_year_id: '',
        start_date: null,
        end_date: null,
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
        router.post(route('semesters.batch-destroy'), {
            ids: selectedRowKeys.value
        }, {
            onSuccess: () => {
                message.success(t('msg_multi_deleted'))
                selectedRowKeys.value = []
            },
            onError: () => message.error(t('msg_op_failed'))
        })
    }

    const academicYearFilters = computed(() =>
        props.academicYears.map(y => ({ text: y.name, value: y.id }))
    )

    const handleSearch = (selectedKeys, confirm, dataIndex) => {
        confirm();
        router.get(
            route('semesters.index'),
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
            route('semesters.index'),
            {
                ...props.filters,
                search: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleResetYear = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(
            route('semesters.index'),
            {
                ...props.filters,
                academic_year_id: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handlePageChange = (page) => {
        isLoading.value = true
        router.get(route('semesters.index'), {
            page: page,
            search: searchForm.value.search,
            academic_year_id: selectedAcademicYear.value,
            sort_field: sortState.value.field,
            sort_order: sortState.value.order,
        }, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => (isLoading.value = false),
        })
    }

    const handleTableChange = (pagination, tableFilters, sorter) => {
        sortState.value.field = sorter.field
        sortState.value.order = sorter.order

        isLoading.value = true
        router.get(route('semesters.index'), {
            search: props.filters?.search,
            academic_year_id: tableFilters.academic_year_id ? tableFilters.academic_year_id[0] : props.filters?.academic_year_id,
            sort_field: sorter.field,
            sort_order: sorter.order,
        }, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => (isLoading.value = false),
        })
    }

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
                    message.success(t('msg_status_updated'))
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
                message.success(isEditing.value ? t('msg_updated_basic') : t('msg_created_basic'))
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
            onSuccess: () => message.success(t('msg_deleted')),
        })
    }

    const restore = (id) => {
        restoreLoadingId.value = id
        router.post(route('semesters.restore', id), {}, {
            onSuccess: () => message.success(t('msg_restore_success')),
            onError:   () => message.error(t('msg_restore_failed')),
            onFinish:  () => restoreLoadingId.value = null
        })
    }

    const validate = field => ({
        help: form.errors[field],
        validateStatus: form.errors[field] ? 'error' : '',
    })
</script>







