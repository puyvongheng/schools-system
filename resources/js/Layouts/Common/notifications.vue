<template>
    <a-dropdown>
        <template #overlay>
            <a-card 
                :title="t('notifications')"
                class="w-80 rounded-xl shadow-xl overflow-hidden border-none"
                :body-style="{ padding: 0 }"
            >
                <ul class="list-none m-0 p-0">
                    <li class="p-3 border-b border-gray-100 dark:border-gray-800 cursor-pointer hover:bg-gray-50 dark:hover:bg-antdark/50 transition-colors">
                        <strong class="block text-sm font-semibold text-gray-800 dark:text-gray-200">{{ t('new_message_notif') }}</strong>
                        <div class="text-[0.85em] text-gray-600 dark:text-gray-400 mt-0.5">{{ t('msg_received_notif') }}</div>
                        <small class="text-[0.75em] text-gray-400 mt-1 block">5 min ago</small>
                    </li>
                    <li class="p-3 border-b border-gray-100 dark:border-gray-800 cursor-pointer hover:bg-gray-50 dark:hover:bg-antdark/50 transition-colors">
                        <strong class="block text-sm font-semibold text-gray-800 dark:text-gray-200">{{ t('order_shipped_notif') }}</strong>
                        <div class="text-[0.85em] text-gray-600 dark:text-gray-400 mt-0.5">{{ t('order_shipped_desc') }}</div>
                        <small class="text-[0.75em] text-gray-400 mt-1 block">1 hr ago</small>
                    </li>
                    <li class="p-3 cursor-pointer hover:bg-gray-50 dark:hover:bg-antdark/50 transition-colors">
                        <strong class="block text-sm font-semibold text-gray-800 dark:text-gray-200">{{ t('server_alert_notif') }}</strong>
                        <div class="text-[0.85em] text-gray-600 dark:text-gray-400 mt-0.5">{{ t('server_usage_high') }}</div>
                        <small class="text-[0.75em] text-gray-400 mt-1 block">2 hrs ago</small>
                    </li>
                </ul>

                <a-skeleton active v-if="loading" class="p-4" />
            </a-card>
        </template>
        <!-- Clickable Avatar -->
        <a-badge :count="99">
            <a-avatar
                src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADIAAAAyCAYAAAAeP4ixAAAACXBIWXMAAAsTAAALEwEAmpwYAAABoElEQVR4nO2ZQStEURhAjzBplMEfsJUUe+xsJf4ACykLpUlkp5mNEAtSErOakpKUslFIdmo29ixki5UszKdXV2maxnsz9757p7mnTk29zXfmezPT3AcejydueoB54Ai4AR6UweucutaHozQD08AtUAQkhI/AHNCGIwwBhZDDl/MJGLcZ0ARkI2zgP/eBRNwRLeozIJq9ApJxhhwaiPj1Ur1RxpkxGCHKTdMRvcBnDCFFYNhkyHEMEaIsqC8U7fQD3zGGCDBmImQv5ggBzk2EPFsI+QLadd9WYslRnSFTFkMWdIYsWwzZ0hmybTHkQGdIzmJIzoeUwYfgQ/AhlchbDMmjiU7gzWLIB9CtIyRrMUKUmXrfhvzZSlctIRkHIkS5Wm1EypFtiPK92q0sOTC8lLhYTciFA4OLjr++Jw4MLiUGpziRmXRgcClxgirZcGB4UQd269TIIJAG1iyZBgZqjWhIksBsRGN9hBCW4Jz2NcJ9/2LqbFcHKxFCgh9cZ0kA9yEi7oBWHCcFnFWIOAU6qCNGgF3gWrlj+uGNx+NpAH4Ati/9WuCA1FQAAAAASUVORK5CYII="
                shape="cyle" size="small" class="cursor-pointer" alt="User Avatar" />
        </a-badge>
    </a-dropdown>
</template>

<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const loading = ref(false)
</script>





