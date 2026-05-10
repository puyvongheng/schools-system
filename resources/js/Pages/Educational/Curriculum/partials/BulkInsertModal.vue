<template>
    <a-modal
        v-model:open="bulkModal.visible"
        :title="t('bulk_insert_multiple_blocks')"
        width="780px"
        :ok-text="t('create_all')"
        :cancel-text="t('cancel')"
        :confirm-loading="bulkModal.loading"
        @ok="handleBulkSubmit"
    >
        <a-alert
            type="info" show-icon class="mb-3"
            :message="t('msg_duplicate_blocks_will_be_skipped')"
        />

        <a-form layout="vertical">
            <!-- Shared settings -->
            <a-row :gutter="12">
                <a-col :span="6">
                    <a-form-item :label="t('academic_year')">
                        <a-select v-model:value="bulkModal.shared.academic_year_id" :placeholder="t('select')" allow-clear style="width:100%">
                            <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
                <a-col :span="6">
                    <a-form-item :label="t('generation')">
                        <a-select v-model:value="bulkModal.shared.generation_id" :placeholder="t('select')" allow-clear style="width:100%">
                            <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.generations }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
                <a-col :span="6">
                    <a-form-item :label="t('study_shift')">
                        <a-select v-model:value="bulkModal.shared.shift_id" :placeholder="t('select')" allow-clear style="width:100%">
                            <a-select-option v-for="s in studyShifts" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
                <a-col :span="6">
                    <a-form-item :label="t('major_degree_level')">
                        <a-select v-model:value="bulkModal.shared.major_degree_level_id" :placeholder="t('select')" allow-clear style="width:100%">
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

            <a-divider orientation="left">{{ t('each_block') }}</a-divider>

            <!-- Dynamic rows -->
            <div v-for="(row, idx) in bulkModal.rows" :key="idx" class="mb-2">
                <a-row :gutter="8" align="middle">
                    <a-col :span="3">
                        <a-form-item :label="idx === 0 ? t('year') : ''" style="margin-bottom:0">
                            <a-input-number v-model:value="row.year_level" :min="1" :max="6" style="width:100%" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="7">
                        <a-form-item :label="idx === 0 ? t('semester') : ''" style="margin-bottom:0">
                            <a-select v-model:value="row.semester_id" :placeholder="t('semester')" allow-clear style="width:100%">
                                <a-select-option v-for="sem in semesters" :key="sem.id" :value="sem.id">{{ sem.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="6">
                        <a-form-item :label="idx === 0 ? t('name_optional') : ''" style="margin-bottom:0">
                            <a-input v-model:value="row.name" :placeholder="`Year ${row.year_level} Block`" allow-clear />
                        </a-form-item>
                    </a-col>
                    <a-col :span="3">
                        <a-form-item :label="idx === 0 ? t('group') : ''" style="margin-bottom:0">
                            <a-input v-model:value="row.group" :placeholder="t('group')" allow-clear />
                        </a-form-item>
                    </a-col>
                    <a-col :span="4">
                        <a-form-item :label="idx === 0 ? t('max') : ''" style="margin-bottom:0">
                            <a-input-number v-model:value="row.max_students" :min="1" style="width:100%" :placeholder="t('student')" />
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
                <template #icon><PlusOutlined /></template> {{ t('add_row') }}
            </a-button>
        </a-form>
    </a-modal>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { PlusOutlined } from '@ant-design/icons-vue'
import { bulkModal, addBulkRow, handleBulkSubmit } from '../composables/useCurriculum.js'

const { t } = useI18n()

defineProps({
    academicYears:     Array,
    semesters:         Array,
    studyShifts:       Array,
    majorDegreeLevels: Array,
    selectedMajorId:   Number,
})
</script>






