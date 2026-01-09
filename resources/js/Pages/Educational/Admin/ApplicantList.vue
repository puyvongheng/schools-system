<script setup>
    import { ref } from 'vue';
    import { router, Link } from '@inertiajs/vue3';
    import debounce from 'lodash/debounce';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import {
        SearchOutlined,
        FilterOutlined,
        UserOutlined,
        CheckCircleFilled,
        CloseCircleFilled,
        EyeOutlined,
        MailOutlined,
        PhoneOutlined
    } from '@ant-design/icons-vue';
    import dayjs from 'dayjs';

    const props = defineProps({
        applicants: Object, // Paginated Data
        filters: Object
    });

    const search = ref(props.filters.search || '');
    const status = ref(props.filters.status || undefined);

    // Format Date Helper
    const formatDate = (date) => dayjs(date).format('DD-MMM-YYYY');

    // Debounce Search for Performance
    const performSearch = debounce(() => {
        router.get(
            route('admin.applicants.index'),
            { search: search.value, status: status.value },
            { preserveState: true, replace: true }
        );
    }, 300);


    const deleteApplicant = (id) => {
        if (!confirm('This will permanently delete the applicant. Continue?')) return;

        router.delete(route('admin.applicants.destroy', id), {
            preserveState: true,
            onSuccess: () => {
                // Refresh the page or reload data
                router.get(route('admin.applicants.index'), { ...props.filters }, { preserveState: true });
            },
            onError: (err) => {
                console.error(err);
                alert('Failed to delete applicant.');
            }
        });
    };

</script>

