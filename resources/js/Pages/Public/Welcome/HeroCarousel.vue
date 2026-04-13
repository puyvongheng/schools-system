<template>
    <section class="hero-wrapper">
        <!-- 1. Background Carousel with Ken Burns Effect -->
        <div class="carousel-container">
            <a-carousel autoplay :autoplaySpeed="6000" effect="fade">
                <div v-for="(img, index) in images" :key="index">
                    <div class="hero-slide" :style="{ backgroundImage: `url(${img})` }"></div>
                </div>
            </a-carousel>
        </div>

        <!-- 2. Clean Gradient Overlay -->
        <div class="overlay-gradient"></div>

        <!-- 3. Content -->
        <div class="content-layer container d-flex align-items-center justify-content-center">
            <div class="text-center text-white" style="max-width: 900px;">

                <!-- Animated Badge -->
                <div data-aos="fade-down" data-aos-duration="1000">
                    <span class="admission-badge">
                        {{ t('admission_2025') }}
                    </span>
                </div>

                <!-- Main Title -->
                <h1 class="main-title my-4" data-aos="fade-up" data-aos-delay="200">
                    {{ t('welcome_to') }} <br />
                    <span class="gold-gradient">{{ t('nmu') }}</span>
                </h1>

                <!-- Subtitle -->
                <p class="sub-title mb-5" data-aos="fade-up" data-aos-delay="400">
                    National Meanchey University (NMU) <br class="d-md-none" />
                    <span class="opacity-75">{{ t('building_future') }}</span>
                </p>

                <!-- Date Info -->
                <!-- <div class="date-info mb-5" data-aos="fade-up" data-aos-delay="500">
                    <span class="date-icon">📅</span> ចូលរៀនលើកទី១: <strong>២៧ តុលា ២០២៥</strong>
                </div> -->

                <!-- Buttons -->
                <div class="d-flex justify-content-center gap-3" data-aos="zoom-in" data-aos-delay="600">
                    <button class="btn-primary-custom" @click="goRegister">
                        {{ t('register_now') }}
                        <span class="arrow">→</span>
                    </button>
                    <button class="btn-outline-custom">
                        {{ t('learn_more') }}
                    </button>
                </div>
            </div>
        </div>
    </section>
</template>

<script setup>
    import { onMounted } from "vue";
    import { router } from "@inertiajs/vue3";
    import { Carousel as ACarousel } from "ant-design-vue";
    import AOS from "aos";
    import "aos/dist/aos.css";
    import { useI18n } from 'vue-i18n';

    const { t } = useI18n();

    const images = [
        "https://images.unsplash.com/photo-1562774053-701939374585?q=80&w=1986&auto=format&fit=crop",
        "https://images.unsplash.com/photo-1523050854058-8df90110c9f1?q=80&w=2070&auto=format&fit=crop",
        "https://images.unsplash.com/photo-1498243691581-b145c3f54a5a?q=80&w=2070&auto=format&fit=crop",
    ];

    const goRegister = () => {
        router.visit("/public-register");
    };

    onMounted(() => {
        AOS.init({
            once: true,
            offset: 50,
        });
    });
</script>

<style scoped>

    /* --- 1. Layout --- */
    .hero-wrapper {
        position: relative;
        height: 100vh;
        width: 100%;
        overflow: hidden;
        background: #000;
    }

    .carousel-container {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 1;
    }

    /* Ken Burns Effect */
    .hero-slide {
        width: 100%;
        height: 100vh;
        background-size: cover;
        background-position: center;
        animation: kenBurns 15s infinite alternate;
    }

    @keyframes kenBurns {
        0% {
            transform: scale(1);
        }

        100% {
            transform: scale(1.15);
        }
    }

    /* --- 2. Overlay --- */
    .overlay-gradient {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 2;
        background: linear-gradient(to bottom,
                rgba(211, 211, 211, 0.2) 0%,
                rgba(159, 159, 159, 0.4) 50%,
                rgba(255, 178, 11, 0.378) 100%);
    }

    .content-layer {
        position: relative;
        z-index: 3;
        height: 100%;
        padding-top: 5rem;
    }

    /* --- 3. Typography --- */
    .main-title {
        font-family: 'Moul', serif;
        font-size: 3.5rem;
        line-height: 1.4;
        font-weight: 400;
        text-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
    }

    .gold-gradient {
        background: linear-gradient(90deg, #fff 0%, #ffc107 50%, #fff 100%);
        background-size: 200% auto;
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
        animation: shine 5s linear infinite;
    }

    @keyframes shine {
        to {
            background-position: 200% center;
        }
    }

    .sub-title {
        font-family: 'Kantumruy Pro', sans-serif;
        font-size: 1.25rem;
        letter-spacing: 1px;
    }

    .admission-badge {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        padding: 8px 24px;
        border-radius: 50px;
        color: #ffc107;
        text-transform: uppercase;
        font-size: 0.8rem;
        letter-spacing: 2px;
    }

    .date-info {
        font-family: 'Kantumruy Pro', sans-serif;
        background: rgba(0, 0, 0, 0.3);
        display: inline-block;
        padding: 10px 20px;
        border-radius: 8px;
        font-size: 1.1rem;
        border-left: 3px solid #ffc107;
    }

    /* --- 4. Buttons --- */
    .btn-primary-custom {
        background: #007bff;
        color: white;
        border: none;
        padding: 14px 40px;
        font-size: 1rem;
        font-family: 'Kantumruy Pro', sans-serif;
        border-radius: 50px;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .btn-primary-custom:hover {
        background: #0056b3;
        transform: translateY(-3px);
        box-shadow: 0 10px 20px rgba(0, 123, 255, 0.4);
    }

    .btn-primary-custom .arrow {
        transition: transform 0.3s ease;
    }

    .btn-primary-custom:hover .arrow {
        transform: translateX(5px);
    }

    .btn-outline-custom {
        background: transparent;
        color: white;
        border: 1px solid rgba(255, 255, 255, 0.5);
        padding: 14px 30px;
        font-family: 'Kantumruy Pro', sans-serif;
        border-radius: 50px;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .btn-outline-custom:hover {
        background: white;
        color: black;
        border-color: white;
    }

    /* --- Responsive --- */
    @media (max-width: 768px) {
        .main-title {
            font-size: 1.8rem;
        }

        .sub-title {
            font-size: 1rem;
        }

        .btn-primary-custom,
        .btn-outline-custom {
            width: 100%;
            justify-content: center;
        }

        .d-flex.gap-3 {
            flex-direction: column;
            width: 100%;
            padding: 0 20px;
        }
    }
</style>