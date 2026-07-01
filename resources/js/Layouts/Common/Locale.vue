<template>
  <!-- Desktop only -->
  <input v-if="!isMobile"
    type="checkbox"
    id="toggle-locale"
    :checked="isKhmer"
    :disabled="isPending"
    @change="(e) => toggleLocale(e.target.checked)"
    class="hidden"
  />

  <label for="toggle-locale" 
    class="w-8 h-8 rounded-full relative transition-colors duration-400 block"
    :class="{ 'opacity-50 cursor-not-allowed pointer-events-none': isPending, 'cursor-pointer': !isPending }"
  >
    <!-- Floating 3D Button -->
    <div class="w-[26px] h-[26px] rounded-full absolute top-[3px] left-[3px] transition-all duration-300 ease-out flex items-center justify-center overflow-hidden shadow-md hover:scale-110 hover:shadow-lg active:scale-95">
      <transition name="flag-fade" mode="out-in">
        <!-- EN -->
        <img v-if="!isKhmer" src="/img/icons/United-kingdom-circle-flag.webp" 
             class="w-full h-full rounded-full object-cover" alt="English" key="en" />

        <!-- KM -->
        <img v-else src="/img/icons/cambodia-circle-flag.webp" 
             class="w-full h-full rounded-full object-cover" alt="Khmer" key="km" />
      </transition>
    </div>
  </label>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useI18n } from 'vue-i18n'

const { locale } = useI18n()

// Initialize locale from localStorage (once)
locale.value = localStorage.getItem('app-locale') || locale.value

const isMobile = false
const isPending = ref(false)

const isKhmer = computed({
  get: () => locale.value === 'km',
  set: (checked) => {
    const lang = checked ? 'km' : 'en'
    locale.value = lang
    localStorage.setItem('app-locale', lang)
  }
})

// Toggle function with 600ms throttling to prevent rapid clicking / page freezing
const toggleLocale = async (checked) => {
  if (isPending.value) return
  isPending.value = true
  try {
    isKhmer.value = checked
  } catch (err) {
    console.error(err)
  } finally {
    setTimeout(() => {
      isPending.value = false
    }, 600)
  }
}
</script>

<style scoped>
.flag-fade-enter-active,
.flag-fade-leave-active {
  transition: all 0.3s ease;
}

.flag-fade-enter-from,
.flag-fade-leave-to {
  opacity: 0;
  transform: scale(0.5);
}
</style>
