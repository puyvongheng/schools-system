<template>
  <AuthenticatedLayout title="ជជែកកម្សាន្ត">
    <div class="chat-wrapper">
      <a-layout style="height: calc(100vh - 64px); background: #f0f2f5">
        
        <!-- SIDEBAR: Conversation List -->
        <a-layout-sider width="320" theme="light" class="chat-sider">
          <div class="sider-header">
            <a-typography-title :level="4" style="margin: 0">Messages</a-typography-title>
            <a-button type="primary" shape="circle" @click="showNewChatModal">
              <template #icon><PlusOutlined /></template>
            </a-button>
          </div>
          
          <div class="search-container">
            <a-input v-model:value="searchQuery" placeholder="Search conversations..." allow-clear>
              <template #prefix><SearchOutlined /></template>
            </a-input>
          </div>

          <a-list
            item-layout="horizontal"
            :data-source="filteredConversations"
            class="conversation-list"
          >
            <template #renderItem="{ item }">
              <a-list-item 
                :class="['conversation-item', { active: selectedId === item.id }]"
                @click="selectConversation(item)"
              >
                <a-list-item-meta>
                  <template #title>
                    <a-flex justify="space-between" align="center">
                      <span class="chat-name">{{ item.display_name }}</span>
                      <span v-if="item.last_message" class="chat-time">
                        {{ formatTime(item.last_message.created_at) }}
                      </span>
                    </a-flex>
                  </template>
                  <template #description>
                    <a-flex justify="space-between">
                      <span class="last-msg text-ellipsis">
                        {{ item.last_message?.message || 'No messages yet' }}
                      </span>
                      <a-badge :count="item.unread_count" />
                    </a-flex>
                  </template>
                  <template #avatar>
                    <a-avatar :src="item.display_avatar">
                      {{ item.display_name.charAt(0) }}
                    </a-avatar>
                  </template>
                </a-list-item-meta>
              </a-list-item>
            </template>
          </a-list>
        </a-layout-sider>

        <!-- MAIN CHAT AREA -->
        <a-layout-content class="chat-content">
          <div v-if="selectedConversation" class="chat-container">
            <!-- Chat Header -->
            <div class="chat-header">
              <a-flex align="center" gap="12">
                <a-avatar :src="selectedConversation.display_avatar">
                  {{ selectedConversation.display_name.charAt(0) }}
                </a-avatar>
                <div>
                  <div style="font-weight: 600; font-size: 16px">{{ selectedConversation.display_name }}</div>
                  <div style="font-size: 12px; color: #52c41a">Online</div>
                </div>
              </a-flex>
              <a-space>
                <a-button type="text"><VideoCameraOutlined /></a-button>
                <a-button type="text"><PhoneOutlined /></a-button>
                <a-button type="text"><InfoCircleOutlined /></a-button>
              </a-space>
            </div>

            <!-- Messages List -->
            <div class="messages-viewport" ref="messageBox">
              <div v-for="(msg, index) in messages" :key="msg.id" :class="['msg-row', { sent: msg.sender_id === $page.props.auth.user.id }]">
                <a-avatar v-if="msg.sender_id !== $page.props.auth.user.id" size="small" :src="msg.sender.avatar" class="msg-avatar">
                   {{ msg.sender.name.charAt(0) }}
                </a-avatar>
                
                <div class="msg-bubble-container">
                    <div class="msg-bubble">
                      <div v-if="msg.message">{{ msg.message }}</div>
                      <div v-if="msg.attachments?.length" class="attachments">
                         <img v-for="att in msg.attachments" :key="att.id" :src="'/storage/' + att.file_path" class="chat-img" />
                      </div>
                    </div>
                    <div class="msg-meta">{{ formatDetailedTime(msg.created_at) }}</div>
                </div>
              </div>
            </div>

            <!-- Input Area -->
            <div class="chat-input-area">
               <!-- File Previews -->
               <div v-if="fileList.length" class="file-previews">
                  <div v-for="(file, index) in fileList" :key="index" class="preview-item">
                     <img v-if="isImage(file)" :src="getPreviewUrl(file)" class="img-thumb" />
                     <div v-else class="file-thumb"><PaperClipOutlined /> {{ file.name }}</div>
                     <close-circle-filled class="remove-btn" @click="removeFile(index)" />
                  </div>
               </div>

               <a-flex gap="12" align="center">
                  <input 
                    type="file" 
                    ref="fileInput" 
                    style="display: none" 
                    multiple 
                    @change="handleFileChange"
                  />
                  <a-button type="text" shape="circle" @click="$refs.fileInput.click()"><PaperClipOutlined /></a-button>
                  <a-button type="text" shape="circle" @click="$refs.fileInput.click()"><PictureOutlined /></a-button>
                  <a-input 
                    v-model:value="newMessage" 
                    placeholder="Type a message..." 
                    @pressEnter="send"
                    size="large"
                    class="rounded-input"
                  />
                  <a-button type="primary" shape="circle" size="large" @click="send" :disabled="!newMessage.trim() && !fileList.length">
                    <template #icon><SendOutlined /></template>
                  </a-button>
               </a-flex>
            </div>
          </div>

          <!-- Empty State -->
          <div v-else class="empty-chat">
             <a-empty description="Select a conversation to start chatting">
                <template #image>
                  <MessageOutlined style="font-size: 64px; color: #d9d9d9" />
                </template>
             </a-empty>
          </div>
        </a-layout-content>
      </a-layout>

      <!-- New Chat Modal -->
      <a-modal v-model:visible="isModalVisible" :title="newChatType === 'group' ? 'បញ្ឈើការជជែកជាក្រុម' : 'ចាប់ផ្តើមការជជែកជិតស្និទ្ធ'" @ok="startNewChat">
        <a-form layout="vertical">
          <a-form-item label="Chat Type">
            <a-radio-group v-model:value="newChatType" button-style="solid" style="width: 100%">
              <a-radio-button value="private" style="width: 50%; text-align: center">Private</a-radio-button>
              <a-radio-button value="group" style="width: 50%; text-align: center">Group</a-radio-button>
            </a-radio-group>
          </a-form-item>

          <a-form-item v-if="newChatType === 'group'" label="Group Name" required>
            <a-input v-model:value="newGroupName" placeholder="Enter group name" />
          </a-form-item>

          <a-form-item :label="newChatType === 'group' ? 'Select Members' : 'Select User'" required>
            <a-select 
              v-model:value="newTargetUsers" 
              :mode="newChatType === 'group' ? 'multiple' : 'default'"
              show-search 
              placeholder="Search by name"
              :max-tag-count="3"
            >
              <a-select-option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</a-select-option>
            </a-select>
          </a-form-item>
        </a-form>
      </a-modal>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
  PlusOutlined, SearchOutlined, MessageOutlined, 
  SendOutlined, PaperClipOutlined, PictureOutlined,
  VideoCameraOutlined, PhoneOutlined, InfoCircleOutlined,
  CloseCircleFilled
} from '@ant-design/icons-vue';
import { ref, computed, nextTick, onMounted } from 'vue';
import axios from 'axios';

