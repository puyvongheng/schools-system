<template>
    <a-modal
        v-model:open="curriculumModal.visible"
        :title="curriculumModal.isEdit ? t('edit_curriculum_block') : t('create_curriculum_block')"
        :ok-text="t('save')"
        :cancel-text="t('cancel')"
        @ok="handleCurriculumSubmit"
    >
        <a-form :model="curriculumModal.form" layout="vertical">
            <a-row :gutter="[16, 16]">
                <a-col :span="24">
                    <a-form-item :label="t('block_name')" :rules="[{ required: true, message: t('msg_please_enter_name') }]">
                        <a-input v-model:value="curriculumModal.form.name" :placeholder="t('ph_block_name_example')" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item :label="t('major_degree_level')" :rules="[{ required: true, message: t('msg_please_select_major_degree_level') }]">
                        <a-select
                            v-model:value="curriculumModal.form.major_degree_level_id"
                            :placeholder="t('ph_select_major_degree_level')"
                            :disabled="curriculumModal.isEdit"
                            style="width:100%"
                        >
                            <a-select-option
                                v-for="mdl in majorDegreeLevels.filter(m => m.major_id === selectedMajorId)"
                                :key="mdl.id" :value="mdl.id"
                            >
                                {{ mdl.major?.name }} - {{ mdl.degree_level?.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item :label="t('academic_year')" :rules="[{ required: true, message: t('msg_please_select_academic_year') }]">
                        <a-select v-model:value="curriculumModal.form.academic_year_id" :placeholder="t('select')" style="width:100%">
                            <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item :label="t('generation')">
                        <a-select v-model:value="curriculumModal.form.generation_id" :placeholder="t('select')" allow-clear style="width:100%">
                            <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.generations }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item :label="t('semester')" :rules="[{ required: true, message: t('msg_please_select_semester') }]">
                        <a-select v-model:value="curriculumModal.form.semester_id" :placeholder="t('select')" style="width:100%">
                            <a-select-option v-for="sem in semesters" :key="sem.id" :value="sem.id">{{ sem.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item :label="t('study_shift')">
                        <a-select v-model:value="curriculumModal.form.shift_id" :placeholder="t('select')" allow-clear style="width:100%">
                            <a-select-option v-for="s in studyShifts" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item :label="t('year_level')" :rules="[{ required: true, message: t('msg_please_enter_year_level') }]">
                        <a-input-number v-model:value="curriculumModal.form.year_level" :min="1" :max="6" style="width:100%" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item :label="t('group')">
                        <a-input v-model:value="curriculumModal.form.group" :placeholder="t('ph_enter_group')" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item :label="t('max_students')">
                        <a-input-number v-model:value="curriculumModal.form.max_students" :min="1" style="width:100%" :placeholder="t('ph_30')" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item label="Telegram Group ID" help="Example: -100123456789">
                        <a-input v-model:value="curriculumModal.form.telegram_group_id" placeholder="Enter Telegram Group ID" />
                    </a-form-item>
                </a-col>


            </a-row>
        </a-form>
    </a-modal>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { curriculumModal, handleCurriculumSubmit } from '../composables/useCurriculum.js'

const { t } = useI18n()

defineProps({
    majorDegreeLevels: Array,
    academicYears:     Array,
    semesters:         Array,
    studyShifts:       Array,
    selectedMajorId:   Number,
})
</script>






