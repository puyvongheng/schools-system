// resources/js/theme/store/customTheme.js
import { reactive, watch } from 'vue';
// User-customizable theme variables expanded for geometry and spacing
export const customTheme = reactive({
  // Typography
  fontSize: 12,
  fontFamily: "'Kantumruy Pro', 'Kantumruy_Pro', sans-serif",
  borderRadius: 16,
  paddingLG: 24, // Base vertical/horizontal spacing for large screens
  marginMD: 16,  // Base margin between components
  wireframe: false,
});

// Watch and persist in localStorage
watch(
  customTheme,
  (val) => {
    localStorage.setItem('customTheme', JSON.stringify(val));
    if (typeof document !== 'undefined') {
      document.documentElement.style.setProperty('--font-family', val.fontFamily);
    }
  },
  { deep: true }
);

// Load saved theme from localStorage on initialization
const savedTheme = localStorage.getItem('customTheme');
if (savedTheme) {
  const parsed = JSON.parse(savedTheme);
  Object.keys(parsed).forEach((key) => {
    if (customTheme.hasOwnProperty(key)) {
      customTheme[key] = parsed[key];
    }
  });
}

// Apply on initial load if document is defined
if (typeof document !== 'undefined') {
  document.documentElement.style.setProperty('--font-family', customTheme.fontFamily);
}


// Reset function
export async function resetCustomTheme() {
  customTheme.fontSize = 12;
  customTheme.borderRadius = 10;
  customTheme.paddingLG = 24;
  customTheme.marginMD = 16;
  customTheme.fontFamily = "'Kantumruy Pro', 'Kantumruy_Pro', sans-serif";
}
