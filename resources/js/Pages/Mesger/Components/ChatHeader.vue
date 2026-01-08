<template>
    <div class="chat-header">

        <!-- LEFT : Avatar + Name + Status -->
        <div class="chat-user-info" @click="openUserModal">
            <div class="avatar-wrapper">
                <a-avatar v-if="user" :size="46" :src="user.avatar" />
                <span v-if="user?.online" class="online-dot"></span>
            </div>

            <div class="user-text">
                <div class="user-name">
                    {{ user ? user.name : "Select a chat" }}
                </div>

                <!-- Private Chat Status -->
                <div v-if="!isGroup" class="user-status">
                    {{ user?.online ? "Online" : user?.last_active }}
                </div>

                <!-- Group Status -->
                <div v-if="isGroup" class="user-status">
                    Group Chat · {{ members }} members
                </div>
            </div>
        </div>

        <!-- Invite Button -->
        <a-button v-if="isGroup && activeChannel" type="primary" ghost size="small" class="invite-btn"
            @click="$emit('invite')">
            Invite
        </a-button>
    </div>


    <!-- ===========================
        USER INFO MODAL
    ============================ -->
    <a-modal v-model:open="showModal" title="User Information" :footer="null">
        <div class="user-modal">

            <!-- CLOSE BUTTON TOP-RIGHT -->
            <button class="close-btn" @click="showModal = false">✕</button>

            <!-- AVATAR -->
            <div class="avatar-center">
                <a-avatar :size="90" :src="fakeUser.avatar" />
            </div>

            <!-- NAME + LAST SEEN -->
            <h2 class="title">{{ fakeUser.name }}</h2>
            <p class="subtitle">
                {{ fakeUser.online ? "Online now" : fakeUser.last_active }}
            </p>

            <!-- ACTION BUTTONS -->
            <div class="action-row">
                <div class="action-btn">
                    <i class="fa fa-comment"></i>
                    <span>Message</span>
                </div>

                <div class="action-btn">
                    <i class="fa fa-bell-slash"></i>
                    <span>Mute</span>
                </div>

                <div class="action-btn">
                    <i class="fa fa-phone"></i>
                    <span>Call</span>
                </div>

                <div class="action-btn">
                    <i class="fa fa-ellipsis-h"></i>
                    <span>More</span>
                </div>
            </div>

            <!-- BIO -->
            <div class="section">
                <p class="bio-title">Bio</p>
                <p class="bio-text">{{ fakeUser.about }}</p>
            </div>

            <!-- USERNAME -->
            <div class="section">
                <p class="username">@{{ fakeUser.username }}</p>
                <p class="label">Username</p>
            </div>

            <!-- QUICK STATS -->
            <div class="stats-box">

                <div class="stats-item">
                    <i class="fa fa-clock-o"></i>
                    <span>2 posts</span>
                </div>

                <div class="stats-item">
                    <i class="fa fa-picture-o"></i>
                    <span>268 photos</span>
                </div>

                <div class="stats-item">
                    <i class="fa fa-video-camera"></i>
                    <span>26 videos</span>
                </div>

                <div class="stats-item">
                    <i class="fa fa-file"></i>
                    <span>150 files</span>
                </div>

                <div class="stats-item">
                    <i class="fa fa-link"></i>
                    <span>110 shared links</span>
                </div>

                <div class="stats-item">
                    <i class="fa fa-microphone"></i>
                    <span>218 voice messages</span>
                </div>

                <div class="stats-item">
                    <i class="fa fa-gif"></i>
                    <span>3 GIFs</span>
                </div>

                <div class="stats-item">
                    <i class="fa fa-users"></i>
                    <span>15 groups in common</span>
                </div>

            </div>

            <!-- VIEW PROFILE BUTTON -->
            <a-button type="primary" block @click="goToProfile" class="view-btn">
                View Profile
            </a-button>

        </div>

    </a-modal>


</template>


