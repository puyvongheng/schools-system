<template>
    <AuthenticatedLayout :nav_buttom_phone="false" :header-title="t('profile.edit_title') || 'Edit Profile'">

        <!-- 🟢 Main Container using Token Background -->
        <div class="profile-wrapper" :style="{ backgroundColor: token.colorBgLayout }">
            <div class="profile-container">

                <a-spin :spinning="loading">

                    <a-form v-if="user" layout="vertical" :model="form" @finish="handleSubmit">
                        <a-row :gutter="[24, 24]">

                            <!-- 🖼️ LEFT COLUMN: AVATAR CARD -->
                            <a-col :xs="24" :lg="8">
                                <a-card :bordered="false" class="h-100 text-center shadow-card">



                                    <div class="p-4">
                                        <ImageUploader v-model="form.avatar" :label="t('form.change_photo')"
                                            name-prefix="avatar" :max-width="800" :quality="0.8"
                                            :preview="avatarPreview" @optimized="(file) => (form.avatar = file)"
                                            class="mb-3" />

                                        <a-divider />

                                        <div class="info-list text-start">
                                            <div class="mb-2">
                                                <UserOutlined :style="{ color: token.colorPrimary }" />
                                                <span class="ms-2">{{ form.student_id || 'ID: N/A' }}</span>
                                            </div>
                                            <div class="mb-2">
                                                <PhoneOutlined :style="{ color: token.colorPrimary }" />
                                                <span class="ms-2">{{ form.phone || 'No Phone' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </a-card>
                            </a-col>

                            <!-- 📝 RIGHT COLUMN: FORM DETAILS -->
                            <a-col :xs="24" :lg="16">
                                <a-card :bordered="false" class="shadow-card"
                                    :title="t('section.personal_info') || 'Personal Information'">

                                    <a-row :gutter="[16, 16]">
                                        <!-- Names -->
                                        <a-col :xs="24" :md="12">
                                            <a-form-item :label="t('form.last_name')">
                                                <a-input v-model:value="form.last_name">
                                                    <template #prefix>
                                                        <IdcardOutlined
                                                            :style="{ color: token.colorTextDescription }" />
                                                    </template>
                                                </a-input>
                                            </a-form-item>
                                        </a-col>
                                        <a-col :xs="24" :md="12">
                                            <a-form-item :label="t('form.first_name')">
                                                <a-input v-model:value="form.first_name">
                                                    <template #prefix>
                                                        <UserOutlined :style="{ color: token.colorTextDescription }" />
                                                    </template>
                                                </a-input>
                                            </a-form-item>
                                        </a-col>

                                        <!-- Latin Names -->
                                        <a-col :xs="24" :md="12">
                                            <a-form-item :label="t('form.latin_last_name')">
                                                <a-input v-model:value="form.latin_last_name"
                                                    style="text-transform: uppercase;" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :xs="24" :md="12">
                                            <a-form-item :label="t('form.latin_first_name')">
                                                <a-input v-model:value="form.latin_first_name"
                                                    style="text-transform: uppercase;" />
                                            </a-form-item>
                                        </a-col>

                                        <!-- Contact & Meta -->
                                        <a-col :xs="24" :md="12">
                                            <a-form-item :label="t('form.email')">
                                                <a-input v-model:value="form.email" disabled>
                                                    <template #prefix>
                                                        <MailOutlined :style="{ color: token.colorTextDescription }" />
                                                    </template>
                                                </a-input>
                                            </a-form-item>
                                        </a-col>
                                        <a-col :xs="24" :md="12">
                                            <a-form-item :label="t('form.phone')">
                                                <a-input v-model:value="form.phone">
                                                    <template #prefix>
                                                        <PhoneOutlined :style="{ color: token.colorTextDescription }" />
                                                    </template>
                                                </a-input>
                                            </a-form-item>
                                        </a-col>

                                        <a-col :xs="24" :md="12">
                                            <a-form-item :label="t('form.gender')">
                                                <a-select v-model:value="form.gender">
                                                    <a-select-option value="male">Male</a-select-option>
                                                    <a-select-option value="female">Female</a-select-option>
                                                </a-select>
                                            </a-form-item>
                                        </a-col>
                                        <a-col :xs="24" :md="12">
                                            <a-form-item :label="t('form.date_of_birth')">
                                                <a-date-picker v-model:value="form.dob" style="width: 100%"
                                                    format="DD-MM-YYYY" />
                                            </a-form-item>
                                        </a-col>
                                    </a-row>

                                    <a-divider />

                                    <a-typography-title :level="5">
                                        <EnvironmentOutlined /> {{ t('section.address') || 'Address Details' }}
                                    </a-typography-title>

                                    <a-row :gutter="[16, 16]" class="mt-3">
                                        <a-col :span="24">
                                            <!-- Styled Box using Token Colors -->
                                            <div class="address-box"
                                                :style="{ background: token.colorFillQuaternary, borderRadius: token.borderRadiusLG + 'px' }">
                                                <a-typography-text strong>{{ t('form.birth_place')
                                                }}</a-typography-text>
                                                <LocationSelector @data="form.birth_address = $event.detail"
                                                    class="mb-2 mt-1" />
                                                <a-textarea v-model:value="form.birth_address" :rows="2" />
                                            </div>
                                        </a-col>

                                        <a-col :span="24">
                                            <div class="address-box"
                                                :style="{ background: token.colorFillQuaternary, borderRadius: token.borderRadiusLG + 'px' }">
                                                <a-typography-text strong>{{ t('form.current_address')
                                                }}</a-typography-text>
                                                <LocationSelector @data="form.current_address = $event.detail"
                                                    class="mb-2 mt-1" />
                                                <a-textarea v-model:value="form.current_address" :rows="2" />
                                            </div>
                                        </a-col>
                                    </a-row>

                                </a-card>
                            </a-col>

                        </a-row>

                        <!-- 💾 STICKY FOOTER ACTION BAR -->
                        <div class="action-bar" :style="{
                            backgroundColor: token.colorBgContainer,
                            borderTop: `1px solid ${token.colorBorderSecondary}`
                        }">
                            <a-button @click="$inertia.visit('/dashboard')">
                                {{ t('action.cancel') }}
                            </a-button>
                            <a-button type="primary" html-type="submit" :loading="submitting">
                                <SaveOutlined /> {{ t('action.save_changes') }}
                            </a-button>
                        </div>

                    </a-form>

                </a-spin>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, onMounted } from 'vue';
    import { useI18n } from 'vue-i18n';
    import axios from 'axios';
    import dayjs from 'dayjs';
    import { message, theme } from 'ant-design-vue'; // Import theme

    // Components
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import ImageUploader from '@/Pages/ImageUploader.vue';
    import LocationSelector from '@/Pages/LocationSelector.vue';
    import {
        UserOutlined, MailOutlined, PhoneOutlined, IdcardOutlined,
        EnvironmentOutlined, SaveOutlined
    } from '@ant-design/icons-vue';

    // 🎨 Use Ant Design Tokens
    const { useToken } = theme;
    const { token } = useToken();

    const { t } = useI18n();
    const loading = ref(true);
    const submitting = ref(false);

    const user = ref(null);
    const avatarPreview = ref(null);

    const form = ref({
        name: '',
        email: '',
        first_name: '',
        last_name: '',
        latin_first_name: '',
        latin_last_name: '',
        gender: '',
        phone: '',
        dob: null,
        avatar: null,
        birth_address: '',
        current_address: '',
    });

    // Fetch Profile
    const fetchProfile = async () => {
        loading.value = true;
        try {
            const res = await axios.get('/profile/show');
            const data = res.data.data;
            user.value = data;

            // Map data
            form.value = {
                name: data.name,
                email: data.email,
                first_name: data.user_information?.first_name || '',
                last_name: data.user_information?.last_name || '',
                latin_first_name: data.user_information?.latin_first_name || '',
                latin_last_name: data.user_information?.latin_last_name || '',
                gender: data.user_information?.gender || 'male',
                phone: data.user_information?.phone || '',
                dob: data.user_information?.dob ? dayjs(data.user_information.dob) : null,
                birth_address: data.user_information?.birth_address?.address_line1 || '',
                current_address: data.user_information?.current_address?.address_line1 || '',
            };

            avatarPreview.value = data.user_information?.avatar
                ? `/storage/${data.user_information.avatar}`
                : null;

        } catch (err) {
            message.error('Failed to load profile');
        } finally {
            loading.value = false;
        }
    };

    // Submit Logic
    const handleSubmit = async () => {
        submitting.value = true;
        const formData = new FormData();

        Object.keys(form.value).forEach(key => {
            if (form.value[key] !== null && form.value[key] !== undefined) {
                if (key === 'dob' && form.value.dob) {
                    formData.append('dob', dayjs(form.value.dob).format('YYYY-MM-DD'));
                } else {
                    formData.append(key, form.value[key]);
                }
            }
        });

        try {
            const res = await axios.post('/updateProfile', formData);
            if (res.data.status === 'success') {
                message.success(t('profile_update_success') || 'Profile Updated!');
                fetchProfile();
            } else {
                message.error('Update failed');
            }
        } catch (err) {
            if (err.response?.status === 422) {
                const errors = err.response.data.errors;
                Object.values(errors).forEach(err => message.error(err[0]));
            } else {
                message.error('Server Error');
            }
        } finally {
            submitting.value = false;
        }
    };

    onMounted(fetchProfile);
</script>

<style scoped>
    /* Only functional CSS, colors are handled via style binding and AntDV defaults */

    .profile-wrapper {
        min-height: 100vh;
        padding: 24px 0;
    }

    .profile-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 16px;
    }

    /* Card Improvements */
    .shadow-card {
        border-radius: 8px;
        /* Or bind to token.borderRadiusLG */
    }

    /* Profile Banner Area */
    .profile-banner {
        padding: 24px;
        margin: -24px -24px 24px -24px;
        /* Pull to edges of card */
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .banner-content {
        text-align: center;
    }

    /* Address Box */
    .address-box {
        padding: 16px;
    }

    /* Sticky Footer */
    .action-bar {
        position: sticky;
        bottom: 0;
        padding: 16px 24px;
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        z-index: 10;
        margin-top: 24px;
    }

</style>