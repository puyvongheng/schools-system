<template>
    <div class="flex flex-col gap-8 w-full">
        
        <!-- 👨‍🎓 Personal Information Section -->
        <div class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden transition-all duration-300">
            <div class="px-8 py-6 border-b dark:border-slate-800 flex items-center gap-3">
                <UserOutlined class="text-xl" :style="{ color: token.colorPrimary }" />
                <a-typography-title :level="3" class="!text-lg !text-slate-900 dark:!text-white !m-0">{{ t('personal_information') }}</a-typography-title>
            </div>

            <div class="p-8">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
                    <!-- Row 1 -->
                    <div class="space-y-1.5">
                        <a-typography-text class="!text-[10px] !text-slate-400">{{ t('code') || 'កូដ' }}</a-typography-text>
                        <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">
                            <span class="px-3 py-1 rounded-lg bg-slate-100 dark:bg-white/5 font-mono text-primary" :style="{ color: token.colorPrimary }">
                                {{ teacher?.code || student?.code || 'N/A' }}
                            </span>
                        </a-typography-text>
                    </div>

                    <div class="space-y-1.5">
                        <a-typography-text class="!text-[10px] !text-slate-400">{{ t('your_email') || 'អ៊ីម៉ែលរបស់អ្នក' }}</a-typography-text>
                        <div class="flex flex-col items-start gap-1">
                            <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !break-all">{{ user?.email || 'N/A' }}</a-typography-text>
                            <div v-if="user?.email_verified_at" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-500 text-[10px]">
                                <CheckCircleOutlined /> <a-typography-text class="!text-emerald-500 !text-[10px]">{{ formatDate(user.email_verified_at) }}</a-typography-text>
                            </div>
                            <div v-else class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-500/10 text-amber-500 text-[10px]">
                                <ExclamationCircleOutlined /> <a-typography-text class="!text-amber-500 !text-[10px]">មិនទាន់ផ្ទៀងផ្ទាត់</a-typography-text>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <a-typography-text class="!text-[10px] !text-slate-400">{{ t('phone_number') || 'លេខទូរស័ព្ទ' }}</a-typography-text>
                        <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ userInfo?.phone || 'N/A' }}</a-typography-text>
                    </div>

                    <!-- Role Specific -->
                    <div v-if="teacher" class="space-y-1.5">
                        <a-typography-text class="!text-[10px] !text-slate-400">{{ t('position') || 'តួនាទី' }}</a-typography-text>
                        <a-typography-text class="!text-sm !text-primary !block" :style="{ color: token.colorPrimary }">{{ teacher?.position }}</a-typography-text>
                    </div>

                    <div v-if="student" class="space-y-1.5">
                        <a-typography-text class="!text-[10px] !text-slate-400">{{ t('registered_year') || 'ចុះឈ្មោះនៅឆ្នាំ' }}</a-typography-text>
                        <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ student?.academic_year?.name }}</a-typography-text>
                    </div>

                    <div v-if="student" class="space-y-1.5">
                        <a-typography-text class="!text-[10px] !text-slate-400">{{ t('generation') || 'ជំនាន់' }}</a-typography-text>
                        <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ student?.generation?.name }}</a-typography-text>
                    </div>

                    <div class="space-y-1.5">
                        <a-typography-text class="!text-[10px] !text-slate-400">{{ t('gender') || 'ភេទ' }}</a-typography-text>
                        <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">
                            <template v-if="userInfo?.gender === 'female'">ស្រី</template>
                            <template v-else-if="userInfo?.gender === 'male'">ប្រុស</template>
                            <template v-else>{{ userInfo?.gender || 'N/A' }}</template>
                        </a-typography-text>
                    </div>

                    <div class="space-y-1.5">
                        <a-typography-text class="!text-[10px] !text-slate-400">{{ t('name') || 'ឈ្មោះ' }}</a-typography-text>
                        <a-typography-text class="!text-sm !text-primary !block" :style="{ color: token.colorPrimary }">{{ userInfo?.full_name_kh || 'N/A' }}</a-typography-text>
                    </div>

                    <div class="space-y-1.5">
                        <a-typography-text class="!text-[10px] !text-slate-400">{{ t('latin_name') || 'ឈ្មោះឡាតាំង' }}</a-typography-text>
                        <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ userInfo?.full_latin_name || 'N/A' }}</a-typography-text>
                    </div>

                    <div class="space-y-1.5">
                        <a-typography-text class="!text-[10px] !text-slate-400">{{ t('dob') || 'ថ្ងៃខែឆ្នាំកំណើត' }}</a-typography-text>
                        <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ formatDate(userInfo?.dob) }}</a-typography-text>
                    </div>

                    <div class="space-y-1.5">
                        <a-typography-text class="!text-[10px] !text-slate-400">Profession</a-typography-text>
                        <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">
                            {{ teacher ? 'Teacher' : (student ? 'Student' : userInfo?.profession) || 'N/A' }}
                        </a-typography-text>
                    </div>
                </div>

                <!-- Addresses -->
                <div class="mt-8 space-y-6">
                    <div v-if="userInfo?.birth_address" class="space-y-1.5 p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                        <a-typography-text class="!text-[10px] !text-slate-400">Birth Address</a-typography-text>
                        <div class="flex items-center gap-2 text-sm text-slate-900 dark:text-white">
                            <EnvironmentOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                            <a-typography-text class="!text-sm !text-slate-900 dark:!text-white">{{ userInfo.birth_address.address_line1 }}</a-typography-text>
                        </div>
                    </div>

                    <div v-if="userInfo?.current_address" class="space-y-1.5 p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                        <a-typography-text class="!text-[10px] !text-slate-400">{{ t('current_residence') || 'ទីលំនៅបច្ចុប្បន្ន' }}</a-typography-text>
                        <div class="flex items-center gap-2 text-sm text-slate-900 dark:text-white">
                            <GlobalOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                            <a-typography-text class="!text-sm !text-slate-900 dark:!text-white">{{ userInfo.current_address.address_line1 }}</a-typography-text>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🏫 Teaching Information (Only for Teachers) -->
        <div v-if="teacher" class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden transition-all duration-300">
            <div class="px-8 py-6 border-b dark:border-slate-800 flex items-center gap-3">
                <ReadOutlined class="text-xl" :style="{ color: token.colorPrimary }" />
                <a-typography-title :level="3" class="!text-lg !text-slate-900 dark:!text-white !m-0">{{ t('taught_subjects') || 'មុខវិជ្ជាបង្រៀន' }}</a-typography-title>
            </div>
            <div class="p-8">
                <div v-if="teacher?.subjects?.length" class="flex flex-wrap gap-3">
                    <a-typography-text v-for="subject in teacher.subjects" :key="subject.id" 
                        class="!px-5 !py-2.5 !rounded-2xl !bg-purple-500/10 !text-purple-600 dark:!text-purple-400 !text-sm !border !border-purple-500/20">
                        {{ subject.name }}
                    </a-typography-text>
                </div>
                <div v-else class="text-center py-12 text-slate-400">
                    <a-empty :description="t('no_taught_subjects') || 'មិនមានមុខវិជ្ជាបង្រៀន'" />
                </div>
            </div>
        </div>

        <!-- 👩‍👦 Family Information (Only for Students) -->
        <div v-if="student">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Mother Card -->
                <div class="bg-white dark:bg-antdark rounded-[2.5rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden border-l-[6px] border-pink-500 transition-all duration-300">
                    <div class="px-8 py-6 border-b dark:border-slate-800 flex items-center gap-3">
                        <WomanOutlined class="text-xl text-pink-500" />
                        <a-typography-title :level="3" class="!text-lg !text-slate-900 dark:!text-white !m-0">{{ t('mother') || 'ម្តាយ' }}</a-typography-title>
                    </div>
                    <div class="p-8 grid grid-cols-2 gap-6">
                        <div class="space-y-1">
                            <a-typography-text class="!text-[10px] !text-slate-400">{{ t('name') }}</a-typography-text>
                            <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ mom?.full_name || 'N/A' }}</a-typography-text>
                        </div>
                        <div class="space-y-1">
                            <a-typography-text class="!text-[10px] !text-slate-400">{{ t('latin_name') }}</a-typography-text>
                            <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ mom?.full_latin_name || 'N/A' }}</a-typography-text>
                        </div>
                        <div class="space-y-1">
                            <a-typography-text class="!text-[10px] !text-slate-400">Profession</a-typography-text>
                            <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ mom?.profession || 'N/A' }}</a-typography-text>
                        </div>
                        <div class="space-y-1">
                            <a-typography-text class="!text-[10px] !text-slate-400">{{ t('phone_number') }}</a-typography-text>
                            <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ mom?.phone || 'N/A' }}</a-typography-text>
                        </div>
                    </div>
                </div>

                <!-- Father Card -->
                <div class="bg-white dark:bg-antdark rounded-[2.5rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden border-l-[6px] border-blue-500 transition-all duration-300">
                    <div class="px-8 py-6 border-b dark:border-slate-800 flex items-center gap-3">
                        <ManOutlined class="text-xl text-blue-500" />
                        <a-typography-title :level="3" class="!text-lg !text-slate-900 dark:!text-white !m-0">{{ t('father') || 'ឪពុក' }}</a-typography-title>
                    </div>
                    <div class="p-8 grid grid-cols-2 gap-6">
                        <div class="space-y-1">
                            <a-typography-text class="!text-[10px] !text-slate-400">{{ t('name') }}</a-typography-text>
                            <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ dad?.full_name || 'N/A' }}</a-typography-text>
                        </div>
                        <div class="space-y-1">
                            <a-typography-text class="!text-[10px] !text-slate-400">{{ t('latin_name') }}</a-typography-text>
                            <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ dad?.full_latin_name || 'N/A' }}</a-typography-text>
                        </div>
                        <div class="space-y-1">
                            <a-typography-text class="!text-[10px] !text-slate-400">Profession</a-typography-text>
                            <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ dad?.profession || 'N/A' }}</a-typography-text>
                        </div>
                        <div class="space-y-1">
                            <a-typography-text class="!text-[10px] !text-slate-400">{{ t('phone_number') }}</a-typography-text>
                            <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ dad?.phone || 'N/A' }}</a-typography-text>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🎭 Role Section -->
        <div class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden transition-all duration-300">
            <div class="px-8 py-6 border-b dark:border-slate-800 flex items-center gap-3">
                <SafetyCertificateTwoTone two-tone-color="#52c41a" class="text-xl" />
                <a-typography-title :level="3" class="!text-lg !text-slate-900 dark:!text-white !m-0">{{ t('role.current_role') || 'Current Role' }}</a-typography-title>
            </div>
            <div class="p-8 flex flex-wrap gap-3">
                <!-- Student -->
                <a-typography-text v-if="user?.student" class="!inline-flex !items-center !gap-2 !px-5 !py-2.5 !rounded-2xl !bg-blue-500/10 !text-blue-600 dark:!text-blue-400 !text-sm !border !border-blue-500/20">
                    <BookOutlined /> Student
                </a-typography-text>
 
                <!-- Teacher -->
                <a-typography-text v-else-if="user?.teacher" class="!inline-flex !items-center !gap-2 !px-5 !py-2.5 !rounded-2xl !bg-emerald-500/10 !text-emerald-600 dark:!text-emerald-400 !text-sm !border !border-emerald-500/20">
                    <AppstoreOutlined /> Teacher
                </a-typography-text>
 
                <!-- Admin/Other Roles -->
                <template v-if="user?.roles?.length">
                    <a-typography-text v-for="role in user.roles" :key="role.id" 
                        class="!inline-flex !items-center !gap-2 !px-5 !py-2.5 !rounded-2xl !bg-amber-500/10 !text-amber-600 dark:!text-amber-400 !text-sm !border !border-amber-500/20">
                        <LockOutlined /> {{ role.name }}
                    </a-typography-text>
                </template>
 
                <!-- Fallback -->
                <a-typography-text v-if="!user?.student && !user?.teacher && !user?.roles?.length" 
                    class="!inline-flex !items-center !gap-2 !px-5 !py-2.5 !rounded-2xl !bg-slate-500/10 !text-slate-600 dark:!text-slate-400 !text-sm !border !border-slate-500/20">
                    <QuestionCircleOutlined /> Guest User
                </a-typography-text>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import dayjs from 'dayjs';
