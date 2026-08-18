<script setup>
    import { Head } from '@inertiajs/vue3';
    import { Deferred } from '@inertiajs/vue3';
    import PageHeader from '@/Pages/components/PageHeader.vue';
    import {
        DesktopOutlined,
        MobileOutlined,
        DeleteOutlined,
        SyncOutlined,
        SafetyCertificateOutlined,
        GlobalOutlined,
        ClockCircleOutlined,
        EnvironmentOutlined,
        CompassOutlined,
        LaptopOutlined
    } from '@ant-design/icons-vue';
    import { ref, watch } from 'vue';
    import { message, Modal } from 'ant-design-vue';
    import axios from 'axios';
    import Btn from '@/Pages/components/buttons/Btn.vue';

    const props = defineProps({
        record: Object,
        sessions: Array
    });

    const sessions = ref(props.sessions || { data: [] });
    const loading = ref(false);

    watch(() => props.sessions, (newVal) => {
        if (newVal) {
            sessions.value = newVal;
        }
    }, { immediate: true });

    const fetchSessions = async (page = 1) => {
        loading.value = true;
        try {
            const response = await axios.get(route('my-sessions', { page }));
            sessions.value = response.data;
        } catch (error) {
            console.error('Error fetching sessions:', error);
            message.error('Error refreshing sessions');
        } finally {
            loading.value = false;
        }
    };

    const deleteSession = async (id) => {
        try {
            await axios.delete(route('sessions.destroy', id));
            message.success('Session terminated successfully');
            fetchSessions();
        } catch (error) {
            message.error('Failed to terminate session');
        }
    };

    const logoutOtherSessions = () => {
        Modal.confirm({
            title: 'Terminate other active sessions?',
            icon: '⚠️',
            content: 'This will log you out of all other devices except this one.',
            okText: 'Yes, log out others',
            okType: 'danger',
            async onOk() {
                try {
                    await axios.delete(route('sessions.clear-all'));
                    message.success('All other sessions terminated');
                    fetchSessions();
                } catch (error) {
                    message.error('Failed to clear sessions');
                }
            }
        });
    };
</script>

<template>

        <PageHeader title="Login Activity & Security" sub-title="Protect your account by managing active sessions.">
            <template #extra>
                <a-space>
                    <Btn @click="fetchSessions" :loading="loading" :icon-name="SyncOutlined" text="Refresh" />
                    <Btn danger @click="logoutOtherSessions" gradient="danger" :icon-name="DeleteOutlined"
                        text="Sign out other devices" />
                </a-space>
            </template>
        </PageHeader>


            <Deferred data="sessions">
                <template #fallback>
                    <a-row :gutter="[24, 24]">
                        <a-col v-for="i in 3" :key="i" :xs="24" :sm="24" :md="12" :lg="8" :xl="8">
                            <a-card>
                                <a-skeleton avatar active :paragraph="{ rows: 4 }" />
                            </a-card>
                        </a-col>
                    </a-row>
                </template>
                <div>
                    <a-list :grid="{ gutter: 24, xs: 1, sm: 1, md: 2, lg: 3, xl: 3, xxl: 4 }"
                        :data-source="sessions.data || sessions" :loading="loading" :pagination="sessions.total ? {
                            current: sessions.current_page,
                            pageSize: sessions.per_page,
                            total: sessions.total,
                            onChange: (page) => fetchSessions(page)
                        } : false">
                        <template #renderItem="{ item }">
                            <a-list-item>
                          
                                <a-badge-ribbon v-if="item.is_current_device" text="Active Now" color="green">
                                    <a-card hoverable>
                                        <template #title>

                                            <a-space size="middle"       
                                           class="p-3"             
