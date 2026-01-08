<template>
    <AuthenticatedLayout>
        <a-row style="height: 90%;">



            <!-- LEFT SIDEBAR -->
            <a-col :xs="24" :sm="8" :md="7" :lg="6" class="border-end shadow-sm sidebar">

                <div class="p-4 text-lg fw-bold border-bottom d-flex justify-content-between">
                    Chats
                    <a-button type="primary" size="small" @click="showCreateGroup = true">
                        + Group
                    </a-button>
                </div>

                <!-- TABS -->
                <a-tabs v-model:activeKey="sidebarTab" class="chat-tabs">

                    <!-- ALL TAB -->
                    <a-tab-pane key="all" tab="All">
                        <div class="p-2">

                            <UserItem v-for="u in users" :key="u.id" :user="u" @open="openChat" />



                            <!-- {{ groups }} -->
                            <GroupItem v-for="g in groups" :key="g.id" :group="g" @open="openGroup" />

                        </div>
                    </a-tab-pane>

                    <!-- PRIVATE TAB -->
                    <a-tab-pane key="private" tab="Private Users">
                        <div class="section-title">Private Messages</div>

                        <div class="p-2">
                            <UserItem v-for="u in users" :key="u.id" :user="u" @open="openChat" />

                        </div>
                    </a-tab-pane>

                    <!-- GROUP TAB -->
                    <a-tab-pane key="groups" tab="Groups">
                        <div class="section-title">Groups</div>

                        <div class="p-2">



                            <GroupItem v-for="g in groups" :key="g.id" :group="g" @open="openGroup" />

                        </div>
                    </a-tab-pane>

                </a-tabs>
            </a-col>





            <!-- CHAT PANEL -->
            <a-col :xs="24" :sm="16" :md="17" :lg="18" class="d-flex flex-column  ">
                <ChatHeader :user="activeUser" :isGroup="isGroup" :activeChannel="activeChannel"
                    :members="activeGroupMembers" @invite="showInviteModal = true" />
                <!-- CHAT BODY -->
                <div ref="messagesBox" class="chat-body">
                    <MessageItem v-for="m in messages" :key="m.id" :message="m" :authUser="authUser" :isGroup="isGroup"
                        :formatTime="formatTime" />
                </div>

                <!-- INPUT -->
                <div class="chat-input">


                        <ChatInput style="width: 100%;" :activeChannel="activeChannel" @sendText="sendMessage"
                            @sendImage="uploadImage" @sendVideo="uploadVideo" @sendAudio="uploadAudio"
                            @openSticker="openStickerPanel" />


                </div>




            </a-col>

        </a-row>

        <!-- CREATE GROUP -->
        <a-modal v-model:open="showCreateGroup" title="Create Group Chat" @ok="createGroup">
            <a-input v-model:value="groupName" placeholder="Group name" class="mb-3" />
            <a-select v-model:value="groupMembers" mode="multiple" style="width:100%">
                <a-select-option v-for="u in users" :value="u.id" :key="u.id">
                    {{ u.name }}
                </a-select-option>
            </a-select>
        </a-modal>

        <!-- INVITE -->
        <a-modal v-model:open="showInviteModal" title="Invite Users" @ok="inviteUsers">
            <a-select v-model:value="inviteList" mode="multiple" style="width:100%">
                <a-select-option v-for="u in users" :value="u.id" :key="u.id">
                    {{ u.name }}
                </a-select-option>
            </a-select>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>
import MessageItem from "@/Pages/Mesger/Components/ChatPanel/MessageItem.vue";
import UserItem from "@/Pages/Mesger/Components/Sidebar/UserItem.vue";
    import GroupItem from "@/Pages/Mesger/Components/Sidebar/GroupItem.vue";
    import ChatHeader from "@/Pages/Mesger/Components/ChatHeader.vue";

    import ChatInput from "@/Pages/Mesger/Components/ChatPanel/ChatInput.vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import axios from "axios";
import { ref, nextTick } from "vue";

const props = defineProps({
    users: Array,
    groups: Array,
    authUser: Number
});






    function uploadImage(file) {
        const form = new FormData();
        form.append("channel_id", activeChannel.value);
        form.append("file", file);
        form.append("type", "image");

        axios.post("/messenger/send-media", form);
    }

    function uploadVideo(file) {
        const form = new FormData();
        form.append("channel_id", activeChannel.value);
        form.append("file", file);
        form.append("type", "video");

        axios.post("/messenger/send-media", form);
    }

    function uploadAudio(blob) {
        const form = new FormData();
        form.append("channel_id", activeChannel.value);
        form.append("file", blob);
        form.append("type", "audio");

        axios.post("/messenger/send-media", form);
    }

    function openStickerPanel() {
        console.log("Open sticker UI");
    }




const sidebarTab = ref("all");
const authUser = props.authUser;
const activeUser = ref(null);
const activeChannel = ref(null);
const activeUUID = ref(null);
const isGroup = ref(false);
const messages = ref([]);
const messageInput = ref("");
const messagesBox = ref(null);

let echoChannel = null;

