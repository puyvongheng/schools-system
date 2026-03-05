<template>
    <a-col :span="24">
        <a-card :bordered="false" class="shadow-sm">
            <a-divider style="border-color: #7cb305" dashed>ជ្រើសរើសវេន (Select Shift)</a-divider>
            <a-form-item name="shift_id" :rules="[{ required: true, message: 'សូមជ្រើសរើសវេនសិក្សា' }]">
                <div class="shift-grid">
                    <a-radio-group v-model:value="form.shift_id" class="w-full">
                        <a-row :gutter="[16, 16]">
                            <a-col v-for="item in dropdowns.shifts" :key="item.id" :xs="12" :sm="8" :md="6">
                                <a-radio :value="item.id" class="shift-card-wrapper">
                                    <div class="shift-card" :class="{ 'active': form.shift_id === item.id }">
                                        <div class="shift-name">{{ item.name }}</div>
                                        <div class="shift-time text-xs opacity-60">{{ item.name_kh || '' }}</div>
                                    </div>
                                </a-radio>
                            </a-col>
                        </a-row>
                    </a-radio-group>
                </div>
            </a-form-item>

            <a-divider style="border-color: #7cb305" dashed>ជំនាញ និងកម្រិតសិក្សា (Major & Degree)</a-divider>

            <div class="degree-tabs-container">
                <a-tabs v-model:activeKey="localSelectedDegreeId" type="card">
                    <a-tab-pane v-for="group in groupedCurriculums" :key="group.id" :tab="group.name">
                        <div class="major-grid mt-4">
                            <a-radio-group v-model:value="form.curriculum_id" class="w-full">
                                <a-row :gutter="[16, 16]">
                                    <a-col v-for="item in group.items" :key="item.id" :xs="24" :md="12">
                                        <a-radio :value="item.id" class="major-card-wrapper" :disabled="item.max_students <= 0">
                                            <div class="major-card" :class="{ 'active': form.curriculum_id === item.id, 'disabled': item.max_students <= 0 }">
                                                <div class="major-info">
                                                    <div class="major-label">ជំនាញ៖</div>
                                                    <div class="major-name">{{ item.major_degree_level?.major?.name }}</div>
                                                    <div class="academic-year-text">ឆ្នាំសិក្សា៖ {{ item.academic_year?.name }}</div>
                                                </div>
                                                <div class="price-section">
                                                    <div class="price-label">តម្លៃសិក្សា៖</div>
                                                    <div v-if="parseFloat(item.discount_value) > 0" class="original-price">
                                                        ${{ parseFloat(item.tuition_fee).toFixed(2) }}
                                                    </div>
                                                    <div class="final-price text-green-600 font-bold text-xl">
                                                        ${{ (item.discount_type === 'percent' 
                                                            ? (item.tuition_fee - (item.tuition_fee * item.discount_value / 100))
                                                            : (item.tuition_fee - item.discount_value)
                                                        ).toFixed(2) }}
                                                    </div>
                                                    <a-tag v-if="parseFloat(item.discount_value) > 0" color="red" class="discount-tag">
                                                        -{{ item.discount_value }}{{ item.discount_type === 'percent' ? '%' : '$' }}
                                                    </a-tag>
                                                </div>
                                            </div>
                                        </a-radio>
                                    </a-col>
                                </a-row>
                            </a-radio-group>
                        </div>
                    </a-tab-pane>
                </a-tabs>
            </div>
            
        </a-card>
    </a-col>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
    form: {
        type: Object,
        required: true
    },
    dropdowns: {
        type: Object,
        default: () => ({ shifts: [], curriculums: [], majors: [], academic_years: [] })
    },
    selectedDegreeId: {
        type: [Number, String],
        default: null
    },
    groupedCurriculums: {
        type: Array,
        required: true
    }
})

const emit = defineEmits(['update:selectedDegreeId'])

const localSelectedDegreeId = computed({
    get: () => props.selectedDegreeId,
    set: (val) => emit('update:selectedDegreeId', val)
})

</script>

<style scoped>
/* 🎨 New UX Enhancements */
.shift-grid, .major-grid {
    width: 100%;
}

:deep(.shift-card-wrapper), :deep(.major-card-wrapper) {
    display: flex;
    width: 100%;
    margin-right: 0 !important;
}

:deep(.shift-card-wrapper .ant-radio), :deep(.major-card-wrapper .ant-radio) {
    display: none;
}

:deep(.ant-radio-wrapper) {
    padding: 0;
    margin: 0;
}

.shift-card, .major-card {
    width: 100%;
    padding: 16px;
    border: 2px solid #f1f5f9;
    border-radius: 12px;
    background: white;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
    display: flex;
    flex-direction: column;
    height: 100%;
}

.shift-card:hover, .major-card:hover:not(.disabled) {
    border-color: #7cb305;
    background: #f7fee7;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(124, 179, 5, 0.1);
}

.shift-card.active, .major-card.active {
    border-color: #7cb305;
    background: #f7fee7;
    box-shadow: 0 0 0 4px rgba(124, 179, 5, 0.1);
}

.shift-name {
    font-weight: 700;
    font-size: 16px;
    color: #1e293b;
    margin-bottom: 4px;
}

.major-card {
    flex-direction: row;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
}

.major-info {
    flex: 1;
}

.major-label {
    font-size: 12px;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.major-name {
    font-weight: 700;
    font-size: 18px;
    color: #0f172a;
    margin: 4px 0;
}

.academic-year-text {
    font-size: 13px;
    color: #64748b;
}

.price-section {
    text-align: right;
    min-width: 120px;
}

.price-label {
    font-size: 11px;
    color: #64748b;
}

.original-price {
    font-size: 12px;
    text-decoration: line-through;
    color: #94a3b8;
}

.discount-tag {
    margin-top: 4px;
    border-radius: 4px;
    font-weight: 600;
}

.major-card.disabled {
    opacity: 0.5;
    cursor: not-allowed;
    background: #f8fafc;
}

:deep(.ant-tabs-nav-list) {
    width: 100%;
}

:deep(.ant-tabs-tab) {
    flex: 1;
    text-align: center;
    justify-content: center;
    font-weight: 600;
    border-radius: 8px 8px 0 0 !important;
}

:deep(.ant-tabs-tab-active) {
    background: #f7fee7 !important;
}
</style>
