


<template>


        <a-table :data-source="sortedEnrollments" row-key="id" :pagination="false" :scroll="{ x: 900 }" bordered
            :expand-row-by-click="true" >

            <a-table-column title="ជំនាញ">
                <template #default="{ record }">
                       {{ record.major?.name || record.curriculum?.major_degree_level?.major?.name || record.curriculum?.majorDegreeLevel?.major?.name }}
                </template>
            </a-table-column>

            <a-table-column title="ឆ្នាំសិក្សា">
                <template #default="{ record }">
                    {{ record.curriculum?.academicYear?.name || record.academic_year?.name }}
                </template>
            </a-table-column>

            <a-table-column title="ឆមាស" align="center">
                <template #default="{ record }">
                    {{ record.curriculum?.semester?.name }}
                </template>
            </a-table-column>

            <a-table-column title="កម្រិត">
                <template #default="{ record }">
                    {{ record.curriculum?.major_degree_level?.degree_level?.name || record.curriculum?.majorDegreeLevel?.degreeLevel?.name }}
                </template>
            </a-table-column>

            <a-table-column title="ជំនាន់" align="center">
                <template #default="{ record }">
                        {{ record.curriculum?.generation?.generations || record.curriculum?.generation?.name }}
                </template>
            </a-table-column>

            <a-table-column title="ឆ្នាំទី" align="center">
                <template #default="{ record }">
               {{ record.curriculum?.year_level }}
                </template>
            </a-table-column>

            <a-table-column title="ស្ថានភាព" align="center">
                <template #default="{ record }">
                    <div class="flex flex-col items-center gap-1">
                        <a-tag :color="record.status === 'active' ? 'processing' : (record.status === 'registered' ? 'success' : 'default')" class="m-0 rounded-full px-3 text-[10px] font-black uppercase">
                            {{ record.status === 'registered' ? 'Enrolled' : record.status }}
                        </a-tag>
                        <CanPermission :can="['edit_student']">
                            <a-select :value="record.status" @change="val => updateEnrollmentStatus(record.id, val)" size="small" style="width: 100px; font-size: 10px;">
                                <a-select-option value="pending">⏳ Pending</a-select-option>
                                <a-select-option value="registered">📋 Enrolled</a-select-option>
                                <a-select-option value="active">🟢 Active</a-select-option>
                                <a-select-option value="graduated">🎓 Graduated</a-select-option>
                                <a-select-option value="suspended">🟡 Suspended</a-select-option>
                                <a-select-option value="dropped">🔴 Dropped</a-select-option>
                            </a-select>
                        </CanPermission>
                    </div>
                </template>
            </a-table-column>


            <a-table-column title="Action" align="center">
                <template #default="{ record }">
                    <a-popconfirm title="លុបការចុះឈ្មោះចូលរៀននេះ?" @confirm="$emit('delete', record.id)" ok-type="danger">
                        <a-button size="small" type="text" danger>
                            <DeleteOutlined />
                        </a-button>
                    </a-popconfirm>
                </template>
            </a-table-column>

   
        </a-table>
</template>

<script setup>
    import { computed } from 'vue'
    import CanPermission from '@/Pages/Permissions/CanPermission.vue'
    import {
        DeleteOutlined,

    } from '@ant-design/icons-vue'
    import { message } from 'ant-design-vue'
    import { usePage , router } from '@inertiajs/vue3'

    const props = defineProps(['enrollments'])
    const emit = defineEmits(['pay', 'refresh'])

    const sortedEnrollments = computed(() => {
        if (!props.enrollments) return []
        return [...props.enrollments].sort((a, b) => {
            const majorA = a.major?.name || a.curriculum?.major_degree_level?.major?.name || a.curriculum?.majorDegreeLevel?.major?.name || '';
            const majorB = b.major?.name || b.curriculum?.major_degree_level?.major?.name || b.curriculum?.majorDegreeLevel?.major?.name || '';
            if (majorA !== majorB) return majorA.localeCompare(majorB);

            const ayA = a.curriculum?.academicYear?.name || a.academic_year?.name || '';
            const ayB = b.curriculum?.academicYear?.name || b.academic_year?.name || '';
            if (ayA !== ayB) return ayA.localeCompare(ayB);

            const semA = a.curriculum?.semester?.name || '';
            const semB = b.curriculum?.semester?.name || '';
            return semA.localeCompare(semB);
        })
    })

    // Permissions logic
    const page = usePage()
    const can = (permission) => page.props.auth?.can?.[permission] || true

    const updateEnrollmentStatus = async (id, status) => {
        try {
            await router.put(`/student-enrollments/${id}/status`, {
                status
            }, {
                preserveScroll: true,
                onSuccess: () => message.success('Updated status')
            })
        } catch (error) {
            message.error('Failed to update status')
        }
    }
</script>





