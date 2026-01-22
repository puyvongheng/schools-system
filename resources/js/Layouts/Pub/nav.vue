<template>
    <a-layout-header class="glass-header" :class="{ 'scrolled': isScrolled }">


        <div class="header-container">

            <!-- 🔹 Left: Logo -->

          <logo_with_title class="mobile-only" />
            <div class="header-left">
               <div class="mobile-only">
                    <button class="hamburger-btn" @click="showDrawer = true">
                        <MenuOutlined />
                    </button>
                </div>
            </div>

            <!-- 🔹 Center: Navigation -->
            <div class="header-center desktop-only">
                <nav class="nav-links">
                    <!-- Dropdown Menu -->
                

                    <!-- Standard Links -->
                    <Link href="/" class="nav-item" :class="{ 'active': $page.url === '/' }">
                        ទំព័រដើម
                    </Link>
                      <Link href="/public-register" class="nav-item" :class="{ 'active': $page.url === '/public-register' }">
                    ចុះឈ្មោះ                
                    </Link>
                    


                    <Link href="/about" class="nav-item" :class="{ 'active': $page.url === '/about' }">
                        អំពីយើង
                    </Link>
                    <Link href="/contact" class="nav-item" :class="{ 'active': $page.url === '/contact' }">
                        ទាក់ទង
                    </Link>

                        <a-dropdown :trigger="['hover']" placement="bottom">
                        <a class="nav-item dropdown-trigger" @click.prevent>
                            សេវាកម្មនិស្សិត
                            <DownOutlined class="arrow-icon" />
                        </a>
                        <template #overlay>
                            <a-menu class="modern-dropdown">
                                <a-menu-item key="1">ការផ្តល់អាហារូបករណ៍ និងជំនួយ</a-menu-item>
                                <a-menu-item key="2">អនុស្សរណៈជាមួយ ស.ជ.ម.</a-menu-item>
                                <a-menu-item key="3">ការផ្តល់អាហារូបករណ៍និស្សិត</a-menu-item>
                                <a-menu-item key="4">ការផ្តល់ជូនសិក្សានៅបរទេស</a-menu-item>
                                <a-menu-item key="5">ព្រឹត្តិការណ៍និស្សិត</a-menu-item>
                            </a-menu>
                        </template>
                    </a-dropdown>
                </nav>
            </div>

            <!-- 🔹 Right: Utility & Login -->
            <div class="header-right desktop-only">
                <div class="utility-wrapper">
                    <Theme />
                    <Locale />
                </div>
               <Link v-if="isGuest" href="/login" class="login-btn">
                    ចូលគណនី
                </Link>

              <!-- Logout (Authenticated only) -->
               <a-button v-else type="text" danger @click="logout">
                    ចាកចេញ
                </a-button>


            </div>


         <!-- 🔹 Mobile Toggle -->
        </div>

        <!-- 📱 Modern Drawer -->
        <a-drawer placement="left" :open="showDrawer" @close="showDrawer = false" width="300" 
            :header-style="{ display: 'none' , padding: '0'}" :body-style="{ padding: 0 }">

            <template #title>
                <span class="text-white">Menu</span>
            </template>


            <hader /> <!-- Assuming this is sidebar header content -->

          <div class="d-flex justify-content-center gap-3 mb-3">
                <Theme />
                <Locale />
            </div>

            <a-menu mode="inline" class="mobile-menu" :selectedKeys="[activeMenu]"
         
                @click="handleMobileMenuClick">
                
                <a-menu-item key="/">ទំព័រដើម</a-menu-item>
                <a-sub-menu key="services" title="សេវាកម្មនិស្សិត">
                    <a-menu-item key="1">ការផ្តល់អាហារូបករណ៍</a-menu-item>
                    <a-menu-item key="2">អនុស្សរណៈ</a-menu-item>
                    <a-menu-item key="3">ព្រឹត្តិការណ៍</a-menu-item>
                </a-sub-menu>

                
                <a-menu-item key="/public-register">ចុះឈ្មោះ</a-menu-item>

                <a-menu-item key="/about">អំពីយើង</a-menu-item>
                <a-menu-item key="/contact">ទាក់ទង</a-menu-item>

                <div class="mobile-utilities mt-4">

                    <br>

                    <a-space direction="vertical" style="width: 100%;">
                                <!-- Login -->
                                <Link
