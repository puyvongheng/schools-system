<template>
    <div class="w-full  overflow-hidden  mb-4">

        <div
            @click="toggle"
            class="w-full flex items-center
             justify-center py-2 px-4 gap-2 cursor-pointer select-none rounded border border-dashed border-gray-200 dark:border-white/10 hover:border-blue-400 transition-colors"
        >
          

            <svg 
                v-if="isOpen" 
                xmlns="http://www.w3.org/2000/svg" 
                fill="none" 
                viewBox="0 0 24 24" 
                stroke-width="2.5" 
                stroke="currentColor" 
                class="w-3 h-3 text-blue-600"
            >
                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5" />
            </svg>
            <svg 
                v-else 
                xmlns="http://www.w3.org/2000/svg" 
                fill="none" 
                viewBox="0 0 24 24" 
                stroke-width="2.5" 
                stroke="currentColor" 
                class="w-3 h-3 text-gray-400"
            >
                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
            </svg>
            
        </div>

        <transition
            name="collapse"
            @enter="onEnter"
            @after-enter="onAfterEnter"
            @leave="onLeave"
            @after-leave="onAfterLeave"
        >
            <div v-show="isOpen" class="overflow-hidden">
                    <slot />
            </div>
        </transition>

    </div>
</template>

<script setup>
import { ref } from 'vue'

defineProps({
    title: {
        type: String,
        default: null
    }
})

const isOpen = ref(false)

const toggle = () => {
    isOpen.value = !isOpen.value
}

// រក្សាទុក JS Animation hooks ដដែល ដើម្បីឲ្យវាទាញចុះឡើងរលូន (Smooth height animation)
function onEnter(el) {
    el.style.height = '0'
    el.offsetHeight 
    el.style.transition = 'height 0.3s ease, opacity 0.3s ease'
    el.style.opacity = '0'
    requestAnimationFrame(() => {
        el.style.height = el.scrollHeight + 'px'
        el.style.opacity = '1'
    })
}

function onAfterEnter(el) {
    el.style.height = 'auto'
    el.style.transition = ''
}

function onLeave(el) {
    el.style.height = el.scrollHeight + 'px'
    el.offsetHeight 
    el.style.transition = 'height 0.3s ease, opacity 0.3s ease'
    requestAnimationFrame(() => {
        el.style.height = '0'
        el.style.opacity = '0'
    })
}

function onAfterLeave(el) {
    el.style.height = ''
    el.style.opacity = ''
    el.style.transition = ''
}
</script>