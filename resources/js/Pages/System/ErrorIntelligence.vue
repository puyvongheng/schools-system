<script setup>
import { Head, router } from '@inertiajs/vue3';
import { 
    WarningOutlined, 
    SyncOutlined,
    ArrowLeftOutlined,
    FilterOutlined,
    FileSearchOutlined,
    DeleteOutlined,
    EyeOutlined
} from '@ant-design/icons-vue';
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3'
import PageHeader from '@/Pages/components/PageHeader.vue';
import VueApexCharts from 'vue3-apexcharts';

const props = defineProps({
    logs: Object,
    filters: Object,
    distribution: Array
});

const filterLevel = ref(props.filters.level || '');
const activeLog = ref(null);
const detailVisible = ref(false);
const previewMode = ref('render');

const isHtml = (text) => {
    if (!text) return false;
    return /<html|<div|<p|<span|<body|<table|<br|<h[1-6]/i.test(text) || text.toLowerCase().includes('text/html');
};

const decodeQuotedPrintable = (text) => {
    if (!text) return '';
    return text
        .replace(/=\r?\n/g, '')
        .replace(/=([0-9A-F]{2})/gi, (match, hex) => {
            try {
                return String.fromCharCode(parseInt(hex, 16));
            } catch (e) {
                return match;
            }
        });
};

const parseEmailLog = (text) => {
    if (!text) return { headers: {}, body: '', plainText: '' };

    const doubleNewlineIndex = text.search(/\r?\n\r?\n/);
    let headersPart = '';
    let mainBody = text;

    if (doubleNewlineIndex !== -1) {
        headersPart = text.substring(0, doubleNewlineIndex);
        mainBody = text.substring(doubleNewlineIndex).trim();
    } else if (text.startsWith('From:')) {
        const lines = text.split(/\r?\n/);
        const headers = {};
        let bodyLines = [];
        let inBody = false;
        for (let line of lines) {
            if (inBody) {
                bodyLines.push(line);
            } else if (line.startsWith('<!DOCTYPE') || line.startsWith('<html') || line.startsWith('<div') || line.startsWith('--')) {
                inBody = true;
                bodyLines.push(line);
            } else {
                const colonIndex = line.indexOf(':');
                if (colonIndex !== -1) {
                    const key = line.substring(0, colonIndex).trim();
                    const val = line.substring(colonIndex + 1).trim();
                    headers[key] = val;
                }
            }
        }
        mainBody = bodyLines.join('\n');
        return { headers, body: mainBody, plainText: '' };
    }

    const headers = {};
    if (headersPart) {
        const lines = headersPart.split(/\r?\n/);
        for (let line of lines) {
            const colonIndex = line.indexOf(':');
            if (colonIndex !== -1) {
                const key = line.substring(0, colonIndex).trim();
                const val = line.substring(colonIndex + 1).trim();
                headers[key] = val;
            }
        }
    }

    // Check if the body contains a MIME boundary (starts with --)
    const lines = mainBody.split(/\r?\n/);
    let boundary = null;
    for (let line of lines) {
        if (line.startsWith('--') && line.length > 2 && !line.endsWith('--')) {
            boundary = line.trim();
            break;
        }
    }

    if (boundary) {
        const parts = mainBody.split(boundary);
        let htmlBody = '';
        let plainTextBody = '';

        for (let part of parts) {
            const trimmedPart = part.trim();
            if (!trimmedPart || trimmedPart === '--') continue;

            const partDoubleNewline = trimmedPart.search(/\r?\n\r?\n/);
            if (partDoubleNewline !== -1) {
                const partHeaders = trimmedPart.substring(0, partDoubleNewline);
                let partContent = trimmedPart.substring(partDoubleNewline).trim();

                if (partHeaders.toLowerCase().includes('quoted-printable') || mainBody.toLowerCase().includes('quoted-printable')) {
                    partContent = decodeQuotedPrintable(partContent);
                }

                if (partHeaders.toLowerCase().includes('text/html')) {
                    htmlBody = partContent;
                } else if (partHeaders.toLowerCase().includes('text/plain')) {
                    plainTextBody = partContent;
                }
            }
        }

        return {
            headers,
            body: htmlBody || plainTextBody || mainBody,
            plainText: plainTextBody
        };
    }

    let finalBody = mainBody;
    if (text.toLowerCase().includes('quoted-printable')) {
        finalBody = decodeQuotedPrintable(mainBody);
    }

    return { headers, body: finalBody, plainText: '' };
};

const applyFilter = () => {
    router.get(route('system.errors'), { level: filterLevel.value }, { preserveState: true });
};

const viewDetail = (record) => {
    activeLog.value = record;
    detailVisible.value = true;
};

