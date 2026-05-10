<template>
  <div class="feedback-section mt-12">
    <div class="section-badge inline-block bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-400 font-black text-[10px] px-4 py-1.5 rounded-full uppercase tracking-[0.2em] mb-4">មតិយោបល់ (Feedback)</div>
    <a-card class="glass-card feedback-card !bg-white/90 dark:!bg-antdark/90 backdrop-blur-2xl !rounded-[2rem] !shadow-2xl !border-white/20 dark:!border-white/10 !p-8 mb-12" :bordered="false">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        <a-form-item label="What are the teacher's strengths? (ចំណុចល្អៗ)" class="custom-item !mb-0">
          <a-textarea 
            :value="goodPoints" 
            @input="$emit('update:goodPoints', $event.target.value)"
            :rows="4" 
            placeholder="Share your positive observations..." 
            class="custom-textarea !rounded-[2rem] !bg-slate-50 dark:!bg-white/5 !border-none !px-6 !py-5 dark:!text-white focus:!ring-4" 
            :style="{ '--tw-ring-color': '#6366f120' }" 
          />
        </a-form-item>
        <a-form-item label="Any suggestions for improvement? (ចំណុចត្រូវកែលម្អ)" class="custom-item !mb-0">
          <a-textarea 
            :value="improvements" 
            @input="$emit('update:improvements', $event.target.value)"
            :rows="4" 
            placeholder="Help us grow by sharing your suggestions..." 
            class="custom-textarea !rounded-[2rem] !bg-slate-50 dark:!bg-white/5 !border-none !px-6 !py-5 dark:!text-white focus:!ring-4" 
            :style="{ '--tw-ring-color': '#6366f120' }" 
          />
        </a-form-item>
      </div>
    </a-card>
  </div>
</template>

<script setup>
defineProps({
  goodPoints: String,
  improvements: String
});
defineEmits(['update:goodPoints', 'update:improvements']);
</script>






