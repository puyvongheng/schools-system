import globalKeys from './global';
import actions from './actions';
import buttons from './buttons';
import forms from './forms';
import menus from './menus'   // ⬅️ New import
import welcome from './welcome'
import about from './about'
import contact from './contact'
import news from './news'
import dashboard from './dashboard'
import ecommerce from './Ecommerce'
import clinic from './clinic'
import cafe from './cafe'
import guesthouse from './guesthouse'


const mergeKeys = (keys, lang, prefix = '') => {
    const acc = {};
    for (const key in keys) {
        const value = keys[key];

        // បង្កើត Key សម្រាប់ Root (Global)
        const flatKey = prefix ? `${prefix}_${key}` : key;
        const dotKey = prefix ? `${prefix}.${key}` : key;

        let translatedValue = '';
        if (value && typeof value === 'object' && value[lang]) {
            translatedValue = value[lang];
        } else if (typeof value === 'string') {
            translatedValue = value;
        } else {
            translatedValue = value;
        }

        acc[flatKey] = translatedValue;
        if (prefix) {
            acc[dotKey] = translatedValue; // បង្កើត menu.manage_school ជា flat key
        }
    }
    return acc;
};

export const translations = {
    en: {
        ...mergeKeys(globalKeys, 'en'),
        ...mergeKeys(ecommerce, 'en'),
        ...mergeKeys(dashboard, 'en', 'dashboard'),
        ...mergeKeys(actions, 'en', 'action'),
        ...mergeKeys(menus, 'en', 'menu'),
        ...mergeKeys(menus, 'en', 'menus'),
        ...mergeKeys(welcome, 'en', 'welcome'),
        ...mergeKeys(about, 'en', 'about'),
        ...mergeKeys(contact, 'en', 'contact'),
        ...mergeKeys(news, 'en', 'news'),
        ...mergeKeys(clinic, 'en', 'clinic'),
        ...mergeKeys(cafe, 'en', 'cafe'),
        ...mergeKeys(guesthouse, 'en', 'guesthouse'),
        ...mergeKeys(buttons, 'en', 'buttons'),
        // រក្សាទុកជា Object សម្រាប់ករណីខ្លះដែលត្រូវការ
        menu: mergeKeys(menus, 'en'),
        action: mergeKeys(actions, 'en'),
    },
    km: {
        ...mergeKeys(globalKeys, 'km'),
        ...mergeKeys(ecommerce, 'km'),
        ...mergeKeys(dashboard, 'km', 'dashboard'),
        ...mergeKeys(actions, 'km', 'action'),
        ...mergeKeys(menus, 'km', 'menu'),
        ...mergeKeys(menus, 'km', 'menus'),
        ...mergeKeys(welcome, 'km', 'welcome'),
        ...mergeKeys(about, 'km', 'about'),
        ...mergeKeys(contact, 'km', 'contact'),
        ...mergeKeys(news, 'km', 'news'),
        ...mergeKeys(clinic, 'km', 'clinic'),
        ...mergeKeys(cafe, 'km', 'cafe'),
        ...mergeKeys(guesthouse, 'km', 'guesthouse'),
        ...mergeKeys(buttons, 'km', 'buttons'),
        // រក្សាទុកជា Object
        menu: mergeKeys(menus, 'km'),
        action: mergeKeys(actions, 'km'),
    },
};
