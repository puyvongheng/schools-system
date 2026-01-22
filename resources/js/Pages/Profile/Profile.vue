<template>

  <Head :title="'Profile'" />

    <AuthenticatedLayout :nav_top_phone="false" :headerTitle="t('profile.title')">
        <div class="profile-page-clean">
            <a-row justify="center">
                <a-col :xs="24" :sm="24" :md="22" :lg="20" :xl="18">

                    <div class="header-section">

                        <div class="cover-wrapper">
                            <img :src="coverImage" class="html-cover-img" alt="cover" />





                      
</div>
                        <div class="content-wrapper">
                            <a-row :gutter="[24, 24]" align="bottom">
                                <a-col :xs="24" :lg="16">
                                    <div class="identity-flex">
                                        <div class="avatar-holder">
                                           <!-- <img :src="avatarImage" class="html-avatar-img" alt="avatar" /> -->
                                            <a-image v-if="avatarImage" :width="140" :height="140" :src="avatarImage"
                                                style="border-radius: 30%; object-fit: cover; aspect-ratio: 1/1; border: 1px solid beige;">
                                            </a-image>

                                            <a-avatar v-if="!avatarImage" :size="46" :src="avatarImage" shape="square">
                                                <template #icon>
                                                    {{ record.user_information.first_name?.charAt(0) }}
                                                </template>
                                            </a-avatar>
                                            <!-- <span class="status-dot"></span> -->
                                        </div>
                                        <div class="text-holder">
                                           <a-typography-title :level="3">
                                                {{ userName }}
                                            </a-typography-title>

                                            <a-typography-text type="secondary">
                                                <MailOutlined /> {{ user.email }}
                                           </a-typography-text>
                                        </div>
                                    </div>
                                </a-col>

                              <a-col :xs="0" :lg="0">
                                    <div class="action-stats-flex">
                                        <div class="btn-group">
                                      
                                            <a-button type="primary" block @click="$inertia.visit('/profile/user/page')"
                                                class="btn-edit">
                                                {{ t('edit_profile') }}
                                            </a-button>
                                        </div>

                                        <div class="stats-row">
                                            <div class="s-item">
                                                <span class="v">12</span>
                                                <span class="l">Orders</span>
                                            </div>
                                            <div class="s-sep"></div>
                                            <div class="s-item">
                                                <span class="v">A+</span>
                                                <span class="l">Grade</span>
                                            </div>
                                            <div class="s-sep"></div>
                                            <div class="s-item">
                                                <span class="v">2.4k</span>
                                                <span class="l">Points</span>
                                            </div>
                                        </div>
                                    </div>
                                </a-col>
                            </a-row>
                        </div>
                    </div>

                    <div class="tabs-wrapper">
                        <Profile_Tap_Info />
                    </div>

                </a-col>
            </a-row>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import { computed } from 'vue';
    import { Head, usePage } from '@inertiajs/vue3';
    import { theme } from 'ant-design-vue';
    import { useI18n } from 'vue-i18n';
    import { EditOutlined, PhoneOutlined, MailOutlined, ShareAltOutlined } from '@ant-design/icons-vue';

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import Profile_Tap_Info from './Profile_Tap_Info.vue';

    const { useToken } = theme;
    const { token } = useToken();
    const { t } = useI18n();
    const page = usePage();

    const user = computed(() => page.props.auth.user);
    const userInfo = computed(() => user.value?.user_information);

    const userName = computed(() => {
        if (userInfo.value?.first_name || userInfo.value?.last_name) {
            return `${userInfo.value.first_name || ''} ${userInfo.value.last_name || ''}`;
        }
        return user.value?.name || 'User';
    });

    const userBio = computed(() => userInfo.value?.bio || t('no_bio') || 'No bio available');
    const contactId = computed(() => userInfo.value?.contact_id);

    const coverImage = computed(() =>
        userInfo.value?.cover ? `/storage/${userInfo.value.cover}` : 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=1200&q=80'
    );

    const avatarImage = computed(() =>
        userInfo.value?.avatar ? `/storage/${userInfo.value.avatar}` : `https://ui-avatars.com/api/?name=${userName.value}&background=random`
    );

    const shareProfile = () => {
        if (navigator.share) navigator.share({ title: userName.value, url: window.location.href });
    };
</script>

<style scoped>
    .profile-page-clean {
        padding: 20px 0;
        background: transparent;
    }

    /* 🃏 Container Card */
    .header-section {
        border-radius: 20px;
        overflow: hidden;
    }

    /* 🖼️ Cover Style (HTML IMG) */
    .cover-wrapper {
        height: 220px;
        width: 100%;
    }

    .html-cover-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
       background-color: #98989850;
    }

    .content-wrapper {
        padding: 0 32px 24px 32px;
    }

    /* 👤 Avatar Style (HTML IMG) */
    .identity-flex {
        display: flex;
        align-items: flex-end;
        gap: 20px;
        margin-top: -60px;
        /* Overlap cover */
    }

    .avatar-holder {
        position: relative;
        line-height: 0;
    }

    .html-avatar-img {
        width: 140px;
        height: 140px;
        border-radius: 50%;
        border: 5px solid #ffffff;
        object-fit: cover;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    }

    .status-dot {
        position: absolute;
        bottom: 12px;
        right: 8px;
        width: 20px;
        height: 20px;
        background: #52c41a;
        border: 3px solid #ffffff;
        border-radius: 50%;
    }

    .text-holder .u-name {
        font-size: 26px;
        font-weight: 700;
        margin: 0;
    }

    .text-holder .u-handle {
        color: v-bind('token.colorPrimary');
        font-weight: 600;
        margin: 0 0 8px 0;
    }

    .text-holder .u-bio {
        margin-bottom: 12px;
        max-width: 480px;
        font-size: 14px;
    }

    .u-badges {
        display: flex;
        gap: 12px;
    }

    .u-tag {
        font-size: 13px;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    /* 📊 Stats & Actions */
    .action-stats-flex {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 16px;
    }

    .btn-group {
        display: flex;
        gap: 10px;
        width: 100%;
        justify-content: flex-end;
    }

    .btn-edit {
        border-radius: 10px;
        font-weight: 600;
        height: 40px;
    }

    .stats-row {
        display: flex;
        align-items: center;
        gap: 20px;
        padding: 10px 20px;
        border-radius: 14px;
    }

    .s-item {
        text-align: center;
        min-width: 50px;
    }

    .s-item .v {
        display: block;
        font-size: 18px;
        font-weight: 700;
    }

    .s-item .l {
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .s-sep {
        width: 1px;
        height: 24px;
    }

  /* .tabs-wrapper {
        margin-top: 24px;
 } */

    /* 📱 Mobile Responsive (Using Media Queries for extra fine-tuning) */
    @media (max-width: 992px) {
        .identity-flex {
            flex-direction: column;
            align-items: center;
            text-align: center;
            margin-top: -50px;
        }

        .action-stats-flex {
            align-items: center;
            margin-top: 20px;
        }

        .content-wrapper {
            padding: 0 16px 20px;
        }

        .u-badges {
            justify-content: center;
        }

        .btn-group {
            justify-content: center;
        }
    }

    @media (max-width: 576px) {
        .cover-wrapper {
            height: 140px;
        }

        .html-avatar-img {
            width: 100px;
            height: 100px;
        }

        .status-dot {
            width: 16px;
            height: 16px;
            bottom: 8px;
            right: 5px;
        }

        .stats-row {
            width: 100%;
            justify-content: space-around;
        }
    }
</style>