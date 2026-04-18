<script setup>
    import { ref, computed, watch } from 'vue';
    import { useI18n } from 'vue-i18n';
    const { t } = useI18n();
    import { router, Link } from '@inertiajs/vue3';
    import debounce from 'lodash/debounce';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import {
        SearchOutlined,
        UserOutlined,
        DeleteOutlined,
        ReloadOutlined,
        SafetyCertificateOutlined,
        FilterOutlined,
        PlusCircleOutlined,
    } from '@ant-design/icons-vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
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
    // Watchers removed because filtering is now handled by integrated table dropdowns


    const handleTableChange = (pagination, tableFilters, sorter) => {
        filters.value.sort_field = sorter.field || null;
        filters.value.sort_order = sorter.order === 'ascend' ? 'asc' : (sorter.order === 'descend' ? 'desc' : null);
        filters.value.status = tableFilters.status;
        filters.value.major_id = tableFilters.major ? tableFilters.major[0] : null;
        filters.value.shift_id = tableFilters.shift ? tableFilters.shift[0] : null;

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
            title: t('msg_confirm_delete_applicants', { count: selectedRowKeys.value.length }),
            okText: t('delete_permanent'),
            okType: 'danger',
            cancelText: t('cancel'),
            onOk() {
                router.delete(route('admin.applicants.bulk_destroy'), {
                    data: { ids: selectedRowKeys.value },
                    onSuccess: () => {
                        selectedRowKeys.value = [];
                        message.success(t('msg_delete_success'));
                    }
                });
            }
        });
    };

    const deleteApplicant = (id) => {
        router.delete(route('admin.applicants.destroy', id), {
            onSuccess: () => message.success(t('msg_delete_success'))
        });
    };

    // Columns config
    const columns = computed(() => [
        { 
            title: t('photo'), 
            dataIndex: 'photo', 
            width: '70px' 
        },
        { 
            title: t('id'), 
            dataIndex: 'id', 
            sorter: true,
            sortOrder: filters.value.sort_field === 'id' ? (filters.value.sort_order === 'asc' ? 'ascend' : 'descend') : null,
        },
        { 
            title: t('app_no'), 
            key: 'app_no',
            dataIndex: 'app_no', 
            sorter: true,
            sortOrder: filters.value.sort_field === 'app_no' ? (filters.value.sort_order === 'asc' ? 'ascend' : 'descend') : null,
            customFilterDropdown: true,
        },
        { 
            title: t('applicant_name'), 
            key: 'name',
            sorter: true,
            sortOrder: filters.value.sort_field === 'name' ? (filters.value.sort_order === 'asc' ? 'ascend' : 'descend') : null,
            customFilterDropdown: true,
        },
        { 
            title: t('gender'), 
            dataIndex: 'gender' 
        },
        { 
            title: t('phone'), 
            dataIndex: 'phone' 
        },
        { 
            title: t('major'), 
            dataIndex: 'major',
            key: 'major',
            customFilterDropdown: true,
            filteredValue: filters.value.major_id ? [parseInt(filters.value.major_id)] : [],
        },
        { 
            title: t('shift'), 
            dataIndex: 'shift',
            key: 'shift',
            customFilterDropdown: true,
            filteredValue: filters.value.shift_id ? [parseInt(filters.value.shift_id)] : [],
        },
        { 
            title: t('status'), 
            dataIndex: 'status', 
            key: 'status', 
            sorter: true,
            sortOrder: filters.value.sort_field === 'status' ? (filters.value.sort_order === 'asc' ? 'ascend' : 'descend') : null,
            filters: statusFilters,
            filteredValue: filters.value.status,
            filterMultiple: true 
        },
        { 
            title: t('action'), 
            key: 'action', 
            fixed: 'right', 
            align: 'center',
        },
    ]);

    const handleSearch = (selectedKeys, confirm, dataIndex) => {
        confirm();
        reloadTable({ search: selectedKeys[0], page: 1 });
    };

    const handleReset = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        reloadTable({ search: null, page: 1 });
    };

    const handleResetMajor = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        reloadTable({ major_id: null, page: 1 });
    };

    const handleResetShift = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        reloadTable({ shift_id: null, page: 1 });
    };

    const handleMajorReset = (selectedKeys, confirm) => {
        confirm();
        reloadTable({ major_id: selectedKeys[0], page: 1 });
    };
</script>

