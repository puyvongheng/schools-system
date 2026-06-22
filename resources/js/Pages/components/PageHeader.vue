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
            <div
                class="flex items-center w-full relative"
                :class="[ !screens.lg ? 'justify-start gap-2' : 'justify-start gap-2' ]"
            >
                <div v-if="!screens.lg">
                    <BtnBack style="margin-right: 5px;"/>
                </div>
                <a-typography-title :level="5" class="header-title-primary" style="margin: 0; white-space: nowrap;">
                    <slot name="title">{{ title }}</slot>
                </a-typography-title>
            </div>
        </template>
        <template #subTitle v-if="$slots.subTitle || subTitle">
            <slot name="subTitle">{{ subTitle }}</slot>
        </template>
        <template #extra v-if="$slots.extra">
            <a-space :size="[8,8]" wrap class="responsive-space">
                <slot name="extra" />
                <BtnBack v-if="screens.lg" />
            </a-space>
        </template>
    </a-page-header>
</template>

<script setup>
import { Head } from '@inertiajs/vue3'
import BtnBack from './buttons/BtnBack.vue'
import { Grid } from 'ant-design-vue'

const { useBreakpoint } = Grid
const screens = useBreakpoint()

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

/* 💡 ប្តូរពី 576px ទៅ 992px ដើម្បីគ្របដណ្តប់ទាំងទូរស័ព្ទ និង Tablet */
@media (max-width: 992px) {
    .responsive-header :deep(.ant-page-header-heading) {
        flex-direction: column !important;
        align-items: flex-start !important;
        gap: 12px;
    }
    .responsive-header :deep(.ant-page-header-heading-left) {
        width: 100%;
    }
    .responsive-header :deep(.ant-page-header-heading-extra) {
        margin-inline-start: 0 !important;
        margin-top: 8px;
        width: 100%;
    }
    .responsive-space {
        width: 100%;
        display: flex;
        flex-wrap: wrap;
    }
}
</style>