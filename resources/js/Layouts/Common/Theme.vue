<template>
  <!-- Desktop only -->
  <input
    v-if="!isMobile"
    type="checkbox"
    id="toggle-theme"
    class="hidden"
    :checked="isDarkMode"
    @change="toggleTheme($event.target.checked)"
  />

  <label
    for="toggle-theme"
    class="relative block w-8 h-8 rounded-full cursor-pointer transition-colors duration-300"
    :class="{ 'opacity-50 cursor-not-allowed': isMobile }"
    :title="isDarkMode ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
  >
    <!-- floating knob -->
    <div
      class="absolute top-[3px] left-[3px]
             w-[26px] h-[26px] rounded-full
             flex items-center justify-center
             transition-all duration-300 ease-out
             dark:bg-white  bg-white
              shadow-md   "
      :class="isDarkMode ? 'translate-x-[0px]' : 'translate-x-0'"
    >
      <!-- SUN -->
      <svg
        viewBox="0 0 24 24"
        class="absolute w-5 h-5 transition-all 
               text-amber-500
               dark:opacity-0 dark:scale-0 dark:rotate-90
               opacity-100 scale-100 rotate-0"
      >
        <circle cx="12" cy="12" r="5" fill="currentColor" />
        <g stroke="currentColor" stroke-width="2" stroke-linecap="round">
          <line x1="12" y1="1" x2="12" y2="4" />
          <line x1="12" y1="20" x2="12" y2="23" />
          <line x1="4.22" y1="4.22" x2="6.34" y2="6.34" />
          <line x1="17.66" y1="17.66" x2="19.78" y2="19.78" />
          <line x1="1" y1="12" x2="4" y2="12" />
          <line x1="20" y1="12" x2="23" y2="12" />
          <line x1="4.22" y1="19.78" x2="6.34" y2="17.66" />
          <line x1="17.66" y1="6.34" x2="19.78" y2="4.22" />
        </g>
      </svg>

      <!-- MOON -->
      <svg
        viewBox="0 0 24 24"
        class="absolute w-5 h-5 transition-all
               text-indigo-400
               dark:opacity-100 dark:scale-100 dark:rotate-0
               opacity-0 scale-0 -rotate-90"
      >
        <path
          fill="currentColor"
          d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"
        />
      </svg>
    </div>
  </label>
</template>

<script setup>
import { isDarkMode } from '../../theme/store/theme'
import { ref, onMounted, onBeforeUnmount } from 'vue'

const isMobile = ref(false)

const handleResize = () => {
  isMobile.value = window.innerWidth < 768
}

onMounted(() => {
  handleResize()
  window.addEventListener('resize', handleResize)
})

onBeforeUnmount(() => {
  window.removeEventListener('resize', handleResize)
})

const toggleTheme = (checked) => {
  isDarkMode.value = checked
}
</script>





