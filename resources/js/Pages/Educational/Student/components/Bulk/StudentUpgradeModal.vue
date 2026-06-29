<script setup>
import { ref, reactive, watch, computed } from 'vue'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { useI18n } from 'vue-i18n'

const props = defineProps({
    open: Boolean,
    studentIds: Array,
    dropdowns: Object
})

const emit = defineEmits(['update:open', 'success'])
const { t } = useI18n()

const loading = ref(false)

const form = reactive({
    academic_year_id: null,
    semester_id: null,
    year_level: null,
})

const filteredSemesters = computed(() => {
    if (!form.academic_year_id || !props.dropdowns.semesters) return []
    return props.dropdowns.semesters.filter(s => s.academic_year_id === form.academic_year_id)
})

watch(() => form.academic_year_id, () => {
    form.semester_id = null
})

watch(() => props.open, (val) => {
    if (!val) {
        form.academic_year_id = null
        form.semester_id = null
        form.year_level = null
    }
})

const handleCancel = () => {
    emit('update:open', false)
}

const handleSubmit = async () => {
    if (!form.academic_year_id || !form.semester_id || !form.year_level) {
        message.warning('Please select Academic Year, Semester, and Year Level.')
        return
    }

    loading.value = true
    try {
        const res = await axios.post('/students/bulk/upgrade', {
            student_ids: props.studentIds,
            academic_year_id: form.academic_year_id,
            semester_id: form.semester_id,
            year_level: form.year_level
        })

        if (res.data.success) {
            message.success(res.data.message || 'Students upgraded successfully!')
            emit('success')
            emit('update:open', false)
        } else {
            message.error(res.data.message || 'Failed to upgrade students.')
        }
    } catch (error) {
        console.error(error)
        message.error(error.response?.data?.message || 'An error occurred during upgrade.')
    } finally {
        loading.value = false
    }
}
</script>

<template>
    <a-modal
        :open="open"
        :title="$t('upgrade_student') || 'Upgrade/Promote Students'"
        @cancel="handleCancel"
        :footer="null"
    >
        <div class="mb-4">
            <a-alert :message="`You are about to promote/upgrade ${studentIds.length} student(s) to a new semester/year.`" type="info" show-icon />
        </div>
        
        <a-form layout="vertical">
            <a-form-item :label="$t('academic_year') || 'Target Academic Year'" required>
                <a-select v-model:value="form.academic_year_id" :placeholder="t('ph_select')">
                    <a-select-option v-for="ay in dropdowns.academic_years" :key="ay.id" :value="ay.id">
                        {{ ay.name }}
                    </a-select-option>
                </a-select>
            </a-form-item>

            <a-form-item :label="$t('semester') || 'Target Semester'" required>
                <a-select v-model:value="form.semester_id" :placeholder="t('ph_select')" :disabled="!form.academic_year_id">
                    <a-select-option v-for="sem in filteredSemesters" :key="sem.id" :value="sem.id">
                        {{ sem.name }}
                    </a-select-option>
                </a-select>
            </a-form-item>

            <a-form-item :label="$t('year') || 'Target Year Level'" required>
                <a-radio-group v-model:value="form.year_level" button-style="solid">
                    <a-radio-button value="1">1</a-radio-button>
                    <a-radio-button value="2">2</a-radio-button>
                    <a-radio-button value="3">3</a-radio-button>
                    <a-radio-button value="4">4</a-radio-button>
                    <a-radio-button value="5">5</a-radio-button>
                </a-radio-group>
            </a-form-item>

            <div class="flex justify-end gap-2 mt-6">
                <a-button @click="handleCancel">{{ t('cancel') }}</a-button>
                <a-button type="primary" :loading="loading" @click="handleSubmit" style="background-color: #722ed1;">
                    {{ $t('confirm') || 'Confirm Upgrade' }}
                </a-button>
            </div>
        </a-form>
    </a-modal>
</template>
