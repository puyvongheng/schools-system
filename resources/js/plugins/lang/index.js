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


const mergeKeys = (keys, lang) => {
    return Object.keys(keys).reduce((acc, key) => {
        acc[key] = keys[key][lang];
        return acc;
    }, {});
};

export const translations  = {
    en: {
        ...mergeKeys(globalKeys, 'en'),
        action: { ...mergeKeys(actions, 'en') },  // nested under "action"
        actions: { ...mergeKeys(actions, 'en') },  // nested under "action"

        buttons: { ...mergeKeys(buttons, 'en') }, // nested under "button"
        form: { ...mergeKeys(forms, 'en') },
        menu: { ...mergeKeys(menus, 'en') }, // ✅ Add menu translations
        welcome: { ...mergeKeys(welcome, 'en') },
        about: { ...mergeKeys(about, 'en') },
        contact: { ...mergeKeys(contact, 'en') },
        news: { ...mergeKeys(news, 'en') },
        dashboard: { ...mergeKeys(dashboard, 'en') }

    },
    km: {
        ...mergeKeys(globalKeys, 'km'),
        action: { ...mergeKeys(actions, 'km') },  // nested under "action"
        actions: { ...mergeKeys(actions, 'km') },  // nested under "action"

        buttons: { ...mergeKeys(buttons, 'km') }, // nested under "button"
        form: { ...mergeKeys(forms, 'km') },
        menu: { ...mergeKeys(menus, 'km') }, // ✅ Khmer version
        welcome: { ...mergeKeys(welcome, 'km') },
        about: { ...mergeKeys(about, 'km') },
        contact: { ...mergeKeys(contact, 'km') },
        news: { ...mergeKeys(news, 'km') },
        dashboard: { ...mergeKeys(dashboard, 'km') }


    },
};
