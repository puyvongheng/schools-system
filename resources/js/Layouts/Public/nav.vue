<template>
    <a-layout-header 
        class="fixed top-0 left-0 w-full z-[1000] flex justify-center transition-all duration-500 p-0 h-[90px] backdrop-blur-md shadow-sm"
        :style="{ 
            background: isDarkMode ? 'rgba(15, 23, 42, 0.9)' : 'rgba(255, 255, 255, 0.9)',
            borderBottom: `1px solid ${token.colorBorderSecondary}`
        }"
    >
        <div class="w-full max-w-[1440px] h-full px-4 sm:px-10 flex items-center justify-between">
            <!-- 🔹 Left: Logo -->
            <div class="shrink-0">
             

                   <!-- Mobile Toggle -->
                <div class="lg:hidden flex">
                    <a-button type="text" @click="showDrawer = true" class="!h-12 !w-12 !flex !items-center !justify-center !rounded-xl">
                        <MenuOutlined class="text-[22px]" :style="{ color: token.colorTextHeading }" />
                    </a-button>

                  

                </div>

             


                <Link  href="/" class="flex hidden lg:flex  items-center gap-3.5 no-underline transition-transform duration-300 hover:scale-[1.02]">
                    <div class="bg-white rounded-full flex items-center justify-center shadow-md transition-all duration-300 overflow-hidden w-[50px] h-[50px]">
                        <img src="/img/logo/logo.png" alt="NMU Logo" class="h-[80%] object-contain" />
                    </div>
                    <div class="flex flex-col hidden lg:flex">
                        <a-typography-text class="!text-lg !leading-tight !m-0" :style="{ color: token.colorTextHeading }">{{ $t('nmu') }}</a-typography-text>
                        <a-typography-text class="!text-[11px]" :style="{ color: token.colorTextDescription }">National Meanchey University</a-typography-text>
                    </div>


                </Link>

            

            </div>

               <div class="flex flex-col  lg:hidden !items-center !justify-center">
                        <a-typography-text class="!text-lg !leading-tight !m-0" :style="{ color: token.colorTextHeading }">{{ $t('nmu') }}</a-typography-text>
                        <a-typography-text class="!text-[11px] !leading-tight" :style="{ color: token.colorTextDescription }">National Meanchey University</a-typography-text>
                    </div>


            <!-- 🔹 Center: Primary Navigation -->
            <div class="hidden lg:flex flex-1 justify-center">
                
                <nav class="flex gap-1 p-1.5 border transition-all duration-300" 
                     :style="{ 
                        background: isDarkMode ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.03)', 
                        borderColor: 'transparent', 
                        backdropFilter: 'blur(8px)',
                        borderRadius: token.borderRadiusLG + 'px'
                     }">
              
