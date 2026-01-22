<template>
    <AuthenticatedLayout header-title="បញ្ចូលពិន្ទុសិស្ស (Student Grading)">
        <a-card class="mb-4 shadow-sm" :bordered="false">
            <a-form layout="vertical">
                <a-row :gutter="[16, 0]">
                    <a-col :xs="24" :sm="12" :md="4">
                        <a-form-item label="ឆ្នាំសិក្សា (Academic Year)" required>
                            <a-select v-model:value="filters.academic_year_id" class="w-full"
                                @change="handleYearChange">
                                <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">
                                    {{ y.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :md="4">
                        <a-form-item label="ឆមាស (Semester)">
                            <a-select v-model:value="filters.semester_id" class="w-full" allowClear
                                placeholder="ទាំងអស់" @change="reload">
                                <a-select-option v-for="s in dropdowns.semesters" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :md="5">
                        <a-form-item label="ជំនាញ/ថ្នាក់ (Major/Class)" required>
                            <a-select v-model:value="filters.major_id" show-search class="w-full" @change="reload">
                                <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">
                                    {{ m.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :md="5">
                        <a-form-item label="មុខវិជ្ជា (Subject)" required>
                            <a-select v-model:value="filters.subject_id" show-search class="w-full" @change="reload">
                                <a-select-option v-for="s in dropdowns.subjects" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :md="6">
                        <a-form-item label="ស្វែងរកឈ្មោះ/កូដ">
                            <a-input v-model:value="filters.search" placeholder="ស្វែងរកសិស្ស..." @pressEnter="reload"
                                allowClear>
                                <template #prefix>
                                    <SearchOutlined class="text-gray-400" />
                                </template>
                            </a-input>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-card>

        <div v-if="!filters.academic_year_id || !filters.major_id || !filters.subject_id"
            class="py-20 text-center bg-white rounded-lg border-dashed border-2 border-gray-200">
            <a-empty description="សូមជ្រើសរើសឆ្នាំសិក្សា ជំនាញ និងមុខវិជ្ជា ដើម្បីបង្ហាញបញ្ជីសិស្ស" />
        </div>

        <a-table v-else :dataSource="localStudents" :columns="columns" :loading="isLoading" rowKey="enrollment_id"
            bordered :pagination="false" :scroll="{ x: 'max-content', y: 700 }">
            <template #headerCell="{ column }">
                <template v-if="column.isScore">
                    <div class="text-center">
                        <div class="font-bold">{{ column.title }}</div>
                        <div class="text-xs text-blue-500">ពិន្ទុអតិបរមា: {{ column.maxScore }}</div>
                    </div>
                </template>
            </template>

            <template #bodyCell="{ column, record }">
                <template v-if="column.dataIndex === 'name'">
                    <a-space>
                        <a-avatar :src="record.avatar ? `/storage/${record.avatar}` : undefined" :size="32">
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
                        :min="0" :max="column.maxScore" :controls="false" placeholder="0.00"
                        @blur="handleSave(record, column.typeId)" />
                </template>

                <template v-else-if="column.dataIndex === 'total'">
                    <div class="text-center">
                        <div class="text-lg font-bold text-blue-600">{{ record.total }}</div>
                        <a-tag color="purple" class="m-0">លេខ {{ record.rank }}</a-tag>
                    </div>
                </template>
            </template>
        </a-table>
    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, computed, watch } from 'vue';
    import { router } from '@inertiajs/vue3';
    import axios from 'axios';
    import { message } from 'ant-design-vue';
    import { SearchOutlined } from '@ant-design/icons-vue';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

    // ទទួល Props តាមរចនាសម្ព័ន្ធដែលបាន Optimize ពី Controller
    const props = defineProps({
        data: Array,       // បញ្ជីសិស្ស និងពិន្ទុ
        dropdowns: Object,  // academicYears, semesters, majors, subjects, scoreTypes
        filters: Object,    // លក្ខខណ្ឌ Filter ចាស់ៗ
    });

    // រៀបចំ State សម្រាប់ Filter
    const filters = ref({
        academic_year_id: props.filters.academic_year_id ?? props.dropdowns.academicYears[0]?.id,
        semester_id: props.filters.semester_id ?? null,
        major_id: props.filters.major_id ?? null,
        subject_id: props.filters.subject_id ?? null,
        search: props.filters.search ?? '',
    });

    const localStudents = ref([...props.data]);
    const isLoading = ref(false);

    // Update ទិន្នន័យសិស្សនៅពេល Props ប្តូរ (ក្រោយពេល Reload)
    watch(() => props.data, (newVal) => {
        localStudents.value = [...newVal];
    });

    /* ================= កំណត់ Columns នៃតារាង (Dynamic Columns) ================= */
    const columns = computed(() => {
        const cols = [
            { title: 'អត្តលេខ/ឈ្មោះសិស្ស', dataIndex: 'name', width: 280, fixed: 'left' },
        ];

        // បន្ថែម Column តាមប្រភេទពិន្ទុ (Attendance, Homework, Midterm...)
        props.dropdowns.scoreTypes.forEach(t => {
            cols.push({
                title: t.name,
                dataIndex: `type_${t.id}`,
                isScore: true,
                typeId: t.id,
                maxScore: t.max_score,
                weight: t.weight,
                width: 140,
                align: 'center',
            });
        });

        cols.push({ title: 'សរុប/ចំណាត់ថ្នាក់', dataIndex: 'total', width: 150, fixed: 'right', align: 'center' });
        return cols;
    });

    /* ================= មុខងារជំនួយ (Helpers) ================= */
    const reload = () => {
        // ឆែកលក្ខខណ្ឌចាំបាច់មុននឹង Load
        if (!filters.value.academic_year_id || !filters.value.major_id || !filters.value.subject_id) return;

        isLoading.value = true;
        router.get(route('educational.scores.index'), filters.value, {
            preserveState: true,
            preserveScroll: true,
            only: ['data', 'dropdowns', 'filters'], // ទាញយកតែទិន្នន័យចាំបាច់
            onFinish: () => isLoading.value = false,
        });
    };

    const handleYearChange = () => {
        filters.value.semester_id = null; // សម្អាតឆមាសពេលប្តូរឆ្នាំសិក្សា
        reload();
    };

    /* ================= មុខងាររក្សាទុកពិន្ទុ (Auto-Save on Blur) ================= */
    const handleSave = async (record, typeId) => {
        const val = record[`type_${typeId}`].value;

        try {
            const response = await axios.post(route('educational.scores.upsert'), {
                student_enrollment_id: record.enrollment_id,
                subject_id: filters.value.subject_id,
                semester_id: filters.value.semester_id,
                score_type_id: typeId,
                score: val,
            });

            if (response.data.success) {
                message.success({ content: `រក្សាទុកពិន្ទុ ${record.name} រួចរាល់`, duration: 1 });
                // បើចង់ឱ្យ Rank update ភ្លាមៗ បងអាចហៅ reload() នៅទីនេះ តែវានឹងធ្វើឱ្យទំព័រញាក់បន្តិច
            }
        } catch (e) {
            message.error('ការរក្សាទុកពិន្ទុមានបញ្ហា សូមព្យាយាមម្តងទៀត');
        }
    };
</script>

<style scoped>

    /* លាក់ប៊ូតុងឡើងចុះរបស់ Input Number ដើម្បីឱ្យ UI ស្អាត */
    :deep(.ant-input-number-handler-wrap) {
        display: none;
    }

    .w-full {
        width: 100%;
    }
</style>