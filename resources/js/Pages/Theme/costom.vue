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
        ReloadOutlined,
        BgColorsOutlined,
        DesktopOutlined,
        MobileOutlined,
        AppstoreOutlined,
        DatabaseOutlined
    } from '@ant-design/icons-vue'

    // Layouts
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import Locale from '@/Layouts/Common/Locale.vue'
    import Theme from '@/Layouts/Common/Theme.vue'
    import { Head } from '@inertiajs/vue3'

    const { useToken } = theme
    const { token } = useToken()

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
        <div class="space-y-8 animate-in fade-in duration-700">
            <!-- Premium Header Section -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 p-6 bg-white dark:bg-antdark/50 backdrop-blur-xl border border-slate-200/60 dark:border-slate-700/50 rounded-3xl shadow-sm overflow-hidden relative">
                <div class="absolute -right-20 -top-20 w-64 h-64 bg-primary/5 rounded-full blur-3xl"></div>
                <div class="absolute -left-20 -bottom-20 w-64 h-64 bg-blue-500/5 rounded-full blur-3xl"></div>
                
                <div class="relative z-10">
                    <h1 class="text-2xl font-bold bg-gradient-to-r from-slate-900 to-slate-500 dark:from-white dark:to-slate-400 bg-clip-text text-transparent">
                        {{ t('custom_ui_intelligence') }}
                    </h1>
                    <p class="text-slate-500 dark:text-slate-400 mt-1 max-w-xl">
                        {{ t('theme_control_desc') }}
                    </p>
                </div>
                
                <div class="flex items-center gap-3 relative z-10">
                    <a-button type="primary" danger @click="resetCustomTheme" ghost class="!rounded-xl !h-11 flex items-center gap-2 hover:!scale-105 transition-transform duration-300">
                        <template #icon><ReloadOutlined /></template>
                        {{ t('reset_to_default') || 'Reset to Default' }}
                    </a-button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                <!-- Preview Section -->
                <div class="lg:col-span-7 space-y-6">
                    <div class="bg-white dark:bg-antdark/40 backdrop-blur-md border border-slate-200/60 dark:border-slate-700/50 rounded-[32px] shadow-xl shadow-slate-200/40 dark:shadow-none overflow-hidden h-full">
                        <div class="p-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-slate-50/50 dark:bg-slate-800/30">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-2xl bg-primary/10 flex items-center justify-center text-primary">
                                    <BgColorsOutlined class="text-lg" />
                                </div>
                                <h2 class="text-lg font-bold text-slate-800 dark:text-slate-100">Global Live Preview</h2>
                            </div>
                            <div class="flex bg-slate-200/50 dark:bg-slate-800 p-1 rounded-xl">
                                <button 
                                    @click="isDesktop = true"
                                    :class="[isDesktop ? 'bg-white dark:bg-slate-700 shadow-sm text-primary' : 'text-slate-500 hover:text-slate-700']"
                                    class="p-2 rounded-lg transition-all duration-300"
                                >
                                    <DesktopOutlined />
                                </button>
                                <button 
                                    @click="isDesktop = false"
                                    :class="[!isDesktop ? 'bg-white dark:bg-slate-700 shadow-sm text-primary' : 'text-slate-500 hover:text-slate-700']"
                                    class="p-2 rounded-lg transition-all duration-300"
                                >
                                    <MobileOutlined />
                                </button>
                            </div>
                        </div>

                        <div class="p-8">
                            <a-tabs default-active-key="1" class="custom-preview-tabs">
                                <a-tab-pane key="1">
                                    <template #tab>
                                        <span class="flex items-center gap-2">
                                            <AppstoreOutlined /> Core UI
                                        </span>
                                    </template>
                                    <div class="space-y-8 py-4">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                            <div class="space-y-4 p-5 rounded-2xl border border-slate-100 dark:border-slate-800 bg-slate-50/30 dark:bg-antdark/20">
                                                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Buttons & Interaction</h3>
                                                <div class="flex flex-wrap gap-3">
                                                    <a-button type="primary" class="!rounded-lg">Primary</a-button>
                                                    <a-button class="!rounded-lg">Default</a-button>
                                                    <a-button type="dashed" class="!rounded-lg">Dashed</a-button>
                                                </div>
                                            </div>

                                            <div class="space-y-4 p-5 rounded-2xl border border-slate-100 dark:border-slate-800 bg-slate-50/30 dark:bg-antdark/20">
                                                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Status & Tags</h3>
                                                <div class="flex flex-wrap gap-2">
                                                    <a-tag color="success" class="!rounded-full px-3">Success</a-tag>
                                                    <a-tag color="warning" class="!rounded-full px-3">Warning</a-tag>
                                                    <a-tag color="error" class="!rounded-full px-3">Error</a-tag>
                                                    <a-tag color="processing" class="!rounded-full px-3">Processing</a-tag>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="space-y-4 p-5 rounded-2xl border border-slate-100 dark:border-slate-800 bg-slate-50/30 dark:bg-antdark/20">
                                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Input Components</h3>
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                <a-input placeholder="Sample Input Field" class="!rounded-lg !h-10">
                                                    <template #prefix><UserOutlined /></template>
                                                </a-input>
                                                <a-date-picker v-model:value="dateValue" class="!rounded-lg !h-10 !w-full" />
                                                <a-input-number v-model:value="sliderValue" class="!rounded-lg !h-10 !w-full" />
                                            </div>
                                        </div>
                                    </div>
                                </a-tab-pane>

                                <a-tab-pane key="2">
                                    <template #tab>
                                        <span class="flex items-center gap-2">
                                            <DatabaseOutlined /> Data & Feedback
                                        </span>
                                    </template>
                                    <div class="space-y-6 py-4">
                                        <div class="p-5 rounded-2xl border border-slate-100 dark:border-slate-800 bg-slate-50/30 dark:bg-antdark/20 space-y-4">
                                            <a-progress :percent="70" status="active" stroke-linecap="round" />
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                                <a-alert message="Success Insight" type="success" show-icon class="!rounded-xl" />
                                                <a-alert message="Warning Alert" type="warning" show-icon class="!rounded-xl" />
                                            </div>
                                        </div>
                                        <div class="rounded-2xl overflow-hidden border border-slate-100 dark:border-slate-800 shadow-sm">
                                            <a-table :columns="tableColumns" :data-source="tableData" :pagination="false" size="small" />
                                        </div>
                                    </div>
                                </a-tab-pane>
                            </a-tabs>
                        </div>
                    </div>
                </div>

                <!-- Settings Section -->
                <div class="lg:col-span-5 space-y-6">
                    <div class="bg-white dark:bg-antdark/40 backdrop-blur-md border border-slate-200/60 dark:border-slate-700/50 rounded-[32px] shadow-xl shadow-slate-200/40 dark:shadow-none overflow-hidden h-full">
                        <div class="p-6 border-b border-slate-100 dark:border-slate-800 flex items-center gap-3 bg-slate-50/50 dark:bg-slate-800/30">
                            <div class="w-10 h-10 rounded-2xl bg-indigo-500/10 flex items-center justify-center text-indigo-500">
                                <SettingOutlined class="text-lg" />
                            </div>
                            <h2 class="text-lg font-bold text-slate-800 dark:text-slate-100">Advanced Theme Engine</h2>
                        </div>
                        
                        <div class="p-6">
                            <a-collapse ghost expand-icon-position="right" default-active-key="1" class="custom-settings-collapse">
                                <!-- Typography & Geometry -->
                                <a-collapse-panel key="1">
                                    <template #header>
                                        <span class="text-base font-semibold">Typography & Geometry</span>
                                    </template>
                                    <template #extra><SettingOutlined class="text-slate-400" /></template>
                                    
                                    <div class="space-y-6 pt-2">
                                        <div class="grid grid-cols-2 gap-4">
                                            <div class="space-y-2">
                                                <label class="text-xs font-medium text-slate-500">Base Font Size</label>
                                                <a-input-number v-model:value="customTheme.fontSize" :min="8" :max="48" class="!w-full !rounded-xl !h-10" />
                                            </div>
                                            <div class="space-y-2">
                                                <label class="text-xs font-medium text-slate-500">Border Radius</label>
                                                <a-input-number v-model:value="customTheme.borderRadius" :min="0" :max="100" class="!w-full !rounded-xl !h-10" />
                                            </div>
                                            <div class="space-y-2">
                                                <label class="text-xs font-medium text-slate-500">Base Padding</label>
                                                <a-input-number v-model:value="customTheme.paddingLG" :min="0" :max="128" class="!w-full !rounded-xl !h-10" />
                                            </div>
                                            <div class="space-y-2">
                                                <label class="text-xs font-medium text-slate-500">Base Margin</label>
                                                <a-input-number v-model:value="customTheme.marginMD" :min="0" :max="128" class="!w-full !rounded-xl !h-10" />
                                            </div>
                                        </div>
                                        
                                        <div class="space-y-2">
                                            <label class="text-xs font-medium text-slate-500">Primary Font Family</label>
                                            <a-select v-model:value="customTheme.fontFamily" class="!w-full custom-select-h-10">
                                                <a-select-option value="'Kantumruy Pro', sans-serif">Kantumruy Pro (Khmer)</a-select-option>
                                                <a-select-option value="'Inter', sans-serif">Inter (Modern)</a-select-option>
                                                <a-select-option value="'Roboto', sans-serif">Roboto</a-select-option>
                                                <a-select-option value="'System-UI', sans-serif">System Default</a-select-option>
                                            </a-select>
                                        </div>
                                    </div>
                                </a-collapse-panel>

                                <!-- Environment & Localization -->
                                <a-collapse-panel key="3">
                                    <template #header>
                                        <span class="text-base font-semibold">Environment & Localization</span>
                                    </template>
                                    <div class="space-y-6 pt-4">
                                        <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 space-y-6">
                                            <div class="space-y-3">
                                                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider flex items-center gap-2">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                                    System Language
                                                </span>
                                                <Locale />
                                            </div>
                                            <div class="h-px bg-slate-200/60 dark:bg-slate-700/50"></div>
                                            <div class="space-y-3">
                                                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider flex items-center gap-2">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                                    Appearance Mode
                                                </span>
                                                <Theme />
                                            </div>
                                        </div>
                                    </div>
                                </a-collapse-panel>
                            </a-collapse>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
    .custom-settings-collapse :deep(.ant-collapse-item) {
        border-bottom: 1px solid rgba(0, 0, 0, 0.05) !important;
        margin-bottom: 8px;
    }
    
    .dark .custom-settings-collapse :deep(.ant-collapse-item) {
        border-bottom: 1px solid rgba(255, 255, 255, 0.05) !important;
    }

    .custom-settings-collapse :deep(.ant-collapse-header) {
        padding: 16px 0 !important;
        transition: all 0.3s ease;
    }

    .custom-settings-collapse :deep(.ant-collapse-content-box) {
        padding: 0 0 16px 0 !important;
    }

    .custom-preview-tabs :deep(.ant-tabs-nav) {
        margin-bottom: 24px !important;
    }

    .custom-preview-tabs :deep(.ant-tabs-tab) {
        padding: 12px 0 !important;
        font-weight: 500;
        font-size: 15px;
    }

    .custom-select-h-10 :deep(.ant-select-selector) {
        height: 40px !important;
        border-radius: 12px !important;
        display: flex;
        align-items: center;
    }

    /* Animation utility */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    .animate-in {
        animation: fadeIn 0.5s ease-out forwards;
    }
</style>





