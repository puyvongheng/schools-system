<template>
    <div class="messenger-layout" :class="{ mobile: isMobile }">
        <!-- Sidebar -->
        <aside class="chat-sidebar" v-if="!isMobile || !activeChat">
            <div class="sidebar-header">
                <h2>Telegram</h2>
                <a-input-search v-model:value="search" placeholder="Search" allow-clear class="search-box" />
            </div>

            <div class="chat-list">
                <a-list :data-source="filteredUsers" item-layout="horizontal" :split="false">
                    <template #renderItem="{ item }">
                        <a-list-item @click="openChat(item)" class="chat-item"
                            :class="{ active: activeChat && activeChat.user.id === item.id }">
                            <a-avatar :src="item.avatar" size="large" />
                            <div class="chat-info">
                                <div class="chat-top">
                                    <span class="chat-name">{{ item.name }}</span>
                                    <span class="chat-time">12:30 PM</span>
                                </div>
                                <div class="chat-bottom">
                                    <span class="chat-last-msg">{{ item.status }}</span>
                                    <span v-if="activeChat && activeChat.user.id !== item.id" class="unread-dot"></span>
                                </div>
                            </div>
                        </a-list-item>
                    </template>
                </a-list>
            </div>
        </aside>

        <!-- Chat Window -->
        <main class="chat-main" v-if="activeChat">
            <MessengerChat :id="activeChat.id" :partner="activeChat.user" :z-index="activeChat.zIndex"
                :onClose="closeChat" />
        </main>

        <!-- Empty view (desktop only) -->
        <div v-if="!isMobile && !activeChat" class="empty-chat">
            <h3>Select a chat to start messaging</h3>
            <p>Your messages will appear here.</p>
        </div>
    </div>
</template>

<script setup>
    import { ref, computed, onMounted, onUnmounted } from 'vue'
    import MessengerChat from './MessengerChat.vue'

    const users = ref([
        { id: 1, name: 'សុខ ស្រីនាង', avatar: 'https://i.pravatar.cc/150?img=1', status: 'សួស្ដី តើអ្នកនៅណា?' },
        { id: 2, name: 'ចាន់ថន', avatar: 'https://i.pravatar.cc/150?img=2', status: 'ហ្គោលថ្ងៃអាទិត្យ?' },
        { id: 3, name: 'លីណា', avatar: 'https://i.pravatar.cc/150?img=3', status: 'I’ll call you later 📞' },
        { id: 4, name: 'John Doe', avatar: 'https://i.pravatar.cc/150?img=4', status: 'Hey, how are you?' }
    ])

    const activeChat = ref(null)
    const search = ref('')
    const isMobile = ref(window.innerWidth <= 768)
    let nextZ = 1000

    function openChat(user) {
        activeChat.value = {
            id: Date.now(),
            user,
            zIndex: nextZ++
        }
    }
    function closeChat() {
        activeChat.value = null
    }

    function checkMobile() {
        isMobile.value = window.innerWidth <= 768
    }
    onMounted(() => window.addEventListener('resize', checkMobile))
    onUnmounted(() => window.removeEventListener('resize', checkMobile))

    const filteredUsers = computed(() =>
        users.value.filter(u => u.name.toLowerCase().includes(search.value.toLowerCase()))
    )
</script>

<style scoped>

    /* Root Layout */
    .messenger-layout {
        display: flex;
        height: 100vh;
        background: #f2f5f8;
        font-family: 'Inter', system-ui, sans-serif;
    }

    .messenger-layout.mobile {
        flex-direction: column;
    }

    /* Sidebar */
    .chat-sidebar {
        width: 340px;
        background: #ffffff;
        border-right: 1px solid #e3e5ea;
        display: flex;
        flex-direction: column;
        box-shadow: 2px 0 8px rgba(0, 0, 0, 0.03);
    }

    .sidebar-header {
        padding: 16px 18px;
        border-bottom: 1px solid #e6e9ef;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .sidebar-header h2 {
        margin: 0;
        font-size: 20px;
        font-weight: 700;
        color: #0088cc;
    }

    .search-box {
        border-radius: 20px;
    }

    .chat-list {
        flex: 1;
        overflow-y: auto;
        padding: 4px;
        background: #fbfcfe;
    }

    .chat-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 14px;
        cursor: pointer;
        border-radius: 10px;
        transition: all 0.15s ease;
        margin: 4px;
    }

    .chat-item:hover {
        background: #f0f4f8;
    }

    .chat-item.active {
        background: #e0f4ff;
    }

    .chat-info {
        flex: 1;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .chat-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .chat-name {
        font-weight: 600;
        color: #111;
        font-size: 15px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .chat-time {
        font-size: 12px;
        color: #999;
    }

    .chat-bottom {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .chat-last-msg {
        font-size: 13px;
        color: #777;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .unread-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #0088cc;
    }

    /* Chat Area */
    .chat-main {
        flex: 1;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .empty-chat {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        color: #777;
        text-align: center;
    }

    /* ✅ Mobile responsiveness */
    @media (max-width: 768px) {
        .messenger-layout {
            flex-direction: column;
        }

        .chat-sidebar {
            width: 100%;
            height: 100vh;
            border-right: none;
            box-shadow: none;
        }

        .chat-main {
            width: 100%;
            height: 100vh;
        }
    }
</style>






