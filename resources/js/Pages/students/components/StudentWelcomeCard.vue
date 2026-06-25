<script setup>
import { computed } from 'vue'
import {
  UserOutlined,
  BookOutlined,
  StarOutlined
} from '@ant-design/icons-vue'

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
  props.latestEnrollment?.curriculum?.majorDegreeLevel?.major?.name || 'Academic Program'
)

const yearLevel = computed(() =>
  props.latestEnrollment?.curriculum?.year_level || '-'
)

const shiftName = computed(() =>
  props.latestEnrollment?.curriculum?.studyShift?.name || '-'
)
</script>

<template>
  <!-- Hero Banner -->
  <div class="relative overflow-hidden rounded-3xl shadow-2xl" style="background: linear-gradient(135deg, #1e1b4b 0%, #312e81 40%, #4338ca 70%, #6366f1 100%);">
    <!-- Decorative blobs -->
    <div class="absolute -top-12 -right-12 w-48 h-48 rounded-full opacity-10" style="background: radial-gradient(circle, #818cf8, transparent)"></div>
    <div class="absolute bottom-0 left-0 w-40 h-40 rounded-full opacity-10" style="background: radial-gradient(circle, #a78bfa, transparent)"></div>
    <div class="absolute top-1/2 right-1/4 w-24 h-24 rounded-full opacity-5" style="background: radial-gradient(circle, #c4b5fd, transparent)"></div>

    <div class="relative z-10 p-8 flex flex-col sm:flex-row items-center gap-8">
      <!-- Avatar with ring -->
      <div class="relative shrink-0">
        <div class="absolute inset-0 rounded-2xl" style="background: linear-gradient(135deg, #818cf8, #6366f1); padding: 3px; border-radius: 1rem;">
          <div class="w-full h-full rounded-[calc(1rem-3px)] bg-indigo-900"></div>
        </div>
        <a-avatar
          :size="130"
          shape="square"
          :src="avatarSrc"
          class="!rounded-2xl relative z-10"
          style="box-shadow: 0 0 0 3px rgba(129,140,248,0.5), 0 20px 40px rgba(0,0,0,0.4);"
        />
        <div class="absolute -bottom-2 -right-2 w-7 h-7 bg-green-400 rounded-full border-2 border-indigo-900 flex items-center justify-center z-20">
          <div class="w-2 h-2 bg-green-200 rounded-full animate-ping"></div>
        </div>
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

    <!-- Stats Row -->
    <div class="relative z-10 flex justify-center py-5 border-t border-white/10">
      <div class="flex flex-col items-center px-3">
        <div class="flex items-center gap-1.5 mb-1">
          <StarOutlined class="text-emerald-300 text-sm" />
          <span class="text-indigo-300 text-[10px] font-bold uppercase tracking-wider">ស្ថានភាព</span>
        </div>
        <div class="text-emerald-300 font-black text-base">Active</div>
        <div class="text-indigo-400 text-[10px] mt-1">Enrolled</div>
      </div>
    </div>
  </div>
</template>
