<template>
    <a-dropdown>
        <template #overlay>
            <a-card :title="t('notifications')"
                style="width: 320px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.2);"
                body-style="padding: 0">
                <ul style="list-style: none; margin: 0; padding: 0;">
                    <li style="padding: 10px; border-bottom: 1px solid #eee; cursor: pointer;">
                        <strong>{{ t('new_message_notif') }}</strong>
                        <div style="font-size: 0.85em; color: #555;">{{ t('msg_received_notif') }}</div>
                        <small style="color: #999;">5 min ago</small>
                    </li>
                    <li style="padding: 10px; border-bottom: 1px solid #eee; cursor: pointer;">
                        <strong>{{ t('order_shipped_notif') }}</strong>
                        <div style="font-size: 0.85em; color: #555;">{{ t('order_shipped_desc') }}</div>
                        <small style="color: #999;">1 hr ago</small>
                    </li>
                    <li style="padding: 10px; cursor: pointer;">
                        <strong>{{ t('server_alert_notif') }}</strong>
                        <div style="font-size: 0.85em; color: #555;">{{ t('server_usage_high') }}</div>
                        <small style="color: #999;">2 hrs ago</small>
                    </li>
                </ul>

                <a-skeleton active v-if="loading" />

            </a-card>
        </template>
        <!-- Clickable Avatar -->
        <a-badge :count="99">
            <a-avatar
                src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADIAAAAyCAYAAAAeP4ixAAAACXBIWXMAAAsTAAALEwEAmpwYAAABoElEQVR4nO2ZQStEURhAjzBplMEfsJUUe+xsJf4ACykLpUlkp5mNEAtSErOakpKUslFIdmo29ixki5UszKdXV2maxnsz9757p7mnTk29zXfmezPT3AcejydueoB54Ai4AR6UweucutaHozQD08AtUAQkhI/AHNCGIwwBhZDDl/MJGLcZ0ARkI2zgP/eBRNwRLeozIJq9ApJxhhwaiPj1Ur1RxpkxGCHKTdMRvcBnDCFFYNhkyHEMEaIsqC8U7fQD3zGGCDBmImQv5ggBzk2EPFsI+QLadd9WYslRnSFTFkMWdIYsWwzZ0hmybTHkQGdIzmJIzoeUwYfgQ/AhlchbDMmjiU7gzWLIB9CtIyRrMUKUmXrfhvzZSlctIRkHIkS5Wm1EypFtiPK92q0sOTC8lLhYTciFA4OLjr++Jw4MLiUGpziRmXRgcClxgirZcGB4UQd269TIIJAG1iyZBgZqjWhIksBsRGN9hBCW4Jz2NcJ9/2LqbFcHKxFCgh9cZ0kA9yEi7oBWHCcFnFWIOAU6qCNGgF3gWrlj+uGNx+NpAH4Ati/9WuCA1FQAAAAASUVORK5CYII="
                shape="cyle" size="small" style="cursor: pointer;" alt="User Avatar" />
        </a-badge>
    </a-dropdown>
</template>

<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const loading = ref(false)
</script>