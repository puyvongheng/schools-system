<template>

    <AuthenticatedLayout>
    <div class="p-6 bg-gray-50 min-h-screen">

        <!-- ================= HEADER ================= -->
        <a-card class="mb-4" bordered>
            <template #title>
                📝 {{ t('grading_sheet') }}
            </template>

            <a-descriptions bordered size="small" :column="2">
                <a-descriptions-item :label="t('academic_year')">
                    {{ summary.academic_year_name }}
                </a-descriptions-item>
                <a-descriptions-item :label="t('major')">
                    {{ summary.major_name }}
                </a-descriptions-item>
                <a-descriptions-item :label="t('subject')">
                    {{ summary.subject_name }}
                </a-descriptions-item>
                <a-descriptions-item :label="t('exam')">
                    {{ summary.exam_name }}
                </a-descriptions-item>
                <a-descriptions-item :label="t('total_students')">
                    {{ summary.total_students }}
                </a-descriptions-item>
            </a-descriptions>
        </a-card>

        <!-- ================= TABLE ================= -->
        <a-card>
            <a-alert v-if="!students.length" type="warning" show-icon :message="t('msg_no_students_found')" />

            <a-table v-else :dataSource="students" :columns="columns" rowKey="student_id" bordered size="middle"
                :pagination="false" :scroll="{ x: 'max-content', y: 600 }">

                <!-- ===== NAME CELL ===== -->
                <template #bodyCell="{ column, record }">
                    <template v-if="column.dataIndex === 'name'">
                        <a-space>
                            <a-avatar :src="record.avatar ? `/storage/${record.avatar}` : '/images/default-avatar.png'"
                                size="small" />
                            <div>
                                <div class="font-semibold">{{ record.name }}</div>
                                <div class="text-xs text-gray-400">{{ record.code }}</div>
                            </div>
                        </a-space>
                    </template>

                    <!-- ===== SCORE INPUT ===== -->
                    <template v-else-if="column.isScore">
                        <a-input-number v-model:value="record[`type_${column.typeId}`].value" :min="0"
                            :max="column.maxScore" class="w-full text-center" @blur="saveScore(record, column.typeId)"
                            @pressEnter="saveScore(record, column.typeId)" />
                    </template>

                    <!-- ===== TOTAL ===== -->
                    <template v-else-if="column.dataIndex === 'total'">
                        <a-progress type="circle" :percent="totalPercent(record)" :format="() => record.total"
                            :size="40" />
                        <div class="text-xs text-gray-400 mt-1">
                            {{ t('rank') }} #{{ record.rank }}
                        </div>
                    </template>
                </template>

            </a-table>
        </a-card>

    </div>

    <pre>
        {{ props }}
    </pre>
    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    import { computed, reactive } from 'vue'
    import { useI18n } from 'vue-i18n'
    const { t } = useI18n()
    import { message } from 'ant-design-vue'
    import { router } from '@inertiajs/vue3'

    /* ================= PROPS ================= */
    const props = defineProps({
        students: Array,
        scoreTypes: Array,
        summary: Object,
        filters: Object,
    })

    /* ================= STATE ================= */
    const saving = reactive({})

    /* ================= COLUMNS ================= */
    const columns = computed(() => {
        const cols = [
            { title: '#', dataIndex: 'code', width: 90, fixed: 'left' },
            { title: t('student'), dataIndex: 'name', width: 220, fixed: 'left' },
        ]

        props.scoreTypes.forEach(t => {
            cols.push({
                title: `${t.name} (${t.max_score})`,
                dataIndex: `type_${t.id}`,
                key: t.id,
                isScore: true,
                typeId: t.id,
                maxScore: t.max_score,
                align: 'center',
                width: 110,
            })
        })

        cols.push({
            title: t('total'),
            dataIndex: 'total',
            width: 120,
            fixed: 'right',
            align: 'center',
        })

        return cols
    })

    /* ================= CALCULATIONS ================= */
    const maxTotal = computed(() =>
        props.scoreTypes.reduce((sum, t) => sum + Number(t.max_score), 0)
    )

    const totalPercent = record => {
        if (!maxTotal.value) return 0
        return Math.round((record.total / maxTotal.value) * 100)
    }

    import axios from 'axios'

    /* ================= SAVE SCORE ================= */
    const saveScore = async (record, typeId) => {
        try {
            const res = await axios.post(
                route('educational.scores.upsert'),
                {
                    student_id: record.student_id,
                    score_type_id: typeId,
                    exam_id: props.filters.exam_id,
                    subject_id: props.filters.subject_id,
                    score: record[`type_${typeId}`].value,
                }
            )

            if (res.data.success) {
                message.success(t('msg_save_success'))
            }
        } catch (e) {
            message.error(t('msg_error_saving'))
        }
    }
</script>