const props = defineProps({
  initialConversations: Array,
  users: Array
});

const conversations = ref(props.initialConversations);
const selectedId = ref(null);
const selectedConversation = ref(null);
const messages = ref([]);
const newMessage = ref('');
const fileList = ref([]);
const fileInput = ref(null);
const searchQuery = ref('');
const messageBox = ref(null);
const isModalVisible = ref(false);
const newChatType = ref('private');
const newGroupName = ref('');
const newTargetUsers = ref(null);

const filteredConversations = computed(() => {
  if (!searchQuery.value) return conversations.value;
  return conversations.value.filter(c => 
    c.display_name.toLowerCase().includes(searchQuery.value.toLowerCase())
  );
});

const handleFileChange = (e) => {
  const files = Array.from(e.target.files);
  fileList.value.push(...files);
};

const removeFile = (index) => {
  fileList.value.splice(index, 1);
};

const isImage = (file) => file.type.startsWith('image/');

const getPreviewUrl = (file) => URL.createObjectURL(file);

const selectConversation = async (conv) => {
  selectedId.value = conv.id;
  selectedConversation.value = conv;
  const res = await axios.get(`/ms/messages/${conv.id}`);
  messages.value = res.data;
  conv.unread_count = 0; // Local update
  scrollToBottom();
};

const send = async () => {
  if ((!newMessage.value.trim() && !fileList.value.length) || !selectedId.value) return;
  
  const msgText = newMessage.value;
  const filesToSend = [...fileList.value];
  
  newMessage.value = '';
  fileList.value = [];

  const formData = new FormData();
  formData.append('conversation_id', selectedId.value);
  formData.append('message', msgText);
  filesToSend.forEach((file, i) => {
    formData.append(`files[${i}]`, file);
  });

  const res = await axios.post('/ms/send', formData, {
    headers: { 'Content-Type': 'multipart/form-data' }
  });
  
  messages.value.push(res.data);
  
  const idx = conversations.value.findIndex(c => c.id === selectedId.value);
  if (idx !== -1) {
    conversations.value[idx].last_message = res.data;
    const item = conversations.value.splice(idx, 1)[0];
    conversations.value.unshift(item);
  }

  scrollToBottom();
};

