<script setup>
    import { ref, computed, onMounted, onUnmounted } from 'vue';
    import {
        PhoneOutlined, ShopOutlined, CarOutlined, HomeOutlined,
        ClockCircleOutlined, UpOutlined, DownOutlined, CloseOutlined,
        FileTextOutlined
    } from '@ant-design/icons-vue';

    const props = defineProps({
        eta: Number,
        status: String
    });

    // --- Logic ---
    const placement = ref('bottom');
    const isOpen = ref(true); // ចាប់ផ្តើមមកគឺបើក
    const drawerHeight = ref('auto');

    const checkScreenSize = () => {
        placement.value = window.innerWidth >= 768 ? 'right' : 'bottom';
    };

    onMounted(() => {
        checkScreenSize();
        window.addEventListener('resize', checkScreenSize);
    });
    onUnmounted(() => {
        window.removeEventListener('resize', checkScreenSize);
    });

    // Helper Function
    const toggleDrawer = () => {
        isOpen.value = !isOpen.value;
    };

    const currentStep = computed(() => {
        switch (props.status) {
            case 'arrived': return 2;
            case 'picked_up': return 1;
            default: return 0;
        }
    });

    const statusColor = computed(() => props.status === 'arrived' ? '#52c41a' : '#FF6B00');
</script>

<template>
    <div class="panel-wrapper">

        <!-- 1. ប៊ូតុងអណ្តែត (បង្ហាញតែពេលផ្ទាំងត្រូវបានបិទ) -->
        <!-- Floating Re-open Button -->
        <transition name="fade">
            <div v-if="!isOpen" class="floating-trigger" @click="toggleDrawer">
                <div class="trigger-content">
                    <div class="trigger-icon">
                        <FileTextOutlined />
                    </div>
                    <div class="trigger-text">
                        <span class="t-title">Order #K8821</span>
                        <span class="t-status">On the way • {{ eta }} min</span>
                    </div>
                </div>
            </div>
        </transition>

        <!-- 2. ផ្ទាំង Drawer (ផ្ទាំងធំ) -->
        <a-drawer :placement="placement" :open="isOpen" :mask="false" :closable="false"
            :height="placement === 'bottom' ? 'auto' : '100%'" :width="400" root-class-name="tracking-drawer">
            <!-- Mobile Handle (សម្រាប់ចុចបិទ/បើក) -->
            <div v-if="placement === 'bottom'" class="mobile-handle-container" @click="toggleDrawer">
                <div class="drag-handle"></div>
            </div>

            <!-- Close Button for Desktop -->
            <div v-if="placement === 'right'" class="desktop-close-btn" @click="toggleDrawer">
                <CloseOutlined />
            </div>

            <!-- Content -->
            <div class="panel-content">
                <!-- Header -->
                <div class="panel-header">
                    <div class="order-info">
                        <h3 class="order-id">Order #K8821</h3>
                        <div class="tags">
                            <a-tag color="orange">2 Items</a-tag>
                            <a-tag color="green">Paid</a-tag>
                        </div>
                    </div>

                    <div class="eta-box">
                        <div class="eta-time" :style="{ color: statusColor }">
                            <ClockCircleOutlined class="mr-1" /> {{ eta }} min
                        </div>
                        <div class="eta-label">Arrival</div>
                    </div>
                </div>

                <a-divider style="margin: 15px 0;" />

                <!-- Steps -->
                <div class="steps-container">
                    <a-steps :current="currentStep" size="small" direction="horizontal">
                        <a-step title="Cooking"><template #icon>
                                <ShopOutlined />
                            </template></a-step>
                        <a-step title="Picked"><template #icon>
                                <CarOutlined />
                            </template></a-step>
                        <a-step title="Home"><template #icon>
                                <HomeOutlined />
                            </template></a-step>
                    </a-steps>
                </div>

                <!-- Driver Card -->
                <div class="driver-card mt-4">
                    <div class="d-flex align-items-center">
                        <a-avatar :size="54" src="https://cdn-icons-png.flaticon.com/512/3029/3029337.png"
                            class="driver-avatar" />
                        <div class="driver-info">
                            <h4 class="driver-name">Vibol Driver</h4>
                            <p class="driver-bike">Honda Dream • 1A-9999</p>
                            <div class="driver-rating"><i class="fas fa-star text-warning"></i> 4.9</div>
                        </div>
                    </div>
                    <a-button type="primary" shape="circle" size="large" class="btn-call">
                        <template #icon>
                            <PhoneOutlined />
                        </template>
                    </a-button>
                </div>

                <!-- Close Button (Bottom mobile) -->
                <div v-if="placement === 'bottom'" class="text-center mt-3">
                    <a-button type="text" size="small" style="color:#999" @click="toggleDrawer">
                        Hide Details
                        <DownOutlined />
                    </a-button>
                </div>
            </div>
        </a-drawer>
    </div>
