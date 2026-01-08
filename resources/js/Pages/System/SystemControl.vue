
<script setup>
    import { ref, onMounted } from 'vue'
    import axios from 'axios'
    import { message } from 'ant-design-vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    import {
        SettingOutlined,
        SyncOutlined,
        DashboardOutlined,
        ThunderboltOutlined,
        SafetyOutlined,
        UsergroupAddOutlined
    } from '@ant-design/icons-vue'

    const loading = ref(true)
    const saving = ref(false)
    const activeSessions = ref(0)

    const settings = ref({
        max_active_users: 200,
        max_requests_per_minute: 60,
        max_requests_per_ip: 50,
        session_timeout_minutes: 120,
        block_after_attempts: 5,
        block_duration_minutes: 30
    })

    // Load settings + active session count
    const loadData = async () => {
        loading.value = true

        const res = await axios.get('/system/settings')
        const ses = await axios.get('/system/active-sessions')

        settings.value = res.data
        activeSessions.value = ses.data.active_sessions

        loading.value = false
    }

    // Update one setting
    const update = async (key) => {
        saving.value = true
        await axios.post('/system/settings/update', {
            key,
            value: settings.value[key]
        })
        message.success("Updated!")
        saving.value = false
    }

    // Clean idle sessions
    const cleanIdle = async () => {
        const res = await axios.post('/system/clean-idle')
        message.success(`Deleted ${res.data.deleted_sessions} idle sessions`)
    }

    // Clean guest sessions (no user_id)
    const cleanGuest = async () => {
        const res = await axios.post('/system/clean-guest')
        message.success(`Deleted ${res.data.deleted_guest_sessions} guest sessions`)
    }
    // Auto refresh active sessions every 10s
    setInterval(async () => {
        const ses = await axios.get('/system/active-sessions')
        activeSessions.value = ses.data.active_sessions
    }, 10000)

    onMounted(loadData)

    import SystemHealth from './SystemHealth.vue'

</script>


