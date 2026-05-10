<template>
      <a-card class="glass-card chat-card" :bordered="false">
        <template #title>
  <a-space align="center">
    <a-avatar
      :size="32"
      src="https://cdn-icons-png.flaticon.com/512/4712/4712027.png"
    />
    <a-typography-title :level="5" style="margin: 0">
      EduMentor
      <a-typography-text type="secondary">
        (បងប្រុស AI)
      </a-typography-text>
    </a-typography-title>

  
     


  </a-space>

</template>
  
        <div class="chat-box" ref="chatBoxRef">
          <!-- Empty State -->
          <a-empty
  v-if="messages.length === 0"
  class="empty-chat-state"
  :image-style="{ height: '64px' }"
>
  <template #image>
    <a-avatar
      :size="64"
      src="https://cdn-icons-png.flaticon.com/512/4712/4712027.png"
    />
  </template>

    <template #description>
        <a-typography>
        <a-typography-title :level="4">
            សួស្តី! បងគឺ EduMentor
        </a-typography-title>

        <a-typography-text type="secondary">
            បងអាចជួយណែនាំពីការរៀនសូត្រ និងសាលានានានៅកម្ពុជា។
        </a-typography-text>
        </a-typography>

          <!-- Chips -->
          <a-space class="chat-chips" size="small">
            <a-tag
              color="geekblue"
              style="cursor: pointer"
              @click="sendMessage('សាលានៅកម្ពុជា?')"
            >សាលានៅកម្ពុជា?</a-tag>
            <a-tag
              color="cyan"
              style="cursor: pointer"
              @click="sendMessage('បងជួយណែនាំជំនាញដែលមានDemandខ្លាំងៗ?')"
            >ជំនាញមានទសភាព</a-tag>
            <a-tag
              color="purple"
              style="cursor: pointer"
              @click="sendMessage('តើលក្ខខណ្ឌចូលសាកលវិទ្យាល័យមានអ្វីខ្លះ?')"
            >លក្ខខណ្ឌចុះឈ្មោះ</a-tag>
            <a-tag
              color="magenta"
              style="cursor: pointer"
              @click="sendMessage('ខ្ញុំបញ្ចប់ថ្នាក់ទី១២ តើអាចរៀនអ្វីបានខ្លះ?')"
            >បន្ទាប់ពី ១២?</a-tag>
          </a-space>

    


    </template>
    </a-empty>

    
          <!-- Message Loop -->
          <div v-for="(msg, i) in messages" :key="i" :class="['msg-row', msg.role]">
            <a-avatar v-if="msg.role === 'assistant'" src="https://cdn-icons-png.flaticon.com/512/4712/4712027.png" class="avatar-icon" />
            <div class="msg-content">
              <div class="sender-name">{{ msg.role === 'user' ? '' : 'EduMentor' }}</div>
              <div class="msg-bubble" v-html="parseMarkdown(msg.text)"></div>
            </div>

          </div>
  
          <!-- Loading -->
          <div v-if="loading" class="msg-row assistant">
            <a-avatar src="https://cdn-icons-png.flaticon.com/512/4712/4712027.png" class="avatar-icon" />
            <div class="msg-bubble loading-bubble"><span class="dot">.</span><span class="dot">.</span><span class="dot">.</span></div>
          </div>
        </div>

  
            <!-- Chips -->
            <!-- <div v-if="!loading" class="suggestion-chips">
            <a-space size="small" class="chip-scroll">
                <a-tag
                v-for="(q, index) in quickQuestions"
                :key="index"
                color="blue"
                class="chip-tag"
                @click="sendMessage(q)"
                >
                {{ q }}
                </a-tag>
            </a-space>
            </div> -->


  
        <!-- Input -->
        <div class="chat-input-area">
          <a-input-search v-model:value="input" placeholder="សួរអ្វីក៏បាន..." enter-button size="large" :loading="loading" @search="sendMessage(input)">
            <template #enterButton><a-button type="primary"><send-outlined /></a-button></template>
          </a-input-search>
        </div>
      </a-card>
  </template>
  
  <script setup>
  import { ref, nextTick } from 'vue'
  import axios from 'axios'
  import { UserOutlined, SendOutlined } from '@ant-design/icons-vue'
  
  const messages = ref([])
  const input = ref('')
  const loading = ref(false)
  const chatBoxRef = ref(null)
  const apiKey = "AIzaSyD_gFlxcQIYj6WkY3spGg_EpOSPPdoD1eQ"
  
  const quickQuestions = ["តើសាលា NUM មានប្រវត្តិយ៉ាងណា?", "តើជំនាញ IT រៀននៅសាលាណាល្អ?", "RUPP មានជំនាញអ្វីខ្លះ?", "សុំដឹងពីថ្លៃសិក្សានៅ SETEC"]
  
  const parseMarkdown = (text) => {
    if (!text) return '';

    let html = text;

    // 1. Code Blocks (```code```) - Dark Box
    // Matches content between triple backticks, handles newlines
    html = html.replace(/```([\s\S]*?)```/g, '<div class="code-block"><pre>$1</pre></div>');

    // 2. Inline Code (`code`) - Red/Gray pill
    html = html.replace(/`([^`]+)`/g, '<span class="inline-code">$1</span>');

    // 3. Headers (### Header) - Larger Blue Text
    html = html.replace(/^### (.*$)/gim, '<h3>$1</h3>');
    html = html.replace(/^## (.*$)/gim, '<h2>$1</h2>');
    
    // 4. Bold (**text**) - Blue Color
    html = html.replace(/\*\*(.*?)\*\*/g, '<strong class="highlight-bold">$1</strong>');

    // 5. Italic (*text*)
    html = html.replace(/\*(.*?)\*/g, '<em>$1</em>');

    // 6. Custom Highlight (==text==) - Yellow Background
    html = html.replace(/==(.*?)==/g, '<mark>$1</mark>');

    // 7. Links ([title](url))
    html = html.replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" target="_blank" class="chat-link">$1</a>');

    // 8. Lists (- item)
    // Converts "- Item" at start of line to a list item with a bullet
    html = html.replace(/^\s*-\s+(.*)/gim, '<div class="list-item"><span>•</span> $1</div>');
    // Also handle "* Item"
    html = html.replace(/^\s*\*\s+(.*)/gim, '<div class="list-item"><span>•</span> $1</div>');

    // 9. Newlines (Convert remaining \n to <br>, but ignore inside code blocks logic roughly)
    // We replace newlines that aren't inside tags to <br>
    html = html.replace(/\n/g, '<br>');

    return html;
}
  

  const scrollToBottom = () => { nextTick(() => { if(chatBoxRef.value) chatBoxRef.value.scrollTop = chatBoxRef.value.scrollHeight }) }
  
  const sendMessage = async (textInput) => {
      const textToSend = typeof textInput === 'string' ? textInput : input.value;
      if (!textToSend.trim()) return
  
      messages.value.push({ role: 'user', text: textToSend })
      input.value = ''
      scrollToBottom()
      loading.value = true
  
      try {
          const { data } = await axios.post(
            `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=${apiKey}`,
            {
                  systemInstruction: { parts: [{ text: "You are EduMentor, a Khmer education consultant. Use Markdown." }] },
                  contents: messages.value.map(m => ({ role: m.role === 'assistant' ? 'model' : 'user', parts: [{ text: m.text }] }))
              }
          )
          messages.value.push({ role: 'assistant', text: data?.candidates?.[0]?.content?.parts?.[0]?.text })
      } catch (err) {
          messages.value.push({ role: 'assistant', text: 'Connection Error.' })
      } finally {
          loading.value = false
          scrollToBottom()
      }
  }
  </script>
  
  <style scoped>

  .chat-box { flex: 1; overflow-y: auto; padding: 20px;  scroll-behavior: smooth; }
  .msg-row { display: flex; align-items: flex-end; margin-bottom: 20px; gap: 10px; }
  .msg-row.user { flex-direction: row-reverse; }
  .msg-bubble { padding: 12px 16px; border-radius: 16px; max-width: 80%; }
  .msg-row.user .msg-bubble { background: #1677ff; color: white; }
  .msg-row.assistant .msg-bubble { background: rgba(103, 103, 103, 0.081);  }



  .chip-tag{
    padding: 5px;
    font-size: 13px;

}





  .chat-input-area { padding: 15px;  }

  .fade-in { animation: fadeIn 0.4s ease-in-out; }
  @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
  
  


  /* --- Markdown Styles --- */

/* 1. Code Block (Dark Theme) */
:deep(.code-block) {
    padding: 12px;
    border-radius: 8px;
    margin: 10px 0;
    font-family: 'Consolas', 'Monaco', monospace;
    font-size: 13px;
    overflow-x: auto;
    border: 1px solid #333;
}


:deep(.code-block pre) {
    margin: 0;
    white-space: pre-wrap; /* Wrap long lines */
}

/* 2. Inline Code (Like `variable`) */
:deep(.inline-code) {
 
    padding: 2px 6px;
    border-radius: 4px;
    font-family: monospace;
    font-size: 0.9em;
    border: 1px solid #e5e7eb;
}

/* 3. Bold Text (Blue Emphasis) */
:deep(.highlight-bold) {
    font-weight: 700;
}


/* 4. Highlight (==text==) */
:deep(mark) {
    background-color: #fffb8f; /* Light Yellow */
    padding: 0 2px;
    border-radius: 2px;
    color: #333;
}


/* 5. Headers */
:deep(h3) {
    color: #1a1a1a;
    margin-top: 10px;
    margin-bottom: 5px;
    font-size: 13px;
    font-weight: bold;
}


/* 6. List Items */
:deep(.list-item) {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    padding-left: 8px;
}

:deep(.list-item span) {
    color: #ff1687; /* Bullet color */
    font-weight: bold;
}


/* 7. Links */
:deep(.chat-link) {
    color: #1677ff;
    text-decoration: underline;
}


:deep(.chat-link:hover) {
    color: #4096ff;
}
  
  
  
  
  
  
  </style>





