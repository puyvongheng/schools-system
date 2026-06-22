<template>
      
        <PageHeader
            :title="t('Telegram Chats')"

        >
            <template #extra>

         <a-input-search v-model:value="searchForm.search" placeholder="Search by Title or Chat ID"  @search="onSearch" allowClear />


                  <BtnCreate  @click="openCrudModal()"/>
                            <a-button type="primary" :disabled="!hasSelected" @click="openMessageModal">
                                <template #icon><SendOutlined /></template>
                                Send Bulk Message ({{ state.selectedRowKeys.length }})
                            </a-button>
              
            </template>
        </PageHeader>



                    <!-- Table -->
                    <a-table
                        :columns="columns"
                        :data-source="chats.data"
                        :row-key="record => record.id"
                        :row-selection="{ selectedRowKeys: state.selectedRowKeys, onChange: onSelectChange }"
                        :pagination="pagination"
                        :loading="loading"
                        @change="handleTableChange"
                        bordered
                                        :scroll="{ x: 'max-content' }"

                    >
                        <template #bodyCell="{ column, record }">
                            <template v-if="column.dataIndex === 'photo_url'">
                                <a-avatar :src="record.photo_url" :size="40">
                                    <template #icon><UserOutlined /></template>
                                </a-avatar>
                            </template>

                            <template v-else-if="column.dataIndex === 'chat_id'">
                                <a :href="getTelegramLink(record.chat_id, record.type)" target="_blank" class="text-blue-600 hover:underline flex items-center gap-1">
                                    <SendOutlined class="text-xs" />
                                    {{ record.chat_id }}
                                </a>
                            </template>

                            <template v-else-if="column.dataIndex === 'connection'">
                                <a-tag v-if="record.user_information_exists" color="cyan">User</a-tag>
                                <a v-else-if="record.curriculums_exists && record.curriculums && record.curriculums.length > 0" :href="`/educational/curriculums/${record.curriculums[0].id}`" target="_blank">
                                    <a-tag color="purple" style="cursor: pointer;">Class</a-tag>
                                </a>
                                <a-tag v-else-if="record.curriculums_exists" color="purple">Class</a-tag>
                                <a-tag v-else color="default">Other</a-tag>
                            </template>

                            <template v-else-if="column.dataIndex === 'is_active'">
                                <a-tag :color="record.is_active ? 'green' : 'red'">
                                    {{ record.is_active ? 'Active' : 'Inactive' }}
                                </a-tag>
                            </template>

                            <template v-else-if="column.dataIndex === 'type'">
                                <a-tag color="blue">
                                    {{ record.type }}
                                </a-tag>
                            </template>
                            
                            <template v-else-if="column.key === 'actions'">
                                <div class="space-x-2">
                                  
                                    <BtnEdit  @click="openCrudModal(record)"/>
                                    <a-popconfirm title="Are you sure delete this?" @confirm="deleteChat(record.id)">
                                      
                                        <BtnDelete/>
                                    </a-popconfirm>
                                </div>
                            </template>
                        </template>
                    </a-table>


    <!-- Send Message Modal -->
    <a-modal v-model:open="state.messageModalVisible" title="Send Bulk Message" :footer="(state.sending || state.uploading) ? null : undefined" @ok="state.finished ? (state.messageModalVisible = false) : sendMessage()" :cancelText="state.finished ? 'Close' : 'Cancel'" :okButtonProps="{ style: { display: state.finished ? 'none' : 'inline-block' } }" :confirmLoading="state.sending || state.uploading">
        <div v-if="state.uploading" class="mb-4 text-center">
            <p>កំពុងបញ្ចូលឯកសារទៅកាន់ម៉ាស៊ីនមេ... (Uploading to Server)</p>
            <a-progress :percent="state.uploadProgress" />
            <div class="mt-2 text-sm text-gray-500">
                {{ (state.uploadLoaded / 1024 / 1024).toFixed(2) }} MB / {{ (state.uploadTotal / 1024 / 1024).toFixed(2) }} MB
            </div>
            <p class="text-red-500 text-xs mt-2 font-bold">⚠️ សូមកុំបិទទំព័រនេះ ពេលកំពុង Upload!</p>
        </div>

        <div v-else-if="state.sending || state.finished" class="mb-4 text-center">
            <p v-if="state.messageForm.sendMethod === 'background'">កំពុងបញ្ជូនសារពី Server ទៅ Telegram... {{ state.progress.sent + state.progress.failed }} / {{ state.progress.total }}</p>
            <p v-else>កំពុងបញ្ជូនសារផ្ទាល់ទៅ Telegram... (Sending directly...) {{ state.progress.sent + state.progress.failed }} / {{ state.progress.total }}</p>
            <a-progress :percent="Math.round(((state.progress.sent + state.progress.failed) / state.progress.total) * 100)" :status="state.finished && state.progress.failed > 0 ? 'exception' : 'normal'" />
            <div class="mt-2 text-sm flex justify-center space-x-4">
                <span class="text-green-600">ជោគជ័យ: {{ state.progress.sent }}</span>
                <span class="text-red-600">បរាជ័យ: {{ state.progress.failed }}</span>
            </div>
            
            <div v-if="state.progress.failed > 0 && state.progress.failedList && state.progress.failedList.length > 0" class="mt-4 text-left">
                <a-alert type="error" message="បរាជ័យក្នុងការផ្ញើទៅកាន់ (Failed Chats):" show-icon>
                    <template #description>
                        <ul class="list-disc pl-5 mt-2 max-h-32 overflow-y-auto">
                            <li v-for="(chat, index) in state.progress.failedList" :key="index">{{ chat }}</li>
                        </ul>
                    </template>
                </a-alert>
            </div>
            
            <div v-if="state.sending && !state.finished" class="mt-4">
                <a-button danger @click="stopSending">បញ្ឈប់ (Stop)</a-button>
            </div>
        </div>

        <a-form layout="vertical" v-show="!state.sending && !state.finished && !state.uploading">
            <a-form-item label="Message (HTML Supported)" help="Supported tags: <b>, <i>, <a>, <code>, <pre>">
                <div class="mb-2 space-x-2">
                    <a-button size="small" @click="insertTag('b')"><b>B</b></a-button>
                    <a-button size="small" @click="insertTag('i')"><i>I</i></a-button>
                    <a-button size="small" @click="insertTag('code')">&lt;/&gt;</a-button>
                    <a-button size="small" @click="insertTag('pre')">Pre</a-button>
                    <a-button size="small" @click="insertLink()">Link</a-button>
                </div>
                <a-textarea v-model:value="state.messageForm.message" :rows="6" placeholder="Type your message here..." />
            </a-form-item>
            <a-form-item label="Attachment (Optional)">
                <a-upload
                    :before-upload="beforeUpload"
                    :max-count="1"
                    :file-list="state.messageForm.fileList"
                    @change="handleFileChange"
                >
                    <a-button>
                        <UploadOutlined />
                        Select File (Image/Document)
                    </a-button>
                </a-upload>
            </a-form-item>
            <a-form-item label="Send Method">
                <a-radio-group v-model:value="state.messageForm.sendMethod">
                    <a-radio value="background">Background Server (Queue)</a-radio>
                    <a-radio value="direct">Direct Send (Browser)</a-radio>
                </a-radio-group>
            </a-form-item>

        </a-form>
    </a-modal>

    

    <!-- CRUD Modal -->
    <a-drawer
     v-model:open="crudModalVisible"
          :width=" 'min(100vw, 920px)'"

        :title="isEditing ? 'Edit Chat' : 'Add New Chat'"
         @ok="saveChat"
          :confirmLoading="crudForm.processing">

          <template #extra>
        <a-space>
            <a-button @click="crudModalVisible = false">Cancel</a-button>
            <a-button type="primary" @click="saveChat">Save</a-button>
        </a-space>
    </template>



        <a-form layout="vertical">
            <a-form-item label="Photo" :validateStatus="crudForm.errors.photo ? 'error' : ''" :help="crudForm.errors.photo">
                <ImageUploader
                    v-model="crudForm.photo"
                    :preview="crudForm.photo_url"
                />
                
            </a-form-item>
            <a-form-item label="Chat ID" :validateStatus="crudForm.errors.chat_id ? 'error' : ''" :help="crudForm.errors.chat_id">
                <a-input v-model:value="crudForm.chat_id" placeholder="Enter Chat ID" />
            </a-form-item>
            <a-form-item label="Title" :validateStatus="crudForm.errors.title ? 'error' : ''" :help="crudForm.errors.title">
                <a-input v-model:value="crudForm.title" placeholder="Enter Title" />
            </a-form-item>
            <a-form-item label="Type" :validateStatus="crudForm.errors.type ? 'error' : ''" :help="crudForm.errors.type">
                <a-select v-model:value="crudForm.type" placeholder="Select Type">
                    <a-select-option value="person">Person</a-select-option>
                    <a-select-option value="group">Group</a-select-option>
                    <a-select-option value="supergroup">Supergroup</a-select-option>
                    <a-select-option value="channel">Channel</a-select-option>
                </a-select>
            </a-form-item>
        
        </a-form>
        
    </a-drawer>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { UserOutlined, SendOutlined, UploadOutlined, PlusOutlined, EditOutlined, DeleteOutlined } from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import axios from 'axios';
