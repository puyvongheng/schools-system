
<style scoped>
.activity-tag-created  { background: #f6ffed; color: #52c41a; border-color: #b7eb8f; }
.activity-tag-updated  { background: #e6f4ff; color: #1677ff; border-color: #91caff; }
.activity-tag-deleted  { background: #fff2f0; color: #ff4d4f; border-color: #ffccc7; }
.activity-tag-restored { background: #fff7e6; color: #fa8c16; border-color: #ffd591; }
.activity-tag-default  { background: #f5f5f5; color: #595959; border-color: #d9d9d9; }
</style>

<template>
    <AuthenticatedLayout>
        <AcademicYears />
        <Head :title="t('academic_years')" />

        <!-- ── TOOLBAR ── -->
        <a-row :gutter="[16, 16]" align="middle" class="mb-4">

            <a-col :xs="24" :sm="12" :md="6">
                <a-input v-model:value="searchForm.search" :placeholder="t('search')" allow-clear>
                    <template #prefix><SearchOutlined /></template>
                </a-input>
            </a-col>

            <a-col :xs="24" :sm="12" :md="10">
                <BtnCreate @click="openModal()" />

                <a-upload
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
            </a-col>

            <a-col :xs="24" :md="8">
                <a-space>
                    <PdfExporter :pdfUrl="exportPdfUrl">
                        <template #button-label><span>PDF</span></template>
                    </PdfExporter>

                    <PdfExporter :pdfUrl="exportXlsUrl" :show-drawer="false">
                        <template #button-label><span>Excel</span></template>
                    </PdfExporter>

                    <PdfExporter :pdfUrl="exportCsvUrl" :show-drawer="false">
                        <template #button-label><span>CSV</span></template>
                    </PdfExporter>

                    <!-- Activity Log button -->
                    <a-tooltip :title="t('activity_log')">
                        <a-button type="default" @click="activityDrawer = true">
                            <template #icon><HistoryOutlined /></template>
                            {{ t('activity') }}
                        </a-button>
                    </a-tooltip>
                </a-space>
            </a-col>

        </a-row>

        <!-- ── TABLE ── -->
        <a-table
            :dataSource="academicYears.data"
            :pagination="false"
            rowKey="id"
            :loading="isLoading"
            size="small"
            @change="handleTableChange"
         :scroll="{ x: 'max-content' }">

            <a-table-column title="#" key="index">
                <template #default="{ index }">
                    {{ (academicYears.current_page - 1) * academicYears.per_page + index + 1 }}
                </template>
            </a-table-column>

            <a-table-column :title="t('name')"       dataIndex="name"        key="name"        :sorter="true" />
            <a-table-column :title="t('generation')" dataIndex="generations"  key="generations" :sorter="true" />

            <a-table-column :title="t('start_date')" key="start_date" :sorter="true">
                <template #default="{ record }">
                    {{ record.start_date ? dayjs(record.start_date).format('DD/MM/YYYY') : '-' }}
                </template>
            </a-table-column>

            <a-table-column :title="t('end_date')" key="end_date" :sorter="true">
                <template #default="{ record }">
                    {{ record.end_date ? dayjs(record.end_date).format('DD/MM/YYYY') : '-' }}
                </template>
            </a-table-column>

            <!-- Days Remaining (Trash view) -->
            <a-table-column v-if="trashedFilter" :title="t('expires_in')" key="expiry">
                <template #default="{ record }">
                    <a-tag color="orange">
                        {{ 30 - dayjs().diff(dayjs(record.deleted_at), 'day') }} {{ t('days_left') }}
                    </a-tag>
                </template>
            </a-table-column>

            <!-- STATUS -->
            <a-table-column :title="t('status')" align="center" key="status">
                <template #default="{ record }">
                    <a-switch
                        :checked="record.status === true"
                        :loading="statusLoadingId === record.id"
                        :disabled="statusLoadingId === record.id"
                        @change="(checked) => toggleStatus(record, checked)"
                    />
                </template>
            </a-table-column>

            <!-- ACTIONS -->
            <a-table-column :title="t('actions')" align="right">
                <template #default="{ record }">
                    <a-space>
                        <template v-if="record.deleted_at">
                            <a-tooltip :title="t('restore')">
                                <a-button type="primary" size="small" @click="restore(record.id)" :loading="restoreLoadingId === record.id">
                                    <template #icon><UndoOutlined /></template>
                                </a-button>
                            </a-tooltip>
                            <a-popconfirm
                                :title="t('delete_permanent_msg')"
                                :ok-text="t('delete_permanent')"
                                :cancel-text="t('no')"
                                @confirm="destroy(record.id)"
                            >
                                <BtnDelete />
                            </a-popconfirm>
                        </template>
                        <template v-else>
                            <BtnEdit @click="editAcademicYear(record)" />
                            <a-popconfirm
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
            </a-table-column>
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
                        <a-form-item :label="t('name')" required v-bind="validate('name')">
                            <a-input v-model:value="form.name" :placeholder="t('ph_name')" />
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

        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            :title="t('ay_activity_log_title')"
            placement="right"
            :width="480"
            v-model:open="activityDrawer"
        >
            <a-empty v-if="!activities || activities.length === 0" :description="t('no_activity')" />

            <a-timeline v-else>
                <a-timeline-item
                    v-for="act in activities"
                    :key="act.id"
                    :color="timelineColor(act.event)"
                >
                    <template #dot>
                        <component :is="eventIcon(act.event)" style="font-size: 14px;" />
                    </template>

                    <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                        <div>
                            <!-- Event badge -->
                            <a-tag :class="eventTagClass(act.event)" style="border-radius:4px; margin-bottom:4px; text-transform:capitalize;">
                                {{ act.event || 'action' }}
                            </a-tag>
                            <p style="margin:0; font-size:13px;">{{ act.description }}</p>
                            <p style="margin:2px 0 0; font-size:11px; color:#8c8c8c;">
                                {{ t('by') }} <strong>{{ act.causer_name }}</strong>
                            </p>

                            <!-- Changed properties -->
                            <div v-if="act.properties?.attributes || act.properties?.old" style="margin-top:6px;">
                                <a-descriptions size="small" bordered :column="1" style="font-size:11px;">
                                    <a-descriptions-item
                                        v-for="(val, key) in act.properties?.attributes"
                                        :key="key"
                                        :label="key"
                                    >
                                        <span style="color:#ff4d4f; text-decoration:line-through; margin-right:4px;">
                                            {{ act.properties?.old?.[key] ?? '—' }}
                                        </span>
                                        <span style="color:#52c41a;">{{ val }}</span>
                                    </a-descriptions-item>
                                </a-descriptions>
                            </div>
                        </div>
                        <span style="font-size:11px; color:#8c8c8c; white-space:nowrap; margin-left:8px;">{{ act.created_at }}</span>
                    </div>
                </a-timeline-item>
            </a-timeline>
        </a-drawer>

    </AuthenticatedLayout>
</template>




<script setup>
    import AcademicYears from '@/Pages/Educational/components/academicyears.vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { Head, useForm, router } from '@inertiajs/vue3'
    import { ref, watch, computed } from 'vue'
    import { message } from 'ant-design-vue'
    import { useI18n } from 'vue-i18n'
    import {
        SearchOutlined,
        UploadOutlined,
        UndoOutlined,
        HistoryOutlined,
        PlusCircleOutlined,
        EditOutlined,
        DeleteOutlined,
        RollbackOutlined,
        SwapOutlined,
        ExportOutlined,
    } from '@ant-design/icons-vue'
    import { debounce } from 'lodash'
    import dayjs from 'dayjs'

    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import PdfExporter from '@/Pages/components/PdfExporter.vue'

    const { t } = useI18n()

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

    const trashedFilter = ref(props.filters?.trashed === 'true')
    const searchForm    = ref({ search: props.filters?.search || '' })

    const sortState = ref({
        field: props.filters?.sort_field || null,
        order: props.filters?.sort_order || null,
    })

    const form = useForm({
        name: '',
        generations: '',
        start_date: null,
        end_date: null,
    })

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

    // ── Activity Log helpers ───────────────────────────────────
    const timelineColor = (event) => {
        const map = { created: 'green', updated: 'blue', deleted: 'red', restored: 'orange' }
        return map[event] ?? 'gray'
    }

    const eventIcon = (event) => {
        const map = {
            created:  PlusCircleOutlined,
            updated:  EditOutlined,
            deleted:  DeleteOutlined,
            restored: RollbackOutlined,
        }
        return map[event] ?? SwapOutlined
    }

    const eventTagClass = (event) => {
        const map = {
            created:  'activity-tag-created',
            updated:  'activity-tag-updated',
            deleted:  'activity-tag-deleted',
            restored: 'activity-tag-restored',
        }
        return map[event] ?? 'activity-tag-default'
    }

    // ── Watchers ───────────────────────────────────────────────
    watch(() => searchForm.value.search, debounce((val) => {
        isLoading.value = true
        router.get(route('academic-years.index'), {
            search: val,
            trashed: trashedFilter.value
        }, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => isLoading.value = false
        })
    }, 300))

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
