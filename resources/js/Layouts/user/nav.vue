
<script setup>
    import hader from '@/Layouts/logo/Sidebar_hader.vue'

    import { theme } from 'ant-design-vue';
    import { ref } from 'vue';
    import { MenuOutlined } from '@ant-design/icons-vue';

    // Import components
    import Usermenu from '@/Layouts/Common/user_menu.vue';
    import Theme from '@/Layouts/Common/Theme.vue';
    import Locale from '@/Layouts/Common/Locale.vue';

    // Get Ant Design Vue theme token
    const { useToken } = theme;
    const { token } = useToken();

    const activeMenu = ref('/');
    const showDrawer = ref(false); // State to control the mobile drawer visibility

    // Function for setting active state (used in original code)
    // We'll primarily rely on router/href for navigation in a real app
    function setActive(key) {
        activeMenu.value = key
    }

    // Handle desktop menu clicks
    function handleMenuClick({ key }) {
        setActive(key);
        // In a real Vue app, you'd use a router here: router.push(path)
        if (key === 'student-course') {
            window.location.href = '/student/course';
        } else if (key === '/') {
            window.location.href = '/';
        }
    }
    function handleMobileMenuClick(e) {
        handleMenuClick(e);
        // Important: Close the drawer after an item is clicked
        showDrawer.value = false;
    }
    import logo_with_title from '@/Layouts/logo/logo_with_title.vue'

</script>


<template>
    <a-layout-header class="custom-header">
        <div class="header-content">
            <logo_with_title/>
                <div class="menu-items desktop-only">
                    <div class="utility-items">
                        <Theme />
                        <Locale />
                        <Usermenu />
                    </div>
                </div>
                <div class="mobile-only">
                    <a-button type="text" @click="showDrawer = true" class="mobile-toggler-btn">
                        <template #icon>
                            <MenuOutlined style="font-size: 20px; color: #fff;" />
                        </template>
                    </a-button>
                </div>
        </div>
    </a-layout-header>
    <a-drawer title="Menu" placement="left" :open="showDrawer" @close="showDrawer = false" width="256" :body-style="{
            padding: '0',
            paddingBottom: isMobile ? '60px' : '0'
        }" :header-style="{ display: 'none' }">

        <hader />
        <a-menu mode="inline" :selectedKeys="[activeMenu]" @click="handleMobileMenuClick"
            :style="{ borderRight: 'none' }">
            <a-menu-item key="/">
                Home
            </a-menu-item>
            <a-menu-item key="student-course">
                ប្រតិបត្តិការ​ពិន្ទុ
            </a-menu-item>
            <a-menu-divider />
            <a-menu-item key="theme-mobile" :disabled="true">
                <Theme />
            </a-menu-item>
            <a-menu-item key="locale-mobile" :disabled="true">
                <Locale />
            </a-menu-item>
        </a-menu>
        <template #footer>
            <Usermenu />
        </template>
    </a-drawer>
</template>


<style scoped>
    /* Antdv uses a mobile-first approach for responsiveness, 
       but for layout, we use media queries to hide/show desktop/mobile elements. */

    /* General Header and Layout */
    .custom-header {
        padding: 0;
        height: 64px;
        line-height: 64px;
        color: v-bind('token.colorTextPrimary') !important;
        background-color: v-bind('token.colorPrimary') !important;
    }

    .header-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
        width: 100%;
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 16px;
    }

    /* Brand Styling (Kept to override Antdv defaults) */
    .brand-link {
        text-decoration: none;
    }



    /* ---------------------------------------------------- */
    /* Mobile Responsiveness Rules (The core of the "slide show" fix) */
    /* ---------------------------------------------------- */

    .desktop-only {
        display: flex;
        /* Show by default */
    }

    .mobile-only {
        display: none;
        /* Hide by default */
    }

    /* When the screen is smaller than 992px (Bootstrap's lg breakpoint) */
    @media (max-width: 991.98px) {
        .desktop-only {
            display: none;
            /* Hide the full desktop menu */
        }

        .mobile-only {
            display: block;
            /* Show the mobile toggler */
        }


    }
</style>