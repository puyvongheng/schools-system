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
    BellOutlined,
    UserOutlined,
    SafetyCertificateOutlined,
    ThunderboltOutlined,
    ReadOutlined,
    TeamOutlined,
    GlobalOutlined,
    IdcardOutlined,
    BankOutlined,
    StarOutlined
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
</script>

<template>
    <ProfileLayout :showBack="false">
        <div class="flex flex-col gap-6 w-full">
            
            <!-- 🖼️ Cover & Avatar Section -->
            <div class="relative bg-white dark:bg-antdark rounded-[2.5rem] overflow-hidden shadow-2xl dark:border dark:border-slate-800 transition-all duration-300" data-aos="fade-down">
                
                <!-- Cover Photo -->
                <div class="relative h-56 md:h-72 w-full group overflow-hidden">
                    <img :src="userInfo?.cover ? `/storage/${userInfo.cover}` : 'https://images.unsplash.com/photo-1579546929518-9e396f3cc809?q=80&w=2070&auto=format&fit=crop'" 
                        alt="Cover" 
                        class="w-full h-full object-cover transition-transform duration-1000 group-hover:scale-110 blur-[1px] group-hover:blur-0" 
                        @error="(e) => { e.target.src = '/img/Load_failed.webp' }"
                    />
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></div>
                </div>
                
                <!-- Profile Bar -->
                <div class="px-6 md:px-12 pb-10 -mt-20 md:-mt-24 relative z-20">
                    <div class="flex flex-col md:flex-row items-end gap-6 md:gap-10">
                        
                        <!-- Avatar -->
                        <div class="relative shrink-0 mx-auto md:mx-0">
                            <div class="w-36 h-36 md:w-48 md:h-48 rounded-[3rem] border-8 border-white dark:border-slate-900 bg-white dark:bg-slate-800 overflow-hidden shadow-[0_20px_50px_rgba(0,0,0,0.2)] transition-all duration-500">
                                <img :src="userInfo?.avatar ? `/storage/${userInfo.avatar}` : 'https://ui-avatars.com/api/?name=' + record.name + '&background=random&size=200'" 
                                    class="w-full h-full object-cover"
                                    @error="(e) => { e.target.src = '/img/Load_failed.webp' }"
                                />
                            </div>
                        </div>

                        <!-- User Info & Actions -->
                        <div class="flex-1 w-full pb-4 text-center md:text-left">
                            <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-6">
                                
                                <div class="space-y-2">
                                    <!-- Role Badges -->
                                    <div class="flex flex-wrap justify-center md:justify-start gap-2 mb-3">
                                        <a-tag v-for="role in record.roles" :key="role.id" :color="role.color" class="m-0 rounded-full !px-4 !py-0.5 !border-none shadow-sm font-bold uppercase text-[10px] tracking-wider d-inline-flex align-items-center">
                                            <template #icon v-if="role.icon"><component :is="role.icon" class="me-1" /></template>
                                            {{ role.display_name || role.name }}
                                        </a-tag>
                                    </div>

                                    <div class="flex items-center justify-center md:justify-start gap-3 text-slate-500 dark:text-slate-400 text-sm mb-2">
                                        <div class="flex items-center gap-1.5 bg-slate-100 dark:bg-white/5 px-3 py-1 rounded-full border border-slate-200 dark:border-white/10">
                                            <MailOutlined class="text-xs" />
                                            <a-typography-text class="!text-slate-600 dark:!text-slate-300 !text-xs fw-medium">{{ record.email }}</a-typography-text>
                                        </div>
                                        <a-tooltip :title="record.email_verified_at ? 'ផ្ទៀងផ្ទាត់រួច' : 'មិនទាន់ផ្ទៀងផ្ទាត់'">
                                            <CheckCircleOutlined v-if="record.email_verified_at" class="text-emerald-500 text-lg drop-shadow-sm" />
                                            <Link v-else :href="route('verification.notice')" class="text-blue-500 hover:underline">
                                                <a-tag color="warning" class="m-0 rounded-pill border-0 text-[10px] font-bold">VERIFY NOW</a-tag>
                                            </Link>
                                        </a-tooltip>
                                    </div>
                                    <h1 class="text-4xl md:text-5xl font-black text-slate-900 dark:text-white leading-tight m-0 tracking-tight">
                                        {{ userInfo?.full_name_kh || record.name }}
                                    </h1>
                                    <p v-if="userInfo?.full_name_en" class="text-slate-400 dark:text-slate-500 text-lg font-medium m-0">
                                        {{ userInfo.full_name_en }}
                                    </p>
                                </div>

                                <!-- Action Buttons -->
                                <div class="flex flex-wrap justify-center md:justify-start gap-2 xl:pb-2">
                                    <Btn routeName="profile.security" :iconName="LockOutlined" :text="t('security')" shape="round" class="!bg-slate-900 !text-white border-0 hover:!scale-105" />
                                    <Btn routeName="profile.sessions" :iconName="HistoryOutlined" :text="t('active_sessions')" shape="round" class="hover:!scale-105" />
                                    <Btn routeName="profile.notifications" :iconName="BellOutlined" :text="t('notification_settings')" shape="round" class="hover:!scale-105" />
                                    <Btn routeName="profile.telegram" :iconName="SendOutlined" :text="t('telegram')" shape="round" class="hover:!scale-105" />
                                    <Btn href="/wallet" :iconName="WalletOutlined" :text="t('wallet')" shape="round" class="hover:!scale-105" />
                                    <Btn routeName="profile.danger" :iconName="WarningOutlined" :text="t('danger_zone')" shape="round" danger class="hover:!scale-105" />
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





