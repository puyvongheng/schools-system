<script setup>
import { ref } from 'vue';
import { useForm, Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    TableOutlined, 
    SyncOutlined, 
    SearchOutlined,
    UserOutlined,
    CheckCircleOutlined,
    CloseCircleOutlined
} from '@ant-design/icons-vue';
import { message, Modal } from 'ant-design-vue';

const props = defineProps({
    summaries: Object,
    academicYears: Array
});

const filterForm = useForm({
    academic_year_id: null
});

const handleSearch = () => {
    filterForm.get(route('educational.scores.settings.summaries.index'), {
        preserveState: true,
        preserveScroll: true
    });
};

const triggerRecalculate = () => {
    if (!filterForm.academic_year_id) {
        message.warning('Please select an Academic Year first');
        return;
    }

    Modal.confirm({
        title: 'Recalculate Academic Summaries?',
        icon: h(SyncOutlined, { style: { color: '#faad14' } }),
        content: 'This will update GPA and Total Scores for all students in the selected academic year. This process runs in the background.',
        okText: 'Recalculate Now',
        onOk() {
            router.post(route('educational.scores.settings.summaries.recalculate'), {
                academic_year_id: filterForm.academic_year_id
            }, {
                onSuccess: () => message.success('Recalculation started successfully')
            });
        }
    });
};

const columns = [
    { title: 'Student', key: 'student' },
    { title: 'Academic Year', dataIndex: ['academic_year', 'name'], key: 'year' },
    { title: 'Period', dataIndex: ['score_period', 'name'], key: 'period' },
    { title: 'Avg Score', dataIndex: 'average_score', key: 'avg' },
    { title: 'GPA', dataIndex: 'gpa', key: 'gpa' },
    { title: 'Grade', dataIndex: 'grade', key: 'grade' },
    { title: 'Status', key: 'status' }
];
</script>

<template>
    <Head title="Academic Summaries" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    <TableOutlined class="mr-2 text-yellow-500" />
                    Academic Summaries
                </h2>
                <div class="flex gap-4 items-center">
                    <a-select 
                        v-model:value="filterForm.academic_year_id" 
                        placeholder="Filter by Year" 
                        class="w-64 rounded-4"
                        @change="handleSearch"
                    >
                        <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                            {{ year.name }}
                        </a-select-option>
                    </a-select>
                    <a-button 
                        type="primary" 
                        @click="triggerRecalculate" 
                        class="flex items-center rounded-4 bg-yellow-500 border-yellow-500 hover:bg-yellow-600 shadow-sm"
                    >
                        <SyncOutlined class="mr-1" /> Recalculate
                    </a-button>
                </div>
            </div>
        </template>

   <a-table 
                    :columns="columns" 
                    :data-source="summaries.data" 
                    :row-key="record => record.id"
                    :pagination="false"
                    class="premium-table"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'student'">
                            <div class="flex items-center gap-2">
                                <a-avatar :src="record.student_enrollment.student.user_information.avatar" class="border-2 border-yellow-100">
                                    <template #icon><UserOutlined /></template>
                                </a-avatar>
                                <div>
                                    <div class="font-bold text-gray-800">
                                        {{ record.student_enrollment.student.user_information.latin_last_name }} {{ record.student_enrollment.student.user_information.latin_first_name }}
                                    </div>
                                    <div class="text-xs text-gray-400">#{{ record.student_enrollment.student.code }}</div>
                                </div>
                            </div>
                        </template>
                        <template v-else-if="column.key === 'gpa'">
                            <a-tag color="gold" class="font-bold px-3 rounded-4">{{ record.gpa }}</a-tag>
                        </template>
                        <template v-else-if="column.key === 'status'">
                            <a-tag :color="record.is_passing ? 'green' : 'red'" class="px-3 rounded-4">
                                <component :is="record.is_passing ? CheckCircleOutlined : CloseCircleOutlined" class="mr-1" />
                                {{ record.is_passing ? 'PASSED' : 'FAILED' }}
                            </a-tag>
                        </template>
                    </template>
                </a-table>

                <!-- Pagination -->
                <div class="mt-6 flex justify-end">
                    <a-pagination 
                        v-model:current="summaries.current_page"
                        :total="summaries.total"
                        :page-size="summaries.per_page"
                        @change="(page) => router.get(route('educational.scores.settings.summaries.index', { page, academic_year_id: filterForm.academic_year_id }))"
                        show-less-items
                    />
                </div>
    
    </AuthenticatedLayout>
</template>