import PageHeader from '@/Pages/components/PageHeader.vue';
import ImageUploader from '@/Pages/ImageUploader.vue';

const props = defineProps({
    chats: Object,
    filters: Object,
    types: Array,
});

const loading = ref(false);

const searchForm = reactive({
    search: props.filters.search || '',
    type: props.filters.type || null,
    sort_field: props.filters.sort_field || 'id',
    sort_order: props.filters.sort_order || 'desc',
});

const columns = [
    { title: 'ID', dataIndex: 'id', sorter: true, width: 80 },
    { title: 'Photo', dataIndex: 'photo_url', width: 80, align: 'center' },
    { title: 'Chat ID', dataIndex: 'chat_id', sorter: true },
    { title: 'Title', dataIndex: 'title', sorter: true },
    { title: 'Connection', dataIndex: 'connection', key: 'connection' },
    { title: 'Type', dataIndex: 'type', key: 'type', sorter: true },
    { title: 'Status', dataIndex: 'is_active', key: 'is_active', sorter: true },
    { title: 'Created At', dataIndex: 'created_at', sorter: true, customRender: ({ text }) => new Date(text).toLocaleString() },
    { title: 'Actions', key: 'actions' },
];

const pagination = computed(() => ({
    total: props.chats.total,
    current: props.chats.current_page,
    pageSize: props.chats.per_page,
    showSizeChanger: false,
}));

