<script setup>
    import { ref, computed, watch } from 'vue';
    import { router, Link } from '@inertiajs/vue3';
    import debounce from 'lodash/debounce';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import {
        SearchOutlined,
        UserOutlined,
        DeleteOutlined,
        ReloadOutlined,
        SafetyCertificateOutlined
    } from '@ant-design/icons-vue';
        import PdfExporter from '@/Pages/components/PdfExporter.vue'

    import { message, Modal } from 'ant-design-vue';
    import dayjs from 'dayjs';

    // Import buttons
    import BtnView from '@/Pages/components/buttons/BtnView.vue';

    /* ---------------- PROPS ---------------- */
    const props = defineProps({
        applicants: Object,
        filters: Object, // ទទួលតម្លៃ filters ពី Backend (Inertia)
        dropdowns: Object,
    });

    /* ---------------- CONSTANTS ---------------- */
    const statusFilters = [
        { text: 'Pending', value: 'pending' },
        { text: 'Verified', value: 'verified' },
        { text: 'Rejected', value: 'rejected' },
    ];

    /* ---------------- STATE ---------------- */
    const loading = ref(false);
    const selectedRowKeys = ref([]);

    // ប្រើឈ្មោះ filters តាមការចង់បានរបស់បង
    const filters = ref({
        search: props.filters?.search || '',
        status: props.filters?.status || null,
        academic_years_id: props.filters?.academic_years_id || null,
        major_id: props.filters?.major_id || null,
        degree_level_id: props.filters?.degree_level_id || null,
        shift_id: props.filters?.shift_id || null,
        sort_field: props.filters?.sort_field || null,
        sort_order: props.filters?.sort_order || null,
    });

    /* ---------------- COMPUTED ---------------- */
    const paginationConfig = computed(() => ({
        total: props.applicants.total,
        current: props.applicants.current_page,
        pageSize: props.applicants.per_page,
        showSizeChanger: true,
        showTotal: (total, range) => `${range[0]}-${range[1]} of ${total} items`,
        pageSizeOptions: ['10', '20', '50', '100']
    }));

    const rowSelection = computed(() => ({
        selectedRowKeys: selectedRowKeys.value,
        onChange: (keys) => selectedRowKeys.value = keys,
    }));

    // ទាញយកឈ្មោះសម្រាប់បង្ហាញលើ Header
    const selectedNames = computed(() => ({
        academic_year_name: findNameById(props.dropdowns?.academicYears, filters.value.academic_years_id),
        shift_name: findNameById(props.dropdowns?.shifts, filters.value.shift_id),
        major_name: findNameById(props.dropdowns?.majors, filters.value.major_id),
    }));

    /* ---------------- HELPERS ---------------- */
    const formatDate = (date) => date ? dayjs(date).format('DD-MMM-YYYY') : '-';

    const getStatusColor = (status) => {
        const colors = { verified: 'success', pending: 'warning', rejected: 'error', admitted: 'processing' };
        return colors[status] || 'default';
    };

    const findNameById = (list, id, key = 'name') => {
        if (!id || !Array.isArray(list)) return null;
        const item = list.find(i => i.id === Number(id));
        return item ? item[key] : null;
    };

    /* ---------------- ACTIONS ---------------- */
    const reloadTable = (extra = {}) => {
        loading.value = true;
        router.get(
            route('admin.applicants.index'),
            { ...filters.value, ...extra },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onFinish: () => loading.value = false
            }
        );
    };

    const performSearch = debounce(() => {
        reloadTable({ page: 1 });
    }, 400);

    // Watch លើ Select boxes ឱ្យវា Reload ស្វ័យប្រវត្តិពេលប្តូរតម្លៃ
    watch([
        () => filters.value.major_id, 
        () => filters.value.degree_level_id, 
        () => filters.value.shift_id
    ], () => {
        reloadTable({ page: 1 });
    });

    const handleTableChange = (pagination, tableFilters, sorter) => {
        filters.value.sort_field = sorter.field || null;
        filters.value.sort_order = sorter.order === 'ascend' ? 'asc' : (sorter.order === 'descend' ? 'desc' : null);
        filters.value.status = tableFilters.status;

        reloadTable({
            page: pagination.current,
            per_page: pagination.pageSize
        });
    };

    const resetFilters = () => {
        filters.value = {
            search: '',
            status: null,
            academic_years_id: null,
            major_id: null,
            degree_level_id: null,
            shift_id: null,
            sort_field: null,
            sort_order: null,
        };
        reloadTable({ page: 1 });
    };

    const handleBatchDelete = () => {
        if (selectedRowKeys.value.length === 0) return;
        Modal.confirm({
            title: `តើអ្នកប្រាកដថាចង់លុបបេក្ខជនទាំង ${selectedRowKeys.value.length} នាក់នេះមែនទេ?`,
            okText: 'លុប',
            okType: 'danger',
            cancelText: 'បោះបង់',
            onOk() {
                router.delete(route('admin.applicants.bulk_destroy'), {
                    data: { ids: selectedRowKeys.value },
                    onSuccess: () => {
                        selectedRowKeys.value = [];
                        message.success('លុបទិន្នន័យបានជោគជ័យ');
                    }
                });
            }
        });
    };

    const deleteApplicant = (id) => {
        router.delete(route('admin.applicants.destroy', id), {
            onSuccess: () => message.success('លុបបានជោគជ័យ')
        });
    };
