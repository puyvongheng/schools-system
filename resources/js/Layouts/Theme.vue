<template>
  <!-- Only show on desktop as per your logic -->
    <input v-if="!isMobile"
      type="checkbox" 
      id="toggle-theme" 
      :checked="isDarkMode" 
      @change="(e) => toggleTheme(e.target.checked)"
      class="hidden-checkbox"
    />
    <label for="toggle-theme" class="switch-track">
      <!-- The 3D Floating Button -->
      <div class="switch-button">
        <!-- Sun Icon (Visible in Light Mode) -->
        <svg class="icon icon-sun" viewBox="0 0 24 24">
          <circle cx="12" cy="12" r="5" fill="currentColor"/>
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

        <!-- Moon Icon (Visible in Dark Mode) -->
        <svg class="icon icon-moon" viewBox="0 0 24 24">
          <path fill="currentColor" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
        </svg>
      </div>
    </label>
</template>

<script setup>
import { useI18n } from 'vue-i18n';
import { isDarkMode } from '../theme/store/theme';

// i18n
const { t } = useI18n();

// Your existing toggle logic
const toggleTheme = (checked) => {
  isDarkMode.value = checked;
};

// Mock isMobile (replace with your actual reactive variable)
const isMobile = false; 
</script>

<style scoped>
/* 1. Container Setup */
.switch-container {
  display: inline-block;
  vertical-align: middle;
    background-color: #a34016;

}

/* 2. Hide the default checkbox input */
.hidden-checkbox {
  display: none;
}

/* 3. The Track (Background) */
.switch-track {
  display: block;
  width: 32px;
  height: 32px;
  background: #e0e5ec; /* Neumorphic Light Grey */
  border-radius: 100px;
  cursor: pointer;
  position: relative;
  transition: background 0.4s ease;
  
  /* 3D Inner Shadow (The "Groove") */
  box-shadow: 
    inset 3px 3px 7px rgba(163, 177, 198, 0.6), 
    inset -3px -3px 7px rgba(255, 255, 255, 0.5);
}

/* 4. The Button (The Floating Sphere) */
.switch-button {
  width: 26px;
  height: 26px;
  background: linear-gradient(145deg, #ffffff, #dcdcdc);
  border-radius: 50%;
  position: absolute;
  top: 3px;
  left: 3px;
  
  /* 3D Drop Shadow (The "Float") */
  box-shadow: 
    2px 2px 5px rgba(0, 0, 0, 0.2),
    -1px -1px 3px rgba(255, 255, 255, 0.8);
    
  transition: all 0.4s cubic-bezier(0.68, -0.55, 0.27, 1.55); /* Bouncy spring effect */
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 10;
}

/* 5. Icon Styling */
.icon {
  width: 14px;
  height: 14px;
  position: absolute;
  transition: all 0.4s ease;
}

/* Light Mode Styling (Default) */
.icon-sun {
  opacity: 1;
  transform: scale(1) rotate(0deg);
  color: #f59e0b; /* Golden Orange */
  filter: drop-shadow(0 1px 2px rgba(245, 158, 11, 0.3));
}

.icon-moon {
  opacity: 0;
  transform: scale(0) rotate(-90deg);
  color: #6366f1; /* Indigo */
}

/* -----------------------------
   DARK MODE STATE (:checked) 
   ----------------------------- */

/* Change Track Color */
.hidden-checkbox:checked + .switch-track {
  background: #1e293b; /* Dark Slate */
  box-shadow: 
    inset 3px 3px 7px rgba(0, 0, 0, 0.5), 
    inset -3px -3px 7px rgba(255, 255, 255, 0.1);
}

/* Move Button */
.hidden-checkbox:checked + .switch-track .switch-button {
  left: calc(100% - 29px); /* Move to right */
  background: linear-gradient(145deg, #334155, #1e293b);
  box-shadow: 
    2px 2px 5px rgba(0, 0, 0, 0.4),
    -1px -1px 2px rgba(255, 255, 255, 0.1);
}

/* Animate Icons */
.hidden-checkbox:checked + .switch-track .icon-sun {
  opacity: 0;
  transform: scale(0) rotate(90deg);
}

.hidden-checkbox:checked + .switch-track .icon-moon {
  opacity: 1;
  transform: scale(1) rotate(0deg);
  color: #fbbf24; /* Moon Glow Yellow */
  filter: drop-shadow(0 0 4px rgba(251, 191, 36, 0.5));
}

/* Hover Effect (Interaction) */
.switch-track:active .switch-button {
  width: 30px; /* Slight stretch on press */
}

</style>