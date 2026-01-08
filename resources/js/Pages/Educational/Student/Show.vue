<script setup>
    import { ref, computed } from 'vue'
    import { Inertia } from '@inertiajs/inertia'
    import {
        message,
        Card,
        Descriptions,
        Tag,
        Divider
    } from 'ant-design-vue'

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import StudentHistory from './StudentHistory.vue'
    import StudentTuitionManager from './StudentTuitionManager.vue'
    import StudentForm from './StudentForm.vue'

    // --------------------
    // ✅ PROPS FROM CONTROLLER (Inertia)
    // --------------------
    const props = defineProps({
        student: Object,
        profile: Object,
        birth_address: Object,
        current_address: Object,
        parents: Array,
        scholarships: Array,
        timeline: Array,
    })

    // --------------------
    const activeKey = ref('1')

    // --------------------
    // 🖨 Print PDF
    // --------------------
    const printProfile = () => {
        if (props.student?.id) {
            window.open(`/students/${props.student.id}/profile-pdf`, '_blank')
        } else {
            message.warning('មិនទាន់មានទិន្នន័យសិស្ស')
        }
    }

    // --------------------
    // ✏️ Modal (Edit)
    // --------------------
    const modalVisible = ref(false)
    const formMode = ref('edit')
    const selectedStudent = ref(null)

    const modalTitle = computed(() =>
        formMode.value === 'create' ? 'Create Student' : 'Edit Student'
    )

    function openEditModal() {
        formMode.value = 'edit'
        selectedStudent.value = props.student
        modalVisible.value = true
    }

    function closeModal() {
        modalVisible.value = false
    }

    function onSaved() {
        modalVisible.value = false
        Inertia.reload({
            only: ['student', 'profile', 'parents', 'scholarships', 'timeline'],
        })
    }
</script>

<template>
    <AuthenticatedLayout header-title="ព័ត៌មានផ្ទាល់ខ្លួន">

        <!-- <pre>{{ student }}</pre> -->

   

        
        <!-- ✏️ Edit Draw
         er -->
        <a-drawer v-model:open="modalVisible" :title="modalTitle" width="800px" destroyOnClose :footer="false">
            <StudentForm :student="selectedStudent" :id="student.id" mode="edit" @saved="onSaved"
                @cancel="closeModal" />
        </a-drawer>

        <!-- ===================== -->
        <!-- 👤 STUDENT PROFILE -->
        <!-- ===================== -->
        <Card title="ព័ត៌មានផ្ទាល់ខ្លួន">
            <template #extra>
                <a-space>
                    <a-button type="primary" size="small" @click="openEditModal">
                        Edit
                    </a-button>
                    <a-button type="primary" size="small" @click="printProfile">
                        បោះពុម្ពប្រវត្តិរូប (PDF)
                    </a-button>
                </a-space>
            </template>
        </Card>

        <br />

        <div v-if="student" class="max-w-5xl mx-auto space-y-6">

            <!-- 👤 Basic Info -->
            <Card>
                <a-row :gutter="[16, 16]" align="middle">
                    <a-col :xs="24" :md="6" align="center">
                        <a-image :width="120" :height="120" style="object-fit: cover" :src="profile?.avatar
                            ? `/storage/${profile.avatar}`
                            : '/images/default-avatar.png'" />
                    </a-col>

                    <a-col :xs="24" :md="18">
                        <Descriptions bordered :column="2">
                            <Descriptions.Item label="កូដ">
                                {{ student.code || '-' }}
                            </Descriptions.Item>

                            <Descriptions.Item label="ចុះឈ្មោះនៅឆ្នាំ">

                                {{ student?.academic_year?.name || '-'
                                }}


                            </Descriptions.Item>
                            <Descriptions.Item label="ជំនាន់">
                                {{ student?.academic_year?.generations || '-' }}
                            </Descriptions.Item>

                            <Descriptions.Item label="ភេទ">
                                {{
                                    profile?.gender === 'male'
                                        ? 'ប្រុស'
                                        : profile?.gender === 'female'
                                            ? 'ស្រី'
                                : 'ផ្សេងទៀត'
                                }}
                            </Descriptions.Item>
                            <Descriptions.Item label="នាមខ្លួន">
                                {{ profile?.first_name || '-' }}
                            </Descriptions.Item>
                            <Descriptions.Item label="នាមត្រកូល">
                                {{ profile?.last_name || '-' }}
                            </Descriptions.Item>
                            <Descriptions.Item label="ថ្ងៃកំណើត">
                                {{ profile?.dob || '-' }}
                            </Descriptions.Item>
                            <Descriptions.Item label="អាសយដ្ឋានកំណើត">
                                {{ birth_address?.address_line1 || '-' }}
                            </Descriptions.Item>
                            <Descriptions.Item label="អាសយដ្ឋានបច្ចុប្បន្ន">
                                {{ current_address?.address_line1 || '-' }}
                            </Descriptions.Item>
                        </Descriptions>
                    </a-col>
                </a-row>
            </Card>

            <!-- ===================== -->
            <!-- 📑 TABS -->
            <!-- ===================== -->
            <a-tabs v-model:activeKey="activeKey">

                <a-tab-pane key="1" tab="ប្រវត្តិសិក្សា">
                    <StudentHistory :id="student.id" />
                </a-tab-pane>

                <a-tab-pane key="2" tab="ចុះឈ្មោះ & បង់ប្រាក់">
                    <StudentTuitionManager :id="student.id" />
                </a-tab-pane>

                <a-tab-pane key="3" tab="ឪពុកម្តាយ">
                    <Card v-if="parents?.length" title="ព័ត៌មានឪពុកម្តាយ">
                        <a-row :gutter="[16, 16]">
                            <a-col v-for="(p, i) in parents" :key="i" :xs="24" :md="12">
                                <a-card size="small">
                                    <p><b>ឈ្មោះ:</b> {{ p.user_information?.full_name || '-' }}</p>
                                    <p><b>ទូរស័ព្ទ:</b> {{ p.user_information?.phone || '-' }}</p>
                                </a-card>
                            </a-col>
                        </a-row>
                    </Card>
                </a-tab-pane>

                <a-tab-pane key="4" tab="អាហារូបករណ៍">
                    <Card v-if="scholarships?.length">
                        <Descriptions v-for="(sch, i) in scholarships" :key="i" :column="4">
                            <Descriptions.Item label="ប្រភេទ">
                                {{ sch.type }}
                            </Descriptions.Item>
                            <Descriptions.Item label="ឆ្នាំសិក្សា">
                                {{ sch.academic_year }}
                            </Descriptions.Item>
                            <Descriptions.Item label="រយៈពេល">
                                {{ sch.duration_years }} ឆ្នាំ
                            </Descriptions.Item>
                            <Descriptions.Item label="ស្ថានភាព">
                                <Tag :color="sch.is_active ? 'green' : 'red'">
                                    {{ sch.is_active ? 'មានសុពលភាព' : 'ផុតកំណត់' }}
                                </Tag>
                            </Descriptions.Item>
                        </Descriptions>
                    </Card>
                </a-tab-pane>

            </a-tabs>

            <Divider />

            <div class="text-center text-gray-500 text-sm">
                កែប្រែចុងក្រោយ៖ {{ student.created_at }}
            </div>

        </div>
    </AuthenticatedLayout>
</template>
