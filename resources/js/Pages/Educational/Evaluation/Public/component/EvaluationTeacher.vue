<template>
  <a-card 
  >
     <div class="flex items-center">
        <AvatarTable :avatar="teacher.avatar" :name="teacher.name" :size="72" shape="circle" class="mr-6" />
        <div>
           <div class="flex items-center gap-3 mb-1">
             <a-typography-title :level="2" >{{ teacher.name }}</a-typography-title>
             <a-typography-text v-if="teacher.gender" >
               {{ teacher.gender }}
             </a-typography-text>
           </div>
               <a-typography-title v-if="teacher.subject_name" :level="5" > {{ teacher.subject_name }}

               </a-typography-title>
        </div>
     </div>
  </a-card>
</template>

<script setup>
import { theme } from 'ant-design-vue';
import AvatarTable from '@/Pages/components/AvatarTable.vue';

const { useToken } = theme;
const { token } = useToken();

defineProps({
  teacher: Object
});
</script>