>

                                                <a-avatar :size="30"  :style="{

                                                    backgroundColor: item.agent_info?.is_desktop ? '#e6f7ff' : '#f6ffed',
                                                    color: item.agent_info?.is_desktop ? '#1890ff' : '#52c41a'
                                                }">

                                                    <template #icon>
                                                        <DesktopOutlined v-if="item.agent_info?.is_desktop" />
                                                        <MobileOutlined v-else />
                                                    </template>
                                                </a-avatar>
                                                <a-typography-title :level="5" style="margin: 0">
                                                    {{ item.agent_info?.platform }}
                                                </a-typography-title>
                                            </a-space>
                                        </template>

                                        <a-space direction="vertical" size="middle" style="display: flex">
                                            <a-typography-text type="secondary">
                                                <a-space>
                                                    <LaptopOutlined v-if="item.agent_info?.is_desktop" />
                                                    <MobileOutlined v-else />
                                                    {{ item.agent_info?.browser }}
                                                </a-space>
                                            </a-typography-text>

                                            <a-space direction="vertical" size="small">
                                                <a-typography-text>
                                                    <a-space>
                                                        <EnvironmentOutlined style="color: #bfbfbf" />
                                                        <span style="color: #8c8c8c">Location:</span>
                                                        {{ item.location?.city || 'Unknown' }}, {{
                                                        item.location?.country || 'Unknown' }}
                                                    </a-space>
                                                </a-typography-text>

                                                <a-typography-text>
                                                    <a-space>
                                                        <CompassOutlined style="color: #bfbfbf" />
                                                        <span style="color: #8c8c8c">IP:</span>
                                                        <a-typography-text code>{{ item.ip_address
                                                            }}</a-typography-text>
                                                    </a-space>
                                                </a-typography-text>

                                                <a-typography-text>
                                                    <a-space>
                                                        <ClockCircleOutlined style="color: #bfbfbf" />
                                                        <span style="color: #8c8c8c">Seen:</span>
                                                        {{ item.last_active_human || 'Just now' }}
                                                    </a-space>
                                                </a-typography-text>
                                            </a-space>

                                            <a-divider style="margin: 12px 0" />

                                            <div v-if="!item.is_current_device">
                                                <a-popconfirm title="Sign out of this device?"
                                                    @confirm="deleteSession(item.id)">
                                                    <a-button danger type="link" block>
                                                        <template #icon>
                                                            <DeleteOutlined />
                                                        </template>
                                                        Terminate Session
                                                    </a-button>
                                                </a-popconfirm>
                                            </div>
                                            <a-typography-text v-else type="success"
                                                style="display: block; text-align: center">
                                                <SafetyCertificateOutlined /> Current Connection
                                            </a-typography-text>
                                        </a-space>
                                    </a-card>
                                </a-badge-ribbon>

                                <a-card v-else hoverable>
                                    <template #title>
                                        <a-space size="middle">
                                            <a-avatar :size="48" :style="{
                                                backgroundColor: item.agent_info?.is_desktop ? '#e6f7ff' : '#f6ffed',
                                                color: item.agent_info?.is_desktop ? '#1890ff' : '#52c41a'
                                            }">
                                                <template #icon>
                                                    <DesktopOutlined v-if="item.agent_info?.is_desktop" />
                                                    <MobileOutlined v-else />
                                                </template>
                                            </a-avatar>
                                            <a-typography-title :level="5" style="margin: 0">
                                                {{ item.agent_info?.platform }}
                                            </a-typography-title>
                                        </a-space>
                                    </template>

                                    <a-space direction="vertical" size="middle" style="display: flex">
                                        <a-typography-text type="secondary">
                                            <a-space>
                                                <LaptopOutlined v-if="item.agent_info?.is_desktop" />
                                                <MobileOutlined v-else />
                                                {{ item.agent_info?.browser }}
                                            </a-space>
                                        </a-typography-text>

                                        <a-space direction="vertical" size="small">
                                            <a-typography-text>
                                                <a-space>
                                                    <EnvironmentOutlined style="color: #bfbfbf" />
                                                    <span style="color: #8c8c8c">Location:</span>
                                                    {{ item.location?.city || 'Unknown' }}, {{ item.location?.country ||
                                                    'Unknown' }}
                                                </a-space>
                                            </a-typography-text>

                                            <a-typography-text>
                                                <a-space>
                                                    <CompassOutlined style="color: #bfbfbf" />
                                                    <span style="color: #8c8c8c">IP:</span>
                                                    <a-typography-text code>{{ item.ip_address }}</a-typography-text>
                                                </a-space>
                                            </a-typography-text>

                                            <a-typography-text>
                                                <a-space>
                                                    <ClockCircleOutlined style="color: #bfbfbf" />
                                                    <span style="color: #8c8c8c">Seen:</span>
                                                    {{ item.last_active_human || 'Just now' }}
                                                </a-space>
                                            </a-typography-text>
                                        </a-space>

                                        <a-divider style="margin: 12px 0" />

                                        <div v-if="!item.is_current_device">
                                            <a-popconfirm title="Sign out of this device?"
                                                @confirm="deleteSession(item.id)">
                                                <a-button danger type="link" block>
                                                    <template #icon>
                                                        <DeleteOutlined />
                                                    </template>
                                                    Terminate Session
                                                </a-button>
                                            </a-popconfirm>
                                        </div>
                                        <a-typography-text v-else type="success"
                                            style="display: block; text-align: center">
                                            <SafetyCertificateOutlined /> Current Connection
                                        </a-typography-text>
                                    </a-space>
                                </a-card>
                            </a-list-item>
                        </template>
                    </a-list>

                    <a-empty v-if="(!sessions.data || sessions.data.length === 0) && !loading" />
                </div>
            </Deferred>
</template>
