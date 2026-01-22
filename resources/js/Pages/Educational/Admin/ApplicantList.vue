<script setup>
    import { ref, computed } from 'vue';
    import { router, Link } from '@inertiajs/vue3';
    import debounce from 'lodash/debounce';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import {
        SearchOutlined,
        FilterOutlined,
        UserOutlined,
        MailOutlined,
        PhoneOutlined,
        DeleteOutlined,
        ReloadOutlined,
        ManOutlined,
        WomanOutlined,
        SafetyCertificateOutlined
    } from '@ant-design/icons-vue';
    import { message, Modal } from 'ant-design-vue';
    import dayjs from 'dayjs';

    // Import buttons
    import BtnView from '@/Pages/components/buttons/BtnView.vue';

    /* ---------------- PROPS ---------------- */
    const props = defineProps({
        applicants: Object,
        filters: Object,
    });

    /* ---------------- CONSTANTS ---------------- */
    // 🔥 1. កំណត់ Options សម្រាប់ Filter ក្នុង Table
    const statusFilters = [
        { text: 'Pending', value: 'pending' },
        { text: 'Verified', value: 'verified' },
        { text: 'Rejected', value: 'rejected' },
    ];

    /* ---------------- STATE ---------------- */
    const loading = ref(false);
    const selectedRowKeys = ref([]);

    // Status អាចជា Array ឬ null
    const filtersState = ref({
        search: props.filters?.search || '',
        status: props.filters?.status || null,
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

    /* ---------------- HELPERS ---------------- */
    const formatDate = (date) => date ? dayjs(date).format('DD-MMM-YYYY') : '-';

    const getStatusColor = (status) => {
        const colors = {
            verified: 'success',
            pending: 'warning',
            rejected: 'error',
            admitted: 'processing'
        };
        return colors[status] || 'default';
    };

    /* ---------------- ACTIONS ---------------- */
    const performSearch = debounce(() => {
        reloadTable();
    }, 300);

    // 🔥 2. Handle Table Change (Sort + Filter + Page)
    const handleTableChange = (pagination, tableFilters, sorter) => {

        // A. Sorting
        filtersState.value.sort_field = sorter.field || null;
        filtersState.value.sort_order = sorter.order === 'ascend' ? 'asc' : (sorter.order === 'descend' ? 'desc' : null);

        // B. Filtering (ចាប់យក Status ដែលបានធីក)
        // tableFilters.status នឹង return ជា Array (e.g. ['pending', 'verified']) ឬ null
        filtersState.value.status = tableFilters.status;

        // C. Pagination
        const params = {
            page: pagination.current,
            per_page: pagination.pageSize
        };

        reloadTable(params);
    };

    const reloadTable = (extra = {}) => {
        loading.value = true;
        router.get(
            route('admin.applicants.index'),
            { ...filtersState.value, ...extra },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onFinish: () => loading.value = false
            }
        );
    };

    const resetFilters = () => {
        filtersState.value.search = '';
        filtersState.value.status = null;
        filtersState.value.sort_field = null;
        filtersState.value.sort_order = null;
        reloadTable({ page: 1 });
    };

    const handleBatchDelete = () => {
        if (selectedRowKeys.value.length === 0) return;
        Modal.confirm({
            title: `Are you sure you want to delete ${selectedRowKeys.value.length} applicants?`,
            okText: 'Yes, Delete',
            okType: 'danger',
            onOk() {
                router.delete(route('admin.applicants.bulk_destroy'), {
                    data: { ids: selectedRowKeys.value },
                    preserveState: true,
                    onSuccess: () => {
                        selectedRowKeys.value = [];
                        message.success('Applicants deleted successfully');
                        reloadTable();
                    }
                });
            }
        });
    };

    const deleteApplicant = (id) => {
        router.delete(route('admin.applicants.destroy', id), {
            preserveState: true,
            onSuccess: () => {
                message.success('Deleted successfully');
                reloadTable();
            }
        });
    };
</script>

<template>
    <AuthenticatedLayout>



      
        <a-drawer title="ចម្រោះទិន្នន័យលម្អិត" placement="right" :width="drawerWidth" :open="drawerVisible"
            @close="onDrawerClose">
            <template #extra>
                <a-button style="margin-right: 8px" @click="resetFilters">Reset</a-button>
                <a-button type="primary" @click="applyFilter">យល់ព្រម</a-button>


            </template>

            <a-divider style="border-color: #7cb305" dashed orientation="left">
                table</a-divider>

            <a-col :xs="24" :sm="12" :md="8">
              
            </a-col>



            <a-col :xs="24" :sm="12" :md="8">
                <a-form-item label="Account">
                    <a-checkbox :checked="filters.Account === 1"
                        @change="e => filters.Account = e.target.checked ? 1 : 0">
                        Account
                    </a-checkbox>
                </a-form-item>
                <a-form-item label="Account">
                    <a-checkbox :checked="filters.photo === 1"
                        @change="e => filters.photo = e.target.checked ? 1 : 0">
                        photo
                    </a-checkbox>
                </a-form-item>

                
                <a-form-item label="created_at">
                    <a-checkbox :checked="filters.created_at === 1"
                        @change="e => filters.created_at = e.target.checked ? 1 : 0">
                        created_at
                    </a-checkbox>
                </a-form-item>

                dob
                app_no
                note
                job
                phone



                applicant_details.high_school_name
                high_school_year
                diploma_grade



                <a-form-item label="created_at">
                    <a-checkbox :checked="filters.created_at === 1"
                        @change="e => filters.created_at = e.target.checked ? 1 : 0">
                        created_at
                    </a-checkbox>
                </a-form-item>

            </a-col>




            </a-drawer>

            <a-button @click="showDrawer">
            <template #icon>
                <FilterOutlined />
            </template>
            ចម្រោះកម្រិតខ្ពស់
        </a-button>



            <a-row :gutter="[16, 16]" align="middle" class="mb-3">
                <a-col :xs="24" :sm="12" :md="8">
                    <a-input v-model:value="filtersState.search" placeholder="Search..." allow-clear
                        @change="performSearch">
                        <template #prefix>
                            <SearchOutlined class="text-muted" />
                        </template>
                    </a-input>
                </a-col>

                <a-col :xs="24" :sm="4" :md="4">
                    <a-button @click="resetFilters">
                        <ReloadOutlined /> Reset
                    </a-button>
                </a-col>


            </a-row>




        <transition name="slide-fade">
            <a-alert v-if="selectedRowKeys.length > 0" type="info" show-icon class="mb-3 border-blue-200 bg-blue-50">
                <template #message>
                    <div class="d-flex justify-content-between align-items-center">
                        <span>Selected <strong>{{ selectedRowKeys.length }}</strong> items</span>
                        <a-button type="primary" danger size="small" @click="handleBatchDelete">
                            <DeleteOutlined /> Delete Selected
                        </a-button>
                    </div>
                </template>
            </a-alert>
        </transition>


            <a-table :dataSource="applicants.data" rowKey="id" :loading="loading" :pagination="paginationConfig"
            size="small"
                :row-selection="rowSelection" @change="handleTableChange" :scroll="{ x: 'max-content' }">


                <a-table-column title="photo"  dataIndex="photo" >
                    <template #default="{ record }">
                            <a-avatar :src="record.photo ? `/storage/${record.photo}` : null" :size="48" shape="square"
                               >
                                <template #icon>{{ record.first_name?.charAt(0) }}</template>
                            </a-avatar>
                    </template>
                </a-table-column>


                <a-table-column title="id" dataIndex="id" :sorter="true" />
           
                <a-table-column title="app_no"  dataIndex="app_no" :sorter="true"/>
             

                <a-table-column title="name" dataIndex="first_name" :sorter="true">
                    <template #default="{ record }">

                        {{ record.first_name }}-
                          {{ record.last_name }}
                        
                    </template>
                </a-table-column>


                <a-table-column title="gender"  dataIndex="gender"/>
              


                <a-table-column title="Account" :width="120">
                    <template #default="{ record }">
                            <span v-if="record.user" class="text-xs text-success">
                                <UserOutlined /> Linked
                            </span>
                            <span v-else class="text-xs text-muted">Guest</span>
                    </template>
                </a-table-column>

<!--
                <a-table-column title="high_school_name" >
                <template #default="{ record }">
                    {{ record.details.high_school_name }}
                 
                </template>
                </a-table-column>

                <a-table-column title="high_school_year">
                <template #default="{ record }">
                    {{ record.details.high_school_year }}
                </template>
                </a-table-column>
            
                <a-table-column title="diploma_grade">
                <template #default="{ record }">
                    {{ record.details.diploma_grade }}
                </template>
            </a-table-column>

            <a-table-column title="diploma_grade">
                <template #default="{ record }">
                    {{ record.details.diploma_grade }}
                </template>
            </a-table-column>
-->


                

                

<!-- 
                <a-table-column title="email" :width="500">
                    <template #default="{ record }">
                  {{ record.user?.email || record.email }}

                  <pre>
                                     {{ record }}
                  </pre>

                    </template>
                </a-table-column> -->


                <a-table-column title="ទូរស័ព្ទ" dataIndex="phone"/>
              
                <a-table-column title="ជំនាញ">
                    <template #default="{ record }">


                     {{ record.major_degree_level?.major?.name }}(
                        {{ record.major_degree_level?.degreeLevel?.name }})
                     
                    </template>
                </a-table-column>

                <a-table-column title="shift">
                    <template #default="{ record }">
                        <a-tag v-if="record.shift" color="purple" class="me-0">
                            {{ record.shift.name_en }}
                        </a-tag>
                    </template>
                </a-table-column>



                <a-table-column title="created_at">
                        <template #default="{ record }">
                                {{ formatDate(record.created_at) }}
                        </template>
                </a-table-column>


            
                <a-table-column title="Status" dataIndex="status" key="status" :sorter="true" :filters="statusFilters"
                    :filter-multiple="true">

                    <template #default="{ record }">
                        <a-tag :color="getStatusColor(record.status)">
                            <template #icon>
                                <SafetyCertificateOutlined v-if="record.status === 'verified'" />
                            </template>
                            {{ record.status }}
                        </a-tag>
                    </template>
                </a-table-column>

                <a-table-column title="Action" fixed="right" :width="100" align="center">
                    <template #default="{ record }">
                        <a-space>
                            <Link :href="route('admin.applicants.show', record.id)">
                                <BtnView />
                            </Link>
                            <a-popconfirm v-if="record.status === 'rejected'" title="Delete?" ok-type="danger"
                                @confirm="deleteApplicant(record.id)">
                                <a-button type="text" danger size="small">
                                    <DeleteOutlined />
                                </a-button>
                            </a-popconfirm>
                        </a-space>
                    </template>
                </a-table-column>

            </a-table>
    </AuthenticatedLayout>
</template>
