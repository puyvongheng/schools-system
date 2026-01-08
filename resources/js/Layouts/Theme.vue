<template>
    <a-switch v-if="!isMobile" :checked="isDarkMode" :checked-children="t('dark')" :un-checked-children="t('light')"
        @change="toggleTheme" />
</template>

<script setup>
    import { useI18n } from 'vue-i18n';
    import { theme } from 'ant-design-vue';
    import { isDarkMode } from '../theme/store/theme';

    // i18n
    const { t } = useI18n();

    // AntD token (optional, keep for styling)
    const { useToken } = theme;
    const { token } = useToken();
    // Toggle theme
    const toggleTheme = (checked) => (isDarkMode.value = checked);
</script>
