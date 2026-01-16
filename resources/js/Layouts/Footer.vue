<template>
    
    <a-layout>
    <footer class="modern-footer pt-5">
        <div class="container">
            <div class="row g-4 justify-content-between">

                <!-- 1. Brand / About -->
                <div class="col-lg-4 col-md-12 mb-4">
                    <h5 class="footer-title">សាកលវិទ្យាល័យជាតិមានជ័យ</h5>
                    <p class="footer-desc mt-3">
                        National Meanchey University (NMU) is dedicated to excellence in education,
                        research, and innovation for the development of Cambodia.
                    </p>
                    <div class="contact-info mt-4">
                        <div class="d-flex align-items-center mb-2">
                            <EnvironmentOutlined class="icon-gold me-2" />
                            <span>Serei Saophoan, Banteay Meanchey</span>
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <PhoneOutlined class="icon-gold me-2" />
                            <span>+855 12 345 678</span>
                        </div>
                        <div class="d-flex align-items-center">
                            <MailOutlined class="icon-gold me-2" />
                            <span>info@nmu.edu.kh</span>
                        </div>
                    </div>
                </div>

                <!-- 2. Quick Links -->
                <div class="col-lg-2 col-md-4 col-6 mb-4">
                    <h6 class="footer-heading">អំពីសាកលវិទ្យាល័យ</h6>
                    <ul class="list-unstyled footer-links">
                        <li><a href="#">ប្រវត្តិសង្ខេប</a></li>
                        <li><a href="#">ទស្សនវិស័យ & បេសកកម្ម</a></li>
                        <li><a href="#">រចនាសម្ព័ន្ធ</a></li>
                        <li><a href="#">ដៃគូសហប្រតិបត្តិការ</a></li>
                    </ul>
                </div>

                <!-- 3. Student Services -->
                <div class="col-lg-2 col-md-4 col-6 mb-4">
                    <h6 class="footer-heading">សម្រាប់និស្សិត</h6>
                    <ul class="list-unstyled footer-links">
                        <li><a href="#">ចុះឈ្មោះចូលរៀន</a></li>
                        <li><a href="#">អាហារូបករណ៍</a></li>
                        <li><a href="#">បណ្ណាល័យ</a></li>
                        <li><a href="#">សេវាស្នាក់នៅ</a></li>
                    </ul>
                </div>


                <!-- 4. App & Social -->
                <div class="col-lg-3 col-md-4 mb-4">
                    <h6 class="footer-heading">ទាញយកកម្មវិធី</h6>
                    <p class=" small mb-3">Get access to NMU Portal anywhere</p>


                    <div class="app-buttons d-flex flex-column gap-2 mb-4">

                        <a-button class="btn-app-store">
                            <AppleFilled class="app-icon" />
                            <div class="text-start">
                                <small>Download on the</small>
                                <span>App Store</span>
                            </div>
                        </a-button>
                        <a-button class="btn-app-store">
                            <AndroidFilled class="app-icon" />
                            <div class="text-start">
                                <small>Get it on</small>
                                <span>Google Play</span>
                            </div>
                        </a-button>



                      <a-button class="btn-app-store" :disabled="installing" @click="installApp">
                            <AndroidFilled class="app-icon" :class="{ spinning: installing }" />
                            <div class="text-start">
                                <small v-if="!installing">Download for </small>
                                <small v-else>Installing…</small>
                                <span>{{ installing ? 'Please wait' : 'PWA' }}</span>
                            </div>
                        </a-button>




                    </div>

                    <h6 class="footer-heading mb-3">បណ្តាញសង្គម</h6>
                    <div class="social-links">
                        <a href="#" class="social-btn facebook">
                            <FacebookFilled />
                        </a>
                        <a href="#" class="social-btn telegram">
                            <SendOutlined />
                        </a>
                        <a href="#" class="social-btn youtube">
                            <YoutubeFilled />
                        </a>
                        <a href="#" class="social-btn linkedin">
                            <LinkedinFilled />
                        </a>
                    </div>
                </div>
            </div>

            <!-- Bottom Bar -->
            <div class="footer-bottom py-4 mt-4 border-top border-secondary-subtle">
                <div class="row align-items-center">
                    <div class="col-md-6 text-center text-md-start">
                        <p class="mb-0  small">
                            © 2025 National Meanchey University. All rights reserved.
                        </p>
                    </div>
                    <div class="col-md-6 text-center text-md-end mt-2 mt-md-0">
                        <ul class="list-inline mb-0 small">
                            <li class="list-inline-item"><a href="#" >Privacy Policy</a></li>
                            <li class="list-inline-item"><span>|</span></li>
                            <li class="list-inline-item"><a href="#">Terms of Use</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            
        </div>
    </footer>
    </a-layout>
