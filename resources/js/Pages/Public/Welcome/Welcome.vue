<template>
    <Head :title="`សាកលវិទ្យាល័យជាតិមានជ័យ | National Meanchey University`"></Head>




    <Master>
        <div class="welcome-container" :style="{ background: token.colorBgLayout }">
            <!-- Dynamic Background elements -->
            <div class="glow-orb orb-1" :style="{ background: isDarkMode ? 'rgba(59, 130, 246, 0.08)' : 'rgba(59, 130, 246, 0.15)' }"></div>
            <div class="glow-orb orb-2" :style="{ background: isDarkMode ? 'rgba(139, 92, 246, 0.06)' : 'rgba(139, 92, 246, 0.1)' }"></div>

            <!-- Full-width Carousel Hero -->
            <section class="hero-wrapper">
                <HeroCarousel />
            </section>

            <!-- Features Section -->
            <FeaturesSection />

            <!-- News & Updates Section (using your new modular components) -->
            <NewsSection :posts="posts" />

            <!-- Stats Banner -->
            <Banner />
        </div>
        

   

        <div v-if="user" class="p-4 bg-white rounded-lg shadow-sm border border-gray-200">
    <div class="flex items-center space-x-4">
      <img v-if="user.photo_url" :src="user.photo_url" class="w-12 h-12 rounded-full border-2 border-blue-500">
      
          <pre>
        {{user}}
    </pre>
      <div>
        <h3 class="font-bold text-gray-800">{{ user.first_name }} {{ user.last_name }}</h3>
        <p class="text-sm text-gray-500">ID: {{ user.id }}</p>
        <p v-if="user.username" class="text-xs text-blue-600 font-medium">@{{ user.username }}</p>
      </div>
    </div>
    <p v-if="phoneNumber" class="text-sm text-green-600 font-bold">
                Phone: {{ phoneNumber }}
            </p>



    <button @click="requestPhone" class="mt-4 px-4 py-2 bg-blue-600 text-white rounded text-sm w-full">
      Share My Phone Number
    </button>
  </div>
  
  <div v-else class="p-4 text-gray-400">
    កំពុងរង់ចាំទិន្នន័យពី Telegram...
  </div>



        <!-- Standard Footer -->
        <Footer />
    </Master>
</template>

<script setup>



import { Head } from '@inertiajs/vue3'
import Master from '@/Layouts/Public/Master.vue'
import HeroCarousel from './HeroCarousel.vue'
import FeaturesSection from './FeaturesSection.vue'
import NewsSection from './NewsSection.vue'
import Banner from '@/Pages/Ecommerce/Public/Banner.vue'
import Footer from '@/Layouts/Footer.vue'
import { theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'
import { onMounted,ref } from 'vue';



const user = ref(window.telegramUser || null);
const phoneNumber = ref(null); // បង្កើត variable ថ្មីសម្រាប់ទុកលេខទូរស័ព្ទ

onMounted(() => {
    if (window.telegramUser) {
        user.value = window.telegramUser;
        // ២. ស្ដាប់ Event នៅពេល User ចុច Share Contact
        tg.onEvent('contactRequested', (eventPayload) => {
            if (eventPayload.status === 'sent') {
                // ទិន្នន័យលេខទូរស័ព្ទស្ថិតនៅក្នុង response
                phoneNumber.value = eventPayload.response.contact.phone_number;
                alert("លេខទូរស័ព្ទរបស់អ្នកគឺ: " + phoneNumber.value);
            } else {
                alert("ការចែករំលែកត្រូវបានបដិសេធ");
            }
        });


    }


});

const requestPhone = () => {
    if (window.Telegram && window.Telegram.WebApp) {
        window.Telegram.WebApp.requestContact();
    }
};



const { useToken } = theme
const { token } = useToken()

defineProps({
    posts: {
        type: Array,
        default: () => []
    }
})
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&display=swap');

.welcome-container {
    overflow: hidden;
    position: relative;
    font-family: 'Kantumruy Pro', sans-serif;
}

/* Dynamic background orbs */
.glow-orb {
    position: absolute;
    border-radius: 50%;
    filter: blur(100px);
    z-index: 0;
    pointer-events: none;
}
.orb-1 { width: 500px; height: 500px; top: -100px; right: -100px; opacity: 0.6; }
.orb-2 { width: 400px; height: 400px; bottom: 20%; left: -100px; opacity: 0.5; }

.hero-wrapper {
    padding: 0;
    width: 100%;
}

section {
    position: relative;
    z-index: 1;
}
</style>