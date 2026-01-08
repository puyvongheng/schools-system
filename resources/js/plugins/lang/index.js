import globalKeys from './global';
import actions from './actions';
import buttons from './buttons';
import forms from './forms';
import menus from './menus'   // ⬅️ New import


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
            menu: { ...mergeKeys(menus, 'en') } // ✅ Add menu translations

    },
    km: {
        ...mergeKeys(globalKeys, 'km'),
        action: { ...mergeKeys(actions, 'km') },  // nested under "action"
        actions: { ...mergeKeys(actions, 'km') },  // nested under "action"

        buttons: { ...mergeKeys(buttons, 'km') }, // nested under "button"
        form: { ...mergeKeys(forms, 'km') },
            menu: { ...mergeKeys(menus, 'km') } // ✅ Khmer version


    },
};