const getTelegramLink = (chatId, type) => {
    if (!chatId) return '#';
    let strId = String(chatId).trim();
    
    // ១. ករណីជា Private Group / Channel ID (ផ្ដើមដោយ - , -100 ឬ ឡើងដោយលេខ 100)
    if (strId.startsWith('-') || type === 'group' || strId.startsWith('100')) {
        // លុបសញ្ញាដក និងលេខ 100 ចេញ ដើម្បីយកតែលេខសម្គាល់ក្រុមសុទ្ធ
        const cleanGroupId = strId.replace(/^-100|^-|^100/, '');
        
        // បើកក្នុងទម្រង់ Telegram Web (Private Chat/Group)
        return `https://web.telegram.org/a/#-${cleanGroupId}`;
    }
    
    // ២. ករណីជាលេខ ID សុទ្ធ (ដូចជា ID របស់ Bot ឬ User ដែលគ្មាន @)
    if (/^\d+$/.test(strId)) {
        // បើកទម្រង់ Chat ជាមួយបុគ្គល ឬ Bot នៅលើ Web Browser
        return `https://web.telegram.org/a/#${strId}`;
    }
    
    // ៣. ករណីសល់ពីហ្នឹង បើមានជាប់សញ្ញា @ ពីមុខ (Username)
    if (strId.startsWith('@')) {
        const username = strId.substring(1);
        return `https://web.telegram.org/a/#${username}`;
    }
    
    // ករណីជា Username អត់មាន @
    return `https://web.telegram.org/a/#${strId}`;
};

const onSearch = () => {
    loading.value = true;
    router.get(route('telegram-chats.index'), {
        search: searchForm.search,
        type: searchForm.type,
        sort_field: searchForm.sort_field,
        sort_order: searchForm.sort_order,
    }, {
        preserveState: true,
        onFinish: () => { loading.value = false; }
    });
};

const handleTableChange = (pag, filters, sorter) => {
    if (sorter.field) {
        searchForm.sort_field = sorter.field;
        searchForm.sort_order = sorter.order === 'ascend' ? 'asc' : 'desc';
    } else {
        searchForm.sort_field = 'id';
        searchForm.sort_order = 'desc';
    }

    loading.value = true;
    router.get(route('telegram-chats.index'), {
        page: pag.current,
        search: searchForm.search,
        type: searchForm.type,
        sort_field: searchForm.sort_field,
        sort_order: searchForm.sort_order,
    }, {
        preserveState: true,
        onFinish: () => { loading.value = false; }
    });
};

