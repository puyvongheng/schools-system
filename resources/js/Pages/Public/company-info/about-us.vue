<template>
    <Head :title="`Puyvong Heng - Full Stack Developer`">
        <!-- Meta Description -->
        <meta name="description"
            content="Puyvong Heng | Full Stack Developer • Laravel • Vue • Flutter • Python automation. Build high-quality web and mobile applications.">
        <meta name="robots" content="index, follow">

        <!-- Canonical URL -->
        <link rel="canonical" :href="url">

        <!-- Open Graph -->
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="Puyvong Heng Portfolio">
        <meta property="og:url" :content="url">
        <meta property="og:title" content="Puyvong Heng - Full Stack Developer">
        <meta property="og:description"
            content="Puyvong Heng | Full Stack Developer • Laravel • Vue • Flutter • Python automation. Build high-quality web and mobile applications.">
        <meta property="og:image" content="https://example.com/img/profile.jpg">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">

        <!-- Twitter -->
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Puyvong Heng - Full Stack Developer">
        <meta name="twitter:description"
            content="Puyvong Heng | Full Stack Developer • Laravel • Vue • Flutter • Python automation. Build high-quality web and mobile applications.">
        <meta name="twitter:image" content="https://example.com/img/profile.jpg">

    </Head>

    <div class="container py-5">






        <!-- Section: Profile Header -->
        <div class="text-center mb-5">
            <img src="data:image/jpeg;base64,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"
                alt="profile" class="rounded-circle mb-3 border shadow" width="150" height="150" />

            <h1 class="fw-bold">Puyvong Heng</h1>
            <p class="text-muted fs-5">Full Stack Developer • Laravel • Vue • Flutter</p>
        </div>

        <!-- Section: About Me -->
        <div class="card border-0 mb-4" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
            <div class="card-body">
                <h3 class="fw-bold mb-3">About Me</h3>

                <p class="text-secondary fs-5">
                    Hi, my name is <strong>Puyvong Heng</strong>. I am a passionate developer who loves
                    building full-stack applications using Laravel, Vue.js, Flutter, Flask, Angular
                    and Python automation. I enjoy solving problems, creating useful tools, and exploring
                    new technologies such as AI, automation, and mobile applications.
                </p>

                <p class="text-secondary fs-5">
                    I continuously improve my skills by working on real projects, both personal and business.
                    My goal is to create high-quality software that is fast, reliable, and easy to use.
                </p>
            </div>
        </div>

        <!-- Section: Skills -->
        <div class="card border-0 mb-4" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
            <div class="card-body">
                <h3 class="fw-bold mb-3">My Skills</h3>

                <ul class="list-group">
                    <li class="list-group-item" :style="{ borderTopLeftRadius: token.borderRadius + 'px', borderTopRightRadius: token.borderRadius + 'px' }">✔ Laravel / PHP</li>
                    <li class="list-group-item">✔ Vue.js / Inertia</li>
                    <li class="list-group-item">✔ Flutter Mobile Development</li>
                    <li class="list-group-item">✔ Flask / Python Backend</li>
                    <li class="list-group-item">✔ MySQL / Database Design</li>
                    <li class="list-group-item">✔ API Development</li>
                    <li class="list-group-item" :style="{ borderBottomLeftRadius: token.borderRadius + 'px', borderBottomRightRadius: token.borderRadius + 'px' }">✔ Automation & Playwright</li>
                </ul>
            </div>
        </div>

        <!-- Section: Mission -->
        <div class="card border-0 mb-4" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
            <div class="card-body">
                <h3 class="fw-bold mb-3">My Mission</h3>

                <p class="fs-5 text-secondary">
                    My mission is to build modern web and mobile applications that deliver the best user experience.
                </p>

                <p class="fs-5 text-secondary">
                    I focus on:
                </p>

                <ul class="fs-5 text-secondary">
                    <li>✔ Clean and scalable code</li>
                    <li>✔ Speed and optimization</li>
                    <li>✔ User-friendly interface</li>
                    <li>✔ Strong security and performance</li>
                </ul>
            </div>
        </div>

        <!-- Section: Contact -->
        <div class="card border-0" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
            <div class="card-body">
                <h3 class="fw-bold mb-3">Contact Information</h3>

                <p class="fs-5 text-secondary mb-1">
                    📧 Email: <strong>puyvong.heng@example.com</strong>
                </p>

                <p class="fs-5 text-secondary mb-1">
                    📱 Phone: <strong>+855 XX XXX XXX</strong>
                </p>

                <p class="fs-5 text-secondary">
                    📍 Location: <strong>Cambodia</strong>
                </p>
            </div>
        </div>

    </div>
</template>

<script setup>
    import { Head } from '@inertiajs/vue3'
    import { theme } from 'ant-design-vue'

    const { useToken } = theme
    const { token } = useToken()
</script>







