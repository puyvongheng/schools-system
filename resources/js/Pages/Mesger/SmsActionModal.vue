<template>
    <a-modal :open="open" :title="`Chat with ${user ? user.name : 'User'}`" @cancel="close" :footer="null" 
        wrapClassName="chat-modal">
        <div class="chat-modal-content">
            <div ref="messagesBox" class="chat-body">

                <MessageItem v-for="m in messages" :key="m.id" :message="m" :authUser="authUser" :isGroup="false"
                    :formatTime="formatTime" />

                <div v-if="!user" class="text-center p-5">Select a user to start chatting.</div>
            </div>

            <div class="chat-input" v-if="user">
                <ChatInput style="width: 100%;" :activeChannel="activeChannel" @sendText="sendMessage"
                    @sendImage="uploadImage" @sendVideo="uploadVideo" @sendAudio="uploadAudio"
                    @openSticker="openStickerPanel" />
            </div>
        </div>


    </a-modal>
</template>

<script setup>
    import { ref, watch, nextTick } from "vue";
    import axios from "axios";
    import ChatInput from "@/Pages/Mesger/Components/ChatPanel/ChatInput.vue";
    import MessageItem from "@/Pages/Mesger/Components/ChatPanel/MessageItem.vue";

    // Define props passed from the parent component
    const props = defineProps({
        open: Boolean,
        user: Object, // The user object to chat with (id, name, avatar, etc.)
        authUser: Number, // The authenticated user's ID
    });

    const emit = defineEmits(['close']);
    // Local state for the chat
    const activeChannel = ref(null);
    const activeUUID = ref(null);
    const messages = ref([]);
    const messagesBox = ref(null);
    let echoChannel = null;

    // Helper functions (copied from your main messenger logic)
    const formatTime = t => t ? new Date(t).toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" }) : "";
    const close = () => {
        leaveOldChannel();
        emit('close');
    };

    const scrollBottom = () => {
        nextTick(() => {
            if (messagesBox.value) {
                messagesBox.value.scrollTop = messagesBox.value.scrollHeight;
            }
        });
    };

    const leaveOldChannel = () => {
        if (echoChannel) {
            echoChannel.stopListening(".chat.message");
            echoChannel.stopListening(".message.seen");
            echoChannel = null;
        }
    };

    /* ===========================
        OPEN PRIVATE CHAT (CORE LOGIC)
    =========================== */
    function openChat(user) {
        if (!user) {
            messages.value = [];
            activeChannel.value = null;
            return;
        }

        leaveOldChannel();

        axios.get(`/messenger/open/${user.id}`).then(res => {
            activeChannel.value = res.data.channel.id;
            activeUUID.value = res.data.channel.channel_uuid;

            messages.value = res.data.messages.map(m => ({
                ...m,
                sender_name: m.sender_id === props.authUser ? "You" : user.name,
                sender_avatar: m.sender_id === props.authUser ? user.avatar : user.avatar
            }));

            echoChannel = window.Echo.private(`chat.private.${activeUUID.value}`);

            echoChannel.listen(".chat.message", e => {
                messages.value.push({
                    ...e.message,
                    sender_name: e.message.sender_id === props.authUser ? "You" : user.name,
                    sender_avatar: e.message.sender_id === props.authUser ? user.avatar : user.avatar
                });
                scrollBottom();
            });

            echoChannel.listen(".message.seen", () => {
                messages.value.forEach(m => {
                    if (m.sender_id === props.authUser) {
                        m.is_read = 1;
                    }
                });
            });

            scrollBottom();
        }).catch(error => {
            console.error("Error opening chat:", error);
        });
    }

    /* ===========================
        SEND MESSAGE
    =========================== */
    function sendMessage(text) {
        if (!text.trim() || !activeChannel.value) return;

        axios.post("/messenger/send", {
            channel_id: activeChannel.value,
            message: text
        }).then(res => {
            messages.value.push(res.data);
            scrollBottom();
        }).catch(error => {
            console.error("Error sending message:", error);
        });
    }

    // Media upload stubs (optional, depending on your needs)
    function uploadImage(file) { console.log("Uploading image:", file.name); /* Implement axios post */ }
    function uploadVideo(file) { console.log("Uploading video:", file.name); /* Implement axios post */ }
    function uploadAudio(blob) { console.log("Uploading audio:", blob.size); /* Implement axios post */ }
    function openStickerPanel() { console.log("Open sticker UI"); }


    // Watch for changes in the `user` prop to open a new chat
    watch(() => props.user, (newUser) => {
        if (props.open && newUser) {
            openChat(newUser);
        } else {
            leaveOldChannel();
            messages.value = []; // Clear messages when the user is unselected or modal closes
        }
    });

    // Watch for the `open` prop to clear the chat when closed
    watch(() => props.open, (newOpen) => {
        if (!newOpen) {
            leaveOldChannel();
            messages.value = [];
        } else if (props.user) {
            // Re-open chat if the modal opens and a user is selected
            openChat(props.user);
        }
    });
</script>

<style scoped>

    /* Optional: Add styles to make the modal chat-like */
    .chat-modal-content {
        display: flex;
        flex-direction: column;
        height: 60vh;
        /* Adjust height as needed */
    }

    .chat-body {
        flex-grow: 1;
        overflow-y: auto;
        padding: 20px;
        border-bottom: 1px solid #eee;
    }

    .chat-input {
        padding: 10px 0 0 0;
    }

    /* Ant Design Modal customization for better chat layout */
    :deep(.ant-modal-body) {
        padding-top: 0;
    }
</style>