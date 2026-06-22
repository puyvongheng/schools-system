<template>
            <div class="flex items-center gap-3 p-3  transition-all group rounded-xl">
                <AvatarTable
                :avatar="avatar"
                :first-name="name"
                :size="44"
                class="shadow-sm group-hover:scale-105 transition-transform flex-shrink-0"
              />
              <div style="flex: 1; min-width: 0">
                     <div class="flex items-center gap-2 cursor-pointer  p-1 rounded transition-colors"
                      @click="router.get(route('evaluation.reports.teacher', id))">

                <a-typography-text class="!text-xs !truncate !block !font-semibold">{{ name }}</a-typography-text>
                
                </div>
                <a-flex align="center" :gap="6" class="mt-1 flex-wrap">
                  <!-- <a-progress
                    :percent="(parseFloat(avg_score || 0) / 5) * 100"
                    :steps="5"
                    size="small"
                    :stroke-color="grade_color"
                    :show-info="false"
                    class="!m-0 !w-10 flex-shrink-0"
                  /> -->

                       <a-rate
          :value="avg_score"
          :count="5"
        
        />


                  <a-typography-text class="!text-xs !font-bold flex-shrink-0" :style="{ color: (grade_color) }">
                    {{ parseFloat(avg_score).toFixed(1) }}
                  </a-typography-text>

                  <!-- <a-tag :color="grade_color" class="!m-0 !ml-auto text-[10px] px-1.5 py-0">
                    {{ grade }}
                  </a-tag> -->
                </a-flex>
              </div>
            </div>
 


</template>
<script setup>

import AvatarTable from '@/Pages/components/AvatarTable.vue';

const props = defineProps({
    label:{type:String},
    avatar:{type:String},
    name:{type:String},
    id:{type:Number},
    avg_score:{type:Number},
    grade:{type:Number},
    grade_color:{type:String},


})

</script>
