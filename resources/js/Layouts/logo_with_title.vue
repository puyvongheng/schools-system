<template>
    <a class="brand-link d-flex align-items-center">
        <!-- Avatar -->
        <a-avatar :size="40"
        :src="'/img/logo/logo.png'"
             alt="User Avatar" class="brand-avatar" />
        <!-- Site Name -->
        <span class="brand-text ms-2">MySite</span>
    </a>
</template>

<style scoped>
    .brand-link {
        display: flex;
        margin: 0;
        padding: 0;
        align-items: center;
        text-decoration: none;
        transition: transform 0.2s;
    }

    .brand-link:hover {
        transform: scale(1.05);
        /* Slight zoom on hover */
    }

    /* Avatar Styling */
    .brand-avatar {
        border: 2px solid #fff;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
        border-radius: 50%;
        transition: all 0.3s;
    }

    .brand-avatar:hover {
        transform: rotate(10deg);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
    }

    /* Gradient Text for Site Name */
    .brand-text {
        font-weight: 700;
        font-size: 1.2rem;
        background: linear-gradient(135deg, #6D6D6DFF, #eeeeee);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        transition: all 0.3s;
    }
    .brand-text:hover {
        letter-spacing: 1px;
    }
</style>
