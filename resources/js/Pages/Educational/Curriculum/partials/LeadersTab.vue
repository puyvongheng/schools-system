<template>
    <div class="leaders-management">
        <!-- Assignment Card -->
        <a-card class="assignment-card shadow-sm" :bordered="false">
            <template #title>
                <div class="d-flex align-items-center gap-2">
                    <UsergroupAddOutlined class="text-primary" />
                    <span class="font-bold text-sm">{{ t('assign_new_leader') }}</span>
                </div>
            </template>

            <div v-if="students.length === 0" class="mb-4">
                <a-alert :message="t('no_students_to_assign_leader')" type="warning" show-icon class="rounded-lg" />
            </div>

            <a-form layout="vertical" @submit.prevent="handleAssign">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-5 col-lg-6">
                        <a-form-item :label="t('select_student')" class="mb-0">
                            <a-select 
                                v-model:value="form.student_id" 
                                show-search 
                                option-filter-prop="label" 
                                class="w-100 custom-select"
                                :placeholder="t('select_student_ph')" 
                                :disabled="students.length === 0"
                                size="large"
                            >
                                <a-select-option v-for="stu in students" :key="stu.id" :value="stu.id" :label="`${stu.user_information?.first_name} ${stu.user_information?.last_name}`">
                                    <div class="d-flex align-items-center gap-2 py-1">
                                        <a-avatar :size="24" :src="stu.user_information?.avatar ? `/storage/${stu.user_information.avatar}` : null" shape="square" class="rounded-sm shadow-sm">
                                            <template #icon><UserOutlined /></template>
                                            {{ stu.user_information?.first_name?.charAt(0) }}
                                        </a-avatar>
                                        <div class="d-flex flex-col leading-tight">
                                            <span class="text-xs font-bold">{{ stu.user_information?.first_name }} {{ stu.user_information?.last_name }}</span>
                                            <span class="text-[10px] text-muted">{{ stu.code }}</span>
                                        </div>
                                    </div>
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </div>

                    <div class="col-12 col-md-4 col-lg-4">
                        <a-form-item :label="t('role')" class="mb-0">
                            <a-select 
                                v-model:value="form.role" 
                                class="w-100 custom-select" 
                                :placeholder="t('select_role')" 
                                :disabled="students.length === 0"
                                size="large"
                            >
                                <a-select-option value="monitor">
                                    <a-space>
                                        <TrophyOutlined class="text-warning" />
                                        {{ t('monitor') }}
                                    </a-space>
                                </a-select-option>
                                <a-select-option value="vice_monitor">
                                    <a-space>
                                        <SafetyOutlined class="text-primary" />
                                        {{ t('vice_monitor') }}
                                    </a-space>
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </div>

                    <div class="col-12 col-md-3 col-lg-2">
                        <a-button 
                            type="primary" 
                            html-type="submit"
                            size="large"
                            block
                            class="assign-btn"
                            :loading="submitting" 
                            :disabled="!form.student_id || !form.role || students.length === 0"
                        >
                            <template #icon><PlusOutlined /></template>
                            {{ t('assign') }}
                        </a-button>
                    </div>
                </div>
            </a-form>
        </a-card>

        <!-- Leaders Table -->
        <a-table 
            :data-source="leaders" 
            :columns="columns" 
            :pagination="false"
            size="middle"
            class="modern-leaders-table"
        >
            <template #headerCell="{ column }">
                <span class="text-uppercase text-[11px] font-bold tracking-wider text-muted">
                    {{ column.title }}
                </span>
            </template>

            <template #bodyCell="{ column, record }">
                <template v-if="column.key === 'student'">
                    <div class="d-flex align-items-center gap-3 py-1">
                        <AvatarTable 
                            :avatar="record.student?.user_information?.avatar" 
                            :first-name="record.student?.user_information?.first_name"
                            fallback-char="L"
                            :size="40"
                        />
                        <div class="d-flex flex-column">
                            <span class="font-bold text-sm text-heading">{{ record.student?.user_information?.first_name }} {{ record.student?.user_information?.last_name }}</span>
                            <span class="text-[11px] text-muted">{{ record.student?.code || 'N/A' }}</span>
                        </div>
                    </div>
                </template>

                <template v-if="column.key === 'role'">
                    <a-tag :color="record.role === 'monitor' ? 'gold' : 'blue'" class="role-tag">
                        {{ record.role === 'monitor' ? t('monitor') : t('vice_monitor') }}
                    </a-tag>
                </template>

                <template v-if="column.key === 'is_active'">
                    <a-switch 
                        :checked="record.is_active" 
                        @change="$emit('toggleStatus', record)" 
                        size="small" 
                    />
                </template>

                <template v-if="column.key === 'action'">
                    <a-space>
                        <a-popconfirm :title="t('confirm_delete')" @confirm="$emit('remove', record)">
                                                    <BtnDelete/>

                        </a-popconfirm>
                    </a-space>
                </template>
            </template>
        </a-table>
    </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import { router } from '@inertiajs/vue3'
import { message, theme } from 'ant-design-vue'
import axios from 'axios'
import { 
    UserOutlined, DeleteOutlined, UsergroupAddOutlined, 
    PlusOutlined, TrophyOutlined, SafetyOutlined 
} from '@ant-design/icons-vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'

const { useToken } = theme
const { token } = useToken()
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
            router.reload({ only: ['curriculum'] })
        } else {
            message.error(response.data.message || 'Failed to assign')
        }
    } catch (error) {
        const errorMsg = error.response?.data?.message || error.message || 'Error occurred'
        message.error(errorMsg)
        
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

<style scoped>
.leaders-management {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.assignment-card {
    border-radius: 16px;
    background: v-bind('token.colorFillQuaternary');
    border: 1px solid v-bind('token.colorBorderSecondary');
}

.assignment-card :deep(.ant-card-head) {
    border-bottom: 1px solid v-bind('token.colorBorderSecondary');
    background: transparent;
    padding: 0 20px;
    min-height: 50px;
}

.assignment-card :deep(.ant-card-body) {
    padding: 20px;
}

.custom-select :deep(.ant-select-selector) {
    border-radius: 10px !important;
    border-color: v-bind('token.colorBorderSecondary') !important;
}

.assign-btn {
    border-radius: 10px;
    font-weight: 700;
    box-shadow: 0 4px 12px v-bind('token.colorPrimary + "30"');
}

.modern-leaders-table :deep(.ant-table-thead > tr > th) {
    background: transparent !important;
    border-bottom: 2px solid v-bind('token.colorBorderSecondary') !important;
}

.modern-leaders-table :deep(.ant-table-tbody > tr > td) {
    border-bottom: 1px solid v-bind('token.colorFillAlter') !important;
}

.modern-leaders-table :deep(.ant-table-row:hover > td) {
    background: v-bind('token.colorFillAlter') !important;
}

.text-heading {
    color: v-bind('token.colorTextHeading');
}

.role-tag {
    border-radius: 6px;
    padding: 2px 12px;
    font-weight: 700;
    border: none;
    font-size: 11px;
    text-transform: uppercase;
}

.delete-btn {
    border-radius: 8px;
    transition: all 0.2s ease;
}

.delete-btn:hover {
    background: v-bind('token.colorErrorActive + "20"') !important;
}
</style>