const formatTime = t =>
    t ? new Date(t).toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" }) : "";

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
        echoChannel.stopListening(".message.unread"); // NEW
        echoChannel = null;
    }
    };

    /* =========================
   REAL-TIME UNREAD BADGE
========================= */
    /* =========================
       REAL-TIME UNREAD BADGE (PRIVATE + GROUP)
    ========================= */
    window.Echo.private(`user.${authUser}`)
        .listen(".user.unread", (e) => {

            /* === PRIVATE CHAT === */
            if (e.channel_type === "private") {
                const u = props.users.find(x => x.id === e.sender.id);
                if (!u) return;

                if (!activeUser.value || activeUser.value.id !== u.id)
                    u.unread++;

                u.last_message = e.message.message_plain;
                u.last_message_time = "Just now";
            }

            /* === GROUP CHAT === */
            if (e.channel_type === "group") {
                const g = props.groups.find(x => x.id === e.channel_id);
                if (!g) return;

                if (!activeChannel.value || activeChannel.value !== g.id)
                    g.unread++;

                g.last_message = `${e.sender.name}: ${e.message.message_plain}`;
                g.last_message_time = "Just now";
                g.last_message_sender = e.sender.name;
            }
        });




/* ===========================
   OPEN PRIVATE CHAT
=========================== */
    /* ===========================
       OPEN PRIVATE CHAT
    =========================== */
    function openChat(user) {
        isGroup.value = false;
        activeUser.value = user;
        leaveOldChannel();

        axios.get(`/messenger/open/${user.id}`).then(res => {
            activeChannel.value = res.data.channel.id;
            activeUUID.value = res.data.channel.channel_uuid;

            messages.value = res.data.messages.map(m => ({
                ...m,
                sender_name: m.sender_id === props.authUser ? "You" : user.name,
                sender_avatar: m.sender_id === props.authUser
                    ? user.avatar
                    : user.avatar
            }));

            echoChannel = window.Echo.private(`chat.private.${activeUUID.value}`);

            echoChannel.listen(".chat.message", e => {
                messages.value.push({
                    ...e.message,
                    sender_name: e.message.sender_id === props.authUser ? "You" : user.name,
                    sender_avatar: e.message.sender_id === props.authUser
                        ? user.avatar
                        : user.avatar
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
        });
    }



    function openGroup(group) {
        isGroup.value = true;
        activeUser.value = { name: group.name, avatar: group.avatar };
        leaveOldChannel();

        axios.get(`/messenger/group/${group.id}`).then(res => {

            activeChannel.value = group.id;
            activeUUID.value = res.data.channel.channel_uuid;

            // =============== FIXED: DEFINE memberList ================= //
            const memberList = res.data.members || []; // Set to an empty array if undefined/null
            // =============== MAP MESSAGES =========================== //
            messages.value = res.data.messages.map(m => {
                const sender = memberList.find(mem => mem.id === m.sender_id);

                return {
                    ...m,
                    sender_name: sender?.name ?? "Unknown",
                    sender_avatar: sender?.avatar ?? "/default.png",
                    seen_list: m.seen_list ?? []  // backend seen list
                };
            });

            // =============== JOIN WS CHANNEL ======================== //
            echoChannel = window.Echo.private(`chat.group.${activeUUID.value}`);

            // =============== RECEIVE NEW MESSAGE ==================== //
            echoChannel.listen(".chat.message", e => {
                const sender = memberList.find(mem => mem.id === e.message.sender_id);

                messages.value.push({
                    ...e.message,
                    sender_name: sender?.name ?? "Unknown",
                    sender_avatar: sender?.avatar ?? "/default.png",
                    seen_list: [] // nobody saw yet
                });

                scrollBottom();
            });

            // =============== REAL-TIME SEEN EVENT =================== //
            echoChannel.listen(".message.seen", e => {

                const seenUser = memberList.find(u => u.id === e.seen_by);
                if (!seenUser) return;

                messages.value.forEach(m => {
                    // mark message read
                    if (m.sender_id === authUser)
                        m.is_read = 1;

                    // avoid duplicate avatar
                    if (!m.seen_list.some(s => s.id === seenUser.id)) {
                        m.seen_list.push({
                            id: seenUser.id,
                            name: seenUser.name,
                            avatar: seenUser.avatar
                        });
                    }
                });

            });

            scrollBottom();
        });
    }


/* ===========================
   SEND MESSAGE
=========================== */
    function sendMessage(text) {
        if (!text.trim()) return;

        axios.post("/messenger/send", {
            channel_id: activeChannel.value,
            message: text
        }).then(res => {
            messages.value.push(res.data);
            scrollBottom();
        });
    }
    


/* ===========================
   CREATE GROUP
=========================== */
const showCreateGroup = ref(false);
const groupName = ref("");
const groupMembers = ref([]);

function createGroup() {
    axios.post("/messenger/group/create", {
        name: groupName.value,
        members: groupMembers.value
    }).then(res => {
        props.groups.push(res.data.group);
        showCreateGroup.value = false;
    });
}

/* ===========================
   INVITE USERS
=========================== */
const showInviteModal = ref(false);
const inviteList = ref([]);

function inviteUsers() {
    axios.post("/messenger/group/invite", {
        channel_id: activeChannel.value,
        users: inviteList.value
    }).then(() => {
        inviteList.value = [];
        showInviteModal.value = false;
    });
}
</script>

<style scoped>




    .chat-body {
        flex-grow: 1;
        overflow-y: auto;
        padding: 20px;
        height: calc(100vh - 260px);
    }


    

</style>
