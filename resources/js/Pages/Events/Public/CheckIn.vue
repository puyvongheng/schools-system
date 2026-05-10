<template>
  <div class="check-in-portal min-vh-100 d-flex align-items-center py-5">
    <div class="vibrant-bg"></div>
    <div class="container position-relative z-1">
      <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-5">
          
          <div class="text-center mb-4">
            <div v-if="event.thumbnail_path" class="thumbnail-wrapper mb-4 overflow-hidden rounded-4 shadow-lg border border-white border-opacity-10 mx-auto" style="max-width: 300px;">
              <img :src="'/storage/' + event.thumbnail_path" class="w-100 h-auto" style="max-height: 200px; object-fit: cover;" />
            </div>
            <div v-else class="event-icon mb-4">
              <div class="icon-placeholder rounded-4 d-flex align-items-center justify-content-center mx-auto" style="width: 80px; height: 80px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); font-size: 40px;">
                📅
              </div>
            </div>
            
            <h5 class="text-primary-emphasis fw-black text-uppercase tracking-widest mb-1">បញ្ជាក់ការចូលរួម</h5>
            <h2 class="text-white fw-bold mb-3">{{ event.title }}</h2>

            <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
              <a-tag color="blue" class="border-0 rounded-pill px-3">
                <CalendarOutlined /> {{ dayjs(event.start_time).format('DD-MM-YYYY') }}
              </a-tag>
              <a-tag color="purple" class="border-0 rounded-pill px-3">
                <ClockCircleOutlined /> {{ dayjs(event.start_time).format('HH:mm') }}
              </a-tag>
            </div>

            <div v-if="event.attachment_path" class="mb-4">
               <a :href="'/storage/' + event.attachment_path" target="_blank" class="text-decoration-none">
                <a-button type="primary" ghost class="rounded-pill border-white border-opacity-25 text-white">
                  <FilePdfFilled /> ឯកសារកម្មវិធី (Program Document)
                </a-button>
              </a>
            </div>
          </div>

          <a-card class="glass-card border-0 rounded-5 shadow-lg overflow-hidden p-3 p-md-4">
            <div class="card-body p-0">
              <!-- Camera Section -->
              <div class="camera-wrapper position-relative rounded-4 overflow-hidden border border-white border-opacity-10 mb-4" style="background: #000;">
                <video v-show="!capturedImage" ref="video" autoplay playsinline class="w-100" style="height: 300px; object-fit: cover;"></video>
                <img v-if="capturedImage" :src="capturedImage" class="w-100" style="height: 300px; object-fit: cover;" />
                
                <div class="position-absolute bottom-0 start-0 end-0 p-3 d-flex justify-content-center gap-3 bg-dark bg-opacity-25">
                  <a-button v-if="!capturedImage" type="primary" shape="circle" size="large" @click="takePhoto" class="btn-capture">
                    <CameraFilled />
                  </a-button>
                  <a-button v-else type="default" shape="circle" size="large" @click="retakePhoto" class="btn-retake">
                    <ReloadOutlined />
                  </a-button>
                </div>
              </div>

              <!-- Location & Info Section -->
              <div class="row g-3 mb-4">
                <div class="col-12">
                  <div class="p-3 rounded-4 bg-white bg-opacity-5 border border-white border-opacity-10 d-flex align-items-center gap-3">
                    <div class="p-2 rounded-3" style="background: rgba(13, 110, 253, 0.2);">
                      <EnvironmentFilled class="text-primary" />
                    </div>
                    <div class="overflow-hidden">
                      <label class="text-white text-opacity-25 fw-bold text-uppercase d-block" style="font-size: 9px; letter-spacing: 1px;">ទីតាំងបច្ចុប្បន្ន (Your Location)</label>
                      <span v-if="location" class="text-white small font-monospace d-block text-truncate">{{ location.lat.toFixed(6) }}, {{ location.lng.toFixed(6) }}</span>
                      <span v-else class="text-warning small fst-italic d-block">កំពុងស្វែងរកទីតាំង...</span>
                    </div>
                  </div>
                </div>
              </div>

              <a-button 
                type="primary" 
                block 
                size="large"
                :loading="form.processing"
                :disabled="!capturedImage || !location"
                class="btn-submit py-3 h-auto rounded-4 fw-bold fs-5 shadow"
                @click="submit"
              >
                {{ participant ? 'ចាកចេញ (Check-out Now)' : 'ចូលរួម (Check-in Now)' }}
              </a-button>
            </div>
          </a-card>

          <div class="text-center mt-4">
            <p class="text-white text-opacity-25 small mb-0">
              <InfoCircleFilled class="me-1" /> តម្រូវឱ្យមានការអនុញ្ញាតប្រើប្រាស់ Camera និង Location។
            </p>
          </div>
        </div>
      </div>
    </div>
    <canvas ref="canvas" v-show="false"></canvas>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { 
  CameraFilled, 
  EnvironmentFilled, 
  ReloadOutlined, 
  FilePdfFilled, 
  CalendarOutlined, 
  ClockCircleOutlined,
  InfoCircleFilled
} from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import dayjs from 'dayjs';

const props = defineProps({
  event: Object,
  participant: Object,
  user: Object
});

const video = ref(null);
const canvas = ref(null);
const capturedImage = ref(null);
const location = ref(null);
const stream = ref(null);

const form = useForm({
  photo: null,
  latitude: null,
  longitude: null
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
    if (video.value) {
      video.value.srcObject = stream.value;
    }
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
  } else {
    message.error('កម្មវិធីរុករករបស់អ្នកមិនគាំទ្រ Geolocation ទេ។');
  }
};

const submit = () => {
  form.post(route('events.process-check-in', props.event.qr_token), {
    onSuccess: () => {
      message.success('ប្រតិបត្តិការជោគជ័យ');
    },
  });
};
</script>

<style scoped>
.check-in-portal {
  background-color: #0f172a;
  background-image: 
    radial-gradient(at 0% 0%, hsla(253,16%,7%,1) 0, transparent 50%), 
    radial-gradient(at 50% 0%, hsla(225,39%,30%,1) 0, transparent 50%), 
    radial-gradient(at 100% 0%, hsla(339,49%,30%,1) 0, transparent 50%);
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
  background: radial-gradient(circle at 50% 50%, rgba(99, 102, 241, 0.1) 0%, transparent 60%);
  pointer-events: none;
}

.glass-card {
  background: rgba(255, 255, 255, 0.03) !important;
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border: 1px solid rgba(255, 255, 255, 0.1) !important;
}

.btn-submit {
  background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%) !important;
  border: none !important;
}

.btn-capture {
  background: #ef4444 !important;
  border: 4px solid white !important;
  box-shadow: 0 0 20px rgba(239, 68, 68, 0.4) !important;
}

.btn-retake {
  background: rgba(255, 255, 255, 0.1) !important;
  color: white !important;
  border: 1px solid rgba(255, 255, 255, 0.2) !important;
}

.tracking-widest {
  letter-spacing: 0.2em;
}

.fw-black {
  font-weight: 900;
}
</style>






