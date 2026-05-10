<script setup>
import { Head } from '@inertiajs/vue3';
import { 
    FileMarkdownOutlined,
    ReadOutlined,
    ArrowLeftOutlined
} from '@ant-design/icons-vue';
import { Link } from '@inertiajs/vue3';
import PageHeader from '@/Pages/components/PageHeader.vue';

const props = defineProps({
    content: String
});
</script>

<template>
    <a-config-provider>
        <PageHeader
            title="README.md"
            sub-title="Project initialization as defined in the source root."
        >
            <template #extra>
                <Link :href="route('system.control')">
                    <a-button type="default">
                        <template #icon><ArrowLeftOutlined /></template>
                        Back
                    </a-button>
                </Link>
            </template>
        </PageHeader>

        <div style="padding: 24px">
            <a-card :bordered="false">
                <div class="markdown-body">
                    <pre style="white-space: pre-wrap; word-wrap: break-word; font-family: inherit; background: #fafafa; padding: 24px; border-radius: 8px">
                        {{ content }}
                    </pre>
                </div>
            </a-card>
        </div>
    </a-config-provider>
</template>






