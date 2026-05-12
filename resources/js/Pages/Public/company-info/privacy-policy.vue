<template>
    <div class="container py-5">

        <!-- Page Header -->
        <div class="text-center mb-5">
            <h1 class="fw-bold">Privacy Policy</h1>
            <p class="text-secondary fs-5">Last updated: 2025</p>
        </div>

        <!-- Intro -->
        <div class="card mb-4 border-0" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
            <div class="card-body">
                <p class="fs-5 text-secondary">
                    This Privacy Policy explains how we collect, use, disclose, and protect your personal information
                    when you use our website, services, or interact with us. By accessing our platform, you agree
                    to the terms described in this Privacy Policy.
                </p>
            </div>
        </div>

        <!-- Section 1: Information We Collect -->
        <div class="card border-0 mb-4" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
            <div class="card-body">
                <h3 class="fw-bold mb-3">1. Information We Collect</h3>

                <p class="fs-5 text-secondary">We may collect the following types of information:</p>

                <ul class="fs-5 text-secondary">
                    <li>Personal information such as name, email, phone number.</li>
                    <li>Account information such as username, password.</li>
                    <li>Transaction and order information.</li>
                    <li>Usage data such as pages visited, interactions, and preferences.</li>
                    <li>Technical data such as IP address, browser type, device type.</li>
                </ul>
            </div>
        </div>

        <!-- Section 2: How We Use Your Information -->
        <div class="card border-0 mb-4" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
            <div class="card-body">
                <h3 class="fw-bold mb-3">2. How We Use Your Information</h3>

                <ul class="fs-5 text-secondary">
                    <li>To provide and improve our services.</li>
                    <li>To process your transactions.</li>
                    <li>To communicate with you regarding orders, updates, or support.</li>
                    <li>To enhance user experience and personalize content.</li>
                    <li>To ensure the security of our website.</li>
                    <li>To comply with legal obligations.</li>
                </ul>
            </div>
        </div>

        <!-- Section 3: Sharing Your Information -->
        <div class="card border-0 mb-4" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
            <div class="card-body">
                <h3 class="fw-bold mb-3">3. Sharing Your Information</h3>

                <p class="fs-5 text-secondary">
                    We do not sell your personal information. However, we may share your data with:
                </p>

                <ul class="fs-5 text-secondary">
                    <li>Service providers (payment, delivery, hosting, analytics).</li>
                    <li>Business partners you interact with through our platform.</li>
                    <li>Law enforcement or authorities when legally required.</li>
                    <li>Other parties with your consent.</li>
                </ul>
            </div>
        </div>

        <!-- Section 4: Data Security -->
        <div class="card border-0 mb-4" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
            <div class="card-body">
                <h3 class="fw-bold mb-3">4. Data Security</h3>

                <p class="fs-5 text-secondary">
                    We use industry-standard security measures to protect your information from unauthorized access,
                    alteration, or misuse. However, no method of transmission over the internet is 100% secure.
                </p>
            </div>
        </div>

        <!-- Section 5: Data Retention -->
        <div class="card border-0 mb-4" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
            <div class="card-body">
                <h3 class="fw-bold mb-3">5. Data Retention</h3>

                <p class="fs-5 text-secondary">
                    We retain your personal information only as long as necessary to fulfill the purposes
                    outlined in this Privacy Policy or to comply with legal obligations.
                </p>
            </div>
        </div>

        <!-- Section 6: Your Rights -->
        <div class="card border-0 mb-4" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
            <div class="card-body">
                <h3 class="fw-bold mb-3">6. Your Rights</h3>

                <p class="fs-5 text-secondary">
                    Depending on your region, you may have the right to:
                </p>

                <ul class="fs-5 text-secondary">
                    <li>Access or request a copy of your personal data.</li>
                    <li>Request correction or deletion of your information.</li>
                    <li>Withdraw consent where applicable.</li>
                    <li>Object to data processing for marketing.</li>
                </ul>
            </div>
        </div>

        <!-- Section 7: Cookies -->
        <div class="card border-0 mb-5" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
            <div class="card-body">
                <h3 class="fw-bold mb-3">7. Cookies</h3>

                <p class="fs-5 text-secondary">
                    We use cookies to improve user experience, enhance performance, and analyze website usage.
                    You may disable cookies through your browser settings, but this may affect functionality.
                </p>
            </div>
        </div>

        <!-- Section 8: Contact -->
        <div class="card border-0" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
            <div class="card-body">
                <h3 class="fw-bold mb-3">Contact Us</h3>

                <p class="fs-5 text-secondary">
                    If you have questions or concerns about this Privacy Policy, you may contact us:
                </p>

                <p class="fs-5 text-secondary mb-1">
                    📧 Email: <strong>support@example.com</strong>
                </p>

                <p class="fs-5 text-secondary">
                    📱 Phone: <strong>+855 XX XXX XXX</strong>
                </p>
            </div>
        </div>

    </div>
</template>

<script setup>
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()
</script>







