<template>
    <a-layout-header 
        class="fixed top-0 left-0 w-full z-[1000] flex justify-center transition-all duration-500 p-0 font-['Kantumruy_Pro'] h-[90px] backdrop-blur-md shadow-sm"
        :style="{ 
            background: isDarkMode ? 'rgba(15, 23, 42, 0.9)' : 'rgba(255, 255, 255, 0.9)',
            borderBottom: `1px solid ${token.colorBorderSecondary}`
        }"
    >
        <div class="w-full max-w-[1440px] h-full px-4 sm:px-10 flex items-center justify-between">
            <!-- 🔹 Left: Logo -->
            <div class="shrink-0">
                <Link href="/" class="flex items-center gap-3.5 no-underline transition-transform duration-300 hover:scale-[1.02]">
                    <div class="bg-white rounded-full flex items-center justify-center shadow-md transition-all duration-300 overflow-hidden w-[50px] h-[50px]">
                        <img src="/img/logo/logo.png" alt="NMU Logo" class="h-[80%] object-contain" />
                    </div>
                    <div class="flex flex-col hidden lg:flex">
                        <h1 class="text-lg font-bold leading-tight m-0" :style="{ color: token.colorTextHeading }">{{ $t('nmu') }}</h1>
                        <span class="text-[11px] font-medium tracking-wider uppercase" :style="{ color: token.colorTextDescription }">National Meanchey University</span>
                    </div>
                </Link>
            </div>

            <!-- 🔹 Center: Primary Navigation -->
            <div class="hidden lg:flex flex-1 justify-center">
                <nav class="flex gap-1 p-1.5 rounded-full border transition-all duration-300" 
                     :style="{ 
                        background: isDarkMode ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.03)', 
                        borderColor: 'transparent', 
                        backdropFilter: 'blur(8px)' 
                     }">
                    <Link href="/" class="text-[15px] font-semibold px-5 py-2 rounded-full transition-all duration-300 flex items-center gap-2 no-underline whitespace-nowrap" :class="{ 'active': $page.url === '/' }" :style="navLinkStyle('/')">
                        {{ $t('home') }}
                    </Link>

                    <a-dropdown :trigger="['hover']" placement="bottom" :mouseEnterDelay="0.1" :mouseLeaveDelay="0.2">
                        <a class="text-[15px] font-semibold px-5 py-2 rounded-full transition-all duration-300 flex items-center gap-2 no-underline whitespace-nowrap cursor-pointer"
                           :class="{ 'active': $page.url.startsWith('/majors') || $page.url.startsWith('/teachers') }"
                           :style="navLinkStyle(['/majors', '/teachers'])">
                            {{ $t('menu.academic_programs') }}
                            <DownOutlined class="text-[10px] transition-transform duration-200 group-hover:rotate-180" />
                        </a>
                        <template #overlay>
                            <div class="p-3 rounded-[20px] min-w-[280px] shadow-2xl border mt-2.5" :style="{ background: token.colorBgElevated, borderColor: token.colorBorderSecondary }">
                                <a-menu class="!border-none !bg-transparent">
                                    <a-menu-item key="majors" class="!p-0 !mb-1.5 !rounded-xl">
                                        <Link href="/majors-explorer" class="flex items-center gap-4 p-3 no-underline w-full">
                                            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-lg shrink-0 bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                                                <ReadOutlined />
                                            </div>
                                            <div class="flex flex-col">
                                                <span class="font-bold text-[15px] leading-tight" :style="{ color: token.colorTextHeading }">{{ $t('menu.academic_majors') }}</span>
                                                <span class="text-xs opacity-70" :style="{ color: token.colorTextDescription }">Academic Majors & Programs</span>
                                            </div>
                                        </Link>
                                    </a-menu-item>
                                    <a-menu-item key="teachers" class="!p-0 !rounded-xl">
                                        <Link href="/teachers-explorer" class="flex items-center gap-4 p-3 no-underline w-full">
                                            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-lg shrink-0 bg-purple-50 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400">
                                                <TeamOutlined />
                                            </div>
                                            <div class="flex flex-col">
                                                <span class="font-bold text-[15px] leading-tight" :style="{ color: token.colorTextHeading }">{{ $t('menu.faculty_leadership') }}</span>
                                                <span class="text-xs opacity-70" :style="{ color: token.colorTextDescription }">Faculty & Leadership Team</span>
                                            </div>
                                        </Link>
                                    </a-menu-item>
                                </a-menu>
                            </div>
                        </template>
                    </a-dropdown>

                    <Link href="/news" class="text-[15px] font-semibold px-5 py-2 rounded-full transition-all duration-300 flex items-center gap-2 no-underline whitespace-nowrap" :class="{ 'active': $page.url.startsWith('/news') }" :style="navLinkStyle('/news')">
                        {{ $t('menu.news') }}
                    </Link>
                    <Link href="/services" class="text-[15px] font-semibold px-5 py-2 rounded-full transition-all duration-300 flex items-center gap-2 no-underline whitespace-nowrap" :class="{ 'active': $page.url === '/services' }" :style="navLinkStyle('/services')">
                        {{ $t('menu.services') }}
                    </Link>
                    <Link href="/about" class="text-[15px] font-semibold px-5 py-2 rounded-full transition-all duration-300 flex items-center gap-2 no-underline whitespace-nowrap" :class="{ 'active': $page.url === '/about' }" :style="navLinkStyle('/about')">
                        {{ $t('menu.about_us') }}
                    </Link>
                    <Link href="/contact" class="text-[15px] font-semibold px-5 py-2 rounded-full transition-all duration-300 flex items-center gap-2 no-underline whitespace-nowrap" :class="{ 'active': $page.url === '/contact' }" :style="navLinkStyle('/contact')">
                        {{ $t('contact') }}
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
                    <Link href="/login" class="font-bold text-[15px] no-underline transition-colors hover:text-primary" :style="{ color: token.colorTextSecondary }">{{ $t('login_account') }}</Link>
                </div>

                <!-- Authenticated User -->
                <div v-else class="flex items-center">
                    <a-dropdown :trigger="['click']" placement="bottomRight">
                        <div class="p-1.5 pl-4.5 rounded-[40px] flex items-center gap-3 cursor-pointer transition-all duration-300 hover:-translate-y-px hover:shadow-md" :style="{ background: token.colorFillSecondary }">
                            <span class="hidden lg:block font-bold text-sm" :style="{ color: token.colorTextHeading }">{{ $page.props.auth?.user?.name }}</span>
                            <div class="w-9 h-9 rounded-full flex items-center justify-center text-lg text-white font-extrabold shadow-sm" :style="{ background: token.colorPrimary }">
                                {{ $page.props.auth?.user?.name?.charAt(0).toUpperCase() }}
                            </div>
                        </div>
                        <template #overlay>
                            <a-menu class="!min-w-[220px] !rounded-2xl !p-2 !shadow-2xl !border" :style="{ background: token.colorBgElevated, borderColor: token.colorBorderSecondary }">
                                <div class="p-3 mb-2 border-b lg:hidden" :style="{ borderColor: token.colorBorderSecondary }">
                                    <div class="font-bold text-base" :style="{ color: token.colorTextHeading }">{{ $page.props.auth?.user?.name }}</div>
                                    <div class="text-xs break-all opacity-70" :style="{ color: token.colorTextDescription }">{{ $page.props.auth?.user?.email }}</div>
                                </div>
                                <a-menu-item key="dashboard" class="!rounded-xl">
                                    <Link href="/" class="flex items-center gap-2.5 p-2 font-semibold no-underline text-inherit w-full">
                                        <DashboardOutlined />
                                        <span>{{ $t('menu_dashboard') }}</span>
                                    </Link>
                                </a-menu-item>
                                <a-menu-divider />
                                <a-menu-item key="logout" @click="logout" danger class="!rounded-xl">
                                    <div class="flex items-center gap-2.5 p-2 font-semibold w-full">
                                        <LogoutOutlined />
                                        <span>{{ $t('sign_out') }}</span>
                                    </div>
                                </a-menu-item>
                            </a-menu>
                        </template>
                    </a-dropdown>
                </div>

                <!-- Mobile Toggle -->
                <div class="lg:hidden">
                    <a-button type="text" @click="showDrawer = true" class="!h-12 !w-12 !flex !items-center !justify-center !rounded-xl">
                        <MenuOutlined class="text-[22px]" :style="{ color: token.colorTextHeading }" />
                    </a-button>
                </div>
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
                    <div class="flex items-center gap-2 ml-auto mr-2">
                        <Theme />
                        <Locale />
                    </div>
                    <a-button type="text" @click="showDrawer = false" class="!w-10 !h-10 !flex !items-center !justify-center !rounded-xl">
                        <CloseOutlined class="text-lg" :style="{ color: token.colorTextDescription }" />
                    </a-button>
                </div>

                <!-- ── User Banner (authenticated only) ── -->
                <div v-if="!isGuest" class="flex items-center gap-4 p-5 border-b shrink-0 transition-colors" :style="{ background: token.colorPrimary + '10', borderColor: token.colorBorderSecondary }">
                    <a-avatar :size="44" :style="{ backgroundColor: token.colorPrimary, fontWeight: 800 }" class="shrink-0">
                        {{ $page.props.auth?.user?.name?.charAt(0).toUpperCase() }}
                    </a-avatar>
                    <div class="flex flex-col min-w-0 flex-1">
                        <span class="font-bold text-[15px] truncate" :style="{ color: token.colorTextHeading }">{{ $page.props.auth?.user?.name }}</span>
                        <span class="text-xs truncate opacity-70" :style="{ color: token.colorTextDescription }">{{ $page.props.auth?.user?.email }}</span>
                    </div>
                    <a-tag color="processing" class="!rounded-full !px-3 !text-[10px] !font-bold">Active</a-tag>
                </div>

                <!-- ── Nav Body ── -->
                <div class="flex-1 overflow-y-auto p-4 space-y-3">
                    <!-- Home Section -->
                    <Link href="/" @click="showDrawer = false" 
                          class="flex items-center gap-4 p-3.5 rounded-2xl transition-all no-underline"
                          :class="{ 'text-white shadow-lg': $page.url === '/' }"
                          :style="{ 
                              background: $page.url === '/' ? '#3a9bdb' : '', 
                              color: $page.url === '/' ? '#fff' : token.colorTextHeading,
                              boxShadow: $page.url === '/' ? '0 10px 20px -5px rgba(58, 155, 219, 0.3)' : ''
                          }">
                        <div class="w-11 h-11 rounded-xl flex items-center justify-center text-xl shrink-0"
                             :class="$page.url === '/' ? 'bg-white/20' : 'bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400'">
                            <HomeOutlined />
                        </div>
                        <div class="flex flex-col">
                            <span class="font-bold text-[16px] leading-tight">{{ $t('home') }}</span>
                            <span class="text-[11px] opacity-70" :class="$page.url === '/' ? 'text-white' : 'text-slate-500'">Back to main page</span>
                        </div>
                    </Link>

                    <!-- Group: Academic -->
                    <div class="pt-2 px-4 flex items-center gap-2">
                        <div class="h-px flex-1 bg-slate-100 dark:bg-slate-800"></div>
                        <span class="text-[10px] font-black uppercase tracking-[0.2em] opacity-40 whitespace-nowrap" :style="{ color: token.colorTextHeading }">
                            {{ $t('menu.academic_programs') }}
                        </span>
                        <div class="h-px flex-1 bg-slate-100 dark:bg-slate-800"></div>
                    </div>
                    
                    <Link href="/majors-explorer" @click="showDrawer = false" 
                          class="flex items-center gap-4 p-3.5 rounded-2xl transition-all no-underline"
                          :class="{ 'text-white shadow-lg': $page.url === '/majors-explorer' }"
                          :style="{ 
                              background: $page.url === '/majors-explorer' ? '#3a9bdb' : '', 
                              color: $page.url === '/majors-explorer' ? '#fff' : token.colorTextHeading,
                              boxShadow: $page.url === '/majors-explorer' ? '0 10px 20px -5px rgba(58, 155, 219, 0.3)' : ''
                          }">
                        <div class="w-11 h-11 rounded-xl flex items-center justify-center text-xl shrink-0"
                             :class="$page.url === '/majors-explorer' ? 'bg-white/20' : 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400'">
                            <ReadOutlined />
                        </div>
                        <div class="flex flex-col">
                            <span class="font-bold text-[16px] leading-tight">{{ $t('menu.academic_majors') }}</span>
                            <span class="text-[11px] opacity-70" :class="$page.url === '/majors-explorer' ? 'text-white' : 'text-slate-500'">Academic Majors & Programs</span>
                        </div>
                    </Link>

                    <Link href="/teachers-explorer" @click="showDrawer = false" 
                          class="flex items-center gap-4 p-3.5 rounded-2xl transition-all no-underline"
                          :class="{ 'text-white shadow-lg': $page.url === '/teachers-explorer' }"
                          :style="{ 
                              background: $page.url === '/teachers-explorer' ? '#3a9bdb' : '', 
                              color: $page.url === '/teachers-explorer' ? '#fff' : token.colorTextHeading,
                              boxShadow: $page.url === '/teachers-explorer' ? '0 10px 20px -5px rgba(58, 155, 219, 0.3)' : ''
                          }">
                        <div class="w-11 h-11 rounded-xl flex items-center justify-center text-xl shrink-0"
                             :class="$page.url === '/teachers-explorer' ? 'bg-white/20' : 'bg-purple-50 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400'">
                            <TeamOutlined />
                        </div>
                        <div class="flex flex-col">
                            <span class="font-bold text-[16px] leading-tight">{{ $t('menu.faculty_leadership') }}</span>
                            <span class="text-[11px] opacity-70" :class="$page.url === '/teachers-explorer' ? 'text-white' : 'text-slate-500'">Faculty & Leadership Team</span>
                        </div>
                    </Link>

                    <!-- Group: Information -->
                    <div class="pt-2 px-4 flex items-center gap-2">
                        <div class="h-px flex-1 bg-slate-100 dark:bg-slate-800"></div>
                        <span class="text-[10px] font-black uppercase tracking-[0.2em] opacity-40 whitespace-nowrap" :style="{ color: token.colorTextHeading }">
                            {{ $t('menu.news') }} & Support
                        </span>
                        <div class="h-px flex-1 bg-slate-100 dark:bg-slate-800"></div>
                    </div>

                    <div class="space-y-1.5">
                        <Link href="/news" @click="showDrawer = false" 
                              class="flex items-center gap-4 p-3.5 rounded-2xl transition-all no-underline"
                              :class="{ 'text-white shadow-lg': $page.url.startsWith('/news') }"
                              :style="{ 
                                  background: $page.url.startsWith('/news') ? '#3a9bdb' : '', 
                                  color: $page.url.startsWith('/news') ? '#fff' : token.colorTextHeading,
                                  boxShadow: $page.url.startsWith('/news') ? '0 10px 20px -5px rgba(58, 155, 219, 0.3)' : ''
                              }">
                            <div class="w-11 h-11 rounded-xl flex items-center justify-center text-xl shrink-0"
                                 :class="$page.url.startsWith('/news') ? 'bg-white/20' : 'bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400'">
                                <NotificationOutlined />
                            </div>
                            <div class="flex flex-col">
                                <span class="font-bold text-[16px] leading-tight">{{ $t('menu.news') }}</span>
                                <span class="text-[11px] opacity-70" :class="$page.url.startsWith('/news') ? 'text-white' : 'text-slate-500'">Latest updates & announcements</span>
                            </div>
                        </Link>

                        <Link href="/services" @click="showDrawer = false" 
                              class="flex items-center gap-4 p-3.5 rounded-2xl transition-all no-underline"
                              :class="{ 'text-white shadow-lg': $page.url === '/services' }"
                              :style="{ 
                                  background: $page.url === '/services' ? '#3a9bdb' : '', 
                                  color: $page.url === '/services' ? '#fff' : token.colorTextHeading,
                                  boxShadow: $page.url === '/services' ? '0 10px 20px -5px rgba(58, 155, 219, 0.3)' : ''
                              }">
                            <div class="w-11 h-11 rounded-xl flex items-center justify-center text-xl shrink-0"
                                 :class="$page.url === '/services' ? 'bg-white/20' : 'bg-cyan-50 text-cyan-600 dark:bg-cyan-900/30 dark:text-cyan-400'">
                                <AppstoreOutlined />
                            </div>
                            <div class="flex flex-col">
                                <span class="font-bold text-[16px] leading-tight">{{ $t('menu.services') }}</span>
                                <span class="text-[11px] opacity-70" :class="$page.url === '/services' ? 'text-white' : 'text-slate-500'">Student & academic services</span>
                            </div>
                        </Link>

                        <Link href="/about" @click="showDrawer = false" 
                              class="flex items-center gap-4 p-3.5 rounded-2xl transition-all no-underline"
                              :class="{ 'text-white shadow-lg': $page.url === '/about' }"
                              :style="{ 
                                  background: $page.url === '/about' ? '#3a9bdb' : '', 
                                  color: $page.url === '/about' ? '#fff' : token.colorTextHeading,
                                  boxShadow: $page.url === '/about' ? '0 10px 20px -5px rgba(58, 155, 219, 0.3)' : ''
                              }">
                            <div class="w-11 h-11 rounded-xl flex items-center justify-center text-xl shrink-0"
                                 :class="$page.url === '/about' ? 'bg-white/20' : 'bg-amber-50 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400'">
                                <InfoCircleOutlined />
                            </div>
                            <div class="flex flex-col">
                                <span class="font-bold text-[16px] leading-tight">{{ $t('menu.about_us') }}</span>
                                <span class="text-[11px] opacity-70" :class="$page.url === '/about' ? 'text-white' : 'text-slate-500'">Our history and mission</span>
                            </div>
                        </Link>

                        <Link href="/contact" @click="showDrawer = false" 
                              class="flex items-center gap-4 p-3.5 rounded-2xl transition-all no-underline"
                              :class="{ 'text-white shadow-lg': $page.url === '/contact' }"
                              :style="{ 
                                  background: $page.url === '/contact' ? '#3a9bdb' : '', 
                                  color: $page.url === '/contact' ? '#fff' : token.colorTextHeading,
                                  boxShadow: $page.url === '/contact' ? '0 10px 20px -5px rgba(58, 155, 219, 0.3)' : ''
                              }">
                            <div class="w-11 h-11 rounded-xl flex items-center justify-center text-xl shrink-0"
                                 :class="$page.url === '/contact' ? 'bg-white/20' : 'bg-rose-50 text-rose-600 dark:bg-rose-900/30 dark:text-rose-400'">
                                <PhoneOutlined />
                            </div>
                            <div class="flex flex-col">
                                <span class="font-bold text-[16px] leading-tight">{{ $t('contact') }}</span>
                                <span class="text-[11px] opacity-70" :class="$page.url === '/contact' ? 'text-white' : 'text-slate-500'">Get in touch with us</span>
                            </div>
                        </Link>
                    </div>
                </div>

                <!-- ── Footer ── -->
                <div class="p-5 pb-8 shrink-0 flex flex-col gap-3.5 border-t" :style="{ borderColor: token.colorBorderSecondary }">
                    <div v-if="isGuest" class="w-full">
                        <Link href="/login" @click="showDrawer = false" class="block w-full">
                            <a-button block size="large" class="!rounded-xl !font-bold !h-12" :style="{ borderColor: token.colorBorderSecondary, color: token.colorTextHeading }">
                                {{ $t('login_account') }}
                            </a-button>
                        </Link>
                    </div>

                    <div v-else class="grid grid-cols-2 gap-3 w-full">
                        <Link href="/" @click="showDrawer = false" class="block w-full">
                            <a-button block size="large" class="!rounded-xl !font-bold !h-12 !flex !items-center !justify-center !gap-2" :style="{ borderColor: token.colorBorderSecondary, color: token.colorTextHeading }">
                                <DashboardOutlined />
                                {{ $t('menu_dashboard') }}
                            </a-button>
                        </Link>
                        <a-button block danger size="large" class="!rounded-xl !font-bold !h-12 !flex !items-center !justify-center !gap-2" @click="logout">
                            <LogoutOutlined />
                            {{ $t('sign_out') }}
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
            boxShadow: '0 4px 14px 0 rgba(58, 155, 219, 0.4)'
        };
    }
    return { color: token.value.colorTextSecondary };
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
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&display=swap');
</style>





