import { createI18n } from 'vue-i18n';
import { translations } from './lang';


export const i18n = createI18n({
    legacy: false,
    locale: localStorage.getItem('locale') || 'km',
    fallbackLocale: 'km',
    messages: translations,



    datetimeFormats: {
    en: { short: { year: 'numeric', month: 'short', day: 'numeric' } },
    km: { short: { year: 'numeric', month: 'numeric', day: 'numeric' } }
  },
  numberFormats: {
    en: { currency: { style: 'currency', currency: 'USD' } },
    km: { currency: { style: 'currency', currency: 'KHR' } }
  }
});