const state = reactive({
    selectedRowKeys: [],
    selectedChatIds: [],
    messageModalVisible: false,
    sending: false,
    finished: false,
    uploading: false,
    uploadProgress: 0,
    uploadLoaded: 0,
    uploadTotal: 0,
    isCancelled: false,
    pollInterval: null,
    progress: {
        total: 0,
        sent: 0,
        failed: 0,
        failedList: []
    },
    messageForm: {
        message: '',
        fileList: [],
        sendMethod: 'background'
    }
});

const crudModalVisible = ref(false);
const isEditing = ref(false);
const editingId = ref(null);

const crudForm = useForm({
    chat_id: '',
    title: '',
    type: 'person',
    is_active: true,
    photo: null,
    photo_url: null,
});

const openCrudModal = (record = null) => {
    if (record) {
        isEditing.value = true;
        editingId.value = record.id;
        crudForm.chat_id = record.chat_id;
        crudForm.title = record.title;
        crudForm.type = record.type;
        crudForm.is_active = !!record.is_active;
        crudForm.photo_url = record.photo_url;
        crudForm.photo = null;
    } else {
        isEditing.value = false;
        editingId.value = null;
        crudForm.reset();
        crudForm.is_active = true;
        crudForm.photo = null;
        crudForm.photo_url = null;
    }
    crudModalVisible.value = true;
};

const saveChat = () => {
    if (isEditing.value) {
        crudForm.transform((data) => ({
            ...data,
            _method: 'put',
        })).post(route('telegram-chats.update', editingId.value), {
            onSuccess: () => {
                crudModalVisible.value = false;
                message.success('Chat updated successfully');
            }
        });
    } else {
        crudForm.post(route('telegram-chats.store'), {
            onSuccess: () => {
                crudModalVisible.value = false;
                message.success('Chat created successfully');
            }
        });
    }
};

const deleteChat = (id) => {
    router.delete(route('telegram-chats.destroy', id), {
        onSuccess: () => message.success('Chat deleted successfully')
    });
};

const hasSelected = computed(() => state.selectedRowKeys.length > 0);

const onSelectChange = (selectedRowKeys, selectedRows) => {
    state.selectedRowKeys = selectedRowKeys;
    state.selectedChatIds = selectedRows.map(row => row.chat_id);
};

const openMessageModal = () => {
    state.messageForm.message = '';
    state.messageForm.fileList = [];
    state.finished = false;
    state.messageModalVisible = true;
};

const insertTag = (tag) => {
    const el = document.querySelector('textarea');
    if (!el) return;
    
    const start = el.selectionStart;
    const end = el.selectionEnd;
    const text = state.messageForm.message;
    
    const selectedText = text.substring(start, end);
    const before = text.substring(0, start);
    const after = text.substring(end);
    
    state.messageForm.message = `${before}<${tag}>${selectedText}</${tag}>${after}`;
    
    setTimeout(() => {
        el.focus();
        el.setSelectionRange(start + tag.length + 2, end + tag.length + 2);
    }, 0);
};

const insertLink = () => {
    const url = prompt("Enter URL:", "https://");
    if (url) {
        const el = document.querySelector('textarea');
        if (!el) return;
        const start = el.selectionStart;
        const end = el.selectionEnd;
        const text = state.messageForm.message;
        const selectedText = text.substring(start, end) || "link text";
        const before = text.substring(0, start);
        const after = text.substring(end);
        state.messageForm.message = `${before}<a href="${url}">${selectedText}</a>${after}`;
    }
};

const beforeUpload = (file) => {
    return false; // Prevent default auto-upload
};

const handleFileChange = (info) => {
    state.messageForm.fileList = info.fileList;
};

