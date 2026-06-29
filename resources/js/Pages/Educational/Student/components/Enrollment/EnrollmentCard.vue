<template>
   <a-card v-if="enrollment" hoverable :bordered="false">
        <template #title>
            <a-row type="flex" justify="space-between" align="middle" >
                <a-col>





                                <div class="mb-3 d-flex justify-content-between align-items-center">
                                <div>
                                <span :style="{ fontFamily: 'Moul, sans-serif', color: token.colorPrimary }">ឆ្នាំសិក្សា: </span>
                                <span class="fw-bold" :style="{ color: token.colorText }">
                                {{ enrollment.curriculum.academicYear?.name || '............' }}
                                </span>
                                
<span :style="{ fontFamily: 'Moul, sans-serif', color: token.colorPrimary }">ឆមាស: </span>
<span class="fw-bold" :style="{ color: token.colorText }">
    {{ enrollment.curriculum.semester?.name || '............' }}
</span>

                                <a-divider type="vertical" />

                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ជំនាញ: </span>
                                <span class="fw-bold">
                                {{ enrollment.curriculum.majorDegreeLevel?.major?.name || '............' }}
                                </span>
                                 <a-divider type="vertical" />
                                 <span style="font-family: 'Moul', sans-serif; color: #1890ff;">កម្រិត: </span>
                                <span class="fw-bold">
                                {{ enrollment.curriculum.majorDegreeLevel?.degreeLevel?.name || '............' }}
                                </span>
                                 <a-divider type="vertical" />
                                 <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ឆ្នាំទី: </span>
                                <span class="fw-bold">
                                {{ enrollment.curriculum.year_level || '............' }}
                                </span>
                                 <a-divider type="vertical" />
                                 <span style="font-family: 'Moul', sans-serif; color: #1890ff;">វេនសិក្សា: </span>
                                <span class="fw-bold">
                                {{ enrollment.curriculum.studyShift?.name || '............' }}
                                </span>
                                 <a-divider type="vertical" />
                                 <span :style="{ fontFamily: 'Moul, sans-serif', color: token.colorPrimary }">ជំានាន់: </span>
                                <span class="fw-bold" :style="{ color: token.colorText }">
                                {{ enrollment.curriculum.generation?.name || '............' }}
                                </span>





                           
                         


                            </div>
                            


                        </div>



                    


                    
                </a-col>
            </a-row>
        </template>

        <template #extra>
            <a-space>

                <a-tag :color="enrollment.status === 'active' ? 'processing' : 'error'"
                    style="font-weight: 600; border: none;">
                    <template #icon>
                        <CheckCircleOutlined v-if="enrollment.status === 'active'" />
                    </template>
                    {{ enrollment.id }}
                    {{ enrollment.status ? enrollment.status.toUpperCase() : 'UNKNOWN' }}
                </a-tag>

                <CanPermission :can="['edit_studentpayments']">

  
                <a-select 
                :value="enrollment.status" @change="val => updateEnrollmentStatus(enrollment.id, val)" size="small" style="width: 100px;">
                    <a-select-option value="pending">⏳ កំពុងរង់ចាំ</a-select-option>
                    <a-select-option value="registered">📋 បានចុះឈ្មោះ</a-select-option>
                    <a-select-option value="active">🟢 សកម្ម</a-select-option>
                    <a-select-option value="graduated">🎓 បញ្ចប់ការសិក្សា</a-select-option>
                    <a-select-option value="transferred">🔄 ផ្ទេរការសិក្សា</a-select-option>
                    <a-select-option value="suspended">🟡 ព្យួរការសិក្សា</a-select-option>
                    <a-select-option value="dropped">🔴 ឈប់រៀន</a-select-option>
                    <a-select-option value="completed">✅ បានបញ្ចប់</a-select-option>
                </a-select>
                </CanPermission>
               <CanPermission :can="['edit_studentpayments']">

  
              
                <a-button type="primary" danger size="small"@click="$emit('delete', enrollment.id)"
                       v-if="['pending', 'registered'].includes(enrollment.status)">
                    <template #icon>
                        <DeleteOutlined />
                    </template>
                </a-button>
                
            </CanPermission>
        </a-space>
    </template>

    <a-space>
        <a-button type="primary" style="border-radius: 0px;"
               v-for="semester in enrollment?.curriculum?.academicYear?.semesters" :key="semester.id"

                    :href="`/timetables/pdf?academic_years_id=${enrollment.academic_year_id}&generation_id=${enrollment.generation_id}&major_id=${enrollment.major_id}&semester_id=${semester.id}&shift_id=${enrollment.shift_id}&year_level=${enrollment.year_level}`"
                    target="_blank">
                🕑    Timetable ឆមាស{{ semester.name }}
                </a-button>

                </a-space>

      


<a-space direction="vertical" size="middle" style="width: 100%;">


            <div>
                <RegisterTable :enrollments="[enrollment]" @pay="$emit('pay', $event)"
                    @refresh="$emit('refresh')" />
            </div>

            <div class="mt-4 p-3 rounded border border-dashed" :style="{ backgroundColor: token.colorBgLayout, borderColor: token.colorBorderSecondary }">
                <div class="flex justify-between items-center mb-2">
                    <span class="text-sm font-semibold text-primary">Remarks:</span>
                    <a-button v-if="hasChanges" type="link" size="small" @click="saveRemarks" :loading="savingRemarks">
                        Save Changes
                    </a-button>
                </div>
                <a-textarea 
                    v-model:value="editableRemarks" 
                    placeholder="Add enrollment remarks..." 
                    :rows="2"
                    @change="hasChanges = true"
                />
            </div>

        </a-space>
    </a-card>
</template>

<script setup>
    import { ref } from 'vue';
    import CanPermission from '@/Pages/Permissions/CanPermission.vue'

    import {

        MoreOutlined,
        DeleteOutlined,
        CheckCircleOutlined,
    } from '@ant-design/icons-vue'
    import RegisterTable from '../Registration/RegisterTable.vue'
    import { theme } from 'ant-design-vue';

    const { useToken } = theme;
    const { token } = useToken();

    const props = defineProps(['enrollment'])
    const emit = defineEmits(['delete', 'pay', 'refresh'])
    import { usePage, router } from '@inertiajs/vue3'

    import axios from 'axios';
    import { message } from 'ant-design-vue';

        const updateEnrollmentStatus = async (id, status) => {
        try {
            await router.put(`/student-enrollments/${id}/status`, {
                status
            }, {
                preserveScroll: true
            })
            message.success('✅ Status updated successfully!')
            // emit refresh if you want to reload parent data
            emit('refresh')
        } catch (error) {
            console.error(error)
            message.error('❌ Failed to update status.')
        }
    }

    const editableRemarks = ref(props.enrollment.remarks || '')
    const hasChanges = ref(false)
    const savingRemarks = ref(false)

    const saveRemarks = async () => {
        savingRemarks.value = true
        try {
            await router.put(`/student-enrollments/${props.enrollment.id}/remarks`, {
                remarks: editableRemarks.value
            }, {
                onSuccess: () => {
                    message.success('Remarks updated')
                    hasChanges.value = false
                },
                preserveScroll: true
            })
        } catch (err) {
            message.error('Failed to update remarks')
        } finally {
            savingRemarks.value = false
        }
    }

</script>







