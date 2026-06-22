<template>

     <a-col :xs="24" :lg="8">
              <a-card  >
                <div >
              

                  <div class="flex items-center gap-4">

                <div class="flex-shrink-0">
                  <a-progress type="dashboard" :percent="Number(
                    (((scoreSummary.student_response_count || 0) + (scoreSummary.management_response_count || 0)) /
                      ((scoreSummary.student_limit || 0) + (scoreSummary.management_limit || 0)) * 100).toFixed(2)
                  )" :size="100">
                    <template #format="{ percent }">
                      <AvatarTable :avatar="teacher.avatar" shape="circle" :first-name="teacher.name" :size="70" />
                    </template>
                  </a-progress>
                </div>

                <div class="text-left cursor-pointer hover:opacity-80 transition-opacity"
                  @click="router.get(`/teachers/${teacher.id}`)">
                  <a-typography-title :level="4" class="m-0 hover:text-blue-600 transition-colors">
                    {{ teacher.name }}
                  </a-typography-title>
                  <div class="text-gray-500 text-sm mt-1">
                    {{ teacher.code }}
                  </div>
                </div>
              </div>
                  <!-- Participation Section -->
                    <div v-if="scoreSummary">

      
                            <a-card v-if="scoreSummary" size="small" class="mt-4">

                        
                  <div class="overflow-x-auto">
                      <table class="w-full  text-center border-collapse">

                          <thead>
                              <tr class="border-b border-slate-200 ">
                                  <th class="p-2">ប្រភេទ</th>
                                  <th class="p-2 ">អ្នកចូលរួម</th>
                                  <th class="p-2 ">សរុប</th>
                                  <th class="p-2 ">%</th>
                              </tr>
                          </thead>

                          <tbody>

                              <!-- Student -->
                              <tr>
                                  
                                <td class="p-2 text-left">
                                          <TeamOutlined style="color:#10b981" />
                                          និស្សិត
                                  </td>

                                  <td class="p-2">
                                          {{ scoreSummary.student_response_count }}
                                  </td>

                                  <td class="p-2">
                                          {{ scoreSummary.student_limit || 0 }}
                                  </td>


                                  <td class="p-2 ">
                                      <a-progress type="dashboard"
                                        :percent="Math.round((scoreSummary.student_response_count / scoreSummary.student_limit) * 100)"
                                        :size="25">
                                        <!-- <template #format="{ percent }">
                           

                              </template> -->

                                      </a-progress>





                                    
                                  </td>

                            

                              </tr>

                              <!-- Management -->
                              <tr >
                                  <td class="p-2 text-left">
                                          <TeamOutlined style="color:#f59e0b" />
                                          ថ្នាក់ដឹកនាំ
                                  </td>

                                  <td class="p-2">
                                          {{ scoreSummary.management_response_count }}
                                  </td>

                                  <td class="p-2">
                                          {{ scoreSummary.management_limit || 0 }}
                                  </td>

                                  <td class="p-2 ">
                                      <a-progress type="dashboard"
                                        :percent="Math.round((scoreSummary.management_response_count / scoreSummary.management_limit) * 100)"
                                        :size="25">
                                      </a-progress>
                                  </td>


                              </tr>

                          </tbody>
                      </table>
                  </div>
                  </a-card>

                  <!-- Score Breakdown -->
                  <a-card v-if="scoreSummary" size="small" class="mt-4">
                

                    <a-row :gutter="12">
                      <!-- Student -->
                      <a-col :span="8">
                        <div class="text-center">
                          <a-typography-text type="secondary">
                            និស្សិត
                          </a-typography-text>

                          <a-tooltip :title="scoreSummary.student_avg > 0
                              ? `និស្សិត ×3 = ${(scoreSummary.student_avg * 3).toFixed(2)}`
                              : 'មិនមានទិន្នន័យ'
                            ">
                            <a-statistic :value="scoreSummary.student_avg || 0" :precision="2" :value-style="{
                              color: getScoreColor(scoreSummary.student_avg),
                              fontSize: '20px'
                            }" />
                          </a-tooltip>


                        </div>
                      </a-col>

                      <!-- Management -->
                      <a-col :span="8">
                        <div class="text-center">
                          <a-typography-text type="secondary">
                            ថ្នាក់ដឹកនាំ
                          </a-typography-text>

                          <a-tooltip :title="scoreSummary.management_avg > 0
                              ? `ថ្នាក់ដឹកនាំ ×5 = ${(scoreSummary.management_avg * 5).toFixed(2)}`
                              : 'មិនមានទិន្នន័យ'
                            ">
                            <a-statistic :value="scoreSummary.management_avg || 0" :precision="2" :value-style="{
                              color: getScoreColor(scoreSummary.management_avg),
                              fontSize: '20px'
                            }" />
                          </a-tooltip>

                        </div>
                      </a-col>

                      <!-- Combined -->
                      <a-col :span="8">
                        <div class="text-center">
                          <a-typography-text type="secondary">
                            មធ្យមរួម
                          </a-typography-text>

                          <a-tooltip v-if="
                            scoreSummary.student_avg > 0 &&
                            scoreSummary.management_avg > 0
                          " :title="`(${scoreSummary.student_avg.toFixed(2)}×3 + ${scoreSummary.management_avg.toFixed(2)}×5) ÷ 8 = ${scoreSummary.combined_avg.toFixed(2)}`">
                            <a-statistic :value="scoreSummary.combined_avg" :precision="2" :value-style="{
                              color: getScoreColor(scoreSummary.combined_avg),
                              fontSize: '24px',
                              fontWeight: 700
                            }" />
                          </a-tooltip>

                        </div>
                      </a-col>


                    </a-row>
                  </a-card>

            
                <!-- TOTAL -->
                <div class="mt-4 grid grid-cols-2 gap-4 text-center">

                    <div class="p-3 bg-black/5 dark:bg-white/5">
                            អ្នកចូលរួមសរុប
                        <div class="text-xl font-black text-blue-500">
                            {{
                                (scoreSummary.student_response_count || 0) +
                                (scoreSummary.management_response_count || 0)
                            }}
                        </div>
                    </div>

                    <div class="p-3  bg-black/5 dark:bg-white/5">
                            ចំនួនសរុប
                        <div class="text-xl font-black text-slate-700 dark:text-white">
                            {{
                                (scoreSummary.student_limit || 0) +
                                (scoreSummary.management_limit || 0)
                            }}
                        </div>
                    </div>

                </div>

    </div>



    
          
                </div>
              </a-card>
         
          </a-col>
    </template>
<script setup>
 const props =defineProps({

    }

    )
</script>