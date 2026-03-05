<template>
    <AuthenticatedLayout :header-title="$t('ចំណាត់ថ្នាក់និស្សិត (Student Ranking)')">

                <!-- 1. HEADER -->
                <div class="header-section mb-4 flex justify-between items-center bg-white p-4 rounded-lg shadow-sm">
                    <div>
                        <a-typography-title :level="3" class="m-0 font-moul" style="color: #1890ff;">
                            ចំណាត់ថ្នាក់និស្សិត
                        </a-typography-title>
                        <p class="text-gray-500 m-0 mt-1">
                            ពិនិត្យមើលចំណាត់ថ្នាក់ និងព្រឹត្តិបត្រពិន្ទុរបស់សិស្ស
                        </p>
                    </div>
                    <div>
                        <Link :href="route('educational.scores.dashboard')">
                            <a-button type="primary">
                                <template #icon><DashboardOutlined /></template>
                                មឺនុយមេ (Score Dashboard)
                            </a-button>
                        </Link>
                    </div>
                </div>


                <!-- 2. FILTERS -->
                <a-card >
                    <a-form layout="vertical">
                        <!-- Row 1: Academic Context -->
                        <a-row :gutter="16">

                            <a-flex wrap="wrap" gap="small">
                            <!-- Search -->
                                <a-form-item label="Search">
                                    <a-input v-model:value="filters.search" placeholder="Name or ID..." allowClear
                                        @pressEnter="handleSearch">
                                        <template #prefix><search-outlined /></template>
                                    </a-input>
                                </a-form-item>

                            <!-- Academic Year -->
                                <a-form-item label="Academic Year">
                                    <a-select v-model:value="filters.academic_year_id" placeholder="Select Year"
                                        allowClear @change="handleSearch">
                                        <a-select-option v-for="y in dropdowns.academic_years" :key="y.id"
                                            :value="y.id">{{ y.name
                                            }}</a-select-option>
                                    </a-select>
                                </a-form-item>

                            <!-- Semester -->
                                <a-form-item label="Semester">
                                    <a-select v-model:value="filters.semester_id" placeholder="All Semesters" allowClear
                                        @change="handleSearch">
                                        <a-select-option v-for="s in dropdowns.semesters" :key="s.id" :value="s.id">{{
                                            s.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>

                        <a-form-item label="Major">
                            <a-select v-model:value="filters.major_id" placeholder="Select Major" show-search
                                :filter-option="filterOption" allowClear @change="handleSearch">
                                <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">{{
                                    m.name }}</a-select-option>
                            </a-select>
                        </a-form-item>

                            <!-- Term -->
                                <a-form-item label="Term (Exam)">
                                    <a-select v-model:value="filters.term_id" placeholder="All Terms" allowClear
                                        @change="handleSearch">
                                        <a-select-option v-for="t in dropdowns.terms" :key="t.id" :value="t.id">{{
                                            t.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>


                                <!-- Degree Level -->
                        <a-form-item label="Degree Level">
                            <a-select v-model:value="filters.major_degree_level_id" placeholder="Select Degree"
                                allowClear @change="handleSearch">
                                <a-select-option v-for="d in dropdowns.major_degree_levels" :key="d.id" :value="d.id">{{
                                    d.name
                                    }}</a-select-option>
                            </a-select>
                        </a-form-item>

                    <!-- Gender -->
                        <a-form-item label="Gender">
                            <a-select v-model:value="filters.gender" placeholder="All" allowClear
                                @change="handleSearch">
                                <a-select-option value="Male">Male</a-select-option>
                                <a-select-option value="Female">Female</a-select-option>
                            </a-select>
                        </a-form-item>

 

                     




                        </a-flex>


                            <a-form-item label=" ">

                                <a-flex wrap="wrap" gap="small">
                                                        <a-button type="primary"  @click="handleSearch">
                                                        <template #icon><filter-outlined /></template> Filter
                                                    </a-button>

                                                    <a-button  @click="resetFilters">
                                                        Reset
                                                    </a-button>

                                                    <a-button type="primary" style="  background: linear-gradient(145deg, #1f6c39, #2fae55) !important;
                                                                                                                                                        border-color: #1f6c39 !important;
                                                                                                                                                        color: white !important;
                                                                                                                                                        box-shadow: 0 4px 10px rgba(31, 108, 57, 0.4),
                                                                                                                                                                    inset 0 1px 1px rgba(255,255,255,0.2);
                                                                                                                                                        transform: translateY(0);
                                                                                                                                                        transition: all 0.2s ease;
                                                                                                                                                        font-weight: 600;
                                                                                                                                                    
                                                                                                                                                        " @click="downloadPdf">
                                                        <template #icon><file-pdf-outlined /></template>
                                                        Download PDF
                                                    </a-button>
                                    </a-flex>

                        </a-form-item>





                        </a-row>

                    
                    </a-form>


                    



                </a-card>


                <!-- 3. TABLE -->
                    <a-table :dataSource="students" :columns="columns" rowKey="id"
                        :expandedRowRender="expandedRowRender"

                        :pagination="{ pageSize: 20, showSizeChanger: true }" :scroll="{ x: 'max-content' }">
                        <!-- RANK -->

                        <!-- EXPANDED ROW -->
                        <template #expandedRowRender="{ record }">
                            <div class="expand-wrapper">

                                <table class="mini-table">
                                    <thead>
                                        <tr>
                                            <th>Subject</th>
                                            <th>Type</th>
                                            <th>Score</th>
                                            <th>Max</th>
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
                                    <a-avatar :src="record.avatar"
                                        :style="{ backgroundColor: record.gender === 'Female' ? '#ff85c0' : '#1890ff' }">
                                        {{ record.name.charAt(0) }}
                                    </a-avatar>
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
                                    {{ record.gender }}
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
                                <a-tooltip title="View Detailed Transcript">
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

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import { ref , h} from 'vue';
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

    const columns = [

        { title: 'Rank', dataIndex: 'rank', key: 'rank', width: 80, align: 'center', fixed: 'left' },
        { title: 'Student', dataIndex: 'name', key: 'name', width: 250, fixed: 'left' },
        { title: 'Gender', dataIndex: 'gender', key: 'gender', width: 100 },
        { title: 'Major', dataIndex: 'major', key: 'major' },
        { title: 'Year', dataIndex: 'academic_year', key: 'academic_year', width: 120 },
        { title: 'Credits', dataIndex: 'total_credits', key: 'total_credits', align: 'center', width: 100 },
        { title: 'Cum. GPA', dataIndex: 'gpa', key: 'gpa', align: 'center', width: 120, sorter: (a, b) => a.gpa - b.gpa },
        { title: 'Action', key: 'action', align: 'center', width: 80, fixed: 'right' },
    ];

 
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