<template>
  <a-card class="!rounded-3xl shadow-sm border-0 bg-gradient-to-br from-indigo-50 to-purple-50 dark:from-indigo-950/20 dark:to-purple-950/20" :bordered="false">
    <div class="flex items-start justify-between mb-4">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-500 to-purple-500 flex items-center justify-center text-white shadow-lg shadow-indigo-200 dark:shadow-none">
          <RobotOutlined class="text-xl" />
        </div>
        <div>
          <h3 class="text-lg font-bold text-slate-800 dark:text-white m-0 flex items-center gap-2">
            AI សង្ខេបលទ្ធផល (AI Summary)
            <a-tag color="purple" class="!rounded-full border-0">Beta</a-tag>
          </h3>
          <p class="text-xs text-slate-500 m-0">បង្កើតការសង្ខេបដោយស្វ័យប្រវត្តិជាមួយ DeepSeek AI</p>
        </div>
      </div>
      <a-button 
        type="primary" 
        class="!bg-gradient-to-r !from-indigo-500 !to-purple-500 border-0 shadow-md flex items-center gap-2 !rounded-xl"
        @click="generateSummary" 
        :loading="loading"
        size="large"
      >
        <template #icon><ThunderboltOutlined v-if="!loading" /></template>
        {{ summary ? 'បង្កើតម្តងទៀត (Regenerate)' : 'បង្កើតសេចក្តីសង្ខេប (Generate)' }}
      </a-button>
    </div>

    <div v-if="error" class="mb-4">
      <a-alert :message="error" type="error" show-icon />
    </div>

    <div v-if="summary" class="bg-white/60 dark:bg-slate-900/40 backdrop-blur-sm rounded-2xl p-6 border border-white/40 dark:border-slate-700/40 shadow-inner">
      <div class="prose prose-sm dark:prose-invert max-w-none whitespace-pre-line leading-relaxed" v-html="formattedSummary"></div>
    </div>
    
    <div v-else-if="!loading" class="text-center py-8 opacity-50 flex flex-col items-center gap-3">
      <RobotOutlined class="text-4xl text-indigo-300" />
      <span class="text-sm">សូមចុចប៊ូតុង "បង្កើតសេចក្តីសង្ខេប" ដើម្បីឲ្យ AI វិភាគទិន្នន័យវាយតម្លៃនេះ។</span>
    </div>

    <div v-if="loading" class="flex flex-col items-center justify-center py-8 gap-4">
      <div class="relative w-12 h-12">
        <div class="absolute inset-0 rounded-full border-t-2 border-indigo-500 animate-spin"></div>
        <div class="absolute inset-2 rounded-full border-b-2 border-purple-500 animate-spin" style="animation-direction: reverse;"></div>
        <RobotOutlined class="absolute inset-0 flex items-center justify-center text-indigo-500 opacity-50 animate-pulse" />
      </div>
      <span class="text-sm font-medium text-transparent bg-clip-text bg-gradient-to-r from-indigo-500 to-purple-500 animate-pulse">
        AI កំពុងវិភាគទិន្នន័យ...
      </span>
    </div>
  </a-card>
</template>

<script setup>
import { ref, computed } from 'vue'
import { RobotOutlined, ThunderboltOutlined } from '@ant-design/icons-vue'

const props = defineProps({
  teacherName: {
    type: String,
    required: true
  },
  evaluations: {
    type: Array,
    default: () => []
  },
  scoreSummary: {
    type: Object,
    default: () => ({})
  },
  criteriaBreakdown: {
    type: Array,
    default: () => []
  }
})

const API_KEY = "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"
const API_URL = "https://openrouter.ai/api/v1/chat/completions"

const loading = ref(false)
const summary = ref('')
const error = ref('')

