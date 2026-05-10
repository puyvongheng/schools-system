<template>
  <div class="full-portal">
    <div class="vibrant-bg"></div>
    <div class="glass-container">
      <div class="max-w-md mx-auto py-24 px-4">
        
        <a-card class="glass-card text-center" :bordered="false">
          <div class="warning-icon mb-8">
            <StopFilled class="text-red-500 text-7xl" />
          </div>
          
          <h1 class="text-3xl font-extrabold text-white mb-2">សោកស្តាយ! ចំនួនអ្នកចូលរួមពេញហើយ</h1>
          <p class="text-white/60 mb-8 uppercase tracking-widest text-xs font-bold">{{ event.title }}</p>
          
          <div class="bg-white/5 rounded-2xl p-6 mb-8 border border-white/10">
            <p class="text-white/80 text-sm">ព្រឹត្តិការណ៍នេះបានកំណត់ចំនួនអ្នកចូលរួមត្រឹមតែ <span class="text-red-400 font-bold">{{ event.participant_limit }} នាក់</span> ប៉ុណ្ណោះ។</p>
          </div>

          <div v-if="event.attachment_path" class="mb-8">
            <p class="text-white/40 text-xs mb-3 italic">ទោះបីជាយ៉ាងណាក៏ដោយ អ្នកអាចទាញយកឯកសារលម្អិតនៅទីនេះ៖</p>
            <a :href="'/storage/' + event.attachment_path" target="_blank">
              <a-button block size="large" class="download-btn">
                <FilePdfFilled /> ទាញយកឯកសារ (Download PDF/PPT)
              </a-button>
            </a>
          </div>

          <a-button 
            v-if="$page.props.auth.user"
            type="link" 
            block 
            class="text-white/40"
            @click="$inertia.visit('/')"
          >
            ត្រឡប់ទៅផ្ទាំងគ្រប់គ្រង
          </a-button>
        </a-card>
      </div>
    </div>
  </div>
</template>

<script setup>
import { StopFilled, FilePdfFilled } from '@ant-design/icons-vue';

const props = defineProps({
  event: Object,
});
</script>

<style scoped>
.full-portal {
  min-height: 100vh;
  position: relative;
  background: #111827;
  font-family: 'Inter', 'Kantumruy Pro', sans-serif;
  overflow-x: hidden;
}

.vibrant-bg {
  position: fixed;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  width: 80%;
  height: 80%;
  background: radial-gradient(circle, rgba(239, 68, 68, 0.1) 0%, rgba(239, 68, 68, 0) 70%);
  z-index: 0;
  filter: blur(80px);
}

.glass-container {
  position: relative;
  z-index: 1;
}

.glass-card {
  background: rgba(255, 255, 255, 0.05) !important;
  backdrop-filter: blur(20px);
  border: 1px solid rgba(255, 255, 255, 0.1) !important;
  border-radius: 40px !important;
  padding: 40px 20px !important;
  box-shadow: 0 30px 60px rgba(0, 0, 0, 0.4) !important;
}

.download-btn {
  background: rgba(255, 255, 255, 0.1) !important;
  border: 1px solid rgba(255, 255, 255, 0.2) !important;
  color: white !important;
  border-radius: 16px !important;
  font-weight: 600 !important;
}

.download-btn:hover {
  background: rgba(255, 255, 255, 0.2) !important;
}
</style>






