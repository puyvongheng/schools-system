<template>
  <div class="flex items-center w-full gap-2 px-2 h-20 overflow-hidden  
             bg-gradient-to-r
             from-[#2d9bd9]
             to-[#253982]
             
             relative">
    <!-- LOGO CARD -->
    <div    v-if="!collapsed"
      ref="logoContainer"
      class="group relative flex items-center gap-3
             overflow-hidden cursor-pointer
             rounded-2xl flex-1
             p-2
             transition-all duration-300 ease-out

"
      @click="goHome"
    >
      <!-- Glow Overlay -->
      <div
        class="absolute inset-0 bg-white/5 opacity-0
             
               transition duration-300"
      ></div>

      <!-- Logo -->
      <div
        class="relative w-10 h-10 shrink-0
               rounded-xl
               flex items-center justify-center

               bg-white/15
               backdrop-blur-xl

               border border-white/20
               shadow-md

               transition-all duration-300

               group-hover:scale-110
               group-hover:rotate-3
               group-hover:shadow-xl"
      >
        <img
          src="/img/logo/logo.png"
          alt="Logo"
          class="w-7 h-7 object-contain drop-shadow-md"
        />
      </div>





      <!-- TEXT -->
      <Transition name="fade-slide">
        <div
          v-if="!collapsed"
          class="relative flex flex-col justify-center
                 whitespace-nowrap overflow-hidden"
        >
          <!-- APP NAME -->
          <a-typography-text
            class="
                   !font-black !leading-none
                   !tracking-tight
                   !text-white block"
          >
             National Meanchey University 
          </a-typography-text>

          <!-- ACTIVE ROLE BADGE -->
          <div 
            v-if="activeRole"
            class="inline-flex items-center px-2 py-0.5 rounded-full bg-white/10 border border-white/10 !mt-1.5 self-start"
            :style="{ borderColor: activeRole.color + '40' }"
          >
            <div 
              class="w-1.5 h-1.5 rounded-full mr-1.5 animate-pulse" 
              :style="{ backgroundColor: activeRole.color }"
            ></div>
            <span 
              class="text-[8px] font-black uppercase tracking-[0.1em] leading-none"
              :style="{ color: activeRole.color }"
            >
              {{ activeRole.name }}
            </span>
          </div>
        </div>
      </Transition>








    </div>



    <!-- TOGGLE BUTTON -->
    <Btn 
      v-if="showToggle"
      @click="$emit('sidebar')"
      class="!bg-white/10 !border-white/10 !text-white hover:!bg-white/20 shadow-sm m-2"
      :class="{ 'mx-auto': collapsed }"
      :icon-name="collapsed ? MenuUnfoldOutlined : MenuFoldOutlined"
    />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { MenuUnfoldOutlined, MenuFoldOutlined } from '@ant-design/icons-vue'
import Btn from '@/Pages/components/buttons/Btn.vue'

const page = usePage()

const activeRole = computed(() => {
    const roles = page.props.auth?.roles || []
    if (roles.length > 0) {
        return {
            name: roles[0].display_name || roles[0].name,
            color: roles[0].color || '#3b82f6'
        }
    }
    return null
})

defineProps({
  collapsed: {
    type: Boolean,
    default: false,
  },
  showToggle: {
    type: Boolean,
    default: true,
  }
})

defineEmits(['sidebar'])

const appName = import.meta.env.VITE_APP_NAME

const goHome = () => {
  router.visit('/')
}
</script>






