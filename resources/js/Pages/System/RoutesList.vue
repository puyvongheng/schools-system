<script setup>
import { Head } from '@inertiajs/vue3';
import { 
    SearchOutlined,
    GlobalOutlined,
    TagOutlined,
    ApiOutlined
} from '@ant-design/icons-vue';
import { ArrowLeftOutlined } from '@ant-design/icons-vue';
import { Link } from '@inertiajs/vue3'
import { ref, computed } from 'vue';
import PageHeader from '@/Pages/components/PageHeader.vue';

const props = defineProps({
    routes: Array
});

const searchText = ref('');
const columns = [
    { title: 'Method', dataIndex: 'method', key: 'method', width: 100 },
    { title: 'URI', dataIndex: 'uri', key: 'uri' },
    { title: 'Name', dataIndex: 'name', key: 'name' },
];

const filteredRoutes = computed(() => {
    return props.routes.filter(r => 
        r.uri.toLowerCase().includes(searchText.value.toLowerCase()) ||
        (r.name && r.name.toLowerCase().includes(searchText.value.toLowerCase()))
    );
});

const getMethodColor = (method) => {
    switch(method) {
        case 'GET': return 'blue';
        case 'POST': return 'green';
        case 'PUT': return 'orange';
        case 'DELETE': return 'red';
        default: return 'default';
    }
}
</script>

<template>
    <a-config-provider>
        <PageHeader
            title="Routes Explorer"
            sub-title="Overview of all registered application endpoints."
        >
            <template #extra>
                <a-space>
                    <Link :href="route('system.control')">
                        <a-button type="default">
                            <template #icon><ArrowLeftOutlined /></template>
                            Back
                        </a-button>
                    </Link>
                    <a-input-search
                        v-model:value="searchText"
                        placeholder="Search URI or Name..."
                        style="width: 300px"
                    />
                </a-space>
            </template>
        </PageHeader>

        <div style="padding: 24px">
            <a-card :bordered="false">
                <a-table 
                    :columns="columns" 
                    :data-source="filteredRoutes" 
                    size="middle"
                    :pagination="{ pageSize: 20 }"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'method'">
                            <a-tag :color="getMethodColor(record.method)">{{ record.method }}</a-tag>
                        </template>
                        <template v-if="column.key === 'uri'">
                            <a-typography-text code>{{ record.uri }}</a-typography-text>
                        </template>
                        <template v-if="column.key === 'name'">
                            <a-typography-text strong v-if="record.name">{{ record.name }}</a-typography-text>
                            <a-typography-text type="secondary" v-else>None</a-typography-text>
                        </template>
                    </template>
                </a-table>
            </a-card>
        </div>
    </a-config-provider>
</template>






