<script setup>
import ProfileLayout from './ProfileLayout.vue';
import Profile_Tap_Info from './Profile_Tap_Info.vue';
import { Head } from '@inertiajs/vue3';
import { MailOutlined, CameraOutlined, CheckCircleOutlined } from '@ant-design/icons-vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { theme } from 'ant-design-vue';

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
</script>

<template>
    <ProfileLayout>
        <Head :title="t('profile') || 'ប្រូហ្វាយ'" />
        
        <div class="profile-main-content">
            <!-- 🖼️ Cover & Avatar Section -->
            <a-card :bordered="false" :body-style="{ padding: 0 }" class="profile-header-card" data-aos="fade-down">
                <div class="cover-photo">
                    <img :src="userInfo?.cover ? `/storage/${userInfo.cover}` : 'https://images.unsplash.com/photo-1557683316-973673baf926?q=80&w=2029&auto=format&fit=crop'" alt="Cover" />
                    <div class="cover-overlay"></div>
                    <div class="cover-actions">
                        <a-button ghost size="small" class="update-cover-btn" shape="round">
                            <CameraOutlined /> <span>{{ t('change_cover') || 'ប្តូររូបភាពក្បាល' }}</span>
                        </a-button>
                    </div>
                </div>
                
                <div class="profile-info-bar">
                    <div class="avatar-wrapper shadow-premium">
                        <img :src="userInfo?.avatar ? `/storage/${userInfo.avatar}` : 'https://ui-avatars.com/api/?name=' + record.name + '&background=random&size=200'" class="avatar-img" />
                        <div class="avatar-overlay">
                            <CameraOutlined />
                        </div>
                    </div>
                    <div class="user-meta">
                        <div class="flex items-center gap-2">
                             <h1 class="user-name" :style="{ color: token.colorTextHeading }">{{ userInfo?.full_name_kh || record.name }}</h1>
                             <CheckCircleOutlined class="verified-icon" />
                        </div>
                        <p class="user-email" :style="{ color: token.colorTextSecondary }">
                            <MailOutlined /> {{ record.email }}
                        </p>
                    </div>
                </div>
            </a-card>

            <!-- 📄 Information Tab Content -->
            <div class="mt-6">
                <!-- Profile_Tap_Info will show 'Information' tab by default -->
                <Profile_Tap_Info :record="record" :mustVerifyEmail="mustVerifyEmail" :status="status" />
            </div>
        </div>
    </ProfileLayout>
</template>

<style scoped>
.profile-main-content {
    display: flex;
    flex-direction: column;
}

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
    display: flex;
    align-items: flex-end;
    gap: 24px;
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
    .profile-info-bar {
        flex-direction: column;
        align-items: center;
        text-align: center;
        margin-top: -60px;
    }
    
    .avatar-wrapper {
        width: 110px;
        height: 110px;
    }
}
</style>