<template>
    <div class="user-item" @click="$emit('open', user)">

        <!-- Online Badge + Avatar -->
        <a-badge dot :color="user.online ? 'green' : 'gray'">
            <a-avatar :size="46" :src="user.avatar" />
        </a-badge>

        <!-- USER INFO -->
        <div class="user-info ms-2">
            <div class="fw-semibold">{{ user.name }}</div>
            <small class="text-muted">
                {{ user.last_message || "No messages yet" }}
            </small>
        </div>

        <!-- Unread Badge -->
        <a-badge v-if="user.unread > 0" :count="user.unread" style="background:#ff4d4f;" class="ms-auto" />
    </div>
</template>

<script setup>
    defineProps({
        user: Object
    });

    defineEmits(["open"]);
</script>

<style scoped>
    .user-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px;
        cursor: pointer;
        border-radius: 6px;
    }

    .user-item:hover {
        background: #f5f5f522;
        transition: 0.2s;
    }
</style>
