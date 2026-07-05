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
  <div class="relative overflow-hidden rounded-3xl shadow-2xl" style="background: linear-gradient(135deg, #1e1b4b 0%, #312e81 40%, #4338ca 70%, #6366f1 100%);">
    <!-- Decorative blobs -->

    <div class="relative z-10 p-8 flex flex-col sm:flex-row items-center gap-8">
      <!-- Avatar with ring -->
      <div class="relative shrink-0">
        <div class="absolute inset-0 rounded-2xl" style="background: linear-gradient(135deg, #818cf8, #6366f1); padding: 3px; border-radius: 1rem;">
          <div class="w-full h-full rounded-[calc(1rem-3px)] bg-indigo-900"></div>
        </div>
        <AvatarTable
          :avatar="student?.user_information?.avatar"
          :name="student?.user_information?.full_name"
          :size="130"
          shape="square"
          :is-online="true"
          class="!rounded-2xl relative z-10"
          style="box-shadow: 0 0 0 3px rgba(129,140,248,0.5), 0 20px 40px rgba(0,0,0,0.4);"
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

    <!-- Stats Row -->
    <!-- <div class="relative z-10 flex justify-center py-5 border-t border-white/10">
      <div class="flex flex-col items-center px-3">
        <div class="flex items-center gap-1.5 mb-1">
          <StarOutlined class="text-emerald-300 text-sm" />
          <span class="text-indigo-300 text-[10px] font-bold uppercase tracking-wider">ស្ថានភាព</span>
        </div>
        <div class="text-emerald-300 font-black text-base">Active</div>
        <div class="text-indigo-400 text-[10px] mt-1">Enrolled</div>
      </div>
    </div> -->


  </div>
</template>
