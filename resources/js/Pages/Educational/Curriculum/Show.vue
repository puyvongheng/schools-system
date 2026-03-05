<template>
    <AuthenticatedLayout :header-title="`Curriculum: ${curriculum.name}`">
        <a-breadcrumb class="mb-4">
            <a-breadcrumb-item><Link href="/educational/curriculums">Curriculums</Link></a-breadcrumb-item>
            <a-breadcrumb-item>Detials</a-breadcrumb-item>
            <a-breadcrumb-item>{{ curriculum.name }}</a-breadcrumb-item>
        </a-breadcrumb>

        <a-row :gutter="[24, 24]">
            <!-- ─── Curriculum Overview ────────────────────────────── -->
            <a-col :xs="24" :lg="8">
                <a-card class="detail-card" :bordered="false">
                    <div class="card-header">
                        <div class="icon-box">
                            <BookOutlined />
                        </div>
                        <div class="header-text">
                            <TypographyTitle :level="4" style="margin: 0;">{{ curriculum.name }}</TypographyTitle>
                            <a-tag :color="curriculum.is_active ? 'green' : 'red'">
                                {{ curriculum.is_active ? 'Active' : 'Inactive' }}
                            </a-tag>
                        </div>
                    </div>

                    <a-divider style="margin: 16px 0;" />

                    <div class="info-grid">
                        <div class="info-item">
                            <span class="label">Major</span>
                            <span class="value">{{ curriculum.major_degree_level?.major?.name || 'N/A' }}</span>
                        </div>
                        <div class="info-item">
                            <span class="label">Degree Level</span>
                            <span class="value">{{ curriculum.major_degree_level?.degree_level?.name || 'N/A' }}</span>
                        </div>
                        <div class="info-item">
                            <span class="label">Academic Year</span>
                            <span class="value">{{ curriculum.academic_year?.name || 'N/A' }}</span>
                        </div>
                        <div class="info-item">
                            <span class="label">Semester</span>
                            <span class="value">{{ curriculum.semester?.name || 'N/A' }}</span>
                        </div>
                        <div class="info-item">
                            <span class="label">Year Level</span>
                            <span class="value">Year {{ curriculum.year_level }}</span>
                        </div>
                        <div class="info-item">
                            <span class="label">Study Shift</span>
                            <span class="value">{{ curriculum.study_shift?.name || 'N/A' }}</span>
                        </div>
                        <div class="info-item">
                            <span class="label">Group</span>
                            <span class="value">{{ curriculum.group || 'N/A' }}</span>
                        </div>
                        <div class="info-item">
                            <span class="label">Price</span>
                            <span class="value highlight">${{ curriculum.price || 0 }}</span>
                        </div>
                        <div class="info-item">
                            <span class="label">Capacity</span>
                            <span class="value">{{ students.length }} / {{ curriculum.max_students || '∞' }} Students</span>
                        </div>
                    </div>

                    <template #actions>
                        <a-button type="link" @click="$emit('edit', curriculum)">
                            <template #icon><EditOutlined /></template> Edit
                        </a-button>
                        <a-button type="link" danger @click="$emit('delete', curriculum)">
                            <template #icon><DeleteOutlined /></template> Delete
                        </a-button>
                    </template>
                </a-card>
            </a-col>

            <!-- ─── Subjects & Students Tabs ──────────────────────── -->
            <a-col :xs="24" :lg="16">
                <a-card class="content-card" :bordered="false">
                    <a-tabs v-model:activeKey="activeTab">
                        <!-- Subjects Tab -->
                        <a-tab-pane key="subjects" tab="Subjects">
                            <template #tab>
                                <span><ReadOutlined /> Subjects ({{ curriculum.subjects?.length || 0 }})</span>
                            </template>
                            <a-table 
                                :data-source="curriculum.subjects" 
                                :columns="subjectColumns" 
                                :pagination="false"
                                size="middle"
                            >
                                <template #bodyCell="{ column, record }">
                                    <template v-if="column.key === 'type'">
                                        <a-tag :color="record.pivot?.is_required ? 'blue' : 'orange'">
                                            {{ record.pivot?.is_required ? 'Required' : 'Optional' }}
                                        </a-tag>
                                    </template>
                                </template>
                            </a-table>
                        </a-tab-pane>

                        <!-- Students Tab -->
                        <a-tab-pane key="students" tab="Enrolled Students">
                            <template #tab>
                                <span><TeamOutlined /> Students ({{ students.length }})</span>
                            </template>
                            <a-table 
                                :data-source="students" 
                                :columns="studentColumns" 
                                :pagination="{ pageSize: 10 }"
                                size="middle"
                            >
                                <template #bodyCell="{ column, record }">
                                    <template v-if="column.key === 'name'">
                                        <a-space>
                                            <a-avatar :src="record.user_information?.avatar" :size="32">
                                                {{ record.user_information?.first_name?.charAt(0) }}
                                            </a-avatar>
                                            <div>
                                                <div style="font-weight: 600;">{{ record.user_information?.full_name || (record.user_information?.first_name + ' ' + record.user_information?.last_name) }}</div>
                                                <div style="font-size: 11px; color: #8c8c8c;">{{ record.code }}</div>
                                            </div>
                                        </a-space>
                                    </template>
                                    <template v-if="column.key === 'action'">
                                        <Link :href="`/students/${record.id}`">
                                            <a-button type="text" size="small">View</a-button>
                                        </Link>
                                    </template>
                                </template>
                            </a-table>
                        </a-tab-pane>
                    </a-tabs>
                </a-card>
            </a-col>
        </a-row>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { 
    BookOutlined, EditOutlined, DeleteOutlined, 
    ReadOutlined, TeamOutlined 
} from '@ant-design/icons-vue'
import { TypographyTitle } from 'ant-design-vue'

const props = defineProps({
    curriculum: Object,
    students: Array,
})

const activeTab = ref('subjects')

const subjectColumns = [
    { title: 'Code', dataIndex: 'code', key: 'code', width: 100 },
    { title: 'Name', dataIndex: 'name', key: 'name' },
    { title: 'Credits', dataIndex: 'credit', key: 'credit', width: 80 },
    { title: 'Type', key: 'type', width: 100 },
]

const studentColumns = [
    { title: 'Student', key: 'name' },
    { title: 'Phone', dataIndex: ['user_information', 'phone'], key: 'phone' },
    { title: 'Action', key: 'action', width: 80, align: 'center' },
]
</script>

<style scoped>
.detail-card {
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    background: rgba(255, 255, 255, 0.8);
    backdrop-filter: blur(10px);
}

.card-header {
    display: flex;
    align-items: center;
    gap: 16px;
    padding-bottom: 8px;
}

.icon-box {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, #1890ff, #096dd9);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
    box-shadow: 0 4px 12px rgba(24, 144, 255, 0.3);
}

.info-grid {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.label {
    color: #8c8c8c;
    font-size: 13px;
}

.value {
    font-weight: 500;
    color: #262626;
}

.value.highlight {
    color: #d48806;
    font-weight: 700;
    font-size: 16px;
}

.content-card {
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.05);
}

:deep(.ant-tabs-nav) {
    margin-bottom: 24px;
}

:deep(.ant-table-thead > tr > th) {
    background: #fafafa;
}
</style>
