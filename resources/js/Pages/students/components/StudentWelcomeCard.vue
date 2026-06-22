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
          >
            {{ student?.user_information?.full_name }}
          </a-typography-title>

                     {{ student?.code || 'NO-CODE' }}

  
                          <a-typography-text ellipsis style="max-width: 220px">
             ជំនាញ​ :  {{
                  latestEnrollment?.curriculum
                    ?.major_degree_level?.major?.name ||
                  'Academic Program'
                }}
              </a-typography-text>


        </a-space>


      </a-col>
    </a-row>

</template>

