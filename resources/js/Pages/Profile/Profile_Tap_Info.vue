<template>
    <a-space direction="vertical" :size="24" class="w-full">
        <!-- 👨‍🎓 Personal Information Section -->
        <a-card :bordered="false" class="section-card">
            <template #title>
                <a-space>
                    <UserOutlined class="icon-accent" />
                    <a-typography-text strong style="font-size: 18px;">{{ t('personal_information') }}</a-typography-text>
                </a-space>
            </template>

            <a-descriptions bordered :column="{ xxl: 3, xl: 3, lg: 3, md: 2, sm: 1, xs: 1 }">
                <a-descriptions-item :label="t('code') || 'កូដ'">
                    <a-typography-text strong type="primary" code>{{ teacher?.code || student?.code || 'N/A' }}</a-typography-text>
                </a-descriptions-item>
                <a-descriptions-item :label="t('your_email') || 'អ៊ីម៉ែលរបស់អ្នក'">
                    <a-space direction="vertical" :size="0">
                        {{ user?.email || 'N/A' }}
                        <a-tag v-if="user?.email_verified_at" color="success" size="small" style="margin-top: 4px;">
                            <template #icon><CheckCircleOutlined /></template>
                             ផ្ទៀងផ្ទាត់រួច៖ {{ formatDate(user.email_verified_at) }}
                        </a-tag>
                        <a-tag v-else color="warning" size="small" style="margin-top: 4px;">
                            <template #icon><ExclamationCircleOutlined /></template>
                            មិនទាន់ផ្ទៀងផ្ទាត់
                        </a-tag>
                    </a-space>
                </a-descriptions-item>
                <a-descriptions-item :label="t('phone_number') || 'លេខទូរស័ព្ទ'">
                    {{ userInfo?.phone || 'N/A' }}
                </a-descriptions-item>

                <a-descriptions-item :label="t('position') || 'តួនាទី'" v-if="teacher">
                        <a-typography-text strong color="primary">{{ teacher?.position }}</a-typography-text>
                </a-descriptions-item>
                <a-descriptions-item :label="t('registered_year') || 'ចុះឈ្មោះនៅឆ្នាំ'" v-if="student">
                    {{ student?.academic_year?.name }}
                </a-descriptions-item>
                <a-descriptions-item :label="t('generation') || 'ជំនាន់'" v-if="student">
                    {{ student?.generation?.name }}
                </a-descriptions-item>

                <a-descriptions-item :label="t('gender') || 'ភេទ'">
                    <template v-if="userInfo?.gender === 'female'">ស្រី</template>
                    <template v-else-if="userInfo?.gender === 'male'">ប្រុស</template>
                    <template v-else>{{ userInfo?.gender || 'N/A' }}</template>
                </a-descriptions-item>
                <a-descriptions-item :label="t('name') || 'ឈ្មោះ'">
                    <a-typography-text strong type="primary">{{ userInfo?.full_name_kh || 'N/A' }}</a-typography-text>
                </a-descriptions-item>
                <a-descriptions-item :label="t('latin_name') || 'ឈ្មោះឡាតាំង'">
                    <a-typography-text strong style="text-transform: uppercase;">{{ userInfo?.full_latin_name || 'N/A' }}</a-typography-text>
                </a-descriptions-item>

                <a-descriptions-item :label="t('dob') || 'ថ្ងៃខែឆ្នាំកំណើត'">
                    {{ formatDate(userInfo?.dob) }}
                </a-descriptions-item>
                <a-descriptions-item label="Profession">
                    {{ teacher ? 'Teacher' : (student ? 'Student' : userInfo?.profession) || 'N/A' }}
                </a-descriptions-item>
                <a-descriptions-item label="Birth Address" :span="3" v-if="userInfo?.birth_address">
                    <a-space>
                        <EnvironmentOutlined />
                        {{ userInfo.birth_address.address_line1 }}
                    </a-space>
                </a-descriptions-item>
                <a-descriptions-item :label="t('current_residence') || 'ទីលំនៅបច្ចុប្បន្ន'" :span="3" v-if="userInfo?.current_address">
                    <a-space>
                        <GlobalOutlined />
                        {{ userInfo.current_address.address_line1 }}
                    </a-space>
                </a-descriptions-item>
            </a-descriptions>
        </a-card>

        <!-- 🏫 Teaching Information (Only for Teachers) -->
        <a-card v-if="teacher" :bordered="false" class="section-card">
            <template #title>
                <a-space>
                    <ReadOutlined class="icon-accent" />
                    <a-typography-text strong style="font-size: 18px;">{{ t('taught_subjects') || 'មុខវិជ្ជាបង្រៀន' }}</a-typography-text>
                </a-space>
            </template>
            <a-space wrap v-if="teacher?.subjects?.length">
                <a-tag v-for="subject in teacher.subjects" :key="subject.id" color="purple" style="font-size: 14px; padding: 6px 16px; border-radius: 8px;">
                    {{ subject.name }}
                </a-tag>
            </a-space>
            <a-empty v-else :description="t('no_taught_subjects') || 'មិនមានមុខវិជ្ជាបង្រៀន'" />
        </a-card>

        <!-- 👩‍👦 Family Information (Only for Students) -->
        <div v-if="student" class="family-section">
            <a-row :gutter="[24, 24]">
                <!-- Mother Card -->
                <a-col :xs="24" :md="12">
                    <a-card :bordered="false" class="section-card mom-card">
                        <template #title>
                            <a-space>
                                <WomanOutlined class="icon-accent mom-icon" />
                                <a-typography-text strong>{{ t('mother') || 'ម្តាយ' }}</a-typography-text>
                            </a-space>
                        </template>
                        <a-descriptions :column="1" size="small">
                            <a-descriptions-item :label="t('name')">{{ mom?.full_name || 'N/A' }}</a-descriptions-item>
                            <a-descriptions-item :label="t('latin_name')">
                                <a-typography-text strong style="text-transform: uppercase;">{{ mom?.full_latin_name || 'N/A' }}</a-typography-text>
                            </a-descriptions-item>
                            <a-descriptions-item :label="t('gender')">ស្រី</a-descriptions-item>
                            <a-descriptions-item label="Profession">{{ mom?.profession || 'N/A' }}</a-descriptions-item>
                            <a-descriptions-item :label="t('dob')">{{ formatDate(mom?.dob) }}</a-descriptions-item>
                            <a-descriptions-item :label="t('phone_number')">{{ mom?.phone || 'N/A' }}</a-descriptions-item>
                        </a-descriptions>
                    </a-card>
                </a-col>

                <!-- Father Card -->
                <a-col :xs="24" :md="12">
                    <a-card :bordered="false" class="section-card dad-card">
                        <template #title>
                            <a-space>
                                <ManOutlined class="icon-accent dad-icon" />
                                <a-typography-text strong>{{ t('father') || 'ឪពុក' }}</a-typography-text>
                            </a-space>
                        </template>
                        <a-descriptions :column="1" size="small">
                            <a-descriptions-item :label="t('name')">{{ dad?.full_name || 'N/A' }}</a-descriptions-item>
                            <a-descriptions-item :label="t('latin_name')">
                                <a-typography-text strong style="text-transform: uppercase;">{{ dad?.full_latin_name || 'N/A' }}</a-typography-text>
                            </a-descriptions-item>
                            <a-descriptions-item :label="t('gender')">ប្រុស</a-descriptions-item>
                            <a-descriptions-item label="Profession">{{ dad?.profession || 'N/A' }}</a-descriptions-item>
                            <a-descriptions-item :label="t('dob')">{{ formatDate(dad?.dob) }}</a-descriptions-item>
                            <a-descriptions-item :label="t('phone_number')">{{ dad?.phone || 'N/A' }}</a-descriptions-item>
                        </a-descriptions>
                    </a-card>
                </a-col>
            </a-row>
        </div>

        <!-- 🎭 Role Section -->
        <a-card :bordered="false" class="section-card">
            <template #title>
                <a-space>
                    <SafetyCertificateTwoTone two-tone-color="#52c41a" class="icon-accent" />
                    <a-typography-text strong style="font-size: 18px;">{{ t('role.current_role') || 'Current Role' }}</a-typography-text>
                </a-space>
            </template>
            
            <div class="role-tags px-4 pb-4">
                    <!-- Student -->
                    <a-tag color="blue" v-if="user?.student" class="role-tag" style="font-size: 14px; padding: 6px 16px; border-radius: 20px;">
                        <BookOutlined /> Student
                    </a-tag>

                    <!-- Teacher -->
                    <a-tag color="green" v-else-if="user?.teacher" class="role-tag" style="font-size: 14px; padding: 6px 16px; border-radius: 20px;">
                        <AppstoreOutlined /> Teacher
                    </a-tag>

                    <!-- Admin/Other Roles -->
                    <template v-if="user?.roles?.length">
                        <a-tag v-for="role in user.roles" :key="role.id" color="gold" class="role-tag" style="font-size: 14px; padding: 6px 16px; border-radius: 20px;">
                            <LockOutlined /> {{ role.name }}
                        </a-tag>
                    </template>

                    <!-- Fallback -->
                    <a-tag color="default" v-if="!user?.student && !user?.teacher && !user?.roles?.length">
                        <QuestionCircleOutlined /> Guest User
                    </a-tag>
                </div>
            </a-card>
    </a-space>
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

    // Components
    import showMyWallet from '@/Pages/Wallet/showMyWallet.vue';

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

    // State
    // No longer using activeKey since tabs were removed
    // Computed User Data (Safe Access)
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
    /* 🎭 Role Styling */
    .role-tags {
        display: flex;
        justify-content: flex-start;
        flex-wrap: wrap;
        gap: 8px;
    }

    .role-tag {
        font-size: 14px;
        padding: 6px 16px;
        border-radius: 20px;
    }
</style>