<template>
    <div
        class="drawer-brand-container"
        :class="{ collapsed }"
    >
        <!-- Logo -->
        <div class="drawer-logo-ring shadow-sm">
            <img
                src="/img/logo/logo.png"
                alt="Logo"
                class="logo-img"
            />
        </div>

        <!-- Text -->
        <Transition name="fade">
            <div
                v-if="!collapsed"
                class="drawer-text"
            >
                <a-typography-text
                    class="drawer-brand-km fw-bold"
                >
                    {{ $t('nmu') }}
                </a-typography-text>

                <a-typography-text
                    type="secondary"
                    class="drawer-brand-en"
                >
                    National Meanchey University
                </a-typography-text>
            </div>
        </Transition>
    </div>
</template>

<script setup>
defineProps({
    collapsed: {
        type: Boolean,
        default: false,
    },
});
</script>

<style scoped>
.drawer-brand-container {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 12px;
    overflow: hidden;
    transition: all 0.3s ease;
}

/* collapsed mode */
.drawer-brand-container.collapsed {
    justify-content: center;
}

/* logo */
.drawer-logo-ring {
    width: 48px;
    height: 48px;
    min-width: 48px;
    border-radius: 14px;
    background: white;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid rgba(0,0,0,0.05);
    transition: all 0.3s ease;
}

.logo-img {
    width: 34px;
    height: auto;
    object-fit: contain;
}

/* text wrapper */
.drawer-text {
    min-width: 0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

/* khmer title */
.drawer-brand-km {
    font-size: 13px;
    line-height: 1.2;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* english title */
.drawer-brand-en {
    font-size: 9px;
    font-weight: 600;
    letter-spacing: 0.4px;
    text-transform: uppercase;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    opacity: 0.75;
}

/* animation */
.fade-enter-active,
.fade-leave-active {
    transition: all 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
    transform: translateX(-8px);
}

/* mobile */
@media (max-width: 768px) {

    .drawer-brand-container {
        gap: 10px;
    }

    .drawer-logo-ring {
        width: 40px;
        height: 40px;
        min-width: 40px;
        border-radius: 12px;
    }

    .logo-img {
        width: 26px;
    }

    .drawer-brand-km {
        font-size: 11px;
    }

    .drawer-brand-en {
        font-size: 8px;
    }
}
</style>





