<script setup>
import { computed } from 'vue'
import {
  BookOutlined,
  StarFilled,
  TeamOutlined,
  CalendarOutlined,
  UserOutlined,
  FileTextOutlined
} from '@ant-design/icons-vue'

const props = defineProps({
  teacher: Object
})

const avatarSrc = computed(() => {
  const avatar = props.teacher?.user_information?.avatar
  const name = props.teacher?.user_information?.full_name || 'Teacher'
  if (!avatar) {
    return `https://ui-avatars.com/api/?name=${encodeURIComponent(name)}&background=0f766e&color=fff&bold=true&size=200`
  }
  return `/storage/${avatar}`
})

const positionLabel = computed(() => {
  const pos = props.teacher?.position
  if (!pos) return 'Teacher'
  const val = typeof pos === 'object' ? (pos.value ?? pos.label ?? '') : pos
  return val.charAt(0).toUpperCase() + val.slice(1).replace(/_/g, ' ')
})

const departmentName = computed(() =>
  props.teacher?.department?.name || null
)
</script>

<template>
  <!-- Teacher Hero Banner — works in both light & dark mode -->
  <div class="relative overflow-hidden rounded-3xl shadow-2xl"
    style="background: linear-gradient(135deg, #042f2e 0%, #065f46 40%, #047857 70%, #059669 100%);">

    <!-- Decorative blobs -->
    <div class="absolute -top-16 -right-16 w-52 h-52 rounded-full pointer-events-none"
      style="background: radial-gradient(circle, rgba(52,211,153,0.15), transparent)"></div>
    <div class="absolute bottom-0 left-4 w-36 h-36 rounded-full pointer-events-none"
      style="background: radial-gradient(circle, rgba(110,231,183,0.12), transparent)"></div>

    <!-- Main content row -->
    <div class="relative z-10 p-6 sm:p-8 flex flex-col sm:flex-row items-center gap-6">

      <!-- Avatar -->
      <div class="relative shrink-0">
        <a-avatar
          :size="120"
          shape="square"
          :src="avatarSrc"
          class="!rounded-2xl"
          style="box-shadow: 0 0 0 3px rgba(52,211,153,0.5), 0 16px 32px rgba(0,0,0,0.35);"
        />
        <!-- Active badge -->
        <div class="absolute -bottom-2 -right-2 w-7 h-7 rounded-full flex items-center justify-center z-20"
          style="background: #34d399; border: 2px solid #064e3b;">
          <StarFilled style="color: white; font-size: 10px;" />
        </div>
      </div>

      <!-- Teacher Info -->
      <div class="flex-1 text-center sm:text-left min-w-0">
        <!-- Code badge -->
        <div class="text-xs font-semibold tracking-widest uppercase mb-1"
          style="color: rgba(167,243,208,0.85);">
          {{ teacher?.code || 'NO-ID' }}
        </div>

        <!-- Name -->
        <h1 class="font-black text-2xl lg:text-3xl leading-tight mb-3 truncate"
          style="color: #ffffff; text-shadow: 0 2px 12px rgba(0,0,0,0.3);">
          {{ teacher?.user_information?.full_name || 'Teacher' }}
        </h1>

        <!-- Tags -->
        <div class="flex flex-wrap gap-2 justify-center sm:justify-start">
          <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px] font-semibold"
            style="background: rgba(255,255,255,0.12); color: rgba(209,250,229,0.9); border: 1px solid rgba(255,255,255,0.18);">
            <BookOutlined />
            {{ positionLabel }}
          </span>
          <span v-if="departmentName" class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px] font-semibold"
            style="background: rgba(255,255,255,0.12); color: rgba(209,250,229,0.9); border: 1px solid rgba(255,255,255,0.18);">
            <TeamOutlined />
            {{ departmentName }}
          </span>
          <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px] font-bold"
            style="background: rgba(52,211,153,0.2); color: #a7f3d0; border: 1px solid rgba(52,211,153,0.35);">
            ● Active
          </span>
        </div>
      </div>
    </div>

    <!-- Quick Action Strip -->
    <div class="relative z-10 flex border-t" style="border-color: rgba(255,255,255,0.1);">
     
      <div style="width: 1px; background: rgba(255,255,255,0.1);"></div>
      <a href="/teachers/students"
        class="flex-1 flex flex-col items-center py-4 transition-colors cursor-pointer no-underline"
        style="color: inherit;"
        onmouseover="this.style.background='rgba(255,255,255,0.06)'"
        onmouseout="this.style.background='transparent'">
        <UserOutlined style="color: #6ee7b7; font-size: 18px; margin-bottom: 4px;" />
        <span style="color: rgba(209,250,229,0.85); font-size: 10px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase;">
          Students
        </span>
      </a>
      <div style="width: 1px; background: rgba(255,255,255,0.1);"></div>
      <a href="/teachers/students/score"
        class="flex-1 flex flex-col items-center py-4 transition-colors cursor-pointer no-underline"
        style="color: inherit;"
        onmouseover="this.style.background='rgba(255,255,255,0.06)'"
        onmouseout="this.style.background='transparent'">
        <FileTextOutlined style="color: #6ee7b7; font-size: 18px; margin-bottom: 4px;" />
        <span style="color: rgba(209,250,229,0.85); font-size: 10px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase;">
          Scores
        </span>
      </a>
    </div>
  </div>
</template>
