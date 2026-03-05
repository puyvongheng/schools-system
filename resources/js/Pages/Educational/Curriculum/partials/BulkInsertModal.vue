<template>
    <a-modal
        v-model:open="bulkModal.visible"
        title="Bulk Insert — បង្កើតប្លុកច្រើន"
        width="780px"
        ok-text="បង្កើតទាំងអស់"
        cancel-text="បោះបង់"
        :confirm-loading="bulkModal.loading"
        @ok="handleBulkSubmit"
    >
        <a-alert
            type="info" show-icon class="mb-3"
            message="ប្រព័ន្ធនឹង skip ប្លុកណាដែលមានរួចហើយ (duplicate)"
        />

        <a-form layout="vertical">
            <!-- Shared settings -->
            <a-row :gutter="12">
                <a-col :span="6">
                    <a-form-item label="ឆ្នាំសិក្សា">
                        <a-select v-model:value="bulkModal.shared.academic_year_id" placeholder="ជ្រើរសើស" allow-clear style="width:100%">
                            <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
                <a-col :span="6">
                    <a-form-item label="ជំនាន់">
                        <a-select v-model:value="bulkModal.shared.generation_id" placeholder="ជ្រើរសើស" allow-clear style="width:100%">
                            <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.generations }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
                <a-col :span="6">
                    <a-form-item label="វេនសិក្សា">
                        <a-select v-model:value="bulkModal.shared.shift_id" placeholder="ជ្រើរសើស" allow-clear style="width:100%">
                            <a-select-option v-for="s in studyShifts" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
                <a-col :span="6">
                    <a-form-item label="កម្រិតជំនាញ">
                        <a-select v-model:value="bulkModal.shared.major_degree_level_id" placeholder="ជ្រើរសើស" allow-clear style="width:100%">
                            <a-select-option
                                v-for="mdl in majorDegreeLevels.filter(m => m.major_id === selectedMajorId)"
                                :key="mdl.id" :value="mdl.id"
                            >
                                {{ mdl.major?.name }} – {{ mdl.degree_level?.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
            </a-row>

            <a-divider orientation="left">ប្លុកនីមួយៗ</a-divider>

            <!-- Dynamic rows -->
            <div v-for="(row, idx) in bulkModal.rows" :key="idx" class="mb-2">
                <a-row :gutter="8" align="middle">
                    <a-col :span="3">
                        <a-form-item :label="idx === 0 ? 'ឆ្នាំ' : ''" style="margin-bottom:0">
                            <a-input-number v-model:value="row.year_level" :min="1" :max="6" style="width:100%" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="7">
                        <a-form-item :label="idx === 0 ? 'ឆមាស' : ''" style="margin-bottom:0">
                            <a-select v-model:value="row.semester_id" placeholder="ឆមាស" allow-clear style="width:100%">
                                <a-select-option v-for="sem in semesters" :key="sem.id" :value="sem.id">{{ sem.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="4">
                        <a-form-item :label="idx === 0 ? 'ឈ្មោះ (ស្រេចចិត្ត)' : ''" style="margin-bottom:0">
                            <a-input v-model:value="row.name" :placeholder="`Year ${row.year_level} Block`" allow-clear />
                        </a-form-item>
                    </a-col>
                    <a-col :span="3">
                        <a-form-item :label="idx === 0 ? 'ក្រុម' : ''" style="margin-bottom:0">
                            <a-input v-model:value="row.group" placeholder="ក្រុម" allow-clear />
                        </a-form-item>
                    </a-col>
                    <a-col :span="3">
                        <a-form-item :label="idx === 0 ? 'អតិបរមា' : ''" style="margin-bottom:0">
                            <a-input-number v-model:value="row.max_students" :min="1" style="width:100%" placeholder="សិស្ស" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="3">
                        <a-form-item :label="idx === 0 ? 'តម្លៃ' : ''" style="margin-bottom:0">
                            <a-input-number v-model:value="row.price" :min="0" :step="0.01" style="width:100%" placeholder="តម្លៃ" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="1" :style="{ paddingTop: idx === 0 ? '22px' : '0' }">
                        <a-button danger type="text" size="small"
                            @click="bulkModal.rows.splice(idx, 1)"
                            :disabled="bulkModal.rows.length === 1"
                        >✕</a-button>
                    </a-col>
                </a-row>
            </div>

            <a-button type="dashed" block @click="addBulkRow" class="mt-2">
                <template #icon><PlusOutlined /></template> បន្ថែមជួរ
            </a-button>
        </a-form>
    </a-modal>
</template>

<script setup>
import { PlusOutlined } from '@ant-design/icons-vue'
import { bulkModal, addBulkRow, handleBulkSubmit } from '../composables/useCurriculum.js'

defineProps({
    academicYears:     Array,
    semesters:         Array,
    studyShifts:       Array,
    majorDegreeLevels: Array,
    selectedMajorId:   Number,
})
</script>