v-if="isGuest" href="/login"
                                >
                           <a-button size="small" block>ចូលគណនី</a-button>
                                </Link>

                            </a-space>






                </div>

            </a-menu>


        </a-drawer>

        

    </a-layout-header>


</template>

<script setup>
    import { ref, onMounted, onUnmounted ,computed} from "vue";
    import { Link, usePage } from "@inertiajs/vue3";
    import { MenuOutlined, DownOutlined } from "@ant-design/icons-vue";
    import axios from 'axios'

    // Components
    import hader from "@/Layouts/Sidebar_hader.vue";
    import logo_with_title from "@/Layouts/logo_with_title.vue";
    import Theme from "@/Layouts/Theme.vue";
    import Locale from "@/Layouts/Locale.vue";
    const page = usePage();
    const isGuest = computed(() => !page.props.auth?.user)

    const showDrawer = ref(false);
    const isScrolled = ref(false);
    // Handle Scroll Effect
    const handleScroll = () => {
        isScrolled.value = window.scrollY > 50;
    };

    onMounted(() => {
        window.addEventListener('scroll', handleScroll);
    });

    onUnmounted(() => {
        window.removeEventListener('scroll', handleScroll);
    });

    function handleMobileMenuClick() {
        showDrawer.value = false;
    }

        // --- Logout Logic ---
    const logout = async () => {
        try {
            await axios.post(route('logout'))
            window.location.href = '/' // Hard reload to clear state
        } catch (error) {

        }
    }



</script>

<style scoped>

    .glass-header {
        position: fixed;
        top: 0;
        left: 0;
        margin: 0;
        width: 100%;
        height: 60px;
        /* Slightly taller for modern look */
        z-index: 1000;
        /* Transparent initially */
        backdrop-filter: blur(10px);
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
       background: rgba(55, 55, 55, 0.85);
        transition: all 0.4s ease;
        padding: 0;
        display: flex;
        justify-content: center;
    }

    /* Scrolled State (Darker & blurrier) */
    .glass-header.scrolled {
        background: rgba(55, 55, 55, 0.85);
        backdrop-filter: blur(20px);
        height: 70px;
    }

    .header-container {
        width: 100%;
        max-width: 1400px;
        padding: 0 30px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    /* --- Navigation Links (Center) --- */
    .nav-links {
        display: flex;
        gap: 8px;
        background: rgba(255, 255, 255, 0.03);
        /* Subtle container */
        padding: 5px 8px;
        border-radius: 50px;
        border: 1px solid rgba(255, 255, 255, 0.05);
    }

    .nav-item {
        color: rgba(255, 255, 255, 0.8);
       /* font-size: 0.95rem; */
        /* font-weight: 500; */
        padding: 5px 10px;
        border-radius: 30px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        display: flex;
        align-items: center;
        gap: 6px;
        font-family: 'Kantumruy Pro', sans-serif;
    }

    .nav-item:hover {
        color: #fff;
        background: rgba(255, 255, 255, 0.1);
    }

    .nav-item.active {
       border: 1px solid rgb(0, 157, 255);
    }

    .arrow-icon {
        font-size: 10px;
        transition: transform 0.3s;
    }

    .dropdown-trigger:hover .arrow-icon {
        transform: rotate(180deg);
    }

    /* --- Right Side --- */
    .header-right {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .utility-wrapper {
        display: flex;
        gap: 15px;
    }

    .divider-vertical {
        width: 1px;
        height: 24px;
    }

    .login-btn {
        color: #fff;
        border: 1px solid rgba(255, 255, 255, 0.3);
        padding: 8px 24px;
        border-radius: 8px;
        transition: all 0.3s;
        font-family: 'Kantumruy Pro', sans-serif;
    }

    .login-btn:hover {
        background: #fff;
        color: #000;
        border-color: #fff;
    }

    /* --- Mobile --- */
    .hamburger-btn {
        background: transparent;
        border: none;
        color: white;
        font-size: 24px;
        cursor: pointer;
        padding: 5px;
    }

    .desktop-only {
        display: flex;
    }

    .mobile-only {
        display: none;
    }
    .mobile-menu {
        background-color: transparent !important;

    }

    /* Responsive */
    @media (max-width: 1024px) {
        .desktop-only {
            display: none;
        }

        .mobile-only {
            display: block;
        }
    }







</style>