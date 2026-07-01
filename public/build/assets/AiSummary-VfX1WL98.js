import{bd as b,an as S,d as A,be as N,Z as T,ac as B}from"./vendor-ui-BXdt4zPo.js";import{h as v,e as I,aA as i,aE as _,aC as m,aL as r,B as l,u,X as y,aM as j,aN as p,aB as g}from"./vendor-core-rg-3LMa_.js";const C={class:"flex items-start justify-between mb-4"},P={class:"flex items-center gap-3"},E={class:"w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-500 to-purple-500 flex items-center justify-center text-white shadow-lg shadow-indigo-200 dark:shadow-none"},F={class:"text-lg font-bold text-slate-800 dark:text-white m-0 flex items-center gap-2"},L={key:0,class:"mb-4"},M={key:1,class:"bg-white/60 dark:bg-slate-900/40 backdrop-blur-sm rounded-2xl p-6 border border-white/40 dark:border-slate-700/40 shadow-inner"},O=["innerHTML"],R={key:2,class:"text-center py-8 opacity-50 flex flex-col items-center gap-3"},H={key:3,class:"flex flex-col items-center justify-center py-8 gap-4"},V={class:"relative w-12 h-12"},q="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",G="https://openrouter.ai/api/v1/chat/completions",K={__name:"AiSummary",props:{teacherName:{type:String,required:!0},evaluations:{type:Array,default:()=>[]},scoreSummary:{type:Object,default:()=>({})},criteriaBreakdown:{type:Array,default:()=>[]}},setup(h){const o=h,n=v(!1),d=v(""),c=v(""),$=I(()=>{if(!d.value)return"";let a=d.value;return a=a.replace(/\*\*(.*?)\*\*/g,"<strong>$1</strong>"),a=a.replace(/\*(.*?)\*/g,"<em>$1</em>"),a=a.replace(/### (.*?)\n/g,`<h3 class="text-indigo-600 dark:text-indigo-400 font-bold mt-4 mb-2 text-base">$1</h3>
`),a=a.replace(/## (.*?)\n/g,`<h2 class="text-indigo-700 dark:text-indigo-300 font-bold mt-5 mb-3 text-lg">$1</h2>
`),a=a.replace(/- (.*?)\n/g,`<li class="ml-4 list-disc marker:text-indigo-400">$1</li>
`),a}),w=()=>{const a=o.evaluations.filter(t=>t.good_points).map(t=>`- ${t.good_points}`).join(`
`),e=o.evaluations.filter(t=>t.improvements).map(t=>`- ${t.improvements}`).join(`
`),s=`
ពិន្ទុសរុប (Overall Score): ${o.scoreSummary?.combined_avg?.toFixed(2)||"N/A"}/5.00
និទ្ទេស (Grade): ${o.scoreSummary?.grade||"N/A"}
ពិន្ទុពីនិស្សិត (Student Score): ${o.scoreSummary?.student_avg?.toFixed(2)||"N/A"}/5.00
ពិន្ទុពីថ្នាក់ដឹកនាំ (Management Score): ${o.scoreSummary?.management_avg?.toFixed(2)||"N/A"}/5.00
ការចូលរួមរបស់និស្សិត (Student Participation): ${o.scoreSummary?.student_response_count||0} / ${o.scoreSummary?.student_limit||0} នាក់
ការចូលរួមរបស់ថ្នាក់ដឹកនាំ (Management Participation): ${o.scoreSummary?.management_response_count||0} / ${o.scoreSummary?.management_limit||0} នាក់
`,f=(o.criteriaBreakdown||[]).filter(t=>t.evaluator_type==="student").map(t=>`- ${t.question} (សំណួរ ${t.code}): ${parseFloat(t.avg_score).toFixed(2)}/5.00`).join(`
`),x=(o.criteriaBreakdown||[]).filter(t=>t.evaluator_type==="management").map(t=>`- ${t.question} (សំណួរ ${t.code}): ${parseFloat(t.avg_score).toFixed(2)}/5.00`).join(`
`);return`អ្នកគឺជាអ្នកជំនាញវាយតម្លៃគុណភាពអប់រំ។ សូមសង្ខេបលទ្ធផលវាយតម្លៃរបស់គ្រូបង្រៀនឈ្មោះ "${o.teacherName}" ជាភាសាខ្មែរ ដោយផ្អែកលើទិន្នន័យខាងក្រោម៖

១. ពិន្ទុទទួលបាន និង ការចូលរួម (Scores & Participation):
${s}

២. ពិន្ទុតាមលក្ខខណ្ឌនិស្សិត (Student Criteria Scores):
${f||"គ្មានទិន្នន័យ"}

៣. ពិន្ទុតាមលក្ខខណ្ឌថ្នាក់ដឹកនាំ (Management Criteria Scores):
${x||"គ្មានទិន្នន័យ"}

៤. ចំណុចល្អ (Good Points) ពីអ្នកវាយតម្លៃ៖
${a||"គ្មានមតិ"}

៥. ចំណុចត្រូវកែលម្អ (Improvements) ពីអ្នកវាយតម្លៃ៖
${e||"គ្មានមតិ"}

សូមរៀបចំការសង្ខេបឲ្យមានលក្ខណៈវិជ្ជាជីវៈ ងាយយល់ និងចែកជាផ្នែកៗឲ្យបានច្បាស់លាស់៖
- សេចក្តីផ្តើម
- ការវិភាគលើចំនួនអ្នកចូលរួម៖ សូមគណនាភាគរយនៃការចូលរួម។
  * បើការចូលរួមក្រោម ៥០% គឺមានន័យថា "មិនអាចយកជាការបានទេ (Not Reliable)" ហើយអ្នកត្រូវតែសរសេរការព្រមាននេះដោយប្រើ HTML នេះ៖ <span class="text-red-500 font-bold">...</span>
  * បើការចូលរួមចន្លោះ ៥០% ទៅ ៧៩% គឺ "អាចទទួលយកបាន (Acceptable)" សូមប្រើ៖ <span class="text-amber-500 font-bold">...</span>
  * បើការចូលរួម ៨០% ឡើងទៅ គឺ "ល្អនិងទុកចិត្តបាន (Highly Reliable)" សូមប្រើ៖ <span class="text-emerald-500 font-bold">...</span>
- ការវិភាគចំណុចខ្លាំងនិងខ្សោយ៖ សូមប្រៀបធៀប លក្ខខណ្ឌនិស្សិត និង លក្ខខណ្ឌថ្នាក់ដឹកនាំ ថាសំណួរណាដែលគ្រូទទួលបានពិន្ទុតិចបំផុត ឬច្រើនបំផុត រួចយកមកធៀប (Cross-reference) ជាមួយមតិយោបល់ក្នុង "ចំណុចល្អ" និង "ចំណុចត្រូវកែលម្អ"។ តើមតិយោបល់និងពិន្ទុស៊ីគ្នាដែរឬទេ?
- សេចក្តីសន្និដ្ឋាន និង អនុសាសន៍
សូមប្រើសញ្ញា ### សម្រាប់ចំណងជើងរង។`},k=async()=>{n.value=!0,c.value="";try{const a=w(),e=await fetch(G,{method:"POST",headers:{Authorization:`Bearer ${q}`,"Content-Type":"application/json","HTTP-Referer":window.location.href,"X-Title":"Teacher Evaluation System"},body:JSON.stringify({model:"deepseek/deepseek-chat",messages:[{role:"system",content:"You are a professional educational evaluator. Always respond in Khmer language in a professional and constructive tone."},{role:"user",content:a}]})});if(!e.ok)throw new Error(`API Error: ${e.status} ${e.statusText}`);const s=await e.json();if(s.choices&&s.choices.length>0)d.value=s.choices[0].message.content;else throw new Error("មិនមានការឆ្លើយតបពី AI ទេ (No response from AI)")}catch(a){c.value="មានបញ្ហាក្នុងការទាក់ទង AI (Error generating summary): "+a.message,console.error(a)}finally{n.value=!1}};return(a,e)=>{const s=S,f=A,x=T,t=B;return i(),_(t,{class:"!rounded-3xl shadow-sm border-0 bg-gradient-to-br from-indigo-50 to-purple-50 dark:from-indigo-950/20 dark:to-purple-950/20",bordered:!1},{default:m(()=>[r("div",C,[r("div",P,[r("div",E,[l(u(b),{class:"text-xl"})]),r("div",null,[r("h3",F,[e[1]||(e[1]=y(" AI សង្ខេបលទ្ធផល (AI Summary) ",-1)),l(s,{color:"purple",class:"!rounded-full border-0"},{default:m(()=>[...e[0]||(e[0]=[y("Beta",-1)])]),_:1})]),e[2]||(e[2]=r("p",{class:"text-xs text-slate-500 m-0"},"បង្កើតការសង្ខេបដោយស្វ័យប្រវត្តិជាមួយ DeepSeek AI",-1))])]),l(f,{type:"primary",class:"!bg-gradient-to-r !from-indigo-500 !to-purple-500 border-0 shadow-md flex items-center gap-2 !rounded-xl",onClick:k,loading:n.value,size:"large"},{icon:m(()=>[n.value?p("",!0):(i(),_(u(N),{key:0}))]),default:m(()=>[y(" "+j(d.value?"បង្កើតម្តងទៀត (Regenerate)":"បង្កើតសេចក្តីសង្ខេប (Generate)"),1)]),_:1},8,["loading"])]),c.value?(i(),g("div",L,[l(x,{message:c.value,type:"error","show-icon":""},null,8,["message"])])):p("",!0),d.value?(i(),g("div",M,[r("div",{class:"prose prose-sm dark:prose-invert max-w-none whitespace-pre-line leading-relaxed",innerHTML:$.value},null,8,O)])):n.value?p("",!0):(i(),g("div",R,[l(u(b),{class:"text-4xl text-indigo-300"}),e[3]||(e[3]=r("span",{class:"text-sm"},'សូមចុចប៊ូតុង "បង្កើតសេចក្តីសង្ខេប" ដើម្បីឲ្យ AI វិភាគទិន្នន័យវាយតម្លៃនេះ។',-1))])),n.value?(i(),g("div",H,[r("div",V,[e[4]||(e[4]=r("div",{class:"absolute inset-0 rounded-full border-t-2 border-indigo-500 animate-spin"},null,-1)),e[5]||(e[5]=r("div",{class:"absolute inset-2 rounded-full border-b-2 border-purple-500 animate-spin",style:{"animation-direction":"reverse"}},null,-1)),l(u(b),{class:"absolute inset-0 flex items-center justify-center text-indigo-500 opacity-50 animate-pulse"})]),e[6]||(e[6]=r("span",{class:"text-sm font-medium text-transparent bg-clip-text bg-gradient-to-r from-indigo-500 to-purple-500 animate-pulse"}," AI កំពុងវិភាគទិន្នន័យ... ",-1))])):p("",!0)]),_:1})}}};export{K as default};
