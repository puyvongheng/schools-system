<template>

    <a-row :gutter="[40, 24]" type="flex" align="bottom">
      
      <!-- Avatar Column -->
      <a-col :xs="24" :md="6" style="display: flex; justify-content: center;">
        <div style="position: relative;">
          <AvatarTable
            :avatar="userInfo?.avatar"
            :name="record.name"
            :size="192"
          />
        </div>
      </a-col>

      <!-- User Info & Actions Column -->
      <a-col :xs="24" :md="18" style="width: 100%;">
        <a-row type="flex" justify="space-between" align="bottom" :gutter="[24, 24]">
          
          <!-- User Details -->
          <a-col :xs="24" :xl="14" class="info-text-align">
            <a-space direction="vertical" size="middle" style="width: 100%;">
              <!-- Role Badges -->
              <a-space size="small" wrap class="badge-justify">

                     <Level
                    :level="$page.props.auth.max_role_level "
                    :color="record.roles[0].color" 
                    class="inline-block"/>
                    <div
                  v-for="role in record.roles" 
                  :key="role.id" 
                 
                >

                    <span class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full shadow-md shadow-black/30 p-2" :style="`background-color: ${role.color};`"></span>
                  {{ role.display_name || role.name }}
                  </span>


                </div>
           

            
              </a-space>




              <!-- Email & Verification Status -->
              <a-space size="middle" align="center" class="badge-justify">
                <a-space size="small" :style="emailBoxStyle">
                  <MailOutlined style="font-size: 12px;" />
                  <a-typography-text strong style="font-size: 12px;">
                    {{ record.email }}
                  </a-typography-text>
                </a-space>

                <a-tooltip :title="record.email_verified_at ? 'ផ្ទៀងផ្ទាត់រួច' : 'មិនទាន់ផ្ទៀងផ្ទាត់'">
                  <CheckCircleOutlined v-if="record.email_verified_at" style="color: #10b981; font-size: 18px;" />
                  <Link v-else :href="route('verification.notice')">
                    <a-tag color="warning" style="margin: 0; border-radius: 9999px; border: none; font-size: 10px; font-weight: bold;">
                      VERIFY NOW
                    </a-tag>
                  </Link>
                </a-tooltip>
              </a-space>

              <!-- Names -->
              <a-space direction="vertical" :size="0">
                <a-typography-title :level="1" style="margin: 0; font-weight: 900; letter-spacing: -0.03em; line-height: 1.2;">
                  {{ userInfo?.full_name_kh || record.name }}
                </a-typography-title>
                <a-typography-text v-if="userInfo?.full_name_en" type="secondary" style="font-size: 18px; font-weight: 500;">
                  {{ userInfo.full_name_en }}
                </a-typography-text>
              </a-space>

            </a-space>
          </a-col>

          <!-- Action Buttons -->
          <a-col :xs="24" :xl="10" class="actions-justify">
            <a-space size="small" wrap class="badge-justify">
              <Btn routeName="profile.security" :iconName="LockOutlined" :text="t('security')"  />
              <Btn routeName="profile.sessions" :iconName="HistoryOutlined" :text="t('active_sessions')"  />
              <!-- <Btn routeName="profile.notifications" :iconName="BellOutlined" :text="t('notification_settings')"  /> -->
              <Btn routeName="profile.telegram" :iconName="SendOutlined" :text="t('telegram')"  />
            </a-space>
          </a-col>

        </a-row>
      </a-col>
    </a-row>

    

</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { theme } from 'ant-design-vue';
import Btn from '@/Pages/components/buttons/Btn.vue';
import AvatarTable from '@/Pages/components/AvatarTable.vue';
                    import Level from '@/Pages/Permissions/level.vue'

import {
    MailOutlined,
    CheckCircleOutlined,
    LockOutlined,
    SendOutlined,
    BellOutlined,
    HistoryOutlined
} from '@ant-design/icons-vue';
import { computed } from 'vue';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
    record: {
        type: Object,
        required: true
    }
});

const userInfo = computed(() => props.record?.user_information);


</script>

