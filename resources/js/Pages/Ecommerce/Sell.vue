<template>
  <!-- <AuthenticatedLayout> -->
    <div class="app-container">
      
      <header class="menu-header">
        <div class="header-content">
          <div class="brand">
            <div class="brand-icon">
              <FireFilled />
            </div>
            <div class="brand-text">
              <h1>Gourmet<span class="highlight">Go</span></h1>
              
              <div v-if="currentTable" class="active-table-info" @click="resetTable">
                <span>Table #{{ currentTable }}</span>
                <span class="change-link">(Change)</span>
              </div>
              <small v-else>Welcome</small>
            </div>
          </div>

          <div class="cart-trigger" @click="cartVisible = true">
            <div class="cart-icon-wrapper">
              <ShoppingOutlined />
            </div>
            <span v-if="cartCount > 0" class="cart-badge">{{ cartCount }}</span>
          </div>
        </div>
      </header>

      <main class="main-content">
        
        <transition name="fade" mode="out-in">
          <div v-if="!currentTable" class="table-selection-view">
            <div class="text-center">
              <h2>Select Your Table</h2>
              <p>Please tap your table number to start ordering</p>
            </div>
            
            <div class="table-grid">
              <button 
                v-for="n in 12" 
                :key="n" 
                @click="selectTable(n)"
                class="table-btn"
              >
                <span class="table-num">{{ n }}</span>
                <span class="table-label">Table</span>
              </button>
            </div>
          </div>

          <div v-else class="menu-view">
            
            <div class="filters-section">
              <a-input 
                v-model:value="searchQuery" 
                placeholder="Search dishes..." 
                class="modern-search"
                allow-clear
              >
                <template #prefix><SearchOutlined /></template>
              </a-input>

              <div class="category-scroll">
                <button 
                  v-for="cat in categories" 
                  :key="cat.key"
                  @click="category = cat.key"
                  class="cat-pill"
                  :class="{ active: category === cat.key }"
                >
                  {{ cat.label }}
                </button>
              </div>
            </div>

            <div class="food-grid">
              <div v-for="item in filteredMenu" :key="item.id" class="food-card">
                <div class="image-wrapper">
                  <img :src="item.image" :alt="item.name" />
                  <span class="price-tag">${{ item.price }}</span>
                </div>
                
                <div class="card-body">
                  <div class="card-info">
                    <h3>{{ item.name }}</h3>
                    <p>{{ item.description }}</p>
                  </div>
                  <a-button type="primary" block class="add-btn" @click="addToCart(item)">
                    <template #icon><PlusOutlined /></template>
                    Add
                  </a-button>
                </div>
              </div>
            </div>

            <div v-if="filteredMenu.length === 0" class="empty-state">
              <InboxOutlined style="font-size: 40px; color: #ccc;" />
              <p>No items found</p>
            </div>

          </div>
        </transition>
      </main>

      <a-drawer
        placement="right"
        :width="isMobile ? '100%' : 400"
        :open="cartVisible"
        @close="cartVisible = false"
        class="modern-drawer"
        :bodyStyle="{ padding: '0' }"
        :headerStyle="{ borderBottom: '1px solid #f0f0f0' }"
      >
        <template #title>
          <span class="drawer-title">Your Order</span>
        </template>
        
        <div class="cart-layout">
          <div class="cart-items">
            <div v-if="cart.length === 0" class="cart-empty">
              <ShoppingOutlined style="font-size: 48px; opacity: 0.2;" />
              <p>Your cart is empty</p>
            </div>

            <div v-for="item in cart" :key="item.id" class="cart-item">
              <img :src="item.image" class="cart-thumb" />
              <div class="cart-details">
                <h4>{{ item.name }}</h4>
                <div class="cart-price">${{ (item.price * item.quantity).toFixed(2) }}</div>
              </div>
              <div class="qty-controls">
                <button @click="updateQty(item, -1)">-</button>
                <span>{{ item.quantity }}</span>
                <button @click="updateQty(item, 1)">+</button>
              </div>
            </div>
          </div>

          <div class="cart-footer" v-if="cart.length > 0">
            <div class="total-row">
              <span>Total</span>
              <span class="total-amount">${{ total }}</span>
            </div>
            <a-button type="primary" size="large" block class="checkout-btn" @click="placeOrder">
              Place Order
            </a-button>
          </div>
        </div>
      </a-drawer>

    </div>
  <!-- </AuthenticatedLayout> -->
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { 
  ShoppingCartOutlined, FireFilled, SearchOutlined, 
  PlusOutlined, InboxOutlined 
} from '@ant-design/icons-vue'
import { message } from 'ant-design-vue'

