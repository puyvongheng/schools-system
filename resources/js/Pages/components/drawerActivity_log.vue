<template>
   <BtnActivity v-if="hasPermission('system.activitylogs.view')" @click="activityDrawer = true" />
     <a-drawer
            :title="t('ay_activity_log_title')"
            placement="right"
 width="min(100vw, 900px)"           
  v-model:open="activityDrawer"
        >
            <ActivityTimeline :activities="activities" :empty-text="t('no_activity')" />
        </a-drawer>
</template>
<script setup>
    import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue'
    import { usePermission } from '@/Pages/Permissions/usePermission';    
    import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue'
    import { useI18n } from 'vue-i18n'
    const { t } = useI18n()
    const { hasPermission } = usePermission();
        import { ref } from 'vue'


    const props = defineProps({
        activities: { type: Object }, // Logic: If true -> PDF Mode. If false -> Excel Mode (Direct Download).

    })
     const activityDrawer  = ref(false)

 
</script>





