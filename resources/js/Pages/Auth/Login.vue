<script setup>
    import { useI18n } from 'vue-i18n'
    import { Head, Link, useForm } from '@inertiajs/vue3'
    import { Alert, } from 'ant-design-vue'
    const { t } = useI18n()

    
  import { theme } from 'ant-design-vue'
  const { useToken } = theme
  const { token } = useToken()

    defineProps({
        canResetPassword: Boolean,
        status: String,
    })

    const form = useForm({
        email: '',
        password: '',
        remember: false,
    })

    const submit = () => {
        form.post('/login', {
            onFinish: () => form.reset('password'),
        })
    }
        import Theme from '@/Layouts/Theme.vue'
  

</script>

<template>
    
    <div class="login-container">
        <Head :title="t('login')" />
        <div class="login-card-wrapper">
            <a-card class="login-card">
                
                <a-row>
                    <a-col :xs="0" :md="24">
                                          <Theme />


                    </a-col>

       

             
                 
                </a-row>


                


                  <a-row :gutter="32" align="middle">

                       


                  <a-col :xs="0" :md="12">




                        <div class="header-section">
                            <div class="logo-placeholder">
                                    <a-avatar :size="60"
                                :src="'/img/logo/logo.png'"
                                    alt="User Avatar"  />
                            </div>
                            <a-typography-title :level="2">{{ t('welcome_back') }}</a-typography-title>
                        </div>
                    </a-col>

                        <a-col :xs="24" :md="12">


                <a-form layout="vertical" @submit.prevent="submit" class="custom-form">
                    
                <Alert v-if="status" type="success" :message="status" class="mb-4 rounded-alert" show-icon />

                          <!-- <Alert v-if="Object.keys(form.errors).length > 0 && !form.isDirty" type="error"
                    :message="t('check_inputs') || 'Incorrect credentials.'" class="mb-4 rounded-alert" show-icon /> -->

                    <!-- Email -->
                <a-form-item :validate-status="form.errors.email ? 'error' : ''" :help="form.errors.email">
                        <template #label>
                            <span class="input-label">{{ t('email') }}</span>
                        </template>
                        <a-input v-model:value="form.email" size="large" class="custom-input"
                            placeholder="user@example.com">
                            <template #prefix>
                                <span class="icon-muted">@</span>
                            </template>
                        </a-input>
                    </a-form-item>

                    <!-- Password -->
                    <a-form-item :validate-status="form.errors.password ? 'error' : ''" :help="form.errors.password">
                        <template #label>
                            <span class="input-label">{{ t('password') }}</span>
                        </template>
                        <a-input-password v-model:value="form.password" size="large" class="custom-input"
                            placeholder="••••••••" />
                    </a-form-item>

                    <!-- Actions -->
                    <div class="actions-row">
                        <a-checkbox v-model:checked="form.remember" class="custom-checkbox">
                            {{ t('remember_me') }}
                        </a-checkbox>
                        <Link v-if="canResetPassword" :href="route('password.request')" class="forgot-link">
                            {{ t('forgot_password') }}?
                        </Link>
                    </div>

                    <!-- Submit Button -->
                    <a-form-item class="mt-4">
                        <a-button type="primary" html-type="submit" block :loading="form.processing" size="large"
                           >
                            {{ t('login') }}
                        </a-button>
                    </a-form-item>

                                <!-- Footer -->
                        <div class="footer-section">
                            <span>{{ t('no_account') }}</span>


                            <Link :href="route('register')" class="register-link">
                                {{ t('create_account') }}
                            </Link>
                        </div>

                        <br>
                        <span class="justify-content-center text-center text-align-center">
                              <Link :href="'/'">
                      {{ t('back') }}
                         </Link>
                        </span>
                  

                </a-form>
                    </a-col>

                </a-row>
            </a-card>
        </div>
    </div>
</template>

<style scoped>



/* បន្ថែម CSS នេះដើម្បីបិទការ Auto Zoom */
:deep(.custom-input), 
:deep(.ant-input), 
:deep(.ant-input-password input) {
    font-size: 16px !important;
}


    /* 1. Animated Background */
    .login-container {
           background-color: v-bind("token.colorBgContainer") !important;
   color: v-bind('token.colorText') !important;

        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        padding: 20px;
        /* background:
            linear-gradient(
            -45deg,
            rgba(22, 119, 255, 0.75),
            rgba(0, 185, 107, 0.75),
            rgba(114, 46, 209, 0.75),
            rgba(250, 173, 20, 0.75)
            ),
            url("https://nmu.edu.kh/wp-content/uploads/2023/07/photo_2023-07-19_14-05-10.jpg"); */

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

    .login-card-wrapper {
        width: 100%;
        max-width: 720px;
        perspective: 1000px;
    }

    .login-card {
        backdrop-filter: blur(3px);
        -webkit-backdrop-filter: blur(5px);
        
    }
    .header-section {
        text-align: center;
        margin-bottom: 30px;
    }

    

    .logo-placeholder {
        width: 60px;
        height: 60px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 16px;
    }

    .app-logo {
        width: 32px;
        height: 32px;
        fill: white;
    }

    .actions-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
    }

    .footer-section {
        text-align: center;
        margin-top: 16px;
        font-size: 14px;
    }


    /* 7. Mobile Specific Tweaks */
    @media (max-width: 576px) {
        .login-container {
            padding: 0;
            /* Optional: Solid background on mobile for performance or cleaner look */
        }

        .login-card {
            width: 100%;
            height: 100vh;
            border-radius: 0;
            box-shadow: none;
            border: none;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 24px;
            
        }
        .header-section {
            margin-bottom: 40px;
        }
        .login-title {
            font-size: 28px;
        }
        /* Bring footer to bottom */
        .footer-section {
            margin-top: auto;
            padding-bottom: 20px;
        }
    }
</style>