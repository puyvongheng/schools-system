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
       <Card title="ព័ត៌មានផ្ទាល់ខ្លួន" :bordered="false">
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

      <pre>
                            {{ profile
                            }}
                           </pre>
        <div v-if="student" class="max-w-5xl mx-auto space-y-6">

            <!-- 👤 Basic Info -->
           <Card :bordered="false">
                <a-row :gutter="[16, 16]" align="middle">

                    <a-col :xs="24" :md="6" align="center">
                        <a-image :width="120" :height="120" style="object-fit: cover" :src="profile?.avatar
                            ? `/storage/${profile.avatar}`
                            : '/images/default-avatar.png'" />
                    </a-col>


                    <a-col :xs="24" :md="18">
                       <a-tabs v-model:student_info_tap="student_info_tap">

                            <a-tab-pane key="1" tab="info">
                               <Descriptions bordered :column="2">
                                    <Descriptions.Item label="កូដ">
                                        {{ student.code || '-' }}
                                    </Descriptions.Item>
                                   <Descriptions.Item label="ចុះឈ្មោះនៅឆ្នាំ">
                                       {{ student?.academic_year?.name || '-' }}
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
                                   <Descriptions.Item label="profession">
                                        {{ profile.profession }}
                                    </Descriptions.Item>
                                   <Descriptions.Item label="អាសយដ្ឋានកំណើត">
                                        {{ birth_address?.address_line1 || '-' }}
                                    </Descriptions.Item>
                                    <Descriptions.Item label="អាសយដ្ឋានបច្ចុប្បន្ន">
                                        {{ current_address?.address_line1 || '-' }}
                                    </Descriptions.Item>
                                </Descriptions>
                           </a-tab-pane>




                            <a-tab-pane key="2" tab="ប្រវត្តិសិក្សា">


                                <Card title="ប្រវត្តិសិក្សា" :bordered="false">

                                    <Descriptions bordered :column="2">
                                        <Descriptions.Item label="វិទ្យាល័យ">
                                            {{ student?.education?.high_school_name || '-' }}
                                        </Descriptions.Item>

                                        <Descriptions.Item label="ឆ្នាំបញ្ចប់">
                                            {{ student?.education?.high_school_year || '-' }}
                                        </Descriptions.Item>

                                        <Descriptions.Item label="និទ្ទេស">
                                            {{ student?.education?.diploma_grade || '-' }}
                                        </Descriptions.Item>


                                        <Descriptions.Item label="សញ្ញាបត្រ">
                                            <a-image v-if="student?.document?.high_school_diploma_image"
                                                :src="`/storage/${student.document.high_school_diploma_image}`"
                                                width="200" height="200" />
                                            <span v-else class="text-gray-400">
                                                មិនទាន់ upload
                                            </span>

                                            <a-image v-if="student?.document?.identity_card_photo"
                                                :src="`/storage/${student.document.identity_card_photo}`" width="200"
                                                height="200" />
                                            <span v-else class="text-gray-400">
                                                មិនទាន់ upload
                                            </span>
                                        </Descriptions.Item>



                                    </Descriptions>
                                </Card>

                          </a-tab-pane>


                         <a-tab-pane key="3" tab="ឪពុកម្តាយ">
                               <Card v-if="parents?.length" title="ព័ត៌មានឪពុកម្តាយ" :bordered="false">
                                    <a-row :gutter="[16, 16]">
                                        <a-col v-for="(p, i) in parents" :key="i" :xs="24" :md="12">
                                            <a-card size="small">
                                                <p><b>ឈ្មោះ:</b> {{ p.user_information?.full_name || '-' }}</p>
                                                <p><b>ទូរស័ព្ទ:</b> {{ p.user_information?.phone || '-' }}</p>
                                               {{ p.type }}
                                           </a-card>
                                        </a-col>
                                    </a-row>
                                </Card>
                            </a-tab-pane>

                      </a-tabs>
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
            </a-tabs>
           <Divider />
            <div class="text-center text-gray-500 text-sm">
                កែប្រែចុងក្រោយ៖ {{ student.created_at }}
           </div>
        </div>
    </AuthenticatedLayout>
</template>
