<template>
    <a-tabs v-model:activeKey="activeKey" class="profile-tabs">
        <!-- 📄 0. INFORMATION TAB -->
        <a-tab-pane key="information">
            <template #tab>
                <span>
                    <SolutionOutlined /> {{ t('tab.information') || 'ព័ត៌មាន' }}
                </span>
            </template>

            <div class="info-tab-content">
                <!-- 👨‍🎓 Personal Information Section -->
                <a-card :bordered="false" class="section-card student-main-card">
                    <template #title>
                        <div class="card-header-flex">
                            <UserOutlined class="icon-accent" />
                            <span>{{ t('personal_information') || 'ព័ត៌មានផ្ទាល់ខ្លួន' }}</span>
                        </div>
                    </template>

                    <a-row :gutter="[24, 16]">
                        <!-- Code -->
                        <a-col :xs="24" :sm="12" :md="8">
                            <div class="info-item">
                                <span class="label">{{ t('code') || 'កូដ' }}៖</span>
                                <span class="value code-value">
                                    {{ teacher?.code || student?.code || 'N/A' }}
                                </span>
                            </div>
                        </a-col>
                        <!-- Email -->
                        <a-col :xs="24" :sm="12" :md="8">
                            <div class="info-item">
                                <span class="label">{{ t('your_email') || 'អ៊ីម៉ែលរបស់អ្នក' }}៖</span>
                                <span class="value">{{ user?.email || '................' }}</span>
                            </div>
                        </a-col>
                        <!-- Phone -->
                        <a-col :xs="24" :sm="12" :md="8">
                            <div class="info-item">
                                <span class="label">{{ t('phone_number') || 'លេខទូរស័ព្ទ' }}៖</span>
                                <span class="value">{{ userInfo?.phone || '................' }}</span>
                            </div>
                        </a-col>

                        <!-- Position (Teacher Only) -->
                        <a-col :xs="24" :sm="12" :md="8" v-if="teacher">
                            <div class="info-item">
                                <span class="label">{{ t('position') || 'តួនាទី' }}៖</span>
                                <span class="value highlight-text">{{ teacher?.position || '................' }}</span>
                            </div>
                        </a-col>
                        
                        <!-- Registered Year -->
                        <a-col :xs="24" :sm="12" :md="8" v-if="student">
                            <div class="info-item">
                                <span class="label">{{ t('registered_year') || 'ចុះឈ្មោះនៅឆ្នាំ' }}៖</span>
                                <span class="value">{{ student?.academic_year?.name || '................' }}</span>
                            </div>
                        </a-col>
                        <!-- Generation -->
                        <a-col :xs="24" :sm="12" :md="8" v-if="student">
                            <div class="info-item">
                                <span class="label">{{ t('generation') || 'ជំនាន់' }}៖</span>
                                <span class="value">{{ student?.generation?.name || '................' }}</span>
                            </div>
                        </a-col>
                        <!-- Gender -->
                        <a-col :xs="24" :sm="12" :md="8">
                            <div class="info-item">
                                <span class="label">{{ t('gender') || 'ភេទ' }}៖</span>
                                <span class="value">
                                    <template v-if="userInfo?.gender === 'female'">ស្រី</template>
                                    <template v-else-if="userInfo?.gender === 'male'">ប្រុស</template>
                                    <template v-else>{{ userInfo?.gender || '................' }}</template>
                                </span>
                            </div>
                        </a-col>

                        <!-- Name Khmer -->
                        <a-col :xs="24" :sm="12" :md="8">
                            <div class="info-item">
                                <span class="label">{{ t('name') || 'ឈ្មោះ' }}៖</span>
                                <span class="value highlight-text">{{ userInfo?.full_name_kh || '................' }}</span>
                            </div>
                        </a-col>
                        <!-- Name Latin -->
                        <a-col :xs="24" :sm="12" :md="8">
                            <div class="info-item">
                                <span class="label">{{ t('latin_name') || 'ឈ្មោះឡាតាំង' }}៖</span>
                                <span class="value latin-name">{{ userInfo?.full_latin_name || '................' }}</span>
                            </div>
                        </a-col>
                         <!-- DOB -->
                         <a-col :xs="24" :sm="12" :md="8">
                            <div class="info-item">
                                <span class="label">{{ t('dob') || 'ថ្ងៃខែឆ្នាំកំណើត' }}៖</span>
                                <span class="value">{{ formatDate(userInfo?.dob) }}</span>
                            </div>
                        </a-col>

                        <!-- Profession -->
                        <a-col :xs="24" :sm="12" :md="8">
                            <div class="info-item">
                                <span class="label">Profession៖</span>
                                <span class="value">{{ teacher ? 'Teacher' : (student ? 'Student' : userInfo?.profession) || '................' }}</span>
                            </div>
                        </a-col>

                        <!-- Birth Address -->
                        <a-col :xs="24">
                            <div class="info-item vertical">
                                <span class="label">birth_address៖</span>
                                <span class="value block-address">
                                    <EnvironmentOutlined /> {{ userInfo?.birth_address?.address_line1 || '................' }}
                                </span>
                            </div>
                        </a-col>
                        <!-- Current Address -->
                        <a-col :xs="24">
                            <div class="info-item vertical">
                                <span class="label">{{ t('current_residence') || 'ទីលំនៅបច្ចុប្បន្ន' }}៖</span>
                                <span class="value block-address">
                                    <GlobalOutlined /> {{ userInfo?.current_address?.address_line1 || '................' }}
                                </span>
                            </div>
                        </a-col>
                    </a-row>
                </a-card>

                <!-- 🏫 Teaching Information (Only for Teachers) -->
                <a-card v-if="teacher" :bordered="false" class="section-card mt-4">
                    <template #title>
                        <div class="card-header-flex">
                            <ReadOutlined class="icon-accent" />
                            <span>{{ t('taught_subjects') || 'មុខវិជ្ជាបង្រៀន' }}</span>
                        </div>
                    </template>
                    <div class="subjects-tags" v-if="teacher?.subjects?.length">
                        <a-tag v-for="subject in teacher.subjects" :key="subject.id" color="purple" class="subject-tag">
                            {{ subject.name }}
                        </a-tag>
                    </div>
                    <a-empty v-else :description="t('no_taught_subjects') || 'មិនមានមុខវិជ្ជាបង្រៀន'" />
                </a-card>

                <!-- 👩‍👦 Family Information (Only for Students) -->
                <div v-if="student" class="family-section mt-4">
                    <a-row :gutter="[24, 24]">
                        <!-- Mother Card -->
                        <a-col :xs="24" :md="12">
                            <a-card :bordered="false" class="section-card parent-card mom-card">
                                <template #title>
                                    <div class="card-header-flex">
                                        <WomanOutlined class="icon-accent mom-icon" />
                                        <span>{{ t('mother') || 'ម្តាយ' }}</span>
                                    </div>
                                </template>
                                <div class="parent-info-grid">
                                    <div class="info-item-row"><span class="l">{{ t('name') || 'ឈ្មោះ' }}:</span> <span class="v">{{ mom?.full_name || '................' }}</span></div>
                                    <div class="info-item-row"><span class="l">{{ t('latin_name') || 'ឈ្មោះឡាតាំង' }} :</span> <span class="v latin-name">{{ mom?.full_latin_name || '................' }}</span></div>
                                    <div class="info-item-row"><span class="l">{{ t('gender') || 'ភេទ' }} :</span> <span class="v">ស្រី</span></div>
                                    <div class="info-item-row"><span class="l">profession :</span> <span class="v">{{ mom?.profession || '................' }}</span></div>
                                    <div class="info-item-row"><span class="l">{{ t('dob') || 'ថ្ងៃខែឆ្នាំកំណើត' }}:</span> <span class="v">{{ formatDate(mom?.dob) }}</span></div>
                                    <div class="info-item-row"><span class="l">{{ t('phone_number') || 'លេខទូរស័ព្ទ' }} :</span> <span class="v">{{ mom?.phone || '................' }}</span></div>
                                </div>
                            </a-card>
                        </a-col>

                        <!-- Father Card -->
                        <a-col :xs="24" :md="12">
                            <a-card :bordered="false" class="section-card parent-card dad-card">
                                <template #title>
                                    <div class="card-header-flex">
                                        <ManOutlined class="icon-accent dad-icon" />
                                        <span>{{ t('father') || 'ឪពុក' }}</span>
                                    </div>
                                </template>
                                <div class="parent-info-grid">
                                    <div class="info-item-row"><span class="l">{{ t('name') || 'ឈ្មោះ' }}:</span> <span class="v">{{ dad?.full_name || '................' }}</span></div>
                                    <div class="info-item-row"><span class="l">{{ t('latin_name') || 'ឈ្មោះឡាតាំង' }} :</span> <span class="v latin-name">{{ dad?.full_latin_name || '................' }}</span></div>
                                    <div class="info-item-row"><span class="l">{{ t('gender') || 'ភេទ' }} :</span> <span class="v">ប្រុស</span></div>
                                    <div class="info-item-row"><span class="l">profession :</span> <span class="v">{{ dad?.profession || '................' }}</span></div>
                                    <div class="info-item-row"><span class="l">{{ t('dob') || 'ថ្ងៃខែឆ្នាំកំណើត' }}:</span> <span class="v">{{ formatDate(dad?.dob) }}</span></div>
                                    <div class="info-item-row"><span class="l">{{ t('phone_number') || 'លេខទូរស័ព្ទ' }} :</span> <span class="v">{{ dad?.phone || '................' }}</span></div>
                                </div>
                            </a-card>
                        </a-col>
                    </a-row>
                </div>
            </div>
        </a-tab-pane>

        <!-- 🎭 1. ROLE TAB -->
        <a-tab-pane key="role">
            <template #tab>
                <span>
                    <UserOutlined /> {{ t('tab.role') || 'Role' }}
                </span>
            </template>

            <a-card :bordered="false" class="info-card">
                <div class="role-container">
                    <div class="role-icon-wrapper">
                        <SafetyCertificateTwoTone two-tone-color="#52c41a" class="role-big-icon" />
                    </div>
                    <h3 class="role-title">{{ t('role.current_role') || 'Current Role' }}</h3>

                    <div class="role-tags mt-3">
                        <!-- Student -->
                        <a-tag color="blue" v-if="user?.student" class="role-tag">
                            <BookOutlined /> Student
                        </a-tag>

                        <!-- Teacher -->
                        <a-tag color="green" v-else-if="user?.teacher" class="role-tag">
                            <AppstoreOutlined /> Teacher
                        </a-tag>

                        <!-- Admin/Other Roles -->
                        <template v-if="user?.roles?.length">
                            <a-tag v-for="role in user.roles" :key="role.id" color="gold" class="role-tag">
                                <LockOutlined /> {{ role.name }}
                            </a-tag>
                        </template>

                        <!-- Fallback -->
                        <a-tag color="default" v-if="!user?.student && !user?.teacher && !user?.roles?.length">
                            <QuestionCircleOutlined /> Guest User
                        </a-tag>
                    </div>
                </div>
            </a-card>
        </a-tab-pane>

        <!-- 💰 4. WALLET -->
        <a-tab-pane key="wallet">
            <template #tab>
                <span>
                    <WalletOutlined /> {{ t('wallet') || 'Wallet' }}
                </span>
            </template>
            <div class="wallet-wrapper">
                <showMyWallet />
            </div>
        </a-tab-pane>
    </a-tabs>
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
        WomanOutlined, IdcardOutlined, EnvironmentOutlined, GlobalOutlined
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
    const activeKey = ref('information'); 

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
    /* 🎨 Profile Tabs Styling */
    .profile-tabs :deep(.ant-tabs-nav) {
        margin-bottom: 24px;
        background: v-bind('token.colorBgContainer');
        padding: 0 20px;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
    }

    .info-tab-content {
        display: flex;
        flex-direction: column;
        gap: 24px;
    }

    /* 🃏 Section Cards */
    .section-card {
        border-radius: 16px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.04);
        background: v-bind('token.colorBgContainer');
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .section-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 14px 30px rgba(0, 0, 0, 0.06);
    }

    .card-header-flex {
        display: flex;
        align-items: center;
        gap: 12px;
        font-weight: 600;
        font-size: 18px;
    }

    .icon-accent {
        font-size: 20px;
        color: v-bind('token.colorPrimary');
    }

    /* 📋 Info Items */
    .info-item {
        display: flex;
        flex-direction: column;
        gap: 4px;
        padding: 12px;
        background: v-bind('token.colorFillTertiary');
        border-radius: 10px;
        height: 100%;
        border: 1px solid transparent;
        transition: all 0.2s;
    }

    .info-item:hover {
        background: v-bind('token.colorBgContainer');
        border-color: v-bind('token.colorPrimary + "30"');
    }

    .info-item.vertical {
        flex-direction: column;
        align-items: flex-start;
    }

    .info-item .label {
        font-size: 12px;
        color: v-bind('token.colorTextDescription');
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .info-item .value {
        font-size: 15px;
        font-weight: 700;
        color: v-bind('token.colorTextHeading');
        word-break: break-word;
    }

    .info-item .code-value {
        color: v-bind('token.colorPrimary');
        font-family: 'Courier New', Courier, monospace;
        letter-spacing: 1px;
    }

    .info-item .latin-name {
        text-transform: uppercase;
    }

    .highlight-text {
        color: v-bind('token.colorPrimary') !important;
    }

    .block-address {
        display: block;
        padding-top: 4px;
        line-height: 1.6;
        color: v-bind('token.colorTextSecondary') !important;
    }

    /* 🏷️ Subject Tags */
    .subjects-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        padding: 8px 0;
    }

    .subject-tag {
        font-size: 14px;
        padding: 6px 16px;
        border-radius: 8px;
        font-weight: 500;
        margin-bottom: 4px;
    }

    /* 👨‍👩‍👧 Family Section */
    .parent-card {
        background: v-bind('token.colorBgContainer');
        border-top: 4px solid v-bind('token.colorBorder');
    }

    .mom-card { border-top-color: #ff85c0; }
    .dad-card { border-top-color: #69c0ff; }

    .mom-icon { color: #ff85c0; }
    .dad-icon { color: #69c0ff; }

    .parent-info-grid {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .info-item-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-bottom: 8px;
        border-bottom: 1px dashed v-bind('token.colorBorderSecondary');
    }

    .info-item-row:last-child {
        border-bottom: none;
    }

    .info-item-row .l {
        font-size: 13px;
        color: v-bind('token.colorTextDescription');
    }

    .info-item-row .v {
        font-size: 14px;
        font-weight: 600;
        color: v-bind('token.colorTextHeading');
    }

    /* 🎭 Role Tab Styling */
    .role-container {
        text-align: center;
        padding: 40px 20px;
    }

    .role-big-icon {
        font-size: 48px;
    }

    .role-title {
        margin-top: 16px;
        font-size: 18px;
        font-weight: 700;
        color: v-bind('token.colorTextHeading');
    }

    .role-tags {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .role-tag {
        font-size: 14px;
        padding: 6px 16px;
        border-radius: 20px;
    }

    /* 📱 Responsive Adjustments */
    @media (max-width: 576px) {
        .card-header-flex span {
            font-size: 16px;
        }
        
        .info-item .value {
            font-size: 14px;
        }

        .info-tab-content {
            gap: 16px;
        }
    }
</style>