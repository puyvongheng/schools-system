<script setup>
    import { computed } from 'vue'

    const props = defineProps({
        label: String,
        modelValue: [String, Number, Array],
        data: {
            type: [Array, Object],
            default: () => []
        },
        keyField: {
            type: String,
            default: 'id'
        },
        valueField: {
            type: String,
            default: 'id'
        },
        textField: {
            type: String,
            default: 'name'
        },
        // 🆕 Add this ↓↓↓
        customText: {
            type: String,
            default: null // e.g. "id - name (updated_at)"
        },
        placeholder: String,
        disabled: Boolean,
        error: String,
        loading: Boolean,
        allowClear: {
            type: Boolean,
            default: true
        },
        showSearch: {
            type: Boolean,
            default: true
        },
        filterOption: {
            type: [Boolean, Function],
            default: (input, option) => {
                if (typeof input !== 'string') return true
                const text = option?.label ?? option?.name ?? ''
                return text.toString().toLowerCase().includes(input.toLowerCase())
            }
        },
        mode: String,
        size: {
            type: String,
            default: 'middle'
        },
        dropdownMatchSelectWidth: {
            type: Boolean,
            default: true
        },
        maxTagCount: {
            type: [Number, String],
            default: 'responsive'
        }
    })

    const emit = defineEmits(['update:modelValue', 'change'])

    const model = computed({
        get: () => props.modelValue,
        set: (val) => emit('update:modelValue', val)
    })


    // 🧠 Auto-format label using customText or textField
    const safeOptions = computed(() => {
        const raw = Array.isArray(props.data)
            ? props.data
            : props.data && typeof props.data === 'object'
                ? [props.data]
                : []

        return raw.map((item, index) => {
            const value =
                item[props.valueField] ?? item.value ?? item.id ?? index

            let label = item[props.textField] ?? item.name ?? item.label ?? ''

            // 🧩 If customText is provided, interpolate the fields
            if (props.customText) {
                label = props.customText
                    .replace(/\b(\w+)\b/g, (key) => {
                        return item[key] !== undefined ? item[key] : key
                    })
            }

            return { label, value }
        })
    })

    // ✅ Khmer-safe filter function
    const filterOptionFn = (input, option) => {
        if (typeof input !== 'string') return true
        const inputText = input.trim().normalize('NFC')
        const labelText = (option?.label ?? '').trim().normalize('NFC')
        return labelText.includes(inputText)
    }


    const onChange = (val) => emit('change', val)
</script>
<template>
    <a-form-item :label="label" :validate-status="error ? 'error' : ''" :help="error">
        <a-select v-model:value="model" :options="safeOptions" :placeholder="placeholder" :disabled="disabled"
            :loading="loading" :allow-clear="allowClear" :show-search="showSearch" :filter-option="filterOptionFn"
            :mode="mode" :size="size" :dropdown-match-select-width="dropdownMatchSelectWidth"
            :max-tag-count="maxTagCount" @change="onChange" />
    </a-form-item>
</template>





