<template>
      <CollaborationOverlay :page-key="$page.component.replace(/\//g, '_')" />
      <PageHeader :title="t('dashboard') || 'ផ្ទាំងគ្រប់គ្រងការវាយតម្លៃ (Evaluation Dashboard)'">
        <template #extra>
           <a-select 
            style="width: 180px;"
                v-model:value="filterData.academic_year_id" 
                placeholder="ជ្រើសរើសឆ្នាំសិក្សា" 
                allowClear 
                @change="handleYearChange"
              >
                <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                  {{ year.name }}
                </a-select-option>
              </a-select>
              <a-select 
              style="width: 140px;" 
                v-model:value="filterData.semester_id" 
                placeholder="ជ្រើសរើសឆមាស" 
                allowClear 
                @change="handleFilter"
              >
                <a-select-option v-for="semester in filteredSemesters" :key="semester.id" :value="semester.id">
               {{ semester.name }}
                </a-select-option>
             </a-select>
        </template>
      </PageHeader>
      <Deferred data="stats">
        <template #fallback>
          <div class="mt-8">
            <a-row :gutter="[16, 16]">
              <a-col v-for="i in 4" :key="i" :xs="24" :sm="12" :xl="6">
                  <a-skeleton active :paragraph="{ rows: 2 }" />
              </a-col>
            </a-row>
            <div class="mt-8">
              <a-skeleton active :paragraph="{ rows: 10 }" />
            </div>
          </div>
        </template>
        <div>

      <DashboardStats v-if="kpiStats.length > 0" :stats="kpiStats" :lg="6" :xl="6" />
      <br>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mt-2">
        <year v-for="item in yearSummary" label="ការចូលរួមសរុប" :total_all="item.total_student" :total="item.joined_student" /> 
        </div>

        <!-- Shift Distribution -->
<!--   
   <br>   <br>
      គ្រូបង្រៀនឆ្នើម (Top Evaluated)
        <br>
           <br> -->
        

          <!-- <a-row :gutter="[16, 16]">
          <a-col v-for="item in stats.teacherStats" :key="item.teacher?.id" :xs="24" :md="8" >
    
        <teacher_card_rank   :avatar="item.teacher?.user_information?.avatar"
                        :name="item.teacher?.user_information?.full_name"
                        :id="item.teacher.id"
                        :avg_score="item.avg_score"
                       :grade_color="item.grade_color" 
                       :grade="item.grade"
                        
                        


 /> 
          </a-col>
          </a-row>

   <br>
        
   គ្រូបង្រៀនទាបជាងគេ (Unrated Teachers)

   <br>

      <br>
        <a-row :gutter="[16, 16]">

          <a-col v-for="item in stats.teacherStatsUn" :key="item.teacher?.id" :xs="24" :md="8">
                  <teacher_card_rank   :avatar="item.teacher?.user_information?.avatar"
        
                        :name="item.teacher?.user_information?.full_name"
                        :id="item.teacher.id"
                        :avg_score="item.avg_score"
                       :grade_color="item.grade_color" 
                       :grade="item.grade"
                        
                        


 /> 
 </a-col>


  
        </a-row> -->







      </div>


      </Deferred>

   

      

  


</template>

<script setup>
import { 
  FileDoneOutlined, 
  UserOutlined, 
} from '@ant-design/icons-vue';
import { reactive, computed } from 'vue';
import { isDarkMode } from '@/theme/store/theme'
import { router, Link } from '@inertiajs/vue3';
import { theme } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import { Deferred } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue';
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue';
import teacher_card_rank from '@/Pages/Educational/Evaluation/components/teacher_card_rank.vue';
import year from '@/Pages/components/dashboard/year.vue'
const { t } = useI18n();
const props = defineProps({
  stats: Object,
  academicYears: Array,
  semesters: Array,
  filters: Object,
  limit: Number,
  total_teachers: Number,
  total_teachers_have_form:Number,
  total_management_have_form: Number,
  total_students_have_form: Number,
  management_limit:Number,
  student_limit: Number,
  managementRatio: Number,
  studentRatio: Number,
  yearSummary: Array,
});
const remaining_students = computed(() => {
  return " " +(props.stats.totalEvaluationsManagement+props.stats.totalEvaluationsStudent)   + "/"+ props.limit  ;
});
const remaining_students_percent = computed(() => {
    if (!props.limit) return 0; // ការពារ Division by zero
    const totalEvaluations = (props.stats.totalEvaluationsManagement || 0) + (props.stats.totalEvaluationsStudent || 0);
    const percent = (totalEvaluations / props.limit) * 100;
   return Math.round(percent); 
    
});


