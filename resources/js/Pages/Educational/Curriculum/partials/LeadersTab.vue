<template>
    <div>
        <a-card size="small" style="margin-bottom: 16px; background: #fafafa; border-radius: 8px;">
            <div v-if="students.length === 0" style="margin-bottom: 12px;">
                <a-alert :message="t('no_students_to_assign_leader')" type="warning" show-icon />
            </div>
            <a-form layout="inline">
                <a-form-item :label="t('select_student')">
                    <a-select 
                        v-model:value="form.student_id" 
                        show-search 
                        option-filter-prop="label" 
                        style="width: 320px" 
                        :placeholder="t('select_student_ph')" 
                        :disabled="students.length === 0"
                    >
                        <a-select-option v-for="stu in students" :key="stu.id" :value="stu.id" :label="`${stu.user_information?.first_name} ${stu.user_information?.last_name}`">
                            <a-space>
                                <a-avatar :size="24" :src="stu.user_information?.avatar ? `/storage/${stu.user_information.avatar}` : null" shape="square">
                                    <template #icon><UserOutlined /></template>
                                    {{ stu.user_information?.first_name?.charAt(0) }}
                                </a-avatar>
                                {{ stu.user_information?.first_name }} {{ stu.user_information?.last_name }} ({{ stu.code }})
                            </a-space>
                        </a-select-option>
                    </a-select>
                </a-form-item>
                <a-form-item :label="t('role')">
                    <a-select v-model:value="form.role" style="width: 160px" :placeholder="t('select_role')" :disabled="students.length === 0">
                        <a-select-option value="monitor">{{ t('monitor') }}</a-select-option>
                        <a-select-option value="vice_monitor">{{ t('vice_monitor') }}</a-select-option>
                    </a-select>
                </a-form-item>
                <a-form-item>
                    <a-button type="primary" html-type="submit"
                    @click="handleAssign"
                     :loading="submitting" :disabled="!form.student_id || !form.role || students.length === 0">
                        {{ t('assign') }}
                    </a-button>
                </a-form-item>
            </a-form>
        </a-card>

        <a-table 
            :data-source="leaders" 
            :columns="columns" 
            :pagination="false"
            size="middle"
        >
            <template #bodyCell="{ column, record }">
                <template v-if="column.key === 'student'">
                    <a-space>
                        <a-avatar :size="32" shape="square" class="bg-blue-100 text-blue-500">
                            <template #icon><UserOutlined /></template>
                            {{ record.student?.user_information?.first_name?.charAt(0) }}
                        </a-avatar>
                        <div style="font-weight: 500;">
                            {{ record.student?.user_information?.first_name }} {{ record.student?.user_information?.last_name }}
                        </div>
                    </a-space>
                </template>
                <template v-if="column.key === 'role'">
                    <a-tag :color="record.role === 'monitor' ? 'gold' : 'blue'">
                        {{ record.role === 'monitor' ? t('monitor') : t('vice_monitor') }}
                    </a-tag>
                </template>
                <template v-if="column.key === 'is_active'">
                    <a-switch :checked="record.is_active" @change="$emit('toggleStatus', record)" size="small" />
                </template>
                <template v-if="column.key === 'action'">
                    <a-popconfirm :title="t('confirm_delete')" @confirm="$emit('remove', record)">
                        <a-button type="text" danger size="small"><DeleteOutlined /></a-button>
                    </a-popconfirm>
                </template>
            </template>
        </a-table>
    </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import { router } from '@inertiajs/vue3'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { UserOutlined, DeleteOutlined } from '@ant-design/icons-vue'

const { t } = useI18n()
const props = defineProps({
    curriculumId: { type: [Number, String], required: true },
    leaders: { type: Array, default: () => [] },
    students: { type: Array, default: () => [] }
})

const submitting = ref(false)
const form = reactive({
    student_id: null,
    role: null
})

const handleAssign = async () => {
    console.log("sssssssss")
            message.error('Missing Curriculum ID')

    if (!props.curriculumId) {
        message.error('Missing Curriculum ID')
        return
    }

    submitting.value = true
    try {
        const response = await axios.post(route('educational.curriculums.leaders.store', props.curriculumId), form)
        
        if (response.data.success) {
            message.success(response.data.message || t('assigned_successfully'))
            form.student_id = null
            form.role = null
            // Refresh parent state via Inertia reload
            router.reload({ only: ['curriculum'] })
        } else {
            message.error(response.data.message || 'Failed to assign')
        }
    } catch (error) {
        const errorMsg = error.response?.data?.message || error.message || 'Error occurred'
        message.error(errorMsg)
        
        // Handle validation errors specifically if needed
        if (error.response?.data?.errors) {
            const firstError = Object.values(error.response.data.errors)[0][0]
            message.error(firstError)
        }
    } finally {
        submitting.value = false
    }
}

const columns = [
    { title: t('student'), key: 'student' },
    { title: t('role'), key: 'role' },
    { title: t('status'), key: 'is_active', width: 80, align: 'center' },
    { title: t('action'), key: 'action', width: 60, align: 'center' },
]

defineEmits(['remove', 'toggleStatus'])
</script>
