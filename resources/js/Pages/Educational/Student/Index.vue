<script setup>
    import { ref, h, reactive, watch, computed, onMounted, onUnmounted } from 'vue'
    import dayjs from 'dayjs'
    import relativeTime from 'dayjs/plugin/relativeTime'
    dayjs.extend(relativeTime)
    import { router } from '@inertiajs/vue3'
    import { message, Modal } from 'ant-design-vue'
    import axios from 'axios'
    import PageHeader from '@/Pages/components/PageHeader.vue'
    import { useI18n } from 'vue-i18n'
    import PdfExporter from '@/Pages/components/PdfExporter.vue'
    import { formatDateLocalized, } from '@/utils/browser/dateFormatter'
    import { 
        SearchOutlined, PlusOutlined, 
        FilterOutlined, FileTextOutlined,
        GiftOutlined, UsergroupAddOutlined,
        HistoryOutlined, UserDeleteOutlined,
    } from '@ant-design/icons-vue';
    import { usePermission } from '@/Pages/Permissions/usePermission';
    import AvatarTable from '@/Pages/components/AvatarTable.vue'
    import PrintReportLayout from '../Evaluation/Reports/components/PrintReportLayout.vue'
    import A_log from '@/Pages/components/drawerActivity_log.vue'

    const { hasPermission } = usePermission();
    const props = defineProps({
        students: {
            type: Array,
            default: () => []
        },
        stats: Object, 
        pagination: Object,
        dropdowns: Object,
        filters: { type: Object, default: () => ({}) },
        activities: { type: Array, default: () => [] }
    })
    const { t } = useI18n()
    const studentsList = ref(props.students || [])
    
    watch(() => props.students, (newVal) => {
        studentsList.value = newVal || []
    })
    const filters = reactive({
        gender: props.filters.gender || '',
        search: props.filters.search || '',
        verification_status: props.filters.verification_status || '',
        has_register: props.filters.has_register == 1 || props.filters.has_register === 'true',
        no_has_register: props.filters.no_has_register == 1 || props.filters.no_has_register === 'true',
        has_enrollment: props.filters.has_enrollment == 1 || props.filters.has_enrollment === 'true',
        no_enrollment: props.filters.no_enrollment == 1 || props.filters.no_enrollment === 'true',
        is_new_days: props.filters.is_new_days || '',
        start_date: props.filters.start_date || '',
        end_date: props.filters.end_date || '',
        sort_field: props.filters.sort_field || '',
        sort_order: props.filters.sort_order || '',
        faculty_id: props.filters.faculty_id ? Number(props.filters.faculty_id) : null,
        department_id: props.filters.department_id ? Number(props.filters.department_id) : null,
        major_degree_level_id: props.filters.major_degree_level_id ? Number(props.filters.major_degree_level_id) : null,
        academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : null,
        semesters_id: props.filters.semesters_id ? Number(props.filters.semesters_id) : null,
        generation_id: props.filters.generation_id ? Number(props.filters.generation_id) : null,
        school_id: props.filters.school_id ? Number(props.filters.school_id) : null,
        shifts_id: props.filters.shifts_id ? Number(props.filters.shifts_id) : null,
        address_show_details: props.filters.address_show_details ? Number(props.filters.address_show_details) : 0,
        mom_show_details: props.filters.mom_show_details ? Number(props.filters.mom_show_details) : 0,
        dad_show_details: props.filters.dad_show_details ? Number(props.filters.dad_show_details) : 0,
        major_show_details: props.filters.major_show_details ? Number(props.filters.major_show_details) : 0,
        scholarship_show_details: props.filters.scholarship_show_details ? Number(props.filters.scholarship_show_details) : 0,
        debt_show_details: props.filters.debt_show_details ? Number(props.filters.debt_show_details) : 0,
        year_level: props.filters.year_level?.toString() ? Number(props.filters.year_level)?.toString() : null,
        per_page: props.filters.per_page ? Number(props.filters.per_page) : 10,
        page: props.pagination?.current_page || 1,
    })

    const applyFilter = () => {
        filters.page = 1
        router.get(
            route('students.index'),
            { ...filters },
            { preserveState: true, preserveScroll: true }
        )
    }

    watch(() => filters.academic_year_id, () => {
        filters.semesters_id = null
        filters.page = 1
        router.get(
            route('students.index'),
            { ...filters },
            { preserveState: true, preserveScroll: true, replace: true }
        )
    })

    // Cascade: When faculty changes, reset department and major_degree_level
    watch(() => filters.faculty_id, () => {
        filters.department_id = null
        filters.major_degree_level_id = null
        filters.page = 1
        
        router.get(
            route('students.index'),
            { ...filters },
            { preserveState: true, preserveScroll: true, replace: true }
        )
    })

    // Cascade: When department changes, reset major_degree_level
    watch(() => filters.department_id, () => {
        filters.major_degree_level_id = null
        filters.page = 1
        router.get(
            route('students.index'),
            { ...filters },
            { preserveState: true, preserveScroll: true, replace: true }
        )
    })

    // Watch for other filter changes to auto send to backend
    watch(() => filters.major_degree_level_id, () => {
        filters.page = 1
        router.get(
            route('students.index'),
            { ...filters },
            { preserveState: true, preserveScroll: true, replace: true }
        )
    })

    watch(() => filters.semesters_id, () => {
        filters.page = 1
        router.get(
            route('students.index'),
            { ...filters },
            { preserveState: true, preserveScroll: true, replace: true }
        )
    })

    watch(() => filters.generation_id, () => {
        filters.page = 1
        router.get(
            route('students.index'),
            { ...filters },
            { preserveState: true, preserveScroll: true, replace: true }
        )
    })

    watch(() => filters.year_level, () => {
        filters.page = 1
        router.get(
            route('students.index'),
            { ...filters },
            { preserveState: true, preserveScroll: true, replace: true }
        )
    })

    watch(() => filters.shifts_id, () => {
        filters.page = 1
        router.get(
            route('students.index'),
            { ...filters },
            { preserveState: true, preserveScroll: true, replace: true }
        )
    })
 



    const updateVerification = async (id, status) => {
        try {
            const res = await axios.post(`/students/${id}/verify-status`, {
                verification_status: status
            })
            if (res.data.success) {
                message.success(t('msg_status_updated'))
            } else {
                message.error(t('msg_status_failed'))
            }
        } catch (error) {
            console.error(error)
            message.error(t('msg_op_failed'))
        }
    }

    const getCleanQueryString = () => {
        const params = new URLSearchParams();

        for (const key in filters) {
            const value = filters[key];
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


import StudentForm from './components/Profile/StudentForm.vue'
import BulkEnrollmentModal from './components/Bulk/BulkEnrollmentModal.vue'
import BulkRegistrationModal from './components/Bulk/BulkRegistrationModal.vue'
import LuckyDrawModal from './components/tools/LuckyDrawModal.vue'
import GroupRandomizerModal from './components/tools/GroupRandomizerModal.vue'
import Collapse from '@/Pages/components/Collapse.vue'
import StudentUpgradeModal from './components/Bulk/StudentUpgradeModal.vue'
import StudentImportModal from './components/Bulk/StudentImportModal.vue'

const modalVisible = ref(false)
const bulkEnrollModalVisible = ref(false)
const bulkRegisterModalVisible = ref(false)
const luckyDrawVisible = ref(false)
const groupRandomizerVisible = ref(false)
const importModalVisible = ref(false)
const upgradeModalVisible = ref(false)

const selectedStudentsObjects = computed(() => {
    return studentsList.value.filter(s => selectedRowKeys.value.includes(s.id));
});
    const formMode = ref('create')
    const selectedStudent = ref(null)


    // Computed: Filter departments by selected faculty
    const filteredDepartments = computed(() => {
        if (!filters.faculty_id || !props.dropdowns?.departments) return []
        const departments = Array.isArray(props.dropdowns.departments) 
            ? props.dropdowns.departments 
            : Object.values(props.dropdowns.departments || {})
        return departments.filter(dept => dept && dept.faculty_id === filters.faculty_id)
    })

    // Computed: Filter major_degree_levels by selected department
    const filteredMajorDegreeLevels = computed(() => {
        if (!filters.department_id || !props.dropdowns?.major_degree_levels) return []
        const majors = Array.isArray(props.dropdowns.major_degree_levels)
            ? props.dropdowns.major_degree_levels
            : Object.values(props.dropdowns.major_degree_levels || {})
        return majors.filter(mdl => {
            return mdl && mdl.major && mdl.major.department_id === filters.department_id
        })
    })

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
        router.reload()  
    }

    function handleSaved() {
        onSaved()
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
        // Reset all filters
        filters.search = '';
        filters.verification_status = '';
        filters.gender = '';
        filters.is_new_days = '';
        filters.start_date = '';
        filters.end_date = '';
        filters.sort_field = '';
        filters.sort_order = '';
        filters.faculty_id = null;
        filters.department_id = null;
        filters.major_degree_level_id = null;
        filters.academic_year_id = null;
        filters.semesters_id = null;
        filters.generation_id = null;
        filters.shifts_id = null;
        filters.year_level = null;
        filters.has_register = false;
        filters.no_has_register = false;
        filters.has_enrollment = false;
        filters.no_enrollment = false;
        applyFilter();
    };




    // ១. បង្កើត Variable សម្រាប់រក្សាទុក ID ដែលបាន Select
    const selectedRowKeys = ref([]);

    // ២. Function នៅពេលអ្នកប្រើ Select ឬ Deselect
    const onSelectChange = (keys) => {
        selectedRowKeys.value = keys;
    };

    // ៣. Configuration សម្រាប់ a-table (ប្រើ reactive ដើម្បីកុំឲ្យ Vue re-render table ទាំងអស់ពេលចុច checkbox)
    const rowSelection = reactive({
        selectedRowKeys: [],
        onChange: onSelectChange,
    });

    watch(selectedRowKeys, (newVal) => {
        rowSelection.selectedRowKeys = newVal;
    });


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
                  h('span', t('current_total') + ': '),
                  h('b', { style: 'color: #1890ff' }, total), // ពណ៌ខៀវ
                  h('span', ' | ' + t('grand_total') + ': '),
                  h('b', { style: 'color: #722ed1' }, alltotal), // ពណ៌ស្វាយ
                  h('span', ' ('),
                  h('span', { style: 'color: #0958d9' }, t('male_short') + ': ' + male), // ពណ៌ខៀវដិត
                  h('span', ', '),
                  h('span', { style: 'color: #eb2f96' }, t('female_short') + ': ' + female), // ពណ៌ផ្កាឈូក
                  h('span', ') '),
                  selected > 0 ? h('span', [
                      h('span', ' | '),
                      h('span', t('selected') + ': '),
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
            // Also sync filters object
            filters.page = newVal.current_page;
            filters.per_page = newVal.per_page;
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
    filters.page = pagination.current;
    filters.per_page = pagination.pageSize;
    
    router.get(
        route('students.index'),
        { ...filters },
        { preserveState: true, replace: true }
    );

    };

    const deleteStudent = (id) => {
        router.delete(route('students.destroy', id), {
            preserveScroll: true,
            onSuccess: () => {
                message.success(t('msg_student_deleted'))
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
                message.error(t('msg_op_failed'))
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
    generation: findNameById(props.dropdowns?.generations, filters.generation_id, 'generations'),
}))

const selectedMajorDegreeLevel = computed(() => {
    if (!filters.major_degree_level_id || !props.dropdowns?.major_degree_levels) return null;
    const item = props.dropdowns.major_degree_levels.find(i => i.id === Number(filters.major_degree_level_id));
    return item ? `${item.major?.name} (${item.degree_level?.name})` : null;
})


// ── Column-level search (same pattern as Teacher/Index.vue) ──────
const handleSearch = (selectedKeys, confirm) => {
    confirm()
    filters.search = selectedKeys[0] ?? ''
    router.get(
        route('students.index'),
        { ...filters, search: selectedKeys[0] ?? null },
        { preserveState: true, preserveScroll: true }
    )
}

const handleReset = (clearFilters, confirm) => {
    clearFilters()
    confirm()
    filters.search = ''
    router.get(
        route('students.index'),
        { ...filters, search: null },
        { preserveState: true, preserveScroll: true }
    )
}
const activeUserIds = ref(new Set());
const currentTime = ref(Date.now());

onMounted(() => {
    if (window.Echo) {
        window.Echo.join('presence.online')
            .here((users) => {
                users.forEach(u => activeUserIds.value.add(u.id));
            })
            .joining((user) => {
                activeUserIds.value.add(user.id);
            })
            .leaving((user) => {
                activeUserIds.value.delete(user.id);
            });
    }

    const timer = setInterval(() => {
        currentTime.value = Date.now();
    }, 60000);

    onUnmounted(() => {
        clearInterval(timer);
        if (window.Echo) {
            window.Echo.leave('presence.online');
        }
    });
});

const selectedAcademicYearName = computed(() => {
  const item = props.dropdowns.academic_years?.find(y => Number(y.id) === Number(filters.academic_year_id));
  return item ? item.name : '';
});

const selectedGenerationName = computed(() => {
  const item = props.dropdowns.generations?.find(g => Number(g.id) === Number(filters.generation_id));
  return item ? item.generations : '';
});

const selectedShiftName = computed(() => {
  const item = props.dropdowns.shifts?.find(sh => Number(sh.id) === Number(filters.shifts_id));
  return item ? item.name : '';
});


const selectedSemesterName = computed(() => {
  const item = props.dropdowns.semesters?.find(s => Number(s.id) === Number(filters.semesters_id));
  return item ? item.name : '';
});

const isClassFilterActive = computed(() => {
    return !!(
        filters.academic_year_id &&
        filters.semesters_id &&
        filters.shifts_id &&
        filters.major_degree_level_id &&
        filters.year_level
    );
});

const bulkRemoveFromClass = () => {
    if (selectedRowKeys.value.length === 0) return;
    
    Modal.confirm({
        title: 'តើអ្នកប្រាកដជាចង់ដកសិស្សដែលបានជ្រើសរើសចេញពីថ្នាក់នេះមែនទេ?',
        content: 'ការដកសិស្សចេញនឹងលុបប្រវត្តិចុះឈ្មោះសិក្សាក្នុងថ្នាក់នេះរបស់ពួកគេ។',
        okText: 'យល់ព្រម',
        okType: 'danger',
        cancelText: 'បដិសេធ',
        async onOk() {
            try {
                const response = await axios.post('/students/bulk-remove-class', {
                    student_ids: selectedRowKeys.value,
                    academic_year_id: filters.academic_year_id,
                    semester_id: filters.semesters_id,
                    shift_id: filters.shifts_id,
                    major_degree_level_id: filters.major_degree_level_id,
                    year_level: filters.year_level,
                    generation_id: filters.generation_id,
                });

                if (response.data.success) {
                    message.success(response.data.message);
                    selectedRowKeys.value = [];
                    router.reload();
                } else {
                    message.error(response.data.message || 'ប្រតិបត្តិការបរាជ័យ ❌');
                }
            } catch (error) {
                console.error(error);
                message.error(error.response?.data?.message || 'មានបញ្ហាក្នុងការតភ្ជាប់ទៅកាន់ម៉ាសិចនបម្រើ ❌');
            }
        }
    });
};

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
        <div class="no-print">
            <PageHeader :title="t('manage_students')" :sub-title="t('manage_students_desc')">
                <template #extra>
                    <a-button @click="showDrawer">
                        <template #icon><FilterOutlined /></template>
                        {{ t('advanced_filter') }}
                    </a-button>

                    <a-button href="/students/export-template" target="_blank" v-if="hasPermission('academic.students.create')">
                        <template #icon><FileTextOutlined /></template>
                        {{ $t('export_template') || 'Export Template' }}
                    </a-button>

                    <a-button type="primary" style="background-color: #52c41a;" @click="importModalVisible = true" v-if="hasPermission('academic.students.create')">
                        <template #icon><PlusOutlined /></template>
                        {{ $t('import_excel') || 'Import Excel' }}
                    </a-button>

                    <PdfExporter :pdfUrl="exportXlsUrl" :show-drawer="false" v-if="hasPermission('academic.students.view')" />
                    <PdfExporter :pdfUrl="exportPdfUrl" v-if="hasPermission('academic.students.view')" />

                    <BtnCreate @click="openCreateModal" v-if="hasPermission('academic.students.create')" />



                    <A_log :activities="activities" />

            </template>
            
        </PageHeader>

        <Collapse>

                <a-row :gutter="[16, 1]">


                    
                    <a-col :xs="24" :sm="12" :md="12" :lg="8">
                        <a-form-item :label="t('faculty')" :label-col="{ span: 24 }">
                            <a-select v-model:value="filters.faculty_id" :placeholder="t('ph_select')" allow-clear
                                style="width: 100%">
                                <a-select-option v-for="faculty in dropdowns.faculties" :key="faculty.id" :value="faculty.id">
                                    {{ faculty.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="12" :lg="8">
                        <a-form-item :label="t('department')" :label-col="{ span: 24 }">
                            <a-select v-model:value="filters.department_id" :placeholder="t('ph_select')" allow-clear
                                :disabled="!filters.faculty_id"
                                style="width: 100%">
                                <a-select-option v-for="department in filteredDepartments" :key="department.id" :value="department.id">
                                    {{ department.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="12" :lg="8">
                        <a-form-item :label="t('major') + ' / ' + t('degree_level')" :label-col="{ span: 24 }">
                            <a-select v-model:value="filters.major_degree_level_id" :placeholder="t('ph_select')" allow-clear
                                show-search option-filter-prop="label"
                                :disabled="!filters.department_id && !filters.faculty_id"
                                style="width: 100%">
                                <a-select-option v-for="mdl in (filters.department_id ? filteredMajorDegreeLevels : dropdowns.major_degree_levels)" :key="mdl.id" :value="mdl.id" :label="`${mdl.major?.name} (${mdl.degree_level?.name})`">
                                    {{ mdl.major?.name }} ({{ mdl.degree_level?.name }})
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

              
                    <a-col :xs="24" :sm="12" :md="12" :lg="4">
                        <a-form-item :label="t('academic_year')" :label-col="{ span: 24 }">
                            <a-select v-model:value="filters.academic_year_id" :placeholder="t('ph_select')" allow-clear
                                style="width: 100%">
                                <a-select-option v-for="year in dropdowns.academic_years" :key="year.id" :value="year.id">
                                    {{ year.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="12" :lg="4">
                        <a-form-item :label="t('semester')" :label-col="{ span: 24 }">
                            <a-select v-model:value="filters.semesters_id" :placeholder="t('ph_select')" allow-clear
                                :disabled="!filters.academic_year_id"
                                style="width: 100%">
                                <a-select-option v-for="semester in dropdowns.semesters" :key="semester.id"
                                    :value="semester.id">
                                    {{ semester.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :md="12" :lg="3">
                        <a-form-item :label="t('generation')" :label-col="{ span: 24 }">
                            <a-select v-model:value="filters.generation_id" :placeholder="t('ph_select')" allow-clear
                                style="width: 100%">
                                <a-select-option v-for="generation in dropdowns.generations" :key="generation.id"
                                    :value="generation.id">
                                    {{ generation.generations }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    
                         <a-col :xs="24" :sm="12" :md="12" :lg="4">
                        <a-form-item :label="t('shift')" :label-col="{ span: 24 }">
                            <a-select v-model:value="filters.shifts_id" :placeholder="t('ph_select')" allow-clear
                                :disabled="!filters.semesters_id"
                                style="width: 100%">
                                <a-select-option v-for="shift in dropdowns.shifts" :key="shift.id"
                                    :value="shift.id">
                                    {{ shift.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>


                    <a-col :xs="24" :sm="12" :md="12" :lg="4">
                        <a-form-item :label="t('year')" :label-col="{ span: 24 }">
                            <a-radio-group v-model:value="filters.year_level"
                              
                                button-style="solid" class="w-full">
                                <a-radio-button value="">{{ t('all') }}</a-radio-button>
                                <a-radio-button value="1">1</a-radio-button>
                                <a-radio-button value="2">2</a-radio-button>
                                <a-radio-button value="3">3</a-radio-button>
                                <a-radio-button value="4">4</a-radio-button>
                            </a-radio-group>
                        </a-form-item>
                    </a-col>






                    <a-col :span="24">
                            <a-checkbox :checked="filters.address_show_details === 1"
                                @change="e => { filters.address_show_details = e.target.checked ? 1 : 0; applyFilter() }">
                                 {{ t('address_label') }}
                            </a-checkbox>
                            <a-checkbox :checked="filters.mom_show_details === 1"
                                @change="e => { filters.mom_show_details = e.target.checked ? 1 : 0; applyFilter() }">
                                 {{ t('mother_label') }}
                            </a-checkbox>
                            <a-checkbox :checked="filters.dad_show_details === 1"
                                @change="e => { filters.dad_show_details = e.target.checked ? 1 : 0; applyFilter() }">
                                 {{ t('father_label') }}
                            </a-checkbox>
                            <a-checkbox :checked="filters.major_show_details === 1"
                                @change="e => { filters.major_show_details = e.target.checked ? 1 : 0; applyFilter() }">
                                 {{ t('major_label') }}
                            </a-checkbox>
                            <!-- <a-checkbox :checked="filters.scholarship_show_details === 1"
                                @change="e => { filters.scholarship_show_details = e.target.checked ? 1 : 0; applyFilter() }">
                                💰 {{ t('scholarship') }}
                            </a-checkbox>
                            <a-checkbox :checked="filters.debt_show_details === 1"
                                @change="e => { filters.debt_show_details = e.target.checked ? 1 : 0; applyFilter() }">
                                📊 {{ t('total_debt') }}
                            </a-checkbox> -->
                    </a-col>
                </a-row>

            
        </Collapse>
        
        <StudentForm 
            v-model:open="modalVisible"
            :student="selectedStudent" 
            :mode="formMode" 
            :academic-years="dropdowns.academic_years"
            @saved="onSaved" 
            @cancel="closeModal"
            @createsuccess="handleSaved" 
            @updatesuccess="applyFilter" 
        />

        <a-drawer :title="t('advanced_filter')" placement="right"  width="min(100vw, 900px)"  :open="drawerVisible"
            @close="onDrawerClose">
            <template #extra>
                <a-button style="margin-right: 8px" @click="resetFilters">{{ t('reset') }}</a-button>
                <a-button type="primary" @click="applyFilter">{{ t('ok') }}</a-button>
            </template>
            <a-form layout="vertical">
                <!-- Search Box at Top -->
                <a-row :gutter="[16, 16]">
                    <a-col :span="24">
                        <a-form-item :label="t('search')" :label-col="{ span: 24 }">
                            <a-input-search 
                                v-model:value="filters.search" 
                                :placeholder="t('ph_search')" 
                                allow-clear
                                @search="applyFilter"
                            />
                        </a-form-item>
                    </a-col>
                </a-row>

                <!-- Basic Filters Section -->
                <a-divider style="border-color: #52c41a; margin: 16px 0;" dashed orientation="left">
                    <span style="font-weight: 600;">📋 {{ t('basic_info') }}</span>
                </a-divider>
                <a-row :gutter="[16, 16]">
                    <a-col :xs="24" :sm="12" :md="12" :lg="8">
                        <a-form-item :label="t('verification_status')" :label-col="{ span: 24 }">
                            <a-select v-model:value="filters.verification_status" :placeholder="t('ph_select_status')"
                                allow-clear style="width: 100%">
                                <a-select-option value="">
                                    <span class="status-dot all"></span> {{ t('all') }} ({{ stats.total }})
                                </a-select-option>
                                <a-select-option value="unverified">
                                    <span class="status-dot unverified"></span> {{ t('unverified') }} ({{ stats.unverified }})
                                </a-select-option>
                                <a-select-option value="pending">
                                    <span class="status-dot pending"></span> {{ t('pending') }} ({{ stats.pending }})
                                </a-select-option>
                                <a-select-option value="verified">
                                    <span class="status-dot verified"></span> {{ t('verified') }} ({{ stats.verified }})
                                </a-select-option>
                                <a-select-option value="rejected">
                                    <span class="status-dot rejected"></span> {{ t('rejected') }} ({{ stats.rejected }})
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="12" :lg="8">
                        <a-form-item :label="t('gender')" :label-col="{ span: 24 }">
                            <a-select v-model:value="filters.gender" :placeholder="t('ph_select_gender')" allow-clear
                                style="width: 100%">
                                <a-select-option v-for="g in dropdowns.genders" :key="g" :value="g">
                                    {{ t(g) }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="12" :lg="8">
                        <a-form-item :label="t('new_students_days')" :label-col="{ span: 24 }">
                            <a-select v-model:value="filters.is_new_days" :placeholder="t('new_students_days')" allow-clear>
                                <a-select-option value="2">2 Days</a-select-option>
                                <a-select-option value="3">3 Days</a-select-option>
                                <a-select-option value="5">5 Days</a-select-option>
                                <a-select-option value="7">7 Days</a-select-option>
                                <a-select-option value="10">10 Days</a-select-option>
                                <a-select-option value="30">30 Days</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>

                <!-- Date Range Section -->
                <a-row :gutter="[16, 16]">
                    <a-col :xs="24" :sm="12" :md="12" :lg="12">
                        <a-form-item :label="t('start_date_ph')" :label-col="{ span: 24 }">
                            <a-date-picker v-model:value="filters.start_date" valueFormat="YYYY-MM-DD"
                                style="width: 100%" />
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="12" :lg="12">
                        <a-form-item :label="t('end_date_ph')" :label-col="{ span: 24 }">
                            <a-date-picker v-model:value="filters.end_date" valueFormat="YYYY-MM-DD"
                                style="width: 100%" />
                        </a-form-item>
                    </a-col>
                </a-row>

                <!-- Academic Structure Section -->
                <a-divider style="border-color: #1890ff; margin: 16px 0;" dashed orientation="left">
                    <span style="font-weight: 600;">🏛️ {{ t('academic_structure') }}</span>
                </a-divider>


                <a-row :gutter="[16, 16]">
                    <a-col :xs="24" :sm="12" :md="12" :lg="8">
                        <a-form-item :label="t('faculty')" :label-col="{ span: 24 }">
                            <a-select v-model:value="filters.faculty_id" :placeholder="t('ph_select')" allow-clear
                                style="width: 100%">
                                <a-select-option v-for="faculty in dropdowns.faculties" :key="faculty.id" :value="faculty.id">
                                    {{ faculty.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="12" :lg="8">
                        <a-form-item :label="t('department')" :label-col="{ span: 24 }">
                            <a-select v-model:value="filters.department_id" :placeholder="t('ph_select')" allow-clear
                                :disabled="!filters.faculty_id"
                                style="width: 100%">
                                <a-select-option v-for="department in filteredDepartments" :key="department.id" :value="department.id">
                                    {{ department.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="12" :lg="8">
                        <a-form-item :label="t('major') + ' / ' + t('degree_level')" :label-col="{ span: 24 }">
                            <a-select v-model:value="filters.major_degree_level_id" :placeholder="t('ph_select')" allow-clear
                                show-search option-filter-prop="label"
                                :disabled="!filters.department_id && !filters.faculty_id"
                                style="width: 100%">
                                <a-select-option v-for="mdl in (filters.department_id ? filteredMajorDegreeLevels : dropdowns.major_degree_levels)" :key="mdl.id" :value="mdl.id" :label="`${mdl.major?.name} (${mdl.degree_level?.name})`">
                                    {{ mdl.major?.name }} ({{ mdl.degree_level?.name }})
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>

                <!-- Study Details Section -->
                <a-divider style="border-color: #faad14; margin: 16px 0;" dashed orientation="left">
                    <span style="font-weight: 600;">📚 {{ t('study_info') }}</span>
                </a-divider>
                <a-row :gutter="[16, 16]">
                    <a-col :xs="24" :sm="12" :md="12" :lg="8">
                        <a-form-item :label="t('academic_year')" :label-col="{ span: 24 }">
                            <a-select v-model:value="filters.academic_year_id" :placeholder="t('ph_select')" allow-clear
                                style="width: 100%">
                                <a-select-option v-for="year in dropdowns.academic_years" :key="year.id" :value="year.id">
                                    {{ year.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="12" :lg="8">
                        <a-form-item :label="t('semester')" :label-col="{ span: 24 }">
                            <a-select v-model:value="filters.semesters_id" :placeholder="t('ph_select')" allow-clear
                                :disabled="!filters.academic_year_id"
                                style="width: 100%">
                                <a-select-option v-for="semester in dropdowns.semesters" :key="semester.id"
                                    :value="semester.id">
                                    {{ semester.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :md="12" :lg="8">
                        <a-form-item :label="t('generation')" :label-col="{ span: 24 }">
                            <a-select v-model:value="filters.generation_id" :placeholder="t('ph_select')" allow-clear
                                style="width: 100%">
                                <a-select-option v-for="generation in dropdowns.generations" :key="generation.id"
                                    :value="generation.id">
                                    {{ generation.generations }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>


                <a-row :gutter="[16, 16]">
                    <a-col :xs="24" :sm="12" :md="12" :lg="8">
                        <a-form-item :label="t('year')" :label-col="{ span: 24 }">
                            <a-radio-group v-model:value="filters.year_level"
                              
                                button-style="solid" class="w-full">
                                <a-radio-button value="">{{ t('all') }}</a-radio-button>
                                <a-radio-button value="1">1</a-radio-button>
                                <a-radio-button value="2">2</a-radio-button>
                                <a-radio-button value="3">3</a-radio-button>
                                <a-radio-button value="4">4</a-radio-button>
                            </a-radio-group>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="12" :lg="8">
                        <a-form-item :label="t('shift')" :label-col="{ span: 24 }">
                            <a-select v-model:value="filters.shifts_id" :placeholder="t('ph_select')" allow-clear
                                :disabled="!filters.semesters_id"
                                style="width: 100%">
                                <a-select-option v-for="shift in dropdowns.shifts" :key="shift.id"
                                    :value="shift.id">
                                    {{ shift.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="12" :lg="8">
                        <a-form-item :label="t('order')" :label-col="{ span: 24 }">
                            <a-select v-model:value="filters.sort_order" :placeholder="t('order')" allow-clear>
                                <a-select-option value="ascend">Ascending (A → Z)</a-select-option>
                                <a-select-option value="descend">Descending (Z → A)</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>

                <!-- Status & Registration Section -->
                <a-divider style="border-color: #f5222d; margin: 16px 0;" dashed orientation="left">
                    <span style="font-weight: 600;">✓ {{ t('enrollment_status') }}</span>
                </a-divider>
                <a-row :gutter="[16, 16]">
                    <a-col :span="24">
                        <a-space direction="vertical" style="width: 100%;">
                            <div style="display: flex; gap: 16px; flex-wrap: wrap;">
                                <a-checkbox :checked="filters.has_register == 1" @change="e => { filters.has_register = e.target.checked ? 1 : 0; applyFilter(); }">
                                    ✓ {{ t('has_registration') }} (Financial)
                                </a-checkbox>
                                <a-checkbox :checked="filters.no_has_register == 1" @change="e => { filters.no_has_register = e.target.checked ? 1 : 0; applyFilter(); }">
                                    ✗ {{ t('no_registration') }}
                                </a-checkbox>
                            </div>
                            <div style="display: flex; gap: 16px; flex-wrap: wrap;">
                                <a-checkbox :checked="filters.has_enrollment == 1" @change="e => { filters.has_enrollment = e.target.checked ? 1 : 0; applyFilter(); }">
                                    ✓ បាន enrolled (Class Assigned)
                                </a-checkbox>
                                <a-checkbox :checked="filters.no_enrollment == 1" @change="e => { filters.no_enrollment = e.target.checked ? 1 : 0; applyFilter(); }">
                                    ✗ មិនទាន់ enrolled
                                </a-checkbox>
                            </div>
                        </a-space>
                    </a-col>
                </a-row>

                <!-- Display Options Section -->
                <a-divider style="border-color: #722ed1; margin: 16px 0;" dashed orientation="left">
                    <span style="font-weight: 600;">👁️ {{ t('show_table_details') }}</span>
                </a-divider>

  
                <a-row :gutter="[16, 16]">
                    <a-col :span="24">
                            <a-checkbox :checked="filters.address_show_details === 1"
                                @change="e => { filters.address_show_details = e.target.checked ? 1 : 0; applyFilter() }">
                                 {{ t('address_label') }}
                            </a-checkbox>
                            <a-checkbox :checked="filters.mom_show_details === 1"
                                @change="e => { filters.mom_show_details = e.target.checked ? 1 : 0; applyFilter() }">
                                 {{ t('mother_label') }}
                            </a-checkbox>
                            <a-checkbox :checked="filters.dad_show_details === 1"
                                @change="e => { filters.dad_show_details = e.target.checked ? 1 : 0; applyFilter() }">
                                 {{ t('father_label') }}
                            </a-checkbox>
                            <a-checkbox :checked="filters.major_show_details === 1"
                                @change="e => { filters.major_show_details = e.target.checked ? 1 : 0; applyFilter() }">
                                 {{ t('major_label') }}
                            </a-checkbox>
                              <!-- 
                        <a-checkbox :checked="filters.scholarship_show_details === 1"
                                @change="e => { filters.scholarship_show_details = e.target.checked ? 1 : 0; applyFilter() }">
                                 {{ t('scholarship') }}
                            </a-checkbox>
                            <a-checkbox :checked="filters.debt_show_details === 1"
                                @change="e => { filters.debt_show_details = e.target.checked ? 1 : 0; applyFilter() }">
                                 {{ t('total_debt') }}
                            </a-checkbox>
                        -->
                    </a-col>
                </a-row>

               
           
            </a-form>


                      <a-flex wrap="wrap" gap="small">   
                 
                            <PdfExporter :pdfUrl="exportPdfUrlcard">
                                <template #button-label>
                                    <span>{{ $t('card') }}</span>
                                </template>
                            </PdfExporter>

                              <PdfExporter :pdfUrl="exportXlsUrl" :show-drawer="false">
                </PdfExporter>
                
                <PdfExporter :pdfUrl="exportPdfUrl" >
                </PdfExporter>
                



                            <PdfExporter :pdfUrl="exportXlsUrl" :show-drawer="false">
                                <template #button-label>{{ $t('ដាក់ពិនទុក') }}
                                </template>
                            </PdfExporter>


                            <!-- <a type="button"  target="_blank" 
                            :href="`/timetables/pdf?major_degree_level_id=${filters?.major_degree_level_id}&academic_years_id=${filters.academic_year_id}&generation_id=${filters.generation_id}&shift_id=${filters.shifts_id}&semester_id=${filters.semesters_id}&year_level=${filters.year_level}
                              
                          ` ">
                               <a-button type="primary">
                                  ទាញយកកាវិភាគ 
                                </a-button>
                            </a> -->


                          </a-flex>


        </a-drawer>
             


        <div v-if="selectedRowKeys.length > 0" class="mt-2">
            <a-space>
                <a-button type="primary" size="small" @click="bulkRegisterModalVisible = true" v-if="hasPermission(['academic.students.create', 'academic.students.edit'])">
                    <template #icon><FileTextOutlined /></template>
                    ចុះឈ្មោះវគ្គសិក្សា ({{ selectedRowKeys.length }})
                </a-button>
                <a-button type="primary" size="small" @click="bulkEnrollModalVisible = true" v-if="hasPermission('academic.students.edit')">
                    <template #icon><TeamOutlined /></template>
                    បញ្ចូលថ្នាក់ ({{ selectedRowKeys.length }})
                </a-button>
                
                <a-button type="primary" style="background-color: #722ed1;" size="small" @click="upgradeModalVisible = true" v-if="hasPermission('academic.students.edit')">
                    <template #icon><HistoryOutlined /></template>
                    {{ $t('upgrade_student') || 'Upgrade/Promote' }} ({{ selectedRowKeys.length }})
                </a-button>

                <a-button type="dashed" size="small" @click="luckyDrawVisible = true" style="border-color: #ff9800; color: #ff9800;" v-if="hasPermission('academic.students.view')">
                    <template #icon><GiftOutlined /></template>
                    ចាប់ឆ្នោត (Draw)
                </a-button>
                <a-button type="dashed" size="small" @click="groupRandomizerVisible = true" style="border-color: #4f46e5; color: #4f46e5;" v-if="hasPermission('academic.students.view')">
                    <template #icon><UsergroupAddOutlined /></template>
                    ចាប់ក្រុម (Groups)
                </a-button>
                <a-button type="primary" danger size="small" @click="bulkRemoveFromClass" v-if="hasPermission('academic.students.delete') && isClassFilterActive">
                    <template #icon><UserDeleteOutlined /></template>
                    ដកចេញពីថ្នាក់ ({{ selectedRowKeys.length }})
                </a-button>
                <a-button type="primary" danger size="small" v-if="hasPermission('academic.students.delete')">
                    {{ t('delete_selected') }} ({{ selectedRowKeys.length }})
                </a-button>
            </a-space>
        </div>

        

                <a-flex-item >   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">{{ t('academic_year') }}:</span>

                    {{ selectedNames.academicYear || '............' }}
                </a-flex-item>

                  <a-flex-item >   

                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">{{ t('semester') }}:</span>
                {{ selectedNames.semester || '............' }}
                </a-flex-item>

            
                  <a-flex-item >   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">{{ t('shift') }}:</span>
                {{ selectedNames.shift || '............' }}
                </a-flex-item>
                <a-flex-item>   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">{{ t('year') }}:</span>
            {{ filters.year_level || '............' }} 
                </a-flex-item>

                <a-flex-item>   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">{{ t('generation') }}:</span>
            {{ selectedNames.generation || '............' }} 
                </a-flex-item>
            

                <a-flex-item>   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">{{ t('major') }}/{{ t('degree_level') }}:</span>
            {{ selectedMajorDegreeLevel || '............' }}
                </a-flex-item>

                
          


                <a-flex-item>   
         </a-flex-item>



        <a-table
            :data-source="studentsList"
            :pagination="paginationConfig"
            @change="handleTableChange"
            row-key="id"
            bordered
            size="small"
            :row-selection="rowSelection"
            :scroll="{ x: 'max-content' }"
        >
            <!-- 🔍 Custom Search Dropdown (Code / Name) — same as Teacher/Index.vue -->
            <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                <div style="padding: 8px">
                    <a-input
                        ref="searchInput"
                        :placeholder="t('search_student_ph')"
                        :value="selectedKeys[0]"
                        style="width: 210px; margin-bottom: 8px; display: block"
                        @change="e => setSelectedKeys(e.target.value ? [e.target.value] : [])"
                        @pressEnter="handleSearch(selectedKeys, confirm)"
                    />
                    <a-button
                        type="primary"
                        size="small"
                        style="width: 90px; margin-right: 8px"
                        @click="handleSearch(selectedKeys, confirm)"
                    >
                        <template #icon><SearchOutlined /></template>
                        {{ t('search') }}
                    </a-button>
                    <a-button size="small" style="width: 90px" @click="handleReset(clearFilters, confirm)">
                        {{ t('reset') }}
                    </a-button>
                </div>
            </template>

            <!-- Filter Icon -->
            <template #customFilterIcon="{ filtered }">
                <search-outlined :style="{ color: filtered ? '#108ee9' : undefined }" />
            </template>

            <!-- Blue column title when filter is active -->
            <template #headerCell="{ column }">
                <span v-if="(column.key === 'code' || column.key === 'name') && filters.search" style="color: #1890ff">
                    {{ column.title }}
                </span>
            </template>

            <a-table-column :title="$t('avatar')" key="avatar" >
               <template #default="{ record }">
                   <AvatarTable 
                        :avatar="record.user_information?.avatar" 
                        :name="record.user_information?.first_name + ' ' + record.user_information?.last_name"
                        :is-online="activeUserIds.has(record.user_information?.user_id)"
                        :last-seen-at="record.last_seen_at"
                   />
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



            <a-table-column
                :title="$t('code')"
                dataIndex="code"
                key="code"
                :sorter="true"
                :sort-order="filters.sort_field === 'code' ? filters.sort_order : null"
                :custom-filter-dropdown="true"
                :filtered-value="filters.search ? [filters.search] : null"
            />

            <a-table-column
                :title="$t('name')"
                dataIndex="name"
                key="name"
                :sorter="true"
                :sort-order="filters.sort_field === 'name' ? filters.sort_order : null"
                :custom-filter-dropdown="true"
                :filtered-value="filters.search ? [filters.search] : null"
            >
                <template #default="{ record }">
                    <div class="flex flex-col">
                        <div class="flex items-center gap-2">
                            <span class="font-bold">
                                {{ record.user_information.last_name }} {{ record.user_information.first_name }}
                            </span>
                            
                            <a-tooltip v-if="activeUserIds.has(record.user_information?.user_id)" :title="t('user_is_online')">
                                <a-tag color="success" class="!border-none !bg-emerald-500/10 !text-emerald-600 !px-1.5 !rounded-full !text-[8px] font-black uppercase">
                                    <template #icon><span class="inline-block w-1 h-1 rounded-full bg-emerald-500 animate-pulse mr-1"></span></template>
                                    Online
                                </a-tag>
                            </a-tooltip>
                        </div>
                        
                        <!-- Last Active Tag for Students -->
                        <template v-if="!activeUserIds.has(record.user_information?.user_id) && record.last_seen_at">
                            <a-tag :bordered="false" class="!bg-slate-100 dark:!bg-white/5 !text-slate-500 !px-1.5 !rounded-full !text-[8px] font-medium w-fit mt-0.5">
                                <template #icon><span class="inline-block w-1 h-1 rounded-full bg-slate-400 mr-1"></span></template>
                                {{ t('active') || 'Active' }} {{ dayjs(record.last_seen_at).fromNow() }}
                                <span v-show="false">{{ currentTime }}</span>
                            </a-tag>
                        </template>
                    </div>
                </template>
            </a-table-column>


         <a-table-column :title="$t('major')" width="150px" v-if="filters.major_show_details">
                <template #default="{ record }">
                    <div v-if="record.latest_enrollment?.curriculum" style="font-size: 11px; line-height: 1.6;">
                        <div>
                            <a-typography-text type="secondary">{{ t('major') }}: </a-typography-text>
                            <span class="font-semibold">{{ record.latest_enrollment.curriculum.major_degree_level?.major?.name }}</span>
                        </div>
                        <div>
                            <a-typography-text type="secondary">{{ t('year') }}: </a-typography-text>
                            <span>{{ record.latest_enrollment.curriculum.year_level }}</span>
                        </div>
                        <div>
                            <a-typography-text type="secondary">{{ t('generation') }}: </a-typography-text>
                            <span>{{ record.latest_enrollment.curriculum.generation?.generations }}</span>
                        </div>
                        <div>
                            <a-typography-text type="secondary">{{ t('shift') }}: </a-typography-text>
                            <span>{{ record.latest_enrollment.curriculum.study_shift?.name }}</span>
                        </div>
                    </div>
                    <span v-else>-</span>
                </template>
            </a-table-column>



            <a-table-column :title="t('gender')"
    :filters="[
                { text: t('male'), value: 'male' },
                { text: t('female'), value: 'female' }
            ]" :filter-multiple="false" :filtered-value="filters.gender ? [filters.gender] : null"

            >
                <template #default="{ record }">{{ t(record.user_information.gender) }}</template>
            </a-table-column>
            
            <a-table-column :title="$t('scholarship')" key="scholarship" v-if="filters.scholarship_show_details">
                <template #default="{ record }">
                    <div v-if="record.active_scholarship?.scholarship">
                        <a-tag color="green">{{ record.active_scholarship.scholarship.name }}</a-tag>
                        <br />
                        <small class="text-success">{{ record.active_scholarship.scholarship.discount_percent }}%</small>
                    </div>
                    <div v-else>
                        <a-tag color="orange">{{ t('paying_fee') }}</a-tag>
                    </div>
                </template>
            </a-table-column>

            <a-table-column :title="t('total_debt')" key="total_debt" v-if="filters.debt_show_details" align="right">
                <template #default="{ record }">
                    <span 
                        :style="{ 
                            color: record.registrations?.reduce((acc, reg) => acc + (Number(reg.final_fee) - reg.payments?.reduce((pAcc, p) => pAcc + Number(p.amount_paid), 0)), 0) > 0 ? '#ff4d4f' : '#52c41a',
                            fontWeight: record.registrations?.reduce((acc, reg) => acc + (Number(reg.final_fee) - reg.payments?.reduce((pAcc, p) => pAcc + Number(p.amount_paid), 0)), 0) > 0 ? 'bold' : 'normal'
                        }"
                    >
                         {{ 
                            '$' + record.registrations?.reduce((acc, reg) => acc + (Number(reg.final_fee) - reg.payments?.reduce((pAcc, p) => pAcc + Number(p.amount_paid), 0)), 0).toFixed(2)
                         }}
                    </span>
                </template>
            </a-table-column>

            <a-table-column :title="$t('dob')">
                <template #default="{ record }">
                    {{ formatDateLocalized(record.user_information?.dob) }}
                </template>
            </a-table-column>


            <a-table-column :title="$t('phone')">
                <template #default="{ record }">{{ record.user_information.phone || 'N/A' }}</template>
            </a-table-column>

            <a-table-column :title="$t('email')">
                <template #default="{ record }">{{ record.user_information?.user?.email || record.user_information?.email || 'N/A' }}</template>
            </a-table-column>

     

  


            <!-- <a-table-column :title="$t('status')" key="status">
                <template #default="{ record }">
                    <a-select v-model:value="record.verification_status" 
                    :disabled="!hasPermission('academic.students.edit')"
                    size="small" @change="(value) => updateVerification(record.id, value)">
                        <a-select-option value="unverified">
                            <span class="status-dot unverified"></span> {{ t('unverified') }}
                       </a-select-option>
                        <a-select-option value="pending">
                            <span class="status-dot pending"></span> {{ t('pending') }}
                        </a-select-option>
                        <a-select-option value="verified">
                            <span class="status-dot verified"></span> {{ t('verified') }}
                        </a-select-option>
                        <a-select-option value="rejected">
                            <span class="status-dot rejected"></span> {{ t('rejected') }}
                        </a-select-option>
                    </a-select>
                </template>
            </a-table-column> -->



            <a-table-column :title="$t('status')" key="status">
                <template #default="{ record }">
                  <span v-if="record.is_new" class="badge-new">
                     New
                    </span>
                </template>
            </a-table-column>
            <!-- ✅ ACTION BUTTONS -->
            <a-table-column title="Action" key="action" 
             align="center"
    fixed="right"
    v-if="hasPermission(['academic.students.view', 'academic.students.edit', 'academic.students.delete'])">
                <template #default="{ record }">
                               <a-space v-if="hasPermission(['academic.students.view', 'academic.students.edit', 'academic.students.delete'])">
                                             <Link :href="`/students/${record.id}`" preserve-scroll v-if="hasPermission('academic.students.view')">
                                                    <BtnView />
                                            </Link>
                                         <BtnEdit @click="openEditModal(record)" v-if="hasPermission('academic.students.edit')" />
                                     <!-- Delete (Popconfirm) -->
                                        <a-popconfirm v-if="hasPermission('academic.students.delete')" :title="t('delete_student_confirm')" :ok-text="t('delete')" :cancel-text="t('cancel')"
                                                  ok-type="danger" @confirm="deleteStudent(record.id)">
                                                 <BtnDelete />
                                        </a-popconfirm>
                               </a-space>
                </template>
            </a-table-column>

        </a-table>

        
        <BulkEnrollmentModal
            v-model:open="bulkEnrollModalVisible"
            :student-ids="selectedRowKeys"
            :dropdowns="dropdowns"
            @success="() => { selectedRowKeys = []; applyFilter(); }"
        />

        <BulkRegistrationModal
            v-model:open="bulkRegisterModalVisible"
            :student-ids="selectedRowKeys"
            :dropdowns="dropdowns"
            @success="() => { selectedRowKeys = []; applyFilter(); }"
        />
        
        <StudentUpgradeModal
            v-model:open="upgradeModalVisible"
            :student-ids="selectedRowKeys"
            :dropdowns="dropdowns"
            @success="() => { selectedRowKeys = []; applyFilter(); }"
        />

        <StudentImportModal
            v-model:open="importModalVisible"
            @success="() => { applyFilter(); }"
        />

        <LuckyDrawModal
            v-model:open="luckyDrawVisible"
            :students="selectedStudentsObjects"
        />
        <GroupRandomizerModal
            v-model:open="groupRandomizerVisible"
            :students="selectedStudentsObjects"/>
        </div>

        <!-- DEDICATED PRINT LAYOUT (only shows when printing) -->
        <PrintReportLayout
            title="បញ្ជីរាយនាមនិស្សិតផ្លូវការ (Official Student Enrollment Directory)"
            :sub-title="[
                selectedDegreeName ? `កម្រងសិក្សា៖ ${selectedDegreeName}` : '',
                selectedMajorName ? `ជំនាញ៖ ${selectedMajorName}` : '',
                selectedAcademicYearName ? `ឆ្នាំសិក្សា៖ ${selectedAcademicYearName}` : '',
                selectedSemesterName ? `ឆមាស៖ ឆមាសទី ${selectedSemesterName}` : '',
                selectedGenerationName ? `ជំនាន់៖ ជំនាន់ទី ${selectedGenerationName}` : '',
                selectedShiftName ? `វេន៖ ${selectedShiftName}` : '',
                filters.year_level ? `ឆ្នាំទី ${filters.year_level}` : ''
            ].filter(Boolean).join(' | ')"
            :faculty-name="''"
            landscape
        >
            <div class="print-section mb-12">
                <table class="print-table w-full">
                    <thead>
                        <tr>
                            <th style="width: 50px;">ល.រ</th>
                            <th style="width: 100px;">អត្តលេខ</th>
                            <th>គោត្តនាម-នាមខ្លួន</th>
                            <th>ឈ្មោះឡាតាំង</th>
                            <th style="width: 60px;">ភេទ</th>
                            <th style="width: 100px;">ថ្ងៃខែឆ្នាំកំណើត</th>
                            <th>ជំនាញសិក្សា</th>
                            <th style="width: 80px;">ឆ្នាំទី</th>
                            <th style="width: 100px;">ជំនាន់</th>
                            <th style="width: 100px;">វេនសិក្សា</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(student, index) in studentsList" :key="student.id">
                            <td class="text-center">{{ index + 1 }}</td>
                            <td class="text-center font-bold">{{ student.code }}</td>
                            <td class="font-bold">{{ student.khmer_name || (student.last_name + ' ' + student.first_name) }}</td>
                            <td class="italic" style="text-align: left;">{{ student.latin_name || (student.latin_last_name + ' ' + student.latin_first_name) }}</td>
                            <td class="text-center">{{ student.gender === 'Female' || student.gender === 'female' || student.gender === 'ស្រី' ? 'ស្រី' : 'ប្រុស' }}</td>
                            <td class="text-center">
                                {{ student.dob ? dayjs(student.dob).format('DD/MM/YYYY') : '—' }}
                            </td>
                            <td>{{ student.major?.name || '—' }}</td>
                            <td class="text-center">{{ student.year_level || '—' }}</td>
                            <td class="text-center">{{ student.generation?.generations || '—' }}</td>
                            <td class="text-center">{{ student.shift?.name || '—' }}</td>
                        </tr>
                        <tr v-if="studentsList.length === 0">
                            <td colspan="10" class="text-center py-4 text-slate-400">គ្មានទិន្នន័យ</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </PrintReportLayout>
</template>