const deleteLog = (record) => {
    router.delete(route('system.errors.delete'), {
        data: {
            date: record.date,
            message: record.message
        },
        onSuccess: () => {
            detailVisible.value = false;
        }
    });
};

// --- Error Chart (Donut) ---
const errorOptions = computed(() => ({
    chart: { type: 'donut' },
    labels: Array.isArray(props.distribution) ? props.distribution.map(i => i.type) : [],
    colors: ['#ff4d4f', '#faad14', '#1890ff', '#8c8c8c'],
    legend: { position: 'right' },
    plotOptions: { 
        pie: { 
            donut: { 
                size: '75%', 
                labels: { 
                    show: true, 
                    total: { 
                        show: true, 
                        label: 'Total Errors',
                        formatter: () => props.logs?.total || 0
                    } 
                } 
            } 
        } 
    }
}));
const errorSeries = computed(() => Array.isArray(props.distribution) ? props.distribution.map(i => i.value) : []);

const getLevelColor = (level) => {
    switch (level) {
        case 'ERROR': return 'error';
        case 'WARNING': return 'warning';
        case 'CRITICAL': return 'magenta';
        default: return 'default';
    }
};

const columns = [
    { title: 'Timestamp', dataIndex: 'date', key: 'date', width: 200 },
    { title: 'Level', dataIndex: 'level', key: 'level', width: 120 },
    { title: 'Message', dataIndex: 'message', key: 'message' },
    { title: 'Actions', key: 'actions', width: 120, align: 'center' }
];
</script>

