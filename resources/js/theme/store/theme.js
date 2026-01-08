// resources/js/theme/store/theme.js
import { ref, computed, watch } from 'vue';
//json token
import lightTheme from '../antd-theme-light.json';
import darkTheme from '../antd-theme-dark.json';

import { theme as antdTheme } from 'ant-design-vue';
import { customTheme } from './customTheme'; // new file

// load initial value from localStorage or default to false
export const isDarkMode = ref(localStorage.getItem('darkMode') === 'true');

export const ant_them = computed(() => {
  const baseTheme = isDarkMode.value ? darkTheme : lightTheme;
  return {
    ...baseTheme,
    token: {
      ...baseTheme.token, 
      ...customTheme     
    },
    algorithm: isDarkMode.value
      ? [antdTheme.darkAlgorithm, antdTheme.compactAlgorithm]
      : [antdTheme.defaultAlgorithm, antdTheme.compactAlgorithm]
  };

});



// ---------------------------
// Default props for components
// ---------------------------
export const componentDefaults = {
  Button: { size: 'middle', shape: 'round' },
  Input: { size: 'middle' },

  Menu: {
    selectable: true,       // menu items can be selected
    mode: 'inline',          // horizontal | vertical | inline
    inlineCollapsed: false,  // collapse submenu inline
    overflowedIndicator: '⋯', // show dots when overflowed
  },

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
});


