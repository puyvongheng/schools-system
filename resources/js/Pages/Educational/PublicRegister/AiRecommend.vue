<template>
    <div class="recommend-container fade-in">
      
      <!-- 1. INPUT FORM CARD -->
      <a-card class="glass-card main-card" :bordered="false">
        <template #title>
          <div class="card-header">
            <span role="img" aria-label="student">🎓</span> វិភាគជំនាញសិក្សា (សាលាយើង)
          </div>
        </template>
  
        <a-form layout="vertical">
          <a-row :gutter="[24, 24]">
            <a-col :xs="24" :md="12">
              <a-form-item label="មុខវិជ្ជាដែលពូកែ">
                <a-select v-model:value="form.subject" mode="tags" placeholder="ជ្រើសរើស..." style="width: 100%" :options="options.subjects" size="large" />
              </a-form-item>
            </a-col>
            <a-col :xs="24" :md="12">
              <a-form-item label="ចំណូលចិត្ត (Hobby)">
                <a-select v-model:value="form.hobby" mode="tags" placeholder="ជ្រើសរើស..." style="width: 100%" :options="options.hobbies" size="large" />
              </a-form-item>
            </a-col>
            <a-col :xs="24" :md="12">
              <a-form-item label="អត្តចរិត">
                <a-select v-model:value="form.personality" mode="tags" placeholder="ជ្រើសរើស..." style="width: 100%" :options="options.personalities" size="large" />
              </a-form-item>
            </a-col>
            <a-col :xs="24" :md="12">
              <a-form-item label="ក្តីស្រមៃ">
                <a-select v-model:value="form.dream" mode="tags" placeholder="ជ្រើសរើស..." style="width: 100%" :options="options.dreams" size="large" />
              </a-form-item>
            </a-col>
          </a-row>
  
          <a-alert v-if="errorMessage" type="error" show-icon :message="errorMessage" style="margin: 15px 0" />
          
          <!-- បង្ហាញស្ថានភាពទិន្នន័យសាលា -->
          <div v-if="schoolMajors.length === 0" style="color: orange; margin-bottom: 10px; font-size: 12px;">
              * កំពុងតភ្ជាប់ទៅប្រព័ន្ធគ្រប់គ្រងសាលា...
          </div>
          <div v-else style="color: green; margin-bottom: 10px; font-size: 12px;">
              * មានទិន្នន័យជំនាញចំនួន {{ schoolMajors.length }} ពីសាលារួចរាល់
          </div>
  
          <a-button type="primary" size="large" block :loading="loading" class="action-btn" @click="getRecommendation" :disabled="schoolMajors.length === 0">
            {{ loading ? 'កំពុងវិភាគ...' : '🚀 ស្វែងរកជំនាញក្នុងសាលាយើង' }}
          </a-button>
        </a-form>
      </a-card>
  
      <!-- 2. RESULTS SECTION -->
      <div v-if="results" ref="resultsSection" class="results-container fade-in-up">
        <a-divider>
          <h3 class="result-header">✨ ជំនាញនៅសាលាយើងដែលសាកសម</h3>
        </a-divider>
  
        <a-row :gutter="[24, 24]">
          <a-col v-for="(item, i) in results" :key="i" :xs="24" :sm="12" :md="8">
            
            <a-card class="result-card" hoverable :bordered="false">
              <div class="card-icon-wrapper">
                <div class="icon-circle">{{ item.icon || '🏫' }}</div>
              </div>
  
              <div class="card-content">
                  <!-- បង្ហាញឈ្មោះជំនាញពិតពី Database -->
                  <h3 class="major-title">{{ item.matched_school_major }}</h3>
                  
                  <a-tag color="cyan" style="margin-bottom: 10px;">{{ item.degree_level }}</a-tag>
  
                  <p class="major-reason">{{ item.reason }}</p>
                  
                  <div class="career-box">
                      <h4>💼 អាជីពអនាគត:</h4>
                      <div class="tags-cloud">
                          <a-tag color="blue" v-for="job in item.potential_careers" :key="job">
                              {{ job }}
                          </a-tag>
                      </div>
                  </div>
  
                  <!-- ប៊ូតុងចុះឈ្មោះ ឬមើលតម្លៃ -->
                  <div style="margin-top: 15px;">
                     <a-button type="dashed" block>តម្លៃសិក្សា: {{ item.fee }}</a-button>
                  </div>
              </div>
            </a-card>
  
          </a-col>
        </a-row>
      </div>
  
    </div>
  </template>
  
  <script setup>
  import { ref, reactive, nextTick, onMounted } from 'vue'
  import axios from 'axios'
  
  // --- State ---
  const loading = ref(false)
  const errorMessage = ref('')
  const results = ref(null)
  const resultsSection = ref(null)
  const apiKey = import.meta.env.VITE_GEMINI_API_KEY
  const schoolMajors = ref([]) // រក្សាទុកទិន្នន័យជំនាញពី API
  
  const form = reactive({ subject: [], hobby: [], personality: [], dream: [] })
  
  // Options សម្រាប់ Dropdown
  const options = {
      subjects: [{value: 'គណិតវិទ្យា'}, {value: 'រូបវិទ្យា'}, {value: 'អក្សរសាស្ត្រ'}, {value: 'ភាសាអង់គ្លេស'}, {value: 'Technology'}],
      hobbies: [{value: 'Coding'}, {value: 'Design'}, {value: 'Research'}, {value: 'Management'}, {value: 'Speaking'}],
      personalities: [{value: 'Introvert'}, {value: 'Extrovert'}, {value: 'Creative'}, {value: 'Logical'}],
      dreams: [{value: 'Developer'}, {value: 'Manager'}, {value: 'Teacher'}, {value: 'Entrepreneur'}]
  }
  
  // 1. ទាញយកទិន្នន័យជំនាញពី API ពេលបើកកម្មវិធី
  const fetchSchoolMajors = async () => {
      try {
          // ប្រើ URL API របស់អ្នក
          const res = await axios.get('/major-degree-levels')
          if (res.data.status) {
              schoolMajors.value = res.data.data
              console.log("Majors loaded:", schoolMajors.value.length)
          }
      } catch (err) {
          console.error("Error fetching majors:", err)
          errorMessage.value = "មិនអាចភ្ជាប់ទៅកាន់ប្រព័ន្ធទិន្នន័យសាលាបានទេ។ (Check API)"
      }
  }
  
  // ហៅ function ពេល Component ដំណើរការ
  onMounted(() => {
      fetchSchoolMajors()
  })
  
  // 2. វិភាគ AI ដោយផ្អែកលើទិន្នន័យសាលា
  const getRecommendation = async () => {
      if (form.subject.length === 0 && form.hobby.length === 0) {
          errorMessage.value = "សូមបំពេញព័ត៌មានយ៉ាងតិចមួយ!"
          return;
      }
      
      loading.value = true
      errorMessage.value = ''
      results.value = null 
  
      // រៀបចំបញ្ជីជំនាញរបស់សាលាជាអក្សរ ដើម្បីឱ្យ AI ស្គាល់
      const availableMajorsText = schoolMajors.value.map(m => 
          `- ID: ${m.id}, Name: "${m.major.name}", Degree: "${m.degree_level.name}", Fee: "${m.tuition_fee}"`
      ).join('\n')
  
      const prompt = `
      Role: School Admission Counselor for OUR SCHOOL.
      
      User Profile:
      Subjects: ${form.subject}
      Hobbies: ${form.hobby}
      Personality: ${form.personality}
      Dream: ${form.dream}
  
      AVAILABLE MAJORS IN OUR SCHOOL (You MUST choose from this list ONLY):
      ${availableMajorsText}
  
      Task:
      Select top 3 majors from the list above that best fit the user.and   Select top 4 majors in cambodia and world
  
      Output format (Strict JSON):
      {
        "recommendations": [
          {
            "matched_school_major": "Exact Name from list",
            "degree_level": "Degree from list",
            "fee": "Fee from list",
            "reason": "Why this fits (in Khmer)",
            "potential_careers": ["Job1", "Job2"],
            "icon": "Emoji"
          }
        ]
      }
      `
  
      try {
          const { data } = await axios.post(
            `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=${apiKey}`,
            { 
                contents: [{ parts: [{ text: prompt }] }], 
                generationConfig: { responseMimeType: "application/json" } 
            }
          )
          
          const parsedData = JSON.parse(data?.candidates?.[0]?.content?.parts?.[0]?.text)
          
          if (parsedData.recommendations) {
              results.value = parsedData.recommendations
              nextTick(() => {
                  resultsSection.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
              })
          }
      } catch (err) {
          console.error(err)
          errorMessage.value = "មានបញ្ហាបច្ចេកទេសក្នុងការវិភាគ។"
      } finally {
          loading.value = false
      }
  }
  </script>
  
  <style scoped>
  /* រក្សារចនាប័ទ្មដើមរបស់អ្នក */
  .recommend-container { padding-bottom: 40px; }
  .glass-card { border-radius: 16px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05); }
  .card-header { font-size: 20px; font-weight: 800; color: #1677ff; display: flex; align-items: center; gap: 10px; }
  .action-btn { margin-top: 24px; height: 50px; font-weight: bold; border-radius: 12px; font-size: 16px; box-shadow: 0 4px 15px rgba(22, 119, 255, 0.3); transition: all 0.3s ease; }
  .action-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(22, 119, 255, 0.4); }
  .results-container { margin-top: 40px; }
  .result-header { font-size: 18px; font-weight: bold; color: #555; }
  .result-card { border-radius: 16px; text-align: center; border: 1px solid #f0f0f0; background: white; height: 100%; transition: all 0.3s ease; overflow: hidden; position: relative; }
  .result-card:hover { transform: translateY(-8px); box-shadow: 0 12px 24px rgba(0, 0, 0, 0.1); border-color: #1677ff; }
  .result-card::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 6px; background: linear-gradient(90deg, #1677ff, #36cfc9); }
  .card-icon-wrapper { margin-top: 15px; display: flex; justify-content: center; }
  .icon-circle { width: 70px; height: 70px; background: #e6f7ff; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 36px; box-shadow: 0 4px 10px rgba(22, 119, 255, 0.15); }
  .card-content { padding: 10px; }
  .major-title { margin: 15px 0 5px; font-size: 18px; font-weight: 800; color: #1a1a1a; }
  .major-reason { color: #666; font-size: 14px; line-height: 1.6; min-height: 45px; }
  .career-box { margin-top: 15px; background: #fafafa; padding: 12px; border-radius: 8px; }
  .career-box h4 { font-size: 13px; color: #888; margin-bottom: 8px; font-weight: 600; text-transform: uppercase; }
  .tags-cloud { display: flex; flex-wrap: wrap; gap: 6px; justify-content: center; }
  .fade-in { animation: fadeIn 0.6s ease-out; }
  .fade-in-up { animation: fadeInUp 0.8s ease-out; }
  @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
  @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
  </style>





