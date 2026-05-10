<template>
    <a-layout-header class="!p-0 !h-16 !leading-[64px] sticky top-0 z-[1000] w-full bg-primary" :style="{ backgroundColor: token.colorPrimary }">
        <div class="flex justify-between items-center w-full max-w-7xl mx-auto px-4">
            <logo_with_title/>
            
            <div class="hidden lg:flex items-center gap-4">
                <Theme />
                <Locale />
                <Usermenu />
            </div>

            <div class="lg:hidden">
                <a-button type="text" @click="showDrawer = true" class="!flex !items-center !justify-center !h-10 !w-10 !rounded-lg">
                    <MenuOutlined class="text-xl text-white" />
                </a-button>
            </div>
        </div>
    </a-layout-header>

    <a-drawer title="Menu" placement="left" :open="showDrawer" @close="showDrawer = false" width="280" :body-style="{ padding: '0' }" :header-style="{ display: 'none' }">
        <hader />
        <a-menu mode="inline" :selectedKeys="[activeMenu]" @click="handleMobileMenuClick" class="!border-none">
            <a-menu-item key="/">
                <template #icon><HomeOutlined /></template>
                Home
            </a-menu-item>
            <a-menu-item key="student-course">
                <template #icon><DashboardOutlined /></template>
                ប្រតិបត្តិការ​ពិន្ទុ
            </a-menu-item>
            <a-menu-divider />
            <div class="px-4 py-2 flex items-center gap-4">
                <Theme />
                <Locale />
            </div>
        </a-menu>
        <template #footer>
            <Usermenu />
        </template>
    </a-drawer>
</template>

<script setup>
    import hader from '@/Layouts/logo/Sidebar_hader.vue'
    import { theme } from 'ant-design-vue';
    import { ref } from 'vue';
    import { MenuOutlined, HomeOutlined, DashboardOutlined } from '@ant-design/icons-vue';
    import Usermenu from '@/Layouts/Common/user_menu.vue';
    import Theme from '@/Layouts/Common/Theme.vue';
    import Locale from '@/Layouts/Common/Locale.vue';
    import logo_with_title from '@/Layouts/logo/logo_with_title.vue'

    const { useToken } = theme;
    const { token } = useToken();

    const activeMenu = ref('/');
    const showDrawer = ref(false);

    function setActive(key) {
        activeMenu.value = key
    }

    function handleMenuClick({ key }) {
        setActive(key);
        if (key === 'student-course') {
            window.location.href = '/student/course';
        } else if (key === '/') {
            window.location.href = '/';
        }
    }
    
    function handleMobileMenuClick(e) {
        handleMenuClick(e);
        showDrawer.value = false;
    }
</script>





