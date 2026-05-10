<template>
    <AuthenticatedLayout :header-title="t('student_ranking')">

               <PageHeader :title="t('student_ranking')">
            <template #extra>
                <a-space>
          
                </a-space>
            </template>
        </PageHeader>



                <!-- 1. HEADER -->
       <a-form layout="vertical">
    <a-row :gutter="[16, 0]">
        <a-col :xs="24" :sm="12" :md="6" :lg="4">
            <a-form-item :label="t('search')">
                <a-input v-model:value="filters.search" :placeholder="t('ph_search_student')" allowClear @pressEnter="handleSearch">
                    <template #prefix><search-outlined /></template>
                </a-input>
            </a-form-item>
        </a-col>

        <a-col :xs="12" :sm="12" :md="6" :lg="4">
            <a-form-item :label="t('academic_year')">
                <a-select v-model:value="filters.academic_year_id" :placeholder="t('select_year')" allowClear @change="handleSearch">
                    <a-select-option v-for="y in dropdowns.academic_years" :key="y.id" :value="y.id">
                        {{ y.name }}
                    </a-select-option>
                </a-select>
            </a-form-item>
        </a-col>

        <a-col :xs="12" :sm="12" :md="6" :lg="4">
            <a-form-item :label="t('semester')">
                <a-select v-model:value="filters.semester_id" :placeholder="t('all_semesters')" allowClear @change="handleSearch">
                    <a-select-option v-for="s in dropdowns.semesters" :key="s.id" :value="s.id">
                        {{ s.name }}
                    </a-select-option>
                </a-select>
            </a-form-item>
        </a-col>

        <a-col :xs="12" :sm="12" :md="6" :lg="4">
            <a-form-item :label="t('degree_level')">
                <a-select v-model:value="filters.major_degree_level_id" :placeholder="t('select_degree_level')" allowClear @change="handleSearch">
                    <a-select-option v-for="d in dropdowns.major_degree_levels" :key="d.id" :value="d.id">
                        {{ d.name }}
                    </a-select-option>
                </a-select>
            </a-form-item>
        </a-col>

        <a-col :xs="12" :sm="12" :md="4" :lg="3">
            <a-form-item :label="t('gender')">
                <a-select v-model:value="filters.gender" :placeholder="t('all')" allowClear @change="handleSearch">
                    <a-select-option value="Male">{{ t('male') }}</a-select-option>
                    <a-select-option value="Female">{{ t('female') }}</a-select-option>
                </a-select>
            </a-form-item>
        </a-col>

        <a-col :xs="24" :lg="5" style="display: flex; align-items: flex-end;">
            <a-form-item label=" ">
                <a-space wrap>
                    <a-button type="primary" @click="handleSearch">
                        <template #icon><filter-outlined /></template> {{ t('filter') }}
                    </a-button>

                    <a-button @click="resetFilters">
                        {{ t('reset') }}
                    </a-button>

                    <a-button type="primary" class="pdf-download-btn" @click="downloadPdf">
                        <template #icon><file-pdf-outlined /></template>
                        {{ t('pdf') }}
                    </a-button>
                </a-space>
            </a-form-item>
        </a-col>
    </a-row>
</a-form>
                    





                <!-- 3. TABLE -->
                    <a-table :dataSource="students" :columns="columns"
                    size="small" rowKey="id"
                        :expandedRowRender="expandedRowRender"

                        :pagination="{ pageSize: 20, showSizeChanger: true }" :scroll="{ x: 'max-content' }">
                        <!-- RANK -->

                        <!-- EXPANDED ROW -->
                        <template #expandedRowRender="{ record }">
                            <div class="expand-wrapper">

                                <table class="mini-table">
                                    <thead>
                                        <tr>
                                            <th>{{ t('subject') }}</th>
                                            <th>{{ t('type') }}</th>
                                            <th>{{ t('score') }}</th>
                                            <th>{{ t('max') }}</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <tr v-for="item in record.score_breakdown" :key="item.subject">
                                            <td>{{ item.subject }}</td>
                                            <td>{{ item.type }}</td>
                                            <td>{{ item.score }}</td>
                                            <td>{{ item.max ? '/ ' + item.max : '-' }}</td>
                                        </tr>
                                    </tbody>
                                </table>

                            </div>
                        </template>


                        <template #bodyCell="{ column, record }">
                            <template v-if="column.key === 'rank'">
                                <div class="rank-badge" :class="getRankClass(record.rank)">
                                    <template v-if="record.rank === 1">🥇</template>
                                    <template v-else-if="record.rank === 2">🥈</template>
                                    <template v-else-if="record.rank === 3">🥉</template>
                                    <template v-else>#{{ record.rank }}</template>
                                </div>
                            </template>

                            <!-- STUDENT INFO -->
                            <template v-else-if="column.key === 'name'">
                                <div class="student-info">
                                    <AvatarTable 
                                        :avatar="record.avatar" 
                                        :first-name="record.name"
                                        fallback-char="S"
                                    />
                                    <div class="info-text">
                                        <div class="name">{{ record.name }}</div>
                                        <div class="code">{{ record.code }}</div>


                                 </div>
                                </div>
                            </template>

                            <!-- GENDER -->
                            <template v-else-if="column.key === 'gender'">
                                <span :class="record.gender === 'Female' ? 'text-pink-500' : 'text-blue-500'">
                                    <man-outlined v-if="record.gender === 'Male'" />
                                    <woman-outlined v-else />
                                    {{ record.gender === 'Male' ?  t('male') : t('female') }}
                                </span>
                            </template>

                            <!-- GPA -->
                            <template v-else-if="column.key === 'gpa'">
                                <a-tag :color="getGpaColor(record.gpa)" class="gpa-tag">
                                    {{ record.gpa }}
                                </a-tag>
                            </template>

                            <!-- ACTION -->
                            <template v-else-if="column.key === 'action'">
                                <a-tooltip :title="t('view_detailed_transcript')">
                                    <a-button type="primary" ghost shape="circle" @click="viewTranscript(record.id)">
                                        <template #icon><file-search-outlined /></template>
                                    </a-button>
                                </a-tooltip>
                            </template>
                        </template>
                    </a-table>
  
    </AuthenticatedLayout>
