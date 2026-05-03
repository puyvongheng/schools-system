<script setup>
import ProfileLayout from './ProfileLayout.vue';
import Profile_Tap_Info from './Profile_Tap_Info.vue';
import { Head, Link } from '@inertiajs/vue3';
    import { 
        MailOutlined, 
        CameraOutlined, 
        CheckCircleOutlined, 
        LockOutlined, 
        SendOutlined, 
        EditOutlined, 
        WalletOutlined,
        HistoryOutlined,
        WarningOutlined,
        BellOutlined
    } from '@ant-design/icons-vue';
    import { ref, computed } from 'vue';
    import { useI18n } from 'vue-i18n';
    import { theme, message } from 'ant-design-vue';
    import { router } from '@inertiajs/vue3';

const { useToken } = theme;
const { token } = useToken();

const { t } = useI18n();

const props = defineProps({
    mustVerifyEmail: Boolean,
    status: String,
    record: Object
});

const user = computed(() => props.record);
const userInfo = computed(() => props.record?.user_information);

const avatarInput = ref(null);
const coverInput = ref(null);

const handleAvatarClick = () => avatarInput.value.click();
const handleCoverClick = () => coverInput.value.click();

const onAvatarChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        router.post(route('profile.avatar.update'), {
            avatar: file
        }, {
            forceFormData: true,
            onSuccess: () => message.success(t('profile_update_success'))
        });
    }
};

const onCoverChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        router.post(route('profile.cover.update'), {
            cover: file
        }, {
            forceFormData: true,
            onSuccess: () => message.success(t('profile_update_success'))
        });
    }
};
</script>

