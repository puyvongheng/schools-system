<script setup>
    import { ref, watch } from 'vue'
    import { useI18n } from 'vue-i18n'

    const { t } = useI18n()
    import { theme } from 'ant-design-vue'
    import { customTheme, resetCustomTheme } from '@/theme/store/customTheme'
    import { setViewportMode, loadViewportMode } from '@/theme/store/viewport'
    
    import { 
        UserOutlined, 
        SettingOutlined, 
        TagOutlined, 
        LoadingOutlined, 
        CheckCircleOutlined, 
        WarningOutlined,
        ReloadOutlined,
        BgColorsOutlined
    } from '@ant-design/icons-vue'

    // Layouts
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import Locale from '@/Layouts/Common/Locale.vue'
    import Theme from '@/Layouts/Common/Theme.vue'
    import { Head } from '@inertiajs/vue3'

    const { useToken } = theme

    // Responsive toggle
    const isDesktop = ref(loadViewportMode())
    setViewportMode(isDesktop.value)
    watch(isDesktop, (val) => setViewportMode(val))

    // 🖼 Preview sample data
    const sliderValue = ref(20)
    const switchChecked = ref(true)
    const radioValue = ref('A')
    const checkboxGroupValue = ref(['Apple', 'Orange'])
    const selectValue = ref('option2')
    const dateValue = ref(null)

    // Sample Table Data
    const tableColumns = [
        { title: 'Name', dataIndex: 'name', key: 'name' },
        { title: 'Status', dataIndex: 'status', key: 'status' },
    ];
    const tableData = [
        { key: '1', name: 'User 1', status: 'Active' },
        { key: '2', name: 'User 2', status: 'Pending' },
    ];
</script>

<template>
    <Head :title="t('advanced_theme_customization')" />

    <AuthenticatedLayout :header-title="t('advanced_theme_customization')">
              
        <a-page-header
            :title="t('custom_ui_intelligence')"
            :sub-title="t('theme_control_desc')"
            style="padding: 0 0 24px 0;"
        >
            <template #extra>
                <a-button type="primary" danger @click="resetCustomTheme" ghost>
                    <template #icon><ReloadOutlined /></template>
                    Reset to Default
                </a-button>
            </template>
        </a-page-header>

        <div class="">
            <a-row :gutter="[24, 24]">
                <!-- Preview Section -->
                <a-col :xs="24" :lg="12">
                    <a-card title="🎨 Global Live Preview" bordered class="shadow-sm rounded-2xl">
                        <a-tabs default-active-key="1">
                            <a-tab-pane key="1" tab="Core UI">
                                <a-space direction="vertical" style="width: 100%" size="large">
                                    <div class="space-x-2">
                                        <a-button type="primary">Primary Action</a-button>
                                        <a-button>Default Action</a-button>
                                        <a-button type="dashed">Dashed</a-button>
                                    </div>
                                    
                                    <a-input placeholder="Sample Input Field">
                                        <template #prefix><UserOutlined /></template>
                                    </a-input>

                                    <a-input-number v-model:value="sliderValue" style="width: 100%" />

                                    <a-date-picker v-model:value="dateValue" style="width: 100%" />

                                    <div class="space-x-4">
                                        <a-tag color="success">Success Tag</a-tag>
                                        <a-tag color="warning">Warning Tag</a-tag>
                                        <a-tag color="error">Error Tag</a-tag>
                                        <a-tag color="processing">Processing</a-tag>
                                    </div>
                                </a-space>
                            </a-tab-pane>

                            <a-tab-pane key="2" tab="Data & Feedback">
                                <div class="space-y-4">
                                    <a-progress :percent="70" status="active" />
                                    <a-alert message="Success Insight" type="success" show-icon />
                                    <a-alert message="Warning Alert" type="warning" show-icon />
                                    <a-table :columns="tableColumns" :data-source="tableData" :pagination="false" size="small" bordered />
                                </div>
                            </a-tab-pane>
                        </a-tabs>
                    </a-card>
                </a-col>

                <!-- Settings Section -->
                <a-col :xs="24" :lg="12">
                    <a-card title="⚙️ Advanced Theme Engine" bordered class="shadow-sm rounded-2xl">
                        <a-collapse ghost expand-icon-position="right" default-active-key="1">
                            
                            <!-- Typography & Geometry -->
                            <a-collapse-panel key="1" header="Typography & Geometry">
                                <template #extra><SettingOutlined /></template>
                                <a-form layout="vertical">
                                    <a-row :gutter="16">
                                        <a-col :span="12">
                                            <a-form-item label="Base Font Size">
                                                <a-input-number v-model:value="customTheme.fontSize" :min="8" :max="48" style="width: 100%" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="12">
                                            <a-form-item label="Global Border Radius">
                                                <a-input-number v-model:value="customTheme.borderRadius" :min="0" :max="100" style="width: 100%" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="12">
                                            <a-form-item label="Base Padding (px)">
                                                <a-input-number v-model:value="customTheme.paddingLG" :min="0" :max="128" style="width: 100%" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="12">
                                            <a-form-item label="Base Margin (px)">
                                                <a-input-number v-model:value="customTheme.marginMD" :min="0" :max="128" style="width: 100%" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="24">
                                            <a-form-item label="Primary Font Family">
                                                <a-select v-model:value="customTheme.fontFamily" style="width: 100%">
                                                    <a-select-option value="'Kantumruy Pro', sans-serif">Kantumruy Pro (Khmer)</a-select-option>
                                                    <a-select-option value="'Inter', sans-serif">Inter (Modern)</a-select-option>
                                                    <a-select-option value="'Roboto', sans-serif">Roboto</a-select-option>
                                                    <a-select-option value="'System-UI', sans-serif">System Default</a-select-option>
                                                </a-select>
                                            </a-form-item>
                                        </a-col>
                                    </a-row>
                                </a-form>
                            </a-collapse-panel>

                            <!-- Color Palette -->
                            <a-collapse-panel key="2" header="Semantic Color Palette">
                                <template #extra><BgColorsOutlined /></template>
                                <a-form layout="vertical">
                                    <a-row :gutter="[16, 0]">
                                        <a-col :span="12">
                                            <a-form-item label="Primary (Brand)">
                                                <a-input type="color" v-model:value="customTheme.colorPrimary" style="padding: 2px" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="12">
                                            <a-form-item label="Layout Background">
                                                <a-input type="color" v-model:value="customTheme.colorBgLayout" style="padding: 2px" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="8">
                                            <a-form-item label="Success Spirit">
                                                <a-input type="color" v-model:value="customTheme.colorSuccess" style="padding: 2px" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="8">
                                            <a-form-item label="Warning Signal">
                                                <a-input type="color" v-model:value="customTheme.colorWarning" style="padding: 2px" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="8">
                                            <a-form-item label="Error/Danger">
                                                <a-input type="color" v-model:value="customTheme.colorError" style="padding: 2px" />
                                            </a-form-item>
                                        </a-col>
                                    </a-row>
                                </a-form>
                            </a-collapse-panel>

                            <!-- Localization & Mode -->
                            <a-collapse-panel key="3" header="Environment & Localization">
                                <a-space direction="vertical" style="width: 100%">
                                    <Locale />
                                    <Theme />
                                </a-space>
                            </a-collapse-panel>

                        </a-collapse>
                    </a-card>
                </a-col>
            </a-row>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
    :deep(.ant-collapse-header) {
        font-weight: 600;
        padding-left: 0 !important;
    }
</style>