<template>
    <a-modal
        v-model:open="cloneModal.visible"
        title="Clone / Duplicate — ថតចម្លងប្លុក"
        ok-text="Clone ប្លុក"
        cancel-text="បោះបង់"
        :confirm-loading="cloneModal.loading"
        @ok="handleCloneSubmit"
    >
        <a-alert
            type="info" show-icon class="mb-3"
            :message="`ថតចម្លងពី: ${cloneModal.source?.name || ''}`"
            :description="`(ឆ្នាំទី ${cloneModal.source?.year_level}, ឆមាស: ${cloneModal.source?.semester?.name || 'N/A'}, វេន: ${cloneModal.source?.study_shift?.name || 'N/A'})`"
        />

        <a-form :model="cloneModal.form" layout="vertical">
            <a-row :gutter="[16, 0]">
                <a-col :xs="24" :sm="8">
                    <a-form-item label="កម្រិតឆ្នាំ (Year Level)" :rules="[{ required: true }]">
                        <a-input-number v-model:value="cloneModal.form.year_level" :min="1" :max="6" style="width:100%" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="16">
                    <a-form-item label="ឆ្នាំសិក្សា">
                        <a-select v-model:value="cloneModal.form.academic_year_id" placeholder="ជ្រើរសើស" allow-clear style="width:100%">
                            <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="24">
                    <a-form-item label="ជំនាន់">
                        <a-select v-model:value="cloneModal.form.generation_id" placeholder="ជ្រើរសើស" allow-clear style="width:100%">
                            <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.generations }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item label="ឆមាស">
                        <a-select v-model:value="cloneModal.form.semester_id" placeholder="ជ្រើរសើស" allow-clear style="width:100%">
                            <a-select-option v-for="sem in semesters" :key="sem.id" :value="sem.id">{{ sem.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item label="វេនសិក្សា">
                        <a-select v-model:value="cloneModal.form.shift_id" placeholder="ជ្រើរសើស" allow-clear style="width:100%">
                            <a-select-option v-for="s in studyShifts" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item label="ក្រុម">
                        <a-input v-model:value="cloneModal.form.group" placeholder="បញ្ជូលក្រុម" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="6">
                    <a-form-item label="សិស្សអតិបរមា">
                        <a-input-number v-model:value="cloneModal.form.max_students" :min="1" style="width:100%" placeholder="ឧ. 30" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="6">
                    <a-form-item label="តម្លៃ">
                        <a-input-number v-model:value="cloneModal.form.price" :min="0" :step="0.01" style="width:100%" placeholder="ឧ. 500" />
                    </a-form-item>
                </a-col>

                <a-col :span="24">
                    <a-form-item label="ឈ្មោះប្លុកថ្មី (ស្រេចចិត្ត)">
                        <a-input
                            v-model:value="cloneModal.form.name"
                            :placeholder="`${cloneModal.source?.name || ''} (Copy)`"
                            allow-clear
                        />
                    </a-form-item>
                </a-col>

                <a-col :span="24">
                    <a-form-item label="ថតចម្លងមុខវិជ្ជាទាំអស់ផង?">
                        <a-switch
                            v-model:checked="cloneModal.form.copy_subjects"
                            checked-children="បាទ"
                            un-checked-children="ទេ"
                        />
                        <a-typography-text type="secondary" style="margin-left:8px; font-size:12px">
                            {{
                                cloneModal.form.copy_subjects
                                    ? `មុខវិជ្ជា ${cloneModal.source?.subjects?.length || 0} មុខនឹងត្រូវបានថតចម្លង`
                                    : 'ប្លុកថ្មីនឹងគ្មានមុខវិជ្ជា'
                            }}
                        </a-typography-text>
                    </a-form-item>
                </a-col>
            </a-row>
        </a-form>
    </a-modal>
</template>

<script setup>
import { cloneModal, handleCloneSubmit } from '../composables/useCurriculum.js'

defineProps({
    academicYears: Array,
    semesters:     Array,
    studyShifts:   Array,
})
</script>
