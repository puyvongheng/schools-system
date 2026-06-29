


<template>
    <div v-if="groupedEnrollments.length === 0" class="py-8">
        <a-empty description="មិនមានទិន្នន័យការចុះឈ្មោះសិក្សាទេ" />
    </div>
    <div v-else class="space-y-6">
        <a-card v-for="group in groupedEnrollments" :key="group.id" :bordered="false" class="shadow-sm border border-slate-100 rounded-xl mb-6">
            <template #title>
                <div class="flex items-center gap-2 py-1">
                    <span class="w-3 h-3 rounded-full bg-gradient-to-r from-blue-500 to-indigo-600 animate-pulse"></span>
                    <span class="font-extrabold text-base text-slate-800">{{ group.label }}</span>
                </div>
            </template>

            <a-table :data-source="group.items" row-key="id" :pagination="false" :scroll="{ x: 800 }" bordered :expand-row-by-click="true">
                <a-table-column title="ឆ្នាំសិក្សា" :custom-cell="(record) => ({ rowSpan: record._ay_span })">
                    <template #default="{ record }">
                        {{ record.curriculum?.academicYear?.name || record.academic_year?.name }}
                    </template>
                </a-table-column>

                <a-table-column title="ឆមាស" align="center">
                    <template #default="{ record }">
                        {{ record.curriculum?.semester?.name }}
                    </template>
                </a-table-column>

                <a-table-column title="ឆ្នាំទី" align="center">
                    <template #default="{ record }">
                        {{ record.curriculum?.year_level }}
                    </template>
                </a-table-column>

                <a-table-column title="ជំនាន់" align="center">
                    <template #default="{ record }">
                        {{ record.curriculum?.generation?.generations || record.curriculum?.generation?.name }}
                    </template>
                </a-table-column>

                <a-table-column title="វេនសិក្សា" align="center">
                    <template #default="{ record }">
                        {{ record.curriculum?.shift?.name || record.curriculum?.study_shift?.name || record.curriculum?.studyShift?.name || record.shift?.name }}
                    </template>
                </a-table-column>

                <a-table-column title="ស្ថានភាព" align="center">
                    <template #default="{ record }">
                        <div class="flex flex-col items-center gap-1">
                            <a-tag :color="record.status === 'active' ? 'processing' : (record.status === 'registered' ? 'success' : 'default')" class="m-0 rounded-full px-3 text-[10px] font-black uppercase">
                                {{ record.status === 'registered' ? 'Enrolled' : record.status }}
                            </a-tag>
                            <CanPermission :can="['academic.students.edit', 'academic.registrations.edit']">
                                <a-select :value="record.status" @change="val => updateEnrollmentStatus(record.id, val)" size="small" style="width: 100px; font-size: 10px;">
                                    <a-select-option value="pending">⏳ កំពុងរង់ចាំ</a-select-option>
                                    <a-select-option value="registered">📋 បានចុះឈ្មោះ</a-select-option>
                                    <a-select-option value="active">🟢 សកម្ម</a-select-option>
                                    <a-select-option value="graduated">🎓 បញ្ចប់ការសិក្សា</a-select-option>
                                    <a-select-option value="suspended">🟡 ព្យួរការសិក្សា</a-select-option>
                                    <a-select-option value="dropped">🔴 ឈប់រៀន</a-select-option>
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
        </a-card>
    </div>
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

    const groupedEnrollments = computed(() => {
        if (!props.enrollments) return []
        const groups = {}
        props.enrollments.forEach(en => {
            const mdlId = en.curriculum?.major_degree_level_id || 
                          en.curriculum?.majorDegreeLevel?.id || 
                          en.major_degree_level_id || 
                          'unknown';
            
            const majorName = en.major?.name || en.curriculum?.major_degree_level?.major?.name || en.curriculum?.majorDegreeLevel?.major?.name || 'Unknown Major';
            const degreeName = en.curriculum?.major_degree_level?.degree_level?.name || en.curriculum?.majorDegreeLevel?.degreeLevel?.name || '';
            const majorDegreeLabel = degreeName ? `${majorName} (${degreeName})` : majorName;

            if (!groups[mdlId]) {
                groups[mdlId] = {
                    id: mdlId,
                    label: majorDegreeLabel,
                    majorName: majorName,
                    items: []
                }
            }
            groups[mdlId].items.push(en)
        })

        // Convert to array
        const groupsArray = Object.values(groups)

        // Sort groups by majorName
        groupsArray.sort((a, b) => a.majorName.localeCompare(b.majorName))

        // Sort items inside each group by academicYearName desc, year_level and semester
        groupsArray.forEach(group => {
            group.items.sort((a, b) => {
                const ayA = String(a.curriculum?.academicYear?.name || a.academic_year?.name || '')
                const ayB = String(b.curriculum?.academicYear?.name || b.academic_year?.name || '')
                if (ayA !== ayB) return ayB.localeCompare(ayA) // Latest academic year first

                const yearA = a.curriculum?.year_level || 0
                const yearB = b.curriculum?.year_level || 0
                if (yearA !== yearB) return yearA - yearB

                const semA = String(a.curriculum?.semester?.name || '')
                const semB = String(b.curriculum?.semester?.name || '')
                return semA.localeCompare(semB)
            })

            // Precalculate _ay_span to merge cells for identical academic years
            let i = 0
            while (i < group.items.length) {
                const currentAy = String(group.items[i].curriculum?.academicYear?.name || group.items[i].academic_year?.name || '')
                let count = 1
                let j = i + 1
                while (j < group.items.length) {
                    const nextAy = String(group.items[j].curriculum?.academicYear?.name || group.items[j].academic_year?.name || '')
                    if (currentAy === nextAy) {
                        count++
                        j++
                    } else {
                        break
                    }
                }
                
                group.items[i]._ay_span = count
                for (let k = i + 1; k < j; k++) {
                    group.items[k]._ay_span = 0
                }
                i = j
            }
        })

        return groupsArray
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