<template>
    <ProfileLayout :showBack="false">

        <a-space direction="vertical" :size="24" class="w-full">
            <!-- 🖼️ Cover & Avatar Section -->
            <a-card :bordered="false" :body-style="{ padding: 0 }" class="profile-header-card" data-aos="fade-down">
                <div class="cover-photo">
                    <img :src="userInfo?.cover ? `/storage/${userInfo.cover}` : 'https://images.unsplash.com/photo-1557683316-973673baf926?q=80&w=2029&auto=format&fit=crop'" alt="Cover" />
                    <div class="cover-overlay"></div>
                    <div class="cover-actions">
                        <a-button ghost size="small" class="update-cover-btn" shape="round" @click="handleCoverClick">
                            <CameraOutlined /> <span>{{ t('change_cover') }}</span>
                        </a-button>
                    </div>
                    <input type="file" ref="coverInput" hidden @change="onCoverChange" accept="image/*" />
                </div>
                
                <div class="profile-info-bar">
                    <a-row :gutter="[24, 24]" align="bottom">
                        <a-col :xs="24" :md="5" class="flex justify-center md:block">
                            <div class="avatar-wrapper shadow-premium" @click="handleAvatarClick">
                                <img :src="userInfo?.avatar ? `/storage/${userInfo.avatar}` : 'https://ui-avatars.com/api/?name=' + record.name + '&background=random&size=200'" class="avatar-img" />
                                <div class="avatar-overlay">
                                    <CameraOutlined />
                                </div>
                            </div>
                            <input type="file" ref="avatarInput" hidden @change="onAvatarChange" accept="image/*" />
                        </a-col>
                        <a-col :xs="24" :md="19">
                            <div class="user-meta">
                                <a-row type="flex" justify="space-between" align="bottom" :gutter="[16, 16]">
                                    <a-col :xs="24" :lg="10">
                                        <a-space direction="vertical" :size="4">
                                        
                                            <a-typography-text type="secondary" class="user-email">
                                                <MailOutlined /> {{ record.email }}
                                                <a-tooltip :title="record.email_verified_at ? 'ផ្ទៀងផ្ទាត់រួច' : 'មិនទាន់ផ្ទៀងផ្ទាត់'">
                                                    <CheckCircleOutlined v-if="record.email_verified_at" style="color: #52c41a; font-size: 14px;" />
                                                    <a-typography-link v-else :href="route('verification.notice')" style="font-size: 12px; margin-left: 4px;">
                                                        (ផ្ទៀងផ្ទាត់ឥឡូវនេះ)
                                                    </a-typography-link>
                                                </a-tooltip>
                                            </a-typography-text>

                                                <a-space :size="8">
                                                <a-typography-title :level="2" class="user-name" style="margin: 0;">
                                                    {{ userInfo?.full_name_kh || record.name }}
                                                </a-typography-title>
                                            </a-space>
                                        </a-space>
                                    </a-col>
                                    
                                    <a-col :xs="24" :lg="14">
                                        <div class="nav-button-line md:text-right">
                                            <a-space wrap>
                                                <Link :href="route('profile.edit')">
                                                    <a-button type="primary" shape="round">
                                                        <template #icon><EditOutlined /></template>
                                                        {{ t('edit_profile') }}
                                                    </a-button>
                                                </Link>
                                                <Link :href="route('profile.security')">
                                                    <a-button shape="round">
                                                        <template #icon><LockOutlined /></template>
                                                        {{ t('security') }}
                                                    </a-button>
                                                </Link>
                                                <Link :href="route('profile.sessions')">
                                                    <a-button shape="round">
                                                        <template #icon><HistoryOutlined /></template>
                                                        {{ t('active_sessions') }}
                                                    </a-button>
                                                </Link>
                                                <Link :href="route('profile.danger')">
                                                    <a-button shape="round" danger>
                                                        <template #icon><WarningOutlined /></template>
                                                        {{ t('danger_zone') }}
                                                    </a-button>
                                                </Link>
                                                <Link href="/wallet">
                                                    <a-button shape="round">
                                                        <template #icon><WalletOutlined /></template>
                                                        {{ t('wallet') }}
                                                    </a-button>
                                                </Link>
                                                <Link :href="route('profile.notifications')">
                                                    <a-button shape="round">
                                                        <template #icon><BellOutlined /></template>
                                                        {{ t('notification_settings') }}
                                                    </a-button>
                                                </Link>
                                                <Link :href="route('profile.telegram')">
                                                    <a-button shape="round">
                                                        <template #icon><SendOutlined /></template>
                                                        {{ t('telegram') }}
                                                    </a-button>
                                                </Link>
                                            </a-space>
                                        </div>
                                    </a-col>
                                </a-row>
                            </div>
                        </a-col>
                    </a-row>
                </div>
            </a-card>
            <a-row>
                <a-col :span="24">
                    <Profile_Tap_Info :record="record" :mustVerifyEmail="mustVerifyEmail" :status="status" />
                </a-col>
            </a-row>
        </a-space>
    </ProfileLayout>
</template>

<style scoped>

.profile-header-card {
    background: v-bind('token.colorBgContainer');
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
}

.cover-photo {
    height: 200px;
    width: 100%;
    position: relative;
}

.cover-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.cover-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, rgba(0,0,0,0.5), transparent);
}

.cover-actions {
    position: absolute;
    bottom: 16px;
    right: 20px;
    z-index: 5;
}

.profile-info-bar {
    padding: 0 30px 24px 30px;
    margin-top: -60px;
}

.avatar-wrapper {
    width: 140px;
    height: 140px;
    border-radius: 28px;
    border: 6px solid v-bind('token.colorBgContainer');
    background: v-bind('token.colorBgContainer');
    overflow: hidden;
    position: relative;
    z-index: 2;
    cursor: pointer;
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
}

.avatar-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.avatar-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
    opacity: 0;
    transition: all 0.3s;
}

.avatar-wrapper:hover .avatar-overlay {
    opacity: 1;
}

.user-meta {
    padding-bottom: 8px;
    flex: 1;
}

.user-name {
    font-size: clamp(1.4rem, 4vw, 2rem);
    font-weight: 800;
    margin: 0;
    letter-spacing: -0.5px;
}

.verified-icon {
    color: v-bind('token.colorPrimary');
    font-size: 22px;
}

.user-email {
    margin: 8px 0 0 0;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 15px;
    font-weight: 500;
}

@media (max-width: 768px) {
    .avatar-wrapper {
        width: 110px;
        height: 110px;
    }
}
</style>