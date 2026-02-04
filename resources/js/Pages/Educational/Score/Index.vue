<template>
    <AuthenticatedLayout header-title="បញ្ចូលពិន្ទុសិស្ស (Student Grading)">
        <!-- FILTER CARD -->
          <a-form layout="vertical">
<a-row :gutter="16">     
                    <!-- Academic Year -->
                    <a-col :xs="24" :sm="12" :md="4" :lg="3">
                        <a-form-item label="ឆ្នាំសិក្សា" required>
                            <a-select v-model:value="filters.academic_year_id" class="w-full"
                                @change="handleYearChange">
                                <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">
                                    {{ y.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                        <!-- Semester -->
                    <a-col :xs="24" :sm="12" :md="4" :lg="3">
                        <a-form-item label="ឆមាស" required>
                            <a-select v-model:value="filters.semester_id" class="w-full" placeholder="ជ្រើសឆមាស"
                                @change="reload">
                                <a-select-option v-for="s in dropdowns.semesters" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- Generation -->
                    <a-col :xs="24" :sm="12" :md="4" :lg="3">
                        <a-form-item label="ជំនាន់ (Generation)">
                            <a-select v-model:value="filters.generation_id" class="w-full" allowClear @change="reload">
                                <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">
                                    {{ y.generations }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                

                    <!-- Major -->
                    <a-col :xs="24" :sm="12" :md="4" :lg="4">
                        <a-form-item label="ជំនាញ (Major)" required>
                            <a-select v-model:value="filters.major_id" show-search class="w-full" @change="reload">
                                <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">
                                    {{ m.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- Year Level -->
                    <a-col :xs="24" :sm="12" :md="4" :lg="3">
                        <a-form-item label="ឆ្នាំសិក្សា (Level)">
                            <a-radio-group v-model:value="filters.year_level" button-style="solid" class="w-full"
                                @change="reload">
                                <a-radio-button value="">All</a-radio-button>
                                <a-radio-button v-for="n in 4" :key="n" :value="String(n)">
                                    {{ n }}
                                </a-radio-button>
                            </a-radio-group>
                        </a-form-item>
                    </a-col>

                    <!-- Shift -->
                    <a-col :xs="24" :sm="12" :md="4" :lg="3">
                        <a-form-item label="វេន (Shift)">
                            <a-select v-model:value="filters.shift_id" class="w-full" allowClear @change="reload">
                                <a-select-option v-for="s in dropdowns.shifts" :key="s.id" :value="s.id">
                                    {{ s.name_kh }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- Subject -->
                    <a-col :xs="24" :sm="12" :md="6" :lg="3">
                        <a-form-item label="មុខវិជ្ជា (Subject)" required>
                            <a-select v-model:value="filters.subject_id" show-search class="w-full" @change="reload">
                                <a-select-option v-for="s in dropdowns.subjects" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- Search -->
                    <!-- <a-col :xs="24" :md="6">
                        <a-form-item label="ស្វែងរកឈ្មោះ / កូដ">
                            <a-input v-model:value="filters.search" placeholder="Search student..." allowClear
                                @pressEnter="reload">
                                <template #prefix>
                                    <SearchOutlined class="text-gray-400" />
                                </template>
                            </a-input>
                        </a-form-item>
                    </a-col> -->


                    <a-col :xs="24" :md="6" :lg="2">    
                        <a-form-item label=" ">
                        <a-button type="primary" danger @click="downloadPdf" :disabled="!filters.subject_id">
                            <template #icon>
                                <FilePdfOutlined />
                            </template>
                            PDF
                        </a-button>

                        </a-form-item>
                        </a-col>

                            <a-col :xs="24" :md="6" :lg="2">    
                        <a-form-item label=" ">
                        <a-button type="default" @click="goToMajorTotal"
                            :disabled="!filters.academic_year_id || !filters.semester_id || !filters.major_id">
                            សរុបតាមជំនាញ
                        </a-button>
                      </a-form-item>
                      </a-col>

                </a-row>
            </a-form>




                 <div class="filters-info text-center" >
            <a-flex>  
                <a-flex-item >   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">ឆ្នាំសិក្សា:</span>
                    {{ selectedNames.academic_year_name  || 'N/A' }}
                </a-flex-item>
                <a-flex-item >   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">ឆមាស:</span>
                    {{ selectedNames.semester_name  || 'N/A' }}
                </a-flex-item>
                      <a-flex-item >   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">ជំនាន់:</span>
                    {{ selectedNames.generation_name  || 'N/A' }}
                </a-flex-item>
                
                
                <a-flex-item >   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">ឆ្នាំ:</span>
                    {{ filters.year_level  || 'N/A' }}
                </a-flex-item>

                <a-flex-item >   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">ជំនាញ:</span>
                    {{ selectedNames.major_name  || 'N/A' }}
                </a-flex-item>

                <a-flex-item >   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">វេនសិក្សា:</span>
                    {{ selectedNames.shift_name  || 'N/A' }}
                </a-flex-item>
                <a-flex-item >   
                    <span style=" font-family: 'Moul', sans-serif; margin-left: 10px;">មុខវិជ្ជា:</span>
                    {{ selectedNames.subject_name  || 'N/A' }}
                </a-flex-item>


                
    
           </a-flex>
        </div> 

        <!-- EMPTY STATE -->
        <div v-if="!filters.academic_year_id || !filters.major_id || !filters.subject_id || !filters.semester_id">
            <a-empty description="សូមជ្រើសរើស ឆ្នាំសិក្សា ឆមាស ជំនាញ និង មុខវិជ្ជា" />
        </div>



        <!-- TABLE -->
        <a-table v-else :dataSource="localStudents" :columns="columns" :loading="isLoading" rowKey="enrollment_id"
            bordered :pagination="false" :scroll="{ x: 'max-content' }">
            <!-- Header -->
            <template #headerCell="{ column }">
                <template v-if="column.dataIndex === 'name'">
                    ឈ្មោះសិស្ស

                    <a-input v-model:value="filters.search" placeholder="Search student..." allowClear
                            size="small"
                                @pressEnter="reload">
                           
                    </a-input>
                </template>


                <template v-if="column.isScore">
                    <div class="text-center">
                        <div class="font-bold">{{ column.title }}</div>
                        <div class="text-[10px] text-blue-500">
                            {{ column.maxScore }}pt ({{ column.weight }}%)
                        </div>
                    </div>
                </template>


            </template>

            <!-- Body -->
            <template #bodyCell="{ column, record }">


                <template v-if="column.dataIndex === 'name'">


                    <a-space>
                        <a-avatar :src="record.avatar ? `/storage/${record.avatar}` : undefined">
                            {{ record.name.charAt(0) }}
                        </a-avatar>
                        <div>
                            <div class="font-bold text-gray-800">{{ record.name }}</div>
                            <div class="text-xs text-gray-400">{{ record.code }}</div>
                        </div>
                    </a-space>
                </template>

                <template v-else-if="column.isScore">
                    <a-input-number v-model:value="record[`type_${column.typeId}`].value" class="w-full text-center"
                        :min="0" :max="column.maxScore" :controls="false" placeholder="0"
                        @blur="handleSave(record, column.typeId)" />
                </template>

                <template v-else-if="column.dataIndex === 'total'">
                    <div class="text-center">
                        <div class="text-lg font-bold text-blue-600">{{ record.total }}</div>
                        <a-tag color="purple">Rank {{ record.rank }}</a-tag>
                    </div>
                </template>

            </template>
        </a-table>

     

    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, computed, watch } from 'vue'
    import { router } from '@inertiajs/vue3'
    import axios from 'axios'
    import { message } from 'ant-design-vue'
    import { SearchOutlined , FilePdfOutlined } from '@ant-design/icons-vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    const props = defineProps({
        data: Array,
        dropdowns: Object,
        filters: Object,
    })

    const downloadPdf = () => {
        // បង្កើត Query String ពី filters object
        const params = new URLSearchParams(filters.value).toString();
        const url = route('educational.scores.pdf') + '?' + params;
        window.open(url, '_blank'); // បើក PDF ក្នុង Tab ថ្មី
    };

    const goToMajorTotal = () => {
        router.get(
            route('educational.scores.major-total.index'),
            {
                academic_year_id: filters.value.academic_year_id,
                semester_id: filters.value.semester_id,
                major_id: filters.value.major_id,
                year_level: filters.value.year_level,
                shift_id: filters.value.shift_id,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        )
    }


    const filters = ref({
        academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : props.dropdowns.academicYears[0]?.id,
        generation_id: props.filters.generation_id ? Number(props.filters.generation_id) : null,
        semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null,
        major_id: props.filters.major_id ? Number(props.filters.major_id) : null,
        subject_id: props.filters.subject_id ? Number(props.filters.subject_id) : null,
        year_level: props.filters.year_level !== undefined ? String(props.filters.year_level) : '', // រក្សាជា String
        shift_id: props.filters.shift_id ? Number(props.filters.shift_id) : null,
        search: props.filters.search ?? '',
    })
    const localStudents = ref([...props.data])
    const isLoading = ref(false)

    watch(() => props.data, v => (localStudents.value = [...v]))

    const columns = computed(() => {
        const cols = [
            { title: 'អត្តលេខ / ឈ្មោះសិស្ស', dataIndex: 'name', width: 260, fixed: 'left' },
        ]

        props.dropdowns.scoreTypes.forEach(t => {
            cols.push({
                title: t.name,
                isScore: true,
                typeId: t.id,
                maxScore: t.max_score,
                weight: t.weight,
                width: 120,
                align: 'center',
            })
        })

        cols.push({
            title: 'សរុប / Rank',
            dataIndex: 'total',
            width: 140,
            fixed: 'right',
            align: 'center',
        })

        return cols
    })

    const reload = () => {
        isLoading.value = true
        router.get(route('educational.scores.index'), filters.value, {
            preserveState: true,
            preserveScroll: true,
            only: ['data', 'dropdowns', 'filters'],
            onFinish: () => (isLoading.value = false),
        })
    }

    const handleYearChange = () => {
        filters.value.semester_id = null
        reload()
    }

    const handleSave = async (record, typeId) => {
        try {
            await axios.post(route('educational.scores.upsert'), {
                student_enrollment_id: record.enrollment_id,
                subject_id: filters.value.subject_id,
                semester_id: filters.value.semester_id,
                score_type_id: typeId,
                score: record[`type_${typeId}`].value,
            })
            message.success({ content: 'Saved', duration: 0.8 })
        } catch {
            message.error('Save failed')
        }
    }






        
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
    props.dropdowns?.academicYears,
    filters.value.academic_year_id,
    'name'
  ),

  generation_name: findNameById(
    props.dropdowns?.academicYears,
    filters.value.generation_id,
    'generations'
  ),

  shift_name: findNameById(
    props.dropdowns?.shifts,
    filters.value.shift_id,
    'name_kh'
  ),

  semester_name: findNameById(
    props.dropdowns?.semesters,
    filters.value.semester_id,
    'name'
  ),

  subject_name: findNameById(
    props.dropdowns?.subjects,
    filters.value.subject_id,
    'name'
  ),

  major_name: findNameById(
    props.dropdowns?.majors,
    filters.value.major_id,
    'name'
  ),
}))


</script>

<style scoped>
    .w-full {
        width: 100%;
    }

    :deep(.ant-input-number-handler-wrap) {
        display: none;
    }
</style>
