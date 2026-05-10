<template>
    <a-card style="border: none; margin: 0; border-radius: 0;">
        <section class="partners-section py-5 ">
            <div class="container text-center">
                <h2 class="mb-4" data-aos="fade-up">
                    🌍 ក្រុមហ៊ុន និងសាកលវិទ្យាល័យដៃគូអន្តរជាតិរបស់យើង
                </h2>

                <!-- 🔁 ROW 1: Left → Right -->
                <div class="partners-marquee" data-aos="fade-up" data-aos-delay="100">
                    <div class="marquee-inner scroll-left d-flex align-items-center">
                        <a-tooltip v-for="(p, i) in partnersRow1" :key="i" :title="p.name" placement="top">
                            <div class="partner-wrapper">
                                <img :src="p.logo" class="partner-logo mx-4" :alt="p.name" />
                            </div>
                        </a-tooltip>
                        <!-- Duplicate -->
                        <a-tooltip v-for="(p, i) in partnersRow1" :key="'dup1-' + i" :title="p.name" placement="top">
                            <div class="partner-wrapper">
                                <img :src="p.logo" class="partner-logo mx-4" :alt="p.name" />
                            </div>
                        </a-tooltip>
                    </div>
                </div>

                <!-- 🔁 ROW 2: Right → Left -->
                <div class="partners-marquee mt-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="marquee-inner scroll-right d-flex align-items-center">
                        <a-tooltip v-for="(p, i) in partnersRow2" :key="i" :title="p.name" placement="top">
                            <div class="partner-wrapper">
                                <img :src="p.logo" class="partner-logo mx-4" :alt="p.name" />
                            </div>
                        </a-tooltip>
                        <!-- Duplicate -->
                        <a-tooltip v-for="(p, i) in partnersRow2" :key="'dup2-' + i" :title="p.name" placement="top">
                            <div class="partner-wrapper">
                                <img :src="p.logo" class="partner-logo mx-4" :alt="p.name" />
                            </div>
                        </a-tooltip>
                    </div>
                </div>
            </div>
        </section>
    </a-card>
</template>

<script setup>
    import { onMounted } from "vue"
    import AOS from "aos"
    import "aos/dist/aos.css"
    import { Tooltip as ATooltip } from "ant-design-vue"

    const partnersRow1 = [
        { name: "Facebook", logo: "https://upload.wikimedia.org/wikipedia/commons/d/d5/Logo_of_Facebook.svg" },
        { name: "Google", logo: "https://upload.wikimedia.org/wikipedia/commons/5/51/Google.png" },
        { name: "Apple", logo: "https://upload.wikimedia.org/wikipedia/commons/a/ab/Apple-logo.png" },
        { name: "Microsoft", logo: "https://upload.wikimedia.org/wikipedia/commons/4/44/Microsoft_logo.svg" },
    ]

    const partnersRow2 = [
        { name: "Netflix", logo: "https://upload.wikimedia.org/wikipedia/commons/0/08/Netflix_2015_logo.svg" },
        { name: "Amazon", logo: "https://upload.wikimedia.org/wikipedia/commons/a/a9/Amazon_logo.svg" },
        { name: "Adobe", logo: "https://upload.wikimedia.org/wikipedia/commons/a/af/Adobe_Systems_logo_and_wordmark.svg" },
        { name: "Intel", logo: "https://upload.wikimedia.org/wikipedia/commons/c/c9/Intel-logo.svg" },
    ]

    onMounted(() => {
        AOS.init({
            duration: 1000,
            once: false,
        })
    })
</script>

<style scoped>
    .partners-section {
        overflow: hidden;
        position: relative;
    }

    /* 🔁 Marquee Wrapper */
    .partners-marquee {
        overflow: hidden;
        white-space: nowrap;
        width: 100%;
        position: relative;
    }

    /* 🔄 Inner Animation (two directions) */
    .marquee-inner {
        display: inline-flex;
        width: max-content;
        will-change: transform;
    }

    .scroll-left {
        animation: scroll-left 25s linear infinite;
    }

    .scroll-right {
        animation: scroll-right 25s linear infinite;
    }

    /* ✋ Hover Pause */
    .partners-marquee:hover .marquee-inner {
        animation-play-state: paused;
    }

    /* 🖼️ Logo Style */
    .partner-wrapper {
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.4s ease, filter 0.3s ease;
    }

    .partner-logo {
        height: 60px;
        filter: grayscale(100%) brightness(0.9);
        transition: filter 0.3s ease, transform 0.4s ease;
    }

    .partner-wrapper:hover .partner-logo {
        filter: none;
        transform: scale(1.1);
    }

    /* 🌀 Animation Keyframes */
    @keyframes scroll-left {
        0% {
            transform: translateX(0);
        }

        100% {
            transform: translateX(-50%);
        }
    }

    @keyframes scroll-right {
        0% {
            transform: translateX(-50%);
        }

        100% {
            transform: translateX(0);
        }
    }

    /* 🧊 Responsive */
    @media (max-width: 768px) {
        .partner-logo {
            height: 45px;
        }

        .partners-marquee {
            margin-bottom: 1rem;
        }
    }
</style>






