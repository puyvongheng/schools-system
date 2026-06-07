// resources/js/theme/store/theme.js
import { ref, computed, watch, onMounted } from 'vue';
//json token
import lightTheme from '../antd-theme-light.json';
import darkTheme from '../antd-theme-dark.json';

import { theme as antdTheme } from 'ant-design-vue';
import { customTheme } from './customTheme'; // new file

// Setup Multi-Window Sync Channel
const syncChannel = new BroadcastChannel('app_state_sync');

// Initialize dark mode from localStorage BEFORE component renders
const initDarkMode = () => {
  if (typeof window === 'undefined') return false;
  const saved = localStorage.getItem('darkMode');
  const isDark = saved === 'true';
  // Apply immediately to prevent flash
  applyDarkMode(isDark);
  return isDark;
};

const applyDarkMode = (isDark) => {
  if (typeof window === 'undefined') return;
  if (isDark) {
    document.documentElement.classList.add('dark');
    document.documentElement.setAttribute('data-bs-theme', 'dark');
  } else {
    document.documentElement.classList.remove('dark');
    document.documentElement.setAttribute('data-bs-theme', 'light');
  }
};

// load initial value from localStorage or default to false
export const isDarkMode = ref(initDarkMode());


// Listen for changes from other tabs
syncChannel.onmessage = (event) => {
  if (event.data.type === 'THEME_CHANGE') {
    isDarkMode.value = event.data.payload;
  }
};

export const ant_them = computed(() => {
  const baseTheme = isDarkMode.value ? darkTheme : lightTheme;
  return {
    ...baseTheme,

    token: {
      ...baseTheme.token,
      ...customTheme
    },
    algorithm: isDarkMode.value ?
      [antdTheme.darkAlgorithm,
      antdTheme.compactAlgorithm
      ] :
      [antdTheme.defaultAlgorithm,
      antdTheme.compactAlgorithm
      ]
  };

});



// ---------------------------
// Default props for components
// ---------------------------
export const componentDefaults = {
  Button: { size: 'middle', },
  Input: { size: 'middle' },



  Table: {
    size: 'small',
    bordered: true,
    pagination: { pageSize: 10 },
    headerCellStyle: {
      backgroundColor: '#8c63ff',
      color: '#fff',
      fontWeight: 'bold'
    },
  },
  // Add more component defaults if needed
};

export const componentSize = {
  Button: 'middle',     // small | middle | large
  Input: 'middle',
  Select: 'middle',
  Table: 'small',
};



watch(isDarkMode, (val) => {
  localStorage.setItem('darkMode', val);
  applyDarkMode(val);
  
  // Trigger CSS variable updates for Tailwind
  document.documentElement.style.colorScheme = val ? 'dark' : 'light';
  
  // Force a repaint to ensure Tailwind utilities respond
  document.documentElement.offsetHeight;

  // Broadcast to other tabs
  syncChannel.postMessage({ type: 'THEME_CHANGE', payload: val });
}, { immediate: false });


