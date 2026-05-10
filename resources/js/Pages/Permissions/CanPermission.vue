<template>
    
    <slot v-if="allowed"></slot>
</template>

<script setup>
    import { computed } from 'vue'
    import { usePermission } from '@/Pages/Permissions/usePermission'

    const props = defineProps({
        can: {
            type: [String, Array],
            default: null
        },
        role: {
            type: [String, Array],
            default: null
        }
    })

    const { hasPermission, hasRole } = usePermission()

    const allowed = computed(() => {
        if (props.can && hasPermission(props.can)) {
            return true
        }

        if (props.role && hasRole(props.role)) {
            return true
        }


        return false
    })


</script>






