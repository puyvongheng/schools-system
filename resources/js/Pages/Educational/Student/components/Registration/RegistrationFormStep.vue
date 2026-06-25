<template>
<a-form layout="vertical">
  <a-row :gutter="[12, 12]">
    
    <!-- Academic Year -->
    <a-col :xs="24" :sm="24" :md="12">
      <a-form-item label="Academic Year (ឆ្នាំសិក្សា)">
        <a-select
          v-model:value="modelValue.academic_year_id"
          placeholder="ជ្រើសរើស"
        >
          <a-select-option
            v-for="ay in academicYears"
            :key="ay.id"
            :value="ay.id"
          >
            {{ ay.name }}
          </a-select-option>
        </a-select>
      </a-form-item>
    </a-col>

    <!-- Program -->
    <a-col :xs="24" :sm="24" :md="12">
      <a-form-item label="Program (ជំនាញ + កម្រិត)">
        <a-select
          v-model:value="modelValue.major_degree_level_id"
          placeholder="ជ្រើសរើស"
          show-search
        >
          <a-select-option
            v-for="mdl in majorDegreeLevels"
            :key="mdl.id"
            :value="mdl.id"
          >
            {{ mdl.major?.name }} - {{ mdl.degree_level?.name }}
          </a-select-option>
        </a-select>
      </a-form-item>
    </a-col>

    <!-- Year Level -->
    <a-col :xs="24" :sm="24" :md="12">
      <a-form-item label="Year Level (ឆ្នាំទី)">
        <a-input-number
          v-model:value="modelValue.year_level"
          :min="1"
          style="width: 100%"
        />
      </a-form-item>
    </a-col>

  </a-row>

  <div class="text-right mt-4">
      <a-button type="primary" size="large" @click="$emit('submit')" :loading="loading" :disabled="!modelValue.academic_year_id || !modelValue.major_degree_level_id">
          <template #icon><SaveOutlined /></template>
          រក្សាទុកការចុះឈ្មោះ
      </a-button>
  </div>
</a-form>
</template>

<script setup>
import { SaveOutlined } from '@ant-design/icons-vue'

const props = defineProps({
    modelValue: { type: Object, required: true },
    academicYears: { type: Array, default: () => [] },
    majorDegreeLevels: { type: Array, default: () => [] },
    loading: { type: Boolean, default: false }
})

const emit = defineEmits(['submit'])
</script>
