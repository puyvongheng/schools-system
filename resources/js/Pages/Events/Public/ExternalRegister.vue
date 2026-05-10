<template>
  <div class="registration-portal">
    <div class="vibrant-bg"></div>
    <div class="glass-container">
      <div class="max-w-md mx-auto py-12 px-4">
        
        <div class="text-center mb-10">
          <div v-if="event.thumbnail_path" class="thumbnail-wrapper mb-6 overflow-hidden rounded-3xl shadow-2xl border-4 border-white/10">
            <img :src="'/storage/' + event.thumbnail_path" class="w-full h-48 object-cover" />
          </div>
          <div v-else class="event-icon mb-6">
            <div class="icon-placeholder">🎫</div>
          </div>
          <h1 class="portal-title">ចុះឈ្មោះចូលរួមព្រឹត្តិការណ៍</h1>
          <p class="portal-desc">{{ event.title }}</p>
          
          <div v-if="event.participant_limit" class="mt-2">
            <a-tag color="orange">ចំនួនកំណត់៖ {{ event.participant_limit }} នាក់</a-tag>
          </div>

          <div v-if="event.attachment_path" class="mt-4">
             <a :href="'/storage/' + event.attachment_path" target="_blank">
              <a-button type="dashed" size="small" ghost class="text-white/60">
                <FilePdfFilled /> មើលឯកសារលម្អិត (PDF/PPT)
              </a-button>
            </a>
          </div>

          <div class="divider"></div>
          <p class="text-white/70 text-sm">សូមបំពេញព័ត៌មានខាងក្រោមដើម្បីចុះឈ្មោះចូលរួម។</p>
        </div>

        <a-card class="glass-card main-card" :bordered="false">
          <a-form layout="vertical" @submit.prevent="submit" class="custom-form">
            
            <!-- Camera View -->
            <div class="camera-container mb-6 overflow-hidden rounded-2xl border-2 border-white/10 relative">
              <video v-show="!capturedImage" ref="video" autoplay playsinline class="w-full h-64 object-cover"></video>
              <img v-if="capturedImage" :src="capturedImage" class="w-full h-64 object-cover" />
              
              <div class="absolute bottom-4 left-0 right-0 flex justify-center gap-4">
                <a-button v-if="!capturedImage" type="primary" shape="circle" size="large" @click="takePhoto" class="capture-btn">
                  <CameraFilled />
                </a-button>
                <a-button v-else type="default" shape="circle" size="large" @click="retakePhoto" class="retake-btn">
                  <ReloadOutlined />
                </a-button>
              </div>
            </div>

            <!-- Location Info -->
            <div class="location-box bg-white/5 p-4 rounded-xl mb-8 border border-white/10">
              <div class="flex items-center gap-3">
                <div class="p-2 bg-orange-500/20 rounded-lg">
                  <EnvironmentFilled class="text-orange-500" />
                </div>
                <div class="flex flex-col">
                  <span class="text-white/40 text-[10px] uppercase font-bold tracking-wider">ទីតាំងបច្ចុប្បន្ន (GPS)</span>
                  <span v-if="location" class="text-white text-xs font-mono">{{ location.lat.toFixed(6) }}, {{ location.lng.toFixed(6) }}</span>
                  <span v-else class="text-yellow-500 text-xs italic">កំពុងស្វែងរកទីតាំង...</span>
                </div>
              </div>
            </div>

            <a-form-item label="ឈ្មោះពេញ (Full Name)" required :validate-status="form.errors.name ? 'error' : ''" :help="form.errors.name">
              <a-input v-model:value="form.name" placeholder="ឧទាហរណ៍៖ សុខ ជា" class="custom-input" />
            </a-form-item>

            <a-form-item label="ភេទ (Gender)" required>
              <a-radio-group v-model:value="form.gender" class="custom-radio">
                <a-radio-button value="Male" class="bg-transparent text-white">ប្រុស (Male)</a-radio-button>
                <a-radio-button value="Female" class="bg-transparent text-white">ស្រី (Female)</a-radio-button>
              </a-radio-group>
            </a-form-item>

            <a-form-item label="លេខទូរស័ព្ទ (Phone Number)" required :validate-status="form.errors.phone ? 'error' : ''" :help="form.errors.phone">
              <a-input v-model:value="form.phone" placeholder="បញ្ចូលលេខទូរស័ព្ទ..." class="custom-input" />
            </a-form-item>

            <a-form-item label="ស្ថាប័ន/ក្រុមហ៊ុន (Organization)">
              <a-input v-model:value="form.organization" placeholder="ឧទាហរណ៍៖ សាកលវិទ្យាល័យ..." class="custom-input" />
            </a-form-item>

            <div class="mt-8">
              <a-button 
                type="primary" 
                html-type="submit" 
                block 
                :loading="form.processing"
                class="submit-btn"
              >
                ចុះឈ្មោះ និងចូលរួម (Register & Join)
              </a-button>
            </div>
          </a-form>
          <canvas ref="canvas" v-show="false"></canvas>
        </a-card>

        <div class="text-center mt-10">
          <p class="text-white/40 text-xs">By registering, you agree to our event participation terms.</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { CameraFilled, EnvironmentFilled, ReloadOutlined, FilePdfFilled } from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';

