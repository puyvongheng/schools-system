<template>
  <br>
    <a-card  >

          <span 
    style="border-radius: 1px 4px 50px 0px;"
      class="absolute -top-1 -left-1 inline-flex items-center justify-center   px-3 py-1.5   bg-[#2d9bd9] text-white  dark:text-slate-300 z-10"
    >
    FeedBack
    </span>

        <a-form-item label="ចំណុចល្អ" >
          <template #exsatn>
             <a-typography-title :level="4">

    </a-typography-title>

          </template>


          <a-textarea 
            :value="goodPoints" 
            @input="$emit('update:goodPoints', $event.target.value)"
            :rows="4" 
            placeholder="Share your positive observations..." 
          />
        </a-form-item>
        <a-form-item label="ចំណុចត្រូវកែលម្អ" >
          <a-textarea 
            :value="improvements" 
            @input="$emit('update:improvements', $event.target.value)"
            :rows="4" 
            placeholder="Help us grow by sharing your suggestions..." 
          />
        </a-form-item>
    </a-card>
</template>

<script setup>
import { theme } from 'ant-design-vue';

const { useToken } = theme;
const { token } = useToken();

defineProps({
  goodPoints: String,
  improvements: String
});
defineEmits(['update:goodPoints', 'update:improvements']);
</script>