<!-- 
                    <a-dropdown :trigger="['hover']" placement="bottom" :mouseEnterDelay="0.1" :mouseLeaveDelay="0.2">
                        <a class="text-[15px] px-5 py-2 transition-all duration-300 flex items-center gap-2 no-underline whitespace-nowrap cursor-pointer"
                           :class="{ 'active': $page.url.startsWith('/majors') || $page.url.startsWith('/teachers') }"
                           :style="navLinkStyle(['/majors', '/teachers'])">
                            <a-typography-text :style="navLinkStyle(['/majors', '/teachers'])">{{ $t('menu.academic_programs') }}</a-typography-text>
                            <DownOutlined class="text-[10px] transition-transform duration-200 group-hover:rotate-180" />
                        </a>
                        <template #overlay>
                            <div class="p-3 min-w-[280px] shadow-2xl border mt-2.5" :style="{ background: token.colorBgElevated, borderColor: token.colorBorderSecondary, borderRadius: token.borderRadiusLG + 'px' }">
                                <a-menu class="!border-none !bg-transparent">
                                    <a-menu-item key="majors" class="!p-0 !mb-1.5" :style="{ borderRadius: token.borderRadius + 'px' }">
                                        <Link href="/majors-explorer" class="flex items-center gap-4 p-3 no-underline w-full">
                                            <div class="w-10 h-10 flex items-center justify-center text-lg shrink-0 bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400" :style="{ borderRadius: token.borderRadius + 'px' }">
                                                <ReadOutlined />
                                            </div>
                                            <div class="flex flex-col">
                                                <a-typography-text class="!text-[15px] !leading-tight" :style="{ color: token.colorTextHeading }">{{ $t('menu.academic_majors') }}</a-typography-text>
                                                <a-typography-text class="!text-xs opacity-70" :style="{ color: token.colorTextDescription }">Academic Majors & Programs</a-typography-text>
                                            </div>
                                        </Link>
                                    </a-menu-item>
                                    <a-menu-item key="teachers" class="!p-0" :style="{ borderRadius: token.borderRadius + 'px' }">
                                        <Link href="/teachers-explorer" class="flex items-center gap-4 p-3 no-underline w-full">
                                            <div class="w-10 h-10 flex items-center justify-center text-lg shrink-0 bg-purple-50 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400" :style="{ borderRadius: token.borderRadius + 'px' }">
                                                <TeamOutlined />
                                            </div>
                                            <div class="flex flex-col">
                                                <a-typography-text class="!text-[15px] !leading-tight" :style="{ color: token.colorTextHeading }">{{ $t('menu.faculty_leadership') }}</a-typography-text>
                                                <a-typography-text class="!text-xs opacity-70" :style="{ color: token.colorTextDescription }">Faculty & Leadership Team</a-typography-text>
                                            </div>
                                        </Link>
                                    </a-menu-item>

                                </a-menu>
                            </div>
                        </template>
                    </a-dropdown> -->

                     <Link href="/" class=" px-5 py-2 transition-all duration-300 flex items-center gap-2 no-underline whitespace-nowrap" :class="{ 'active': $page.url === '/' }" :style="navLinkStyle('/')">
                        <a-typography-text :style="navLinkStyle('/')">{{ $t('home') }}</a-typography-text>
                    </Link>

                    <Link href="/news" class=" px-5 py-2 transition-all duration-300 flex items-center gap-2 no-underline whitespace-nowrap" :class="{ 'active': $page.url.startsWith('/news') }" :style="navLinkStyle('/news')">
                        <a-typography-text :style="navLinkStyle('/news')">{{ $t('menu.news') }}</a-typography-text>
                    </Link>
                    <Link href="/services" class=" px-5 py-2 transition-all duration-300 flex items-center gap-2 no-underline whitespace-nowrap" :class="{ 'active': $page.url === '/services' }" :style="navLinkStyle('/services')">
                        <a-typography-text :style="navLinkStyle('/services')">{{ $t('menu.services') }}</a-typography-text>
                    </Link>
                    <Link href="/about" class="px-5 py-2 transition-all duration-300 flex items-center gap-2 no-underline whitespace-nowrap" :class="{ 'active': $page.url === '/about' }" :style="navLinkStyle('/about')">
                        <a-typography-text :style="navLinkStyle('/about')">{{ $t('menu.about_us') }}</a-typography-text>
                    </Link>
                    <Link href="/contact" class="px-5 py-2 transition-all duration-300 flex items-center gap-2 no-underline whitespace-nowrap" :class="{ 'active': $page.url === '/contact' }" :style="navLinkStyle('/contact')">
                        <a-typography-text :style="navLinkStyle('/contact')">{{ $t('contact') }}</a-typography-text>
                    </Link>
                </nav>
            </div>

          


            <!-- 🔹 Right: Utility & Auth -->
            <div class="flex items-center gap-5 shrink-0">
                <div class="hidden lg:flex gap-2">
                    <Theme />
                    <Locale />
                </div>

                <!-- Guest Actions -->
                <div v-if="isGuest" class="hidden lg:flex items-center gap-5">
                    <Link href="/login" class="text-[15px] no-underline transition-colors hover:text-primary" :style="{ color: token.colorTextSecondary }"><a-typography-text :style="{ color: token.colorTextSecondary }">{{ $t('login_account') }}</a-typography-text></Link>
                </div>

                <!-- Authenticated User -->
                <div v-else class="flex items-center">
                    <a-dropdown :trigger="['click']" placement="bottomRight">
                        <div class="p-1.5 pl-4.5 rounded-[40px] flex items-center gap-3 cursor-pointer transition-all duration-300 hover:-translate-y-px hover:shadow-md" :style="{ background: token.colorFillSecondary }">
                            <a-typography-text class="hidden lg:block !text-sm" :style="{ color: token.colorTextHeading }">{{ $page.props.auth?.user?.name }}</a-typography-text>
                            <div class="w-9 h-9 rounded-full flex items-center justify-center text-lg text-white shadow-sm" :style="{ background: token.colorPrimary }">
                                {{ $page.props.auth?.user?.name?.charAt(0).toUpperCase() }}
                            </div>
                        </div>
                        <template #overlay>
                            <a-menu class="!min-w-[220px] !rounded-2xl !p-2 !shadow-2xl !border" :style="{ background: token.colorBgElevated, borderColor: token.colorBorderSecondary }">
                                <div class="p-3 mb-2 border-b lg:hidden" :style="{ borderColor: token.colorBorderSecondary }">
                                    <a-typography-text class="!text-base" :style="{ color: token.colorTextHeading }">{{ $page.props.auth?.user?.name }}</a-typography-text>
                                    <div class="text-xs break-all opacity-70" :style="{ color: token.colorTextDescription }">{{ $page.props.auth?.user?.email }}</div>
                                </div>
                                <a-menu-item key="dashboard" class="!rounded-xl">
                                    <Link href="/" class="flex items-center gap-2.5 p-2 no-underline text-inherit w-full">
                                        <DashboardOutlined />
                                        <a-typography-text>{{ $t('menu_dashboard') }}</a-typography-text>
                                    </Link>
                                </a-menu-item>
                                <a-menu-divider />
                                <a-menu-item key="logout" @click="logout" danger class="!rounded-xl">
                                    <div class="flex items-center gap-2.5 p-2 w-full">
                                        <LogoutOutlined />
                                        <a-typography-text type="danger">{{ $t('sign_out') }}</a-typography-text>
                                    </div>
                                </a-menu-item>
                            </a-menu>
                        </template>
                    </a-dropdown>
                </div>

            

                <Link  href="/" class="flex  lg:hidden  items-center gap-3.5 no-underline transition-transform duration-300 hover:scale-[1.02]">
                   
                   
                    

                    <div class="bg-white rounded-full flex items-center justify-center shadow-md transition-all duration-300 overflow-hidden w-[50px] h-[50px]">
                        <img src="/img/logo/logo.png" alt="NMU Logo" class="h-[80%] object-contain" />
                    </div>
                  
                </Link>


            </div>

        </div>


        <!-- ══════════════════════════════════════
             📱 Mobile Navigation Drawer
        ══════════════════════════════════════ -->
        <a-drawer
            placement="left"
            :open="showDrawer"
            @close="showDrawer = false"
            width="min(80vw, 400px)"
            :header-style="{ display: 'none' }"
            :body-style="{ padding: 0 }"
        >
            <div class="flex flex-col h-full overflow-hidden bg-white dark:bg-antdark">
                <!-- ── Header ── -->
                <div class="p-4 flex items-center justify-between shrink-0">
                    <DrawerBrand />
                  
                    <a-button type="text" @click="showDrawer = false" class="!w-10 !h-10 !flex !items-center !justify-center !rounded-xl">
                        <CloseOutlined class="text-lg" :style="{ color: token.colorTextDescription }" />
                    </a-button>
                </div>

                <!-- ── User Banner (authenticated only) ── -->
                <div v-if="!isGuest" class="flex items-center gap-4 p-5 border-b shrink-0 transition-colors" :style="{ background: token.colorPrimary + '10', borderColor: token.colorBorderSecondary }">
                    <a-avatar :size="44" :style="{ backgroundColor: token.colorPrimary }" class="shrink-0">
                        {{ $page.props.auth?.user?.name?.charAt(0).toUpperCase() }}
                    </a-avatar>
                    <div class="flex flex-col min-w-0 flex-1">
                        <a-typography-text class="!text-[15px] truncate" :style="{ color: token.colorTextHeading }">{{ $page.props.auth?.user?.name }}</a-typography-text>
                        <span class="text-xs truncate opacity-70" :style="{ color: token.colorTextDescription }">{{ $page.props.auth?.user?.email }}</span>
                    </div>
                    <a-tag color="processing" class="!rounded-full !px-3 !text-[10px]">Active</a-tag>
                </div>

                  <div class="flex items-center gap-2 ml-auto mr-2">
                        <Theme />
                        <Locale />
                    </div>

                <!-- ── Nav Body ── -->
                <div class="flex-1 overflow-y-auto p-4 space-y-3">
                    <a-menu class="!border-none !bg-transparent !p-0" mode="vertical" :selectable="false">
                        <!-- Home Section -->
                        <Link href="/" @click="showDrawer = false" class="no-underline block">
                            <UserMenuItem 
                                :title="$t('home')" 
                                :active="$page.url === '/'" 
                                :icon-name="HomeOutlined" 
                            />
                        </Link>
                        
                        <Link href="/majors-explorer" @click="showDrawer = false" class="no-underline block">
                            <UserMenuItem 
                                :title="$t('menu.academic_majors')" 
                                :active="$page.url === '/majors-explorer'" 
                                :icon-name="ReadOutlined"
                            />
                        </Link>

                        <Link href="/teachers-explorer" @click="showDrawer = false" class="no-underline block">
                            <UserMenuItem 
                                :title="$t('menu.faculty_leadership')" 
                                :active="$page.url === '/teachers-explorer'" 
                                :icon-name="TeamOutlined"
                            />
                        </Link>

                        <div class="py-2 opacity-50">
                            <a-divider class="!m-0" />
                        </div>

                        <Link href="/news" @click="showDrawer = false" class="no-underline block">
                            <UserMenuItem 
                                :title="$t('menu.news')" 
                                :active="$page.url.startsWith('/news')" 
                                :icon-name="NotificationOutlined"
                            />
                        </Link>

                        <Link href="/services" @click="showDrawer = false" class="no-underline block">
                            <UserMenuItem 
                                :title="$t('menu.services')" 
                                :active="$page.url === '/services'" 
                                :icon-name="AppstoreOutlined"
                            />
                        </Link>

                        <Link href="/about" @click="showDrawer = false" class="no-underline block">
                            <UserMenuItem 
                                :title="$t('menu.about_us')" 
                                :active="$page.url === '/about'" 
                                :icon-name="InfoCircleOutlined"
                            />
                        </Link>

                        <Link href="/contact" @click="showDrawer = false" class="no-underline block">
                            <UserMenuItem 
                                :title="$t('contact')" 
                                :active="$page.url === '/contact'" 
                                :icon-name="PhoneOutlined"
                            />
                        </Link>
                    </a-menu>
                </div>

                <!-- ── Footer ── -->
                <div class="p-5 pb-8 shrink-0 flex flex-col gap-3.5 border-t" :style="{ borderColor: token.colorBorderSecondary }">
                    <div v-if="isGuest" class="w-full">
                        <Link href="/login" @click="showDrawer = false" class="block w-full">
                            <a-button block size="large" class="!rounded-xl !h-12" :style="{ borderColor: token.colorBorderSecondary, color: token.colorTextHeading }">
                                <a-typography-text>{{ $t('login_account') }}</a-typography-text>
                            </a-button>
                        </Link>
                    </div>

                     <div v-else class="grid grid-cols-2 gap-3 w-full">
                        <Link href="/" @click="showDrawer = false" class="block w-full">
                            <a-button block size="large" class="!rounded-xl !h-12 !flex !items-center !justify-center !gap-2" :style="{ borderColor: token.colorBorderSecondary, color: token.colorTextHeading }">
                                <DashboardOutlined />
                                <a-typography-text>{{ $t('menu_dashboard') }}</a-typography-text>
                            </a-button>
                        </Link>
                        <a-button block danger size="large" class="!rounded-xl !h-12 !flex !items-center !justify-center !gap-2" @click="logout">
                            <LogoutOutlined />
                            <a-typography-text type="danger">{{ $t('sign_out') }}</a-typography-text>
                        </a-button>
                    </div>
                </div>
            </div>
        </a-drawer>
    </a-layout-header>
