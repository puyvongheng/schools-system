<template>
    <div class="mobile-bottom-bar">
        <div class="icon-actions">
            <a-button type="primary" ghost @click="$emit('shop')">Shop</a-button>
            <a-button type="primary" ghost @click="$emit('chat')">Chat</a-button>
        </div>
        <div class="main-actions">
            <button class="action-btn cart-btn" @click="$emit('openVariant')">Add to Cart</button>
            <button class="action-btn buy-btn" @click="$emit('openVariant')">Buy Now</button>
        </div>
    </div>
</template>

<script setup>
    defineEmits(['shop', 'chat', 'openVariant']);
</script>
