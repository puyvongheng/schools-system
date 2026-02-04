<script setup>
import { Link } from '@inertiajs/vue3'

defineProps({
  href: {
    type: String,
    required: true,
  },
  iconHtml: {
    type: String,
    default: null,
  },
  iconStyle: {
    type: Object,
    default: () => ({}),
  },
})
</script>

<template>
  <!-- key / attrs fall through automatically -->
  <a-menu-item>
    <template #icon>
      <span class="menu-icon" :style="iconStyle">
        <!-- SVG string icon -->
        <span v-if="iconHtml" class="icon-inner">
          <span v-html="iconHtml" class="icon-svg" />
        </span>
        <!-- Ant Design icon slot -->
        <span v-else class="icon-inner">
          <slot name="icon" />
        </span>
      </span>
    </template>

    <Link :href="href">
      <slot />
    </Link>
  </a-menu-item>
</template>

<style scoped>
/* remove underline from inertia link inside menu */
.ant-menu a {
  text-decoration: none !important;
}

/* OUTER ICON BOX */
.menu-icon {
  width: 30px;
  height: 30px;
  border-radius: 8px;

  display: flex;
  align-items: center;
  justify-content: center;

  background: linear-gradient(135deg, #eef2ff, rgb(224, 231, 255));
  line-height: 1; /* IMPORTANT: kills vertical drift */
}

/* CENTER EVERYTHING INSIDE */
.icon-inner {
  width: 100%;
  height: 100%;

  display: flex;
  align-items: center;
  justify-content: center;
}

/* SVG WRAPPER */
.icon-svg {
  width: 18px;
  height: 18px;

  display: flex;
  align-items: center;
  justify-content: center;
}

/* THE ACTUAL SVG */
.icon-svg svg {
  width: 18px;
  height: 18px;
  display: block; /* CRITICAL: removes baseline alignment */
}
</style>
