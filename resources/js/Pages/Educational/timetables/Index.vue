<script setup>
    import { ref, computed ,reactive, watch } from "vue";
    import {  router , useForm } from "@inertiajs/vue3";
    import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
    import axios from "axios";
    import { message } from "ant-design-vue";
    import { useI18n } from 'vue-i18n'

    const { t } = useI18n()
    import { MoreOutlined } from '@ant-design/icons-vue';


  import CanPermission from '@/Pages/Permissions/CanPermission.vue'


    const props = defineProps({
        grouped: Object,
        timeSlots: Object,
        options: Object,
        filters: Object,
        cheack:Object,
   
    })

    const grouped = computed(() => props.grouped);
    const timeSlots = computed(() => props.timeSlots);
    
    const majors = computed(() => props.options.majors);
    const major_degree_levels = computed(() => props.options.major_degree_levels);


    const teachers = computed(() => props.options.teachers);
    const rooms = computed(() => props.options.rooms);
    const semesters = computed(() => props.options.semesters);
    const shifts = computed(() => props.options.shifts);
    const generations = computed(() => props.options.generations); 
    const academic_years = computed(() => props.options.academic_years);
    const subjects = computed(() => props.options.subjects);

    const days = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];

    // Convert backend → table rows
    const tableRows = computed(() => {
        return Object.values(grouped.value).map((row) => {
            const result = { time: row.time };
            days.forEach((d) => (result[d] = row.days[d] ?? null));
            return result;
        });
    });

    // Create/Edit Modal
    const isCreateModal = ref(false);
    const isEditModal = ref(false);


    const form = useForm({
        id: null,
        major_degree_level_id: null,
        academic_year_id: null,
        subject_id:null,
        
        teacher_id: null,
        room_id: null,
        semester_id: null,
        time_slots_id: null,
        year_level: null,          
        generation_id: null ,       
        shift_id:null
 
    });



    const openCreate = (timeRange, day) => {
        form.reset();      // Reset ទិន្នន័យចាស់ចោល
        form.clearErrors(); // Clear error ពណ៌ក្រហមចោល

        form.id = null;
        form.major_degree_level_id = props.filters?.major_degree_level_id ? Number(props.filters.major_degree_level_id) : null;



        form.academic_year_id = props.filters?.academic_year_id != null ? Number(props.filters.academic_year_id) : null;

        form.subject_id = null; // You may want to set default subject later


        // NEW fields
        form.year_level = props.filters?.year_level != null ? props.filters.year_level : null;
        form.generation_id = props.filters?.generation_id != null ? Number(props.filters.generation_id) : null;

        form.shift_id =props.filters?.shift_id !=null? Number(props.filters?.shift_id):null

        form.teacher_id = props.filters?.teacher_id ? Number(props.filters.teacher_id) : null;



        form.room_id = props.filters?.room_id ? Number(props.filters.room_id) : null;
        form.semester_id = props.filters?.semester_id ? Number(props.filters.semester_id) : null;
        form.time_slots_id = null;

        // រក TimeSlot ID
        const ts = timeSlots.value.find(
            (t) => `${t.session_time_start} - ${t.session_time_end}` === timeRange && t.session_day === day
        );

        if (ts) {
            form.time_slots_id = ts.id;
        }

        isCreateModal.value = true;
    };

    const openCreateFromGrid = (timeRange, day) => {
        openCreate(timeRange, day);
    };

    // ៤. កែ openEdit (Assign ចូលផ្ទាល់ដូចគ្នា)
    const openEdit = (slot) => {
        form.clearErrors();
        form.id = slot.id;
        

        form.teacher_id = slot.teacher_id;
        form.room_id = slot.room_id;
        form.semester_id = slot.semester_id;
        form.time_slots_id = slot.time_slots_id;
        isEditModal.value = true;
    };



    // Create submit
    // ២. ពេល Submit (កូដខ្លីជាងមុនច្រើន)
    const submitCreate = () => {
        form.post("/timetables", {
            onSuccess: () => {
                message.success(t('msg_created_successfully'));
                isCreateModal.value = false;
            },
            onError: () => {
                // មិនបាច់សរសេរអីទេ Inertia បោះចូល form.errors ស្វ័យប្រវត្តិ

                const firstError = Object.values(errors)[0];
                message.error(firstError || "មានបញ្ហាកើតឡើង");
            }
        });
    };


    const submitUpdate = () => {
        axios.put(`/timetables/${form.value.id}`, form.value)
            .then(() => {
                message.success(t('msg_updated_successfully'));
                isEditModal.value = false;
                applyFilter()
            })
            .catch(() => {
                message.error(t('msg_update_failed'));
            });
    };


    // DELETE
    const deleteSlot = (id) => {
        axios.delete(`/timetables/${id}`)
            .then(() => {
                message.success(t('msg_deleted'));
                applyFilter
            })
            .catch(() => {
                message.error(t('msg_delete_failed'));
            });
    };


    const getTimeSlotId = (timeRange, day) => {
        return timeSlots.value.find(
            ts =>
                `${ts.session_time_start} - ${ts.session_time_end}` === timeRange &&
                ts.session_day === day
        )?.id ?? null;
    };











    // ===================== FILTERS ====================='
    // used  Number  '
    const filter = reactive({
        // major_id: props.filters?.major_id != null ? Number(props.filters.major_id) : null,
        major_degree_level_id: props.filters?.major_degree_level_id != null ? Number(props.filters.major_degree_level_id) : null,

        academic_years_id: props.filters?.academic_years_id != null ? Number(props.filters.academic_years_id) : null, // match template
        generation_id: props.filters?.generation_id != null ? Number(props.filters.generation_id) : null,
        shift_id: props.filters?.shift_id != null ? Number(props.filters.shift_id) : null,
        teacher_id: props.filters?.teacher_id != null ? Number(props.filters.teacher_id) : null,
        room_id: props.filters?.room_id != null ? Number(props.filters.room_id) : null,
        semester_id: props.filters?.semester_id != null ? Number(props.filters.semester_id) : null,
        year_level: props.filters?.year_level || null,
        subject_id: props.filters?.subject_id != null ? Number(props.filters.subject_id) : null,
        time_slots_id: props.filters?.time_slots_id != null ? Number(props.filters.time_slots_id) : null,
        show_shared: props.filters?.show_shared === 'true' || props.filters?.show_shared === true,
        show_details: props.filters?.show_details === 'true' || props.filters?.show_details === true,
    });




    const applyFilter = () => {

    
        

        const payload = {};
        Object.keys(filter).forEach(key => {
            if (filter[key] !== null && filter[key] !== '') {
                payload[key] = filter[key];
            }
        });
        router.get(route('timetables.index'), payload, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    watch(() => filter.academic_years_id, async (val) => {
        filter.semester_id = null;
        form.clearErrors(); // Clear error ពណ៌ក្រហមចោល
        applyFilter(); 
    });

    watch(() => filter.room_id, (val) => {
        if (val != null && val !== '') {
            applyFilter();          // auto apply when room_id changes
        }
    });

    watch(() => filter.semester_id, () => applyFilter());
    watch(() => filter.generation_id, () => applyFilter());
    watch(() => filter.major_degree_level_id, () => applyFilter());
    watch(() => filter.year_level, () => applyFilter());
    watch(() => filter.shift_id, () => applyFilter());
    watch(() => filter.room_id, () => applyFilter());
    watch(() => filter.teacher_id, () => applyFilter());
    watch(() => filter.show_shared, () => applyFilter());
    watch(() => filter.show_details, () => applyFilter());



    watch(() => filter.teacher_id, (val) => {
        if (val != null && val !== '') {

        applyFilter();   
        filter.clearErrors();  
        form.clearErrors(); 
        }
    });

   // Auto update Teacher dropdown options when Subject is selected in the Modal Form
    watch(() => form.subject_id, (val) => {
        form.clearErrors('subject_id'); // Clear the error when user selects/clears
        
        router.reload({ 
            data: { ...filter, subject_id: val ?? '' }, 
            preserveState: true, 
            preserveScroll: true, 
            only: ['options'] 
        });
    });

    // Auto update Subject dropdown options when Teacher is selected in the Modal Form
    watch(() => form.teacher_id, (val) => {
        form.clearErrors('teacher_id'); // Clear the error when user selects/clears
        
        router.reload({ 
            data: { ...filter, teacher_id: val ?? '' }, 
            preserveState: true, 
            preserveScroll: true, 
            only: ['options'] 
        });
    });


    const resetFilter = () => {

        filter.major_degree_level_id = null;
        filter.academic_years_id = null;
        filter.generation_id = null;
        filter.shift_id = null;
        filter.teacher_id = null;
        filter.room_id = null;
        filter.semester_id = null;
        filter.year_level = null;
        filter.subject_id = null;
        filter.time_slots_id = null;

    };



    const getCleanQueryString = () => {
        const params = new URLSearchParams();
        Object.keys(filter).forEach(key => {
            const value = filter[key];
            if (value !== null && value !== undefined && value !== '') {
                params.append(key, value);
            }
        });
        return params.toString();
    };


    const pdfUrl = computed(() => {
        const qs = getCleanQueryString();
        return `/timetables/export/pdf?${qs}`;
    });

    const xlsUrl = computed(() => {
        const qs = getCleanQueryString();
        return `/timetables/export/excle?${qs}`;
    });

    const csvUrl = computed(() => {
        const qs = getCleanQueryString();
        return `/timetables/export/csv?${qs}`;
    });

    const openPdf = () => {
        window.open(pdfUrl.value, '_blank');
    };

    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';

    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import PdfExporter from '@/Pages/components/PdfExporter.vue';

    
    
const findNameById = (list, id, key = 'name') => {
    if (!id || !Array.isArray(list)) return null
    const item = list.find(i => i.id === Number(id))
    return item ? item[key] : null
}

const selectedMajorDegreeLevelName = computed(() => {
    const item = major_degree_levels.value.find(i => i.id === Number(filter.major_degree_level_id))
    return item ? `${item.major?.name ?? ''} - ${item.degree_level?.name ?? ''}`.trim() : null
})


const selectedNames = computed(() => ({
    academic_year_name: findNameById(
        academic_years.value,
        filter.academic_years_id,
        'generations' // ⬅️ key ត្រឹមត្រូវ
    ),

    generation_name: findNameById(
        academic_years.value,
        filter.generation_id,
        'generations'
    ),

    shift_name: findNameById(
        shifts.value,
        filter.shift_id,
        'name'
    ),

    teacher_name: findNameById(
        teachers.value,
        filter.teacher_id,
        'name'
    ),

    room_name: findNameById(
        rooms.value,
        filter.room_id,
        'name'
    ),

    semester_name: findNameById(
        semesters.value,
        filter.semester_id,
        'name'
    ),

    subject_name: findNameById(
        subjects.value,
        filter.subject_id,
        'name'
    ),



}))




</script>

<template>
    <AuthenticatedLayout :header-title="t('timetable')">


     <div class="mb-3">

      <a-form layout="vertical" :model="filter" @finish="applyFilter">


                <a-row :gutter="[16, 1]"> 
                    
                    <a-col :xs="12" :sm="12" :md="12" :lg="3">
                        <a-form-item :label="t('academic_year')" required name="academic_years_id">
                            <a-select :placeholder="t('academic_year')" v-model:value="filter.academic_years_id" allow-clear>
                                <a-select-option v-for="a in academic_years" :key="a.id" :value="a.id">
                                   {{ a.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    
                      <!-- Semester -->
                       <a-col :xs="12" :sm="12" :md="12" :lg="3">
                        <a-form-item :label="t('semester')" required name="semester_id">
                            <a-select :placeholder="t('semester')" v-model:value="filter.semester_id" allow-clear
                              :disabled="!filter.academic_years_id && filter.academic_years_id !== 0"
                              >
                                <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                        </a-col>
                        

                        <a-col :xs="12" :sm="12" :md="12" :lg="3">
                            <a-form-item :label="t('generation')"  name="generation_id">
                                <a-select :placeholder="t('academic_year')" v-model:value="filter.generation_id" allow-clear>
                                    <a-select-option v-for="a in academic_years" :key="a.id" :value="a.id">
                                        {{ a.generations }}
                                    </a-select-option>
                                </a-select>
                            </a-form-item>
                        </a-col>


    

    

                        
                        <a-col :xs="12" :sm="12" :md="12" :lg="4">
                    <a-form-item :label="t('major_degree_level')"  name="major_degree_level_id">
                        <a-select :placeholder="t('ph_select_major_degree_level')" v-model:value="filter.major_degree_level_id"
                            allow-clear >
                            <a-select-option v-for="m in major_degree_levels" :key="m.id" :value="m.id">
                                {{ m.major.name }}-
                                {{ m.degree_level.name }}
                            </a-select-option>
                        </a-select>
                   </a-form-item>
                   </a-col>

      

                   <a-col :xs="12" :sm="12" :md="12" :lg="3">
                      <a-form-item :label="t('year')" name="year_level">
                            <a-radio-group v-model:value="filter.year_level" button-style="solid" class="w-full">
                                <a-radio-button value="">{{ t('all') }}</a-radio-button>
                                <a-radio-button value="1">1</a-radio-button>
                                <a-radio-button value="2">2</a-radio-button>
                                <a-radio-button value="3">3</a-radio-button>
                                <a-radio-button value="4">4</a-radio-button>
                            </a-radio-group>
                        </a-form-item>
                        </a-col>


                        <!-- shifts -->
                        <a-col :xs="12" :sm="12" :md="12" :lg="2">
                        <a-form-item :label="t('shift')"  name="shift_id">
                            <a-select :placeholder="t('shift')" v-model:value="filter.shift_id" allow-clear
                                >
                                <a-select-option v-for="s in shifts" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                        </a-col>

                       <!-- Room -->
                        <a-col :xs="12" :sm="12" :md="12" :lg="3">
                        <a-form-item :label="t('room')">
                            <a-select :placeholder="t('room')" v-model:value="filter.room_id" allow-clear
                                >
                                <a-select-option v-for="r in rooms" :key="r.id" :value="r.id">
                                    {{ r.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                        </a-col>

                      <!-- Teacher -->
                        <a-col :xs="12" :sm="12" :md="12" :lg="3">
                        <a-form-item :label="t('teacher')">
                            <a-select :placeholder="t('teacher')" v-model:value="filter.teacher_id" allow-clear
                                >
                                <a-select-option v-for="t in teachers" :key="t.id" :value="t.id">
                                    {{ t.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                        </a-col>

                        <a-col :xs="12" :sm="12" :md="12" :lg="3">
                            <a-form-item :label="t('show_shared_majors')">
                                <a-switch v-model:checked="filter.show_shared" />
                            </a-form-item>
                        </a-col>

                        <a-col :xs="12" :sm="12" :md="12" :lg="3">
                            <a-form-item :label="t('show_details')">
                                <a-switch v-model:checked="filter.show_details" />
                            </a-form-item>
                        </a-col>
                        </a-row>

                <!-- BUTTONS -->
               <a-form-item label=" ">
                        <a-flex wrap="wrap" gap="small">
                    <a-button type="primary"  html-type="submit">{{ t('apply') }}</a-button>
                    <a-button @click="resetFilter">{{ t('reset') }}</a-button>
                    <a-space>
                        <PdfExporter :pdfUrl="pdfUrl">
                            <template #button-label><span>PDF</span></template>
                        </PdfExporter>
                        

                          <PdfExporter :pdfUrl="pdfUrl"  :show-drawer="false">
                            <template #button-label><span>PDF</span></template>
                        </PdfExporter>


                        <PdfExporter :pdfUrl="xlsUrl" :show-drawer="false">
                            <template #button-label><span>Excel</span></template>
                        </PdfExporter>

                        <PdfExporter :pdfUrl="csvUrl" :show-drawer="false">
                            <template #button-label><span>CSV</span></template>
                        </PdfExporter>
                    </a-space>

                   

                    </a-flex>

               

                    </a-form-item>


    </a-form>




    <!-- change to used antdv pataggra -->
      </div >

  
        <div class="filters-info text-center" >
            <a-flex wrap="wrap" justify="center" gap="middle">  

                <a-flex-item >   

                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">ឆ្នាំសិក្សា:</span>
           
         {{ selectedNames.academic_year_name || '............' }}
                </a-flex-item>

                <a-flex-item>   
                        <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">{{ t('semester') }}:</span>
            {{ selectedNames.semester_name || '............' }} 
                </a-flex-item>

                <a-flex-item>   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">{{ t('generation') }}:</span>
            {{ selectedNames.generation_name || '............' }}
                </a-flex-item>

                <a-flex-item>   
                        <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">{{ t('year') }}:</span>
                {{  filter.year_level || '............' }}
                </a-flex-item>

                <a-flex-item>   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">{{ t('shift') }}:</span>
            {{ selectedNames.shift_name || '............' }}
                </a-flex-item>


                


                <a-flex-item>   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">{{ t('major') }}:</span>
{{ selectedMajorDegreeLevelName || '............' }}
                </a-flex-item>

                <a-flex-item v-if="filter.teacher_id">   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">{{ t('teacher') }}:</span>
{{ selectedNames.teacher_name || '............' }}
                </a-flex-item>

                <a-flex-item v-if="filter.room_id">   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">{{ t('room') }}:</span>
{{ selectedNames.room_name || '............' }}
                </a-flex-item>

                <a-flex-item v-if="filter.subject_id">   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">{{ t('subject') }}:</span>
{{ selectedNames.subject_name || '............' }}
                </a-flex-item>
           </a-flex>
        </div> 

<br>




<div class="table-responsive">
  <!-- <table class="border text-sm w-full min-w-[900px]"> -->

            <table class="border text-sm" style="width: 100%;">
                <thead>
                    <tr>
                        <th class=" p-2 text-center">{{ t('time') }}</th>
                        <th v-for="d in days" :key="d" class="border p-2 text-center">{{ t(d.toLowerCase()) }}</th>
                    </tr>
                </thead>





                <tbody>
                    <tr v-for="r in tableRows" :key="r.time">

                        <td class="border p-2 text-center">{{ r.time }}</td>

                        <template v-for="d in days">


                        <!-- Existing timetable -->
                            <td v-if="r[d]" :key="d" class="border p-1 text-center" style="min-width: 200px;">
                                <div v-for="item in r[d]" :key="item.id" class="p-2 mb-2 rounded shadow-sm bg-white border" style="position: relative; text-align: left;">
                                    
                                    <!-- Detailed Academic Info (Optional) -->
                                    <div v-if="filter.show_details" style="margin-bottom: 8px; border-bottom: 2px solid #1890ff; padding-bottom: 4px;">
                                        <div style="font-size: 11px; font-weight: bold; color: #1890ff; display: flex; justify-content: space-between;">
                                            <span>{{ t('generation') }}: {{ item.generation_name }}</span>
                                            <span>{{ t('year') }}: {{ item.year_level }}</span>
                                        </div>
                                        <div style="font-size: 10px; color: #555; font-weight: bold; margin-top: 2px;">
                                            {{ item.major_name }} ({{ item.degree_level_name }})
                                        </div>
                                    </div>
                                    <div v-else style="font-size: 10px; color: #888; margin-bottom: 4px; border-bottom: 1px solid #eee;">
                                        {{ item.major_name }}
                                    </div>

                                    <table style="width: 100%; font-size: 11px; border-collapse: separate; border-spacing: 0 2px;"> 
                                        <tr>
                                            <td style="width: 70px; color: #888;">{{ t('subject') }} : </td>
                                            <td style="font-weight: 600; color: #333;">{{ item.subject }}</td>
                                        </tr>   
                                        <tr>
                                            <td style="color: #888;">{{ t('teacher') }} : </td>
                                            <td style="color: #2c7ef2; font-weight: 500;">{{ item.teacher }}</td>
                                        </tr>   
                                        <tr>
                                            <td style="color: #888;">{{ t('room') }} : </td>
                                            <td style="color: #ff4d4f; font-weight: 500;">{{ item.room }}</td>
                                        </tr>   
                                    </table>  

                                    <div style="position: absolute; top: 2px; right: 0;">
                                        <a-popover trigger="hover" placement="bottomRight">
                                            <template #content>
                                                <div style="display:flex; flex-direction:column; gap:4px; min-width: 160px;">
                                                    <Link :href="`/timetables?academic_years_id=${item.academic_year_id}&generation_id=${item.generation_id}&semester_id=${item.semester_id}&major_degree_level_id=${item.major_degree_level_id}&shift_id=${item.shift_id}&year_level=${item.year_level}`">
                                                        <a-button type="text" size="small" block style="text-align: left;">{{ t('analysis') }}</a-button>
                                                    </Link>
                                                    <Link :href="`/students?academic_year_id=${item.academic_year_id}&generation_id=${item.generation_id}&semesters_id=${item.semester_id}&major_degree_level_id=${item.major_degree_level_id}&shifts_id=${item.shift_id}&year_level=${item.year_level}`">
                                                        <a-button type="text" size="small" block style="text-align: left;">{{ t('students') }}</a-button>
                                                    </Link>
                                                    <Link :href="`/educational/attendance?academic_year_id=${item.academic_year_id}&generation_id=${item.generation_id}&semester_id=${item.semester_id}&shift_id=${item.shift_id}&major_degree_level_id=${item.major_degree_level_id}&year_level=${item.year_level}`">
                                                        <a-button type="text" size="small" block style="text-align: left;">{{ t('attendance') }}</a-button>
                                                    </Link>
                                                    <Link :href="`/educational/scores?subject_id=${item.subject_id}&academic_year_id=${item.academic_year_id}&generation_id=${item.generation_id}&semester_id=${item.semester_id}&shift_id=${item.shift_id}&major_degree_level_id=${item.major_degree_level_id}&year_level=${item.year_level}`">
                                                        <a-button type="text" size="small" block style="text-align: left;">{{ t('scores') }}</a-button>
                                                    </Link>

                                                    <a-divider style="margin: 4px 0;" />
                                                            
                                                    <CanPermission :can="['create_timetables']">     
                                                        <a-button size="small" type="primary" ghost @click="openCreateFromGrid(r.time, d)">{{ t('add') }}</a-button>
                                                    </CanPermission>
                                                    
                                                    <CanPermission :can="['edit_timetables']">     
                                                        <a-button size="small" @click="openEdit(item)">{{ t('edit') }}</a-button>
                                                    </CanPermission>
                                                    
                                                    <CanPermission :can="['delete_timetables']">     
                                                        <a-button size="small" danger @click="deleteSlot(item.id)">{{ t('delete') }}</a-button>
                                                    </CanPermission>
                                                </div>
                                            </template>
                                            <a-button  size="small" type="text" >
                                                <MoreOutlined /> 
                                            </a-button>
                                        </a-popover>
                                    </div>
                                </div>
                            </td>

                            <!-- Empty cell (Add button) -->
                            <td v-else :key="d + '_empty'" class="border p-4 text-center">
                                <!-- if time slot does NOT exist -->
                                <template v-if="!getTimeSlotId(r.time, d)">
                                    <span class="text-gray-400 text-sm">

                                    </span>
                                </template>

                                <!-- if time slot exists -->
                                <template v-else>
                                        <CanPermission :can="['create_timetables']">     
                               <BtnCreate @click="openCreateFromGrid(r.time, d)" size="small" />
                               </CanPermission>
                                </template>
                            </td>
                        </template>
                    </tr>
                </tbody>
            </table>
            </div>

    
        <!-- CREATE MODAL -->
        <a-modal v-model:open="isCreateModal" :title="t('add_timetable')"  @ok="submitCreate">
            <a-form layout="vertical">
              <a-row :gutter="16">


                        
                <a-col :xs="24" :md="12" :lg="6">  
                        <a-form-item :label="t('academic_year')" required
                            :validate-status="form.errors.academic_year_id ? 'error' : ''"
                            :help="form.errors.academic_year_id">
                            <a-select v-model:value="form.academic_year_id" >
                                <a-select-option v-for="a in academic_years" :key="a.id" :value="a.id">
                                    {{ a.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                        </a-col>

                        <a-col :xs="24" :md="12" :lg="6 ">  
                        <a-form-item :label="t('semester')" :validate-status="form.errors.semester_id ? 'error' : ''"
                            :help="form.errors.semester_id" required name="semester_id">
                            <a-select v-model:value="form.semester_id" >
                                <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                        </a-col>


                        <a-col :xs="24" :md="12" :lg="12">  
                        <a-form-item :label="t('major_degree_level')" required name="major_degree_level_id"
                            :validate-status="form.errors.major_degree_level_id ? 'error' : ''"
                            :help="form.errors.major_degree_level_id">
                            <a-select placeholder="Selectmajor_degree_levels" v-model:value="form.major_degree_level_id"
                                allow-clear >
                                <a-select-option v-for="m in major_degree_levels" :key="m.id" :value="m.id">
                                    {{ m.major.name }}-
                                    {{ m.degree_level.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                        </a-col>
                                









                        <a-col :xs="24" :md="12" :lg="6"   >              
                        <a-form-item :label="t('generation')" required name="generation_id">
                            <a-select :placeholder="t('academic_year')" v-model:value="form.generation_id" allow-clear>
                                <a-select-option v-for="a in academic_years" :key="a.id" :value="a.id">
                                    {{ a.generations }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                        </a-col>

                        <a-col :xs="24" :md="12" :lg="6">  
                        <a-form-item :label="t('year')" required name="year_level">
                            <a-radio-group v-model:value="form.year_level" button-style="solid" class="w-full">
                                <a-radio-button value="">{{ t('all') }}</a-radio-button>
                                <a-radio-button value="1">1</a-radio-button>
                                <a-radio-button value="2">2</a-radio-button>
                                <a-radio-button value="3">3</a-radio-button>
                                <a-radio-button value="4">4</a-radio-button>
                            </a-radio-group>
                        </a-form-item>
                        </a-col>

                        <!-- shifts -->
                        <a-col :xs="24" :md="12" :lg="6">  
                        <a-form-item :label="t('shift')" required name="shift_id">
                            <a-select :placeholder="t('shift')" v-model:value="form.shift_id" allow-clear>
                                <a-select-option v-for="s in shifts" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                        </a-col>

                        <a-col :xs="24" :md="12" :lg="6">                  

                        <a-form-item :label="t('subject')" 
                         :validate-status="form.errors.subject_id ? 'error' : ''"
                            :help="form.errors.subject_id" required name="subject_id"
                             >
                            <a-select v-model:value="form.subject_id"    allow-clear   >
                                <a-select-option v-for="sub in subjects" :key="sub.id" :value="sub.id">
                                    {{ sub.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                        </a-col>

                        <a-col :span="12">                  

                        <a-form-item :label="t('teacher')" :validate-status="form.errors.teacher_id ? 'error' : ''"
                            :help="form.errors.teacher_id" required name="teacher_id" >
                            <a-select v-model:value="form.teacher_id" allow-clear   >
                                <a-select-option v-for="t in teachers" :key="t.id" :value="t.id">
                                    {{ t.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                        </a-col>

                        <a-col :span="12">                  

                        <a-form-item :label="t('room')" :validate-status="form.errors.room_id ? 'error' : ''"
                            :help="form.errors.room_id" required name="room_id">
                            <a-select v-model:value="form.room_id"    allow-clear>
                                <a-select-option v-for="r in rooms" :key="r.id" :value="r.id">
                                    {{ r.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                        </a-col>

  
                </a-row>

            </a-form>
                <pre>
            {{ cheack }}
        </pre>
        </a-modal>

        <!-- EDIT MODAL -->
        <a-modal v-model:open="isEditModal" :title="t('add_timetable')"  @ok="submitUpdate">
            <a-form layout="vertical">


                <a-row :gutter="16">

                    <a-col :xs="24" :md="12" :lg="6">   
                    <a-form-item :label="t('academic_year')" required
                        :validate-status="form.errors.academic_year_id ? 'error' : ''"
                        :help="form.errors.academic_year_id">
                        <a-select v-model:value="form.academic_year_id" >
                            <a-select-option v-for="a in academic_years" :key="a.id" :value="a.id">
                                {{ a.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                    </a-col>
                    
                <a-col :xs="24" :md="12" :lg="6">   




                <a-form-item :label="t('semester')">
                    <a-select v-model:value="form.semester_id"       >
                        <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">
                            {{ s.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>
                </a-col>


            
         

                

                    <a-col :xs="24" :md="12" :lg="12">   
                    <a-form-item :label="t('major_degree_level')" required name="major_degree_level_id">
                        <a-select :placeholder="t('ph_select_major_degree_level')" v-model:value="form.major_degree_level_id"
                            allow-clear >
                            <a-select-option v-for="m in major_degree_levels" :key="m.id" :value="m.id">
                                {{ m.major.name }}-
                                {{ m.degree_level.name }}
                            </a-select-option>
                        </a-select>
                   </a-form-item>
                   </a-col>




                           <a-col :xs="24" :md="12" :lg="6">   
                   <a-form-item :label="t('generation')" required name="generation_id">
                        <a-select :placeholder="t('academic_year')" v-model:value="form.generation_id" allow-clear
                        >
                            <a-select-option v-for="a in academic_years" :key="a.id" :value="a.id">
                                {{ a.generations }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                    </a-col>


                   <a-col :xs="24" :md="12" :lg="6">  
                        <a-form-item :label="t('year')" required name="year_level">
                            <a-radio-group v-model:value="form.year_level" button-style="solid" class="w-full">
                                <a-radio-button value="">{{ t('all') }}</a-radio-button>
                                <a-radio-button value="1">1</a-radio-button>
                                <a-radio-button value="2">2</a-radio-button>
                                <a-radio-button value="3">3</a-radio-button>
                                <a-radio-button value="4">4</a-radio-button>
                            </a-radio-group>
                        </a-form-item>
                        </a-col>




                     <a-col :xs="24" :md="12" :lg="6">  
                        <a-form-item :label="t('shift')" required name="shift_id">
                            <a-select :placeholder="t('shift')" v-model:value="form.shift_id" allow-clear>
                                <a-select-option v-for="s in shifts" :key="s.id" :value="s.id">
                                    {{ s.name}}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                        </a-col>
                        
                    <a-col :xs="24" :md="12" :lg="6">   
                    <a-form-item label="Subject" required :validate-status="form.errors.subject_id ? 'error' : ''"
                        :help="form.errors.subject_id">
                        <a-select v-model:value="form.subject_id"   allow-clear >
                            <a-select-option v-for="sub in subjects" :key="sub.id" :value="sub.id">
                                {{ sub.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                    </a-col>
                    

                   <a-col :xs="24" :md="12" :lg="12">   
  
                <a-form-item label="Teacher">
                    <a-select v-model:value="form.teacher_id"  allow-clear  >
                        <a-select-option v-for="t in teachers" :key="t.id" :value="t.id">
                            {{ t.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>
                </a-col>

                <a-col :xs="24" :md="12" :lg="12">   

                <a-form-item label="Room">
                    <a-select v-model:value="form.room_id"  >
                        <a-select-option v-for="r in rooms" :key="r.id" :value="r.id">
                            {{ r.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>
                </a-col>


        <pre>
            {{ cheack }}
        </pre>
                </a-row>
            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>


<style scoped>
.table-responsive {
  width: 100%;
  overflow-x: auto;
  border-radius: 8px;
  border: 1px solid #f0f0f0;
}

.sticky-column {
  position: sticky;
  left: 0;
  z-index: 5;
  box-shadow: 2px 0 5px rgba(0,0,0,0.02);
}

.timetable-card {
  background: #fff;
  border-radius: 6px;
  padding: 4px;
  transition: all 0.3s;
}

.timetable-card:hover {
  box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.popover-menu {
  display: flex; 
  flex-direction: column; 
  gap: 2px; 
  min-width: 120px;
}

.popover-menu .ant-btn {
  text-align: left;
  font-size: 12px;
}
</style>