const sendMessage = async () => {
    if (!state.messageForm.message && state.messageForm.fileList.length === 0) {
        message.warning('Please enter a message or attach a file.');
        return;
    }

    state.sending = false;
    state.uploading = true;
    state.uploadProgress = 0;
    state.uploadLoaded = 0;
    state.uploadTotal = 0;
    state.finished = false;
    state.isCancelled = false;
    state.progress.total = state.selectedChatIds.length;
    state.progress.sent = 0;
    state.progress.failed = 0;
    state.progress.failedList = [];

    const file = state.messageForm.fileList.length > 0 ? state.messageForm.fileList[0].originFileObj : null;
    const msgText = state.messageForm.message;

    const formData = new FormData();
    state.selectedChatIds.forEach(id => formData.append('chat_ids[]', id));
    if (msgText) formData.append('message', msgText);
    if (file) formData.append('file', file);

    const handleBeforeUnload = (e) => {
        e.preventDefault();
        e.returnValue = '';
    };
    window.addEventListener('beforeunload', handleBeforeUnload);

    if (state.messageForm.sendMethod === 'direct') {
        state.uploading = false;
        state.sending = true;

        for (const chatId of state.selectedChatIds) {
            if (state.isCancelled) {
                break;
            }
            const singleFormData = new FormData();
            singleFormData.append('chat_id', chatId);
            if (msgText) singleFormData.append('message', msgText);
            if (file) singleFormData.append('file', file);

            try {
                const res = await axios.post(route('telegram-chats.send-single'), singleFormData, {
                    headers: { 'Content-Type': 'multipart/form-data' }
                });
                if (res.data.success) {
                    state.progress.sent++;
                } else {
                    state.progress.failed++;
                    state.progress.failedList.push(chatId);
                }
            } catch (error) {
                state.progress.failed++;
                state.progress.failedList.push(chatId);
            }
        }

        window.removeEventListener('beforeunload', handleBeforeUnload);
        state.sending = false;
        state.finished = true;

        if (state.progress.failed === 0) {
            message.success(`Message sent successfully to ${state.progress.sent} chats!`);
            setTimeout(() => {
                state.messageModalVisible = false;
                state.selectedRowKeys = [];
                state.selectedChatIds = [];
                state.finished = false;
            }, 1500);
        } else {
            message.warning(`Sent to ${state.progress.sent} chats. Failed for ${state.progress.failed} chats.`);
        }

        return;
    }

    try {
        const response = await axios.post(route('telegram-chats.send-bulk'), formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
            onUploadProgress: (progressEvent) => {
                state.uploadLoaded = progressEvent.loaded;
                state.uploadTotal = progressEvent.total || 0;
                if (progressEvent.total) {
                    state.uploadProgress = Math.round((progressEvent.loaded * 100) / progressEvent.total);
                }
            }
        });

        window.removeEventListener('beforeunload', handleBeforeUnload);
        state.uploading = false;
        state.sending = true;

        if (response.data.success) {
            const batchId = response.data.batch_id;
            localStorage.setItem('telegram_bulk_batch_id', batchId);
            pollProgress(batchId);
        } else {
            message.error(response.data.message || 'Failed to start sending.');
            state.sending = false;
        }
    } catch (error) {
        message.error('An error occurred while starting the bulk send.');
        state.sending = false;
    }
};

const pollProgress = (batchId) => {
    state.pollInterval = setInterval(async () => {
        try {
            // Need to pass batchId as route param
            const res = await axios.get(route('telegram-chats.send-bulk-progress', { batchId }));
            const { total, sent, failed, failed_list, is_cancelled } = res.data;
            
            state.progress.total = total;
            state.progress.sent = sent;
            state.progress.failed = failed;
            state.progress.failedList = failed_list || [];

            if (is_cancelled || (sent + failed >= total && total > 0)) {
                clearInterval(state.pollInterval);
                localStorage.removeItem('telegram_bulk_batch_id');
                state.sending = false;
                state.finished = true;

                if (failed === 0) {
                    message.success(`Message sent successfully to ${sent} chats!`);
                    setTimeout(() => {
                        state.messageModalVisible = false;
                        state.selectedRowKeys = [];
                        state.selectedChatIds = [];
                        state.finished = false;
                    }, 1500);
                } else {
                    message.warning(`Sent to ${sent} chats. Failed for ${failed} chats.`);
                }
            }
        } catch (e) {
            console.error('Error polling progress', e);
        }
    }, 1000); // Check every 1 second
};

const stopSending = async () => {
    state.isCancelled = true;
    if (state.messageForm.sendMethod === 'background') {
        const batchId = localStorage.getItem('telegram_bulk_batch_id');
        if (batchId) {
            try {
                await axios.post(route('telegram-chats.send-bulk-cancel', { batchId }));
            } catch (e) {
                console.error('Error cancelling background job', e);
            }
            if (state.pollInterval) {
                clearInterval(state.pollInterval);
            }
            localStorage.removeItem('telegram_bulk_batch_id');
        }
    }
    
    state.sending = false;
    state.finished = true;
    message.warning('Sending has been cancelled.');
};

onMounted(() => {
    const savedBatchId = localStorage.getItem('telegram_bulk_batch_id');
    if (savedBatchId) {
        state.sending = true;
        state.finished = false;
        state.messageModalVisible = true;
        pollProgress(savedBatchId);
    }
});
</script>
