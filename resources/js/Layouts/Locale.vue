<template>
  <!-- Desktop only -->
    <input v-if="!isMobile"
      type="checkbox"
      id="toggle-locale"
      :checked="isKhmer"
      @change="(e) => toggleLocale(e.target.checked)"
      class="hidden-checkbox"
    />

    <label for="toggle-locale" class="switch-track">
      <!-- Floating 3D Button -->
      <div class="switch-button shadow-md  ">
        <transition name="flag-fade" mode="out-in">
          <!-- EN -->
          <img v-if="!isKhmer" src="/img/icons/United-kingdom-circle-flag.webp" 
               class="flag-icon" alt="English" key="en" />

          <!-- KM -->
          <img v-else src="/img/icons/cambodia-circle-flag.webp" 
               class="flag-icon" alt="Khmer" key="km" />
        </transition>
      </div>
    </label>
</template>

<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

const { locale } = useI18n()

// Initialize locale from localStorage (once)
locale.value = localStorage.getItem('app-locale') || locale.value

const isMobile = false

const isKhmer = computed({
  get: () => locale.value === 'km',
  set: (checked) => {
    const lang = checked ? 'km' : 'en'
    locale.value = lang
    localStorage.setItem('app-locale', lang)
  }
})

// Toggle function
const toggleLocale = (checked) => {
  isKhmer.value = checked;
};
</script>

<style scoped>
/* Container */

/* Hide native checkbox */
.hidden-checkbox {
  display: none;
}

/* Track */
.switch-track {
  width: 32px;
  height: 32px;
  border-radius: 100px;
  cursor: pointer;
  position: relative;
  transition: background 0.4s ease;
}

/* Floating Button */
.switch-button {
  width: 26px;
  height: 26px;
  border-radius: 50%;
  position: absolute;
  top: 3px;
  left: 3px;
  transition: all 0.4s cubic-bezier(0.68, -0.55, 0.27, 1.55);
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Text Icons - No longer used, replaced with flags */
.flag-icon {
  width: 100%;
  height: 100%;
  border-radius: 50%;
  object-fit: cover;
}

.switch-button {
  transition: all 0.3s ease;
  overflow: hidden;
}

.switch-track:hover .switch-button {
  transform: scale(1.1);
  box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.switch-track:active .switch-button {
  transform: scale(0.95);
}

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
