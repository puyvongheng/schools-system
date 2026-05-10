<template>
    <div class="fade-in">
      <a-card class="glass-card" :bordered="false" title="📸 ពិនិត្យរូបថត (AI)">
        <a-result status="info" title="មុខងារពិនិត្យរូបថត កំពុងអភិវឌ្ឍន៍..." sub-title="សូមរង់ចាំនៅ Version បន្ទាប់!" />
      </a-card>
    </div>
  </template>
  
  <style scoped>
  .fade-in { animation: fadeIn 0.4s ease-in-out; }
  @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
  </style>





