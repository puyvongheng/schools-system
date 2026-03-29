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

  
<div class="mb-4">
    <a-row :gutter="[16, 16]" align="middle">
        
        <a-col :xs="24" :sm="12" :md="6" :lg="5">
            <a-input v-model:value="searchForm.search" :placeholder="t('search')" allow-clear>
                <template #prefix>
                    <SearchOutlined />
                </template>
            </a-input>
        </a-col>

        <a-col :xs="24" :sm="12" :md="6" :lg="5">
            <a-select v-model:value="selectedAcademicYear" :placeholder="t('filter_academic_year')" allow-clear style="width: 100%">
                <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                    {{ year.name }}
                </a-select-option>
            </a-select>
        </a-col>

        <a-col :xs="24" :md="12" :lg="14">
            <div class="flex flex-wrap justify-between items-center gap-2">
                <a-space wrap>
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

             
                </a-space>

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
            </div>
        </a-col>
    </a-row>
</div>

        <!-- TABLE -->
        <a-table :dataSource="semesters.data" :pagination="false" rowKey="id" :loading="isLoading"
        :scroll="{ x: 'max-content' }" size="small"
            @change="handleTableChange">
            <!-- INDEX -->
            <a-table-column title="#" key="index">
                <template #default="{ index }">
                    {{ (semesters.current_page - 1) * semesters.per_page + index + 1 }}
                </template>
            </a-table-column>

            <!-- NAME -->
            <a-table-column :title="t('name')" dataIndex="name" key="name" :sorter="true" />

            <!-- ACADEMIC YEAR -->
            <a-table-column :title="t('academic_year')" key="academic_year_id" :filters="academicYearFilters"
                :filteredValue="filters?.academic_year_id ? [filters.academic_year_id] : null">
                <template #default="{ record }">
                        {{ record.academic_year?.name ?? '-' }}
                </template>
            </a-table-column>

            

            <!-- START DATE -->
            <a-table-column :title="t('start_date')" key="start_date" :sorter="true">
                <template #default="{ record }">
                    {{ record.start_date ? dayjs(record.start_date).format('DD/MM/YYYY') : '-' }}
                </template>
            </a-table-column>

            <!-- END DATE -->
            <a-table-column :title="t('end_date')" key="end_date" :sorter="true">
                <template #default="{ record }">
                    {{ record.end_date ? dayjs(record.end_date).format('DD/MM/YYYY') : '-' }}
                </template>
            </a-table-column>

            <!-- ✅ STATUS -->
            <a-table-column :title="t('status')" align="center">
                <template #default="{ record }">
                    <a-switch :checked="record.status === true" :loading="statusLoadingId === record.id"
                        :disabled="statusLoadingId === record.id"  @change="(checked) => toggleStatus(record, checked)" />
                </template>
            </a-table-column>

            <!-- ACTIONS -->
            <a-table-column :title="t('actions')" align="right">
                <template #default="{ record }">
                    <a-space>
                        <BtnEdit @click="openModal(record)" />
                        <a-popconfirm :title="t('delete_semester_msg')" @confirm="deleteSemester(record.id)">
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

        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            :title="t('se_activity_log_title')"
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
    import { ref, watch, computed } from 'vue'
    import { useForm, router } from '@inertiajs/vue3'
    import { message } from 'ant-design-vue'
    import { useI18n } from 'vue-i18n'
    import {
        SearchOutlined,
        UploadOutlined,
        HistoryOutlined,
        PlusCircleOutlined,
        EditOutlined,
        DeleteOutlined,
        RollbackOutlined,
        SwapOutlined,
    } from '@ant-design/icons-vue'
    import { debounce } from 'lodash'
    import dayjs from 'dayjs'

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import PdfExporter from '@/Pages/components/PdfExporter.vue'

    const { t } = useI18n()

    const props = defineProps({
        semesters: Object,
        academicYears: Array,
        filters: Object,
        activities: { type: Array, default: () => [] },
    })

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
    const activityDrawer  = ref(false)

    const searchForm = ref({ search: props.filters?.search || '' })
    const selectedAcademicYear = ref(props.filters?.academic_year_id || null)

    const form = useForm({
        name: '',
        academic_year_id: '',
        start_date: null,
        end_date: null,
    })

    const academicYearFilters = computed(() =>
        props.academicYears.map(y => ({ text: y.name, value: y.id }))
    )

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

    /* SEARCH */
    watch(
        () => searchForm.value.search,
        debounce(val => {
            isLoading.value = true
            router.get(route('semesters.index'), { 
                search: val,
                academic_year_id: selectedAcademicYear.value,
                sort_field: sortState.value.field,
                sort_order: sortState.value.order,
            }, {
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
            sort_field: sortState.value.field,
            sort_order: sortState.value.order,
        }, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => (isLoading.value = false),
        })
    })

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

    const handleTableChange = (pagination, filters, sorter) => {
        sortState.value.field = sorter.field
        sortState.value.order = sorter.order

        isLoading.value = true
        router.get(route('semesters.index'), {
            search: searchForm.value.search,
            academic_year_id: selectedAcademicYear.value,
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

    const validate = field => ({
        help: form.errors[field],
        validateStatus: form.errors[field] ? 'error' : '',
    })
</script>

