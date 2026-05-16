<script setup>
import { computed } from 'vue'
import {
  SolutionOutlined,
  BankOutlined,
  TrophyOutlined
} from '@ant-design/icons-vue'

const props = defineProps({
  student: Object,
  latestEnrollment: Object,
  ranking: Object
})

const avatarSrc = computed(() => {
  const avatar = props.student?.user_information?.avatar
  const name =
    props.student?.user_information?.full_name || 'User'

  if (!avatar) {
    return `https://ui-avatars.com/api/?name=${name}&background=random`
  }

  return avatar.includes('storage')
    ? `/${avatar.replace(/^\//, '')}`
    : `/storage/${avatar}`
})
</script>

<template>
  <a-card
    :bordered="false"
    class="welcome-card"
  >
    <a-row
      :gutter="[32, 32]"
      align="middle"
    >
      <!-- Avatar -->
      <a-col flex="180px">
        <a-avatar
          :size="160"
          shape="square"
          :src="avatarSrc"
        />
      </a-col>

      <!-- Content -->
      <a-col flex="auto">

        <!-- Heading -->
        <a-space
          direction="vertical"
          :size="4"
          class="w-full mb-6"
        >
          <a-typography-title
            :level="1"
            class="m-0"
          >
            {{ $t('hello') }},
            {{ student?.user_information?.full_name }}
          </a-typography-title>

          <a-typography-text type="secondary">
            {{
              $t('welcome_to_nmu_lms') ||
              'Welcome to your academic portal'
            }}
          </a-typography-text>
        </a-space>

        <!-- Stats -->
        <a-space
          wrap
          size="middle"
        >
          <!-- Student Code -->
          <a-card size="small">
            <a-space>
              <SolutionOutlined />
              <span>{{ student?.code || 'NO-CODE' }}</span>
            </a-space>
          </a-card>

          <!-- Major -->
          <a-card size="small">
            <a-space>
              <BankOutlined />

              <a-typography-text ellipsis style="max-width: 220px">
                {{
                  latestEnrollment?.curriculum
                    ?.major_degree_level?.major?.name ||
                  'Academic Program'
                }}
              </a-typography-text>
            </a-space>
          </a-card>

          <!-- Ranking -->
          <a-card
            v-if="ranking"
            size="small"
          >
            <a-space>
              <TrophyOutlined />

              <span>
                {{ ranking.rank }} / {{ ranking.total }}
              </span>
            </a-space>
          </a-card>

          <!-- Grade -->
          <a-card
            v-if="ranking"
            size="small"
          >
            <a-space>
              <a-statistic
                :value="ranking.average_score"
                :precision="2"
                value-style="font-size:16px"
              />

              <a-tag color="processing">
                {{ ranking.grade }}
              </a-tag>
            </a-space>
          </a-card>
        </a-space>
      </a-col>
    </a-row>
  </a-card>
</template>

<style scoped>
.welcome-card {
  border-radius: 24px;
  overflow: hidden;
}
</style>