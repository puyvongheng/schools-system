<template>
    <div class="flex items-baseline gap-0.5 cursor-pointer transition-transform hover:-translate-y-px duration-300"
        :class="{ 'opacity-0 scale-95 w-0 pointer-events-none': collapsed }">
        <h1 class="m-0 text-xl md:text-2xl font-black tracking-[-1.5px] bg-gradient-to-br from-[#f6b724] to-[#cd7b00] bg-clip-text text-transparent font-['Inter'] whitespace-nowrap">
            ប្រព័ន្ធគ្រប់គ្រងសាកលវិទ្យាល័យជាតិមានជ័យ
        </h1>
        <div class="w-1 h-1 md:w-1.5 md:h-1.5 bg-[#a855f7] rounded-full shadow-[0_0_10px_rgba(168,85,247,0.5)]"></div>
    </div>
</template>

<script setup>
defineProps({
    collapsed: {
        type: Boolean,
        default: false
    }
})
</script>

<style scoped>
.transition-transform {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}
</style>






