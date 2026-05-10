<template>
    <a-form-item :label="label" :validate-status="error ? 'error' : ''" :help="error">
        <a-input v-model:value="model" :placeholder="placeholder" :type="inputType" :disabled="disabled" />
    </a-form-item>
</template>

<script setup>
    import { computed } from 'vue'

    const props = defineProps({
        label: String,
        modelValue: [String, Number],
        placeholder: String,
        inputType: {
            type: String,
            default: 'text'
        },
        disabled: {
            type: Boolean,
            default: false
        },
        error: String
    })

    const emit = defineEmits(['update:modelValue'])
    const model = computed({
        get: () => props.modelValue,
        set: val => emit('update:modelValue', val)
    })
</script>






