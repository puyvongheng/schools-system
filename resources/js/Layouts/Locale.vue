<template>
  <!-- Desktop only -->
    <input v-if="!isMobile"
      type="checkbox"
      id="toggle-locale"
      v-model="isKhmer"
      class="hidden-checkbox"
    />

    <label for="toggle-locale" class="switch-track">
      <!-- Floating 3D Button -->
      <div class="switch-button">
        <!-- EN -->
        <span class="icon icon-en">EN</span>

        <!-- KM -->
        <span class="icon icon-km">ខ្មែរ</span>
      </div>
    </label>
</template>

<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

/* ---------------------------
   i18n
--------------------------- */
const { locale } = useI18n()

// Initialize locale from localStorage (once)
locale.value = localStorage.getItem('app-locale') || locale.value

/* ---------------------------
   Desktop detection
   (replace with your real logic)
--------------------------- */
const isMobile = false

/* ---------------------------
   Switch ↔ Locale binding
--------------------------- */
const isKhmer = computed({
  get: () => locale.value === 'km',
  set: (checked) => {
    const lang = checked ? 'km' : 'en'
    locale.value = lang
    localStorage.setItem('app-locale', lang)
  }
})
</script>

<style scoped>
/* Container */

.switch-container {
  display: inline-block;
  vertical-align: center;
  background-color: #16a34a;
  

}

/* Hide native checkbox */
.hidden-checkbox {
  display: none;
}


/* Track */
.switch-track {
  width: 32px;
  height: 32px;
  background: #e0e5ec;
  border-radius: 100px;
  cursor: pointer;
  position: relative;

  transition: background 0.4s ease;
  box-shadow:
    inset 3px 3px 7px rgba(163, 177, 198, 0.6),
    inset -3px -3px 7px rgba(255, 255, 255, 0.5);
}

/* Floating Button */
.switch-button {
  width: 26px;
  height: 26px;
  background: linear-gradient(145deg, #ffffff, #dcdcdc);
  border-radius: 50%;
  position: absolute;
  top: 3px;
  left: 3px;
  box-shadow:
    2px 2px 5px rgba(0, 0, 0, 0.2),
    -1px -1px 3px rgba(255, 255, 255, 0.8);
  transition: all 0.4s cubic-bezier(0.68, -0.55, 0.27, 1.55);
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Text Icons */
.icon {
  position: absolute;
  font-size: 11px;
  font-weight: 700;
  transition: all 0.4s ease;
}

/* EN default */
.icon-en {
  opacity: 1;
  transform: scale(1);
  color: #2563eb;
}

/* KM hidden */
.icon-km {
  opacity: 0;
  transform: scale(0);
  color: #16a34a;
}

/* ---------------------------
   CHECKED (KM)
--------------------------- */
.hidden-checkbox:checked + .switch-track {
  box-shadow:
    inset 3px 3px 7px rgba(0, 0, 0, 0.5),
    inset -3px -3px 7px rgba(255, 255, 255, 0.1);
}

.hidden-checkbox:checked + .switch-track .switch-button {
  left: calc(100% - 29px);
  background: linear-gradient(145deg, #334155, #1e293b);
}

.hidden-checkbox:checked + .switch-track .icon-en {
  opacity: 0;
  transform: scale(0);
}

.hidden-checkbox:checked + .switch-track .icon-km {
  opacity: 1;
  transform: scale(1);
}

/* Press feedback */
.switch-track:active .switch-button {
  width: 30px;
}
</style>
