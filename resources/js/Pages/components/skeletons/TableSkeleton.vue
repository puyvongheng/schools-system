<template>
  <div class="w-full">
    <!-- Search Bar Skeleton -->
    <div class="mb-6">
      <a-row :gutter="20">
        <a-col v-for="i in 3" :key="i" :xs="24" :sm="12" :md="6">
          <div class="h-11 w-full bg-slate-100 dark:bg-slate-800 rounded-2xl animate-pulse mb-3 md:mb-0"></div>
        </a-col>
        <a-col :xs="24" :sm="12" :md="6">
          <div class="h-11 w-32 bg-indigo-100 dark:bg-indigo-900/30 rounded-2xl animate-pulse"></div>
        </a-col>
      </a-row>
    </div>

    <!-- Table Header Skeleton -->
    <div class="p-4 bg-slate-50/50 dark:bg-slate-800/50 rounded-t-[2rem] border border-slate-100 dark:border-slate-800 mb-[2px]">
       <div class="h-5 w-48 bg-slate-200 dark:bg-slate-700 rounded-lg animate-pulse"></div>
    </div>

    <!-- Table Rows Skeleton -->
    <div v-for="i in rows" :key="i" 
         class="p-4 bg-white dark:bg-antdark/50 border-x border-b border-slate-100 dark:border-slate-800 first:border-t-0"
         :class="{ 'rounded-b-[2rem]': i === rows }">
       <div class="flex items-center gap-4">
          <div class="w-10 h-10 shrink-0 bg-slate-200 dark:bg-slate-800 rounded-xl animate-pulse"></div>
          <div class="flex-1 space-y-2">
             <div class="h-4 w-1/3 bg-slate-200 dark:bg-slate-800 rounded animate-pulse"></div>
             <div class="h-3 w-1/4 bg-slate-100 dark:bg-slate-800 rounded animate-pulse"></div>
          </div>
          <div class="flex gap-2">
             <div class="w-8 h-8 bg-slate-100 dark:bg-slate-800 rounded-lg animate-pulse"></div>
             <div class="w-8 h-8 bg-slate-100 dark:bg-slate-800 rounded-lg animate-pulse"></div>
          </div>
       </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  rows: {
    type: Number,
    default: 5
  }
})
</script>

<style scoped>
/* Any custom overrides if needed */
</style>






