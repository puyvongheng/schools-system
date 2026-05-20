<script setup>
    import { useI18n } from 'vue-i18n'

    const { t } = useI18n()
    import { theme } from 'ant-design-vue'
    import { customTheme, resetCustomTheme } from '@/theme/store/customTheme'
    
    import { 
        SettingOutlined, 
        ReloadOutlined
    } from '@ant-design/icons-vue'

    // Layouts
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import Locale from '@/Layouts/Common/Locale.vue'
    import Theme from '@/Layouts/Common/Theme.vue'
    import { Head } from '@inertiajs/vue3'

    const { useToken } = theme
    const { token } = useToken()
</script>

<template>
    <Head :title="t('advanced_theme_customization')" />

    <AuthenticatedLayout :header-title="t('advanced_theme_customization')">
        <a-space direction="vertical" size="large" style="display: flex; width: 100%;">
            <!-- Premium Header Section -->
            <a-card :bordered="false">
                <a-row type="flex" justify="space-between" align="middle" :gutter="[16, 16]">
                    <a-col :xs="24" :md="16">
                        <a-typography-title :level="2">{{ t('custom_ui_intelligence') }}</a-typography-title>
                        <a-typography-paragraph type="secondary">{{ t('theme_control_desc') }}</a-typography-paragraph>
                    </a-col>
                    
                    <a-col :xs="24" :md="8" style="text-align: right;">
                        <a-button type="primary" danger @click="resetCustomTheme" ghost size="large">
                            <template #icon><ReloadOutlined /></template>
                            {{ t('reset_to_default') || 'Reset to Default' }}
                        </a-button>
                    </a-col>
                </a-row>
            </a-card>

            <!-- Settings Section -->
            <a-card :bordered="false">
                <template #title>
                    <a-space size="middle" align="center">
                        <a-avatar :style="{ backgroundColor: token.colorPrimaryBg, color: token.colorPrimary }">
                            <template #icon><SettingOutlined /></template>
                        </a-avatar>
                        <a-typography-text strong>Advanced Theme Engine</a-typography-text>
                    </a-space>
                </template>
                
                <a-collapse ghost expand-icon-position="right" default-active-key="1">
                    <!-- Typography & Geometry -->
                    <a-collapse-panel key="1">
                        <template #header>
                            <a-typography-text strong>Typography & Geometry</a-typography-text>
                        </template>
                        <template #extra><SettingOutlined /></template>
                        
                        <a-space direction="vertical" size="middle" style="display: flex; width: 100%;">
                            <a-row :gutter="[16, 16]">
                                <a-col :span="12">
                                    <a-form-item label="Base Font Size" layout="vertical">
                                        <a-input-number v-model:value="customTheme.fontSize" :min="10" :max="20" style="width: 100%;" size="large" />
                                    </a-form-item>
                                </a-col>
                                <a-col :span="12">
                                    <a-form-item label="Border Radius" layout="vertical">
                                        <a-input-number v-model:value="customTheme.borderRadius" :min="0" :max="100" style="width: 100%;" size="large" />
                                    </a-form-item>
                                </a-col>
                                <a-col :span="12">
                                    <a-form-item label="Base Padding" layout="vertical">
                                        <a-input-number v-model:value="customTheme.paddingLG" :min="0" :max="128" style="width: 100%;" size="large" />
                                    </a-form-item>
                                </a-col> 
                                <a-col :span="12">
                                    <a-form-item label="Base Margin" layout="vertical">
                                        <a-input-number v-model:value="customTheme.marginMD" :min="0" :max="128" style="width: 100%;" size="large" />
                                    </a-form-item>
                                </a-col>
                            </a-row>
                            
                            <a-form-item label="Primary Font Family" layout="vertical">
                                <a-select v-model:value="customTheme.fontFamily" style="width: 100%;" size="large">
                                    <a-select-option value="'Kantumruy Pro', 'Kantumruy_Pro', sans-serif">
                                        <span style="font-family: 'Kantumruy Pro', 'Kantumruy_Pro', sans-serif;">គន្ធំរុយ ប្រូ (Kantumruy Pro)</span>
                                    </a-select-option>
                                    <a-select-option value="'Khmer OS Battambang', 'Khmer_OS_Battambang', sans-serif">
                                        <span style="font-family: 'Khmer OS Battambang', 'Khmer_OS_Battambang', sans-serif;">ខ្មែរ អូអេស បាត់ដំបង (Khmer OS Battambang)</span>
                                    </a-select-option>
                                    <a-select-option value="'Khmer OS Muol Light', 'Khmer_OS_Muol_Light', sans-serif">
                                        <span style="font-family: 'Khmer OS Muol Light', 'Khmer_OS_Muol_Light', sans-serif;">ខ្មែរ អូអេស មូលឡាយ (Khmer OS Muol Light)</span>
                                    </a-select-option>
                                    <a-select-option value="'Khmer OS Muol', 'Khmer_OS_Muol', sans-serif">
                                        <span style="font-family: 'Khmer OS Muol', 'Khmer_OS_Muol', sans-serif;">ខ្មែរ អូអេស មូល (Khmer OS Muol)</span>
                                    </a-select-option>
                                    <a-select-option value="'Inter', sans-serif">
                                        <span style="font-family: 'Inter', sans-serif;">អ៊ីនធឺ (Inter - Modern)</span>
                                    </a-select-option>
                                    <a-select-option value="'Roboto', sans-serif">
                                        <span style="font-family: 'Roboto', sans-serif;">រ៉ូបូតូ (Roboto)</span>
                                    </a-select-option>
                                    <a-select-option value="system-ui, -apple-system, sans-serif">
                                        <span style="font-family: system-ui;">លំនាំដើមប្រព័ន្ធ (System Default)</span>
                                    </a-select-option>
                                </a-select>
                            </a-form-item>
                        </a-space>
                    </a-collapse-panel>


                    <!-- Environment & Localization -->
                    <a-collapse-panel key="3">
                        <template #header>
                            <a-typography-text strong>Environment & Localization</a-typography-text>
                        </template>
                        
                        <a-space direction="vertical" size="middle" style="display: flex; width: 100%;">
                            <a-form-item label="System Language" layout="vertical">
                                <Locale />
                            </a-form-item>
                            <a-form-item label="Appearance Mode" layout="vertical">
                                <Theme />
                            </a-form-item>
                        </a-space>
                    </a-collapse-panel>
                </a-collapse>
            </a-card>
        </a-space>
    </AuthenticatedLayout>
</template>