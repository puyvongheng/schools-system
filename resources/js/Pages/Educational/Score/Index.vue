<template>
    <AuthenticatedLayout header-title="Student Grading">

        <!-- FILTERS CARD -->
        <a-card>
            <a-form layout="vertical">

                <a-row :gutter="16">

  
                <!-- Row 1 -->

                    <a-flex wrap="wrap" gap="small">

                        <a-form-item label="Academic Year" required>
                            <a-select v-model:value="filters.academic_year_id " placeholder="Select Year" style="width: 100px;"
                                @change="reload">
                                <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                                    {{ y.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
            

                    <!-- Semester -->
                        <a-form-item label="Semester">
                            <a-select v-model:value="filters.semester_id" placeholder="Select Semester" allowClear                             style="width: 100px;"
                                @change="reload">
                                <a-select-option v-for="sem in semesters" :key="sem.id" :value="sem.id">
                                    {{ sem.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>

                    <!-- Term -->
                        <a-form-item label="Term">
                            <a-select v-model:value="filters.term_id" placeholder="Select Term" allowClear  style="width: 100px;"
                                @change="reload">
                                <a-select-option v-for="t in terms" :key="t.id" :value="t.id">
                                    {{ t.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>

                    <!-- Major -->
                        <a-form-item label="Major / Class" required>
                            <a-select v-model:value="filters.major_id" placeholder="Select Major" show-search
                            style="width: 100px;"
                                :filter-option="filterOption" @change="reload">
                                <a-select-option v-for="m in majors" :key="m.id" :value="m.id">
                                    {{ m.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>

                <!-- Row 2 -->
                    <!-- Exam -->
                        <a-form-item label="Exam Title" required>
                            <a-select v-model:value="filters.exam_id" placeholder="Select Exam" 
                            style="width: 100px;"
                            @change="reload">
                                <a-select-option v-for="e in exams" :key="e.id" :value="e.id">
                                    {{ e.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>

                    <!-- Subject -->
                        <a-form-item label="Subject" required>
                            <a-select v-model:value="filters.subject_id" placeholder="Select Subject" show-search
                            style="width: 100px;"
                                :filter-option="filterOption" @change="reload">
                                <a-select-option v-for="s in subjects" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>

                    <!-- Search -->
                        <a-form-item label="Search Student">
                            <a-input v-model:value="filters.search" placeholder="ID or Name..." allowClear
                            style="width: 200px;"
                                @pressEnter="reload">
                                <template #prefix>
                                    <search-outlined />
                                </template>
                            </a-input>
                        </a-form-item>
                


         

                </a-flex>

                 <a-form-item label=" ">

                      <a-flex wrap="wrap" gap="small">

                        <a-button type="primary"  @click="reload" :loading="isLoading">
                            <template #icon>
                                <filter-outlined />
                            </template>
                            Load Sheet
                        </a-button>

                        <Link :href="route('educational.transcript.index')">
                            <a-button type="default">Go to Transcript</a-button>
                        </Link>
                       </a-flex>
                      </a-form-item>

                        </a-row>
            </a-form>
        </a-card>


            <!-- WARNING -->
            <a-alert v-if="!filters.academic_year_id || !filters.major_id || !filters.exam_id || !filters.subject_id"
                message="Please select Academic Year, Major, Exam, and Subject to grade." type="info" show-icon
                class="mb-6" />

            <!-- TABLE -->
            <a-table v-else :dataSource="localStudents" :columns="columns" :loading="isLoading" bordered size="middle"
                rowKey="student_id" :scroll="{ x: 'max-content' }">

                <!-- 🟢 NEW: CUSTOM HEADER CELL TEMPLATE -->
                <template #headerCell="{ column }">
                    <!-- Custom Render for Score Columns -->
                    <template v-if="column.isScore">
                        <a-space>
                                {{ column.title }} ({{ column.maxScore }}) 

                                <a-progress type="dashboard" :percent="column.weight" :show-info="false" :size="30">
                                </a-progress>
                           </a-space>
                            <!-- Progress Circle -->
                            
                    </template>

                    <!-- Default Render for other columns -->
                    <template v-else>
                        {{ column.title }}
                    </template>
                </template>

                <!-- BODY CELL TEMPLATES -->
                <template #bodyCell="{ column, record }">

                    <!-- Student Info -->
                    <template v-if="column.dataIndex === 'name'">
                        <a-row align="middle" :gutter="10">
                            <!-- Avatar -->
                            <a-col>
                                <a-avatar
                                    :src="record.avatar ? `/storage/${record.avatar}` : '/images/default-avatar.png'"
                                    :size="30" style="border: 1px solid #eee;" />
                            </a-col>
                            <!-- Text Info -->
                            <a-col>
                                <div class="font-bold text-gray-700">{{ record.name }}</div>
                                <div class="text-xs text-gray-400">{{ record.code }}</div>
                            </a-col>
                        </a-row>
                    </template>

                    <!-- Score Inputs -->
                    <template v-else-if="column.isScore">
                          <!-- Hidden when saving -->
                        <div v-if="!savingState[`${record.student_id}_${column.typeId}`]">
                            <a-input-number v-model:value="record[`type_${column.typeId}`].value" :min="0"
                                :max="column.maxScore" :controls="false"
                                :style="
    { 
                                        borderRadius: '5px',
                                        border: '1px solid #06B5D485',
                                        width: '100%',
                                        textAlign: 'center',
                                        backgroundColor: record[`type_${column.typeId}`].value > 0 ? '#3453453C' : '#FFFFFF5E',
                                        transition: '0.2s ease'
                                
                                }

                                "


                                :class="{ 'bg-green-50': record[`type_${column.typeId}`].value > 0 }"
                                @blur="handleSave(record, column.typeId)"
                                @pressEnter="handleSave(record, column.typeId)" />

                            <a-progress type="line"
                                :percent="calculatePercent(record[`type_${column.typeId}`].value, column.maxScore)"
                                :size="3" :show-info="false" />
                        </div>

                        <!-- Only show spinner when saving -->
                        <div v-else class="flex justify-center py-2">
                            <loading-outlined spin style="font-size: 20px; color:#3b82f6;" />
                        </div>

                    </template>

                    <!-- Total -->
                    <template v-else-if="column.dataIndex === 'total'">
                        <!-- <div class="font-bold text-center text-blue-600">{{ calculateTotal(record) }}</div> -->
                               <!-- Average -->
                     
                        <a-progress type="circle" :percent="calculateTotalPercent(record)"
                            :format="() => `${calculateTotal(record)} `"
                         :size="30" :show-info="true"/>
                          #{{ record.rank }}

                    </template>

                </template>
            </a-table>

     
     
            <a-button type="primary" @click="openGradingModal(1)">Input Scores for Math</a-button>
<a-button type="primary" @click="openGradingModal(2)">Input Scores for Physics</a-button>
       <GradingModal ref="gradingModalRef" :academic-year-id="selectedYear" :semester-id="selectedSemester"
            :term-id="selectedTerm" :major-id="selectedMajor" :subject-id="currentSubject   " :exam-id="selectedExam" />


    </AuthenticatedLayout>
</template>

<script setup>
    import GradingModal from './ScoreSheet.vue';

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { router, Link } from '@inertiajs/vue3' // Added Link import
    import { ref, computed, watch } from "vue" // Removed 'h'
    import { Progress, message } from 'ant-design-vue'; // Removed 'h' usage inside script
    import axios from 'axios'
    import { SearchOutlined, FilterOutlined, LoadingOutlined } from '@ant-design/icons-vue'
    import dayjs from "dayjs"; // ✅ 1. Import dayjs

    const selectedYear = ref(1);
    const selectedSemester = ref(1);
    const selectedTerm = ref(1);
    const selectedMajor = ref(1);
    const selectedSubject = ref(1);
    const selectedExam = ref(7);
    const currentSubject = ref(null);

    // Reference to the modal
    const gradingModalRef = ref(null);

    const openGradingModal = (subjectId) => {
        currentSubject.value = subjectId;
        gradingModalRef.value.open();
    };
    const props = defineProps({
        students: { type: Array, default: () => [] },
        scoreTypes: { type: Array, default: () => [] },
        academicYears: Array,
        semesters: Array,
        terms:   Array,
        majors: Array,
        exams: Array,
        subjects: Array,
        filters: Object
    })

    const filters = ref({
        academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : null,
        major_id: props.filters.major_id ? Number(props.filters.major_id) : null,
        semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null,
        term_id: props.filters.term_id ? Number(props.filters.term_id) : null,
        exam_id: props.filters.exam_id ? Number(props.filters.exam_id) : null,
        subject_id: props.filters.subject_id ? Number(props.filters.subject_id) : null,
        search: props.filters.search || ''
    })


    
    const localStudents = ref([...props.students])
    const isLoading = ref(false)
    const savingState = ref({})

    watch(() => props.students, (val) => localStudents.value = [...val])

    // 🟢 MODIFIED: Simplified Columns (Logic moved to HTML)
    const columns = computed(() => {
        let cols = [
            { title: "#", dataIndex: "code", width: 100, fixed: 'left' },
            { title: "Student Name", dataIndex: "name", width: 250, fixed: 'left' },
        ]

        props.scoreTypes.forEach(t => {
            cols.push({
                // We just pass the string title here, the HTML template handles the fancy rendering
                title: t.name,
                dataIndex: `type_${t.id}`,
                key: t.id,
                isScore: true,       // Custom flag to check in template
                typeId: t.id,
                maxScore: t.max_score,
                weight: t.weight,
                width: 120,          // Increased slightly for visual space
                align: 'center'
            })
        })

        cols.push({ title: "Total", dataIndex: "total", width: 80, fixed: 'right', align: 'center', className: 'bg-gray-50' })
        return cols
    })

    const reload = () => {
        if (!filters.value.major_id || !filters.value.academic_year_id) return;
        isLoading.value = true
        router.get(route('educational.scores.index'), filters.value, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => isLoading.value = false
        })
    }

    const calculatePercent = (value, max) => {
        if (!value || !max) return 0;
        return Math.round((value / max) * 100);
    };

    const maxTotal = props.scoreTypes.reduce((sum, t) => sum + Number(t.max_score), 0);



    const calculateTotal = (record) => {
        let sum = 0;
        Object.keys(record).forEach(key => {
            if (key.startsWith("type_")) {
                const v = record[key]?.value;
                if (v !== null && v !== undefined) sum += Number(v);
            }
        });
        return sum;
    };

    // Convert total to percent
    const calculateTotalPercent = (record) => {
        const total = calculateTotal(record);
        if (maxTotal === 0) return 0;
        return Math.round((total / maxTotal) * 100);
    };

    const filterOption = (input, option) => option.children[0].children.toLowerCase().indexOf(input.toLowerCase()) >= 0

 

    const handleSave = async (record, typeId) => {
        if (!filters.value.exam_id || !filters.value.subject_id) return message.error("Missing Exam or Subject")

        const cellKey = `${record.student_id}_${typeId}`
        const cellData = record[`type_${typeId}`]
        savingState.value[cellKey] = true

        try {
            await axios.post(route('educational.scores.upsert'), {
                student_id: record.student_id,
                score_type_id: typeId,
                exam_id: filters.value.exam_id,
                subject_id: filters.value.subject_id,
                score: cellData.value
            })
            message.success({ content: 'Saved', key: cellKey, duration: 1 })
        } catch (e) {
            console.error(e)
            message.error('Failed')
        } finally {
            delete savingState.value[cellKey]
        }
    } 
</script>