<template>
    <AuthenticatedLayout>

        <!-- Page Title -->
        <div class="page-title">
            <SettingOutlined class="icon" />
            <h1>ការគ្រប់គ្រងប្រព័ន្ធ • System Performance</h1>
        </div>

        <SystemHealth/>

        <a-row :gutter="[24, 24]">

            <!-- Active Sessions -->
            <a-col :xs="24" :lg="12">
                <a-card class="summary-card">
                    <div class="summary-content">
                        <DashboardOutlined class="summary-icon" />
                        <div>
                            <h2>{{ activeSessions }}</h2>
                            <p>Session សកម្ម • Active Sessions</p>
                        </div>
                    </div>
                </a-card>
            </a-col>

            <!-- Global Rate Limit -->
            <a-col :xs="24" :lg="12">
                <a-card class="summary-card">
                    <div class="summary-content">
                        <ThunderboltOutlined class="summary-icon yellow" />
                        <div>
                            <h2>{{ settings.max_requests_per_minute }}</h2>
                            <p>កម្រិតសំណើ/នាទី • Requests / Minute</p>
                        </div>
                    </div>
                </a-card>
            </a-col>

        </a-row>


        <!-- MAIN FORM SETTINGS -->
        <a-row :gutter="[24, 24]" class="mt-4">

            <!-- SYSTEM CAPACITY -->
            <a-col :xs="24" :lg="12">
                <a-card title="🔥 សមត្ថភាពប្រព័ន្ធ • System Capacity" class="block-card">

                    <div class="form-row">
                        <label>អ្នកប្រើសកម្មអតិបរមា • Max Active Users</label>
                        <a-input-number v-model:value="settings.max_active_users" :min="0" />
                        <a-button type="primary" @click="update('max_active_users')">រក្សាទុក • Save</a-button>
                    </div>

                    <div class="form-row">
                        <label>Session អស់សុពលភាព • Session Timeout (min)</label>
                        <a-input-number v-model:value="settings.session_timeout_minutes" :min="5" />
                        <a-button type="primary" @click="update('session_timeout_minutes')">រក្សាទុក • Save</a-button>
                    </div>

                </a-card>
            </a-col>


            <!-- RATE LIMITING -->
            <a-col :xs="24" :lg="12">
                <a-card title="⚡ ការកំណត់សំណើ • Rate Limiting" class="block-card">

                    <div class="form-row">
                        <label>សំណើ/នាទី • Requests / Minute</label>
                        <a-input-number v-model:value="settings.max_requests_per_minute" :min="10" />
                        <a-button type="primary" @click="update('max_requests_per_minute')">រក្សាទុក</a-button>
                    </div>

                    <div class="form-row">
                        <label>សំណើតាម IP • Requests per IP</label>
                        <a-input-number v-model:value="settings.max_requests_per_ip" :min="5" />
                        <a-button type="primary" @click="update('max_requests_per_ip')">រក្សាទុក</a-button>
                    </div>

                </a-card>
            </a-col>


            <!-- ABUSE PROTECTION -->
            <a-col :xs="24" :lg="12">
                <a-card title="🛡️ ការការពារបំពាន • Abuse Protection" class="block-card">

                    <div class="form-row">
                        <label>រាំងខ្ទប់ក្រោយ X ព្យាយាមខុស • Block After X Attempts</label>
                        <a-input-number v-model:value="settings.block_after_attempts" :min="1" />
                        <a-button type="primary" @click="update('block_after_attempts')">រក្សាទុក</a-button>
                    </div>

                    <div class="form-row">
                        <label>រយៈពេលរាំងខ្ទប់ • Block Duration (min)</label>
                        <a-input-number v-model:value="settings.block_duration_minutes" :min="1" />
                        <a-button type="primary" @click="update('block_duration_minutes')">រក្សាទុក</a-button>
                    </div>

                </a-card>
            </a-col>


            <!-- MAINTENANCE -->
      

            <a-col :xs="24" :lg="12">
                <a-card title="🧹 សម្អាតប្រព័ន្ធ • Maintenance Tools" class="block-card center">

                    <!-- Clean Idle Sessions -->
                    <a-button danger size="large" @click="cleanIdle">
                        <SyncOutlined /> សម្អាត Session អសកម្ម • Clean Idle Sessions
                    </a-button>

                    <br><br>

                    <!-- Clean Guest Sessions -->
                    <a-button type="primary" size="large" @click="cleanGuest">
                        <UsergroupAddOutlined /> សម្អាត Guest Sessions • Clean Guest Sessions
                    </a-button>

                </a-card>
            </a-col>


        </a-row>

        <a-row :gutter="[24, 24]" class="mt-4">

            <a-col :xs="24">
                <a-card title="🧪 សាកល្បង & ពន្យល់ • Test & Explanation" class="block-card">

                    <p>
                        <strong>🔰 1. វាការពារអ្វី?</strong><br>
                        • ការពារសមត្ថភាពប្រព័ន្ធ មិនឲ្យពេញពេក<br>
                        • ការពារការចូលប្រព័ន្ធច្រើនពេលមាន bot / attack<br>
                        • រក្សា Server CPU/RAM មិនឲ្យឡើងខ្លាំង<br>
                        • ការពារកុំឲ្យ Login/Payment/Error ជំរុញលឿនពេក<br>
                        <em>Protects system stability when too many users connect at once.</em>
                    </p>

                    <p>
                        <strong>🔍 2. សាកល្បង System Capacity (Test)</strong><br>
                        ✔ Step 1: ដាក់ <b>Max Active Users = 1</b> នៅខាងលើ<br>
                        ✔ Step 2: Login ជា User A (tab 1)<br>
                        ✔ Step 3: ព្យាយាម Login ជា User B (tab 2 / ឬ browser ផ្សេង)<br>
                        👉 ผล៖ User B នឹងឃើញ popup <b>“System Full”</b><br>
                        <em>This proves the protection is working.</em>
                    </p>

                    <p>
                        <strong>⚡ 3. Test Global Request Limit</strong><br>
                        ✔ Step 1: Set <b>Requests / Minute = 10</b><br>
                        ✔ Step 2: Refresh page quickly (press F5 repeatedly)<br>
                        👉 UI នឹងបង្ហាញ <b>Too many requests</b><br>
                        <em>Prevents overload from rapid API calls.</em>
                    </p>

                    <p>
                        <strong>🛡️ 4. Test Abuse Protection</strong><br>
                        ✔ Step 1: Set <b>Block After Attempts = 3</b><br>
                        ✔ Step 2: ព្យាយាម Login ខុស 3 ដង<br>
                        👉 System នឹងបង្ហាញ <b>Blocked</b> 30 minutes<br>
                        <em>Stops brute-force attacks.</em>
                    </p>

                    <p>
                        <strong>🧹 5. Test Idle Session Cleaner</strong><br>
                        ✔ Step 1: Set <b>Timeout = 1 minute</b><br>
                        ✔ Step 2: បោះឲ្យ Session នៅ idle 1 minute<br>
                        ✔ Step 3: Click <b>Clean Idle Sessions</b><br>
                        👉 Session ចាស់ៗ នឹងលុបចោល<br>
                        <em>Frees memory and improves performance.</em>
                    </p>

                    <p style="margin-top: 14px; color:#888;">
                        ✔ Features នេះធ្វើអោយប្រព័ន្ធមានស្ថេរភាព • stable • secure • professional.<br>
                        ✔ Recommended for systems with many users.
                    </p>

                </a-card>
            </a-col>

        </a-row>


    </AuthenticatedLayout>
</template>
