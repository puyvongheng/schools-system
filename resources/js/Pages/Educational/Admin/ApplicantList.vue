<script setup>
    import { ref, computed } from 'vue'
    import { router, Link } from '@inertiajs/vue3'
    import debounce from 'lodash/debounce'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import {
        SearchOutlined,
        FilterOutlined,
        UserOutlined,
        CheckCircleFilled,
        CloseCircleFilled,
        EyeOutlined,
        MailOutlined,
        PhoneOutlined,
    } from '@ant-design/icons-vue'
    import dayjs from 'dayjs'

    /* ---------------- PROPS ---------------- */
    const props = defineProps({
        applicants: Object,
        filters: Object,
    })

    /* ---------------- FILTER STATE ---------------- */
    const filters = ref({
        search: props.filters?.search || '',
        status: props.filters?.status || null,
        sort_field: props.filters?.sort_field || null,
        sort_order: props.filters?.sort_order || null,
    })

    /* ---------------- HELPERS ---------------- */
    const formatDate = (date) => dayjs(date).format('DD-MMM-YYYY')

    /* ---------------- SEARCH (DEBOUNCED) ---------------- */
    const performSearch = debounce(() => {
        reloadTable()
    }, 300)

    /* ---------------- TABLE CHANGE (SORT) ---------------- */
    const handleTableChange = (_, __, sorter) => {
        filters.value.sort_field = sorter.field || null
        filters.value.sort_order = sorter.order || null
        reloadTable()
    }

    /* ---------------- RELOAD ---------------- */
    const reloadTable = (extra = {}) => {
        router.get(
            route('admin.applicants.index'),
            {
                ...filters.value,
                ...extra,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            }
        )
    }

    /* ---------------- DELETE ---------------- */
    const deleteApplicant = (id) => {
        if (!confirm('This will permanently delete the applicant. Continue?')) return

        router.delete(route('admin.applicants.destroy', id), {
            preserveState: true,
            onSuccess: () => reloadTable(),
        })
    }




    // ១. បង្កើត Variable សម្រាប់រក្សាទុក ID ដែលបាន Select
    const selectedRowKeys = ref([]);
    // ២. Function នៅពេលអ្នកប្រើ Select ឬ Deselect
    const onSelectChange = (keys) => {
        console.log('Selected IDs: ', keys);
        selectedRowKeys.value = keys;
    };

    // ៣. Configuration សម្រាប់ a-table
    const rowSelection = computed(() => ({
        selectedRowKeys: selectedRowKeys.value,
        onChange: onSelectChange,
        // បើចង់កំណត់លក្ខខណ្ឌ (ឧទាហរណ៍៖ មិនឲ្យ select សិស្សដែលបដិសេធរួច)
        // getCheckboxProps: (record) => ({
        //   disabled: record.verification_status === 'rejected',
        // }),
    }));

    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
    import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';


</script>

<template>
    <AuthenticatedLayout>

      <!-- HEADER -->
        <a-row justify="space-between" align="middle">
            <a-col :xs="24" :md="16">
                <a-typography>
                   <a-typography-title :level="2">
                        គ្រប់គ្រងបញ្ជីបេក្ខជន
                    </a-typography-title>
                   <a-typography-paragraph type="secondary">
                        ពិនិត្យមើលពាក្យសុំ និងផ្ទៀងផ្ទាត់ទិន្នន័យរបស់សិស្ស។
                    </a-typography-paragraph>
                </a-typography>
            </a-col>
       </a-row>

      <!-- FILTERS -->
        <a-form layout="vertical" class="mt-4">
            <a-flex wrap="wrap" gap="small">
                <a-form-item label="Search">
                   <a-input v-model:value="filters.search" allow-clear @input="performSearch"
                        placeholder="Name, App No, Email...">
                        <template #prefix>
                           <SearchOutlined />
                        </template>
                    </a-input>
               </a-form-item>

              <a-form-item label="Status">
                   <a-select v-model:value="filters.status" allow-clear @change="performSearch"
                        placeholder="Filter Status">
                        <template #suffixIcon>
                            <FilterOutlined />
                        </template>
                        <a-select-option value="pending">Pending</a-select-option>
                        <a-select-option value="verified">Verified</a-select-option>
                        <a-select-option value="rejected">Rejected</a-select-option>
                    </a-select>
                </a-form-item>
           </a-flex>
        </a-form>

      <div v-if="selectedRowKeys.length > 0" class="mt-2">
            <a-button type="primary" danger size="small">
                លុបទិន្នន័យដែលជ្រើសរើស ({{ selectedRowKeys.length }})
            </a-button>
        </div>


     <!-- TABLE -->
        <a-table :dataSource="applicants.data" rowKey="id" :pagination="false" size="middle" @change="handleTableChange"
            :row-selection="rowSelection" :scroll="{ x: 'max-content' }">
            <!-- PHOTO -->









    

