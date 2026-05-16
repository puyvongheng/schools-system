<script setup>
import { computed } from 'vue'
import {
  UserOutlined,
  BookOutlined,
  CheckCircleOutlined
} from '@ant-design/icons-vue'

const props = defineProps({
  teacher: Object
})

const avatarSrc = computed(() => {
  const avatar = props.teacher?.user_information?.avatar
  const name =
    props.teacher?.user_information?.full_name || 'Teacher'

  if (!avatar) {
    return `https://ui-avatars.com/api/?name=${name}&background=random`
  }

  return `/storage/${avatar}`
})
</script>

<template>
  <a-card
    :bordered="false"
    class="teacher-card"
  >
    <a-row
      align="middle"
      :gutter="[32, 32]"
    >
      
      <!-- Avatar -->
      <a-col flex="180px">
        <div class="relative inline-block">
          
          <a-avatar
            :size="160"
            shape="square"
            :src="avatarSrc"
          />

          <!-- Status -->
          <a-badge
            status="success"
            class="teacher-status"
          />
        </div>
      </a-col>

      <!-- Content -->
      <a-col flex="auto">

        <!-- Heading -->
        <a-space
          direction="vertical"
          :size="6"
          class="mb-6 w-full"
        >
          <a-typography-title
            :level="1"
            class="m-0 text-white"
          >
            {{ $t('hello') }},
            {{ teacher?.user_information?.full_name }}
          </a-typography-title>

          <a-typography-text class="text-slate-300">
            {{
              $t('welcome_to_nmu_lms') ||
              'Welcome to your academic teaching portal'
            }}
          </a-typography-text>
        </a-space>

        <!-- Metrics -->
        <a-space
          wrap
          size="middle"
        >

          <!-- Position -->
          <a-card size="small">
            <a-space>
              <BookOutlined />
              <span>
                {{
                  teacher?.position ||
                  $t('teacher')
                }}
              </span>
            </a-space>
          </a-card>

          <!-- Teacher ID -->
          <a-card size="small">
            <a-space>
              <UserOutlined />
              <span>
                {{ teacher?.code || 'NO-ID' }}
              </span>
            </a-space>
          </a-card>

          <!-- Status -->
          <a-card size="small">
            <a-space>
              <CheckCircleOutlined class="text-emerald-500" />

              <a-tag
                color="success"
                class="m-0"
              >
                ACTIVE SESSION
              </a-tag>
            </a-space>
          </a-card>

        </a-space>
      </a-col>
    </a-row>
  </a-card>
</template>

