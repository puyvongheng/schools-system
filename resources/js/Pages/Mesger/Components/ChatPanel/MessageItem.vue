<template>
    <div class="message-row">

        <!-- OTHER USER -->
        <div v-if="message.sender_id !== authUser" class="left-row fade-in">

            <a-avatar :size="36" :src="message.sender_avatar" class="avatar" />





            <div class="bubble-wrapper">
                <div class="bubble bubble-left">
                    <strong v-if="isGroup" class="sender">{{ message.sender_name }}</strong>
                    <div class="text">{{ message.message_plain }}</div>
                </div>

                <div class="time">
                    {{ formatTime(message.created_at) }}
                </div>
            </div>
        </div>

        <!-- ME -->
        <div v-else class="right-row fade-in">

            <div class="bubble bubble-right">
                {{ message.message_plain }}
            </div>

            <div class="time">
                <span v-if="message.is_read" class="seen">✓✓ Seen</span>
                <span v-else class="sent">✓ Sent</span>
                · {{ formatTime(message.created_at) }}
            </div>

            <SeenAvatars v-if="isGroup && message.seen_list?.length" :seenList="message.seen_list" />
        </div>

    </div>
</template>

<script setup>
    import SeenAvatars from "./SeenAvatars.vue";

    defineProps({
        message: Object,
        authUser: Number,
        isGroup: Boolean,
        formatTime: Function
    });
</script>

<style scoped>

    /* ROW */
    .message-row {
        margin: 14px 0;
    }

    /* LEFT SIDE MESSAGE */
    .left-row {
        display: flex;
        align-items: flex-start;
        gap: 8px;
    }

    .right-row {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        margin-left: auto;
    }

    /* BUBBLE BASE */
    .bubble {
        padding: 1px 8px;
        border-radius: 16px;
        max-width: 70%;
        font-size: 15px;
        line-height: 1.45;
        word-break: break-word;
    }

    /* OTHER USER BUBBLE */
    .bubble-left {
        border: 1px solid #e5e7eb;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }

    /* MY MESSAGE */
    .bubble-right {
        background: #1677ff;
        color: white;
        box-shadow: 0 2px 6px rgba(22, 119, 255, 0.25);
    }

    /* GROUP SENDER NAME */
    .sender {
        font-size: 13px;
        color: #555;
        margin-bottom: 4px;
        display: block;
    }

    /* TIME */
    .time {
        margin-top: 6px;
        font-size: 12px;
        color: #888;
    }

    .seen {
        color: #1677ff;
        font-weight: 600;
    }

    .sent {
        color: #999;
    }

    /* Avatar Shadow */
    .avatar {
        box-shadow: 0 0 4px rgba(0, 0, 0, 0.15);
    }

    /* Bubble wrap for left user */
    .bubble-wrapper {
        display: flex;
        flex-direction: column;
        max-width: 70%;
    }

    /* Fade animation */
    .fade-in {
        animation: fadeIn 0.25s ease;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(4px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>
