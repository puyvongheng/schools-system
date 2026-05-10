// resources/js/theme/store/customTheme.js
import { reactive, watch } from 'vue';

// User-customizable theme variables expanded for geometry and spacing
export const customTheme = reactive({
  colorPrimary: '#2d9bd9',

  // Typography
  fontSize: 12,
  fontFamily: "'Kantumruy Pro', 'Noto Sans Khmer', 'Khmer OS', sans-serif",
  // Geometry & Spacing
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

// Reset function
export function resetCustomTheme() {

  customTheme.fontSize = 12;
  customTheme.borderRadius = 16;
  customTheme.paddingLG = 24;
  customTheme.marginMD = 16;
  customTheme.fontFamily = "'Kantumruy Pro', 'Noto Sans Khmer', 'Khmer OS', sans-serif";
}
