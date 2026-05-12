<template>
  <br>
    <a-card :bordered="false" :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }">
        <a-form-item label="What are the teacher's strengths? (ចំណុចល្អៗ)" class="">
          <a-textarea 
            :value="goodPoints" 
            @input="$emit('update:goodPoints', $event.target.value)"
            :rows="4" 
            placeholder="Share your positive observations..." 
            :style="{ borderRadius: token.borderRadiusLG + 'px', '--tw-ring-color': '#6366f120' }" 
          />
        </a-form-item>
        <a-form-item label="Any suggestions for improvement? (ចំណុចត្រូវកែលម្អ)" class="">
          <a-textarea 
            :value="improvements" 
            @input="$emit('update:improvements', $event.target.value)"
            :rows="4" 
            placeholder="Help us grow by sharing your suggestions..." 
            :style="{ borderRadius: token.borderRadiusLG + 'px', '--tw-ring-color': '#6366f120' }" 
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






