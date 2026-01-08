<template>
    <div class="group-item" @click="$emit('open', group)">

        <!-- GROUP AVATAR OR AVATAR GROUP -->
        <template v-if="!group.avatar">
            <a-avatar-group :max-count="3" size="small" style="width:46px; display:flex; align-items:center;">
                <a-avatar v-for="m in group.members" :key="m.id" :src="m.avatar" :style="{
                    width: '26px',
                    height: '26px',
                    border: '1px solid #fff',
                    boxShadow: '0 0 4px rgba(0,0,0,0.15)'
                }" />
            </a-avatar-group>
        </template>

        <template v-else>
            <a-avatar shape="square" :size="46" :src="group.avatar" />
        </template>

        <!-- GROUP INFO -->
        <div class="group-info ms-2">
            <div class="fw-semibold">{{ group.name }}</div>

            <small class="text-muted">
                <span v-if="group.last_message_sender">
                    {{ group.last_message_sender }}:
                </span>
                {{ group.last_message || 'No messages yet' }}
            </small>
        </div>

        <!-- UNREAD BADGE -->
        <a-badge v-if="group.unread > 0" :count="group.unread" style="background:#ff4d4f;" class="ms-auto" />
    </div>
</template>

<script setup>
    defineProps({
        group: Object
    });

    defineEmits(["open"]);
</script>

<style scoped>
    .group-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px;
        cursor: pointer;
        border-radius: 6px;
    }

    .group-item:hover {
        background: #f5f5f5;
        transition: .2s;
    }
</style>
