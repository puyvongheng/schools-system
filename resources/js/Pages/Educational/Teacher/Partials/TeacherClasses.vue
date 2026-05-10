<template>
    <div class="teacher-classes">
        <div class="mb-4 flex flex-wrap gap-4 items-center justify-between">
            <h3 class="text-lg font-medium">{{ t('assigned_classes') }}</h3>
            
            <div class="flex gap-2">
                <a-select
                    v-model:value="filters.academic_year_id"
                    :placeholder="t('academic_year')"
                    style="width: 150px"
                    allow-clear
                    @change="fetchClasses(1)"
                >
                    <a-select-option v-for="ay in filterOptions.academic_years" :key="ay.id" :value="ay.id">
                        {{ ay.name }}
                    </a-select-option>
                </a-select>

                <a-select
                    v-model:value="filters.semester_id"
                    :placeholder="t('semester')"
                    style="width: 150px"
                    allow-clear
                    @change="fetchClasses(1)"
                >
                    <a-select-option v-for="se in filterOptions.semesters" :key="se.id" :value="se.id">
                        {{ se.name }}
                    </a-select-option>
                </a-select>
            </div>
        </div>

        <a-table
            :columns="columns"
            :data-source="classes"
            :loading="loading"
            :pagination="pagination"
            @change="handleTableChange"
            row-key="id"
            size="middle"
            bordered
        >
            <template #bodyCell="{ column, record }">
                <template v-if="column.key === 'curriculum'">
                    <span class="font-semibold">{{ record.curriculum?.name }}</span>
                </template>
                <template v-if="column.key === 'subject'">
                    <span>{{ record.subject?.name }} ({{ record.subject?.code }})</span>
                </template>
                <template v-if="column.key === 'academic_year'">
                    <span>{{ record.curriculum?.academic_year?.name }}</span>
                </template>
                <template v-if="column.key === 'semester'">
                    <span>{{ record.curriculum?.semester?.name }}</span>
                </template>
            </template>
        </a-table>
    </div>
</template>

<script setup>
import { ref, onMounted, reactive } from 'vue'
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
    total: 0,
    showSizeChanger: true,
    showTotal: (total) => t('total') + ': ' + total
})

const columns = [
    {
        title: t('curriculum'),
        key: 'curriculum',
        dataIndex: 'curriculum_id'
    },
    {
        title: t('subject'),
        key: 'subject',
        dataIndex: 'subject_id'
    },
    {
        title: t('academic_year'),
        key: 'academic_year'
    },
    {
        title: t('semester'),
        key: 'semester'
    }
]

const fetchClasses = async (page = pagination.current) => {
    loading.value = true
    try {
        const response = await axios.get(`/teachers-teaching-classes/${props.teacherId}`, {
            params: {
                page,
                per_page: pagination.pageSize,
                academic_year_id: filters.academic_year_id,
                semester_id: filters.semester_id
            }
        })
        classes.value = response.data.classes.data
        pagination.total = response.data.classes.total
        pagination.current = response.data.classes.current_page
        
        // Load filter options once
        if (filterOptions.academic_years.length === 0) {
            filterOptions.academic_years = response.data.filters.academic_years
            filterOptions.semesters = response.data.filters.semesters
        }
    } catch (error) {
        message.error(t('msg_op_failed'))
    } finally {
        loading.value = false
    }
}

const handleTableChange = (pag) => {
    pagination.current = pag.current
    pagination.pageSize = pag.pageSize
    fetchClasses()
}

onMounted(() => {
    fetchClasses()
})
</script>

<style scoped>
.teacher-classes {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.05);
}
</style>