<template>
    <AuthenticatedLayout>

           <a-row type="flex" justify="space-between" align="middle">
                <a-col :xs="24" :md="16">
                    <a-typography>
                        <a-typography-title :level="2" style="margin-bottom: 4px; font-weight: 700; ">
                            គ្រប់គ្រងបញ្ជីបេក្ខជន
                        </a-typography-title>
                        <a-typography-paragraph type="secondary" style="margin-bottom: 0;">
                            ពិនិត្យមើលពាក្យសុំ និងផ្ទៀងផ្ទាត់ទិន្នន័យរបស់សិស្ស។
                        </a-typography-paragraph>
                    </a-typography>
                </a-col>

                <a-col :xs="24" :md="8" class="text-right-md" style="margin-top: 16px; margin-top: 0px;">
                </a-col>
            </a-row>



                <a-form layout="vertical" >

              <a-flex wrap="wrap" gap="small">
                                        <a-form-item label="Search">
                        <a-input v-model:value="search" @input="performSearch"
                            placeholder="Search by Name, App No, Email..."  allow-clear>
                            <template #prefix>
                                <SearchOutlined class="text-gray-400" />
                            </template>
                        </a-input>

                        </a-form-item>

                        <a-form-item label="Status">
                        <a-select v-model:value="status" @change="performSearch" placeholder="Filter Status"
                            class="w-full shadow-sm" allow-clear>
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

                <a-table :dataSource="applicants.data" :rowKey="record => record.id" :pagination="false" size="middle"
                   :scroll="{ x: 'max-content' }">


                    <a-table-column title="photo" key="applicant" align="center">
                        <template #default="{ record }">

                               <a-avatar :size="46"
                                    class="bg-indigo-50 text-indigo-600 font-bold  border-indigo-100"
                                    :src="record.photo ? `/storage/${record.photo}` : null">

                                    <template v-if="!record.photo">
                                        {{ record.full_name_en?.charAt(0) }}
                                    </template>

                                </a-avatar>

                        </template>
                    </a-table-column>


            <a-table-column title="No" key="No">
                <template #default="{ record }">
                  {{ record.app_no }}
                </template>
            </a-table-column>

                    <a-table-column title="Name" key="name">
                        <template #default="{ record }">
                            <div class="flex flex-col">
                                <div class="text-sm font-medium text-gray-700">
                                    {{ record.full_name_en }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ record.full_name_kh }}
                                </div>
                       
                            </div>
                        </template>
                    </a-table-column>




                    <a-table-column title="Account" key="account">
                        <template #default="{ record }">

                            <div v-if="record.user" class="flex items-center gap-2">
                                <a-tag color="blue" class="rounded-full px-2 border-0 bg-blue-50 text-blue-600">
                                    <UserOutlined /> Linked
                                </a-tag>
                            </div>
                            <div v-else>
                                <span class="text-gray-400 text-xs flex items-center gap-1">
                                    <CloseCircleFilled /> Guest
                                </span>
                            </div>
                        </template>
                    </a-table-column>

                    <a-table-column title="Contact Info" key="contact">
                        <template #default="{ record }">
                            <div class="flex flex-col gap-1">
                                <div v-if="record.phone" class="text-xs text-gray-600 flex items-center gap-2">
                                    <PhoneOutlined class="text-gray-400" /> {{ record.phone }}
                                </div>

                            <div v-if="record.user?.email" class="text-xs text-gray-500 flex items-center gap-2">
                                    <MailOutlined class="text-gray-400" /> {{ record.user.email }}
                                </div>
                            </div>
                            
                        </template>
                    </a-table-column>

                  <!-- Program & Shift -->
                    <a-table-column title="Program" key="program">
                        <template #default="{ record }">
                           <div class="text-sm font-medium text-gray-700">
                            <Cap>

                            </Cap>  
                            <div class="text-sm font-medium text-gray-700">
                                    {{ record.major_degree_level?.major?.name ?? 'N/A' }}
                                    ({{ record.major_degree_level?.degreeLevel?.name ?? 'N/A' }})
                            </div>


                            </div>
                            <div class="text-xs text-gray-500 mt-1">
                                វេនសិក្សា: {{ record.shift?.name_en || 'N/A' }}
                            </div>

                        </template>
                    </a-table-column>

                    <a-table-column title="Status" key="status">
                        <template #default="{ record }">
                            <a-tag
                                :color="record.status === 'verified' ? 'success' : record.status === 'pending' ? 'warning' : 'error'"
                                class="capitalize rounded-md px-2 font-medium">
                                <template #icon>
                                    <CheckCircleFilled v-if="record.status === 'verified'" />
                                    <span v-else-if="record.status === 'pending'" class="animate-pulse">●</span>
                                </template>
                                {{ record.status }}
                            </a-tag>

                            <br>

                           <div class="text-gray-700 text-sm space-y-1">
                                <div>
                                    <span class="font-medium ">Created At:</span>
                                    <span>{{ formatDate(record.created_at) }}</span>
                                </div>

                                <div>
                                    <span class="font-medium">Updated At:</span>
                                    <span>{{ formatDate(record.updated_at) }}</span>
                                </div>
                            </div>
                    


                        </template>
                    </a-table-column>

                    <a-table-column title="Action" key="action">
                        <template #default="{ record }">
                            <!-- Delete Button: Only show if status is rejected -->
                            <a-popconfirm v-if="record.status === 'rejected'"
                                title="Are you sure to delete this applicant?" ok-text="Yes" cancel-text="No"
                                @confirm="() => deleteApplicant(record.id)">
                                <a-button type="text" size="small" class="text-red-500 hover:text-red-600">
                                    Delete
                                </a-button>
                            </a-popconfirm>


                            <Link :href="route('admin.applicants.show', record.id)">
                                <a-button type="text" size="small" class="text-gray-500 hover:text-blue-600">
                                    <template #icon>
                                        <EyeOutlined />
                                    </template>
                                    View
                                </a-button>
                            </Link>
                        </template>
                    </a-table-column>
                </a-table>

                <div class="flex justify-between items-center mt-6 pt-4 border-t border-gray-100">
                    <span class="text-xs text-gray-400">
                        Total Records: {{ applicants.total }}
                    </span>
                    <a-pagination v-model:current="applicants.current_page" :total="applicants.total"
                        :pageSize="applicants.per_page" show-less-items
                        @change="page => router.get(route('admin.applicants.index'), { ...props.filters, page }, { preserveState: true })" />
                </div>

    </AuthenticatedLayout>
</template>