</script>

<template>
    <AuthenticatedLayout>
            <a-form layout="vertical">
                <a-row :gutter="[16, 16]" align="bottom" class="mb-4">
                    <a-col :xs="24" :sm="12" :md="8">
                        <a-form-item label="ស្វែងរក">
                            <a-input v-model:value="filters.search" placeholder="ស្វែងរកឈ្មោះ ឬលេខទូរស័ព្ទ..." allow-clear @input="performSearch">
                                <template #prefix><SearchOutlined /></template>
                            </a-input>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :md="5">
                        <a-form-item label="ជំនាញ">
                            <a-select v-model:value="filters.major_id" placeholder="ជ្រើសរើសជំនាញ" allow-clear
                                :options="dropdowns.majors?.map(m => ({ value: m.id, label: m.name }))" />
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :md="4">
                        <a-form-item label="កម្រិតសិក្សា">
                            <a-select v-model:value="filters.degree_level_id" placeholder="ជ្រើសរើសកម្រិត" allow-clear
                                :options="dropdowns.degreeLevels?.map(d => ({ value: d.id, label: d.name }))" />
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :md="4">
                        <a-form-item label="វេនសិក្សា">
                            <a-select v-model:value="filters.shift_id" placeholder="ជ្រើសរើសវេន" allow-clear
                                :options="dropdowns.shifts?.map(s => ({ value: s.id, label: s.name }))" />
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="4" :md="3">
                        <a-form-item>
                            <a-button @click="resetFilters" block>
                                <ReloadOutlined /> Reset
                            </a-button>
                        </a-form-item>

                               <PdfExporter :pdfUrl="exportPdfUrl" class="w-full">
                                <template #button-label ><span >{{ $t('pdf') }}</span></template>
                            </PdfExporter>

                            <PdfExporter :pdfUrl="exportXlsUrl" :show-drawer="false">
                                <template #button-label><span>{{ $t('xls') }}</span></template>
                            </PdfExporter>
                            
                            
                    </a-col>
                </a-row>
            </a-form>

            
            <div class="mb-3 d-flex justify-content-between align-items-center">
                <div>
                    <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ឆ្នាំសិក្សា: </span>
                    <span class="fw-bold">{{ selectedNames.academic_year_name || '............' }}</span>
                    <a-divider type="vertical" />
                    <span style="font-family: 'Moul', sans-serif; color: #1890ff;">វេន: </span>
                    <span class="fw-bold">{{ selectedNames.shift_name || '............' }}</span>
                    <a-divider type="vertical" />
                    <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ស្ថានភាព: </span>
                    <span class="fw-bold">{{ selectedNames.status || '............' }}</span>
                    <a-divider type="vertical" />
                    <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ភេទ: </span>
                    <span class="fw-bold">{{ selectedNames.gender || '............' }}</span>

                    <a-divider type="vertical" />
                    <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ជំនាញ: </span>
                    <span class="fw-bold">{{ selectedNames.major_name || '............' }}</span>
                    <a-divider type="vertical" />
                    <span style="font-family: 'Moul', sans-serif; color: #1890ff;">កម្រិតសិក្សា: </span>
                    <span class="fw-bold">{{ selectedNames.degree_level_name || '............' }}</span>
                </div>
            </div>


            <transition name="slide-fade">
                <a-alert v-if="selectedRowKeys.length > 0" type="info" show-icon class="mb-3">
                    <template #message>
                        <div class="d-flex justify-content-between align-items-center">
                            <span>បានជ្រើសរើសបេក្ខជនចំនួន <strong>{{ selectedRowKeys.length }}</strong> នាក់</span>
                            <a-button type="primary" danger size="small" @click="handleBatchDelete">
                                <DeleteOutlined /> លុបដែលបានជ្រើសរើស
                            </a-button>
                        </div>
                    </template>
                </a-alert>
            </transition>

            <a-table 
                :dataSource="applicants.data" 
                :columns="columns"
                rowKey="id" 
                :loading="loading" 
                :pagination="paginationConfig"
                size="small"
                :row-selection="rowSelection" 
                @change="handleTableChange" 
                :scroll="{ x: 'max-content' }"
            >
                <template #bodyCell="{ column, record }">
                    <template v-if="column.dataIndex === 'photo'">
                  



                            <a-image v-if="record.photo" :src="`/storage/${record.photo}`"
                        :preview="{
                            src: `/storage/${record.photo}`
                        }" :width="46" :height="46" style="border-radius: 30%; object-fit: cover; aspect-ratio: 1/1;">


                     <template #placeholder>
                           <a-avatar :size="46" shape="square">
                                <template #icon>
                                    {{ record.first_name?.charAt(0) }}
                                </template>
                            </a-avatar>
                        </template>
                    </a-image>

                  <a-avatar v-if="!record.photo" :size="46" :src="record.photo
                        ? `/storage/${record.photo}`
                        : null" shape="square">
                        <template #icon>
                            {{ record.first_name?.charAt(0) }}
                        </template>
                    </a-avatar>




                    </template>

                    <template v-if="column.dataIndex === 'name'">
                        {{ record.first_name }} {{ record.last_name }}
                    </template>

                    <template v-if="column.dataIndex === 'major'">
                        {{ record.major_degree_level?.major?.name }} 
                        <small class="text-muted">({{ record.major_degree_level?.degreeLevel?.name }})</small>
                    </template>

                    <template v-if="column.dataIndex === 'shift'">
                        <a-tag v-if="record.shift" color="purple">{{ record.shift.name_en }}</a-tag>
                    </template>

                    <template v-if="column.dataIndex === 'status'">
                        <a-tag :color="getStatusColor(record.status)">
                            <SafetyCertificateOutlined v-if="record.status === 'verified'" />
                            {{ record.status.toUpperCase() }}
                        </a-tag>
                    </template>

                    <template v-if="column.key === 'action'">
                        <a-space>
                            <Link :href="route('admin.applicants.show', record.id)">
                                <BtnView />
                            </Link>
                            <a-popconfirm v-if="record.status === 'rejected'" title="លុបទិន្នន័យនេះ?" @confirm="deleteApplicant(record.id)">
                                <a-button type="text" danger size="small"><DeleteOutlined /></a-button>
                            </a-popconfirm>
                        </a-space>
                    </template>
                </template>
            </a-table>
    </AuthenticatedLayout>
