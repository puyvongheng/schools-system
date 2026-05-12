<template>
  <div class="success-portal min-vh-100 d-flex align-items-center py-5">
    <div class="vibrant-bg"></div>
    <div class="container position-relative z-1">
      <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-5">
          
          <a-card class="glass-card border-0 rounded-5 shadow-lg text-center p-4 p-md-5">
            <div class="success-icon mb-4">
              <div class="icon-circle mx-auto d-flex align-items-center justify-content-center shadow-lg" style="width: 100px; height: 100px; background: rgba(16, 185, 129, 0.15); border-radius: 50%;">
                <CheckCircleFilled class="text-success" style="font-size: 60px;" />
              </div>
            </div>
            
            <h2 class="text-white fw-bold mb-2">{{ message }}</h2>
            <h5 class="text-success text-uppercase tracking-widest fw-black small mb-4">{{ event.title }}</h5>
            
            <!-- Event Summary -->
            <div class="summary-box bg-white bg-opacity-5 rounded-4 p-4 border border-white border-opacity-10 mb-4 text-start">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-white text-opacity-40 small uppercase fw-bold">ពេលវេលា (Time)</span>
                <span class="text-white fw-bold">{{ dayjs().format('HH:mm:ss') }}</span>
              </div>
              <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-white text-opacity-40 small uppercase fw-bold">ទីតាំង (Location)</span>
                <span class="text-white fw-bold text-truncate ms-3">{{ event.location || 'សាលា' }}</span>
              </div>
              
              <hr class="border-white border-opacity-10 my-3" />

              <div v-if="event.attachment_path" class="text-center">
                <p class="text-white text-opacity-40 small mb-2">ឯកសារកម្មវិធីសម្រាប់អ្នក (Documents for you)</p>
                <a :href="'/storage/' + event.attachment_path" target="_blank" class="text-decoration-none">
                  <a-button type="primary" ghost block class="rounded-3 border-success text-success py-2 h-auto">
                    <FilePdfFilled /> ទាញយកឯកសារ (Download PDF)
                  </a-button>
                </a>
              </div>
            </div>

            <a-button 
              v-if="$page.props.auth.user"
              type="primary" 
              block 
              size="large"
              class="btn-home py-3 h-auto rounded-4 fw-bold shadow mt-2"
              @click="$inertia.visit('/')"
            >
              ត្រឡប់ទៅផ្ទាំងគ្រប់គ្រង (Back to Dashboard)
            </a-button>
            
            <div v-else class="text-white text-opacity-25 small fst-italic mt-4">
              <HeartFilled class="text-danger me-1" /> សូមអរគុណសម្រាប់ការចូលរួម!
            </div>
          </a-card>

          <div class="text-center mt-5">
            <div class="opacity-10">
               <img src="/logo.png" alt="Logo" class="h-8 mx-auto grayscale invert" />
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { CheckCircleFilled, FilePdfFilled, HeartFilled } from '@ant-design/icons-vue';
import dayjs from 'dayjs';

const props = defineProps({
  message: String,
  event: Object,
});
</script>

<style scoped>
.success-portal {
  background-color: #064e3b;
  background-image: 
    radial-gradient(at 0% 0%, hsla(161,94%,13%,1) 0, transparent 50%), 
    radial-gradient(at 50% 0%, hsla(164,84%,18%,1) 0, transparent 50%), 
    radial-gradient(at 100% 0%, hsla(168,74%,15%,1) 0, transparent 50%);
  font-family: 'Kantumruy Pro', sans-serif;
  position: relative;
  overflow: hidden;
}

.vibrant-bg {
  position: absolute;
  width: 100%;
  height: 100%;
  top: 0;
  left: 0;
  background: radial-gradient(circle at 50% 50%, rgba(16, 185, 129, 0.1) 0%, transparent 60%);
  pointer-events: none;
}

.glass-card {
  background: rgba(255, 255, 255, 0.04) !important;
  backdrop-filter: blur(24px);
  -webkit-backdrop-filter: blur(24px);
  border: 1px solid rgba(255, 255, 255, 0.1) !important;
}

.success-icon {
  animation: bounce-in 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

@keyframes bounce-in {
  from { transform: scale(0); opacity: 0; }
  to { transform: scale(1); opacity: 1; }
}

.btn-home {
  background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
  border: none !important;
}

.tracking-widest {
  letter-spacing: 0.15em;
}

.fw-black {
  font-weight: 900;
}
</style>






