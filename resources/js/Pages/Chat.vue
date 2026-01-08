<template>
    <a-card :title="headerTitle" style="width: 100%; margin: 40px auto; border-radius: 12px;">
        <!-- CHAT BOX -->
        <div id="chat-box" style="
                height: 330px;
                overflow-y: auto;
                padding: 14px;
                border-radius: 10px;
            " @scroll="onScroll">
            <div v-for="m in messages" :key="m.id" style="margin-bottom: 12px;">
                <a-card size="small" style="
                        display: inline-block;
                        max-width: 85%;
                        border-radius: 10px;
                    ">
                    {{ m.message }}
                </a-card>

                <!-- Seen/Unseen + Time -->
                <div style="
                        font-size: 10px;
                        margin-top: 2px;
                        display: flex;
                        gap: 6px;
                        align-items: center;
                    ">
                    <!-- BLUE DOT FOR UNSEEN -->
                    <span v-if="!m.seen" style="
                            width: 8px;
                            height: 8px;
                            background: #1677ff;
                            border-radius: 50%;
                            display: inline-block;
                        "></span>

                    <!-- Seen or Unseen Text -->
                    <span :style="{ color: m.seen ? '#999' : '#1677ff' }">
                        {{ m.seen ? 'Seen' : 'Unseen' }}
                    </span>

                    <!-- Time -->
                    <span style="color: #888;">
                        {{ m.time }}
                    </span>
                </div>
            </div>
        </div>

        <!-- INPUT AREA -->
        <div style="display: flex; margin-top: 15px;">
            <a-input v-model:value="text" @pressEnter="send" placeholder="Write a message..." />
            <a-button type="primary" style="margin-left: 10px;" @click="send">
                Send
            </a-button>
        </div>

        <!-- UNREAD BADGE -->
        <div style="margin-top: 20px;">
            <a-badge :count="unreadCount">
                <a-avatar shape="square" size="large" />
            </a-badge>
        </div>
    </a-card>
</template>

<script setup>
    import { ref, onMounted, computed } from "vue";
    import { message } from "ant-design-vue";

    let messages = ref([]);
    let text = ref("");
    let unreadCount = ref(0);
    let isAtBottom = ref(true);

    // =======================================================
    // HEADER TITLE WITH UNREAD COUNT
    // =======================================================
    const headerTitle = computed(() => {
        return unreadCount.value > 0
            ? `🌍 Global Chat (Unread: ${unreadCount.value})`
            : "🌍 Global Chat";
    });

    // =======================================================
    // SEND MESSAGE
    // =======================================================
    function send() {
        if (!text.value.trim()) {
            return message.error("🚫 Please type something!");
        }

        fetch(`/send?text=${encodeURIComponent(text.value)}`)
            .then((res) => {
                if (!res.ok) return message.error("❌ Failed to send message!");
                message.success("📨 Message sent!");
            })
            .catch(() => {
                message.error("⚠️ Network error!");
            });

        text.value = "";
    }

    // =======================================================
    // SCROLL HANDLER → Mark seen
    // =======================================================
    function onScroll() {
        const box = document.getElementById("chat-box");
        const nearBottom =
            box.scrollHeight - box.scrollTop - box.clientHeight < 10;

        if (nearBottom) {
            messages.value = messages.value.map((m) => ({
                ...m,
                seen: true,
            }));
            unreadCount.value = 0;
            isAtBottom.value = true;
        } else {
            isAtBottom.value = false;
        }
    }

    // =======================================================
    // LISTEN TO REVERB EVENTS
    // =======================================================
    onMounted(() => {
        // Reverb status messages
        window.Echo.connector.pusher.connection.bind("connected", () => {
            message.success("🟢 Connected to Reverb!");
        });

        window.Echo.connector.pusher.connection.bind("error", () => {
            message.error("⚠️ WebSocket Error!");
        });

        // Real-time incoming message
        window.Echo.channel("chat-room").listen(".message.sent", (e) => {
            messages.value.push({
                id: Date.now(),
                message: e.message,
                time: new Date().toLocaleTimeString(),
                seen: false,
            });

            const box = document.getElementById("chat-box");

            if (isAtBottom.value) {
                setTimeout(() => {
                    box.scrollTop = box.scrollHeight;
                }, 50);

                // Mark message seen immediately
                messages.value[messages.value.length - 1].seen = true;
            } else {
                unreadCount.value++;
            }
        });
    });
</script>
