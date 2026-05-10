<template>
  <a-menu-item class="!rounded-xl !m-1">
    <div class="flex justify-between items-center w-full">
      <div class="flex items-center gap-3">
        <UserMenuIcon :gradient="gradient" :icon-name="iconName" :image-src="imageSrc" />
        <span class="text-sm font-medium">{{ title }}</span>
      </div>
      <slot name="trailing">
        <CheckOutlined v-if="active" class="text-primary" />
      </slot>
    </div>
  </a-menu-item>
</template>

<script setup>
import { CheckOutlined } from "@ant-design/icons-vue"
import UserMenuIcon from './UserMenuIcon.vue'

defineProps({
  title: String,
  gradient: String, // e.g. "bg-gradient-to-br from-blue-400 to-blue-600"
  iconName: [Object, Function, String],
  imageSrc: String,
  active: Boolean
})
</script>






