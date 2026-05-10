<template>
  <div v-if="visible" class="fixed inset-0 z-[10000] flex items-start justify-center pt-[15vh] px-4">
    <!-- Backdrop -->
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity" @click="close"></div>

    <!-- Palette Container -->
    <div class="relative w-full max-w-2xl bg-white dark:bg-antdark rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 overflow-hidden transform transition-all scale-100">
      <!-- Search Input -->
      <div class="flex items-center px-4 py-4 border-b border-slate-100 dark:border-slate-800">
        <SearchOutlined class="text-xl text-slate-400 mr-3" />
        <input
          ref="searchInput"
          v-model="query"
          type="text"
          class="w-full bg-transparent border-none outline-none text-lg text-slate-800 dark:text-white placeholder-slate-400"
          placeholder="Type a command or search... (Ctrl + K)"
          @keydown.down.prevent="navigate(1)"
          @keydown.up.prevent="navigate(-1)"
          @keydown.enter="executeAction"
          @keydown.esc="close"
        />
        <div class="flex items-center gap-1 ml-2">
          <kbd class="px-1.5 py-0.5 text-[10px] font-black bg-slate-100 dark:bg-slate-800 text-slate-500 rounded-md border border-slate-200 dark:border-slate-700">ESC</kbd>
        </div>
      </div>

      <!-- Results List -->
      <div class="max-h-[60vh] overflow-y-auto p-2 custom-scrollbar">
        <div v-if="filteredActions.length === 0" class="py-12 text-center text-slate-400">
          <Empty description="No commands found" />
        </div>

        <div v-else>
          <div v-for="(action, index) in filteredActions" :key="action.id" 
            :class="[
              'group flex items-center px-4 py-3 rounded-xl cursor-pointer transition-all duration-200',
              activeIndex === index ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/20' : 'hover:bg-slate-50 dark:hover:bg-white/5'
            ]"
            @mouseenter="activeIndex = index"
            @click="executeAction"
          >
            <div :class="[
              'w-10 h-10 rounded-lg flex items-center justify-center mr-4 transition-colors',
              activeIndex === index ? 'bg-white/20' : 'bg-slate-100 dark:bg-slate-800'
            ]">
              <component :is="action.icon" :class="activeIndex === index ? 'text-white' : 'text-slate-500'" />
            </div>
            
            <div class="flex-grow">
              <div :class="['font-bold text-sm', activeIndex === index ? 'text-white' : 'text-slate-800 dark:text-white']">
                {{ action.title }}
              </div>
              <div :class="['text-[11px]', activeIndex === index ? 'text-white/70' : 'text-slate-500']">
                {{ action.description }}
              </div>
            </div>

            <div v-if="activeIndex === index" class="flex items-center gap-1">
              <span class="text-[10px] font-black opacity-70">ENTER</span>
              <EnterOutlined class="text-xs" />
            </div>
          </div>
        </div>
      </div>

      <!-- Footer Help -->
      <div class="px-4 py-3 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-[10px] text-slate-400 font-bold uppercase tracking-widest">
        <div class="flex items-center gap-4">
          <span class="flex items-center gap-1"><ArrowUpOutlined /> <ArrowDownOutlined /> Navigate</span>
          <span class="flex items-center gap-1"><EnterOutlined /> Select</span>
        </div>
        <div>
          Advanced Search System v1.0
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { 
  SearchOutlined, 
  ArrowUpOutlined, 
  ArrowDownOutlined, 
  EnterOutlined,
  DashboardOutlined,
  UserOutlined,
  FormOutlined,
  SettingOutlined,
  BellOutlined,
  LogoutOutlined,
  BulbOutlined,
  FileTextOutlined,
  TeamOutlined,
  BookOutlined
} from '@ant-design/icons-vue';
import { Empty } from 'ant-design-vue';

const visible = ref(false);
const query = ref('');
const activeIndex = ref(0);
const searchInput = ref(null);
const page = usePage();

// Define system actions
const actions = [
  { id: 'dash', title: 'Dashboard', description: 'Go to evaluation dashboard', icon: DashboardOutlined, route: 'evaluation.dashboard' },
  { id: 'forms', title: 'Evaluation Forms', description: 'Manage evaluation forms', icon: FormOutlined, route: 'evaluation.forms.index' },
  { id: 'criteria', title: 'Evaluation Criteria', description: 'Manage scoring criteria', icon: FileTextOutlined, route: 'evaluation.criteria.index' },
  { id: 'teachers', title: 'Teachers List', description: 'Search and manage teachers', icon: TeamOutlined, route: 'educational.teachers.index' },
  { id: 'students', title: 'Students List', description: 'Search and manage students', icon: UserOutlined, route: 'educational.students.index' },
  { id: 'academicyears', title: 'Academic Years', description: 'Manage calendar and academic years', icon: BookOutlined, route: 'academic-years.index' },
  { id: 'notifications', title: 'Notifications', description: 'View system alerts', icon: BellOutlined, route: 'notification.index' },
  { id: 'profile', title: 'My Profile', description: 'Update your account info', icon: SettingOutlined, route: 'profile.edit' },
  { id: 'theme', title: 'Toggle Theme', description: 'Switch between light and dark mode', icon: BulbOutlined, action: 'toggle-theme' },
  { id: 'logout', title: 'Logout', description: 'Sign out of the system', icon: LogoutOutlined, action: 'logout' },
];

const filteredActions = computed(() => {
  if (!query.value) return actions;
  const q = query.value.toLowerCase();
  return actions.filter(a => 
    a.title.toLowerCase().includes(q) || 
    a.description.toLowerCase().includes(q)
  );
});

const navigate = (direction) => {
  const newIndex = activeIndex.value + direction;
  if (newIndex >= 0 && newIndex < filteredActions.value.length) {
    activeIndex.value = newIndex;
    
    // Scroll into view logic can be added here if needed
  }
};

const executeAction = () => {
  const action = filteredActions.value[activeIndex.value];
  if (!action) return;

  close();

  if (action.route) {
    router.get(route(action.route));
  } else if (action.action === 'toggle-theme') {
    // Dispatch a custom event for the theme store
    window.dispatchEvent(new CustomEvent('toggle-theme-request'));
  } else if (action.action === 'logout') {
    router.post(route('logout'));
  }
};

const open = () => {
  visible.value = true;
  query.value = '';
  activeIndex.value = 0;
  nextTick(() => {
    searchInput.value?.focus();
  });
};

const close = () => {
  visible.value = false;
};

// Keyboard shortcut listener
const handleKeyDown = (e) => {
  if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
    e.preventDefault();
    open();
  }
};

onMounted(() => {
  window.addEventListener('keydown', handleKeyDown);
  
  // Custom theme listener integration if needed
  window.addEventListener('open-command-palette', open);
});

onUnmounted(() => {
  window.removeEventListener('keydown', handleKeyDown);
  window.removeEventListener('open-command-palette', open);
});
</script>

<style scoped>
kbd {
  font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif;
}

.custom-scrollbar::-webkit-scrollbar {
  width: 4px;
}

.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}

.custom-scrollbar::-webkit-scrollbar-thumb {
  background: rgba(156, 163, 175, 0.3);
  border-radius: 10px;
}

.dark .custom-scrollbar::-webkit-scrollbar-thumb {
  background: rgba(255, 255, 255, 0.1);
}
</style>
