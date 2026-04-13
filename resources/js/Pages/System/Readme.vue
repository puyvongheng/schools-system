<script setup>
import { Head } from '@inertiajs/vue3';
import { 
    FileMarkdownOutlined,
    ReadOutlined
} from '@ant-design/icons-vue';

const props = defineProps({
    content: String
});
</script>

<template>
    <a-config-provider>
        <Head title="Project README" />

        <a-page-header
            title="README.md"
            sub-title="Project initialization as defined in the source root."
            :ghost="false"
            @back="() => $inertia.visit(route('system.control'))"
        />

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
