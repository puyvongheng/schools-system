<template>
    <a-form-item :label="label">
        <a-date-picker v-model:value="model" style="width: 100%" :placeholder="placeholder" :disabled="disabled" />
    </a-form-item>
</template>

<script setup>
    import { computed } from 'vue'

    const props = defineProps({
        label: String,
        modelValue: [String, Date],
        placeholder: String,
        disabled: Boolean
    })

    const emit = defineEmits(['update:modelValue'])
    const model = computed({
        get: () => props.modelValue,
        set: val => emit('update:modelValue', val)
    })
</script>






