<script setup>
    import { ref,h, reactive, watch, computed } from 'vue'
    import { router } from '@inertiajs/vue3'
    import { message,} from 'ant-design-vue'
    import axios from 'axios'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import PdfExporter from '@/Pages/components/PdfExporter.vue'
    import { formatDateLocalized, } from '@/utils/browser/dateFormatter'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import { MoreOutlined } from '@ant-design/icons-vue';
    const props = defineProps({
        students: {
            type: Array,
            default: () => []
        },
        stats: Object, 
        pagination: Object,
        dropdowns: Object,
        filters: { type: Object, default: () => ({}) }
    })
    const studentsList = ref([...props.students])
    
    watch(() => props.students, (newVal) => {
        studentsList.value = [...newVal]
    }, { deep: true })
    const filters = reactive({
        gender: props.filters.gender || '',
        search: props.filters.search || '',
        verification_status: props.filters.verification_status || '',
        has_register: props.filters.has_register === true || props.filters.has_register === 'true' || props.filters.has_register === 1,
        no_has_register: props.filters.no_has_register === true || props.filters.no_has_register === 'true' ||props.filters.no_has_register === 1,
        is_new_days: props.filters.is_new_days || '',
        start_date: props.filters.start_date || '',
        end_date: props.filters.end_date || '',
        sort_field: props.filters.sort_field || '',
        sort_order: props.filters.sort_order || '',
        // ✅ បន្ថែមថ្មីត្រង់នេះ
        degree_level_id: props.filters.degree_level_id ? Number(props.filters.degree_level_id) : null,
        major_id: props.filters.major_id ? Number(props.filters.major_id) : null,

        academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : null,

        semesters_id: props.filters.semesters_id ? Number(props.filters.semesters_id)   : null,
        generation_id: props.filters.generation_id ? Number(props.filters.generation_id) : null,

        school_id: props.filters.school_id ? Number(props.filters.school_id) : null,

        shifts_id: props.filters.shifts_id ? Number(props.filters.shifts_id) : null,
        address_show_details: props.filters.address_show_details ? Number(props.filters.address_show_details) : 0,
        mom_show_details: props.filters.mom_show_details ? Number(props.filters.mom_show_details) : 0,
        dad_show_details: props.filters.dad_show_details ? Number(props.filters.dad_show_details) : 0,
        major_show_details: props.filters.major_show_details ? Number(props.filters.major_show_details) : 0,
        year_level:props.filters.year_level?.toString() ? Number(props.filters.year_level)?.toString() : null,
        
    })

    const applyFilter = () => {
        router.get(
            route('students.index'),
            {
                ...filters,
            },
            {
                preserveScroll: true,  // រក្សា scroll position
            }
        )
    }

    watch(() => filters.search, () => {
        applyFilter()
    })
    watch(() => filters.academic_year_id, async (newYearId) => {
        router.get(
            route('students.index'),
            {
                ...filters,
            },
            {
                preserveState: true,   // រក្សា state របស់ page
                preserveScroll: true,  // រក្សា scroll position
                replace: true,         // ប្ដូរ URL ដោយមិន push history ថ្មី
            }

        )
        filters.semesters_id = null
    })

    const updateVerification = async (id, status) => {
        try {
            const res = await axios.post(`/students/${id}/verify-status`, {
                verification_status: status
            })
            if (res.data.success) {
                message.success(res.data.message)
            } else {
                message.error('បច្ចុប្បន្នភាពបរាជ័យ!')
            }
        } catch (error) {
            console.error(error)
            message.error('បច្ចុប្បន្នភាពបរាជ័យ!')
        }
    }
    const getCleanQueryString = () => {
        const params = new URLSearchParams();

        for (const key in filters) {
            const value = filters[key];

            // យកតែតម្លៃណាដែលមានទិន្នន័យពិតប្រាកដ
            // (ដក null, undefined, និងអក្សរទទេចោល)
            if (value !== null && value !== undefined && value !== '' && value !== 'null') {
                params.append(key, value);
            }
        }
        return params.toString();
    };
    const exportPdfUrlcard = computed(() => {
        return `/students/export/cards_pdf?${getCleanQueryString()}`;
    });
    const exportPdfUrl = computed(() => {
        return `/students/export/pdf?${getCleanQueryString()}`;
    });
    const exportXlsUrl = computed(() => {
        return `/students/export/xls?${getCleanQueryString()}`;
    });


    import StudentForm from './StudentForm.vue'
    const modalVisible = ref(false)
    const formMode = ref('create')
    const selectedStudent = ref(null)
    const modalTitle = computed(() =>
        formMode.value === 'create' ? 'Create Student' : 'Edit Student'
    )

    function openCreateModal() {
        formMode.value = 'create'
        selectedStudent.value = null
        modalVisible.value = true
    }

    function openEditModal(student) {
        formMode.value = 'edit'
        selectedStudent.value = student
        modalVisible.value = true
    }

    function closeModal() {
        modalVisible.value = false
    }

    function onSaved() {
        modalVisible.value = false
        Inertia.reload()  
    }










    // ១. បង្កើត Object សម្រាប់ទុកការរើសក្នុង Drawer
    const drawerVisible = ref(false);

    const showDrawer = () => {
        drawerVisible.value = true;
    };

    const onDrawerClose = () => {
        drawerVisible.value = false;
    };

    const resetFilters = () => {
        // កូដសម្រាប់ Clear filter របស់បង
        filters.search = '';
        filters.verification_status = '';
        // ... clear ផ្សេងទៀត
    };




    const windowWidth = ref(window.innerWidth)

    // Update window width on resize
    window.addEventListener('resize', () => {
        windowWidth.value = window.innerWidth
    })

    // Compute drawer width based on screen size
    const drawerWidth = computed(() => {
        if (windowWidth.value < 640) return '100%'    // mobile
        if (windowWidth.value < 1024) return 350      // tablet
        return 750                                    // desktop
    })
    // size

    const size = ref('1')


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


      const paginationConfig = reactive({
        current: props.pagination?.current_page || 1,
        pageSize: props.pagination?.per_page || 10,
        total: props.pagination?.total || 0,
        showSizeChanger: true,
        pageSizeOptions: ['10', '20', '50', '100'],
          showTotal: (total) => {
              const male = props.stats?.male || 0;
              const female = props.stats?.female || 0;
              const alltotal = props.stats?.total || 0;
              const selected = selectedRowKeys.value.length || 0;

              return h('div', { class: 'custom-total-text' }, [
                  h('span', 'សរុបបច្ចុប្បន្ន: '),
                  h('b', { style: 'color: #1890ff' }, total), // ពណ៌ខៀវ
                  h('span', ' | សរុបទាំងអស់: '),
                  h('b', { style: 'color: #722ed1' }, alltotal), // ពណ៌ស្វាយ
                  h('span', ' ('),
                  h('span', { style: 'color: #0958d9' }, `ប្រុស: ${male}`), // ពណ៌ខៀវដិត
                  h('span', ', '),
                  h('span', { style: 'color: #eb2f96' }, `ស្រី: ${female}`), // ពណ៌ផ្កាឈូក
                  h('span', ') '),
                  selected > 0 ? h('span', [
                      h('span', ' | '),
                      h('span', 'បានជ្រើសរើស: '),
                      h('b', { style: 'color: #fa8c16' }, selected) // ពណ៌ទឹកក្រូច
                  ]) : null
              ]);
          },
    });

    watch(() => props.pagination, (newVal) => {
        if (newVal) {
            paginationConfig.current = newVal.current_page;
            paginationConfig.pageSize = newVal.per_page;
            paginationConfig.total = newVal.total;
        }
    }, { immediate: true });


    // ចាប់ Event ពេលអ្នកប្រើប្តូរទំព័រ ឬប្តូរ Page Size លើ Table
    const handleTableChange = (pagination, tableFilters, sorter) => {
        // ១. Update តម្លៃក្នុង paginationConfig (ដើម្បីឱ្យ UI ប្តូរភ្លាមៗ)
        paginationConfig.current = pagination.current;
        paginationConfig.pageSize = pagination.pageSize;

        // ២. Update Sorting Logic ✅ (បន្ថែមផ្នែកនេះ)
        if (sorter && sorter.field && sorter.order) {
                filters.sort_field = sorter.field;
                filters.sort_order = sorter.order; // តម្លៃដែលបានគឺ 'ascend' ឬ 'descend'
            } else {
                // បើគេឈប់ Sort (ចុចលើកទី ៣)
                filters.sort_field = '';
                filters.sort_order = '';
            }

 // ៣. ផ្ញើទៅ Backend
    router.get(
        route('students.index'),
        { ...filters, page: pagination.current },
        { preserveState: true, replace: true }
    );

    };

    const deleteStudent = (id) => {
        router.delete(route('students.destroy', id), {
            preserveScroll: true,
            onSuccess: () => {
                message.success('លុបសិស្សបានជោគជ័យ')
                router.get(
                    route('students.index'),
                    {
                        ...filters,
                    },

                    {
                        preserveState: true,   // រក្សា state របស់ page
                        preserveScroll: true,  // រក្សា scroll position
                        replace: true,         // ប្ដូរ URL ដោយមិន push history ថ្មី
                    }

                )
            },
            onError: () => {
                message.error('លុបសិស្សបរាជ័យ')
            }
        })
    }

    const findNameById = (list, id, key = 'name') => {
    if (!id || !Array.isArray(list)) return null
    const item = list.find(i => i.id === Number(id))
    return item ? item[key] : null
}

