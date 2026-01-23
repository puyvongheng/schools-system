<template>
  <a-layout style="min-height: 100vh">
    <!-- Sidebar -->
    <a-layout-sider width="260" theme="light">
      <div class="logo">EduAgent</div>
      <a-menu
        mode="inline"
        :selectedKeys="[activeTab]"
        @click="e => activeTab = e.key"
      >
        <a-menu-item key="recommend">
          <target-outlined />
          ស្វែងរកជំនាញ
        </a-menu-item>
        <a-menu-item key="chat">
          <message-outlined />
          ប្រឹក្សាយោបល់ ២៤/៧
        </a-menu-item>

              <a-menu-item key="idphoto">
                    <picture-outlined />
                    រូបថតសិស្ស 4×6
                </a-menu-item>
    

      </a-menu>

    </a-layout-sider>

    <!-- Main -->
    <a-layout>
      <a-layout-content style="padding: 24px">
        <!-- RECOMMEND TAB -->
        <div v-if="activeTab === 'recommend'">
          <a-card title="តើប្អូនគួររៀនជំនាញអ្វី?" :loading="loading">
            <a-form layout="vertical">

                          <a-form-item label="មុខវិជ្ជាដែលពូកែ">
                                <a-select v-model:value="form.subject" mode="tags" placeholder="ជ្រើសរើស ឬវាយបញ្ចូល"
                                    style="width: 100%">
                                    <a-select-option value="គណិតវិទ្យា">គណិតវិទ្យា</a-select-option>
                                    <a-select-option value="រូបវិទ្យា">រូបវិទ្យា</a-select-option>
                                    <a-select-option value="អក្សរសាស្ត្រ">អក្សរសាស្ត្រ</a-select-option>
                                    <a-select-option value="ជីវវិទ្យា">ជីវវិទ្យា</a-select-option>
                                </a-select>
                            </a-form-item>
                         <a-form-item label="ចំណូលចិត្ត">
                                <a-select v-model:value="form.hobby" mode="tags" placeholder="ជ្រើសរើស ឬវាយបញ្ចូល"
                                    style="width: 100%">
                                    <a-select-option value="លេងហ្គេម">លេងហ្គេម</a-select-option>
                                    <a-select-option value="អានសៀវភៅ">អានសៀវភៅ</a-select-option>
                                    <a-select-option value="គូររូប">គូររូប</a-select-option>
                                    <a-select-option value="Coding">Coding</a-select-option>
                                </a-select>
                            </a-form-item>

            
             <a-form-item label="អត្តចរិត">
                                <a-select v-model:value="form.personality" mode="tags" placeholder="ជ្រើសរើស ឬវាយបញ្ចូល"
                                    style="width: 100%">
                                    <a-select-option value="ច្នៃប្រឌិត">ច្នៃប្រឌិត</a-select-option>
                                    <a-select-option value="ស្ងៀមស្ងាត់">ស្ងៀមស្ងាត់</a-select-option>
                                    <a-select-option value="ចូលចិត្តនិយាយ">ចូលចិត្តនិយាយ</a-select-option>
                                    <a-select-option value="Logical">Logical</a-select-option>
                                </a-select>
                            </a-form-item>


                          <a-form-item label="ក្តីស្រមៃ">
                                <a-select v-model:value="form.dream" mode="combobox" placeholder="វាយ ឬជ្រើសរើស"
                                    style="width: 100%">
                                    <a-select-option value="វិស្វករ">វិស្វករ</a-select-option>
                                    <a-select-option value="អ្នកជំនួញ">អ្នកជំនួញ</a-select-option>
                                    <a-select-option value="Programmer">Programmer</a-select-option>
                                </a-select>
                            </a-form-item>


          

              <a-button
                type="primary"
                block
                :loading="loading"
                @click="getRecommendation"
              >
                វិភាគរកជំនាញ
              </a-button>
            </a-form>
          </a-card>

          <a-row v-if="results" gutter="16" style="margin-top: 24px">
            <a-col
              v-for="(item, i) in results"
              :key="i"
              :span="8"
            >
                           <a-card class="result-card" hoverable>
                                <div class="result-icon">{{ item.icon }}</div>

                                <div class="result-major">
                                    {{ item.major }}
                                </div>

                                <div class="result-reason">
                                    {{ item.reason }}
                                </div>

                                <div class="future-section">
                                    <div class="future-title">
                                        🚀 អនាគតអាចធ្វើអីបាន?
                                    </div>

                                    <ul class="future-list">
                                        <li v-for="job in item.potential_careers" :key="job">
                                            {{ job }}
                                        </li>
                                    </ul>
                                </div>
                            </a-card>

          

            </a-col>
          </a-row>


        </div>











        <div v-if="activeTab === 'idphoto'">
                    <a-card title="បង្កើតរូបថតសិស្ស 4×6">

                        <a-alert v-if="errorMessage" type="error" show-icon closable :message="errorMessage"
                            style="margin-bottom: 16px" @close="errorMessage = ''" />

                      <a-upload accept="image/*" :before-upload="handleBeforeUpload" :show-upload-list="false">
                            <a-button>បញ្ចូលរូបថត</a-button>
                        </a-upload>


                        <a-button type="primary" block style="margin-top: 16px" :loading="photoStatus === 'processing'"
                            @click="createIDPhoto">
                            បង្កើតរូបថត 4×6
                        </a-button>

                        <div v-if="photoStatus === 'completed'" style="margin-top: 24px">
                            <h4>លទ្ធផល</h4>
                            <img :src="resultImage" style="max-width: 100%; border-radius: 8px" />
                        </div>
                        <img :src="base64" style="max-width: 100%; border-radius: 8px" />



                    </a-card>
                </div>


    

        <!-- CHAT TAB -->
        <div v-else>
          <a-card title="បងប្រុស AI">
            <div class="chat-box">
              <div
                v-for="(msg, i) in messages"
                :key="i"
                :class="['msg', msg.role]"
              >
                {{ msg.text }}
              </div>
            </div>

            <a-input-search
              v-model:value="input"
              enter-button="Send"
              :loading="loading"
              @search="sendMessage"
            />
          </a-card>
        </div>
      </a-layout-content>
    </a-layout>
  </a-layout>
   <a-alert v-if="errorMessage" type="error" show-icon closable :message="errorMessage" style="margin-bottom: 16px"
        @close="errorMessage = ''" />
  
