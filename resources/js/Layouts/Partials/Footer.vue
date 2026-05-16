<template>
    <footer class="pt-12 pb-6 bg-white dark:bg-antdark border-t border-gray-100 dark:border-gray-800 relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-8 justify-between">

                <!-- 1. Brand / About -->
                <div class="lg:col-span-4 mb-4">
                    <a-typography-title :level="5" class="!text-lg !mb-4 !text-gray-900 dark:!text-white">{{ $t('nmu') }}</a-typography-title>
                    <a-typography-paragraph class="text-gray-600 dark:text-gray-400 text-sm leading-relaxed mt-3">
                        {{ $t('nmu_desc') }}
                    </a-typography-paragraph>
                    <div class="mt-6 space-y-2.5">
                        <div class="flex items-center text-gray-600 dark:text-gray-400 text-sm">
                            <EnvironmentOutlined class="text-amber-500 mr-2.5" />
                            <a-typography-text class="!text-gray-600 dark:!text-gray-400 !text-sm">{{ $t('address') }}</a-typography-text>
                        </div>
                        <div class="flex items-center text-gray-600 dark:text-gray-400 text-sm">
                            <PhoneOutlined class="text-amber-500 mr-2.5" />
                            <a-typography-text class="!text-gray-600 dark:!text-gray-400 !text-sm">+855 12 345 678</a-typography-text>
                        </div>
                        <div class="flex items-center text-gray-600 dark:text-gray-400 text-sm">
                            <MailOutlined class="text-amber-500 mr-2.5" />
                            <a-typography-text class="!text-gray-600 dark:!text-gray-400 !text-sm">info@nmu.edu.kh</a-typography-text>
                        </div>
                    </div>
                </div>

                <!-- 2. Quick Links -->
                <div class="lg:col-span-2 md:col-span-1 col-span-1 mb-4">
                    <a-typography-title :level="4" class="!text-[0.95rem] !mb-5 !text-gray-900 dark:!text-white">{{ $t('about_university') }}</a-typography-title>
                    <div class="flex flex-col space-y-3">
                        <a-typography-paragraph class="!m-0">
                            <a href="#" class="text-gray-600 dark:text-gray-400 text-sm no-underline transition-all duration-300 inline-block hover:text-primary hover:translate-x-1.5">{{ $t('brief_history') }}</a>
                        </a-typography-paragraph>
                        <a-typography-paragraph class="!m-0">
                            <a href="#" class="text-gray-600 dark:text-gray-400 text-sm no-underline transition-all duration-300 inline-block hover:text-primary hover:translate-x-1.5">{{ $t('vision_mission') }}</a>
                        </a-typography-paragraph>
                        <a-typography-paragraph class="!m-0">
                            <a href="#" class="text-gray-600 dark:text-gray-400 text-sm no-underline transition-all duration-300 inline-block hover:text-primary hover:translate-x-1.5">{{ $t('structure') }}</a>
                        </a-typography-paragraph>
                        <a-typography-paragraph class="!m-0">
                            <a href="#" class="text-gray-600 dark:text-gray-400 text-sm no-underline transition-all duration-300 inline-block hover:text-primary hover:translate-x-1.5">{{ $t('partnerships') }}</a>
                        </a-typography-paragraph>
                    </div>
                </div>

                <!-- 3. Student Services -->
                <div class="lg:col-span-2 md:col-span-1 col-span-1 mb-4">
                    <a-typography-title :level="4" class="!text-[0.95rem] !mb-5 !text-gray-900 dark:!text-white">{{ $t('for_students') }}</a-typography-title>
                    <div class="flex flex-col space-y-3">
                        <a-typography-paragraph class="!m-0">
                            <a href="#" class="text-gray-600 dark:text-gray-400 text-sm no-underline transition-all duration-300 inline-block hover:text-primary hover:translate-x-1.5">{{ $t('enrollment') }}</a>
                        </a-typography-paragraph>
                        <a-typography-paragraph class="!m-0">
                            <a href="#" class="text-gray-600 dark:text-gray-400 text-sm no-underline transition-all duration-300 inline-block hover:text-primary hover:translate-x-1.5">{{ $t('scholarships') }}</a>
                        </a-typography-paragraph>
                        <a-typography-paragraph class="!m-0">
                            <a href="#" class="text-gray-600 dark:text-gray-400 text-sm no-underline transition-all duration-300 inline-block hover:text-primary hover:translate-x-1.5">{{ $t('library') }}</a>
                        </a-typography-paragraph>
                        <a-typography-paragraph class="!m-0">
                            <a href="#" class="text-gray-600 dark:text-gray-400 text-sm no-underline transition-all duration-300 inline-block hover:text-primary hover:translate-x-1.5">{{ $t('accommodation') }}</a>
                        </a-typography-paragraph>
                    </div>
                </div>

                <!-- 4. App & Social -->
                <div class="lg:col-span-4 md:col-span-1 mb-4">
                    <a-typography-title :level="4" class="!text-[0.95rem] !mb-5 !text-gray-900 dark:!text-white">{{ $t('Social Networks') }}</a-typography-title>

           

                    <div class="flex gap-3">
                        <a href="#" class="w-9 h-9 rounded-full flex items-center justify-center text-lg transition-all duration-300 bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-[#1877f2] hover:text-white">
                            <FacebookFilled />
                        </a>
                        <a href="#" class="w-9 h-9 rounded-full flex items-center justify-center text-lg transition-all duration-300 bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-[#0088cc] hover:text-white">
                            <SendOutlined />
                        </a>
                        <a href="#" class="w-9 h-9 rounded-full flex items-center justify-center text-lg transition-all duration-300 bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-[#ff0000] hover:text-white">
                            <YoutubeFilled />
                        </a>
                        <a href="#" class="w-9 h-9 rounded-full flex items-center justify-center text-lg transition-all duration-300 bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-[#0077b5] hover:text-white">
                            <LinkedinFilled />
                        </a>
                    </div>
                </div>
            </div>

            <!-- Bottom Bar -->
            <div class="py-6 mt-12 border-t border-gray-100 dark:border-gray-800">
                <div class="flex flex-col md:flex-row justify-between items-center gap-4">
                    <a-typography-paragraph class="text-xs text-gray-500 m-0">
                        {{ $t('copyright') }}
                    </a-typography-paragraph>
                    <div class="flex items-center gap-4 text-xs text-gray-500">
                        <a-typography-paragraph class="!m-0">
                            <a href="#" >{{ $t('privacy_policy') }}</a>
                        </a-typography-paragraph>
                        <a-typography-text class="!text-gray-300 dark:!text-gray-700">|</a-typography-text>
                        <a-typography-paragraph class="!m-0">
                            <a href="#" >{{ $t('terms_of_use') }}</a>
                        </a-typography-paragraph>
                    </div>
                </div>
            </div>
        </div>
    </footer>
</template>

<script setup>
import {
    EnvironmentOutlined, PhoneOutlined, MailOutlined,
    AppleFilled, AndroidFilled,
    FacebookFilled, YoutubeFilled, LinkedinFilled, SendOutlined
} from '@ant-design/icons-vue';
import { ref } from 'vue'

const installing = ref(false)

const installApp = async () => {
    if (!window.installPWA) return
    installing.value = true
    try {
        await window.installPWA()
    } finally {
        installing.value = false
    }
}
</script>

<style scoped>
</style>e>