const props = defineProps({
  event: Object,
});

const video = ref(null);
const canvas = ref(null);
const capturedImage = ref(null);
const location = ref(null);
const stream = ref(null);

const form = useForm({
  name: '',
  gender: 'Male',
  phone: '',
  organization: '',
  photo: null,
  latitude: null,
  longitude: null,
});

onMounted(() => {
  startCamera();
  getLocation();
});

onUnmounted(() => {
  stopCamera();
});

const startCamera = async () => {
  try {
    stream.value = await navigator.mediaDevices.getUserMedia({ 
      video: { facingMode: 'user' } 
    });
    video.value.srcObject = stream.value;
  } catch (err) {
    message.error('មិនអាចបើក Camera បានទេ៖ ' + err.message);
  }
};

const stopCamera = () => {
  if (stream.value) {
    stream.value.getTracks().forEach(track => track.stop());
  }
};

const takePhoto = () => {
  const context = canvas.value.getContext('2d');
  canvas.value.width = video.value.videoWidth;
  canvas.value.height = video.value.videoHeight;
  context.drawImage(video.value, 0, 0, canvas.value.width, canvas.value.height);
  capturedImage.value = canvas.value.toDataURL('image/png');
  form.photo = capturedImage.value;
};

const retakePhoto = () => {
  capturedImage.value = null;
  form.photo = null;
};

const getLocation = () => {
  if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(
      (pos) => {
        location.value = {
          lat: pos.coords.latitude,
          lng: pos.coords.longitude
        };
        form.latitude = pos.coords.latitude;
        form.longitude = pos.coords.longitude;
      },
      (err) => {
        message.warning('មិនអាចយកទីតាំងបានទេ៖ ' + err.message);
      }
    );
  }
};

const submit = () => {
  if (!capturedImage.value || !location.value) {
    message.error('សូមថតរូប និងអនុញ្ញាតឱ្យយកទីតាំងសិន');
    return;
  }
  form.post(route('events.register-external', props.event.qr_token), {
    onSuccess: () => {
      message.success('ចុះឈ្មោះជោគជ័យ');
    },
  });
};
</script>

<style scoped>
.registration-portal {
  min-height: 100vh;
  position: relative;
  background: #0f172a;
  font-family: 'Inter', 'Kantumruy Pro', sans-serif;
  overflow-x: hidden;
}

.vibrant-bg {
  position: fixed;
  top: -10%;
  right: -10%;
  width: 60%;
  height: 60%;
  background: radial-gradient(circle, rgba(249, 115, 22, 0.15) 0%, rgba(249, 115, 22, 0) 70%);
  z-index: 0;
  filter: blur(80px);
}

.glass-container {
  position: relative;
  z-index: 1;
}

.event-icon .icon-placeholder {
  font-size: 50px;
  background: rgba(255, 255, 255, 0.05);
  width: 90px;
  height: 90px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 28px;
  margin: 0 auto;
  border: 1px solid rgba(255, 255, 255, 0.1);
}

.portal-title {
  color: white;
  font-size: 28px;
  font-weight: 800;
  margin-bottom: 4px;
}

.portal-desc {
  color: #f97316;
  font-size: 16px;
  font-weight: 600;
  letter-spacing: 1px;
}

.divider {
  width: 40px;
  height: 4px;
  background: #f97316;
  margin: 15px auto;
  border-radius: 2px;
}

.glass-card {
  background: rgba(255, 255, 255, 0.03) !important;
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  border: 1px solid rgba(255, 255, 255, 0.1) !important;
  border-radius: 24px !important;
  box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.5) !important;
}

:deep(.ant-form-item-label > label) {
  color: rgba(255, 255, 255, 0.7) !important;
  font-size: 13px;
}

.custom-input, :deep(.ant-select-selector) {
  background: rgba(255, 255, 255, 0.05) !important;
  border: 1px solid rgba(255, 255, 255, 0.1) !important;
  color: white !important;
  border-radius: 12px !important;
  padding: 8px 16px !important;
}

.submit-btn {
  height: 54px !important;
  background: linear-gradient(135deg, #f97316 0%, #ea580c 100%) !important;
  border: none !important;
  border-radius: 14px !important;
  font-size: 16px !important;
  font-weight: 700 !important;
  box-shadow: 0 8px 16px rgba(249, 115, 22, 0.2) !important;
}

.submit-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 12px 20px rgba(249, 115, 22, 0.3) !important;
}

.capture-btn {
  background: #ef4444 !important;
  border: 4px solid white !important;
  box-shadow: 0 0 20px rgba(239, 68, 68, 0.5) !important;
}

.retake-btn {
  background: rgba(255, 255, 255, 0.2) !important;
  backdrop-filter: blur(10px);
  border: 1px solid rgba(255, 255, 255, 0.3) !important;
  color: white !important;
}

.camera-container video, .camera-container img {
  border-radius: 16px;
}

::placeholder {
  color: rgba(255, 255, 255, 0.2) !important;
}
</style>






