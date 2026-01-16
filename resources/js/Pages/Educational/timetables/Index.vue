<script setup>
    import { ref, computed ,reactive, watch } from "vue";
    import {  router , useForm } from "@inertiajs/vue3";
    import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
    import axios from "axios";
    import { message } from "ant-design-vue";
    import { popup } from "leaflet";



    const props = defineProps({
        grouped: Object,
        timeSlots: Object,
        options: Object,
        filters: Object,
   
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
        // major_id: null,
        major_degree_level_id: null,
        academic_year_id: null,
        subject_id:null,
        
        teacher_id: null,
        room_id: null,
        semester_id: null,
        time_slots_id: null,
        year_level: null,          // NEW field
        generation_id: null ,       // NEW field
        shift_id:null
 
    });



    // Create new timetable from empty grid
    // ៣. កែ openCreate (លែងប្រើ .value ទៀតហើយ)
    const openCreate = (timeRange, day) => {
        form.reset();      // Reset ទិន្នន័យចាស់ចោល
        form.clearErrors(); // Clear error ពណ៌ក្រហមចោល

        // Assign តម្លៃថ្មីចូលផ្ទាល់ (អត់មាន .value ទេ)
        form.id = null;
        // form.major_id = props.filters?.major_id ? Number(props.filters.major_id) : null;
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
        // form.major_id = slot.major_id;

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
                message.success("Created Successfully");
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
                message.success("Updated Successfully");
                isEditModal.value = false;
                applyFilter()
            })
            .catch(() => {
                message.error("Update Failed");
            });
    };


    // DELETE
    const deleteSlot = (id) => {
        axios.delete(`/timetables/${id}`)
            .then(() => {
                message.success("Deleted");
                applyFilter
            })
            .catch(() => {
                message.error("Delete Failed");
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

        academic_years_id: props.filters?.academic_year_id != null ? Number(props.filters.academic_year_id) : null, // match template
        generation_id: props.filters?.generation_id != null ? Number(props.filters.generation_id) : null,
        shift_id: props.filters?.shift_id != null ? Number(props.filters.shift_id) : null,
        teacher_id: props.filters?.teacher_id != null ? Number(props.filters.teacher_id) : null,
        room_id: props.filters?.room_id != null ? Number(props.filters.room_id) : null,
        semester_id: props.filters?.semester_id != null ? Number(props.filters.semester_id) : null,
        year_level: props.filters?.year_level || null,
        subject_id: props.filters?.subject_id != null ? Number(props.filters.subject_id) : null,
        time_slots_id: props.filters?.time_slots_id != null ? Number(props.filters.time_slots_id) : null,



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

        applyFilter(); 


 
    });

    watch(() => filter.room_id, (val) => {
        if (val != null && val !== '') {
            applyFilter();          // auto apply when room_id changes
        }
    });

    watch(() => filter.teacher_id, (val) => {
        if (val != null && val !== '') {
            applyFilter();          // auto apply when room_id changes
        }
    });


    const resetFilter = () => {
        // filter.major_id = null;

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

        for (const key in filter.value) {
            const value = filter.value[key];
            if (value !== null && value !== undefined && value !== '') {
                params.append(key, value);
            }
        }

        return params.toString();
    };


    const pdfUrl = computed(() => {
        const qs = getCleanQueryString();
        return qs ? `/timetables/pdf?${qs}` : '/timetables/pdf';
    });

    const openPdf = () => {
        window.open(pdfUrl.value, '_blank');
    };


</script>

<template>
    <AuthenticatedLayout header-title="📅 Timetable">


     <div class="mb-3">

      <a-form layout="vertical" :model="filter" @finish="applyFilter">


                    
<a-flex wrap="wrap" gap="small">
                    <a-form-item label="academic_years" required name="academic_years_id">
                            <a-select placeholder="academic_years" v-model:value="filter.academic_years_id" allow-clear
                                style="width: 100px;">
                                <a-select-option v-for="a in academic_years" :key="a.id" :value="a.id">
                                   {{ a.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>

                      <a-form-item label="generations" required name="generation_id">
                            <a-select placeholder="academic_years" v-model:value="filter.generation_id" allow-clear
                                style="width: 100px;">
                                <a-select-option v-for="a in academic_years" :key="a.id" :value="a.id">
                                    {{ a.generations }}
                                </a-select-option>
                            </a-select>
                   </a-form-item>

                      <!-- Semester -->
                        <a-form-item label="Semester" required name="semester_id">
                            <a-select placeholder="Semester" v-model:value="filter.semester_id" allow-clear
                                style="width: 100px;" 
                              :disabled="!filter.academic_years_id && filter.academic_years_id !== 0"
                                                              >
                                <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>

    

                <!-- Major -->
                   <!-- <a-form-item label="Major" required name="major_id">
                <a-select placeholder="Select Major" v-model:value="filter.major_id" allow-clear  style="width: 100px;">
                    <a-select-option v-for="m in majors" :key="m.id" :value="m.id">
                        {{ m.name }}
                    </a-select-option>
                </a-select>
</a-form-item> -->


                    <a-form-item label="major_degree_levels" required name="major_degree_level_id">
                        <a-select placeholder="Selectmajor_degree_levels" v-model:value="filter.major_degree_level_id"
                            allow-clear style="width: 300px;">
                            <a-select-option v-for="m in major_degree_levels" :key="m.id" :value="m.id">
                                {{ m.major.name }}-
                                {{ m.degree_level.name }}
                            </a-select-option>
                        </a-select>
                   </a-form-item>

                  <!-- <pre>{{ major_degree_levels }}</pre> -->
      
           
      
                      <!-- generations -->

                      <!-- <a-form-item label="Generation" required name="generation_id">
                    <a-select placeholder="Generation" v-model:value="filter.generation_id" allow-clear style="width: 100px;">
                    <a-select-option v-for="g in generations" :key="g.id" :value="g.id">
                        {{ g.name }}
                    </a-select-option>
                    </a-select>
         </a-form-item> -->


                      <a-form-item label="ឆ្នាំ" required  name="year_level">
                            <a-radio-group v-model:value="filter.year_level" button-style="solid" class="w-full">
                                <a-radio-button value="">All</a-radio-button>
                                <a-radio-button value="1">1</a-radio-button>
                                <a-radio-button value="2">2</a-radio-button>
                                <a-radio-button value="3">3</a-radio-button>
                                <a-radio-button value="4">4</a-radio-button>
                            </a-radio-group>
                        </a-form-item>
                        <!-- shifts -->
                        <a-form-item label="Shift" required name="shift_id">
                            <a-select placeholder="Shift" v-model:value="filter.shift_id" allow-clear
                                style="width: 100px;">
                                <a-select-option v-for="s in shifts" :key="s.id" :value="s.id">
                                    {{ s.name_kh }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>

                       <!-- Room -->
                        <a-form-item label="Room">
                            <a-select placeholder="Room" v-model:value="filter.room_id" allow-clear
                                style="width: 100px;">
                                <a-select-option v-for="r in rooms" :key="r.id" :value="r.id">
                                    {{ r.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>

                      <!-- Teacher -->
                        <a-form-item label="Teacher">
                            <a-select placeholder="Teacher" v-model:value="filter.teacher_id" allow-clear
                                style="width: 100px;">
                                <a-select-option v-for="t in teachers" :key="t.id" :value="t.id">
                                    {{ t.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                <!-- Day -->
                </a-flex>
                <!-- BUTTONS -->
               <a-form-item label=" ">
                        <a-flex wrap="wrap" gap="small">
                    <a-button type="primary"  html-type="submit">Apply</a-button>
                    <a-button @click="resetFilter">Reset</a-button>
                    <a-button type="primary" @click="openPdf">
                        📄 Export PDF
                    </a-button>
               </a-flex>
               </a-form-item>

    </a-form>

      </div>
        <div class="filters-info text-center">
            <span><strong>ឆ្នាំសិក្សា:</strong> {{ filters.academic_year_name }}</span>
            <span><strong>ឆមាស:</strong> {{ filters.semester_name }}</span>

            <span><strong>ជំនាញ:</strong> {{ filters.major_name }}</span>
            <span><strong>វេនសិក្សា:</strong> {{ filters.shift_name }}</span>
            <span><strong>ជំនាន់:</strong> {{ filters.generation_name }}</span>
            <span><strong>ឆ្នាំ:</strong> {{ filter.year_level || 'All' }}</span>
       
        </div> 
<br>




            <table class="border text-sm" style="width: 100%;">
                <thead>
                    <tr>
                        <th class=" p-2 text-center">Time</th>
                        <th v-for="d in days" :key="d" class="border p-2 text-center">{{ d }}</th>
                    </tr>
                </thead>



                <tbody>
                    <tr v-for="r in tableRows" :key="r.time">

                        <td class="border p-2 text-center">{{ r.time }}</td>

                        <template v-for="d in days">


                        <!-- Existing timetable -->
                            <td v-if="r[d]" :key="d" class="border p-2 text-center">


                                    <div class="font-bold"> មុខវិជ្ជា/{{ r[d].subject }}</div>
                                    <div class="text-xs"> គ្រូ /{{ r[d].teacher }}</div>
                                    <div class="text-xs">បន្ទប់/{{ r[d].room }}</div>


                                    <a-space class="p-2">
                                    <a-button size="small" @click="openEdit(r[d])">Edit</a-button>

                                    <a-button size="small" danger @click="deleteSlot(r[d].id)">Delete</a-button>
                                    </a-space>
                            </td>

                            <!-- Empty cell (Add button) -->
                            <td v-else :key="d + '_empty'" class="border p-4 text-center">
                                <!-- <a-button class="" @click="openCreate(r.time, d)">
                                    + Add
                                </a-button> -->



                                <!-- if time slot does NOT exist -->
                                <template v-if="!getTimeSlotId(r.time, d)">
                                    <span class="text-gray-400 text-sm">No Time Slot</span>
                                </template>

                                <!-- if time slot exists -->
                                <template v-else>
                                    <a-button type="dashed" size="small" @click="openCreateFromGrid(r.time, d)">
                                        + Add
                                    </a-button>
                                </template>
                            </td>
                        </template>
                    </tr>
                </tbody>
            </table>

    
        <!-- CREATE MODAL -->
        <a-modal v-model:open="isCreateModal" title="Create Timetable"  @ok="submitCreate">
            <a-form layout="vertical">




              <a-row :gutter="16">



                    <a-flex wrap="wrap" gap="small">


                 <a-form-item label="Academic Year" required
                            :validate-status="form.errors.academic_year_id ? 'error' : ''"
                            :help="form.errors.academic_year_id">
                            <a-select v-model:value="form.academic_year_id" style="width: 150px;">
                                <a-select-option v-for="a in academic_years" :key="a.id" :value="a.id">
                                    {{ a.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                        <a-form-item label="Semester" :validate-status="form.errors.semester_id ? 'error' : ''"
                            :help="form.errors.semester_id" required name="semester_id">
                            <a-select v-model:value="form.semester_id" style="width: 100px;">
                                <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                       <!-- <a-form-item label="Major" :validate-status="form.errors.major_id ? 'error' : ''"
                            :help="form.errors.major_id" required name="major_id">
                            <a-select v-model:value="form.major_id" style="width: 100px;">
                                <a-select-option v-for="m in majors" :key="m.id" :value="m.id">
                                    {{ m.name }}
                                </a-select-option>
                            </a-select>
                 </a-form-item> -->

                        <a-form-item label="major_degree_levels" required name="major_degree_level_id"
                            :validate-status="form.errors.major_degree_level_id ? 'error' : ''"
                            :help="form.errors.major_degree_level_id">
                            <a-select placeholder="Selectmajor_degree_levels" v-model:value="form.major_degree_level_id"
                                allow-clear style="width: 300px;">
                                <a-select-option v-for="m in major_degree_levels" :key="m.id" :value="m.id">
                                    {{ m.major.name }}-
                                    {{ m.degree_level.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>








 
                     <!-- <a-form-item label="Generation" required name="generation_id">
                            <a-select placeholder="Generation" v-model:value="form.generation_id" allow-clear
                                style="width: 100px;">
                                <a-select-option v-for="g in generations" :key="g.id" :value="g.id">
                                    {{ g.name }}
                                </a-select-option>
                            </a-select>
                     </a-form-item> -->

                        <a-form-item label="generations" required name="generation_id">
                            <a-select placeholder="academic_years" v-model:value="form.generation_id" allow-clear
                                style="width: 100px;">
                                <a-select-option v-for="a in academic_years" :key="a.id" :value="a.id">
                                    {{ a.generations }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>


                        <a-form-item label="ឆ្នាំ" required name="year_level">
                            <a-radio-group v-model:value="form.year_level" button-style="solid" class="w-full">
                                <a-radio-button value="">All</a-radio-button>
                                <a-radio-button value="1">1</a-radio-button>
                                <a-radio-button value="2">2</a-radio-button>
                                <a-radio-button value="3">3</a-radio-button>
                                <a-radio-button value="4">4</a-radio-button>
                            </a-radio-group>
                        </a-form-item>

                        <!-- shifts -->
                        <a-form-item label="Shift" required name="shift_id">
                            <a-select placeholder="Shift" v-model:value="form.shift_id" allow-clear
                                style="width: 100px;">
                                <a-select-option v-for="s in shifts" :key="s.id" :value="s.id">
                                    {{ s.name_kh }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
               

                        <a-form-item label="Subject"  :validate-status="form.errors.subject_id ? 'error' : ''"
                            :help="form.errors.subject_id" required name="subject_id">
                            <a-select v-model:value="form.subject_id" style="width: 150px;">
                                <a-select-option v-for="sub in subjects" :key="sub.id" :value="sub.id">
                                    {{ sub.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>

                        <a-form-item label="Teacher" :validate-status="form.errors.teacher_id ? 'error' : ''"
                            :help="form.errors.teacher_id" required name="teacher_id">
                            <a-select v-model:value="form.teacher_id" style="width: 100px;">
                                <a-select-option v-for="t in teachers" :key="t.id" :value="t.id">
                                    {{ t.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>

                        <a-form-item label="Room" :validate-status="form.errors.room_id ? 'error' : ''"
                            :help="form.errors.room_id" required name="room_id">
                            <a-select v-model:value="form.room_id" style="width: 100px;">
                                <a-select-option v-for="r in rooms" :key="r.id" :value="r.id">
                                    {{ r.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>

  
                </a-flex>
                </a-row>

            </a-form>
        </a-modal>

        <!-- EDIT MODAL -->
        <a-modal v-model:open="isEditModal" title="Edit Timetable"  @ok="submitUpdate">
            <a-form layout="vertical">

                <a-flex wrap="wrap" gap="small">



                    <a-form-item label="Academic Year" required
                        :validate-status="form.errors.academic_year_id ? 'error' : ''"
                        :help="form.errors.academic_year_id">
                        <a-select v-model:value="form.academic_year_id" style="width: 150px;">
                            <a-select-option v-for="a in academic_years" :key="a.id" :value="a.id">
                                {{ a.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                   <a-form-item label="generations" required name="generation_id">
                        <a-select placeholder="academic_years" v-model:value="form.generation_id" allow-clear
                            style="width: 100px;">
                            <a-select-option v-for="a in academic_years" :key="a.id" :value="a.id">
                                {{ a.generations }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>

                    <a-form-item label="Subject" required :validate-status="form.errors.subject_id ? 'error' : ''"
                        :help="form.errors.subject_id">
                        <a-select v-model:value="form.subject_id" style="width: 150px;">
                            <a-select-option v-for="sub in subjects" :key="sub.id" :value="sub.id">
                                {{ sub.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>

  
               <!-- <a-form-item label="Major">
                    <a-select v-model:value="form.major_id" style="width: 100px;">
                        <a-select-option v-for="m in majors" :key="m.id" :value="m.id">
                            {{ m.name }}
                        </a-select-option>
                    </a-select>
         </a-form-item> -->


                    <a-form-item label="major_degree_levels" required name="major_degree_level_id">
                        <a-select placeholder="Selectmajor_degree_levels" v-model:value="form.major_degree_level_id"
                            allow-clear style="width: 300px;">
                            <a-select-option v-for="m in major_degree_levels" :key="m.id" :value="m.id">
                                {{ m.major.name }}-
                                {{ m.degree_level.name }}
                            </a-select-option>
                        </a-select>
                   </a-form-item>
















  
                <a-form-item label="Teacher">
                    <a-select v-model:value="form.teacher_id" style="width: 100px;">
                        <a-select-option v-for="t in teachers" :key="t.id" :value="t.id">
                            {{ t.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <a-form-item label="Room">
                    <a-select v-model:value="form.room_id" style="width: 100px;">
                        <a-select-option v-for="r in rooms" :key="r.id" :value="r.id">
                            {{ r.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <a-form-item label="Semester">
                    <a-select v-model:value="form.semester_id" style="width: 100px;">
                        <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">
                            {{ s.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>
            </a-flex>
            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>
