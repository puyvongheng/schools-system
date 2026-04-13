<template>
    <a-modal v-model:open="isOpen" :title="modalTitle" width="1000px" :footer="null" :maskClosable="false"
        @cancel="closeModal">


        <!-- Summary Section -->
       <a-paragraph v-if="summary">
            <strong>{{ t('major') }}:</strong> {{ summary.major_name }}<br />
            <strong>{{ t('academic_year') }}:</strong> {{ summary.academic_year_name }}<br />
            <strong>{{ t('subject') }}:</strong> {{ summary.subject_name }}<br />
            <strong>{{ t('exam') }}:</strong> {{ summary.exam_name }}<br />
            <strong>{{ t('total_students') }}:</strong> {{ summary.total_students }}
        </a-paragraph>


        <pre>
                   {{ students }}
        </pre>

        <!-- LOADING STATE -->
        <div v-if="isLoading" class="p-10 text-center">
            <a-spin size="large" :tip="t('msg_loading_grading_sheet')" />
        </div>



        <!-- TABLE -->
        <div v-else>
            <a-alert v-if="!students.length" :message="t('msg_no_students_found')" type="warning" show-icon
                class="mb-4" />

                

            <a-table v-else :dataSource="students" :columns="columns" bordered size="middle" rowKey="student_id"
                :scroll="{ x: 'max-content', y: 500 }" :pagination="false">
                <!-- HEADER CUSTOMIZATION -->
                <template #headerCell="{ column }">
                    <template v-if="column.isScore">
                        <a-space>
                            <span class="text-xs">{{ column.title }} ({{ column.maxScore }})</span>
                            <a-progress type="dashboard" :percent="column.weight" :show-info="false" :size="20" />
                        </a-space>
                    </template>
                    <template v-else>
                        {{ column.title }}
                    </template>
                </template>

                <!-- BODY CELL CUSTOMIZATION -->
                <template #bodyCell="{ column, record }">

                    <!-- STUDENT NAME -->
                    <template v-if="column.dataIndex === 'name'">
                        <a-row align="middle" :gutter="10">
                            <a-col>
                                <a-avatar
                                    :src="record.avatar ? `/storage/${record.avatar}` : '/images/default-avatar.png'"
                                    :size="30" />
                            </a-col>
                            <a-col>
                                <div class="font-bold text-gray-700">{{ record.name }}</div>
                                <div class="text-xs text-gray-400">{{ record.code }}</div>
                            </a-col>
                        </a-row>
                    </template>

                    <!-- SCORE INPUTS -->
                    <template v-else-if="column.isScore">
                        <div v-if="!savingState[`${record.student_id}_${column.typeId}`]">
                            <a-input-number v-model:value="record[`type_${column.typeId}`].value" :min="0"
                                :max="column.maxScore" :controls="false" class="text-center w-full"
                                :class="{ 'bg-green-50': record[`type_${column.typeId}`].value > 0 }" :style="{
                                    border: '1px solid #d9d9d9',
                                    borderRadius: '4px',
                                    backgroundColor: record[`type_${column.typeId}`].value > 0 ? '#F6FFED32' : ''
                                }" @blur="handleSave(record, column.typeId)"
                                @pressEnter="handleSave(record, column.typeId)" />
                        </div>
                        <div v-else class="flex justify-center py-1">
                            <loading-outlined spin style="color:#1890ff;" />
                        </div>
                    </template>

                    <!-- TOTAL -->
                    <template v-else-if="column.dataIndex === 'total'">
                        <a-progress type="circle" :percent="calculateTotalPercent(record)"
                            :format="() => calculateTotal(record)" :size="30" />
                        <span class="ml-2 text-xs text-gray-500">#{{ record.rank }}</span>
                    </template>
                </template>
            </a-table>
        </div>
  
    </a-modal>
</template>

<script setup>
    import { ref, computed, watch } from "vue";
    import { useI18n } from "vue-i18n";

    const { t } = useI18n();
    import { message } from 'ant-design-vue';
    import { LoadingOutlined } from '@ant-design/icons-vue';
    import axios from 'axios';

    // Props passed from Parent
    const props = defineProps({
        academicYearId: [Number, String],
        semesterId: [Number, String],
        termId: [Number, String],
        majorId: [Number, String],
        subjectId: [Number, String],
        examId: [Number, String],
        title: { type: String, default: "" }
    });

    const isOpen = ref(false);
    const isLoading = ref(false);
    const students = ref([]);
    const scoreTypes = ref([]);
    const savingState = ref({});
    const summary = ref({});


    const modalTitle = computed(() => {
        return props.title || t('grading_sheet');
    });

    // EXPOSE METHOD TO OPEN MODAL
    const open = () => {
        if (!props.subjectId || !props.examId || !props.majorId) {
            message.error(t('msg_missing_params'));
            return;
        }
        isOpen.value = true;
        fetchSheetData();
    };

    const closeModal = () => {
        isOpen.value = false;
        students.value = [];
        scoreTypes.value = [];
    };

    defineExpose({ open });

    // --- DATA FETCHING ---
    const fetchSheetData = async () => {
        isLoading.value = true;
        try {
            const response = await axios.get(route('educational.scores.json'), {
                params: {
                    academic_year_id: props.academicYearId,
                    semester_id: props.semesterId,
                    term_id: props.termId,
                    major_id: props.majorId,
                    subject_id: props.subjectId,
                    exam_id: props.examId,
                }
            });

            console.log('Response data:', response.data);

            students.value = response.data.students || [];
            scoreTypes.value = response.data.scoreTypes || [];
            summary.value=response.data.summary ||[]

        } catch (error) {
            isLoading.value = false;

            console.error(error);
            message.error(t('msg_failed_to_load_grading_sheet'));
        } finally {
            isLoading.value = false;
        }
    };

    // --- TABLE COLUMNS ---
    const columns = computed(() => {
        let cols = [
            { title: "#", dataIndex: "code", width: 80, fixed: 'left' },
            { title: t('student_name'), dataIndex: "name", width: 200, fixed: 'left' },
        ];
        

        scoreTypes.value.forEach(t => {
            cols.push({
                title: t.name,
                dataIndex: `type_${t.id}`,
                key: t.id,
                isScore: true,
                typeId: t.id,
                maxScore: t.max_score,
                weight: t.weight,
                width: 100,
                align: 'center'
            });
        });

        cols.push({ title: t('total'), dataIndex: "total", width: 100, fixed: 'right', align: 'center', className: 'bg-gray-50' });
        return cols;
    });

    // --- CALCULATIONS ---
    const maxTotal = computed(() => scoreTypes.value.reduce((sum, t) => sum + Number(t.max_score), 0));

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

    const calculateTotalPercent = (record) => {
        const total = calculateTotal(record);
        if (maxTotal.value === 0) return 0;
        return Math.round((total / maxTotal.value) * 100);
    };

    // --- SAVING ---
    const handleSave = async (record, typeId) => {
        const cellKey = `${record.student_id}_${typeId}`;
        const cellData = record[`type_${typeId}`];

        // Optimistic UI update or check logic here if needed

        savingState.value[cellKey] = true;

        try {
            await axios.post(route('educational.scores.upsert'), {
                student_id: record.student_id,
                score_type_id: typeId,
                exam_id: props.examId,
                subject_id: props.subjectId,
                score: cellData.value
            });
            // Optional: message.success("Saved"); // Can get annoying if too frequent
        } catch (e) {
            console.error(e);
            message.error(`Failed to save score for ${record.name}`);
        } finally {
            delete savingState.value[cellKey];
        }
    };
</script>