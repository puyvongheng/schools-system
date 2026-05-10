<script setup>
    import { ref, onMounted } from 'vue'
    import axios from 'axios'
    import { DashboardOutlined, HddOutlined, DatabaseOutlined, CloudOutlined } from '@ant-design/icons-vue'
import { Link } from '@inertiajs/vue3'

    const health = ref(null)
    const loading = ref(true)

    const loadHealth = async () => {
        try {
            const res = await axios.get('/dashboard/system-health')
            health.value = res.data
        } catch (err) {
            console.error("❌ Cannot load system health:", err)
        } finally {
            loading.value = false
        }
    }

    onMounted(() => {
        loadHealth()

        // Auto refresh every 10s
        setInterval(loadHealth, 10000)
    })
</script>

<template>
    <a-card title="⚙️ System Health" class="mb-4" :loading="loading">

        <template #extra>
             <Link href="/system/control">
                <a-button type="primary" size="small" >
                    control

                    </a-button>
            </Link>
        </template>

        <!-- CPU -->
        <div class="health-item">
            <DashboardOutlined class="icon" />
            <div>
                <strong>CPU Usage:</strong>
                <span>{{ health?.cpu_percent }}%</span>
            </div>
        </div>

        <!-- RAM -->
        <div class="health-item">
            <CloudOutlined class="icon" />
            <div>
                <strong>Memory:</strong>
                <span>{{ health?.memory.used_percent }}%</span>
                <small>
                    ({{ health?.memory.used_mb }}MB / {{ health?.memory.total_mb }}MB)
                </small>
            </div>
        </div>

        <!-- Disk -->
        <div class="health-item">
            <HddOutlined class="icon" />
            <div>
                <strong>Disk:</strong>
                <span>{{ health?.disk.used_percent }}%</span>
            </div>
        </div>

        <!-- DB Status -->
        <div class="health-item">
            <DatabaseOutlined class="icon" />
            <div>
                <strong>Database:</strong>
                <span :style="{ color: health?.db_status === 'OK' ? 'green' : 'red' }">
                    {{ health?.db_status }}
                </span>
            </div>
        </div>

        <!-- Sessions -->
        <div class="health-item">
            <UserOutlined class="icon" />
            <div>
                <strong>Active Sessions:</strong>
                <span>{{ health?.active_sessions }}</span>
            </div>
        </div>

    </a-card>
</template>

<style scoped>
    .health-item {
        display: flex;
        align-items: center;
        margin-bottom: 12px;
    }

    .icon {
        font-size: 22px;
        margin-right: 10px;
        color: #1677ff;
    }
</style>






