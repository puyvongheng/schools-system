<template>
    <div class="chat-window" :class="{ mobile: isMobile }" ref="windowRef">
        <!-- Header -->
        <div class="chat-header">
            <div class="left">
                <a-avatar :src="partner.avatar" size="large" />
                <div>
                    <div class="name">{{ partner.name }}</div>
                    <div class="status">{{ partner.status }}</div>
                </div>
            </div>
            <div class="right">
                <Btn type="text" size="small" @click="closeWindow" text="✕" class="!px-2" />
            </div>
        </div>

        <!-- Body -->
        <div class="chat-body" ref="bodyRef">
            <div v-for="(m, i) in messages" :key="i" :class="['msg', m.from === 'me' ? 'me' : 'them']">
                <div class="bubble">
                    <div>{{ m.text }}</div>
                    <div class="meta">{{ formatTime(m.time) }}</div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="chat-footer">
            <a-input v-model:value="draft" placeholder="Type a message..." @pressEnter="send" class="!rounded-xl" />
            <Btn type="primary" @click="send" text="Send" class="!rounded-xl" />
        </div>
    </div>
</template>

<script setup>
    import { ref, nextTick } from 'vue'
    import Btn from './buttons/Btn.vue'

    const props = defineProps({
        id: Number,
        partner: Object,
        onClose: Function
    })

    const draft = ref('')
    const messages = ref([{ from: 'them', text: 'សួស្ដី!', time: Date.now() - 10000 }])
    const bodyRef = ref(null)

    function send() {
        const text = draft.value.trim()
        if (!text) return
        messages.value.push({ from: 'me', text, time: Date.now() })
        draft.value = ''
        scrollDown()
    }

    function scrollDown() {
        nextTick(() => {
            const el = bodyRef.value
            if (el) el.scrollTop = el.scrollHeight
        })
    }

    function formatTime(ts) {
        return new Date(ts).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
    }

    function closeWindow() {
        props.onClose && props.onClose(props.id)
    }
</script>

<style scoped>
    .chat-window {
        /* ✅ not fixed anymore */
        width: 100%;
        height: 100%;
        border-radius: 12px;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
        display: flex;
        flex-direction: column;
        background: white;
        overflow: hidden;
        margin: 20px auto;
        /* centers it inside page layout */
    }

    .chat-header {
        background: linear-gradient(90deg, #0084ff, #006fe6);
        color: white;
        height: 55px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 12px;
    }

    .chat-body {
        flex: 1;
        padding: 10px;
        overflow-y: auto;
        background: #f0f2f5;
    }

    .msg {
        display: flex;
        margin-bottom: 6px;
    }

    .msg.me {
        justify-content: flex-end;
    }

    .bubble {
        border-radius: 16px;
        padding: 8px 12px;
        max-width: 70%;
        background: white;
    }

    .msg.me .bubble {
        background: linear-gradient(180deg, #0084ff, #006fe6);
        color: #fff;
    }

    .meta {
        font-size: 11px;
        opacity: 0.6;
        margin-top: 4px;
    }

    .chat-footer {
        border-top: 1px solid #eee;
        padding: 8px 12px;
        display: flex;
        gap: 8px;
        background: white;
    }
</style>