</template>

<script setup>
    import { FilePdfOutlined } from '@ant-design/icons-vue';
        import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'


    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import { ref , h, computed} from 'vue';
    import { useI18n } from 'vue-i18n'
    const { t } = useI18n()
    import { router } from '@inertiajs/vue3';
    import {
        SearchOutlined,
        FilterOutlined,
        FileSearchOutlined,
        ManOutlined,
        WomanOutlined,
        DashboardOutlined
    } from '@ant-design/icons-vue';
    import { Link } from '@inertiajs/vue3';

    const props = defineProps({
        students: Array,
        dropdowns: Object, // Contains: majors, academic_years, semesters, terms, major_degree_levels
        filters: Object
    });

    const filters = ref({ ...props.filters });


    const downloadPdf = () => {
        // Build URL with all filters
        const params = new URLSearchParams(filters.value).toString();

        // Redirect to PDF link
        window.open(`/educational/transcript/pdf?${params}`, "_blank");
    };

    const columns = computed(() => [

        { title: t('rank'), dataIndex: 'rank', key: 'rank', width: 80, align: 'center', fixed: 'left' },
        { title: t('student'), dataIndex: 'name', key: 'name', width: 250, fixed: 'left' },
        { title: t('gender'), dataIndex: 'gender', key: 'gender', width: 100 },
        { title: t('major'), dataIndex: 'major', key: 'major' },
        { title: t('year'), dataIndex: 'academic_year', key: 'academic_year', width: 120 },
        { title: t('credits'), dataIndex: 'total_credits', key: 'total_credits', align: 'center', width: 100 },
        { title: t('cum_gpa'), dataIndex: 'gpa', key: 'gpa', align: 'center', width: 120, sorter: (a, b) => a.gpa - b.gpa },
        { title: t('action'), key: 'action', align: 'center', width: 80, fixed: 'right' },
    ]);

 
    // --- Actions ---

    const handleSearch = () => {
        router.get(route('educational.transcript.index'), filters.value, {
            preserveState: true,
            replace: true
        });
    };

    const resetFilters = () => {
        filters.value = {
            search: '',
            gender: null,
            academic_year_id: null,
            major_id: null,
            major_degree_level_id: null,
            semester_id: null,
            term_id: null
        };
        handleSearch();
    };
    const viewTranscript = (id) => {
        router.get(route('educational.transcript.show', id));
    };

    const filterOption = (input, option) => {
        return option.children[0].children.toLowerCase().indexOf(input.toLowerCase()) >= 0;
    };

    // --- Styles ---

    const getRankClass = (rank) => {
        if (rank === 1) return 'rank-1';
        if (rank === 2) return 'rank-2';
        if (rank === 3) return 'rank-3';
        return 'rank-default';
    };

    const getGpaColor = (gpa) => {
        if (gpa >= 3.5) return '#52c41a'; // Green
        if (gpa >= 3.0) return '#1890ff'; // Blue
        if (gpa >= 2.0) return '#faad14'; // Orange
        return '#f5222d'; // Red
    };


</script>

<style scoped>

 

    /* Rank Styling */
    .rank-badge {
        font-size: 16px;
        font-weight: bold;
    }

    .rank-1 {
        font-size: 28px;
    }

    .rank-2 {
        font-size: 24px;
    }

    .rank-3 {
        font-size: 22px;
    }

    .rank-default {
        background: #fbdbff;
        border-radius: 50%;
        width: 30px;
        height: 30px;
        line-height: 30px;
        margin: 0 auto;
        color: #8c8c8c;
        font-size: 13px;
    }

    /* Student Info */
    .student-info {
        display: flex;
        align-items: center;
        gap: 12px;
    }

 

</style>