</template>

<script setup>
import { ref, computed } from "vue";
import { Link, usePage, router } from "@inertiajs/vue3";
import {
    MenuOutlined, DownOutlined, ReadOutlined, TeamOutlined,
    LogoutOutlined, DashboardOutlined, CloseOutlined, HomeOutlined,
    NotificationOutlined, AppstoreOutlined, InfoCircleOutlined, PhoneOutlined
} from "@ant-design/icons-vue";
import Theme from "@/Layouts/Common/Theme.vue";
import Locale from "@/Layouts/Common/Locale.vue";
import DrawerBrand from "../logo/DrawerBrand.vue";
import UserMenuItem from "@/Layouts/Common/UserMenuItem.vue";
import { theme, message } from 'ant-design-vue';
import { isDarkMode } from '@/theme/store/theme';
import axios from 'axios';

const { useToken } = theme;
const { token } = useToken();

const page = usePage();
const isGuest = computed(() => !page.props.auth?.user);

const showDrawer = ref(false);





const navLinkStyle = (path) => {
    const currentPath = page.url;
    const isActive = Array.isArray(path)
        ? path.some(p => currentPath.startsWith(p))
        : currentPath === path || (path !== '/' && currentPath.startsWith(path));

    if (isActive) {
        return {
            background: '#3a9bdb',
            color: '#ffffff',
            boxShadow: '0 4px 14px 0 rgba(58, 155, 219, 0.4)',
            borderRadius: token.value.borderRadiusLG + 'px'
        };
    }
    return { 
        color: token.value.colorTextSecondary,
        borderRadius: token.value.borderRadiusLG + 'px'
    };
};

const logout = async () => {
    try {
        await axios.post(route('logout'));
        message.success('Logged out successfully');
        window.location.href = '/';
    } catch (error) {
        console.error(error);
    }
};
</script>

<style scoped>
</style>





