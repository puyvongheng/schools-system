<template>
    <div class="drawer-header-brand">
        <div class="drawer-logo-ring">
            <img src="/img/logo/logo.png" alt="Logo" width="36" />
        </div>
        <div class="drawer-brand-text">
            <a-typography-text class="drawer-brand-km" >
                {{ $t('nmu') }}
            </a-typography-text>
            <a-typography-text type="secondary" class="drawer-brand-en">
                National Meanchey University
            </a-typography-text>
        </div>
    </div>
</template>


<script setup>

</script>

<style scoped>
.drawer-header-brand { 
    display: flex; 
    align-items: center; 
    gap: 12px; 
}
.drawer-logo-ring {
    width: 48px; 
    height: 48px;
    border-radius: 14px;
    background: white;
    display: flex; 
    align-items: center; 
    justify-content: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    flex-shrink: 0;
}
.drawer-brand-text { 
    display: flex; 
    flex-direction: column; 
}
.drawer-brand-km { 
    font-size: 13px; 
    font-weight: 700; 
    line-height: 1.3; 
}
.drawer-brand-en { 
    font-size: 10px; 
    font-weight: 500; 
    letter-spacing: 0.4px; 
    text-transform: uppercase; 
}
</style>
