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
import Btn from '@/Pages/components/buttons/Btn.vue';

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
        <div class="flex flex-col gap-6 w-full">
            
            <!-- 🖼️ Cover & Avatar Section -->
            <div class="relative bg-white dark:bg-antdark rounded-[2rem] overflow-hidden shadow-xl dark:border dark:border-slate-800 transition-all duration-300" data-aos="fade-down">
                
                <!-- Cover Photo -->
                <div class="relative h-48 md:h-64 w-full group overflow-hidden">
                    <img :src="userInfo?.cover ? `/storage/${userInfo.cover}` : 'https://images.unsplash.com/photo-1557683316-973673baf926?q=80&w=2029&auto=format&fit=crop'" 
                        alt="Cover" 
                        class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105" />
                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent"></div>
                    
                    <div class="absolute bottom-4 right-4 z-10">
                        <Btn @click="handleCoverClick" 
                            class="!rounded-full !bg-white/10 hover:!bg-white/20 backdrop-blur-md border border-white/30 !text-white !text-xs !px-6"
                            :icon-name="CameraOutlined"
                            :text="t('change_cover')"
                        />
                    </div>
                    <input type="file" ref="coverInput" hidden @change="onCoverChange" accept="image/*" />
                </div>
                
                <!-- Profile Bar -->
                <div class="px-6 md:px-10 pb-8 -mt-16 md:-mt-20 relative z-20">
                    <div class="flex flex-col md:flex-row items-end gap-6 md:gap-8">
                        
                        <!-- Avatar -->
                        <div class="relative group cursor-pointer shrink-0 mx-auto md:mx-0" @click="handleAvatarClick">
                            <div class="w-32 h-32 md:w-40 md:h-40 rounded-[2.5rem] border-4 border-white dark:border-slate-900 bg-white dark:bg-slate-800 overflow-hidden shadow-2xl transition-transform duration-300 group-hover:scale-[1.02]">
                                <img :src="userInfo?.avatar ? `/storage/${userInfo.avatar}` : 'https://ui-avatars.com/api/?name=' + record.name + '&background=random&size=200'" 
                                    class="w-full h-full object-cover" />
                                <div class="absolute inset-0 bg-black/40 flex items-center justify-center text-white text-3xl opacity-0 group-hover:opacity-100 transition-opacity duration-300 rounded-[2.5rem]">
                                    <CameraOutlined />
                                </div>
                            </div>
                            <input type="file" ref="avatarInput" hidden @change="onAvatarChange" accept="image/*" />
                        </div>

                        <!-- User Info & Actions -->
                        <div class="flex-1 w-full pb-2 text-center md:text-left">
                            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                                
                                <div class="space-y-1">
                                    <div class="flex items-center justify-center md:justify-start gap-2 text-slate-500 dark:text-slate-400 text-sm mb-1">
                                        <MailOutlined />
                                        <a-typography-text class="!text-slate-500 dark:!text-slate-400 !text-sm">{{ record.email }}</a-typography-text>
                                        <a-tooltip :title="record.email_verified_at ? 'ផ្ទៀងផ្ទាត់រួច' : 'មិនទាន់ផ្ទៀងផ្ទាត់'">
                                            <CheckCircleOutlined v-if="record.email_verified_at" class="text-emerald-500" />
                                            <Link v-else :href="route('verification.notice')" class="text-blue-500 hover:underline">
                                                <a-typography-text class="!text-blue-500 !text-xs">(ផ្ទៀងផ្ទាត់ឥឡូវនេះ)</a-typography-text>
                                            </Link>
                                        </a-tooltip>
                                    </div>
                                    <a-typography-title :level="1" class="!text-3xl md:!text-4xl !text-slate-900 dark:!text-white !leading-tight !m-0">
                                        {{ userInfo?.full_name_kh || record.name }}
                                    </a-typography-title>
                                </div>

                                <!-- Action Buttons -->
                                <div class="flex flex-wrap justify-center md:justify-start gap-2">
                                    <Btn routeName="profile.security" :iconName="LockOutlined" :text="t('security')" shape="round" />
                                    <Btn routeName="profile.sessions" :iconName="HistoryOutlined" :text="t('active_sessions')" shape="round" />
                                    <Btn routeName="profile.notifications" :iconName="BellOutlined" :text="t('notification_settings')" shape="round" />
                                    <Btn routeName="profile.telegram" :iconName="SendOutlined" :text="t('telegram')" shape="round" />
                                    <Btn href="/wallet" :iconName="WalletOutlined" :text="t('wallet')" shape="round" />
                                    <Btn routeName="profile.danger" :iconName="WarningOutlined" :text="t('danger_zone')" shape="round" danger />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab Info Section -->
            <div class="w-full">
                <Profile_Tap_Info :record="record" :mustVerifyEmail="mustVerifyEmail" :status="status" />
            </div>
        </div>
    </ProfileLayout>
</template>

<style scoped>
/* Keep custom fonts and simple transitions if needed */
</style>





