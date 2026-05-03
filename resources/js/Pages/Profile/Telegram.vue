<script setup>
import ProfileLayout from './ProfileLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import TelegramUsersForm from '@/Pages/Educational/UserInformation/telegram_usersForm.vue';
import { 
    SendOutlined, 
    InfoCircleOutlined, 
    CheckCircleOutlined,
    CloseCircleOutlined,
    UserOutlined,
    IdcardOutlined,
    LinkOutlined
} from '@ant-design/icons-vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { theme } from 'ant-design-vue';

const { useToken } = theme;
const { token } = useToken();

const { t } = useI18n();
const page = usePage();

const props = defineProps({
    record: Object,
    bot_username: String,
    connect_url: String
});

const userInfo = computed(() => props.record?.user_information);
const telegramUser = computed(() => props.record?.telegram_user);

const handleConnect = () => {
    window.open(props.connect_url, '_blank');
};
</script>

<template>
    <ProfileLayout :title="t('telegram_sync')" :subTitle="t('telegram_notifications_desc')">
        <Head :title="t('telegram_sync')" />

        <a-space direction="vertical" :size="24" style="width: 100%;">
            <!-- 📱 Status Card -->
            <a-card :bordered="false">
                <a-row :gutter="[24, 24]" align="middle">
                    <a-col :xs="24" :md="18">
                        <a-space direction="vertical" :size="12">
                            <a-tag v-if="telegramUser" color="success">
                                <template #icon><CheckCircleOutlined /></template>
                                {{ t('connected') }}
                            </a-tag>
                            <a-tag v-else color="error">
                                <template #icon><CloseCircleOutlined /></template>
                                {{ t('not_connected') }}
                            </a-tag>

                            <a-typography-title :level="4" style="margin: 0;">
                                {{ t('telegram_notifications') }}
                            </a-typography-title>
                            <a-typography-paragraph type="secondary" style="margin: 0;">
                                {{ t('telegram_notifications_desc') }}
                            </a-typography-paragraph>
                        </a-space>
                    </a-col>
                    <a-col :xs="24" :md="6" style="text-align: center;">
                        <a-avatar 
                            :size="72" 
                            src="https://upload.wikimedia.org/wikipedia/commons/8/82/Telegram_logo.svg"
                            shape="square"
                            :style="{ borderRadius: '18px', background: token.colorBgContainer, padding: '12px', border: `1px solid ${token.colorBorderSecondary}` }"
                        />
                    </a-col>
                </a-row>
            </a-card>

            <!-- 🔗 Connected Info -->
            <a-card v-if="telegramUser" :bordered="false" :title="t('telegram') + ' ' + t('information')">
                <template #extra>
                    <a-tag color="processing"><CheckCircleOutlined /> {{ t('connected') }}</a-tag>
                </template>
                <a-row :gutter="[24, 24]">
                    <a-col :xs="24" :sm="12">
                        <a-card :bordered="false" :style="{ background: token.colorInfoBg, borderRadius: '16px' }">
                            <a-space align="center" :size="16">
                                <a-avatar :size="48" :style="{ background: token.colorInfo }">
                                    <template #icon><IdcardOutlined /></template>
                                </a-avatar>
                                <a-space direction="vertical" :size="0">
                                    <a-typography-text type="secondary" style="font-size: 12px;">
                                        TELEGRAM ID
                                    </a-typography-text>
                                    <a-typography-text strong style="font-size: 18px; font-family: monospace;">
                                        {{ telegramUser.telegram_id }}
                                    </a-typography-text>
                                </a-space>
                            </a-space>
                        </a-card>
                    </a-col>
                    <a-col :xs="24" :sm="12" v-if="telegramUser.username">
                        <a-card :bordered="false" :style="{ background: token.colorSuccessBg, borderRadius: '16px' }">
                            <a-space align="center" :size="16">
                                <a-avatar :size="48" :style="{ background: token.colorSuccess }">
                                    <template #icon><UserOutlined /></template>
                                </a-avatar>
                                <a-space direction="vertical" :size="0">
                                    <a-typography-text type="secondary" style="font-size: 12px;">
                                        USERNAME
                                    </a-typography-text>
                                    <a-typography-text strong style="font-size: 18px; font-family: monospace;">
                                        @{{ telegramUser.username }}
                                    </a-typography-text>
                                </a-space>
                            </a-space>
                        </a-card>
                    </a-col>
                </a-row>
            </a-card>

            <!-- 🔌 Connect Action -->
            <a-card v-else :bordered="false">
                <a-row justify="center">
                    <a-col :xs="24" :md="16" :lg="12">
                        <a-space direction="vertical" :size="20" style="width: 100%; text-align: center;">
                            <a-avatar :size="80" :style="{ background: token.colorPrimary }">
                                <template #icon><SendOutlined style="font-size: 36px;" /></template>
                            </a-avatar>

                            <a-typography-title :level="4" style="margin: 0;">
                                {{ t('connect_now') }}
                            </a-typography-title>
                            <a-typography-paragraph type="secondary" style="margin: 0;">
                                {{ t('connect_instr') }}
                                <a-typography-text strong> @{{ bot_username }}</a-typography-text>
                            </a-typography-paragraph>

                            <a-button 
                                type="primary" 
                                size="large" 
                                block 
                                @click="handleConnect"
                                :style="{ height: '50px', borderRadius: '14px', fontWeight: 700, fontSize: '16px' }"
                            >
                                <template #icon><LinkOutlined /></template>
                                {{ t('connect_now') }}
                            </a-button>
                        </a-space>
                    </a-col>
                </a-row>
            </a-card>

            <!-- 🛠️ Manual Entry -->
            <a-card :bordered="false">
                <a-collapse ghost expand-icon-position="right">
                    <a-collapse-panel key="manual" :header="t('manual_entry')">
                        <template #extra>
                            <InfoCircleOutlined />
                        </template>

                        <a-space direction="vertical" :size="16" style="width: 100%;">
                            <a-alert
                                v-if="!telegramUser"
                                type="info"
                                show-icon
                                :message="t('how_to_link')"
                                :description="t('how_to_link_desc')"
                            />

                            <TelegramUsersForm 
                                v-if="userInfo?.id"
                                :user-information-id="userInfo.id" 
                                mode="update"
                            />
                        </a-space>
                    </a-collapse-panel>
                </a-collapse>
            </a-card>
        </a-space>
    </ProfileLayout>
</template>