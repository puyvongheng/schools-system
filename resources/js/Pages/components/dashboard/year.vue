<template>
            <div
                class="flex items-center gap-4 p-4 border border-solid border-gray-200 dark:border-gray-700  rounded-xl shadow-sm hover:shadow-md transition-shadow">
                <div class="flex-shrink-0">
                    <a-progress type="dashboard"
             :percent="total_all > 0 ? Number(((total /total_all) * 100).toFixed(2)) : 0"
                        :size="80">
                        <template #format>
                            <span class="text-xs font-bold ">ឆ្នាំទី {{ year }}</span>
                        </template>
                    </a-progress>
                </div>
                <div class="text-left">
                    <div class=" text-xs font-medium ">{{label}}</div>
                    <div class="text-lg font-bold  mt-1"> {{ total_all }} នាក់
                    </div>
                </div>
            </div>
          
</template>

<script setup>

const props = defineProps({
    label:{type:String},
    data: { type: Array },
    total_all:{ type: Number },

    total:{ type: Number },
    year:{ type: Number },




})
</script>