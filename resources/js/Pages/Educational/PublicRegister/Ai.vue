<template>
      
      <!-- MOBILE HEADER -->
      <a-layout-header v-if="isMobile" class="mobile-header">
        <div class="logo-mobile">EduAgent</div>
        <a-button type="text" @click="mobileMenuOpen = true">
          <menu-outlined style="font-size: 20px; color: #1677ff;" />
        </a-button>
      </a-layout-header>
  
      <!-- MOBILE DRAWER -->
      <a-drawer placement="right" :closable="true" :open="mobileMenuOpen" @close="mobileMenuOpen = false">
        <div class="logo-drawer">EduAgent</div>
        <a-menu mode="inline" :selectedKeys="[activeTab]" @click="handleMenuClick">
          <a-menu-item key="recommend"><target-outlined /> ស្វែងរកជំនាញ</a-menu-item>
          <a-menu-item key="chat"><message-outlined /> ប្រឹក្សាយោបល់ ២៤/៧</a-menu-item>
          <a-menu-item key="idphoto"><picture-outlined /> រូបថតសិស្ស 4×6</a-menu-item>
        </a-menu>
      </a-drawer>
  
      <!-- DESKTOP SIDEBAR -->
      <a-layout-sider v-if="!isMobile" width="260" theme="light" class="desktop-sider">
        <div class="logo">EduAgent AI</div>
        <a-menu mode="inline" :selectedKeys="[activeTab]" @click="e => activeTab = e.key">
          <a-menu-item key="recommend"><target-outlined /> <span>ស្វែងរកជំនាញ</span></a-menu-item>
          <a-menu-item key="chat"><message-outlined /> <span>ប្រឹក្សាយោបល់ ២៤/៧</span></a-menu-item>
          <a-menu-item key="idphoto"><picture-outlined /> <span>រូបថតសិស្ស 4×6</span></a-menu-item>
        </a-menu>
      </a-layout-sider>
  


      <!-- MAIN CONTENT -->
      <a-layout class="main-layout">
        <a-layout-content class="content-wrapper">
  
          <!-- ERROR ALERT -->
          <transition name="fade">
            <a-alert v-if="errorMessage" type="error" show-icon closable :message="errorMessage" class="global-alert" @close="errorMessage = ''" />
          </transition>
  
          <!-- ================= TAB: RECOMMENDATION ================= -->
          <div v-if="activeTab === 'recommend'" class="fade-in">
               <!-- (Same as previous code - kept short for brevity) -->
               <a-card class="glass-card" :bordered="false" title="🎓 ស្វែងរកជំនាញសិក្សា">
                  <a-result status="info" title="សូមចូលទៅកាន់ Chat ដើម្បីសាកសួរព័ត៌មានបន្ថែម" />
               </a-card>
          </div>
  
          <!-- ================= TAB: ID PHOTO ================= -->
          <div v-if="activeTab === 'idphoto'" class="fade-in">
               <!-- (Same as previous code) -->
               <a-card class="glass-card" :bordered="false" title="📸 ពិនិត្យរូបថត">
                   <a-result status="info" title="មុខងារពិនិត្យរូបថត កំពុងដំណើរការ..." />
               </a-card>
          </div>
  
          <!-- ================= TAB: CHAT AI (UPDATED) ================= -->
          <div v-if="activeTab === 'chat'" class="chat-container fade-in">
            <a-card class="glass-card chat-card" :bordered="false">
               <template #title>
                <div class="card-header">
                  <span role="img" aria-label="robot">🤖</span> EduMentor (បងប្រុស AI)
                </div>
              </template>
              
              <div class="chat-box" ref="chatBoxRef">
                <!-- Welcome Message with Avatar -->
                <div v-if="messages.length === 0" class="empty-chat-state">
                    <a-avatar :size="64" src="https://cdn-icons-png.flaticon.com/512/4712/4712027.png" />
                    <h3>សួស្តី! បងគឺ EduMentor</h3>
                    <p>បងអាចជួយណែនាំពីការរៀនសូត្រ និងសាលានានានៅកម្ពុជា។</p>
                </div>
  
                <!-- Message Loop -->
                <div v-for="(msg, i) in messages" :key="i" :class="['msg-row', msg.role]">
                  
                  <!-- AI Avatar (Left) -->
                  <a-avatar v-if="msg.role === 'assistant'" 
                      src="https://cdn-icons-png.flaticon.com/512/4712/4712027.png" 
                      class="avatar-icon" 
                  />
  
                  <!-- Message Bubble -->
                  <div class="msg-content">
                      <div class="sender-name">{{ msg.role === 'user' ? 'ប្អូន' : 'EduMentor' }}</div>
                      <!-- v-html handles the Markdown parsing -->
                      <div class="msg-bubble" v-html="parseMarkdown(msg.text)"></div>
                  </div>
  
                  <!-- User Avatar (Right) -->
                   <a-avatar v-if="msg.role === 'user'" 
                      style="background-color: #1677ff"
                      class="avatar-icon"
                  >
                      <template #icon><UserOutlined /></template>
                  </a-avatar>
  
                </div>
  
                <!-- Loading Indicator -->
                <div v-if="loading" class="msg-row assistant">
                   <a-avatar src="https://cdn-icons-png.flaticon.com/512/4712/4712027.png" class="avatar-icon" />
                   <div class="msg-bubble loading-bubble">
                      <span class="dot">.</span><span class="dot">.</span><span class="dot">.</span>
                   </div>
                </div>
              </div>
  
              <!-- Recommended Questions (Chips) -->
              <div class="suggestion-chips" v-if="!loading">
                  <div class="chip-scroll">
                      <button 
                          v-for="(q, index) in quickQuestions" 
                          :key="index" 
                          class="chip-btn" 
                          @click="sendMessage(q)"
                      >
                          {{ q }}
                      </button>
                  </div>
              </div>
  
              <!-- Input Area -->
              <div class="chat-input-area">
                <a-input-search
                  v-model:value="input"
                  placeholder="សួរអ្វីក៏បាន..."
                  enter-button
                  size="large"
                  :loading="loading"
                  @search="sendMessage(input)"
                >
                  <template #enterButton>
                     <a-button type="primary">
                       <send-outlined />
                     </a-button>
                  </template>
                </a-input-search>
              </div>
            </a-card>
          </div>
  
        </a-layout-content>
      </a-layout>
      
  </template>
  
  <script setup>
  import { ref, reactive, computed, nextTick } from 'vue'
  import axios from 'axios'
  import { 
   MessageOutlined, PictureOutlined, MenuOutlined,
  } from '@ant-design/icons-vue'
  import { Grid } from 'ant-design-vue';
  
  // --- Responsive Logic ---
  const useBreakpoint = Grid.useBreakpoint;
  const screens = useBreakpoint();
  const isMobile = computed(() => !screens.value.md);
  const mobileMenuOpen = ref(false);
  const handleMenuClick = (e) => { activeTab.value = e.key; mobileMenuOpen.value = false; }
  
  // --- State ---
  const activeTab = ref('chat') // Default to Chat for this demo
  const loading = ref(false)
  const errorMessage = ref('')
  const apiKey = import.meta.env.VITE_GEMINI_API_KEY
  const input = ref('')
  const chatBoxRef = ref(null)
  
  // --- Chat Data ---
  const messages = ref([
      { role: 'assistant', text: 'សួស្តីប្អូន! បងអាចជួយឆ្លើយសំណួរអំពី **សាលារៀន**, **អាហារូបករណ៍** និង **ការជ្រើសរើសជំនាញ** បាន។' }
  ])
  
  // --- Recommended Questions ---
  const quickQuestions = [
      "តើសាលា NUM មានប្រវត្តិយ៉ាងណា?",
      "តើជំនាញ IT រៀននៅសាលាណាល្អ?",
      "RUPP មានជំនាញអ្វីខ្លះ?",
      "សុំដឹងពីថ្លៃសិក្សានៅ SETEC",
      "តើធ្វើម៉េចទើបបានអាហារូបករណ៍?",
      "រៀនចប់ទី១២ គួរត្រៀមខ្លួនបែបណា?"
  ]
  
  // --- Helper: Simple Markdown Parser ---
  // Converts **bold**, * bullets, and newlines to HTML
  const parseMarkdown = (text) => {
      if (!text) return '';
      let html = text
          .replace(/\*\*(.*?)\*\*/g, '<b>$1</b>') // Bold
          .replace(/\*(.*?)\*/g, '<em>$1</em>')   // Italic
          .replace(/\n/g, '<br>');                 // Newlines
  
      // Handle Bullet Points (lines starting with *)
      // If the text contains bullet points, wrap in logic
      if (html.includes('<br>* ')) {
           html = html.replace(/<br>\* (.*?)(?=<br>|$)/g, '<li>$1</li>');
           // Wrap lists if multiple lis exist (simple heuristic)
           if (html.includes('<li>')) {
               html = html.replace(/(<li>.*<\/li>)/g, '<ul style="padding-left: 20px; margin: 5px 0;">$1</ul>');
           }
      } else if (html.startsWith('* ')) {
          // Single line bullet
          html = html.replace(/^\* (.*?)$/g, '<li>$1</li>');
           html = `<ul>${html}</ul>`;
      }
  
      return html;
  }
  
  // --- Chat Logic ---
  const scrollToBottom = () => {
      nextTick(() => {
          if(chatBoxRef.value) {
              chatBoxRef.value.scrollTop = chatBoxRef.value.scrollHeight
          }
      })
  }
  
  const sendMessage = async (textInput) => {
      const textToSend = typeof textInput === 'string' ? textInput : input.value;
      if (!textToSend.trim()) return
  
      messages.value.push({ role: 'user', text: textToSend })
      input.value = ''
      scrollToBottom()
      loading.value = true
  
      // System instruction to ensure AI formats nicely
      const systemPrompt = `
      You are EduMentor, a friendly Cambodian education consultant.
      Answer in Khmer language.
      Use Markdown formatting:
      - Use **bold** for university names or key terms.
      - Use lists (* item) when listing majors or requirements.
      - Keep answers concise and helpful.
      `
  
      try {
          const { data } = await axios.post(
              `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=${apiKey}`,
              {
                  systemInstruction: { parts: [{ text: systemPrompt }] },
                  contents: messages.value.map(m => ({
                      role: m.role === 'assistant' ? 'model' : 'user',
                      parts: [{ text: m.text }]
                  }))
              }
          )
          const aiText = data?.candidates?.[0]?.content?.parts?.[0]?.text
          messages.value.push({ role: 'assistant', text: aiText || "Error getting response." })
      } catch (err) {
          messages.value.push({ role: 'assistant', text: 'សូមអភ័យទោស មានបញ្ហាក្នុងការតភ្ជាប់។' })
      } finally {
          loading.value = false
          scrollToBottom()
      }
  }
  </script>
  
  <style scoped>
  /* Global */
  .app-layout { background: #f0f2f5; font-family: 'Battambang', 'Hanuman', sans-serif; }
  .logo { height: 64px; margin: 16px; background: linear-gradient(135deg, #1677ff 0%, #36cfc9 100%); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: white; font-weight: 900; font-size: 20px; }
  .logo-mobile { font-weight: 900; font-size: 18px; color: #1677ff; }
  .mobile-header { background: white; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
  
  /* Glass Card */
  .glass-card { background: rgba(255, 255, 255, 0.95); border-radius: 16px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05); }
  .card-header { font-size: 18px; font-weight: bold; color: #1a1a1a; }
  
  /* Chat Container */
  .chat-container { height: 85vh; display: flex; flex-direction: column; }
  .chat-card :deep(.ant-card-body) { display: flex; flex-direction: column; height: 100%; padding: 0; }
  
  .chat-box { flex: 1; overflow-y: auto; padding: 20px; background: #f4f6f8; scroll-behavior: smooth; }
  
  /* Empty State */
  .empty-chat-state { text-align: center; margin-top: 40px; color: #888; }
  .empty-chat-state h3 { margin-top: 10px; color: #333; }
  
  /* Messages */
  .msg-row { display: flex; align-items: flex-end; margin-bottom: 20px; gap: 10px; }
  .msg-row.user { flex-direction: row-reverse; }
  
  .avatar-icon { flex-shrink: 0; box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
  
  .msg-content { max-width: 75%; display: flex; flex-direction: column; }
  
  .sender-name { font-size: 11px; margin-bottom: 4px; color: #888; }
  .msg-row.user .sender-name { text-align: right; }
  
  .msg-bubble {
      padding: 12px 16px;
      border-radius: 16px;
      font-size: 15px;
      line-height: 1.6;
      word-wrap: break-word;
      position: relative;
      box-shadow: 0 1px 2px rgba(0,0,0,0.05);
  }
  
  /* User Bubble Style */
  .msg-row.user .msg-bubble {
      background: #1677ff;
      color: white;
      border-bottom-right-radius: 2px;
  }
  
  /* AI Bubble Style */
  .msg-row.assistant .msg-bubble {
      background: white;
      color: #2c3e50;
      border-bottom-left-radius: 2px;
  }
  
  /* Markdown Styles inside Bubble */
  .msg-bubble :deep(b), .msg-bubble :deep(strong) { font-weight: 700; color: inherit; }
  .msg-bubble :deep(ul) { margin-left: 20px; margin-bottom: 0; }
  .msg-bubble :deep(li) { margin-bottom: 4px; }
  
  /* Suggestion Chips */
  .suggestion-chips {
      padding: 10px 15px;
      background: white;
      border-top: 1px solid #f0f0f0;
  }
  .chip-scroll {
      display: flex;
      gap: 10px;
      overflow-x: auto;
      padding-bottom: 5px;
      scrollbar-width: none; /* Hide scrollbar Firefox */
  }
  .chip-scroll::-webkit-scrollbar { display: none; /* Hide scrollbar Chrome */ }
  
  .chip-btn {
      white-space: nowrap;
      background: #f0f7ff;
      border: 1px solid #d6e4ff;
      color: #1677ff;
      padding: 6px 14px;
      border-radius: 20px;
      cursor: pointer;
      font-size: 13px;
      transition: all 0.2s;
  }
  .chip-btn:hover { background: #1677ff; color: white; }
  
  /* Input Area */
  .chat-input-area { padding: 15px; background: white; border-top: 1px solid #eee; }
  
  /* Animations */
  .fade-in { animation: fadeIn 0.4s ease-in-out; }
  @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
  
  .loading-bubble .dot { animation: jump 1.4s infinite; display: inline-block; margin: 0 2px; color: #888; }
  @keyframes jump { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-4px); } }
  </style>





