<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { Link } from '@inertiajs/vue3'
import {
    PlusCircleOutlined,
    EditOutlined,
    DeleteOutlined,
    RollbackOutlined,
    SwapOutlined,
} from '@ant-design/icons-vue'
    import AvatarTable from '@/Pages/components/AvatarTable.vue';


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

const { t } = useI18n()

// ── Activity Log helpers ───────────────────────────────────
const timelineColor = (event) => {
    const map = { created: 'green', updated: 'blue', deleted: 'red', restored: 'orange' }
    return map[event] ?? 'gray'
}

const eventIcon = (event) => {
    const map = {
        created:  PlusCircleOutlined,
        updated:  EditOutlined,
        deleted:  DeleteOutlined,
        restored: RollbackOutlined,
    }
    return map[event] ?? SwapOutlined
}

const eventTagClass = (event) => {
    const map = {
        created:  'activity-tag-created',
        updated:  'activity-tag-updated',
        deleted:  'activity-tag-deleted',
        restored: 'activity-tag-restored',
    }
    return map[event] ?? 'activity-tag-default'
}

const formattedDescription = (description) => {
    if (!description) return '';
    if (description.includes('|')) {
        const [key, paramsStr] = description.split('|');
        try {
            const params = JSON.parse(paramsStr);
            return t(key, params);
        } catch (e) {
            return t(key);
        }
    }
    return description;
}
</script>

<template>

      <Deferred data="activities">
        <template #fallback>
          <div class="p-8 space-y-4">
            <a-skeleton active :paragraph="{ rows: 8 }" />
          </div>
        </template>
      


    <div class="activity-timeline-container">
        <a-empty v-if="!activities || activities.length === 0" :description="emptyText || t('no_activity')" />



        <a-timeline v-else>
            <a-timeline-item
                v-for="act in activities"
                :key="act.id"
                :color="timelineColor(act.event)"
            >
                <template #dot>
                    <component :is="eventIcon(act.event)" style="font-size: 14px;" />
                </template>

                <div class="activity-item-content">
                    <div class="activity-main-info">
                        <div>
                            <!-- Event badge -->
                            <a-tag :class="eventTagClass(act.event)" class="event-tag">
                                {{ t(act.event || 'action') }}
                            </a-tag>
                            
                            <div class="activity-causer flex items-center gap-2 mt-1 mb-2">
                           

                            <AvatarTable  v-if="act.causer_id"
                                :avatar="act.causer_avatar" 
                                :name="text" 
                                :size="30"
                                :subtitle="act.causer_email" 
                                class="cursor-pointer hover:bg-gray-50 rounded p-1 transition-colors"
                            />

                        <!-- <AvatarTable 
                            v-else
                            :avatar="act.causer_avatar" 
                            :name="text" 
                                :size="30"

                            :subtitle="act.causer_email" 
                        /> -->


                              <Link v-if="act.causer_id" :href="`/users/${act.causer_id}`" class="text-inherit text-decoration-none hover:text-blue-600">

                                                            <strong class="text-sm">{{ act.causer_name }}</strong>

                                        </Link>




                            </div>
                        
                                                        <p class="activity-description">{{ formattedDescription(act.description) }}</p>

                          
                            <!-- Changed properties -->
                            <div v-if="act.properties?.attributes || act.properties?.old" class="activity-properties">

                                <a-descriptions size="small" bordered :column="1" class="properties-descriptions">
                                    <a-descriptions-item
                                        v-for="(val, key) in act.properties?.attributes"
                                        :key="key"
                                        :label="key"
                                    >

                                        <span class="old-value">

                                            {{ act.properties?.old?.[key] ?? '—' }}
                                        </span>
                                        <span class="new-value">{{ val }}</span>
                                    </a-descriptions-item>
                                </a-descriptions>

                            </div>
                        </div>
                        <span class="activity-time">{{ act.created_at }}</span>
                    </div>
                </div>
            </a-timeline-item>
        </a-timeline>
    </div>
    </Deferred>

</template>

<style scoped>




.activity-tag-created  { background: #f6ffed; color: #52c41a; border-color: #b7eb8f; }
.activity-tag-updated  { background: #e6f4ff; color: #1677ff; border-color: #91caff; }
.activity-tag-deleted  { background: #fff2f0; color: #ff4d4f; border-color: #ffccc7; }
.activity-tag-restored { background: #fff7e6; color: #fa8c16; border-color: #ffd591; }
.activity-tag-default  { background: #f5f5f5; color: #595959; border-color: #d9d9d9; }

.activity-item-content {
    display: block;
}

.activity-main-info {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
}

.activity-description {
    margin: 0;
    font-size: 13px;
    line-height: 1.5;
}

.activity-causer {
    margin: 2px 0 0;
    font-size: 11px;
    color: #8c8c8c;
}

.activity-properties {
    margin-top: 8px;
}

.properties-descriptions {
    font-size: 11px;
}

.old-value {
    color: #ff4d4f;
    text-decoration: line-through;
    margin-right: 8px;
}

.new-value {
    color: #52c41a;
    font-weight: 500;
}

.activity-time {
    font-size: 11px;
    color: #8c8c8c;
    white-space: nowrap;
    margin-left: 12px;
}

:deep(.ant-timeline-item-content) {
    margin-inline-start: 12px !important;
}
</style>