<template>
    <Head title="Error Intelligence Analysis" />

    
    <a-config-provider>
        <PageHeader
            title="Error Intelligence Analysis"
            sub-title="In-depth diagnostic view of your system's error logs."
        >
            <template #extra>
                <a-space>
                    <Link :href="route('system.control')">
                        <a-button type="default">
                            <template #icon><ArrowLeftOutlined /></template>
                            Back
                        </a-button>
                    </Link>
                    <a-select v-model:value="filterLevel" placeholder="Filter by Level" style="width: 150px" @change="applyFilter" allowClear>
                        <a-select-option value="ERROR">ERROR</a-select-option>
                        <a-select-option value="WARNING">WARNING</a-select-option>
                        <a-select-option value="CRITICAL">CRITICAL</a-select-option>
                        <a-select-option value="INFO">INFO</a-select-option>
                    </a-select>
                    <a-button @click="$inertia.reload()">
                        <template #icon><SyncOutlined /></template>
                        Refresh Analysis
                    </a-button>
                </a-space>
            </template>
        </PageHeader>

        <div style="padding: 24px">
            <a-row :gutter="[24, 24]">
                <!-- Analysis Section -->
                <a-col :xs="24" :lg="8">
                    <a-card title="Error Distribution" :bordered="false" class="premium-card">
                        <template #extra><FilterOutlined /></template>
                        <VueApexCharts height="300" type="donut" :options="errorOptions" :series="errorSeries" />
                    </a-card>
                </a-col>

                <!-- List Section -->
                <a-col :xs="24" :lg="16">
                    <a-card title="Diagnostic Log Stream" :bordered="false" class="premium-card">
                        <template #extra><FileSearchOutlined /></template>
                        <a-table 
                            :columns="columns" 
                            :data-source="logs.data"
                            size="middle"
                            :pagination="{
                                current: logs.current_page,
                                pageSize: logs.per_page,
                                total: logs.total,
                                onChange: (page) => $inertia.visit(route('system.errors', { page, level: filterLevel }))
                            }"
                        >
                            <template #bodyCell="{ column, record }">
                                <template v-if="column.key === 'level'">
                                    <a-tag :color="getLevelColor(record.level)">{{ record.level }}</a-tag>
                                </template>
                                <template v-if="column.key === 'message'">
                                    <div class="responsive-message">
                                        <span class="message-text">
                                            {{ record.message }}
                                        </span>
                                    </div>
                                </template>
                                <template v-if="column.key === 'actions'">
                                    <a-space>
                                        <a-button type="primary" size="small" @click="viewDetail(record)">
                                            <template #icon><EyeOutlined /></template>
                                        </a-button>
                                        <a-popconfirm
                                            title="Delete this log entry?"
                                            ok-text="Yes"
                                            cancel-text="No"
                                            @confirm="deleteLog(record)"
                                        >
                                            <a-button type="primary" danger size="small">
                                                <template #icon><DeleteOutlined /></template>
                                            </a-button>
                                        </a-popconfirm>
                                    </a-space>
                                </template>
                            </template>
                        </a-table>
                    </a-card>
                </a-col>
            </a-row>
        </div>

        <!-- Detail Drawer -->
        <a-drawer
            v-model:visible="detailVisible"
            title="🔍 Error Diagnostic Details"
            width="800"
            placement="right"
            :closable="true"
        >
            <div v-if="activeLog" class="drawer-content">
                <div class="meta-section">
                    <a-descriptions title="Log Entry Metadata" bordered :column="2">
                        <a-descriptions-item label="Timestamp">{{ activeLog.date }}</a-descriptions-item>
                        <a-descriptions-item label="Severity Level">
                            <a-tag :color="getLevelColor(activeLog.level)">{{ activeLog.level }}</a-tag>
                        </a-descriptions-item>
                    </a-descriptions>
                </div>

                <div class="message-section" style="margin-top: 24px">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                        <h3 style="margin: 0;">Detailed Message / Stack Trace</h3>
                        <div v-if="isHtml(activeLog.message)">
                            <a-radio-group v-model:value="previewMode" size="small">
                                <a-radio-button value="render">📺 HTML Render</a-radio-button>
                                <a-radio-button value="raw">📝 Raw Source</a-radio-button>
                            </a-radio-group>
                        </div>
                    </div>

                    <!-- Beautiful Email Header block -->
                    <div v-if="isHtml(activeLog.message) && previewMode === 'render' && Object.keys(parseEmailLog(activeLog.message).headers).length > 0" class="email-envelope" style="border: 1px solid #d9d9d9; border-bottom: none; border-top-left-radius: 8px; border-top-right-radius: 8px; padding: 16px; background-color: #fafafa; font-size: 13px;">
                        <div v-if="parseEmailLog(activeLog.message).headers.Subject" style="font-size: 16px; font-weight: bold; margin-bottom: 8px; color: #1e1e1e;">
                            {{ parseEmailLog(activeLog.message).headers.Subject }}
                        </div>
                        <div style="color: #555555; display: flex; flex-direction: column; gap: 4px;">
                            <div v-if="parseEmailLog(activeLog.message).headers.From">
                                <strong>From:</strong> <span style="font-family: monospace; color: #222222;">{{ parseEmailLog(activeLog.message).headers.From }}</span>
                            </div>
                            <div v-if="parseEmailLog(activeLog.message).headers.To">
                                <strong>To:</strong> <span style="font-family: monospace; color: #222222;">{{ parseEmailLog(activeLog.message).headers.To }}</span>
                            </div>
                            <div v-if="parseEmailLog(activeLog.message).headers.Date">
                                <strong>Date:</strong> <span style="color: #222222;">{{ parseEmailLog(activeLog.message).headers.Date }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="message-box" :style="previewMode === 'render' && isHtml(activeLog.message) ? 'background-color: #ffffff; padding: 0; border: 1px solid #d9d9d9; border-radius: ' + (Object.keys(parseEmailLog(activeLog.message).headers).length > 0 ? '0 0 8px 8px' : '8px') + '; overflow: hidden;' : ''">
                        <iframe 
                            v-if="isHtml(activeLog.message) && previewMode === 'render'" 
                            :srcdoc="parseEmailLog(activeLog.message).body" 
                            style="width: 100%; min-height: 550px; border: none; display: block; background: #ffffff;"
                            sandbox="allow-same-origin"
                        ></iframe>
                        <pre v-else style="margin: 0; white-space: pre-wrap; word-break: break-all; font-family: monospace; color: inherit; padding: 16px;">{{ activeLog.message }}</pre>
                    </div>
                </div>

                <div class="drawer-actions" style="margin-top: 32px; text-align: right">
                    <a-space>
                        <a-popconfirm
                            title="Delete this log entry?"
                            ok-text="Yes"
                            cancel-text="No"
                            @confirm="deleteLog(activeLog)"
                        >
                            <a-button type="primary" danger>
                                <template #icon><DeleteOutlined /></template>
                                Delete Log Entry
                            </a-button>
                        </a-popconfirm>
                    </a-space>
                </div>
            </div>
        </a-drawer>
    </a-config-provider>
</template>

<style scoped>
.premium-card {
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
}

.message-box {
    background-color: #1e1e1e;
    color: #f8f8f2;
    padding: 16px;
    border-radius: 8px;
    max-height: 400px;
    overflow-y: auto;
    font-family: monospace;
    font-size: 13px;
    white-space: pre-wrap;
    word-break: break-all;
}

.responsive-message {
    max-width: 100%;
    word-wrap: break-word;
    word-break: break-all;
    white-space: normal;
}

.message-text {
    display: block;
    max-height: 80px;
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    word-break: break-all;
    white-space: pre-wrap;
}
</style>