const remaining_teachers = computed(() => {
  return " " + props.total_teachers_have_form  + "/"+ props.total_teachers  ;
});

const remaining_teachers_percent = computed(() => {
    if (!props.total_teachers) return 0; // ការពារកុំឱ្យចែកនឹង 0 (Division by zero)
    return Math.round((props.total_teachers_have_form / props.total_teachers) * 100);
});



const management = computed(() => {
    return  "" +props.stats.totalEvaluationsManagement + "/"+  props.management_limit ;
});

const management_percent = computed(() => {
    if (!props.management_limit) return 0; // ការពារ Division by zero
    const totalEvaluations =  props.stats.totalEvaluationsManagement  ;
    const percent = (totalEvaluations / props.management_limit) * 100;
   return Math.round(percent); 
    
});

const student = computed(() => {
    return  " " +props.stats.totalEvaluationsStudent +"/"+ props.student_limit ;
});

const student_percent = computed(() => {
    if (!props.student_limit) return 0; // ការពារ Division by zero
    const totalEvaluations =  props.stats.totalEvaluationsStudent  ;
    const percent = (totalEvaluations / props.student_limit) * 100;
   return Math.round(percent); 
    
});

const kpiStats = computed(() => {
    if (!props.stats) return [];
    return [
    {
        title: 'សរុបការវាយតម្លៃ',
        value:remaining_students,
        icon: FileDoneOutlined,
        color: '#1890ff',
percent: remaining_students_percent.value,        // trend: remaining_students_percent,
        bg: isDarkMode.value ? 'linear-gradient(135deg, #1e1b4b 0%, #111827 100%)' : 'linear-gradient(135deg, #e0e7ff 0%, #ffffff 100%)'
    },
           {
        title: 'សិស្សដែលបានវាយតម្លៃ',
        value:student || 0,
        icon: FileDoneOutlined,
        percent: student_percent.value,  
        color: '#1890ff',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #1e1b4b 0%, #111827 100%)' : 'linear-gradient(135deg, #e0e7ff 0%, #ffffff 100%)'
    },
       {
        title: 'អ្នកគ្រប់គ្រងដែលបានវាយតម្លៃ',
        value:management,
        icon: FileDoneOutlined,
        percent: management_percent.value,    
        color: '#1890ff',
        // trend: remaining_students_percent,
        bg: isDarkMode.value ? 'linear-gradient(135deg, #1e1b4b 0%, #111827 100%)' : 'linear-gradient(135deg, #e0e7ff 0%, #ffffff 100%)'
    },


    {
        title: 'គ្រូបង្រៀន',
        value: remaining_teachers,
        icon: UserOutlined,
        color: '#faad14',
        percent: remaining_teachers_percent.value, 
        bg: isDarkMode.value ? 'linear-gradient(135deg, #451a03 0%, #111827 100%)' : 'linear-gradient(135deg, #fef3c7 0%, #ffffff 100%)'
    }
]});



  const filterData = reactive({
    academic_year_id: props.filters?.academic_year_id ? Number(props.filters.academic_year_id) : null,
    semester_id: props.filters?.semester_id ? Number(props.filters.semester_id) : null
  });
  
  // ចម្រោះយក Semester មកបង្ហាញឱ្យត្រូវតាមឆ្នាំសិក្សា
  const filteredSemesters = computed(() => {
    if (!filterData.academic_year_id) return props.semesters || [];
    return (props.semesters || []).filter(s => Number(s.academic_year_id) === Number(filterData.academic_year_id));
  });


const handleYearChange = () => {
    filterData.semester_id = null;
    handleFilter();
};

  const handleFilter = () => {
    // បង្កើត Object ថ្មីមួយសម្រាប់ផ្ញើទៅកាន់ Backend ដោយមិនយកតម្លៃណាដែលទទេ ឬ null ឡើយ
    const queryParams = {};

    if (filterData.academic_year_id) {
      queryParams.academic_year_id = filterData.academic_year_id;
    }
    if (filterData.semester_id) {
      queryParams.semester_id = filterData.semester_id;
    }
    // ហៅទៅកាន់ Inertia ដោយសុវត្ថិភាព
    router.get(route('evaluation.dashboard'), queryParams, {
      preserveState: true,
      replace: true
    });
  };



</script>






