<template>
    <div class="flex flex-col gap-8 w-full font-['Kantumruy_Pro']">
        
        <!-- 👨‍🎓 Personal Information Section -->
        <div class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden transition-all duration-300">
            <div class="px-8 py-6 border-b dark:border-slate-800 flex items-center gap-3">
                <UserOutlined class="text-xl" :style="{ color: token.colorPrimary }" />
                <h3 class="text-lg font-black text-slate-900 dark:text-white m-0">{{ t('personal_information') }}</h3>
            </div>

            <div class="p-8">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
                    <!-- Row 1 -->
                    <div class="space-y-1.5">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('code') || 'កូដ' }}</div>
                        <div class="text-sm font-bold text-slate-900 dark:text-white">
                            <span class="px-3 py-1 rounded-lg bg-slate-100 dark:bg-white/5 font-mono text-primary" :style="{ color: token.colorPrimary }">
                                {{ teacher?.code || student?.code || 'N/A' }}
                            </span>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('your_email') || 'អ៊ីម៉ែលរបស់អ្នក' }}</div>
                        <div class="flex flex-col items-start gap-1">
                            <span class="text-sm font-bold text-slate-900 dark:text-white break-all">{{ user?.email || 'N/A' }}</span>
                            <div v-if="user?.email_verified_at" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-500 text-[10px] font-black">
                                <CheckCircleOutlined /> {{ formatDate(user.email_verified_at) }}
                            </div>
                            <div v-else class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-500/10 text-amber-500 text-[10px] font-black">
                                <ExclamationCircleOutlined /> មិនទាន់ផ្ទៀងផ្ទាត់
                            </div>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('phone_number') || 'លេខទូរស័ព្ទ' }}</div>
                        <div class="text-sm font-bold text-slate-900 dark:text-white">{{ userInfo?.phone || 'N/A' }}</div>
                    </div>

                    <!-- Role Specific -->
                    <div v-if="teacher" class="space-y-1.5">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('position') || 'តួនាទី' }}</div>
                        <div class="text-sm font-bold text-primary" :style="{ color: token.colorPrimary }">{{ teacher?.position }}</div>
                    </div>

                    <div v-if="student" class="space-y-1.5">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('registered_year') || 'ចុះឈ្មោះនៅឆ្នាំ' }}</div>
                        <div class="text-sm font-bold text-slate-900 dark:text-white">{{ student?.academic_year?.name }}</div>
                    </div>

                    <div v-if="student" class="space-y-1.5">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('generation') || 'ជំនាន់' }}</div>
                        <div class="text-sm font-bold text-slate-900 dark:text-white">{{ student?.generation?.name }}</div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('gender') || 'ភេទ' }}</div>
                        <div class="text-sm font-bold text-slate-900 dark:text-white">
                            <template v-if="userInfo?.gender === 'female'">ស្រី</template>
                            <template v-else-if="userInfo?.gender === 'male'">ប្រុស</template>
                            <template v-else>{{ userInfo?.gender || 'N/A' }}</template>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('name') || 'ឈ្មោះ' }}</div>
                        <div class="text-sm font-black text-primary" :style="{ color: token.colorPrimary }">{{ userInfo?.full_name_kh || 'N/A' }}</div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('latin_name') || 'ឈ្មោះឡាតាំង' }}</div>
                        <div class="text-sm font-black text-slate-900 dark:text-white uppercase tracking-wider">{{ userInfo?.full_latin_name || 'N/A' }}</div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('dob') || 'ថ្ងៃខែឆ្នាំកំណើត' }}</div>
                        <div class="text-sm font-bold text-slate-900 dark:text-white">{{ formatDate(userInfo?.dob) }}</div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Profession</div>
                        <div class="text-sm font-bold text-slate-900 dark:text-white">
                            {{ teacher ? 'Teacher' : (student ? 'Student' : userInfo?.profession) || 'N/A' }}
                        </div>
                    </div>
                </div>

                <!-- Addresses -->
                <div class="mt-8 space-y-6">
                    <div v-if="userInfo?.birth_address" class="space-y-1.5 p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Birth Address</div>
                        <div class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                            <EnvironmentOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                            <span>{{ userInfo.birth_address.address_line1 }}</span>
                        </div>
                    </div>

                    <div v-if="userInfo?.current_address" class="space-y-1.5 p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('current_residence') || 'ទីលំនៅបច្ចុប្បន្ន' }}</div>
                        <div class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                            <GlobalOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                            <span>{{ userInfo.current_address.address_line1 }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🏫 Teaching Information (Only for Teachers) -->
        <div v-if="teacher" class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden transition-all duration-300">
            <div class="px-8 py-6 border-b dark:border-slate-800 flex items-center gap-3">
                <ReadOutlined class="text-xl" :style="{ color: token.colorPrimary }" />
                <h3 class="text-lg font-black text-slate-900 dark:text-white m-0">{{ t('taught_subjects') || 'មុខវិជ្ជាបង្រៀន' }}</h3>
            </div>
            <div class="p-8">
                <div v-if="teacher?.subjects?.length" class="flex flex-wrap gap-3">
                    <span v-for="subject in teacher.subjects" :key="subject.id" 
                        class="px-5 py-2.5 rounded-2xl bg-purple-500/10 text-purple-600 dark:text-purple-400 text-sm font-bold border border-purple-500/20">
                        {{ subject.name }}
                    </span>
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
                        <h3 class="text-lg font-black text-slate-900 dark:text-white m-0">{{ t('mother') || 'ម្តាយ' }}</h3>
                    </div>
                    <div class="p-8 grid grid-cols-2 gap-6">
                        <div class="space-y-1">
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('name') }}</div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">{{ mom?.full_name || 'N/A' }}</div>
                        </div>
                        <div class="space-y-1">
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('latin_name') }}</div>
                            <div class="text-sm font-black text-slate-900 dark:text-white uppercase">{{ mom?.full_latin_name || 'N/A' }}</div>
                        </div>
                        <div class="space-y-1">
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Profession</div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">{{ mom?.profession || 'N/A' }}</div>
                        </div>
                        <div class="space-y-1">
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('phone_number') }}</div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">{{ mom?.phone || 'N/A' }}</div>
                        </div>
                    </div>
                </div>

                <!-- Father Card -->
                <div class="bg-white dark:bg-antdark rounded-[2.5rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden border-l-[6px] border-blue-500 transition-all duration-300">
                    <div class="px-8 py-6 border-b dark:border-slate-800 flex items-center gap-3">
                        <ManOutlined class="text-xl text-blue-500" />
                        <h3 class="text-lg font-black text-slate-900 dark:text-white m-0">{{ t('father') || 'ឪពុក' }}</h3>
                    </div>
                    <div class="p-8 grid grid-cols-2 gap-6">
                        <div class="space-y-1">
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('name') }}</div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">{{ dad?.full_name || 'N/A' }}</div>
                        </div>
                        <div class="space-y-1">
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('latin_name') }}</div>
                            <div class="text-sm font-black text-slate-900 dark:text-white uppercase">{{ dad?.full_latin_name || 'N/A' }}</div>
                        </div>
                        <div class="space-y-1">
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Profession</div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">{{ dad?.profession || 'N/A' }}</div>
                        </div>
                        <div class="space-y-1">
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('phone_number') }}</div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">{{ dad?.phone || 'N/A' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🎭 Role Section -->
        <div class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden transition-all duration-300">
            <div class="px-8 py-6 border-b dark:border-slate-800 flex items-center gap-3">
                <SafetyCertificateTwoTone two-tone-color="#52c41a" class="text-xl" />
                <h3 class="text-lg font-black text-slate-900 dark:text-white m-0">{{ t('role.current_role') || 'Current Role' }}</h3>
            </div>
            <div class="p-8 flex flex-wrap gap-3">
                <!-- Student -->
                <div v-if="user?.student" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-blue-500/10 text-blue-600 dark:text-blue-400 text-sm font-black border border-blue-500/20">
                    <BookOutlined /> Student
                </div>

                <!-- Teacher -->
                <div v-else-if="user?.teacher" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-sm font-black border border-emerald-500/20">
                    <AppstoreOutlined /> Teacher
                </div>

                <!-- Admin/Other Roles -->
                <template v-if="user?.roles?.length">
                    <div v-for="role in user.roles" :key="role.id" 
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-amber-500/10 text-amber-600 dark:text-amber-400 text-sm font-black border border-amber-500/20">
                        <LockOutlined /> {{ role.name }}
                    </div>
                </template>

                <!-- Fallback -->
                <div v-if="!user?.student && !user?.teacher && !user?.roles?.length" 
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-slate-500/10 text-slate-600 dark:text-slate-400 text-sm font-black border border-slate-500/20">
                    <QuestionCircleOutlined /> Guest User
                </div>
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





