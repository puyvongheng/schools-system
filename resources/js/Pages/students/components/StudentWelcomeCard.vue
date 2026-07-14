<script setup>
import { computed } from 'vue'
import {
  UserOutlined,
  BookOutlined,
  StarOutlined
} from '@ant-design/icons-vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'

const props = defineProps({
  student: Object,
  latestEnrollment: Object,
  ranking: Object,
  options: Object
})

const avatarSrc = computed(() => {
  const avatar = props.student?.user_information?.avatar
  const name = props.student?.user_information?.full_name || 'User'
  if (!avatar) {
    return `https://ui-avatars.com/api/?name=${encodeURIComponent(name)}&background=4f46e5&color=fff&bold=true&size=200`
  }
  return avatar.includes('storage') ? `/${avatar.replace(/^\//, '')}` : `/storage/${avatar}`
})

const majorName = computed(() =>
  props.latestEnrollment?.curriculum?.major_degree_level?.major?.name || 'Academic Program'
)

const yearLevel = computed(() =>
  props.latestEnrollment?.curriculum?.year_level || '-'
)

const shiftName = computed(() =>
  props.latestEnrollment?.curriculum?.study_shift?.name || '-'
)
</script>

<template>
  <!-- Hero Banner -->
  <div class="relative overflow-hidden rounded-3xl" style="background-color: #2d9bd9;">
    <!-- Decorative blobs -->

    <div class="relative z-10 p-8 flex flex-col sm:flex-row items-center gap-8">
      <!-- Avatar with ring -->
      <div class="relative shrink-0">
    
        <AvatarTable
          :avatar="student?.user_information?.avatar"
          :name="student?.user_information?.full_name"
          :size="130"
          shape="square"
        />
     
      </div>


      <!-- Info -->
      <div class="flex-1 text-center sm:text-left">
        <div class="text-indigo-200 text-xs font-semibold tracking-widest uppercase mb-1">{{ student?.code || 'NO-CODE' }}</div>
        <h1 class="text-white font-black text-2xl lg:text-3xl leading-tight mb-3" style="text-shadow: 0 2px 12px rgba(0,0,0,0.3)">
          {{ student?.user_information?.full_name || 'Student' }}
        </h1>
        <div class="flex flex-wrap gap-2 justify-center sm:justify-start">
          <a-tag class="!bg-white/10 !text-indigo-100 !border-white/20 !rounded-full !px-3 !text-[11px] !font-semibold backdrop-blur-sm">
            <BookOutlined class="mr-1" /> {{ majorName }}
          </a-tag>
          <a-tag class="!bg-white/10 !text-indigo-100 !border-white/20 !rounded-full !px-3 !text-[11px] !font-semibold backdrop-blur-sm">
            ឆ្នាំ {{ yearLevel }}
          </a-tag>

          <a-tag class="!bg-white/10 !text-indigo-100 !border-white/20 !rounded-full !px-3 !text-[11px] !font-semibold backdrop-blur-sm">
            {{ shiftName }}
          </a-tag>
        </div>
      </div>

    </div>

  

  </div>
</template>
