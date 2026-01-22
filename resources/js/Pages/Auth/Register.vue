<script setup lang="ts">
    import { useForm } from '@inertiajs/vue3';
    import { useI18n } from 'vue-i18n';
    import { Head, Link } from '@inertiajs/vue3';
    import { Alert, theme } from 'ant-design-vue';

    // Ant Design tokens (Optional usage for dynamic JS styles)
    const { useToken } = theme;
    const { token } = useToken();

    const { t } = useI18n();

    const form = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const submit = () => {
        form.post(route('register'), {
            onFinish: () => form.reset('password', 'password_confirmation'),
        });
    };
</script>

<template>
    <div class="register-container">

        <Head :title="t('register')" />

        <div class="register-card-wrapper">
            <a-card class="register-card">

                    <a-row :gutter="32" align="middle">



                  <a-col :xs="0" :md="12">

                <!-- Header / Logo -->
                <div class="header-section">
                    <div class="logo-placeholder">
                                 
                            <a-avatar :size="60"
                        :src="'/img/logo/logo.png'"
                            alt="User Avatar"  />
                    </div>
                    <h1 class="register-title">{{ t('create_account') || 'Create Account' }}</h1>
                </div>

                                             </a-col>

          

                                                                     <a-col :xs="24" :md="12">

                <a-form layout="vertical" @submit.prevent="submit" class="custom-form">
                          <!-- Global Error Message -->
                <Alert v-if="form.errors.name && form.errors.name.includes('generic')" type="error"
                    :message="form.errors.name" class="mb-4 rounded-alert" show-icon />

                    <!-- Name -->
                    <a-form-item :validate-status="form.errors.name ? 'error' : ''" :help="form.errors.name">
                        <template #label><span class="input-label">{{ t('name') }}</span></template>
                        <a-input v-model:value="form.name" size="large" placeholder="John Doe" class="custom-input"
                            autofocus />
                    </a-form-item>

                    <!-- Email -->
                    <a-form-item :validate-status="form.errors.email ? 'error' : ''" :help="form.errors.email">
                        <template #label><span class="input-label">{{ t('email') }}</span></template>
                        <a-input v-model:value="form.email" type="email" size="large" placeholder="example@email.com"
                            class="custom-input" />
                    </a-form-item>

                    <!-- Password -->
                    <a-form-item :validate-status="form.errors.password ? 'error' : ''" :help="form.errors.password">
                        <template #label><span class="input-label">{{ t('password') }}</span></template>
                        <a-input-password v-model:value="form.password" size="large" placeholder="••••••••"
                            class="custom-input" />
                    </a-form-item>

                    <!-- Confirm Password -->
                    <a-form-item :validate-status="form.errors.password_confirmation ? 'error' : ''"
                        :help="form.errors.password_confirmation">
                        <template #label><span class="input-label">{{ t('confirm_password') }}</span></template>
                        <a-input-password v-model:value="form.password_confirmation" size="large" placeholder="••••••••"
                            class="custom-input" />
                    </a-form-item>

                    <!-- Submit Button -->
                    <a-form-item class="mt-4">
                        <a-button type="primary" html-type="submit" block :loading="form.processing" size="large"
                            class="submit-btn">
                            {{ t('register') }}
                        </a-button>
                    </a-form-item>
                         <!-- Footer / Login Link -->
                <div class="footer-section">
                    <span class="text-muted">{{ t('already_registered') }}</span>
                    <Link :href="route('login')" class="login-link">
                        {{ t('login') }}
                    </Link>
                </div>

                </a-form>

                             </a-col>



            
  </a-row>

           
            </a-card>
        </div>
    </div>
</template>

<style scoped>

    /* 1. Animated Gradient Background */
    .register-container {
       display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        padding: 20px;
        background:
            linear-gradient(
            -45deg,
            rgba(22, 119, 255, 0.75),
            rgba(0, 185, 107, 0.75),
            rgba(114, 46, 209, 0.75),
            rgba(250, 173, 20, 0.75)
            ),
            url("https://nmu.edu.kh/wp-content/uploads/2023/07/photo_2023-07-19_14-05-10.jpg");

    
  background-size: 400% 400%, cover;
        animation: gradientBG 15s ease infinite;

          background-position: center;
  background-repeat: no-repeat;

    animation: gradientBG 15s ease infinite;

    }

    @keyframes gradientBG {
        0% {
            background-position: 0% 50%;
        }

        50% {
            background-position: 100% 50%;
        }

        100% {
            background-position: 0% 50%;
        }
    }

    /* 2. Glassmorphism Card */
    .register-card-wrapper {
        width: 100%;
        max-width: 720px;
        /* Slightly wider than login to accommodate fields */
        perspective: 1000px;
    }

    .register-card {
       /* background: rgba(255, 255, 255, 0.34); */
        backdrop-filter: blur(3px);
        -webkit-backdrop-filter: blur(5px);
        padding: 40px 32px;
     
    }


    /* 3. Header & Typography */
    .header-section {
        text-align: center;
        margin-bottom: 24px;
    }

    .logo-placeholder {
        width: 56px;
        height: 56px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 12px;
        box-shadow: 0 4px 15px rgba(22, 119, 255, 0.3);
    }

    .app-logo {
        width: 28px;
        height: 28px;
        fill: white;
    }






    :deep(.ant-input-affix-wrapper),
 

    :deep(.ant-input-affix-wrapper:hover),


    :deep(.ant-input-affix-wrapper:focus),
    :deep(.ant-input-affix-wrapper-focused),

    /* 5. Button & Footer */
   


    .submit-btn:active {
        transform: scale(0.98);
    }

    .footer-section {
        text-align: center;
        margin-top: 16px;
        font-size: 14px;
        color: #666;
    }


    .rounded-alert {
        border-radius: 10px;
    }

    /* 6. Mobile Optimization */
    @media (max-width: 576px) {
        .register-container {
            padding: 0;
            background: #fff;
            align-items: flex-start;
            /* Allow scrolling from top */
        }

        .register-card-wrapper {
            max-width: 100%;
        }

        .register-card {
            width: 100%;
            min-height: 100vh;
            border-radius: 0;
            box-shadow: none;
            border: none;
            background: #fff;
            display: flex;
            flex-direction: column;
            padding: 24px 24px 40px 24px;
            /* Bottom padding for scroll */
        }

        .header-section {
            margin-top: 20px;
            margin-bottom: 30px;
        }

        .register-title {
            font-size: 26px;
        }

        .footer-section {
            margin-top: auto;
            padding-top: 20px;
        }
    }
</style>