<template>
    <div class="avatar-table-wrapper">
        <a-image v-if="avatar" 
            :src="`/storage/${avatar}`"
            :preview="{
                src: `/storage/${avatar}`
            }" 
            :width="size" :height="size" 
            :style="{ borderRadius: borderRadius, objectFit: 'cover', aspectRatio: '1/1' }"
        >
            <template #placeholder>
                <a-avatar :size="size" :shape="shape">
                    <template #icon>
                        {{ firstName?.charAt(0) || fallbackChar }}
                    </template>
                </a-avatar>
            </template>
        </a-image>

        <a-avatar v-else 
            :size="size" 
            :shape="shape"
        >
            <template #icon>
                {{ firstName?.charAt(0) || fallbackChar }}
            </template>
        </a-avatar>
    </div>
</template>

<script setup>
defineProps({
    avatar: {
        type: String,
        default: null
    },
    firstName: {
        type: String,
        default: ''
    },
    size: {
        type: Number,
        default: 46
    },
    shape: {
        type: String,
        default: 'square'
    },
    borderRadius: {
        type: String,
        default: '30%'
    },
    fallbackChar: {
        type: String,
        default: 'U'
    }
})
</script>

<style scoped>
.avatar-table-wrapper {
    display: flex;
    align-items: center;
    justify-content: center;
}
</style>