// --- State ---
const currentTable = ref(null)
const cartVisible = ref(false)
const category = ref('all')
const searchQuery = ref('')
const windowWidth = ref(window.innerWidth)

const categories = [
  { key: 'all', label: 'All Items' },
  { key: 'appetizers', label: 'Appetizers' },
  { key: 'mains', label: 'Main Course' },
  { key: 'drinks', label: 'Beverages' },
  { key: 'desserts', label: 'Desserts' },
]

const menu = ref([
  { id:1, name:'Spring Rolls', category:'appetizers', price:5.99, image:'https://images.unsplash.com/photo-1544510802-31eaf0d48108?auto=format&fit=crop&w=500&q=80', description:'Crispy vegetable rolls with sweet chili sauce.' },
  { id:2, name:'Ribeye Steak', category:'mains', price:24.99, image:'https://images.unsplash.com/photo-1600891964092-4316c288032e?auto=format&fit=crop&w=500&q=80', description:'Premium beef grilled to perfection.' },
  { id:3, name:'Iced Cola', category:'drinks', price:2.99, image:'https://images.unsplash.com/photo-1622483767028-3f66f32aef97?auto=format&fit=crop&w=500&q=80', description:'Refreshing cold drink with ice.' },
  { id:4, name:'Cheesecake', category:'desserts', price:6.99, image:'https://images.unsplash.com/photo-1524351199678-941a58a3dfcd?auto=format&fit=crop&w=500&q=80', description:'New York style cheesecake with strawberry.' },
  { id:5, name:'Burger', category:'mains', price:12.99, image:'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=500&q=80', description:'Juicy beef burger with cheddar cheese.' },
])

const cart = ref([])

// --- Computed ---
const isMobile = computed(() => windowWidth.value < 768)

const filteredMenu = computed(() => {
  let items = menu.value
  if (category.value !== 'all') items = items.filter(i => i.category === category.value)
  if (searchQuery.value) {
    const q = searchQuery.value.toLowerCase()
    items = items.filter(i => i.name.toLowerCase().includes(q))
  }
  return items
})

const cartCount = computed(() => cart.value.reduce((s, i) => s + i.quantity, 0))
const total = computed(() => cart.value.reduce((s, i) => s + i.price * i.quantity, 0).toFixed(2))

// --- Methods ---

const selectTable = (n) => {
  currentTable.value = n;
  // Optional: Update URL without reload to reflect selection
  const url = new URL(window.location);
  url.searchParams.set('table', n);
  window.history.replaceState({}, '', url);
}

// 🆕 RESET TABLE FUNCTION
const resetTable = () => {
  currentTable.value = null;
  // Clean URL
  const url = new URL(window.location);
  url.searchParams.delete('table');
  window.history.replaceState({}, '', url);
}

const addToCart = (item) => {
  const found = cart.value.find(i => i.id === item.id)
  found ? found.quantity++ : cart.value.push({ ...item, quantity: 1 })
  message.success('Added to cart')
}

const updateQty = (item, n) => {
  item.quantity += n
  if (item.quantity <= 0) cart.value = cart.value.filter(i => i.id !== item.id)
}