const formattedSummary = computed(() => {
  if (!summary.value) return ''
  // Basic markdown formatting to HTML for simple rendering
  let text = summary.value
  text = text.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
  text = text.replace(/\*(.*?)\*/g, '<em>$1</em>')
  text = text.replace(/### (.*?)\n/g, '<h3 class="text-indigo-600 dark:text-indigo-400 font-bold mt-4 mb-2 text-base">$1</h3>\n')
  text = text.replace(/## (.*?)\n/g, '<h2 class="text-indigo-700 dark:text-indigo-300 font-bold mt-5 mb-3 text-lg">$1</h2>\n')
  text = text.replace(/- (.*?)\n/g, '<li class="ml-4 list-disc marker:text-indigo-400">$1</li>\n')
  return text
})

const buildPrompt = () => {
  const goodPoints = props.evaluations
    .filter(e => e.good_points)
    .map(e => `- ${e.good_points}`)
    .join('\n')

  const improvements = props.evaluations
    .filter(e => e.improvements)
    .map(e => `- ${e.improvements}`)
    .join('\n')

  const scoreText = `
ពិន្ទុសរុប (Overall Score): ${props.scoreSummary?.combined_avg?.toFixed(2) || 'N/A'}/5.00
និទ្ទេស (Grade): ${props.scoreSummary?.grade || 'N/A'}
ពិន្ទុពីនិស្សិត (Student Score): ${props.scoreSummary?.student_avg?.toFixed(2) || 'N/A'}/5.00
ពិន្ទុពីថ្នាក់ដឹកនាំ (Management Score): ${props.scoreSummary?.management_avg?.toFixed(2) || 'N/A'}/5.00
ការចូលរួមរបស់និស្សិត (Student Participation): ${props.scoreSummary?.student_response_count || 0} / ${props.scoreSummary?.student_limit || 0} នាក់
ការចូលរួមរបស់ថ្នាក់ដឹកនាំ (Management Participation): ${props.scoreSummary?.management_response_count || 0} / ${props.scoreSummary?.management_limit || 0} នាក់
`
  const studentCriteriaList = (props.criteriaBreakdown || [])
    .filter(c => c.evaluator_type === 'student')
    .map(c => `- ${c.question} (សំណួរ ${c.code}): ${parseFloat(c.avg_score).toFixed(2)}/5.00`)
    .join('\n')

  const managementCriteriaList = (props.criteriaBreakdown || [])
    .filter(c => c.evaluator_type === 'management')
    .map(c => `- ${c.question} (សំណួរ ${c.code}): ${parseFloat(c.avg_score).toFixed(2)}/5.00`)
    .join('\n')

  return `អ្នកគឺជាអ្នកជំនាញវាយតម្លៃគុណភាពអប់រំ។ សូមសង្ខេបលទ្ធផលវាយតម្លៃរបស់គ្រូបង្រៀនឈ្មោះ "${props.teacherName}" ជាភាសាខ្មែរ ដោយផ្អែកលើទិន្នន័យខាងក្រោម៖

១. ពិន្ទុទទួលបាន និង ការចូលរួម (Scores & Participation):
${scoreText}

២. ពិន្ទុតាមលក្ខខណ្ឌនិស្សិត (Student Criteria Scores):
${studentCriteriaList || 'គ្មានទិន្នន័យ'}

៣. ពិន្ទុតាមលក្ខខណ្ឌថ្នាក់ដឹកនាំ (Management Criteria Scores):
${managementCriteriaList || 'គ្មានទិន្នន័យ'}

៤. ចំណុចល្អ (Good Points) ពីអ្នកវាយតម្លៃ៖
${goodPoints || 'គ្មានមតិ'}

៥. ចំណុចត្រូវកែលម្អ (Improvements) ពីអ្នកវាយតម្លៃ៖
${improvements || 'គ្មានមតិ'}

សូមរៀបចំការសង្ខេបឲ្យមានលក្ខណៈវិជ្ជាជីវៈ ងាយយល់ និងចែកជាផ្នែកៗឲ្យបានច្បាស់លាស់៖
- សេចក្តីផ្តើម
- ការវិភាគលើចំនួនអ្នកចូលរួម៖ សូមគណនាភាគរយនៃការចូលរួម។
  * បើការចូលរួមក្រោម ៥០% គឺមានន័យថា "មិនអាចយកជាការបានទេ (Not Reliable)" ហើយអ្នកត្រូវតែសរសេរការព្រមាននេះដោយប្រើ HTML នេះ៖ <span class="text-red-500 font-bold">...</span>
  * បើការចូលរួមចន្លោះ ៥០% ទៅ ៧៩% គឺ "អាចទទួលយកបាន (Acceptable)" សូមប្រើ៖ <span class="text-amber-500 font-bold">...</span>
  * បើការចូលរួម ៨០% ឡើងទៅ គឺ "ល្អនិងទុកចិត្តបាន (Highly Reliable)" សូមប្រើ៖ <span class="text-emerald-500 font-bold">...</span>
- ការវិភាគចំណុចខ្លាំងនិងខ្សោយ៖ សូមប្រៀបធៀប លក្ខខណ្ឌនិស្សិត និង លក្ខខណ្ឌថ្នាក់ដឹកនាំ ថាសំណួរណាដែលគ្រូទទួលបានពិន្ទុតិចបំផុត ឬច្រើនបំផុត រួចយកមកធៀប (Cross-reference) ជាមួយមតិយោបល់ក្នុង "ចំណុចល្អ" និង "ចំណុចត្រូវកែលម្អ"។ តើមតិយោបល់និងពិន្ទុស៊ីគ្នាដែរឬទេ?
- សេចក្តីសន្និដ្ឋាន និង អនុសាសន៍
សូមប្រើសញ្ញា ### សម្រាប់ចំណងជើងរង។`
}

const generateSummary = async () => {
  loading.value = true
  error.value = ''
  
  try {
    const prompt = buildPrompt()
    
    const response = await fetch(API_URL, {
      method: "POST",
      headers: {
        "Authorization": `Bearer ${API_KEY}`,
        "Content-Type": "application/json",
        "HTTP-Referer": window.location.href, // Recommended by OpenRouter
        "X-Title": "Teacher Evaluation System" // Recommended by OpenRouter
      },
      body: JSON.stringify({
        model: "deepseek/deepseek-chat",
        messages: [
          {
            role: "system",
            content: "You are a professional educational evaluator. Always respond in Khmer language in a professional and constructive tone."
          },
          {
            role: "user",
            content: prompt
          }
        ]
      })
    })

    if (!response.ok) {
      throw new Error(`API Error: ${response.status} ${response.statusText}`)
    }

    const data = await response.json()
    
    if (data.choices && data.choices.length > 0) {
      summary.value = data.choices[0].message.content
    } else {
      throw new Error("មិនមានការឆ្លើយតបពី AI ទេ (No response from AI)")
    }
    
  } catch (err) {
    error.value = "មានបញ្ហាក្នុងការទាក់ទង AI (Error generating summary): " + err.message
    console.error(err)
  } finally {
    loading.value = false
  }
}
</script>
