<template>
  <div class="flex items-center w-full gap-2 px-2 h-20 overflow-hidden  
             bg-gradient-to-r
             from-[#2d9bd9]
             to-[#2d9bd9]
             
             relative">
    <!-- LOGO CARD -->
    <div    v-if="!collapsed"
      ref="logoContainer"
      class="group relative flex items-center gap-3
             overflow-hidden cursor-pointer
        
             p-2
             transition-all duration-300 ease-out

"@click="goHome" >
      <!-- Glow Overlay -->
  

      <!-- Logo -->
      <div
        class="relative w-10 h-10 shrink-0
               rounded-xl
               flex items-center justify-center


               transition-all duration-300

           "
      >
        <img
          src="/img/logo/logo.png"
          alt="Logo"
          class="w-10 h-10 object-contain drop-shadow-md"
        />
      </div>





      <!-- TEXT -->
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
              class="text-[8px] "
              :style="{ color: activeRole.color }"
            >
              {{ activeRole.name }}
            </span>

          </div>
        </div>
    </div>

    <!-- TOGGLE BUTTON -->
    <Btn 
      v-if="showToggle"
      @click="$emit('sidebar')"
      class="!bg-white/10 !border-white/10 !text-white m-2"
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
const goHome = () => {
  router.visit('/')
}
</script>