<pre>{{ form }}</pre>
</template>

<script setup>
import { ref, reactive } from 'vue'
import axios from 'axios'
import {
  MessageOutlined
    } from '@ant-design/icons-vue'




    const errorMessage = ref('')

const activeTab = ref('recommend')
const loading = ref(false)

const form = reactive({
  subject: '',
  hobby: '',
  personality: '',
  dream: ''
})


const results = ref(null)

const messages = ref([
  { role: 'assistant', text: 'សួស្តីប្អូន! បងជួយណែនាំផ្លូវអនាគតបាន 🙂' }
])

const input = ref('')
const apiKey = 'AIzaSyD5DF71-FWOxEi5F74H1mEIX4pZ94F3rbA'

    const getRecommendation = async () => {
        loading.value = true
        errorMessage.value = ''

        const prompt = `
Based on these details:
Favorite subject: ${form.subject}
Hobby: ${form.hobby}
Personality: ${form.personality}
Dream: ${form.dream}

Recommend 3 university majors suitable for this student in Cambodia.
Format the response as JSON with this structure:
{ "recommendations": [{ "major": "Title", "reason": "Why", "potential_careers": ["Job 1", "Job 2"], "icon": "emoji" }] }
Give reasons in Khmer.
`

        try {
            const { data } = await axios.post(
                `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-preview-09-2025:generateContent?key=${apiKey}`,
                {
                    contents: [{ parts: [{ text: prompt }] }],
                    generationConfig: { responseMimeType: 'application/json' }
                }
            )

            const rawText = data?.candidates?.[0]?.content?.parts?.[0]?.text

            if (!rawText) {
                throw new Error('AI មិនបានបញ្ជូនទិន្នន័យត្រឹមត្រូវ')
            }

            const parsed = JSON.parse(rawText)

            if (!parsed.recommendations) {
                throw new Error('ទម្រង់ទិន្នន័យ AI មិនត្រឹមត្រូវ')
            }

            results.value = parsed.recommendations

        } catch (err) {
            console.error(err)

            errorMessage.value =
                'មានបញ្ហាកើតឡើងពេលវិភាគ។ សូមព្យាយាមម្ដងទៀត ឬបំពេញព័ត៌មានឲ្យច្បាស់។'
        } finally {
            loading.value = false
        }
    }


    const systemPrompt = `
You are a warm, supportive, and knowledgeable Education Consultant in Cambodia.
You speak Khmer naturally like a human older brother or mentor.
You help students find the right major and university.
Be encouraging, practical, and logical.
`



    const sendMessage = async () => {
        if (!input.value.trim()) return

        const userText = input.value

        messages.value.push({ role: 'user', text: userText })
        input.value = ''
        loading.value = true

        try {
            const { data } = await axios.post(
                `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-preview-09-2025:generateContent?key=${apiKey}`,
                {
                    systemInstruction: {
                        parts: [{ text: systemPrompt }]
                    },
                    contents: [
                        {
                            role: 'user',
                            parts: [{ text: userText }]
                        }
                    ]
                }
            )

            const aiText =
                data?.candidates?.[0]?.content?.parts?.[0]?.text

            if (!aiText) {
                throw new Error('AI response empty')
            }

            messages.value.push({
                role: 'assistant',
                text: aiText
            })

        } catch (err) {
            console.error(err)

            messages.value.push({
                role: 'assistant',
                text: 'សុំទោសប្អូន បងមិនអាចឆ្លើយបាននៅពេលនេះទេ សូមសាកម្ដងទៀត 🙏'
            })
        } finally {
            loading.value = false
        }
    }











    const handleBeforeUpload = (file) => {
        const reader = new FileReader()
        reader.onload = () => {
            // FULL data URL
            base64.value = reader.result
        }
        reader.readAsDataURL(file)

        return false // stop auto upload
    }



    const base64 = ref('')
    const resultImage = ref('')
    const photoStatus = ref('idle')
    // idle | processing | completed | error
    // --- ផ្នែក Logic ក្នុង createIDPhoto ---

    const createIDPhoto = async () => {
        if (!base64.value) {
            errorMessage.value = 'សូមបញ្ចូលរូបថតមុន'
            return
        }

        photoStatus.value = 'processing'
        errorMessage.value = ''
        resultImage.value = ''

        const rawBase64 = base64.value.split(',')[1]


        const prompt = `
You are a professional student ID photo inspector in Cambodia.

TASK:
Analyze the provided photo and check if it is suitable for a Cambodian student ID photo (4x6).

CHECK THESE RULES:
1. Background must be solid royal blue.
2. Clothing must be white formal student uniform.
3. Face must be centered and facing forward.
4. Expression must be neutral or slight smile.
5. Lighting must be clear with no heavy shadows.

OUTPUT FORMAT (in Khmer):
- Overall status: Suitable / Not Suitable
- Problems found (bullet list)
- Clear instructions to fix the photo
`

        const payload = {
            contents: [{
                parts: [
                    { text: prompt },
                    { inlineData: { mimeType: "image/png", data: base64 } }
                ]
            }],
            generationConfig: { responseModalities: ["IMAGE"] }
        };



        try {
            const res = await fetch(
                `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-image-preview:generateContent?key=${apiKey}`,
                {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                }
            )

            const json = await res.json()
            const generatedBase64 = result.candidates?.[0]?.content?.parts?.find(p => p.inlineData)?.inlineData?.data;

            if (generatedBase64) {
                setResultImage(`data:image/png;base64,${generatedBase64}`);
                setStatus('completed');
            }

         

            photoStatus.value = 'completed'

        } catch (err) {
            console.error(err)
            photoStatus.value = 'error'
            errorMessage.value =
                'AI មិនអាចពិនិត្យរូបថតនេះបានទេ សូមសាកម្ដងទៀត'
        }
    }




