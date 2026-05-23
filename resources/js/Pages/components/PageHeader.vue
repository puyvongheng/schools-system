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
  style="
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    width: 100%;
  "
>
  <!-- Back Button -->
  <div
    v-if="!screens.md"
 
  >
    <BtnBack  style="margin-right: 5px;"/>
  </div>

  <!-- Title -->
  <a-typography-title :level="5" class="header-title-primary" style="margin: 0;">
    <slot name="title">{{ title }}</slot>
  </a-typography-title>


</div>



        </template>
        <template #subTitle v-if="$slots.subTitle || subTitle">
            <slot name="subTitle">{{ subTitle }}</slot>
        </template>
        <template #extra v-if="$slots.extra">
            <a-space :size="[8,8]" wrap>

                   <template v-if="!screens.md">
        <!-- <BtnBack /> -->
        <slot name="extra" />
      </template>

      <!-- Desktop -->
      <template v-else>
        <slot name="extra" />
        <BtnBack />
      </template>
      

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
/* បង្ខំឲ្យអក្សរ Title ចេញពណ៌ Primary របស់ Ant Design */
.header-title-text {
    color: var(--ant-primary-color, #1677ff); /* ប្រើ CSS Variable របស់ Ant Design ជំនាន់ថ្មី */
    font-weight: 600;
}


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