</template>


<script>
// បំបែក Columns ចេញមកក្រៅដើម្បីឱ្យ Code ស្អាតងាយមើល
const columns = [
    { title: 'រូបថត', dataIndex: 'photo', width: 70 },
    { title: 'លេខរៀង', dataIndex: 'id', sorter: true },
    { title: 'លេខពាក្យ', dataIndex: 'app_no', sorter: true },
    { title: 'ឈ្មោះបេក្ខជន', dataIndex: 'name', sorter: true },
    { title: 'ភេទ', dataIndex: 'gender' },
    { title: 'លេខទូរស័ព្ទ', dataIndex: 'phone' },
    { title: 'ជំនាញ', dataIndex: 'major' },
    { title: 'វេន', dataIndex: 'shift' },
{ 
        title: 'ស្ថានភាព', 
        dataIndex: 'status', 
        key: 'status', // ត្រូវមាន Key ដើម្បីឱ្យ handleTableChange ចាប់បាន
        sorter: true,
        // បន្ថែមផ្នែកខាងក្រោមនេះ
        filters: [
            { text: 'Pending', value: 'pending' },
            { text: 'Verified', value: 'verified' },
            { text: 'Rejected', value: 'rejected' },
        ],
        filterMultiple: true // អនុញ្ញាតឱ្យរើសបានច្រើន
    },
    { title: 'សកម្មភាព', key: 'action', fixed: 'right', width: 100 },
];
</script>


<style scoped>
.slide-fade-enter-active { transition: all 0.3s ease-out; }
.slide-fade-leave-active { transition: all 0.2s cubic-bezier(1, 0.5, 0.8, 1); }
.slide-fade-enter-from, .slide-fade-leave-to { transform: translateY(-20px); opacity: 0; }
</style>