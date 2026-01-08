<template>
    <a-card hoverable :bordered="false"
        style="border-radius: 8px; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); margin-bottom: 24px;">


      
        <template #title>
            <a-row type="flex" justify="space-between" align="middle" style="padding: 8px 0;">
                <a-col>
                    <a-space size="middle">

                        <!-- <a-avatar size="large" >
                            <template #icon>
                                <ReadOutlined />
                            </template>
                        </a-avatar> -->

                        <a-space direction="vertical" :size="0">

                            <a-space size="small">

      
                                <a-typography-text type="secondary" style="font-size: 12px;">
                                    ឆ្នាំសិក្សា : {{ enrollment.academic_year?.name || 'N/A' }}
                                </a-typography-text>

                                <a-divider type="vertical" />
                                <a-typography-text type="secondary" style="font-size: 12px;">
                                   ជំនាញោ : {{ enrollment.major?.name || 'Unknown Major' }}( {{
                                        enrollment.major_pricing?.degree_level?.degree_level.name }}
                                    )
                                </a-typography-text>

                                <a-divider type="vertical" />

                                <a-typography-text type="secondary" style="font-size: 12px;">
                                    វេនសិក្សា : {{ enrollment.shift?.name_kh }}
                                </a-typography-text>

                                <a-divider type="vertical" />

                          

                                <a-divider type="vertical" />
                                <a-typography-text type="secondary" style="font-size: 12px;">
                                ជំានាន់  : {{ enrollment.generation?.name || 'N/A' }}
                                </a-typography-text>

                     


                               <a-divider type="vertical" />
                                <a-typography-title type="secondary"  style="font-size: 12px;">
                                    ឆ្នាំទី: {{ enrollment.year_level || 'Unknown year_level' }}
                                </a-typography-title>
                            </a-space>
                        </a-space>
                    </a-space>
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

  
                <a-select :value="enrollment.status" @change="val => updateEnrollmentStatus(enrollment.id, val)" style="width: 100px;">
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

  
                <a-dropdown trigger="click" placement="bottomRight">
                    <a-button type="text" shape="circle">
                        <template #icon>
                            <MoreOutlined style="font-size: 18px;" />
                        </template>
                    </a-button>

  
                    <template #overlay>
                        <a-menu>
                            <a-menu-item key="delete" danger @click="$emit('delete', enrollment.id)">
                                <DeleteOutlined /> Remove
                            </a-menu-item>
                        </a-menu>
                    </template>
                </a-dropdown>
                </CanPermission>
            </a-space>
        </template>
      <!-- ឆមាស: {{ semester.name }}   -->

               <!-- /timetables/pdf?generation_id={{ enrollment.generation_id }}&major_id={{ enrollment.major_id
                }}&&semester_id={{ semester.name }}&shift_id={{ enrollment.shift_id }}
                {{ enrollment.year_level }} -->
              <a-space >


               <a-button type="primary" style="border-radius: 0px;"

               v-for="semester in enrollment?.academic_year?.semesters" :key="semester.id"

                    :href="`/timetables/pdf?academic_years_id=${enrollment.academic_year_id}&generation_id=${enrollment.generation_id}&major_id=${enrollment.major_id}&semester_id=${semester.id}&shift_id=${enrollment.shift_id}&year_level=${enrollment.year_level}`"
                    target="_blank">
                🕑    Timetable ឆមាស{{ semester.name }}
                </a-button>

                </a-space>

      
<!-- <pre>
           {{ enrollment.major_pricing.degree_level.degree_level.name }}
</pre>  -->

        <a-space direction="vertical" size="middle" style="width: 100%;">
<!-- 
            <a-collapse ghost :bordered="false" expand-icon-position="right">
                <a-collapse-panel key="1" style=" border-radius: 4px; border: 1px solid #f0f0f0;">


          

                    <template #header>
                        <a-typography-text strong type="secondary" style="font-size: 12px; text-transform: uppercase;">
                            <ScheduleOutlined /> Class Timetable
                        </a-typography-text>
                    </template>

                    <div
                        style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden;">
                        <iframe src="/timetables/pdf?"
                            style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0;"
                            loading="lazy"></iframe>
                    </div>
                </a-collapse-panel>
            </a-collapse> -->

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
        ReadOutlined,
        CalendarOutlined,
        TeamOutlined,
        MoreOutlined,
        DeleteOutlined,
        ScheduleOutlined,
        CheckCircleOutlined,
        CloseCircleOutlined
    } from '@ant-design/icons-vue'
    import RegisterTable from './RegisterTable.vue'

    defineProps(['enrollment'])
    defineEmits(['delete', 'pay', 'refresh'])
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

    // Note: We don't need 'showTimetable' ref anymore because a-collapse handles the open/close state internally.
</script>

