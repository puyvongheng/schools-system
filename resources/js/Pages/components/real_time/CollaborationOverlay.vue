<template>
    <!-- Active Users Avatars in Top Right -->
      
      <!-- <a-avatar-group
      v-if="activeUsers.length"
        :max-count="4"
        max-popover-trigger="click"
        :max-style="{ color: '#f56a00', backgroundColor: '#fde3cf', cursor: 'pointer' }"
      >
        <a-tooltip v-for="user in activeUsers" :key="user.id" :title="user.id === currentUser.id ? user.name + ' (You)' : user.name" placement="bottom">
          <a-avatar 
            :src="user.avatar" 
            :style="{ 
              backgroundColor: user.color || '#f56a00', 
              border: user.id === currentUser.id ? '2px solid #52c41a' : '2px solid white'
            }"
            class="shadow-sm transition-all hover-scale"
          >
            {{ user.initials || user.name?.charAt(0).toUpperCase() }}
          </a-avatar>
        </a-tooltip>
      </a-avatar-group> -->
</template>

<script setup>

const props = defineProps({
  pageKey: {
    type: String,
    required: true
  },
});


// import { ref, onMounted, onUnmounted, computed, watch } from 'vue';
// import { usePage } from '@inertiajs/vue3';


// });
// const page = usePage();
// const currentUser = computed(() => page.props.auth.user);
// const activeUsers = ref([]);
// let channel = null;
// const joinChannel = () => {
//   if (!window.Echo || !props.pageKey) return;
  
//   if (channel) {
//     window.Echo.leave(`presence.collaboration.${channel.name.split('.').pop()}`);
//   }

//   channel = window.Echo.join(`presence.collaboration.${props.pageKey}`)
//     .here((users) => {
//       activeUsers.value = users;
//     })
//     .joining((user) => {
//       activeUsers.value.push(user);
//     })
//     .leaving((user) => {
//       activeUsers.value = activeUsers.value.filter(u => u.id !== user.id);
//     });
// };

// // Re-join if pageKey changes (essential for layout-level integration)
// watch(() => props.pageKey, () => {
//   joinChannel();
// }, { immediate: true });

// onMounted(() => {
//   joinChannel();
// });

// onUnmounted(() => {
//   if (channel) {
//     window.Echo.leave(`presence.collaboration.${props.pageKey}`);
//   }
// });



</script>
