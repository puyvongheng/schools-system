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

        <a-timeline v-else mode="left" class="[&_.ant-timeline-item-content]:w-[calc(100%-24px)]">

            <a-timeline-item v-for="act in activities" :key="act.id" :color="timelineColor(act.event)">
              
                <template #dot>
                    <a-avatar :size="20">
                        <component :is="eventIcon(act.event)" />
                    </a-avatar>

                </template>

<a-card size="small" :style="{ borderRadius: '0px' }">
                    <!-- Header -->
                    <div class="flex flex-col md:flex-row justify-between items-start gap-3 flex-wrap">
                        <a-space wrap>
                            <!-- User -->
                            <a-space>

                                <AvatarTable v-if="act.causer_id" :avatar="act.causer_avatar" :name="act.causer_name"
                                    :size="30" />

                                <Link v-if="act.causer_id" :href="`/users/${act.causer_id}`">
                                        {{ act.causer_name }}
                                </Link>

                                <span v-else>
                                    {{ t('system') }}
                                </span>

                            </a-space>

                            <!-- Event -->
                                {{ t(act.event || 'action') }}

                            <!-- Subject -->
                            <template v-if="act.subject_id">

                                <ArrowRightOutlined />

                                <a-space>

                                    <!-- <AvatarTable :avatar="act.subject_avatar" :name="String(act.subject_id)"
                                        :size="30" /> -->
                                    <!-- <Link :href="`/users/${act.subject_id}`"> -->
                                        ID: {{ act.subject_id }}
                                    <!-- </Link> -->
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
                    <a-card :bordered="false" v-if="act.properties?.attributes" size="small" class="mt-3" :title="te('change_details') ? t('change_details') : 'Change Details'">
                        <div class="space-y-4">
                            <div v-for="(val, key) in act.properties.attributes" :key="key" 
                                class="flex flex-col gap-1.5 pb-3 border-b border-slate-100 last:border-0 last:pb-0 dark:border-neutral-800/50">
                                
                                <!-- Label/Key -->
                                <div class="flex items-center">
                                        {{ (te(getLabelKey(key)) ? t(getLabelKey(key)) : key).trim() }}
                                </div>
                                
                                <!-- Values (Old vs New) -->
                                <div>
                                    <div v-if="act.properties?.old?.[key] !== undefined" class="space-y-1.5">
                                        <!-- Old Value -->
                                        <a-tag color="error" class="!whitespace-normal !h-auto !py-1.5 !px-3 !leading-relaxed block  ">
                                            <span class="font-mono font-bold mr-1.5">-</span>
                                            {{ act.properties.old[key] || '—' }}
                                        </a-tag>

                                        
                                        <!-- New Value -->
                                        <a-tag color="success" class="!whitespace-normal !h-auto !py-1.5 !px-3 !leading-relaxed block ">
                                            <span class="font-mono font-bold mr-1.5">+</span>
                                            {{ val }}
                                        </a-tag>
                                    </div>
                                    
                                    <div v-else>
                                        <!-- New Value Only -->
                                        <a-tag color="success" class="!whitespace-normal !h-auto !py-1.5 !px-3 !leading-relaxed block ">
                                            <span class="font-mono font-bold mr-1.5">+</span>
                                            {{ val }}
                                        </a-tag>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </a-card>

                </a-card>
            </a-timeline-item>

        </a-timeline>
    </Deferred>
</template>

