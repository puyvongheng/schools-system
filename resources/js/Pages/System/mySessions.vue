<script setup>
    import { ref, onMounted } from 'vue'
    import { useI18n } from 'vue-i18n'

    const { t } = useI18n()
    import axios from 'axios'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import PageHeader from '@/Pages/components/PageHeader.vue'
    import dayjs from 'dayjs'
    import relativeTime from 'dayjs/plugin/relativeTime'
    import { theme, message } from 'ant-design-vue'

    import {
        DeleteOutlined,
        SafetyCertificateOutlined,
        WindowsOutlined,
        AppleOutlined,
        AndroidOutlined,
        DesktopOutlined,
        CheckCircleOutlined,
        GlobalOutlined,
        ClockCircleOutlined
    } from '@ant-design/icons-vue'

    dayjs.extend(relativeTime)

    const { useToken } = theme
    const { token } = useToken()

    const sessions = ref([])
    const loading = ref(true)
    const clearingAll = ref(false)

    const getDeviceIcon = (platform) => {
        if (!platform) return DesktopOutlined
        const p = platform.toLowerCase()
        if (p.includes('win')) return WindowsOutlined
        if (p.includes('mac') || p.includes('ios') || p.includes('iphone'))
            return AppleOutlined
        if (p.includes('android')) return AndroidOutlined
        return DesktopOutlined
    }

    const fetchSessions = async () => {
        loading.value = true
        try {
            const res = await axios.get('/my-sessions')
            sessions.value = res.data
        } catch {
            message.error('Failed to load sessions')
        } finally {
            loading.value = false
        }
    }

    const deleteSession = async (id) => {
        try {
            await axios.delete(`/sessions/${id}`)
            sessions.value = sessions.value.filter(s => s.id !== id)
            message.success('Device logged out')
        } catch {
            message.error('Failed to remove session')
        }
    }

    const clearAllSessions = async () => {
        clearingAll.value = true
        try {
            await axios.delete('/sessions')
            await fetchSessions()
            message.success('All other devices logged out')
        } catch {
            message.error('Action failed')
        } finally {
            clearingAll.value = false
        }
    }

    const formatRelativeTime = (timestamp) =>
        dayjs.unix(timestamp).fromNow()

    onMounted(fetchSessions)
</script>





<template>
    <AuthenticatedLayout :header-title="t('active_sessions')">
        <!-- Header -->
        <PageHeader
            :title="t('active_sessions')"
            :sub-title="t('manage_sessions_desc')"
        >
            <template #title>
                <a-space>
                    <SafetyCertificateOutlined />
                    <span>{{ t('active_sessions') }}</span>
                </a-space>
            </template>

            <template #extra>
                <a-popconfirm title="Log out of all other devices?" @confirm="clearAllSessions">
                    <a-button type="primary" danger :loading="clearingAll" :disabled="sessions.length <= 1">
                       <DeleteOutlined />
                        Log Out All Devices
                    </a-button>
                </a-popconfirm>
           </template>
        </PageHeader>

      <!-- Loading -->
        <a-row v-if="loading" :gutter="[16, 16]">
            <a-col v-for="n in 3" :key="n" :xs="24" :md="12" :lg="8">
               <a-card :bordered="false">
                    <a-skeleton active :paragraph="{ rows: 3 }" />
                </a-card>
            </a-col>
        </a-row>

      <!-- Sessions -->
        <a-row v-else :gutter="[16, 16]">
            <a-col v-for="session in sessions" :key="session.id" :xs="24" :md="12" :lg="8">
               <a-card :bordered="false" :style="{
                    border:
                        session.is_current_device
                            ? `1px solid ${token.colorPrimary}`
                            : undefined
                }">
                    <!-- Card Header -->
                    <a-space justify="space-between" align="start" style="width: 100%">
                        <a-space align="center">
                            <a-avatar :style="{
                                backgroundColor: token.colorFillAlter,
                                color: token.colorPrimary
                            }">
                                <component :is="getDeviceIcon(session.agent_info?.platform)" />
                           </a-avatar>

                            <a-space direction="vertical" size="0">
                                <a-typography-text strong>
                                    {{ session.agent_info?.platform || 'Unknown OS' }}
                                </a-typography-text>
                               <a-typography-text type="secondary">
                                    {{ session.agent_info?.browser || 'Browser' }}
                                </a-typography-text>
                           </a-space>
                        </a-space>

                      <a-tag v-if="session.is_current_device" color="success">
                           <CheckCircleOutlined />
                           This Device
                        </a-tag>
                   </a-space>

                  <!-- Details -->
                   <a-space direction="vertical" size="small" style="margin-top: 12px">
                        <a-space>
                            <GlobalOutlined />
                            <span>
                                IP:
                                <a-typography-text code>
                                    {{ session.ip_address }}
                                </a-typography-text>
                            </span>
                        </a-space>

                        <a-space>
                            <ClockCircleOutlined />
                            <a-tooltip :title="dayjs
                                .unix(session.last_activity)
                                .format('YYYY-MM-DD HH:mm:ss')
                                ">
                                <span>
                                    Active {{ formatRelativeTime(session.last_activity) }}
                                </span>
                            </a-tooltip>
                       </a-space>
                    </a-space>

                  <!-- Technical Details -->
                    <a-collapse ghost expand-icon-position="right" style="margin-top: 12px">
                        <a-collapse-panel key="1" header="Technical Details">
                           <a-typography-paragraph :style="{
                                backgroundColor: token.colorFillQuaternary,
                                borderRadius: token.borderRadius + 'px',
                                padding: '8px'
                            }">
                                <pre style="margin: 0">
                            {{ session.agent_info?.device || 'Unknown Device' }}
                        </pre>
                            </a-typography-paragraph>
                        </a-collapse-panel>
                    </a-collapse>

                  <!-- Actions -->
                   <a-space justify="end" style="width: 100%; margin-top: 12px" v-if="!session.is_current_device">
                        <a-popconfirm title="Log out this device?" ok-text="Log Out" cancel-text="Cancel"
                            @confirm="deleteSession(session.id)">
                            <a-button type="text" danger size="small">
                                Remove Session
                            </a-button>
                        </a-popconfirm>
                   </a-space>
                </a-card>
            </a-col>
        </a-row>

      <!-- Empty -->
        <a-empty v-if="!loading && sessions.length === 0" description="No active sessions found"
            style="margin-top: 48px" />
    </AuthenticatedLayout>
</template>







