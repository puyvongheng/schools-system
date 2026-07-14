<script setup>
    import { useI18n } from 'vue-i18n'

    const { t } = useI18n()
    import { theme } from 'ant-design-vue'
    import { customTheme, resetCustomTheme } from '@/theme/store/customTheme'
    
    import { 
        ReloadOutlined
        
    } from '@ant-design/icons-vue'

    // Layouts
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import Locale from '@/Layouts/Common/Locale.vue'
    import Theme from '@/Layouts/Common/Theme.vue'
    import PageHeader from '@/Pages/components/PageHeader.vue';


    const { useToken } = theme
    const { token } = useToken()
</script>

<template>
        <PageHeader :title="t('advanced_theme_customization')">
            <template #extra>
                <a-button type="primary" danger @click="resetCustomTheme" ghost>
                    <template #icon><ReloadOutlined /></template>
                    {{ t('reset_to_default') }}
                </a-button>
            </template>
        </PageHeader>
        

            <a-form layout="vertical" :label-col="{ xs: 24, sm: 8, md: 8, lg: 6 }">
                <a-row :gutter="[24, 16]">
                    <!-- Base Font Size -->

                    <a-col :xs="24" :md="12">
                        <a-form-item :label="t('base_font_size')">
                            <a-input-number v-model:value="customTheme.fontSize" :min="10" :max="25" style="width: 100%;" size="large" />
                        </a-form-item>
                    </a-col>

                    <!-- Border Radius -->
                    <a-col :xs="24" :md="12">
                        <a-form-item :label="t('border_radius')">
                            <a-input-number v-model:value="customTheme.borderRadius" :min="0" :max="100" style="width: 100%;" size="large" />
                        </a-form-item>
                    </a-col>

                    <!-- Base Padding -->
                    <a-col :xs="24" :md="12">
                        <a-form-item :label="t('base_padding')">
                            <a-input-number v-model:value="customTheme.paddingLG" :min="0" :max="128" style="width: 100%;" size="large" />
                        </a-form-item>
                    </a-col>

                    <!-- Base Margin -->
                    <a-col :xs="24" :md="12">
                        <a-form-item :label="t('base_margin')">
                            <a-input-number v-model:value="customTheme.marginMD" :min="0" :max="128" style="width: 100%;" size="large" />
                        </a-form-item>
                    </a-col>

                    <!-- Primary Font Family -->
                    <a-col :xs="24" :md="12">
                        <a-form-item :label="t('primary_font_family')">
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
                    </a-col>

                    <!-- System Language -->
                    <a-col :xs="24" :md="12">
                        <a-form-item :label="t('system_language')">
                            <div class="d-flex align-items-center h-100" style="min-height: 40px;">
                                <Locale />
                            </div>
                        </a-form-item>
                    </a-col>

                    <!-- Appearance Mode -->
                    <a-col :xs="24" :md="12">
                        <a-form-item :label="t('appearance_mode')">
                            <div class="d-flex align-items-center h-100" style="min-height: 40px;">
                                <Theme />
                            </div>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
</template>
