<template>
   <a-card hoverable :bordered="false">
        <template #title>
            <a-row type="flex" justify="space-between" align="middle" >
                <a-col>





                                <div class="mb-3 d-flex justify-content-between align-items-center">
                                <div>
                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ឆ្នាំសិក្សា: </span>
                                <span class="fw-bold">
                                {{ enrollment.curriculum.academic_year?.name || '............' }}
                                </span>
                                
<span style="font-family: 'Moul', sans-serif; color: #1890ff;">ឆមាស: </span>
<span class="fw-bold">
    {{ enrollment.curriculum.semester?.name || '............' }}
</span>

                                <a-divider type="vertical" />

                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ជំនាញ: </span>
                                <span class="fw-bold">
                                {{ enrollment.curriculum.major_degree_level?.major?.name || '............' }}
                                </span>
                                 <a-divider type="vertical" />
                                 <span style="font-family: 'Moul', sans-serif; color: #1890ff;">កម្រិត: </span>
                                <span class="fw-bold">
                                {{ enrollment.curriculum.major_degree_level?.degree_level?.name || '............' }}
                                </span>
                                 <a-divider type="vertical" />
                                 <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ឆ្នាំទី: </span>
                                <span class="fw-bold">
                                {{ enrollment.curriculum.year_level || '............' }}
                                </span>
                                 <a-divider type="vertical" />
                                 <span style="font-family: 'Moul', sans-serif; color: #1890ff;">វេនសិក្សា: </span>
                                <span class="fw-bold">
                                {{ enrollment.curriculum.study_shift?.name || '............' }}
                                </span>
                                 <a-divider type="vertical" />
                                 <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ជំានាន់: </span>
                                <span class="fw-bold">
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
                    <a-select-option value="pending">⏳ Pending</a-select-option>
                    <a-select-option value="registered">📋 Registered</a-select-option>
                    <a-select-option value="active">🟢 Active</a-select-option>
                    <a-select-option value="graduated">🎓 Graduated</a-select-option>
                    <a-select-option value="transferred">🔄 Transferred</a-select-option>
                    <a-select-option value="suspended">🟡 Suspended</a-select-option>
                    <a-select-option value="dropped">🔴 Dropped</a-select-option>
                    <a-select-option value="completed">✅ Completed</a-select-option>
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
               v-for="semester in enrollment?.academic_year?.semesters" :key="semester.id"

                    :href="`/timetables/pdf?academic_years_id=${enrollment.academic_year_id}&generation_id=${enrollment.generation_id}&major_id=${enrollment.major_id}&semester_id=${semester.id}&shift_id=${enrollment.shift_id}&year_level=${enrollment.year_level}`"
                    target="_blank">
                🕑    Timetable ឆមាស{{ semester.name }}
                </a-button>

                </a-space>

      


<a-space direction="vertical" size="middle" style="width: 100%;">


            <div v-if="enrollment.registers?.length">
                <RegisterTable :registers="enrollment.registers" @pay="$emit('pay', $event)"
                    @refresh="$emit('refresh')" />
            </div>

            <div v-else>
                <a-card :bordered="true" style=" border-style: dashed; text-align: center;">
                    <a-empty image="simple" description="No courses registered yet">
                        <template #footer>
                            <a-button type="primary" size="small" ghost>Register Now</a-button>
                        </template>
                    </a-empty>
                </a-card>
            </div>

        </a-space>
    </a-card>
</template>

<script setup>
    import CanPermission from '@/Pages/Permissions/CanPermission.vue'

    import {

        MoreOutlined,
        DeleteOutlined,
        CheckCircleOutlined,
    } from '@ant-design/icons-vue'
    import RegisterTable from './RegisterTable.vue'

    defineProps(['enrollment'])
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

</script>

