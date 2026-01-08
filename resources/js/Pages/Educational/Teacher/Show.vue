<template>
    <AuthenticatedLayout :header-title="'Teacher Profile: ' + teacher.user_information?.last_name">
        <div class="container-fluid py-4">
            <a-row :gutter="24">
                <a-col :xs="24" :md="8">
                    <a-card class="text-center shadow-sm">
                        <a-avatar :size="120"
                            :src="teacher.user_information?.avatar ? `/storage/${teacher.user_information.avatar}` : null"
                            class="mb-3">
                            {{ teacher.user_information?.first_name[0] }}
                        </a-avatar>
                        <h2 class="mb-1">{{ teacher.user_information?.last_name }} {{
                            teacher.user_information?.first_name }}</h2>
                        <a-tag color="blue" class="mb-3">{{ teacher.position.toUpperCase() }}</a-tag>

                        <div class="text-start mt-4">
                            <p><strong>Code:</strong> {{ teacher.code }}</p>
                            <p><strong>Phone:</strong> {{ teacher.user_information?.phone || 'N/A' }}</p>
                            <p><strong>Email:</strong> {{ teacher.user?.email || teacher.user_information?.email ||
                                'N/A' }}</p>
                        </div>
                        <a-button type="primary" ghost block @click="editTeacher">Edit Profile</a-button>
                    </a-card>
                </a-col>

                <a-col :xs="24" :md="16">
                    <a-card class="shadow-sm">
                        <a-tabs default-active-key="1">
                            <a-tab-pane key="1" tab="Teaching Subjects">
                                <template #tab>
                                    <span>
                                        <BookOutlined /> Subjects
                                    </span>
                                </template>
                                <div class="py-3">
                                    <div v-if="teacher.subjects?.length" class="d-flex flex-wrap gap-2">
                                        <a-tag v-for="sub in teacher.subjects" :key="sub.id" color="cyan"
                                            class="px-3 py-1">
                                            {{ sub.name }}
                                        </a-tag>
                                    </div>
                                    <a-empty v-else description="No subjects assigned" />
                                </div>
                            </a-tab-pane>

                            <a-tab-pane key="2" tab="Schedule">
                                <template #tab>
                                    <span>
                                        <CalendarOutlined /> Weekly Schedule
                                    </span>
                                </template>
                                <div class="py-3">
                                    <a-table :data-source="teacher.time_slots" :columns="scheduleColumns"
                                        pagination="false" size="small" />
                                </div>
                            </a-tab-pane>
                        </a-tabs>
                    </a-card>
                </a-col>
            </a-row>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import { BookOutlined, CalendarOutlined } from '@ant-design/icons-vue';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

    const props = defineProps({ teacher: Object });

    const scheduleColumns = [
        { title: 'Day', dataIndex: 'day_of_week', key: 'day' },
        { title: 'Start Time', dataIndex: 'start_time', key: 'start' },
        { title: 'End Time', dataIndex: 'end_time', key: 'end' },
        { title: 'Note', dataIndex: ['pivot', 'note'], key: 'note' },
    ];
</script>