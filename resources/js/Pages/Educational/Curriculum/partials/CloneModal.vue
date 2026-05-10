<template>
    <a-modal
        v-model:open="cloneModal.visible"
        :title="t('clone_duplicate_block')"
        :ok-text="t('clone_block')"
        :cancel-text="t('cancel')"
        :confirm-loading="cloneModal.loading"
        @ok="handleCloneSubmit"
    >
        <a-alert
            type="info" show-icon class="mb-3"
            :message="`${t('clone_from')} ${cloneModal.source?.name || ''}`"
            :description="`(${t('year_level')} ${cloneModal.source?.year_level}, ${t('semester_label')} ${cloneModal.source?.semester?.name || 'N/A'}, ${t('shift_label')} ${cloneModal.source?.study_shift?.name || 'N/A'})`"
        />

        <a-form :model="cloneModal.form" layout="vertical">
            <a-row :gutter="[16, 0]">
                <a-col :xs="24" :sm="8">
                    <a-form-item :label="t('year_level_desc')" :rules="[{ required: true }]">
                        <a-input-number v-model:value="cloneModal.form.year_level" :min="1" :max="6" style="width:100%" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="16">
                    <a-form-item :label="t('academic_year')">
                        <a-select v-model:value="cloneModal.form.academic_year_id" :placeholder="t('select')" allow-clear style="width:100%">
                            <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="24">
                    <a-form-item :label="t('generation')">
                        <a-select v-model:value="cloneModal.form.generation_id" :placeholder="t('select')" allow-clear style="width:100%">
                            <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.generations }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item :label="t('semester')">
                        <a-select v-model:value="cloneModal.form.semester_id" :placeholder="t('select')" allow-clear style="width:100%">
                            <a-select-option v-for="sem in semesters" :key="sem.id" :value="sem.id">{{ sem.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item :label="t('study_shift')">
                        <a-select v-model:value="cloneModal.form.shift_id" :placeholder="t('select')" allow-clear style="width:100%">
                            <a-select-option v-for="s in studyShifts" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item :label="t('group')">
                        <a-input v-model:value="cloneModal.form.group" :placeholder="t('ph_enter_group')" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="6">
                    <a-form-item :label="t('max_students')">
                        <a-input-number v-model:value="cloneModal.form.max_students" :min="1" style="width:100%" :placeholder="t('ph_30')" />
                    </a-form-item>
                </a-col>



                <a-col :span="24">
                    <a-form-item :label="t('new_block_name_optional')">
                        <a-input
                            v-model:value="cloneModal.form.name"
                            :placeholder="`${cloneModal.source?.name || ''} (Copy)`"
                            allow-clear
                        />
                    </a-form-item>
                </a-col>

                <a-col :span="24">
                    <a-form-item :label="t('copy_all_subjects_prompt')">
                        <a-switch
                            v-model:checked="cloneModal.form.copy_subjects"
                            :checked-children="t('yes')"
                            :un-checked-children="t('no')"
                        />
                        <a-typography-text type="secondary" style="margin-left:8px; font-size:12px">
                            {{
                                cloneModal.form.copy_subjects
                                    ? t('msg_n_subjects_will_be_copied', { count: cloneModal.source?.subjects?.length || 0 })
                                    : t('msg_new_block_empty_subjects')
                            }}
                        </a-typography-text>
                    </a-form-item>
                </a-col>
            </a-row>
        </a-form>
    </a-modal>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { cloneModal, handleCloneSubmit } from '../composables/useCurriculum.js'

const { t } = useI18n()

defineProps({
    academicYears: Array,
    semesters:     Array,
    studyShifts:   Array,
})
</script>






