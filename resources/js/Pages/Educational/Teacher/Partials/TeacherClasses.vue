<template>
    <div class="teacher-classes">

        <!-- HEADER -->
        <div class="mb-4 flex flex-wrap gap-4 items-center justify-between">
            <h3 class="text-lg font-medium">{{ t('assigned_classes') }}</h3>

            <!-- FILTERS -->
            <div class="flex gap-2">

                <!-- Academic Year -->
                <a-select v-model:value="filters.academic_year_id" :placeholder="t('academic_year')"
                    style="width: 180px" allow-clear @change="onYearChange">
                    <a-select-option v-for="ay in filterOptions.academic_years" :key="ay.id" :value="ay.id">
                        {{ ay.name }}
                    </a-select-option>
                </a-select>

                <!-- Semester -->
                <a-select v-model:value="filters.semester_id" :placeholder="t('semester')" style="width: 150px"
                    allow-clear :disabled="!filters.academic_year_id" @change="fetchClasses(1)">
                    <a-select-option v-for="se in filterOptions.semesters" :key="se.id" :value="se.id">
                        {{ se.name }}
                    </a-select-option>
                </a-select>

            </div>
        </div>

        <!-- LOADING -->
        <a-spin :spinning="loading">

            <!-- EMPTY STATE -->
            <div v-if="!loading && classes.length === 0" class="text-center text-gray-400 py-10">
                No classes found
            </div>

            <!-- CARD GRID -->
            <a-row :gutter="[16, 16]">
                <a-col v-for="item in classes" :key="item.id" :xs="24" :sm="12" :md="8" :lg="6">
                    <a-card hoverable class="shadow-sm rounded-xl">

                        <!-- SUBJECT -->
                        <div class="font-semibold text-base mb-2">
                            📘 {{ item.subject?.name }}
                            <span class="text-gray-400 text-sm">
                                ({{ item.subject?.code }})
                            </span>
                        </div>

                        <!-- CURRICULUM -->
                        <div class="text-sm text-gray-600 mb-1">
                            🏫 {{ item.curriculum?.name }}
                        </div>

                        <!-- YEAR + SEMESTER -->
                        <div class="text-sm text-gray-500">
                            📅 {{ item.curriculum?.academic_year?.name }}
                            • {{ item.curriculum?.semester?.name }}
                        </div>

                    </a-card>
                </a-col>
            </a-row>

        </a-spin>

    </div>
</template>

<script setup>
    import { ref, reactive, onMounted } from 'vue'
    import axios from 'axios'
    import { useI18n } from 'vue-i18n'
    import { message } from 'ant-design-vue'

    const { t } = useI18n()

    const props = defineProps({
        teacherId: {
            type: [Number, String],
            required: true
        }
    })

    const loading = ref(false)
    const classes = ref([])

    const filterOptions = reactive({
        academic_years: [],
        semesters: []
    })

    const filters = reactive({
        academic_year_id: undefined,
        semester_id: undefined
    })

    const pagination = reactive({
        current: 1,
        pageSize: 10,
        total: 0
    })

    /**
     * FETCH DATA
     */
    const fetchClasses = async (page = 1) => {
        loading.value = true

        try {
            const res = await axios.get(
                `/teachers-teaching-classes/${props.teacherId}`,
                {
                    params: {
                        page,
                        per_page: pagination.pageSize,
                        academic_year_id: filters.academic_year_id,
                        semester_id: filters.semester_id
                    }
                }
            )

            classes.value = res.data.classes.data
            pagination.total = res.data.classes.total
            pagination.current = res.data.classes.current_page

            // load filter options once
            if (filterOptions.academic_years.length === 0) {
                filterOptions.academic_years = res.data.filters.academic_years
                filterOptions.semesters = res.data.filters.semesters
            }

        } catch (err) {
            message.error(t('msg_op_failed'))
        } finally {
            loading.value = false
        }
    }

    /**
     * YEAR CHANGE → RESET SEMESTER
     */
    const onYearChange = () => {
        filters.semester_id = undefined
        fetchClasses(1)
    }

    onMounted(() => {
        fetchClasses()
    })
</script>