<a-table-column title="Photo" align="center">
                <template #default="{ record }">
                    <a-avatar :size="46" :src="record.photo ? `/storage/${record.photo}` : null">
                       <template v-if="!record.photo">
                            {{ record.full_name_en?.charAt(0) }}
                        </template>
                   </a-avatar>
               </template>
            </a-table-column>

          <a-table-column :title="'id'" key="id" :sorter="(a, b) => a.id - b.id">
                <template #default="{ record }">
                   {{ record.id }}


             </template>
            </a-table-column>



        <!-- APP NO -->
            <a-table-column title="App No" dataIndex="app_no" key="app_no" :sorter="true"
                :sortOrder="filters.sort_field === 'app_no' ? filters.sort_order : null" />

          <!-- NAME -->
            <a-table-column title="Name">
                <template #default="{ record }">
                   <div class="text-sm font-medium">{{ record.full_name_en }}</div>
                    <div class="text-xs text-gray-500">{{ record.full_name_kh }}</div>
                </template>
            </a-table-column>

          <!-- ACCOUNT -->
            <a-table-column title="Account">
                <template #default="{ record }">
                    <a-tag v-if="record.user" color="blue">
                        <UserOutlined /> Linked
                    </a-tag>
                   <span v-else class="text-gray-400 text-xs">
                        <CloseCircleFilled /> Guest
                    </span>
               </template>
            </a-table-column>

          <!-- CONTACT -->
            <a-table-column title="Contact">
                <template #default="{ record }">
                   <div v-if="record.phone">
                        <PhoneOutlined /> {{ record.phone }}
                    </div>
                   <div v-if="record.user?.email">
                        <MailOutlined /> {{ record.user.email }}
                    </div>
               </template>
            </a-table-column>

          <!-- PROGRAM -->
            <a-table-column title="Program">
                <template #default="{ record }">
                   <div>
                        {{ record.major_degree_level?.major?.name }}
                        ({{ record.major_degree_level?.degreeLevel?.name }})
                    </div>
                   <div class="text-xs text-gray-500">
                        Shift: {{ record.shift?.name_en || 'N/A' }}
                    </div>
               </template>
            </a-table-column>

          <!-- STATUS -->
            <a-table-column title="Status" key="status" :sorter="true"
                :sortOrder="filters.sort_field === 'status' ? filters.sort_order : null">
                <template #default="{ record }">
                   <a-tag :color="record.status === 'verified'
                        ? 'success'
                        : record.status === 'pending'
                            ? 'warning'
                            : 'error'
                        ">
                        {{ record.status }}
                    </a-tag>

                  <div class="text-xs text-gray-500 mt-1">
                        Created: {{ formatDate(record.created_at) }}<br />
                        Updated: {{ formatDate(record.updated_at) }}
                    </div>
               </template>
            </a-table-column>

          <!-- ACTION -->
            <a-table-column title="Action">
                <template #default="{ record }">
                   <a-popconfirm v-if="record.status === 'rejected'" title="Delete this applicant?"
                        @confirm="deleteApplicant(record.id)">
                        <a-button type="text" danger>Delete</a-button>
                    </a-popconfirm>

                  <Link :href="route('admin.applicants.show', record.id)">
                       <BtnView />
                    </Link>
                </template>
            </a-table-column>
        </a-table>

      <!-- PAGINATION -->
        <div class="flex justify-between items-center mt-6">
            <span class="text-xs text-gray-400">
               Total: {{ applicants.total }}
            </span>

          <a-pagination v-model:current="applicants.current_page" :total="applicants.total"
               :pageSize="applicants.per_page" show-less-items @change="page => reloadTable({ page })" />
        </div>

    </AuthenticatedLayout>
</template>

