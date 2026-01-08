<template>
    <a-switch :checked="currentLocale === 'km'" checked-children="ខ្មែរ" un-checked-children="EN"
        @change="toggleLocale" />
</template>

<script setup>
    import { ref, watch } from "vue";
    import { useI18n } from "vue-i18n";

    // ស្ដាប់ i18n locale
    const { locale } = useI18n();

    // Initialize locale ពី localStorage ប្រសិនបើមាន, មិនមានយក default
    const currentLocale = ref(localStorage.getItem("app-locale") || locale.value);

    // Function ផ្លាស់ប្តូរ locale
    const switchLocale = (lang) => {
        locale.value = lang;           // update vue-i18n locale
        currentLocale.value = lang;    // update switch state
        localStorage.setItem("app-locale", lang); // save ជាកម្មវិធី localStorage
    };

    // Toggle ប្ដូរ EN ↔ KM
    const toggleLocale = () => switchLocale(currentLocale.value === "en" ? "km" : "en");

    // Watch locale ប្រសិនបើប្ដូរពីកន្លែងផ្សេង
    watch(locale, (val) => (currentLocale.value = val));
</script>