</script>

<style scoped>
.logo {
  padding: 20px;
  font-weight: 900;
  text-align: center;
}

.chat-box {
  max-height: 400px;
  overflow-y: auto;
  margin-bottom: 16px;
}

.msg {
  padding: 10px;
  margin-bottom: 8px;
  border-radius: 8px;
}

.msg.user {
  background: #1677ff;
  color: white;
  text-align: right;
}
    .result-card {
        border-left: 6px solid #1677ff;
        transition: all 0.25s ease;
    }

    .result-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px rgba(22, 119, 255, 0.15);
    }

    .result-icon {
        font-size: 36px;
        margin-bottom: 8px;
    }

    .result-major {
        font-weight: 800;
        font-size: 16px;
        margin-bottom: 6px;
    }

    .result-reason {
        font-size: 13px;
        color: #555;
        margin-bottom: 12px;
        line-height: 1.6;
    }

    /* Future section */
    .future-section {
        margin-top: 12px;
        padding-top: 10px;
        border-top: 1px dashed #e5e7eb;
    }

    .future-title {
        font-size: 12px;
        font-weight: 700;
        color: #1677ff;
        margin-bottom: 6px;
    }

    .future-list {
        padding-left: 16px;
        margin: 0;
    }

    .future-list li {
        font-size: 12px;
        margin-bottom: 4px;
    }


</style>
