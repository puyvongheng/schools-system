<template>
    <a-modal
        v-model:open="curriculumModal.visible"
        :title="curriculumModal.isEdit ? 'កែប្រែប្លុកកម្មវិធីសិក្សា' : 'បង្កើតប្លុកកម្មវិធីសិក្សាថ្មី'"
        ok-text="រក្សាទុក"
        cancel-text="បោះបង់"
        @ok="handleCurriculumSubmit"
    >
        <a-form :model="curriculumModal.form" layout="vertical">
            <a-row :gutter="[16, 16]">
                <a-col :span="24">
                    <a-form-item label="ឈ្មោះប្លុក" :rules="[{ required: true, message: 'សូមបញ្ចូលឈ្មោះ!' }]">
                        <a-input v-model:value="curriculumModal.form.name" placeholder="ឧទាហរណ៍៖ ឆ្នាំទី១ ឆមាសទី១" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item label="កម្រិតជំនាញ" :rules="[{ required: true, message: 'សូមជ្រើសរើសកម្រិតជំនាញ!' }]">
                        <a-select
                            v-model:value="curriculumModal.form.major_degree_level_id"
                            placeholder="ជ្រើសរើសកម្រិតជំនាញ"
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
                    <a-form-item label="ឆ្នាំសិក្សា" :rules="[{ required: true, message: 'សូមជ្រើសរើសឆ្នាំសិក្សា!' }]">
                        <a-select v-model:value="curriculumModal.form.academic_year_id" placeholder="ជ្រើរសើស" style="width:100%">
                            <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item label="ជំនាន់">
                        <a-select v-model:value="curriculumModal.form.generation_id" placeholder="ជ្រើរសើស" allow-clear style="width:100%">
                            <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.generations }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item label="ឆមាស" :rules="[{ required: true, message: 'សូមជ្រើសរើសឆមាស!' }]">
                        <a-select v-model:value="curriculumModal.form.semester_id" placeholder="ជ្រើរសើស" style="width:100%">
                            <a-select-option v-for="sem in semesters" :key="sem.id" :value="sem.id">{{ sem.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item label="វេនសិក្សា">
                        <a-select v-model:value="curriculumModal.form.shift_id" placeholder="ជ្រើរសើស" allow-clear style="width:100%">
                            <a-select-option v-for="s in studyShifts" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item label="កម្រិតឆ្នាំ" :rules="[{ required: true, message: 'សូមបញ្ចូលកម្រិតឆ្នាំ!' }]">
                        <a-input-number v-model:value="curriculumModal.form.year_level" :min="1" :max="6" style="width:100%" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item label="ក្រុម">
                        <a-input v-model:value="curriculumModal.form.group" placeholder="បញ្ជូលក្រុម" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item label="ចំនួនសិស្សអតិបរមា">
                        <a-input-number v-model:value="curriculumModal.form.max_students" :min="1" style="width:100%" placeholder="ឧ. 30" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :sm="12">
                    <a-form-item label="តម្លៃ">
                        <a-input-number v-model:value="curriculumModal.form.price" :min="0" :step="0.01" style="width:100%" placeholder="ឧ. 500" />
                    </a-form-item>
                </a-col>
            </a-row>
        </a-form>
    </a-modal>
</template>

<script setup>
import { curriculumModal, handleCurriculumSubmit } from '../composables/useCurriculum.js'

defineProps({
    majorDegreeLevels: Array,
    academicYears:     Array,
    semesters:         Array,
    studyShifts:       Array,
    selectedMajorId:   Number,
})
</script>