import { theme } from 'ant-design-vue';

// Icons
import {
    UserOutlined, AppstoreOutlined, LockOutlined, BookOutlined,
    SafetyCertificateTwoTone, QuestionCircleOutlined, SolutionOutlined,
    ReadOutlined, WalletOutlined, SettingOutlined, MailOutlined,
    PhoneOutlined, CalendarOutlined, TeamOutlined, ManOutlined,
    WomanOutlined, IdcardOutlined, EnvironmentOutlined, GlobalOutlined,
    ExclamationCircleOutlined, CheckCircleOutlined
} from '@ant-design/icons-vue';

// Props
const props = defineProps({
    mustVerifyEmail: Boolean,
    status: String,
    record: Object, 
});

// Hooks
const { t } = useI18n();
const page = usePage();
const { useToken } = theme;
const { token } = useToken();

// Computed User Data
const user = computed(() => props.record || page.props.auth.user);
const userInfo = computed(() => user.value?.user_information);
const student = computed(() => user.value?.student);
const teacher = computed(() => user.value?.teacher);
const mom = computed(() => userInfo.value?.mom);
const dad = computed(() => userInfo.value?.dad);

// Helper
const formatDate = (date) => date ? dayjs(date).format('DD MMM YYYY') : '................';
</script>

<style scoped>
</style>





