// resources/js/utils/i18nSetup.js
import { ref, watch } from 'vue';
import { i18n } from '../plugins/i18n';
import km_KH from 'ant-design-vue/es/locale/km_KH';
import en_US from 'ant-design-vue/es/locale/en_US';

export const setupLocale = () => {
    // Get saved locale or default
    const savedLocale = localStorage.getItem('locale') || i18n.global.locale.value;
    i18n.global.locale.value = savedLocale;

    // Set Antd locale reactive variable
    const antdLocale = ref(savedLocale === 'km' ? km_KH : en_US);

    // Watch for locale changes
    watch(
        () => i18n.global.locale.value,
        (newLocale) => {
            antdLocale.value = newLocale === 'km' ? km_KH : en_US;
            localStorage.setItem('locale', newLocale);
        }
    );

    return { antdLocale };
};
