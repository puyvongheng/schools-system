<template>
    <AuthenticatedLayout header-title="Student Grading">

      <!-- FILTERS -->
       <div class="mb-3">
           <a-form layout="vertical">
               <a-flex wrap="wrap" gap="small">

                  <!-- Academic Year -->
                   <a-form-item label="Academic Year" required>
                       <a-select v-model:value="filters.academic_year_id" style="width: 140px" @change="reload">
                            <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                                {{ y.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                    <!-- Semester -->
                   <a-form-item label="Semester">
                       <a-select v-model:value="filters.semester_id" allowClear style="width: 140px" @change="reload">
                            <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">
                                {{ s.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>

                    <!-- Major -->
                   <a-form-item label="Major / Class" required>
                       <a-select v-model:value="filters.major_id" style="width: 160px" show-search
                            :filter-option="filterOption" @change="reload">
                            <a-select-option v-for="m in majors" :key="m.id" :value="m.id">
                                {{ m.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>

                    <!-- Subject -->
                   <a-form-item label="Subject" required>
                       <a-select v-model:value="filters.subject_id" style="width: 160px" show-search
                            :filter-option="filterOption" @change="reload">
                            <a-select-option v-for="s in subjects" :key="s.id" :value="s.id">
                                {{ s.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>

                    <!-- Search -->
                   <a-form-item label="Search">
                        <a-input v-model:value="filters.search" allowClear style="width: 200px"
                            placeholder="Code or name" @pressEnter="reload">
                            <template #prefix>
                               <SearchOutlined />
                            </template>
                        </a-input>
                    </a-form-item>

                   <a-form-item label=" ">
                       <a-button type="primary" :loading="isLoading" @click="reload">
                            <FilterOutlined /> Load
                        </a-button>
                   </a-form-item>

              </a-flex>
            </a-form>
       </div>

      <!-- WARNING -->
       <a-alert v-if="!filters.academic_year_id || !filters.major_id || !filters.subject_id" type="info" show-icon
            message="Please select Academic Year, Major, and Subject." class="my-4" />

      <!-- TABLE -->
       <a-table v-else :dataSource="localStudents" :columns="columns" :loading="isLoading" rowKey="enrollment_id"
            bordered :scroll="{ x: 'max-content' }">

          <!-- HEADER -->
            <template #headerCell="{ column }">
               <template v-if="column.isScore">
                    <a-space>
                        {{ column.title }} ({{ column.maxScore }})
                       <a-progress type="dashboard" :percent="column.weight" :show-info="false" :size="28" />
                    </a-space>
               </template>
               <template v-else>{{ column.title }}</template>
            </template>
            
          <!-- BODY -->
            <template #bodyCell="{ column, record }">

               <!-- Name -->
                <template v-if="column.dataIndex === 'name'">
                    <pre>{{ record }}</pre>
                    <a-space>
                        <a-avatar :src="record.avatar ? `/storage/${record.avatar}` : undefined" />
                        <div>
                            <div class="font-semibold">{{ record.name }}</div>
                            <div class="text-xs text-gray-400">{{ record.code }}</div>
                       </div>
                    </a-space>
                </template>

              <!-- Score -->
                <template v-else-if="column.isScore">
                   <a-input-number v-model:value="record[`type_${column.typeId}`].value" :min="0"
                       :max="column.maxScore" :controls="false" style="width: 100%"
                        @blur="handleSave(record, column.typeId)" @pressEnter="handleSave(record, column.typeId)" />
                </template>

              <!-- Total -->
                <template v-else-if="column.dataIndex === 'total'">
                   <div class="text-center font-semibold">
                        {{ calculateTotal(record) }} <br />
                        <small>#{{ record.rank }}</small>
                    </div>
                </template>

          </template>
        </a-table>

    </AuthenticatedLayout>
</template>
<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { router } from '@inertiajs/vue3'
    import { ref, computed, watch } from 'vue'
    import axios from 'axios'
    import { message } from 'ant-design-vue'
    import { SearchOutlined, FilterOutlined } from '@ant-design/icons-vue'

    const props = defineProps({
        students: Array,
        scoreTypes: Array,
        academicYears: Array,
        semesters: Array,
        majors: Array,
        subjects: Array,
        filters: Object,
    })

    const filters = ref({
        academic_year_id: props.filters.academic_year_id ?? null,
        semester_id: props.filters.semester_id ?? null,
        major_id: props.filters.major_id ?? null,
        subject_id: props.filters.subject_id ?? null,
        search: props.filters.search ?? '',
    })

    const localStudents = ref([...props.students])
    const isLoading = ref(false)

    watch(() => props.students, v => localStudents.value = [...v])

    /* ================= COLUMNS ================= */
    const columns = computed(() => {
        const cols = [
            { title: 'Code', dataIndex: 'code', width: 100, fixed: 'left' },
            { title: 'Student', dataIndex: 'name', width: 250, fixed: 'left' },
        ]

        props.scoreTypes.forEach(t => {
            cols.push({
                title: t.name,
                dataIndex: `type_${t.id}`,
                isScore: true,
                typeId: t.id,
                maxScore: t.max_score,
                weight: t.weight,
                width: 120,
                align: 'center',
            })
        })

        cols.push({ title: 'Total', dataIndex: 'total', width: 100, fixed: 'right', align: 'center' })
        return cols
    })

    /* ================= HELPERS ================= */
    const reload = () => {
        if (!filters.value.academic_year_id || !filters.value.major_id || !filters.value.subject_id) return
        isLoading.value = true
        router.get(route('educational.scores.index'), filters.value, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => isLoading.value = false,
        })
    }

    const calculateTotal = record => {
        return Object.keys(record)
            .filter(k => k.startsWith('type_'))
            .reduce((sum, k) => sum + Number(record[k]?.value ?? 0), 0)
    }

    const filterOption = (input, option) =>
        option.children[0].children.toLowerCase().includes(input.toLowerCase())

    /* ================= SAVE ================= */
    const handleSave = async (record, typeId) => {
        try {
            await axios.post(route('educational.scores.upsert'), {
                student_enrollment_id: record.enrollment_id,
                subject_id: filters.value.subject_id,
                semester_id: filters.value.semester_id,
                score_type_id: typeId,
                score: record[`type_${typeId}`].value,
            })
            message.success('Saved')
        } catch (e) {
            console.error(e)
            message.error('Save failed')
        }
    }
</script>