const scrollToBottom = () => {
  nextTick(() => {
    if (messageBox.value) {
      messageBox.value.scrollTop = messageBox.value.scrollHeight;
    }
  });
};

const showNewChatModal = () => {
  isModalVisible.value = true;
  newChatType.value = 'private';
  newTargetUsers.value = null;
  newGroupName.value = '';
};

const startNewChat = async () => {
  if (!newTargetUsers.value) return;
  if (newChatType.value === 'group' && !newGroupName.value) {
    return message.warning('Please enter a group name');
  }
  
  const userIds = Array.isArray(newTargetUsers.value) 
    ? newTargetUsers.value 
    : [newTargetUsers.value];

  const res = await axios.post('/ms/start', { 
    type: newChatType.value,
    user_ids: userIds,
    name: newGroupName.value
  });
  
  isModalVisible.value = false;
  window.location.reload(); 
};

const formatTime = (date) => {
  return new Intl.DateTimeFormat('en-US', {
    hour: 'numeric',
    minute: 'numeric',
    hour12: true
  }).format(new Date(date));
};

const formatDetailedTime = (date) => {
  return new Intl.DateTimeFormat('en-US', {
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: 'numeric',
    hour12: true
  }).format(new Date(date));
};

onMounted(() => {
  // Logic for real-time could go here (Pusher/Echo)
});
</script>

<style scoped>
.chat-wrapper {
  overflow: hidden;
}
.chat-sider {
  border-right: 1px solid #e8e8e8;
  display: flex;
  flex-direction: column;
}
.sider-header {
  padding: 16px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: white;
}
.search-container {
  padding: 0 16px 16px;
  background: white;
}
.conversation-list {
  flex: 1;
  overflow-y: auto;
  background: white;
}
.conversation-item {
  cursor: pointer;
  padding: 12px 16px !important;
  transition: background 0.2s;
}
.conversation-item:hover {
  background: #f5f5f5;
}
.conversation-item.active {
  background: #e6f7ff;
}
.chat-name {
  font-weight: 600;
  color: #262626;
}
.chat-time {
  font-size: 11px;
  color: #8c8c8c;
}
.last-msg {
  font-size: 13px;
  color: #8c8c8c;
  max-width: 180px;
}
.text-ellipsis {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.chat-content {
  background: white;
  display: flex;
  flex-direction: column;
}
.chat-container {
  height: 100%;
  display: flex;
  flex-direction: column;
}
.chat-header {
  padding: 12px 24px;
  border-bottom: 1px solid #f0f0f0;
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: white;
  z-index: 10;
}
.messages-viewport {
  flex: 1;
  overflow-y: auto;
  padding: 24px;
  background: #f0f2f5;
  display: flex;
  flex-direction: column;
  gap: 16px;
}
.msg-row {
  display: flex;
  gap: 8px;
  max-width: 70%;
}
.msg-row.sent {
  align-self: flex-end;
  flex-direction: row-reverse;
}
.msg-bubble-container {
  display: flex;
  flex-direction: column;
}
.sent .msg-bubble-container {
  align-items: flex-end;
}
.msg-bubble {
  padding: 10px 16px;
  border-radius: 18px;
  background: white;
  box-shadow: 0 2px 4px rgba(0,0,0,0.05);
  font-size: 14px;
  line-height: 1.5;
}
.sent .msg-bubble {
  background: #1890ff;
  color: white;
}
.msg-meta {
  font-size: 10px;
  color: #bfbfbf;
  margin-top: 4px;
}
.chat-input-area {
  padding: 16px 24px;
  background: white;
  border-top: 1px solid #f0f0f0;
}
.file-previews {
  display: flex;
  gap: 12px;
  padding-bottom: 12px;
  flex-wrap: wrap;
}
.preview-item {
  position: relative;
  width: 60px;
  height: 60px;
  border-radius: 8px;
  border: 1px solid #d9d9d9;
  background: #fafafa;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 10px;
  overflow: visible;
}
.img-thumb {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 8px;
}
.remove-btn {
  position: absolute;
  top: -8px;
  right: -8px;
  color: #ff4d4f;
  background: white;
  border-radius: 50%;
  cursor: pointer;
  font-size: 16px;
}
.rounded-input {
  border-radius: 24px;
  background: #f5f5f5;
  border: none;
}
.empty-chat {
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
}
.attachments {
  margin-top: 8px;
}
.chat-img {
  max-width: 200px;
  border-radius: 8px;
}
</style>
