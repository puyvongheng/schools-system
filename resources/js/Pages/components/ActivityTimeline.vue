<script setup>
    import { useI18n } from 'vue-i18n'
    import { Link } from '@inertiajs/vue3'
    import AvatarTable from '@/Pages/components/AvatarTable.vue'

    import {
        PlusCircleOutlined,
        EditOutlined,
        DeleteOutlined,
        RollbackOutlined,
        SwapOutlined,
        ArrowRightOutlined
    } from '@ant-design/icons-vue'

    const props = defineProps({
        activities: {
            type: Array,
            default: () => []
        },
        emptyText: {
            type: String,
            default: ''
        }
    })

    const { t, te } = useI18n()

    const timelineColor = (event) => {
        const map = {
            created: 'green',
            updated: 'blue',
            deleted: 'red',
            restored: 'orange'
        }

        return map[event] || 'gray'
    }

    const tagColor = (event) => {
        const map = {
            created: 'success',
            updated: 'processing',
            deleted: 'error',
            restored: 'warning'
        }

        return map[event] || 'default'
    }

    const eventIcon = (event) => {
        const map = {
            created: PlusCircleOutlined,
            updated: EditOutlined,
            deleted: DeleteOutlined,
            restored: RollbackOutlined,
        }

        return map[event] || SwapOutlined
    }

    const formattedDescription = (description) => {
        if (!description) return ''

        if (description.includes('|')) {
            const [key, paramsStr] = description.split('|')

            try {
                const params = JSON.parse(paramsStr)
                return t(key, params)
            } catch {
                return t(key)
            }
        }

        return description
    }

    const getLabelKey = (key) => {
        const mapping = {
            departments_id: 'department',
            academic_year_id: 'academic_year',
            generation_id: 'generation',
            birth_address_id: 'birth_address',
            current_address_id: 'current_address',
        }
        return mapping[key] || key
    }
</script>

<template>
    <Deferred data="activities">
        <template #fallback>
            <a-card>
                <a-skeleton active :paragraph="{ rows: 6 }" />
            </a-card>
        </template>

        <a-empty v-if="!activities?.length" :description="emptyText || t('no_activity')" />

        <a-timeline v-else mode="left">

            <a-timeline-item v-for="act in activities" :key="act.id" :color="timelineColor(act.event)">
                <template #dot>
                    <component :is="eventIcon(act.event)" />
                </template>

                <a-card hoverable size="small" class="activity-card">

                    <!-- Header -->
                    <div class="header-row">
                        <a-space wrap>
                            <!-- User -->
                            <a-space>

                                <AvatarTable v-if="act.causer_id" :avatar="act.causer_avatar" :name="act.causer_name"
                                    :size="30" />

                                <Link v-if="act.causer_id" :href="`/users/${act.causer_id}`">
                                    <strong>
                                        {{ act.causer_name }}
                                    </strong>
                                </Link>

                                <span v-else>
                                    {{ t('system') }}
                                </span>

                            </a-space>

                            <!-- Event -->
                            <a-tag :color="tagColor(act.event)">
                                {{ t(act.event || 'action') }}
                            </a-tag>

                            <!-- Subject -->
                            <template v-if="act.subject_id">

                                <ArrowRightOutlined />

                                <a-space>

                                    <AvatarTable :avatar="act.subject_avatar" :name="String(act.subject_id)"
                                        :size="30" />

                                    <Link :href="`/users/${act.subject_id}`">
                                        ID: {{ act.subject_id }}
                                    </Link>

                                </a-space>

                            </template>

                        </a-space>

                        <a-typography-text type="secondary">
                            {{ act.created_at }}
                        </a-typography-text>

                    </div>

                    <!-- Description -->
                    <a-typography-paragraph class="mt-3">
                        {{ formattedDescription(act.description) }}
                    </a-typography-paragraph>

                    <!-- Properties -->
                    <a-card v-if="act.properties?.attributes" size="small" class="mt-3">
                        <a-descriptions bordered :column="1" size="small">
                            <a-descriptions-item v-for="(val, key) in act.properties.attributes" :key="key"
                                :label="(te(getLabelKey(key)) ? t(getLabelKey(key)) : key).trim()">
                                <a-space wrap>

                                    <template v-if="act.properties?.old?.[key] !== undefined">
                                        <a-tag color="error">
                                            {{ act.properties.old[key] || '—' }}
                                        </a-tag>

                                        <ArrowRightOutlined />
                                    </template>

                                    <a-tag color="success">
                                        {{ val }}
                                    </a-tag>

                                </a-space>
                            </a-descriptions-item>
                        </a-descriptions>
                    </a-card>

                </a-card>
            </a-timeline-item>

        </a-timeline>
    </Deferred>
</template>

<style scoped>
    .activity-card {
        width: 100%;
    }

    .header-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        flex-wrap: wrap;
    }

    .mt-3 {
        margin-top: 12px;
    }

    :deep(.ant-timeline-item-content) {
        width: calc(100% - 24px);
    }

    :deep(.ant-descriptions-item-label) {
        font-weight: 600;
    }

    @media (max-width: 768px) {
        .header-row {
            flex-direction: column;
        }
    }
</style>