</template>

<script setup>
    import {
        EnvironmentOutlined, PhoneOutlined, MailOutlined,
        AppleFilled, AndroidFilled,
        FacebookFilled, YoutubeFilled, LinkedinFilled, SendOutlined
    } from '@ant-design/icons-vue';


    import { ref } from 'vue'

    const installing = ref(false)

    const installApp = async () => {
        if (!window.installPWA) return

        installing.value = true

        try {
            await window.installPWA()
        } finally {
            installing.value = false
        }
    }

</script>

<style scoped>

    /* Base Footer Style */
    .modern-footer {
        /* background-color: #00000079; */
        /* Dark Navy/Black */
        /* color: #c5c6c7; */
        font-family: 'Kantumruy Pro', sans-serif;
        position: relative;
        overflow: hidden;
    }

    /* Typography */
    .footer-title {
        font-family: 'Moul', serif;
        /* color: #fff; */
        font-size: 1.1rem;
        margin-bottom: 1rem;
    }

    .footer-heading {
        /* color: #fff; */
        font-weight: 700;
        margin-bottom: 1.2rem;
        font-family: 'Kantumruy Pro', sans-serif;
        text-transform: uppercase;
        font-size: 0.95rem;
        letter-spacing: 0.5px;
    }

    .footer-desc {
        font-size: 0.9rem;
        line-height: 1.6;
        /* color: #8892b0; */
    }

    /* Links */
    .footer-links li {
        margin-bottom: 10px;
    }

    .footer-links a {
        text-decoration: none;
        /* color: #8892b0; */
        font-size: 0.95rem;
        transition: all 0.3s ease;
        display: inline-block;
    }

    .footer-links a:hover {
        color: #66fcf1;
        /* Cyan/Teal Highlight */
        transform: translateX(5px);
        /* Slide effect */
    }

    /* Contact Icons */
    /* .icon-gold {
        color: #66fcf1;
    } */

    /* App Buttons (Custom CSS instead of images) */
    .btn-app-store {
        /* background: rgba(255, 255, 255, 0.05); */
        /* border: 1px solid rgba(255, 255, 255, 0.1); */
        border-radius: 8px;

        
        padding: 8px 16px;
        display: flex;
        align-items: center;
        gap: 12px;
        color: white;
        cursor: pointer;
        transition: all 0.3s;
        width: fit-content;
        height: 46px;

    }

    .btn-app-store:hover {
        /* background: rgba(255, 255, 255, 0.15); */
        border-color: #66fcf1;
        transform: translateY(-2px);
    }

    .btn-app-store .app-icon {
        font-size: 24px;
        
    }

    .btn-app-store span {
        font-weight: 700;
        font-size: 14px;
        line-height: 1;
        display: block;
    }

    .btn-app-store small {
        font-size: 10px;
        display: block;
        margin-bottom: 2px;
    }

    /* Social Icons */
    .social-links {
        display: flex;
        gap: 12px;
    }

    .social-btn {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        /* background: rgba(255, 255, 255, 0.05); */
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 18px;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    .social-btn:hover {
        transform: scale(1.1);
    }

    .social-btn.facebook:hover {
        background: #1877f2;
    }

    .social-btn.telegram:hover {
        background: #0088cc;
    }

    .social-btn.youtube:hover {
        background: #ff0000;
    }

    .social-btn.linkedin:hover {
        background: #0077b5;
    }

    /* Bottom Bar */
    .footer-bottom {
        border-color: rgba(255, 255, 255, 0.05) !important;
    }

    .list-inline-item a:hover {
        color: #66fcf1 !important;
        text-decoration: underline;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .app-buttons {
            flex-direction: row;
            flex-wrap: wrap;
        }
    }
</style>