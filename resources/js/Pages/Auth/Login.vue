<script setup>
import { useI18n } from 'vue-i18n'
import {  Link, useForm } from '@inertiajs/vue3'
import {  theme } from 'ant-design-vue'
import { 
    UserOutlined, 
    LockOutlined, 

    GlobalOutlined
} from '@ant-design/icons-vue'
const { t } = useI18n()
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

</script>

<template>

  <Head>
    <meta name="description" content="ចូលប្រើប្រាស់គណនីរបស់អ្នកដើម្បីគ្រប់គ្រងព័ត៌មាន និងប្រព័ន្ធ។" />
    <meta property="og:title" content="Login " />
    <meta property="og:description" content="ចូលប្រើប្រាស់គណនីរបស់អ្នកដើម្បីគ្រប់គ្រងព័ត៌មាន និងប្រព័ន្ធ។" />

    <!-- ២. Description: សេចក្ដីពណ៌នាសង្ខេបសម្រាប់ Google បង្ហាញ -->
    <meta name="description" content="ប្រព័ន្ធគ្រប់គ្រង និងចូលប្រើប្រាស់គណនីសម្រាប់និស្សិត លោកគ្រូ-អ្នកគ្រូ នៃសាកលវិទ្យាល័យជាតិមានជ័យ (NMU)។ Student & Teacher Login Portal." />
    
    <!-- ៣. Keywords: ពាក្យគន្លឹះល្អៗបំផុតសម្រាប់សាកលវិទ្យាល័យជាតិមានជ័យ -->
    <meta name="keywords" content="សាកលវិទ្យាល័យជាតិមានជ័យ, National Meanchey University, NMU, NMU-National, សាកលវិទ្យាល័យមានជ័យ, meanchey university, nmu.edu.kh, nmu login, ប្រព័ន្ធគ្រប់គ្រងសាលា, និស្សិតមានជ័យ" />

    
    <meta name="robots" content="noindex, follow" /> </Head>



  <div class="h-screen w-full relative overflow-hidden flex items-center justify-center p-0 md:p-8 bg-slate-50 dark:bg-[#141414]">
  
    <div 
        class="w-full max-w-5xl h-full md:max-h-[720px] z-10 flex flex-col md:flex-row md:border md:bg-white/80 dark:bg-slate-900 dark:md:bg-slate-900/80 backdrop-blur-2xl rounded-none md:border border-white/20 dark:md:border-slate-700/50 border-none overflow-hidden"
        :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }"
    >
      <!-- Left Side: Brand & Visuals -->
      <div        
      
      :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }"

      class="hidden md:flex md:w-[45%] bg-gradient-to-br from-[#2d9bd9] via-[#2d9bd9] to-[#2d9bd9] p-12 relative overflow-hidden flex-col justify-between text-white">
      
  
        <div class="relative z-10">
          <div class="flex items-center gap-3 mb-8">
            <div 
                class="bg-white p-1 rounded-full shadow-lg"
            >
                
                  <a href="/"  class="no-underline block">
                 

            <img 
                    src="/img/logo/logo.png" 
                    alt="NMU Logo" 
                class="w-20 h-20 rounded-full object-cover" 
                />
                  </a>

            </div>
            <div>
            
                <a-typography-title :level="1" class="!text-white">
                សាកលវិទ្យាល័យ
                <a-typography-title :level="1" class="!text-white">ជាតិមានជ័យ</a-typography-title>

              </a-typography-title>
              
            <a-typography-paragraph class="!text-lg !opacity-80 !font-light !leading-relaxed !m-0 !text-white/80">
              National Meanchey University 
            </a-typography-paragraph>
            
            
              </div>
          </div>

          <div class="space-y-6">
     

        
          </div>
        </div>

        <div class="relative z-10">
          <div 
            class="flex gap-4 items-center p-4 bg-white/10 backdrop-blur-md border border-white/10"
            :style="{ borderRadius: token.borderRadiusLG + 'px' }"
          >
            <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center">
              <GlobalOutlined class="text-xl" />
            </div>
            <div>
              <a-typography-paragraph class="!text-xs !opacity-70 !m-0 !text-white/70">Official Website</a-typography-paragraph>
              <a-typography-paragraph class="!text-sm !font-medium !m-0 !text-white">www.nmu.edu.kh</a-typography-paragraph>
            </div>
          </div>
          
        </div>
        
      </div>


      <!-- Right Side: Login Form -->
      <div class="w-full md:w-[55%] p-8 md:p-12 lg:p-16 flex flex-col justify-center  bg-slate-50 dark:bg-[#141414]">
        <div class="max-w-md mx-auto w-full">
          <!-- Mobile Logo -->
          <div class="flex md:hidden justify-center mb-8">
            <img 
                src="/img/logo/logo.png" 
                alt="Logo" 
                class="w-20 h-20 rounded-full object-cover" 
            />
          </div>

          <div class="mb-8">
            <a-typography-title :level="2" class="!text-3xl !font-extrabold !text-slate-800 dark:!text-white !mb-2 !tracking-tight">{{ t('login') }}</a-typography-title>
            <!-- <a-typography-paragraph class="!text-slate-500 dark:!text-slate-400 !text-sm !m-0">សូមបញ្ចូលគណនីរបស់អ្នកដើម្បីបន្ត</a-typography-paragraph> -->
          </div>

          <a-form layout="vertical" @submit.prevent="submit" class="login-form">
            <a-alert 
                v-if="status" 
                type="success" 
                :message="status" 
                show-icon 
                class="mb-6" 
                :style="{ borderRadius: token.borderRadiusLG + 'px' }"
            />

            <a-form-item 
              :validate-status="form.errors.email ? 'error' : ''" 
              :help="form.errors.email"
              class="mb-4"
            >
              <template #label>
            អ៊ីមែល (Email)
              </template>
              <a-input 
                v-model:value="form.email" 
                size="large" 
                placeholder="example@nmu.edu.kh" 
              >
                <template #prefix>
                  <UserOutlined class="text-slate-400" />
                </template>
              </a-input>
            </a-form-item>

            <a-form-item 
              :validate-status="form.errors.password ? 'error' : ''" 
              :help="form.errors.password"
              class="mb-6"
            >
              <template #label>
      លេខសម្ងាត់ (Password)
              </template>
              <a-input-password 
                v-model:value="form.password" 
                size="large" 
                placeholder="••••••••" 
              >
                <template #prefix>
                  <LockOutlined class="text-slate-400" />
                </template>
              </a-input-password>
            </a-form-item>

            <div class="flex items-center justify-between mb-6">
              <a-checkbox v-model:checked="form.remember" class="dark:text-slate-400">
                {{ t('remember_me') }}
              </a-checkbox>
              <Link v-if="canResetPassword" :href="route('password.request')" class="text-sm text-[#2d9bd9] hover:text-[#253982] transition-colors">
                {{ t('forgot_password') }}?
              </Link>
            </div>

            <a-button
              type="primary"
              block
              size="large"
              html-type="submit"
              :loading="form.processing"
            >
          {{ t('login') }}
            </a-button>

         
          </a-form>
        </div>
      </div>
    </div>

  
  </div>
  
</template>

