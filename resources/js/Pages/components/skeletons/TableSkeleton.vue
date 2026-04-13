<template>
  <div class="skeleton-table-wrapper">
    <!-- Search Bar Skeleton -->
    <div class="mb-4">
      <a-row :gutter="16">
        <a-col v-for="i in 3" :key="i" :xs="24" :sm="12" :md="6">
          <a-skeleton-button active :block="true" style="height: 32px; border-radius: 6px; margin-bottom: 8px" />
        </a-col>
        <a-col :xs="24" :sm="12" :md="6">
           <a-skeleton-button active :style="{ width: '120px', height: '32px', borderRadius: '6px' }" />
        </a-col>
      </a-row>
    </div>

    <!-- Table Header Skeleton -->
    <div class="skeleton-header">
       <a-skeleton active :paragraph="{ rows: 0 }" />
    </div>

    <!-- Table Rows Skeleton -->
    <div v-for="i in rows" :key="i" class="skeleton-row">
       <div class="row-content">
          <a-skeleton-avatar active size="small" shape="square" class="mr-3" />
          <a-skeleton active :paragraph="{ rows: 1 }" />
       </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  rows: {
    type: Number,
    default: 5
  }
})
</script>

<style scoped>
.skeleton-table-wrapper {
  background: transparent;
  width: 100%;
}
.skeleton-header {
  padding: 16px;
  background: rgba(0,0,0,0.02);
  border-radius: 8px 8px 0 0;
  border: 1px solid rgba(0,0,0,0.05);
  margin-bottom: 2px;
}
.skeleton-row {
  padding: 12px 16px;
  background: white;
  border: 1px solid rgba(0,0,0,0.03);
  border-top: none;
}
.row-content {
  display: flex;
  align-items: center;
}
.mr-3 {
  margin-right: 12px;
}

/* Dark Mode Support */
.dark-mode .skeleton-header {
  background: rgba(255,255,255,0.02);
  border-color: rgba(255,255,255,0.05);
}
.dark-mode .skeleton-row {
  background: #1e293b;
  border-color: rgba(255,255,255,0.03);
}
</style>