</template>

<style>

    /* === 1. Floating Trigger Button (ប៊ូតុងអណ្តែតហៅផ្ទាំងមកវិញ) === */
    .floating-trigger {
        position: absolute;
        bottom: 30px;
        left: 50%;
        transform: translateX(-50%);
        background: white;
        padding: 10px 20px;
        border-radius: 50px;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
        cursor: pointer;
        z-index: 2000;
        /* នៅលើ Map */
        display: flex;
        align-items: center;
        transition: all 0.3s ease;
        width: 90%;
        max-width: 350px;
    }

    .floating-trigger:active {
        transform: translateX(-50%) scale(0.95);
    }

    .trigger-content {
        display: flex;
        align-items: center;
        width: 100%;
    }

    .trigger-icon {
        width: 40px;
        height: 40px;
        background: #FFF7E6;
        /* Orange light */
        color: #FF6B00;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        margin-right: 15px;
    }

    .trigger-text {
        display: flex;
        flex-direction: column;
    }

    .t-title {
        font-weight: bold;
        font-size: 14px;
        color: #333;
    }

    .t-status {
        font-size: 12px;
        color: #FF6B00;
        font-weight: 600;
    }

    /* Animation fade */
    .fade-enter-active,
    .fade-leave-active {
        transition: opacity 0.5s;
    }

    .fade-enter-from,
    .fade-leave-to {
        opacity: 0;
    }


    /* === 2. Drawer Customization === */
    .tracking-drawer .ant-drawer-content {
        background: rgba(255, 255, 255, 0.95) !important;
        backdrop-filter: blur(15px);
    }

    .tracking-drawer.ant-drawer-bottom .ant-drawer-content {
        border-top-left-radius: 20px;
        border-top-right-radius: 20px;
        box-shadow: 0 -5px 30px rgba(0, 0, 0, 0.15);
    }

    .mobile-handle-container {
        width: 100%;
        height: 25px;
        display: flex;
        justify-content: center;
        align-items: center;
        cursor: pointer;
    }

    .drag-handle {
        width: 40px;
        height: 5px;
        background-color: #e0e0e0;
        border-radius: 10px;
    }

    /* Desktop Close Btn */
    .desktop-close-btn {
        position: absolute;
        top: 15px;
        right: 15px;
        cursor: pointer;
        font-size: 18px;
        color: #999;
        z-index: 10;
    }

    .desktop-close-btn:hover {
        color: #333;
    }

    /* General Styles */
    .panel-content {
        padding: 0 10px 10px 10px;
    }

    .panel-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .order-id {
        font-size: 18px;
        font-weight: 700;
        margin: 0;
    }

    .eta-time {
        font-size: 22px;
        font-weight: 800;
        text-align: right;
    }

    .eta-label {
        font-size: 11px;
        color: #888;
        text-transform: uppercase;
        text-align: right;
    }

    .driver-card {
        background: #f8f9fa;
        border-radius: 16px;
        padding: 15px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border: 1px solid #eee;
    }

    .d-flex {
        display: flex;
    }

    .driver-info {
        margin-left: 15px;
    }

    .driver-name {
        margin: 0;
        font-weight: 600;
        color: #2c3e50;
    }

    .driver-bike {
        margin: 0;
        font-size: 12px;
        color: #7f8c8d;
    }

    .driver-rating {
        font-size: 11px;
        color: #f1c40f;
    }

    .tracking-drawer .ant-steps-item-process .ant-steps-item-icon {
        background: #FF6B00;
        border-color: #FF6B00;
    }

    .tracking-drawer .ant-steps-item-finish .ant-steps-item-icon {
        border-color: #FF6B00;
        color: #FF6B00;
    }

    .tracking-drawer .ant-steps-item-finish>.ant-steps-item-container>.ant-steps-item-tail::after {
        background-color: #FF6B00;
    }
</style>