<template>
    <AuthenticatedLayout>
        <a-page-header
            :title="$t('applicant_list')"
            class="responsive-header"
            style="padding: 0 0 16px 0"
        >
            <template #extra>
                <a-space wrap>
                    <BtnCreate @click="router.visit(route('admin.applicants.create'))" />
                    <PdfExporter :pdfUrl="exportPdfUrl">
                        <template #button-label><span>{{ $t('pdf') }}</span></template>
                    </PdfExporter>
                    <PdfExporter :pdfUrl="exportXlsUrl" :show-drawer="false">
                        <template #button-label><span>{{ $t('xls') }}</span></template>
                    </PdfExporter>
                    <a-button @click="resetFilters">
                        <ReloadOutlined /> Reset
                    </a-button>
                </a-space>
            </template>
        </a-page-header>

            
                    <!-- Header Summary section removed for cleaner look, as values are now seen in filters -->



            <transition name="slide-fade">
                <a-alert v-if="selectedRowKeys.length > 0" type="info" show-icon class="mb-3">
                    <template #message>
                        <div class="d-flex justify-content-between align-items-center">
                            <span>{{ $t('selected') }} {{ selectedRowKeys.length }} {{ $t('students_count_suffix') }}</span>
                            <a-button type="primary" danger size="small" @click="handleBatchDelete">
                                <DeleteOutlined /> {{ $t('delete_selected') }}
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
                <template #headerCell="{ column }">
                    <span v-if="(column.key === 'app_no' || column.key === 'name') && filters.search" style="color: #1890ff">
                        {{ column.title }}
                    </span>
                </template>

                <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                    <div style="padding: 8px">
                        <!-- Search Input for Name & App No -->
                        <template v-if="column.key === 'app_no' || column.key === 'name'">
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

                        <!-- Major Filter -->
                        <template v-if="column.key === 'major'">
                            <a-select
                                :value="selectedKeys[0]"
                                :placeholder="t('ph_select_major')"
                                allow-clear
                                style="width: 200px; margin-bottom: 8px; display: block"
                                @change="val => setSelectedKeys(val ? [val] : [])"
                            >
                                <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">
                                    {{ m.name }}
                                </a-select-option>
                            </a-select>
                            <a-button
                                type="primary"
                                size="small"
                                style="width: 90px; margin-right: 8px"
                                @click="handleMajorReset(selectedKeys, confirm)"
                            >
                                OK
                            </a-button>
                            <a-button size="small" style="width: 90px" @click="handleResetMajor(clearFilters, confirm)">
                                {{ t('show_all') }}
                            </a-button>
                        </template>

                        <!-- Shift Filter -->
                        <template v-if="column.key === 'shift'">
                            <a-select
                                :value="selectedKeys[0]"
                                :placeholder="t('ph_select_shift')"
                                allow-clear
                                style="width: 200px; margin-bottom: 8px; display: block"
                                @change="val => setSelectedKeys(val ? [val] : [])"
                            >
                                <a-select-option v-for="s in dropdowns.shifts" :key="s.id" :value="s.id">
                                    {{ s.name }}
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
                            <a-button size="small" style="width: 90px" @click="handleResetShift(clearFilters, confirm)">
                                {{ t('show_all') }}
                            </a-button>
                        </template>
                    </div>
                </template>

                <template #customFilterIcon="{ filtered, column }">
                    <search-outlined v-if="column.key === 'app_no' || column.key === 'name'" :style="{ color: filtered ? '#108ee9' : undefined }" />
                    <filter-outlined v-else :style="{ color: filtered ? '#108ee9' : undefined }" />
                </template>

                <template #bodyCell="{ column, record, text }">
                    <template v-if="column.dataIndex === 'photo'">
                        <a-image v-if="record.photo" :src="`/storage/${record.photo}`"
                            :preview="{ src: `/storage/${record.photo}` }" :width="46" :height="46" 
                            style="border-radius: 30%; object-fit: cover; aspect-ratio: 1/1;">
                            <template #placeholder>
                                <a-avatar :size="46" shape="square">
                                    <template #icon>{{ record.first_name?.charAt(0) }}</template>
                                </a-avatar>
                            </template>
                        </a-image>
                        <a-avatar v-else :size="46" shape="square">
                            <template #icon>{{ record.first_name?.charAt(0) }}</template>
                        </a-avatar>
                    </template>

                    <template v-if="column.key === 'app_no' || column.key === 'name'">
                        <span v-if="filters.search">
                            <template
                                v-for="(fragment, i) in (column.key === 'name' ? `${record.first_name} ${record.last_name}` : record.app_no)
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
                        <template v-else>
                            {{ column.key === 'name' ? `${record.first_name} ${record.last_name}` : record.app_no }}
                        </template>
                    </template>

                    <template v-if="column.dataIndex === 'phone'">
                        {{ record.phone || '-' }}
                    </template>

                    <template v-if="column.dataIndex === 'major'">
                        {{ record.major_degree_level?.major?.name }} 
                        <small class="text-muted">({{ record.major_degree_level?.degreeLevel?.name }})</small>
                    </template>

                    <template v-if="column.dataIndex === 'shift'">
                        <a-tag v-if="record.shift" color="purple">{{ record.shift.name_en }}</a-tag>
                        <span v-else>-</span>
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
                            <a-popconfirm v-if="record.status === 'rejected'" :title="$t('msg_confirm_delete_singular')" @confirm="deleteApplicant(record.id)">
                                <a-button type="text" danger size="small"><DeleteOutlined /></a-button>
                            </a-popconfirm>
                        </a-space>
                    </template>
                </template>
            </a-table>
    </AuthenticatedLayout>
</template>

<style scoped>
@media (max-width: 576px) {
  .responsive-header :deep(.ant-page-header-heading) {
    flex-direction: column;
    align-items: flex-start;
  }
  .responsive-header :deep(.ant-page-header-heading-extra) {
    margin-top: 16px;
    width: 100%;
  }
  .responsive-header :deep(.ant-page-header-heading-extra .ant-space) {
    width: 100%;
  }
}
</style>

