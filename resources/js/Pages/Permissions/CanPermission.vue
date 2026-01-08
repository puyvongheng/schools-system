<template>
    <slot v-if="hasPermission"></slot>
</template>

<script setup>
    import { usePermission } from '@/Pages/Permissions/usePermission' // import composable


const props = defineProps({
    can: {
        type: [String, Array],
        required: true
    }
})
const { hasPermission: checkUserPermission } = usePermission()
const hasPermission = checkUserPermission(props.can)
console.log('Has permission?', hasPermission)
</script>
