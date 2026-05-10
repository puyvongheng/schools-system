<template>
    <Head :title="title" v-if="title" />
    <a-page-header
        class="responsive-header"
        style="padding: 0 0 24px 0;"
    >
        <template #breadcrumb v-if="$slots.breadcrumb">
            <slot name="breadcrumb" />
        </template>
        <template #title v-if="$slots.title || title">
            <slot name="title">{{ title }}</slot>
        </template>
        <template #subTitle v-if="$slots.subTitle || subTitle">
            <slot name="subTitle">{{ subTitle }}</slot>
        </template>
        <template #extra v-if="$slots.extra">
            <a-space :size="[8,8]" wrap>
                <slot name="extra" />
            </a-space>
        </template>
    </a-page-header>
</template>

<script setup>
import { Head } from '@inertiajs/vue3'

defineProps({
    title: {
        type: String,
        default: ''
    },
    subTitle: {
        type: String,
        default: ''
    }
})
</script>

<style scoped>
@media (max-width: 576px) {
    .responsive-header :deep(.ant-page-header-heading) {
        flex-direction: column;
        align-items: flex-start;
    }
    .responsive-header :deep(.ant-page-header-heading-extra) {
        margin-top: 16px;
        width: 100%;
    }
    .responsive-header :deep(.ant-page-header-heading-extra .ant-space) {
        width: 100%;
    }
}
</style>






