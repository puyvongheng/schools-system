<template>
    <header class="welcome-banner" :style="bannerStyle">
        <div class="welcome-text">
            <h1>សួស្តី, {{ userName }}! 👋</h1>
            <p>នេះជារបាយការណ៍សង្ខេបសម្រាប់ថ្ងៃនេះ។</p>
        </div>
        <div class="welcome-actions">
            <a-button type="primary" shape="round" size="large" ghost :style="{ color: 'white', borderColor: 'white' }">
                <template #icon>
                    <DownloadOutlined />
                </template>
                Download Report
            </a-button>
        </div>
    </header>
</template>

<script setup>
    import { DownloadOutlined } from '@ant-design/icons-vue'
    defineProps({
        userName: String,
        bannerStyle: Object
    })
</script>

<style scoped>
    .welcome-banner {
        border-radius: 16px;
        padding: 40px;
        color: white;
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: relative;
        overflow: hidden;
    }

    .welcome-banner::after {
        content: '';
        position: absolute;
        top: -50px;
        right: -50px;
        width: 200px;
        height: 200px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
    }

    .welcome-text h1 {
        color: white;
        font-size: 28px;
        font-weight: 800;
        margin: 0;
    }

    @media (max-width: 768px) {
        .welcome-banner {
            flex-direction: column;
            text-align: center;
            padding: 30px;
        }

        .welcome-actions {
            margin-top: 20px;
        }
    }
</style>





