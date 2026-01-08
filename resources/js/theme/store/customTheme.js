// // resources/js/theme/store/customTheme.js
import { reactive, watch } from 'vue';

// User-customizable theme variables
export const customTheme = reactive({
    fontSize: 12,
    borderRadius: 16,
    fontFamily: "'Kantumruy Pro', 'Noto Sans Khmer', 'Khmer OS', sans-serif",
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

// Optional: function to reset theme
export function resetCustomTheme() {
  customTheme.colorPrimary = '#585B66FF';
  customTheme.fontSize = 12;
  customTheme.borderRadius = 16;
  customTheme.colorBgLayout = '#212121';
  customTheme.fontFamily = "'Kantumruy Pro', 'Noto Sans Khmer', 'Khmer OS', sans-serif";
}
//export = “ធ្វើឲ្យ variable ឬ function សាធារណៈ ដើម្បីឯកសារផ្សេង import ប្រើបាន។”
//reactive = “ធ្វើឲ្យ object នេះ មាន reactive ដូច្នេះ components Vue auto-update ពេលវាប្រែប្រាស់។”