const selectedNames = computed(() => ({
    shift: findNameById(props.dropdowns?.shifts, filters.shifts_id, 'name'), 
    semester: findNameById(props.dropdowns?.semesters, filters.semesters_id, 'name'),
    academicYear: findNameById(props.dropdowns?.academic_years, filters.academic_year_id, 'name'),
    major: findNameById(props.dropdowns?.majors, filters.major_id, 'name'),
    generation: findNameById(props.dropdowns?.generations, filters.generation_id, 'generations'),
    degreeLevel: findNameById(props.dropdowns?.degree_levels, filters.degree_level_id, 'name'),
}))

</script>

<style scoped>
    .status-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        margin-right: 6px;
    }

    .status-dot.all {
        background: #bfbfbf;
    }

    .status-dot.unverified {
        background: #d9d9d9;
    }

    .status-dot.pending {
        background: #faad14;
    }

    .status-dot.verified {
        background: #52c41a;
    }

    .status-dot.rejected {
        background: #ff4d4f;
    }

    @keyframes pulse-green {
        0% {
            box-shadow: 0 0 0 0 rgba(82, 196, 26, 0.7);
        }

        70% {
            box-shadow: 0 0 0 6px rgba(82, 196, 26, 0);
        }

        100% {
            box-shadow: 0 0 0 0 rgba(82, 196, 26, 0);
        }
    }

    .badge-new {
        background-color: #52c41a;
        color: white;
        font-size: 10px;
        font-weight: bold;
        padding: 2px 6px;
        border-radius: 4px;
        text-transform: uppercase;
        animation: pulse-green 2s infinite;
        /* The glowing animation */
    }
