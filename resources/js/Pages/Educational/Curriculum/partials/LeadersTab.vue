<template>
    <a-flex vertical :gap="20">
        <!-- Assignment Card -->
        <a-card :bordered="false" style="border-radius: 16px;">
            <template #title>
                <a-flex align="center" :gap="8">
                    <UsergroupAddOutlined style="color: v-bind('token.colorPrimary')" />
                    <span style="font-weight: 700; font-size: 14px;">{{ t('assign_new_leader') }}</span>
                </a-flex>
            </template>

            <a-alert v-if="students.length === 0" :message="t('no_students_to_assign_leader')" type="warning" show-icon style="margin-bottom: 16px; border-radius: 10px;" />

            <a-form layout="vertical" @submit.prevent="handleAssign">
                <a-row :gutter="[16, 16]" align="bottom">
                    <a-col :xs="24" :md="12" :lg="12">
                        <a-form-item :label="t('select_student')" style="margin-bottom: 0;">
                            <a-select
                                v-model:value="form.student_id"
                                show-search
                                option-filter-prop="label"
                                style="width: 100%;"
                                :placeholder="t('select_student_ph')"
                                :disabled="students.length === 0"
                                size="large"
                            >
                                <a-select-option
                                    v-for="stu in students"
                                    :key="stu.id"
                                    :value="stu.id"
                                    :label="`${stu.user_information?.first_name} ${stu.user_information?.last_name}`"
                                >
                                    <a-flex align="center" :gap="8" style="padding: 4px 0;">
                                        <a-avatar :size="24" :src="stu.user_information?.avatar ? `/storage/${stu.user_information.avatar}` : null" shape="square" style="border-radius: 4px;">
                                            <template #icon><UserOutlined /></template>
                                            {{ stu.user_information?.first_name?.charAt(0) }}
                                        </a-avatar>
                                        <a-flex vertical style="line-height: 1.3;">
                                            <span style="font-size: 12px; font-weight: 700;">{{ stu.user_information?.first_name }} {{ stu.user_information?.last_name }}</span>
                                            <a-typography-text type="secondary" style="font-size: 10px;">{{ stu.code }}</a-typography-text>
                                        </a-flex>
                                    </a-flex>
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :md="8" :lg="8">
                        <a-form-item :label="t('role')" style="margin-bottom: 0;">
                            <a-select
                                v-model:value="form.role"
                                style="width: 100%;"
                                :placeholder="t('select_role')"
                                :disabled="students.length === 0"
                                size="large"
                            >
                                <a-select-option value="monitor">
                                    <a-space>
                                        <TrophyOutlined style="color: #faad14;" />
                                        {{ t('monitor') }}
                                    </a-space>
                                </a-select-option>
                                <a-select-option value="vice_monitor">
                                    <a-space>
                                        <SafetyOutlined :style="{ color: token.colorPrimary }" />
                                        {{ t('vice_monitor') }}
                                    </a-space>
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :md="4" :lg="4">
                        <BtnCreate
                            html-type="submit"
                            :text="t('assign')"
                            :loading="submitting"
                            :disabled="!form.student_id || !form.role || students.length === 0"
                            block
                        />
                    </a-col>
                </a-row>
            </a-form>
        </a-card>

        <!-- Leaders Table -->
        <a-table
            :data-source="leaders"
            :columns="columns"
            :pagination="false"
            size="middle"
        >
            <template #headerCell="{ column }">
                <a-typography-text type="secondary" style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">
                    {{ column.title }}
                </a-typography-text>
            </template>

            <template #bodyCell="{ column, record }">
                <template v-if="column.key === 'student'">
                    <a-flex align="center" :gap="12" style="padding: 4px 0;">
                        <AvatarTable
                            :avatar="record.student?.user_information?.avatar"
                            :first-name="record.student?.user_information?.first_name"
                            fallback-char="L"
                            :size="40"
                        />
                        <a-flex vertical>
                            <span style="font-weight: 700; font-size: 13px;">{{ record.student?.user_information?.first_name }} {{ record.student?.user_information?.last_name }}</span>
                            <a-typography-text type="secondary" style="font-size: 11px;">{{ record.student?.code || 'N/A' }}</a-typography-text>
                        </a-flex>
                    </a-flex>
                </template>

                <template v-if="column.key === 'role'">
                    <a-tag
                        :color="record.role === 'monitor' ? 'gold' : 'blue'"
                        style="border-radius: 6px; padding: 2px 12px; font-weight: 700; border: none; font-size: 11px; text-transform: uppercase;"
                    >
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
                    <a-popconfirm :title="t('confirm_delete')" @confirm="$emit('remove', record)">
                        <BtnDelete />
                    </a-popconfirm>
                </template>
            </template>
        </a-table>
    </a-flex>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import { router } from '@inertiajs/vue3'
import { message, theme } from 'ant-design-vue'
import axios from 'axios'
import {
    UserOutlined, UsergroupAddOutlined,
    TrophyOutlined, SafetyOutlined
} from '@ant-design/icons-vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'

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






