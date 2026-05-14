<template>
  <div :class="[
    'w-7 h-7 flex items-center justify-center shadow-sm overflow-hidden flex-shrink-0 transition-all duration-500 ease-[cubic-bezier(0.34,1.56,0.64,1)] hover:scale-110 hover:rotate-[15deg] hover:shadow-xl active:scale-95',
    gradient || 'bg-gradient-to-br from-sky-700 to-sky-400'
  ]" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
    <Transition name="icon-pop" mode="out-in">
      <div :key="iconName || imageSrc" class="flex items-center justify-center w-full h-full">
        <template v-if="imageSrc">
          <img :src="imageSrc" class="w-full h-full object-cover p-0.5" :style="{ borderRadius: token.borderRadius + 'px' }" @error="(e) => e.target.src = '/img/Load_failed.webp'" />
        </template>
        
        <template v-else-if="iconName">
          <!-- IF component (Ant Design) -->
          <component 
            v-if="typeof iconName !== 'string'" 
            :is="iconName" 
            class="text-xs text-white" 
          />
          
          <!-- IF string -->
          <template v-else>
            <component 
              v-if="isAntIcon(iconName)" 
              :is="Icons[iconName]" 
              class="text-xs text-white" 
            />
            <i v-else :class="['fa-solid text-[10px] text-white', 'fa-' + iconName]" />
          </template>
        </template>

        <slot v-else />
      </div>
    </Transition>
  </div>
</template>

<script setup>
import * as Icons from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()

defineProps({
  gradient: String,
  iconName: [Object, Function, String],
  imageSrc: String
})

const isAntIcon = (name) => name && (name.endsWith('Outlined') || name.endsWith('Filled') || name.endsWith('TwoTone'))
</script>

<style scoped>
.icon-pop-enter-active,
.icon-pop-leave-active {
  transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}

.icon-pop-enter-from {
  opacity: 0;
  transform: scale(0.5);
}

.icon-pop-leave-to {
  opacity: 0;
  transform: scale(1.2);
  filter: blur(2px);
}
</style>






