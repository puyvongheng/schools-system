<script setup>
import { Head } from '@inertiajs/vue3';
import { 
    CloudServerOutlined, 
    CodeOutlined, 
    DatabaseOutlined, 
    GlobalOutlined, 
    SafetyOutlined, 
    SettingOutlined, 
    CheckCircleOutlined,
    ArrowLeftOutlined
} from '@ant-design/icons-vue';
import { Link as routerLink } from '@inertiajs/vue3';
import PageHeader from '@/Pages/components/PageHeader.vue';
const props = defineProps({
    env_stats: Object
});
</script>

<template>
    <a-config-provider>
        <PageHeader
            title="Application Environment"
            sub-title="Complete technical overview of your system stack & configuration."
        >
            <template #breadcrumb>
                <a-breadcrumb>
                    <a-breadcrumb-item>
                        <router-link :href="route('system.control')">System Control</router-link>
                    </a-breadcrumb-item>
                    <a-breadcrumb-item>App Environment</a-breadcrumb-item>
                </a-breadcrumb>
            </template>
        </PageHeader>

        <div style="padding: 24px">
            <a-space direction="vertical" size="large" style="width: 100%">
                
                <a-row :gutter="[24, 24]">
                    <!-- Laravel Section -->
                    <a-col :xs="24" :lg="12">
                        <a-card title="Laravel Framework" :bordered="false">
                            <template #extra><CheckCircleOutlined style="color: #ff2d20" /></template>
                            <a-descriptions bordered size="small" :column="1">
                                <a-descriptions-item label="Version">{{ env_stats.laravel.version }}</a-descriptions-item>
                                <a-descriptions-item label="Environment">
                                    <a-tag color="blue">{{ env_stats.laravel.environment }}</a-tag>
                                </a-descriptions-item>
                                <a-descriptions-item label="Debug Mode">
                                    <a-tag :color="env_stats.laravel.debug ? 'orange' : 'green'">
                                        {{ env_stats.laravel.debug ? 'Enabled' : 'Disabled' }}
                                    </a-tag>
                                </a-descriptions-item>
                                <a-descriptions-item label="URL">{{ env_stats.laravel.url }}</a-descriptions-item>
                                <a-descriptions-item label="Timezone">{{ env_stats.laravel.timezone }}</a-descriptions-item>
                                <a-descriptions-item label="Locale">{{ env_stats.laravel.locale }}</a-descriptions-item>
                            </a-descriptions>
                        </a-card>
                    </a-col>

                    <!-- PHP Section -->
                    <a-col :xs="24" :lg="12">
                        <a-card title="PHP Runtime" :bordered="false">
                            <template #extra><CodeOutlined style="color: #777bb4" /></template>
                            <a-descriptions bordered size="small" :column="1">
                                <a-descriptions-item label="PHP Version">{{ env_stats.php.version }}</a-descriptions-item>
                                <a-descriptions-item label="SAPI Interface">{{ env_stats.php.interface }}</a-descriptions-item>
                                <a-descriptions-item label="Memory Limit">{{ env_stats.php.memory_limit }}</a-descriptions-item>
                                <a-descriptions-item label="Max Upload Size">{{ env_stats.php.upload_max_filesize }}</a-descriptions-item>
                                <a-descriptions-item label="Max Post Size">{{ env_stats.php.post_max_size }}</a-descriptions-item>
                            </a-descriptions>
                        </a-card>
                    </a-col>
                </a-row>

                <a-row :gutter="[24, 24]">
                    <!-- Config & Drivers -->
                    <a-col :xs="24" :lg="12">
                        <a-card title="Internal Drivers" :bordered="false">
                             <template #extra><DatabaseOutlined /></template>
                             <a-descriptions bordered size="small" :column="1">
                                <a-descriptions-item label="Default Cache">{{ env_stats.cache.default }}</a-descriptions-item>
                                <a-descriptions-item label="Session Driver">{{ env_stats.cache.session }}</a-descriptions-item>
                                <a-descriptions-item label="Queue Driver">{{ env_stats.cache.queue }}</a-descriptions-item>
                            </a-descriptions>
                        </a-card>
                    </a-col>

                    <!-- PHP Extensions -->
                     <a-col :xs="24" :lg="12">
                        <a-card title="Critical PHP Extensions" :bordered="false">
                            <template #extra><SettingOutlined /></template>
                            <div style="max-height: 180px; overflow-y: auto">
                                <a-tag v-for="ext in env_stats.php.extensions" :key="ext" style="margin-bottom: 8px">
                                    {{ ext }}
                                </a-tag>
                            </div>
                        </a-card>
                    </a-col>
                </a-row>

                <!-- Server Info -->
                <a-row :gutter="[24, 24]">
                    <a-col :span="24">
                        <a-card title="Network & Server Protocol" :bordered="false">
                            <template #extra><GlobalOutlined /></template>
                            <a-descriptions bordered size="small" :column="3">
                                <a-descriptions-item label="Web Server">{{ env_stats.server.software || 'N/A' }}</a-descriptions-item>
                                <a-descriptions-item label="Server IP">{{ env_stats.server.ip || 'Localhost' }}</a-descriptions-item>
                                <a-descriptions-item label="Protocol">{{ env_stats.server.protocol }}</a-descriptions-item>
                            </a-descriptions>
                        </a-card>
                    </a-col>
                </a-row>
            </a-space>
        </div>
    </a-config-provider>
</template>