</style>


<template>



    <AuthenticatedLayout header-title="គ្រប់គ្រងស្សិស្ស">


      <div class="mb-3">

            <a-row :gutter="[16, 16]" align="middle">

                
                <a-col :xs="24" :md="10" :lg="6">
                    <a-input v-model:value="filters.search" allow-clear placeholder="ស្វែងរកតាមកូដ ឬឈ្មោះ..."
                        @pressEnter="applyFilter">
                        <template #prefix>
                            <SearchOutlined />
                        </template>
                    </a-input>
                </a-col>

                <a-col :xs="24" :md="14" class="text-right">
                    <a-space>
                        <a-button @click="showDrawer">
                            <template #icon>
                                <FilterOutlined />
                            </template>
                            ចម្រោះកម្រិតខ្ពស់
                        </a-button>

                        <a-button type="primary" @click="openCreateModal">
                            <template #icon>
                                <PlusOutlined />
                            </template>
                            បន្ថែមសិស្ស
                        </a-button>

                        <Link href="/students_explorer">
                            <a-button type="default"
                            size="small" >   explorer
                            </a-button>
                            </Link>
                            <Link href="/admin/applicants">
                            <a-button type="default"
                            size="small" >
                                applicants
                            </a-button>
                            </Link>
                            <Link href="/studentpayments">
                            <a-button type="default" 
                            size="small">
                                payments
                            </a-button>
                            </Link>
                            
                            <Link :href="`/timetables?academic_years_id=${filters.academic_year_id}&semester_id=${filters.semester_id}&major_degree_level_id=${filters.major_degree_level_id}&shift_id=${filters.shift_id}&year_level=${filters.year_level}`">
                                    <a-button  type="default" size="small" block style="text-align: left;">ការវិភាគ</a-button>
                                </Link>
                        
                                <Link :href="`/educational/attendance?academic_year_id=${filters.academic_year_id}`">
                                    <a-button type="default" size="small" block style="text-align: left;">អវត្តមាន</a-button>
                                </Link>
                                <Link :href="`/educational/scores?academic_year_id=${filters.academic_year_id}`">
                                    <a-button  type="default" size="small" block style="text-align: left;">ពិន្ទុ</a-button>
                                </Link>
                    </a-space>
                </a-col>
            </a-row>
       </div>
        <a-modal v-model:open="modalVisible" :title="modalTitle" width="800px" destroyOnClose :footer="false">
            <StudentForm :student="selectedStudent" :mode="formMode" @saved="onSaved" @cancel="closeModal"
                @createsuccess="handleSaved" @updatesuccess="applyFilter" />
        </a-modal>
        <a-drawer title="ចម្រោះទិន្នន័យលម្អិត" placement="right" :width="drawerWidth" :open="drawerVisible"
            @close="onDrawerClose">
            <template #extra>
                <a-button style="margin-right: 8px" @click="resetFilters">Reset</a-button>
                <a-button type="primary" @click="applyFilter">យល់ព្រម</a-button>
            </template>
            <a-form layout="vertical">
                <a-row :gutter="16">
                    <a-col :span="24" :lg="5">
                       <a-form-item label="ស្ថានភាពផ្ទៀងផ្ទាត់">
                            <a-select v-model:value="filters.verification_status" placeholder="ជ្រើសរើសស្ថានភាព"
                                allow-clear style="width: 100%" @change="applyFilter">
                                <a-select-option value="">
                                    <span class="status-dot all"></span> ទាំងអស់
                                    {{ stats.total }}
                                </a-select-option>
                                <a-select-option value="unverified">
                                    <span class="status-dot unverified"></span> មិនទាន់ផ្ទៀងផ្ទាត់
                                    {{ stats.unverified }}
                                </a-select-option>

                                <a-select-option value="pending">
                                    <span class="status-dot pending"></span> កំពុងរង់ចាំ
                                    {{ stats.pending }}
                                </a-select-option>

                                <a-select-option value="verified">
                                    <span class="status-dot verified"></span> ផ្ទៀងផ្ទាត់រួច
                                    {{ stats.verified }}
                                </a-select-option>
                                <a-select-option value="rejected">
                                    <span class="status-dot rejected"></span> បដិសេធ
                                    {{ stats.rejected }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                  <a-col :span="12" :lg="3">
                        <a-form-item label="ភេទ">
                            <a-select v-model:value="filters.gender" placeholder="ជ្រើសរើសភេទ" allow-clear
                                style="width: 100%">
                                <a-select-option v-for="g in dropdowns.genders" :key="g" :value="g">
                                    {{ g === 'male' ? 'ប្រុស' : g === 'female' ? 'ស្រី' : 'ផ្សេងទៀត' }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="12" :lg="3">
                        <a-form-item label="សិស្សថ្មី (ថ្ងៃ)">
                            <a-select v-model:value="filters.is_new_days" placeholder="New (days)" allowClear>
                               <a-select-option value="2">2 Days</a-select-option>
                                <a-select-option value="3">3 Days</a-select-option>
                                <a-select-option value="5">5 Days</a-select-option>
                                <a-select-option value="7">7 Days</a-select-option>
                                <a-select-option value="10">10 Days</a-select-option>
                                <a-select-option value="30">30 Days</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="12" :lg="4">
                        <a-form-item label="ចាប់ពីថ្ងៃ">
                            <a-date-picker v-model:value="filters.start_date" valueFormat="YYYY-MM-DD"
                                style="width: 100%" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12" :lg="4">
                        <a-form-item label="ដល់ថ្ងៃ">
                            <a-date-picker v-model:value="filters.end_date" valueFormat="YYYY-MM-DD"
                                style="width: 100%" />
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="8" :lg="5">
                        <a-form-item label="លំដាប់">
                            <a-select v-model:value="filters.sort_order" placeholder="Order" allowClear>
                                <a-select-option value="ascend">Ascending (A → Z)</a-select-option>
                                <a-select-option value="descend">Descending (Z → A)</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>



                <a-divider style="border-color: #7cb305" dashed orientation="left"> កាសិក្សារ</a-divider>


                <a-col :xs="24" :sm="12" :md="8":lg="5"> 
                <a-form-item label="ឆ្នាំសិក្សា"> 
                            <a-select
                                v-model:value="filters.academic_year_id" placeholder="ជ្រើសរើស" allow-clear
                                style="width: 100%" @change="val => filters.academic_year_id = val"> 
                                <a-select-option
                                    v-for="year in dropdowns.academic_years" :key="year.id" :value="year.id"> 
                                    {{ year.name }} 
                                </a-select-option>
                             </a-select>
                </a-form-item>              
            </a-col> 
                 <a-col :xs="24" :sm="12" :md="8":lg="3">
                        <a-form-item label="ឆមាស">
                            <a-select v-model:value="filters.semesters_id" placeholder="ជ្រើសរើស" allow-clear
                               :disabled="!filters.academic_year_id"
                                style="width: 100%" @change="val => filters.semesters_id = val">
                                <a-select-option v-for="semester in dropdowns.semesters" :key="semester.id"
                                    :value="semester.id"> {{
                                        semester.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>


                   <a-col :xs="24" :sm="12" :md="8" :lg="4">
                        <a-form-item label="កម្រិតសិក្សា">
                            <a-select v-select v-model:value="filters.degree_level_id" placeholder="ជ្រើសរើសកម្រិត"
                                allow-clear>
                                <a-select-option v-for="degree in dropdowns.degree_levels" :key="degree.id"
                                    :value="degree.id">
                                    {{ degree.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :md="8":lg="3">
                        <a-form-item label="ជំនាញ">
                            <a-select v-model:value="filters.major_id" placeholder="ជ្រើសរើស" allow-clear
                               :disabled="!filters.degree_level_id"

                                style="width: 100%" @change="val => filters.major_id = val">
                                <a-select-option v-for="major in dropdowns.majors" :key="major.id" :value="major.id">
                                    {{ major.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                   </a-col>

                          <a-col :xs="24" :sm="12" :md="8" :lg="3">
                        <a-form-item label="ជំនាន់">
                            <a-select v-model:value="filters.generation_id" placeholder="ជ្រើសរើស" allow-clear
                                style="width: 100%" @change="val => filters.generation_id = val">
                                <a-select-option v-for="generation in dropdowns.generations" :key="generation.id"
                                    :value="generation.id">
                                   {{ generation.generations }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
        

                  <a-col :xs="24" :sm="12" :md="8" :lg="5">
                        <a-form-item label="ឆ្នាំ">
                            <a-radio-group v-model:value="filters.year_level"
                            :disabled="!filters.generation_id"
 
                             button-style="solid" class="w-full">
                                <a-radio-button value="">All</a-radio-button>
                                <a-radio-button value="1">1</a-radio-button>
                                <a-radio-button value="2">2</a-radio-button>
                                <a-radio-button value="3">3</a-radio-button>
                                <a-radio-button value="4">4</a-radio-button>
                            </a-radio-group>
                        </a-form-item>
                    </a-col>

                    
                    <a-col :xs="24" :sm="12" :md="8":lg="3">
                        <a-form-item label="វេនសិក្សា">
                            <a-select v-model:value="filters.shifts_id" placeholder="ជ្រើសរើស" allow-clear
                               :disabled="!filters.semesters_id"
                                style="width: 100%" @change="val => filters.shifts_id = val">
                                <a-select-option v-for="shift in dropdowns.shifts" :key="shift.id"
                                    :value="shift.id">
                                    {{ shift.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- semesters -->

             
                    
  

              
          




                    <a-col :xs="24" :sm="24" :md="24" :lg="24">

                            <a-divider style="border-color: #7cb305" dashed  orientation="left"> ជម្រើសបន្ថែម</a-divider>
                            <a-space direction="horizontal" wrap>
                                <a-checkbox v-model:checked="filters.has_register" @change="applyFilter">
                                    មានការចុះវគ្គសិក្សា
                                </a-checkbox>
                                <a-checkbox v-model:checked="filters.no_has_register" @change="applyFilter">
                                    មិនទាន់ចុះវគ្គសិក្សា
                                </a-checkbox>
                            </a-space>

                    </a-col>
                   <a-divider style="border-color: #7cb305" dashed orientation="left">
                     table</a-divider>

       
                    <a-col :xs="24" :sm="24" :md="24">
                        <a-form-item label="បង្ហាញព័ត៌មានបន្ថែមក្នុងតារាង">
                            <a-space direction="horizontal" wrap>
                                <a-checkbox :checked="filters.address_show_details === 1"
                                    @change="e => { filters.address_show_details = e.target.checked ? 1 : 0; applyFilter() }">
                                    អាសយដ្ឋាន (Address)
                                </a-checkbox>
                                <a-checkbox :checked="filters.mom_show_details === 1"
                                    @change="e => { filters.mom_show_details = e.target.checked ? 1 : 0; applyFilter() }">
                                    ម្តាយ (Mom)
                                </a-checkbox>
                                <a-checkbox :checked="filters.dad_show_details === 1"
                                    @change="e => { filters.dad_show_details = e.target.checked ? 1 : 0; applyFilter() }">
                                    ឪពុក (Dad)
                                </a-checkbox>
                                <a-checkbox :checked="filters.major_show_details === 1"
                                    @change="e => { filters.major_show_details = e.target.checked ? 1 : 0; applyFilter() }">
                                    ជំនាញ (Major)
                                </a-checkbox>
                            </a-space>
                        </a-form-item>
                    </a-col>

                    

                  <a-divider style="border-color: #7cb305" dashed orientation="left">ទាញចេញជាឯកសារ (Export)</a-divider>

                    <a-col :span="24">
                        
                       <a-flex wrap="wrap" gap="small">   

                            <PdfExporter :pdfUrl="exportPdfUrl" class="w-full">
                                <template #button-label ><span >{{ $t('pdf') }}</span></template>
                            </PdfExporter>

                            <PdfExporter :pdfUrl="exportXlsUrl" :show-drawer="false">
                                <template #button-label><span>{{ $t('xls') }}</span></template>
                            </PdfExporter>

                            
                            <a-divider type="vertical" />


                            <PdfExporter :pdfUrl="exportPdfUrlcard">
                                <template #button-label>
                                    <span>{{ $t('card') }}</span>
                                </template>
                            </PdfExporter>



                            <PdfExporter :pdfUrl="exportXlsUrl" :show-drawer="false">
                                <template #button-label><span>{{ $t('ដាក់ពិនទុក') }}</span></template>
                            </PdfExporter>


                            <a type="button"  target="_blank" 
                            :href="`/timetables/pdf?major_id=${filters?.major_id}&academic_years_id=${filters.academic_year_id}&generation_id=${filters.generation_id}&shift_id=${filters.shifts_id}&semester_id=${filters.semesters_id}&year_level=${filters.year_level}
                              
                          ` ">
                               <a-button type="primary">
                                  ទាញយកកាវិភាគ 
                                </a-button>
                            </a>


                          </a-flex>

                    </a-col> 
               



                </a-row>
            </a-form>
        </a-drawer>

     <div v-if="selectedRowKeys.length > 0" class="mt-2">
            <a-button type="primary" danger size="small">
                លុបទិន្នន័យដែលជ្រើសរើស ({{ selectedRowKeys.length }})
            </a-button>
        </div>

        

                <a-flex-item >   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">ឆ្នាំសិក្សា:</span>

                    {{ selectedNames.academicYear || '............' }}
                </a-flex-item>

                  <a-flex-item >   

                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">ឆមាស:</span>
                {{ selectedNames.semester || '............' }}
                </a-flex-item>

            
                  <a-flex-item >   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">វេនសិក្សា:</span>
                {{ selectedNames.shift || '............' }}
                </a-flex-item>
                <a-flex-item>   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">ឆ្នាំ:</span>
            {{ filters.year_level || '............' }} 
                </a-flex-item>

                <a-flex-item>   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">ជំនាន់:</span>
            {{ selectedNames.generation || '............' }} 
                </a-flex-item>
            

                <a-flex-item>   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">ជំនាញ:</span>
            {{ selectedNames.major || '............' }} ({{ selectedNames.degreeLevel || '............' }})


                </a-flex-item>

                
          


                <a-flex-item>   
         </a-flex-item>



        <a-table :data-source="studentsList" 
        :pagination="paginationConfig"
        @change="handleTableChange"
row-key="id"

         bordered size="small"
:row-selection="rowSelection" :scroll="{ x: 'max-content' }">




            <a-table-column :title="$t('avatar')" key="avatar">
               <template #default="{ record }">
                   <a-image v-if="record.user_information?.avatar" :src="`/storage/${record.user_information?.avatar}`"
                        :preview="{
                            src: `/storage/${record.user_information?.avatar}`
                        }" :width="46" :height="46" style="border-radius: 30%; object-fit: cover; aspect-ratio: 1/1;">


                     <template #placeholder>
                           <a-avatar :size="46" shape="square">
                                <template #icon>
                                    {{ record.user_information.first_name?.charAt(0) }}
                                </template>
                            </a-avatar>
                        </template>
                    </a-image>

                  <a-avatar v-if="!record.user_information?.avatar" :size="46" :src="record.user_information?.avatar
                        ? `/storage/${record.user_information.avatar}`
                        : null" shape="square">
                        <template #icon>
                            {{ record.user_information.first_name?.charAt(0) }}
                        </template>
                    </a-avatar>
                </template>
            </a-table-column>


         <a-table-column :title="$t('id')" data-index="id" 
    key="id" 
    :sorter="true" 
    :sort-order="filters.sort_field === 'id' ? filters.sort_order : null">
                <template #default="{ record }">
                   {{ record.id }}
            </template>
            </a-table-column>

            <a-table-column :title="$t('academic_year')" key="academic_year" v-if="filters.academic_year_id">
                <template #default="{ record }">
                    <span v-if="record.academic_year">
                        {{ record.academic_year.name }}
                    </span>
                    <span v-else>
                        -
                    </span>
                </template>
            </a-table-column>

          <a-table-column :title="$t('address')" key="address_show_details"
                v-if="filters.address_show_details">

                <template #default="{ record }">
                   <span v-if="record.user_information?.birth_address" style="font-size: 11px;">
                        <a-tag color="blue">Birth:</a-tag> {{ record.user_information.birth_address.address_line1 }}
                    </span>

                    <br />

                    <span v-if="record.user_information?.current_address" style="font-size: 11px;">
                         <a-tag color="green">Current:</a-tag> {{ record.user_information.current_address.address_line1 }}
                    </span>
                
                </template>
            </a-table-column>

            <a-table-column :title="$t('mother')" key="mom_show_details" v-if="filters.mom_show_details">
                <template #default="{ record }">
                    <div v-if="record.user_information?.mom">
                        {{ record.user_information.mom.first_name }} {{ record.user_information.mom.last_name }}
                        <br>
                        <small class="text-secondary">{{ record.user_information.mom.phone }}</small>
                    </div>
                    <span v-else>-</span>
                </template>
            </a-table-column>

            <a-table-column :title="$t('father')" key="dad_show_details" v-if="filters.dad_show_details">
                <template #default="{ record }">
                    <div v-if="record.user_information?.dad">
                        {{ record.user_information.dad.first_name }} {{ record.user_information.dad.last_name }}
                        <br>
                        <small class="text-secondary">{{ record.user_information.dad.phone }}</small>
                    </div>
                    <span v-else>-</span>
                </template>
            </a-table-column>


            <a-table-column :title="$t('code')" dataIndex="code" key="code" 
              :sorter="true" :sort-order="filters.sort_field === 'code' ? filters.sort_order : null" />


            <a-table-column :title="$t('name')" dataIndex="name" key="name" :sorter="true" :sort-order="filters.sort_field === 'name' ? filters.sort_order : null" >
               <template #default="{ record }">
                   {{ record.user_information.first_name }} {{ record.user_information.last_name }}
                </template>
            </a-table-column>


         <a-table-column :title="$t('major')" width="150px" v-if="filters.major_show_details">
                <template #default="{ record }">
                    <div v-if="record.latest_enrollment?.curriculum" style="font-size: 11px; line-height: 1.6;">
                        <div>
                            <a-typography-text type="secondary">ជំនាញ: </a-typography-text>
                            <span class="font-semibold">{{ record.latest_enrollment.curriculum.major_degree_level?.major?.name }}</span>
                        </div>
                        <div>
                            <a-typography-text type="secondary">ឆ្នាំ: </a-typography-text>
                            <span>{{ record.latest_enrollment.curriculum.year_level }}</span>
                        </div>
                        <div>
                            <a-typography-text type="secondary">ជំនាន់: </a-typography-text>
                            <span>{{ record.latest_enrollment.curriculum.generation?.generations }}</span>
                        </div>
                        <div>
                            <a-typography-text type="secondary">វេន: </a-typography-text>
                            <span>{{ record.latest_enrollment.curriculum.study_shift?.name }}</span>
                        </div>
                    </div>
                    <span v-else>-</span>
                </template>
            </a-table-column>



            <a-table-column :title="$t('gender')"
    :filters="[
                { text: 'ប្រុស (Male)', value: 'male' },
                { text: 'ស្រី (Female)', value: 'female' },
                { text: 'ផ្សេងៗ (Other)', value: 'other' }
            ]" :filter-multiple="false" :filtered-value="filters.gender ? [filters.gender] : null"

            >
                <template #default="{ record }">{{ record.user_information.gender }}</template>
            </a-table-column>

            <a-table-column :title="$t('dob')">
                <template #default="{ record }">
                    {{ formatDateLocalized(record.user_information?.dob) }}
                </template>
            </a-table-column>


            <a-table-column :title="$t('phone')">
                <template #default="{ record }">{{ record.user_information.phone || 'N/A' }}</template>
            </a-table-column>

     

  


            <a-table-column :title="$t('status')" key="status">
                <template #default="{ record }">
                    <a-select v-model:value="record.verification_status" 
                    size="small" @change="(value) => updateVerification(record.id, value)">
                        <a-select-option value="unverified">
                            <span class="status-dot unverified"></span> មិនទាន់ផ្ទៀងផ្ទាត់
                       </a-select-option>
                        <a-select-option value="pending">
                            <span class="status-dot pending"></span> កំពុងរង់ចាំ
                        </a-select-option>
                        <a-select-option value="verified">
                            <span class="status-dot verified"></span> ផ្ទៀងផ្ទាត់រួច
                        </a-select-option>
                        <a-select-option value="rejected">
                            <span class="status-dot rejected"></span> បដិសេធ
                        </a-select-option>
                    </a-select>
                </template>
            </a-table-column>



            <a-table-column :title="$t('status')" key="status">
                <template #default="{ record }">
                  <span v-if="record.is_new" class="badge-new">
                     New
                    </span>
                </template>
            </a-table-column>
            <!-- ✅ ACTION BUTTONS -->
           <a-table-column title="Action" key="action" 
             align="right"
    fixed="right">
                <template #default="{ record }">



                    <a-row>
                    <a-col :xs="24" :md="0">


                     <a-dropdown :trigger="['click']">
                    <a-button type="text">
                        <template #icon><MoreOutlined /></template> </a-button>
                    <template #overlay>
                        <a-menu>
                        <a-menu-item key="view">
                            <Link :href="`/students/${record.id}`">
                                                                                    <BtnView />
មើលព័ត៌មាន</Link>
                        </a-menu-item>
                        <a-menu-item key="edit" @click="openEditModal(record)">
                          <BtnEdit/>  កែប្រែ
                        </a-menu-item>
                        <a-menu-divider />
                        <a-menu-item key="delete" danger>
                            <a-popconfirm 
                                title="តើអ្នកប្រាកដជាចង់លុប?" 
                                @confirm="deleteStudent(record.id)"
                                ok-text="លុប"
                                cancel-text="ទេ"
                            >
                                                                                      <BtnDelete />
  លុបសិស្ស
                            </a-popconfirm>
                        </a-menu-item>
                        </a-menu>
                    </template>
                    </a-dropdown>
                        </a-col>

                                            <a-col :xs="0" :md="24">

                                                                 
                                                 <a-space>
                                                    <Link :href="`/students/${record.id}`" preserve-scroll>
                                                    <BtnView />
                                                    </Link>
                                                    <BtnEdit @click="openEditModal(record)" />
                                                <!-- Delete (Popconfirm) -->
                                                    <a-popconfirm title="តើអ្នកប្រាកដជាចង់លុបសិស្សនេះមែនទេ?" ok-text="លុប" cancel-text="បោះបង់"
                                                        ok-type="danger" @confirm="deleteStudent(record.id)">
                                                        <BtnDelete />
                                                    </a-popconfirm>
                                                </a-space>

                                            
                                            </a-col>





                 
                    </a-row>


               



           
                </template>
            </a-table-column>

        </a-table>
    </AuthenticatedLayout>
</template>
