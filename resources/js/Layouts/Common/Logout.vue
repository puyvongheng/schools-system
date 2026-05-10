<template>
  <Btn 
    size="large" 
    block 
    @click="logout" 
    :loading="isLoggingOut"
    gradient="danger"
    :icon-name="LogoutOutlined"
    :text="isLoggingOut ? t('signing_out') : t('logout')"
    class="!rounded-xl !font-bold"
  />
</template>

<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { message } from 'ant-design-vue'
import axios from 'axios'
import Btn from '../../Pages/components/buttons/Btn.vue'
import { LogoutOutlined } from "@ant-design/icons-vue"

const { t } = useI18n()
const isLoggingOut = ref(false)
const syncChannel = new BroadcastChannel('app_state_sync');

const logout = async () => {
  isLoggingOut.value = true
  try {
    await axios.post(route('logout'))
    message.success(t('msg_logout_success'))
    syncChannel.postMessage({ type: 'LOGOUT' });
    window.location.href = '/'
  } catch (error) {
    message.error(t('msg_logout_failed'))
    isLoggingOut.value = false
  }
}
</script>