<script setup>
    import { ref } from "vue";

    const props = defineProps({
        user: Object,          // activeUser
        isGroup: Boolean,
        activeChannel: Boolean,
        members: Number
    });

    defineEmits(["invite", "add-user"]);


    // Modal visible
    const showModal = ref(false);

    // Open modal
    const openUserModal = () => {
        if (!props.user) return;
        showModal.value = true;
    };

    // Fake user info in modal
    const fakeUser = ref({
        name: "John Doe",
        avatar: "https://i.pravatar.cc/150?img=12",
        online: true,
        last_active: "2h ago",
        email: "johndoe@example.com",
        phone: "+1 555-123-4567",
        about: "Just a friendly guy who loves coding."
    });

    // Add user button click
    const onAddUser = () => {
        showModal.value = false;
        // Emit event to parent
        emit("add-user", fakeUser.value);
    };

    const goToProfile = () => {
        window.location.href = `http://127.0.0.1:8000/studentspage/${props.user.id}`;
    };
</script>


<style scoped>
    .chat-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 18px;
        background: rgba(255, 255, 255, 0.9);
        border-bottom: 1px solid #eee;
        backdrop-filter: blur(8px);
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .chat-user-info {
        display: flex;
        align-items: center;
        gap: 12px;
        cursor: pointer;
    }

    .avatar-wrapper {
        position: relative;
    }

    .online-dot {
        width: 11px;
        height: 11px;
        border-radius: 50%;
        background: #28c76f;
        border: 2px solid white;
        position: absolute;
        bottom: 2px;
        right: 2px;
    }

    .user-text {
        display: flex;
        flex-direction: column;
        line-height: 1.2;
    }

    .user-name {
        font-size: 16px;
        font-weight: 600;
        color: #333;
    }

    .user-status {
        font-size: 12px;
        color: #666;
    }

    .invite-btn {
        border-radius: 18px;
        display: flex;
        align-items: center;
    }


    /* MODAL */
    .modal-content {
        text-align: center;
        padding: 10px 5px;
    }

    .modal-avatar {
        margin-bottom: 10px;
    }

    .modal-name {
        font-size: 20px;
        font-weight: 700;
        margin-bottom: 4px;
    }

    .modal-status {
        font-size: 13px;
        color: #666;
        margin-bottom: 14px;
    }

    .modal-status .online {
        display: inline-block;
        width: 10px;
        height: 10px;
        background: #28c76f;
        border-radius: 50%;
        margin-right: 5px;
    }

    .info-box {
        text-align: left;
        background: #f7f7f7;
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 20px;
    }








    .user-modal {
        padding: 10px;
        background: #0f1115;
        color: #fff;
        border-radius: 12px;
        position: relative;
    }

    .close-btn {
        position: absolute;
        right: 12px;
        top: 12px;
        background: rgba(255, 255, 255, 0.1);
        border: none;
        color: #fff;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        cursor: pointer;
    }

    .avatar-center {
        text-align: center;
        margin-top: 10px;
    }

    .title {
        text-align: center;
        margin-top: 10px;
        font-size: 22px;
        font-weight: 700;
    }

    .subtitle {
        text-align: center;
        color: #aaa;
        margin-bottom: 20px;
    }

    .action-row {
        display: flex;
        justify-content: space-around;
        margin-bottom: 20px;
    }

    .action-btn {
        text-align: center;
        cursor: pointer;
    }

    .action-btn i {
        font-size: 20px;
    }

    .action-btn span {
        display: block;
        font-size: 12px;
        margin-top: 4px;
    }

    .section {
        margin: 15px 0;
    }

    .bio-title {
        font-weight: bold;
        color: #bbb;
    }

    .bio-text {
        color: #ddd;
    }

    .username {
        font-size: 15px;
    }

    .label {
        font-size: 12px;
        color: #888;
    }

    .stats-box {
        margin-top: 20px;
    }

    .stats-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 0;
        border-bottom: 1px solid #222;
    }

    .stats-item i {
        width: 20px;
        text-align: center;
    }

    .view-btn {
        margin-top: 20px;
        font-size: 16px;
    }

</style>
