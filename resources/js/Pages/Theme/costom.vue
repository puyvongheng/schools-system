<script setup>
    import { ref, watch } from 'vue'
    import { theme } from 'ant-design-vue'
    import { customTheme } from '@/theme/store/customTheme'
    import { setViewportMode, loadViewportMode } from '@/theme/store/viewport'
    
    import { UserOutlined, SettingOutlined, TagOutlined, LoadingOutlined, CheckCircleOutlined, WarningOutlined } from '@ant-design/icons-vue'

    // Layouts
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import Locale from '@/Layouts/Locale.vue'
    import Theme from '@/Layouts/Theme.vue'

    const { useToken } = theme

    // Responsive toggle
    const isDesktop = ref(loadViewportMode())
    setViewportMode(isDesktop.value)
    watch(isDesktop, (val) => setViewportMode(val))

    // Primary color
    const primaryColor = ref('#36264F')

    // 🖼 Preview sample data
    const sampleText = ref('Hello Preview UI ✨')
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
    import { Head } from '@inertiajs/vue3'
</script>

<template>

    <Head title="theme" />

    <AuthenticatedLayout :header-title="`/theme/custom`">
        <div class="">
            <a-row :gutter="[24, 24]">
                <a-col :xs="24" :lg="12">
                    <a-card title="🎨 Live Preview (ការមើលជាមុនផ្ទាល់)" bordered class="shadow rounded-2xl">

                        <a-tabs default-active-key="1" :style="{ fontFamily: customTheme.fontFamily }">

                            <a-tab-pane key="1" tab="Forms & General">
                                <div class="space-y-4">
                                    <div class="p-4 border transition-all duration-300 text-center" :style="{
                                        fontFamily: customTheme.fontFamily,
                                        fontSize: customTheme.fontSize + 'px',
                                        fontWeight: customTheme.fontWeight,
                                        borderRadius: customTheme.borderRadius + 'px',
                                        borderColor: primaryColor,
                                        borderWidth: '2px',
                                        borderStyle: 'dashed',
                                        color: primaryColor,
                                    }">
                                        **1. Typography & Border:** {{ sampleText }}
                                    </div>

                                    <a-button type="primary" size="large" block
                                        :style="{ backgroundColor: primaryColor, borderRadius: customTheme.borderRadius + 'px' }">
                                        2. Primary Button
                                    </a-button>

                                    <a-button block :style="{ borderRadius: customTheme.borderRadius + 'px' }">
                                        3. Default Button
                                    </a-button>

                                    <a-input placeholder="4. Input Field (with Border Radius)"
                                        :style="{ borderRadius: customTheme.borderRadius + 'px', fontSize: customTheme.fontSize + 'px' }">
                                        <template #prefix>
                                            <UserOutlined />
                                        </template>
                                    </a-input>

                                    <a-input-number v-model:value="sliderValue" :min="1" :max="100" style="width: 100%"
                                        :style="{ borderRadius: customTheme.borderRadius + 'px', fontSize: customTheme.fontSize + 'px', fontFamily: customTheme.fontFamily }" />

                                    <a-date-picker v-model:value="dateValue" placeholder="6. Date Picker"
                                        style="width: 100%"
                                        :style="{ borderRadius: customTheme.borderRadius + 'px', fontSize: customTheme.fontSize + 'px', fontFamily: customTheme.fontFamily }" />

                                    <a-slider v-model:value="sliderValue" :min="0" :max="100"
                                        :style="{ color: primaryColor, borderRadius: customTheme.borderRadius + 'px' }" />

                                </div>
                            </a-tab-pane>

                            <a-tab-pane key="2" tab="Data Entry">
                                <div class="space-y-6">
                                    <a-select v-model:value="selectValue" placeholder="8. Select Dropdown"
                                        style="width: 100%"
                                        :style="{ borderRadius: customTheme.borderRadius + 'px', fontSize: customTheme.fontSize + 'px', fontFamily: customTheme.fontFamily }">
                                        <a-select-option value="option1">ជម្រើសទី ១</a-select-option>
                                        <a-select-option value="option2">ជម្រើសទី ២</a-select-option>
                                        <a-select-option value="option3" disabled>ជម្រើសទី ៣
                                            (Disabled)</a-select-option>
                                    </a-select>

                                    <div>
                                        <p class="font-bold mb-2">9. Radio Group (Font Family):</p>
                                        <a-radio-group v-model:value="radioValue"
                                            :style="{ fontFamily: customTheme.fontFamily }">
                                            <a-radio value="A">ជម្រើស A</a-radio>
                                            <a-radio value="B">ជម្រើស B</a-radio>
                                        </a-radio-group>
                                    </div>

                                    <div>
                                        <p class="font-bold mb-2">10. Checkbox Group (Font Family):</p>
                                        <a-checkbox-group v-model:value="checkboxGroupValue"
                                            :options="['Apple', 'Orange', 'Banana']"
                                            :style="{ fontFamily: customTheme.fontFamily }" />
                                    </div>

                                    <div>
                                        <p class="font-bold mb-2">11. Switch (Primary Color):</p>
                                        <a-switch v-model:checked="switchChecked" checked-children="ON"
                                            un-checked-children="OFF" />
                                    </div>

                                    <div>
                                        <p class="font-bold mb-2">12. Rate (Star Rating):</p>
                                        <a-rate :value="4" allow-half />
                                    </div>

                                </div>
                            </a-tab-pane>

                            <a-tab-pane key="3" tab="Display & Feedback">
                                <div class="space-y-6">
                                    <a-alert message="13. Info Alert" description="Alert shows Primary Color hints."
                                        type="info" show-icon
                                        :style="{ borderRadius: customTheme.borderRadius + 'px' }" />

                                    <a-alert message="Success" type="success" show-icon
                                        :style="{ borderRadius: customTheme.borderRadius + 'px' }" />

                                    <div class="pt-2">
                                        <p class="font-bold mb-1">15. Progress (Primary Color):</p>
                                        <a-progress :percent="75" :stroke-color="primaryColor" status="active" />
                                    </div>

                                    <div class="pt-2">
                                        <p class="font-bold mb-1">16. Spin (Loading):</p>
                                        <a-spin :tip="'កំពុងផ្ទុក... (Font Family)'"
                                            :style="{ fontFamily: customTheme.fontFamily }">
                                            <div class="p-4 bg-gray-50 border border-dashed rounded"
                                                :style="{ borderRadius: customTheme.borderRadius + 'px' }">
                                                តំបន់ផ្ទុកទិន្នន័យ
                                            </div>
                                        </a-spin>
                                    </div>

                                    <div class="space-x-2">
                                        <span class="font-bold">17. Tags:</span>
                                        <a-tag :color="primaryColor"
                                            :style="{ borderRadius: customTheme.borderRadius + 'px' }">
                                            Primary
                                        </a-tag>
                                        <a-tag color="volcano"
                                            :style="{ borderRadius: customTheme.borderRadius + 'px' }">
                                            Volcano
                                        </a-tag>
                                        <a-tag color="green" :style="{ borderRadius: customTheme.borderRadius + 'px' }">
                                            Green
                                        </a-tag>
                                    </div>

                                    <div class="pt-2">
                                        <p class="font-bold mb-1">18. Badge (Primary Color):</p>
                                        <a-badge :count="5" :color="primaryColor">
                                            <a-avatar shape="square" />
                                        </a-badge>
                                    </div>

                                    <a-popconfirm title="Are you sure?" ok-text="Yes" cancel-text="No"
                                        :ok-button-props="{ style: { backgroundColor: primaryColor } }">
                                        <a-button :style="{ borderRadius: customTheme.borderRadius + 'px' }">
                                            19. Popconfirm
                                        </a-button>
                                    </a-popconfirm>

                                    <a-tooltip title="Tooltip uses the default theme styling">
                                        <a-button :style="{ borderRadius: customTheme.borderRadius + 'px' }">
                                            20. Tooltip
                                        </a-button>
                                    </a-tooltip>

                                </div>
                            </a-tab-pane>

                            <a-tab-pane key="4" tab="Advanced">
                                <div class="space-y-6">
                                    <a-steps :current="1" :style="{ fontFamily: customTheme.fontFamily }">
                                        <a-step title="21. Step 1" />
                                        <a-step title="Step 2" />
                                        <a-step title="Step 3" />
                                    </a-steps>

                                    <a-statistic title="22. Statistic" :value="112893" :precision="0" suffix="Items"
                                        :value-style="{ color: primaryColor, fontFamily: customTheme.fontFamily }" />

                                    <a-card title="23. Inner Card" size="small" :bordered="false" :style="{
                                        borderRadius: customTheme.borderRadius + 'px',
                                        fontFamily: customTheme.fontFamily
                                    }">
                                        <p>Card content that uses the custom border radius.</p>
                                    </a-card>

                                    <div class="pt-2">
                                        <p class="font-bold mb-1">24. Table (Font & Radius):</p>
                                        <a-table :columns="tableColumns" :data-source="tableData" :pagination="false"
                                            size="small" :style="{
                                                borderRadius: customTheme.borderRadius + 'px',
                                                fontFamily: customTheme.fontFamily,
                                                overflow: 'hidden'
                                            }" />
                                    </div>

                                    <div class="space-x-4">
                                        <span class="font-bold">25. Avatar:</span>
                                        <a-avatar
                                            :style="{ backgroundColor: primaryColor, fontFamily: customTheme.fontFamily }">U</a-avatar>
                                        <a-avatar style="background-color: #fde3cf; color: #f56a00">K</a-avatar>
                                        <a-avatar :icon="UserOutlined" />
                                    </div>

                                </div>
                            </a-tab-pane>

                        </a-tabs>

                    </a-card>
                </a-col>

                <a-col :xs="24" :lg="12">
                    <a-card title="⚙️ Theme Settings" bordered class="shadow rounded-2xl">
                        <div class="space-y-4">
                            <Locale />
                            <Theme />
                            <a-switch v-model:checked="isDesktop" checked-children="Desktop"
                                un-checked-children="Mobile" />
                            <a-form-item label="Font Size">
                                <a-slider v-model:value="customTheme.fontSize" :min="10" :max="36"
                                    :tooltip-visible="true" :tooltip-placement="'top'" />
                            </a-form-item>
                            <a-form-item label="Font Weight">
                                <a-slider v-model:value="customTheme.fontWeight" :min="100" :max="900" :step="100"
                                    :tooltip-visible="true" :tooltip-placement="'top'" />
                            </a-form-item>
                            <a-form-item label="Border Radius">
                                <a-slider v-model:value="customTheme.borderRadius" :min="0" :max="64"
                                    :tooltip-visible="true" :tooltip-placement="'top'" />
                            </a-form-item>
                            <a-form-item label="Font Family">
                                <a-select v-model:value="customTheme.fontFamily" placeholder="Select font">
                                    <a-select-option value="'Kantumruy Pro', 'Noto Sans Khmer', 'Khmer OS', sans-serif">
                                        Kantumruy Pro
                                    </a-select-option>
                                    <a-select-option value="'Noto Sans', sans-serif">Noto Sans</a-select-option>
                                    <a-select-option value="'Arial', sans-serif">Arial</a-select-option>
                                    <a-select-option value="'Roboto', sans-serif">Roboto</a-select-option>
                                    <a-select-option value="'Times New Roman', serif">Times New Roman</a-select-option>
                                </a-select>
                            </a-form-item>
                            <a-form-item label="Primary Color">
                                <a-input type="color" v-model:value="primaryColor" style="width: 100%" />
                            </a-form-item>
                        </div>
                    </a-card>
                </a-col>
            </a-row>
        </div>
    </AuthenticatedLayout>
</template>