const placeOrder = () => {
  message.success(`Order placed for Table ${currentTable.value}`)
  cart.value = []
  cartVisible.value = false
}

// 🆕 DETECT URL PARAM ON LOAD
onMounted(() => {
  window.addEventListener('resize', () => windowWidth.value = window.innerWidth);

  // Check URL for ?table=X
  const params = new URLSearchParams(window.location.search);
  const tableParam = params.get('table');
  if (tableParam) {
    const tableNum = parseInt(tableParam);
    if (!isNaN(tableNum)) {
      currentTable.value = tableNum;
    }
  }
});

onUnmounted(() => window.removeEventListener('resize', () => windowWidth.value = window.innerWidth));
</script>

<style scoped>

.app-container {
  min-height: 100vh;
  background-color: #f8f9fa;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
  padding-bottom: 80px;
}

/* --- Header --- */
.menu-header {
  position: sticky;
  top: 0;
  z-index: 100;
  background: rgba(255, 255, 255, 0.9);
  backdrop-filter: blur(10px);
  border-bottom: 1px solid #eaeaea;
  box-shadow: 0 2px 10px rgba(0,0,0,0.03);
}

.header-content {
  max-width: 1200px;
  margin: 0 auto;
  padding: 12px 20px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.brand {
  display: flex;
  align-items: center;
  gap: 12px;
}

.brand-icon {
  width: 40px;
  height: 40px;
  background: linear-gradient(135deg, #ff7e5f, #feb47b);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-size: 20px;
  box-shadow: 0 4px 10px rgba(255, 126, 95, 0.3);
}

.brand-text h1 {
  font-size: 18px;
  font-weight: 700;
  margin: 0;
  color: #333;
  line-height: 1.2;
}

/* 🆕 Active Table Info Styles */
.active-table-info {
  font-size: 13px;
  color: #555;
  font-weight: 600;
  cursor: pointer;
  display: flex;
  align-items: center;
  gap: 4px;
}

.active-table-info:hover {
  color: #ff7e5f;
}

.change-link {
  font-size: 11px;
  color: #999;
  text-decoration: underline;
  font-weight: normal;
}
.active-table-info:hover .change-link {
  color: #ff7e5f;
}

.brand-text small {
  font-size: 12px;
  color: #888;
}

.highlight {
  color: #ff7e5f;
}

/* Cart Icon */
.cart-trigger {
  position: relative;
  cursor: pointer;
}

.cart-icon-wrapper {
  width: 42px;
  height: 42px;
  background: white;
  border: 1px solid #eee;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
  color: #555;
  transition: all 0.2s;
}

.cart-trigger:hover .cart-icon-wrapper {
  background: #ff7e5f;
  color: white;
  border-color: #ff7e5f;
}

.cart-badge {
  position: absolute;
  top: -4px;
  right: -4px;
  background: #ff4d4f;
  color: white;
  font-size: 10px;
  font-weight: bold;
  padding: 2px 6px;
  border-radius: 10px;
  border: 2px solid white;
}

/* --- Main Content --- */
.main-content {
  max-width: 1200px;
  margin: 0 auto;
  padding: 24px;
}

/* --- Table Selection --- */
.text-center { text-align: center; margin-bottom: 30px; }
.text-center h2 { font-size: 24px; font-weight: 700; margin-bottom: 8px; }
.text-center p { color: #888; }

.table-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
  gap: 16px;
  max-width: 600px;
  margin: 0 auto;
}

.table-btn {
  aspect-ratio: 1;
  background: white;
  border: 2px solid #eee;
  border-radius: 16px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.3s;
}

.table-btn:hover {
  border-color: #ff7e5f;
  transform: translateY(-4px);
  box-shadow: 0 10px 20px rgba(255, 126, 95, 0.15);
}

.table-num {
  font-size: 24px;
  font-weight: 700;
  color: #333;
}
.table-btn:hover .table-num { color: #ff7e5f; }

.table-label {
  font-size: 10px;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: #999;
  margin-top: 4px;
}

/* --- Menu Filters --- */
.filters-section {
  position: sticky;
  top: 70px;
  background: #f8f9fa;
  z-index: 90;
  padding-bottom: 16px;
}

.modern-search {
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.05);
  margin-bottom: 16px;
}
:deep(.ant-input-affix-wrapper) {
  padding: 10px 16px;
  border: 1px solid #eee;
}

.category-scroll {
  display: flex;
  gap: 10px;
  overflow-x: auto;
  padding-bottom: 4px;
  scrollbar-width: none; 
  -ms-overflow-style: none;
}
.category-scroll::-webkit-scrollbar { display: none; }

.cat-pill {
  white-space: nowrap;
  padding: 8px 20px;
  border-radius: 50px;
  border: 1px solid #e0e0e0;
  background: white;
  color: #666;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.cat-pill:hover {
  background: #f0f0f0;
}

.cat-pill.active {
  background: #333;
  color: white;
  border-color: #333;
  box-shadow: 0 4px 10px rgba(0,0,0,0.2);
}

/* --- Food Grid --- */
.food-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
  gap: 24px;
}

.food-card {
  background: white;
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 4px 12px rgba(0,0,0,0.05);
  transition: all 0.3s;
  border: 1px solid #f0f0f0;
  display: flex;
  flex-direction: column;
}

.food-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 12px 24px rgba(0,0,0,0.1);
}

.image-wrapper {
  position: relative;
  width: 100%;
  height: 180px;
}

.image-wrapper img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.price-tag {
  position: absolute;
  top: 12px;
  right: 12px;
  background: rgba(255, 255, 255, 0.95);
  padding: 4px 12px;
  border-radius: 8px;
  font-weight: 700;
  color: #333;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.card-body {
  padding: 16px;
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.card-info h3 {
  font-size: 17px;
  font-weight: 700;
  margin: 0 0 6px 0;
  color: #333;
}

.card-info p {
  font-size: 13px;
  color: #888;
  line-height: 1.5;
  margin-bottom: 16px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.add-btn {
  border-radius: 12px;
  font-weight: 600;
  height: 40px;
  background: #f8f9fa;
  color: #333;
  border: 1px solid #eee;
  box-shadow: none;
}
.add-btn:hover {
  background: #ff7e5f;
  color: white;
  border-color: #ff7e5f;
}

.empty-state {
  text-align: center;
  padding: 60px 0;
  color: #999;
}

/* --- Cart Drawer --- */
.drawer-title { font-size: 18px; font-weight: 700; }
.cart-layout { display: flex; flex-direction: column; height: 100%; }
.cart-items { flex: 1; overflow-y: auto; padding: 16px; }
.cart-empty { height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #bbb; gap: 10px; }
.cart-item { display: flex; gap: 12px; margin-bottom: 16px; padding: 12px; background: #fff; border: 1px solid #eee; border-radius: 12px; align-items: center; }
.cart-thumb { width: 60px; height: 60px; border-radius: 8px; object-fit: cover; }
.cart-details { flex: 1; }
.cart-details h4 { font-size: 14px; font-weight: 600; margin: 0; color: #333; }
.cart-price { font-size: 13px; color: #888; }
.qty-controls { display: flex; align-items: center; background: #f5f5f5; border-radius: 8px; padding: 2px; }
.qty-controls button { width: 28px; height: 28px; border: none; background: white; border-radius: 6px; cursor: pointer; display: flex; align-items: center; justify-content: center; font-weight: bold; color: #555; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
.qty-controls span { width: 24px; text-align: center; font-size: 13px; font-weight: 600; }
.cart-footer { padding: 20px; background: white; border-top: 1px solid #eee; box-shadow: 0 -4px}
</style>
