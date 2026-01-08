export const ecommerceIcons = {
cart: `
<svg xmlns="http://www.w3.org/2000/svg" 
  
     viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gCart" x1="0" y1="0" x2="1" y2="1" gradientUnits="userSpaceOnUse">
      <stop offset="0%" stop-color="#06b6d4"/>
      <stop offset="100%" stop-color="#3b82f6"/>
    </linearGradient>
  </defs>

  <g>
    <path d="M3 3h2l1.6 9.6A2 2 0 0 0 8.6 15h8.8a2 2 0 0 0 1.9-1.4L21 6H6" 
          stroke="url(#gCart)" 
          stroke-width="1.4" 
          stroke-linecap="round" 
          stroke-linejoin="round" />
    <circle cx="10" cy="20" r="1.6" fill="url(#gCart)"/>
    <circle cx="18" cy="20" r="1.6" fill="url(#gCart)"/>
  </g>
</svg>
`,

  wishlist: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gWish" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#fb7185"/>
      <stop offset="100%" stop-color="#f97316"/>
    </linearGradient>
  </defs>
  <path d="M12 21s-7-4.5-9-8a5 5 0 0 1 8-6 5 5 0 0 1 8 6c-2 3.5-9 8-9 8z" stroke="url(#gWish)" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" fill="url(#gWish)" opacity="0.14"/>
  <path d="M12 21s-7-4.5-9-8a5 5 0 0 1 8-6 5 5 0 0 1 8 6c-2 3.5-9 8-9 8z" stroke="url(#gWish)" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
</svg>
`,

  search: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gSearch" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#8b5cf6"/>
      <stop offset="100%" stop-color="#06b6d4"/>
    </linearGradient>
  </defs>
  <circle cx="11" cy="11" r="6" stroke="url(#gSearch)" stroke-width="1.4"/>
  <path d="M21 21l-4.3-4.3" stroke="url(#gSearch)" stroke-width="1.6" stroke-linecap="round"/>
</svg>
`,

  filter: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gFilter" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#60a5fa"/>
      <stop offset="100%" stop-color="#34d399"/>
    </linearGradient>
  </defs>
  <path d="M4 6h16M7 12h10M10 18h4" stroke="url(#gFilter)" stroke-width="1.4" stroke-linecap="round"/>
</svg>
`,

  category: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gCategory" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#f472b6"/>
      <stop offset="100%" stop-color="#a78bfa"/>
    </linearGradient>
  </defs>
  <rect x="3" y="4" width="8" height="8" rx="2" fill="url(#gCategory)" opacity="0.16"/>
  <rect x="13" y="4" width="8" height="8" rx="2" fill="url(#gCategory)" opacity="0.08"/>
  <rect x="3" y="14" width="8" height="6" rx="2" fill="url(#gCategory)" opacity="0.08"/>
  <rect x="13" y="14" width="8" height="6" rx="2" fill="url(#gCategory)" opacity="0.16"/>
</svg>
`,

  subcategory: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gSubcat" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#f59e0b"/>
      <stop offset="100%" stop-color="#f97316"/>
    </linearGradient>
  </defs>
  <circle cx="8" cy="8" r="3" fill="url(#gSubcat)" opacity="0.16"/>
  <rect x="12" y="5" width="8" height="6" rx="1.6" fill="url(#gSubcat)" opacity="0.12"/>
  <path d="M4 18h16" stroke="url(#gSubcat)" stroke-width="1.2" stroke-linecap="round"/>
</svg>
`,

  product: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gProduct" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#06b6d4"/>
      <stop offset="100%" stop-color="#3b82f6"/>
    </linearGradient>
  </defs>
  <path d="M3 7l9-4 9 4v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7z" fill="url(#gProduct)" opacity="0.12"/>
  <path d="M12 3v10" stroke="url(#gProduct)" stroke-width="1.2" stroke-linecap="round"/>
  <rect x="7" y="12" width="10" height="6" rx="1" stroke="url(#gProduct)" stroke-width="1.2"/>
</svg>
`,

  tag: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gTag" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#60a5fa"/>
      <stop offset="100%" stop-color="#7c3aed"/>
    </linearGradient>
  </defs>
  <path d="M21 11l-8 8a2 2 0 0 1-2.8 0L3 11V3h8l7.2 8z" fill="url(#gTag)" opacity="0.14"/>
  <circle cx="16" cy="8" r="1.2" fill="url(#gTag)"/>
</svg>
`,

  shop: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gShop" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#34d399"/>
      <stop offset="100%" stop-color="#10b981"/>
    </linearGradient>
  </defs>
  <path d="M3 9h18v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9z" stroke="url(#gShop)" stroke-width="1.3" stroke-linecap="round" fill="url(#gShop)" opacity="0.08"/>
  <path d="M4 9l2-5h12l2 5" stroke="url(#gShop)" stroke-width="1.4" stroke-linecap="round" />
</svg>
`,

  orders: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gOrders" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#f97316"/>
      <stop offset="100%" stop-color="#ef4444"/>
    </linearGradient>
  </defs>
  <rect x="3" y="4"  rx="2" fill="url(#gOrders)" opacity="0.08"/>
  <path d="M7 8h10M7 12h6" stroke="url(#gOrders)" stroke-width="1.3" stroke-linecap="round"/>
  <path d="M7 16h10" stroke="url(#gOrders)" stroke-width="1.3" stroke-linecap="round"/>
</svg>
`,

  checkout: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gCheckout" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#8b5cf6"/>
      <stop offset="100%" stop-color="#06b6d4"/>
    </linearGradient>
  </defs>
  <path d="M3 6h18M6 6l1.6 9.6A2 2 0 0 0 9.6 17h4.8a2 2 0 0 0 1.9-1.4L18 6" stroke="url(#gCheckout)" stroke-width="1.3" stroke-linecap="round"/>
  <path d="M12 3v3" stroke="url(#gCheckout)" stroke-width="1.4" stroke-linecap="round"/>
</svg>
`,

  payment: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gPayment" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#06b6d4"/>
      <stop offset="100%" stop-color="#34d399"/>
    </linearGradient>
  </defs>
  <rect x="3" y="6" width="18" height="12" rx="2" fill="url(#gPayment)" opacity="0.12"/>
  <path d="M3 10h18M8 16h8" stroke="url(#gPayment)" stroke-width="1.3" stroke-linecap="round"/>
  <circle cx="7" cy="12" r="0.9" fill="url(#gPayment)"/>
</svg>
`,

  delivery: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gDelivery" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#f59e0b"/>
      <stop offset="100%" stop-color="#fb7185"/>
    </linearGradient>
  </defs>
  <path d="M3 7h12v8H3z" stroke="url(#gDelivery)" stroke-width="1.3" stroke-linecap="round" fill="url(#gDelivery)" opacity="0.5"/>
  <path d="M15 11h5l1 3v3" stroke="url(#gDelivery)" stroke-width="1.3" stroke-linecap="round"   />
  <circle cx="7" cy="19" r="1.4" fill="url(#gDelivery)"/>
  <circle cx="18" cy="19" r="1.4" fill="url(#gDelivery)"/>
</svg>
`,

  discount: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gDisc" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#a78bfa"/>
      <stop offset="100%" stop-color="#fb7185"/>
    </linearGradient>
  </defs>
  <path d="M21 11l-8 8a2 2 0 0 1-2.8 0L3 10V3h7l8 8z" fill="url(#gDisc)" opacity="0.14"/>
  <circle cx="7.5" cy="7.5" r="1.1" fill="url(#gDisc)"/>
</svg>
`,

  reviews: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gRev" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#f97316"/>
      <stop offset="100%" stop-color="#f59e0b"/>
    </linearGradient>
  </defs>
  <path d="M12 17.3L7.2 20l1-5.4L4 11.6l5.6-.8L12 6l2.4 4.8 5.6.8-4.2 3 1 5.4z" stroke="url(#gRev)" stroke-width="0.9" fill="url(#gRev)" opacity="0.12"/>
</svg>
`,

  user: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gUser" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#60a5fa"/>
      <stop offset="100%" stop-color="#7c3aed"/>
    </linearGradient>
  </defs>
  <circle cx="12" cy="8" r="3" fill="url(#gUser)" opacity="0.14"/>
  <path d="M4 20c0-4 4-6 8-6s8 2 8 6" stroke="url(#gUser)" stroke-width="1.3" stroke-linecap="round"/>
</svg>
`,

  settings: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gSet" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#34d399"/>
      <stop offset="100%" stop-color="#10b981"/>
    </linearGradient>
  </defs>
  <path d="M12 15.5A3.5 3.5 0 1 0 12 8.5a3.5 3.5 0 0 0 0 7z" stroke="url(#gSet)" stroke-width="1.1" fill="url(#gSet)" opacity="0.12"/>
  <path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a1 1 0 0 1-1.4 1.4l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.6V20a1 1 0 0 1-2 0v-.4a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1A1 1 0 0 1 6.9 19l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.6-1H5a1 1 0 0 1 0-2h.4a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9L6 7.6A1 1 0 0 1 7.4 6.2l.1.1a1.7 1.7 0 0 0 1.9.3h.1a1.7 1.7 0 0 0 1-1.6V5a1 1 0 0 1 2 0v.4c.2.7.7 1.3 1.4 1.6h.1a1.7 1.7 0 0 0 1.9-.3l.1-.1A1 1 0 0 1 17.1 6l-.1.1a1.7 1.7 0 0 0-.3 1.9c.3.7.9 1.2 1.6 1.4H19a1 1 0 0 1 0 2h-.4c-.7.2-1.3.7-1.6 1.4z" stroke="url(#gSet)" stroke-width="0.9" fill="none"/>
</svg>
`,

  wallet: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gWallet" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#06b6d4"/>
      <stop offset="100%" stop-color="#0ea5e9"/>
    </linearGradient>
  </defs>
  <rect x="3" y="6" width="16" height="12" rx="2" stroke="url(#gWallet)" stroke-width="1.2" fill="url(#gWallet)" opacity="0.08"/>
  <circle cx="18" cy="12" r="1.3" fill="url(#gWallet)"/>
</svg>
`,

  coupon: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gCoupon" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#fb7185"/>
      <stop offset="100%" stop-color="#f97316"/>
    </linearGradient>
  </defs>
  <path d="M21 10v4a1 1 0 0 1-1 1h-4a1 1 0 0 0 0 2h4a3 3 0 0 0 3-3v-4a1 1 0 0 0-1-1h-4a1 1 0 0 1 0-2h4a3 3 0 0 1 1 2z" fill="url(#gCoupon)" opacity="0.10"/>
  <circle cx="12" cy="12" r="1.2" fill="url(#gCoupon)"/>
</svg>
`,

  support: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24" fill="none">
  <defs>
    <linearGradient id="gSup" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#a78bfa"/>
      <stop offset="100%" stop-color="#60a5fa"/>
    </linearGradient>
  </defs>
  <path d="M12 2a10 10 0 0 0-7 17l-1 3 4-1a10 10 0 1 0 4-19z" stroke="url(#gSup)" stroke-width="1.1" fill="url(#gSup)" opacity="0.08"/>
  <path d="M12 8v4M12 16h.01" stroke="url(#gSup)" stroke-width="1.4" stroke-linecap="round"/>
</svg>
`,
  
  
  
  laptop: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gLaptop" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#3B82F6"/>
      <stop offset="100%" stop-color="#06B6D4"/>
    </linearGradient>
  </defs>
  <rect x="3" y="5" width="18" height="11" rx="2" fill="url(#gLaptop)" opacity="0.12"/>
  <path d="M2 18h20" stroke="url(#gLaptop)" stroke-width="1.4" stroke-linecap="round"/>
</svg>
`,
  
  
  phone: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gPhone" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#06B6D4"/>
      <stop offset="100%" stop-color="#3B82F6"/>
    </linearGradient>
  </defs>
  <rect x="7" y="3" width="10" height="18" rx="2" stroke="url(#gPhone)" stroke-width="1.4"/>
  <circle cx="12" cy="17" r="1" fill="url(#gPhone)"/>
</svg>
`,

  tshirt: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gTshirt" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#EC4899"/>
      <stop offset="100%" stop-color="#A855F7"/>
    </linearGradient>
  </defs>
  <path d="M4 5l4-2 4 2 4-2 4 2v5l-2 10H6L4 10V5z" stroke="url(#gTshirt)" stroke-width="1.3" fill="url(#gTshirt)" opacity="0.12"/>
</svg>
`,

  shoes: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gShoes" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#F97316"/>
      <stop offset="100%" stop-color="#F43F5E"/>
    </linearGradient>
  </defs>
  <path d="M3 14l5 2 4-3 4 2 5 1v3H3v-5z" stroke="url(#gShoes)" stroke-width="1.4" fill="url(#gShoes)" opacity="0.12"/>
</svg>
`,

  homeLiving: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gHome" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#10B981"/>
      <stop offset="100%" stop-color="#3B82F6"/>
    </linearGradient>
  </defs>
  <path d="M3 10l9-6 9 6v10a2 2 0 0 1-2 2h-4v-6H9v6H5a2 2 0 0 1-2-2V10z"
        stroke="url(#gHome)" stroke-width="1.3" fill="url(#gHome)" opacity="0.12"/>
</svg>
`,

  gameController: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gGame" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#8B5CF6"/>
      <stop offset="100%" stop-color="#06B6D4"/>
    </linearGradient>
  </defs>
  <path d="M6 16l2-3h8l2 3" stroke="url(#gGame)" stroke-width="1.4"/>
  <circle cx="8" cy="10" r="1.3" fill="url(#gGame)"/>
  <circle cx="16" cy="10" r="1.3" fill="url(#gGame)"/>
</svg>
`,

  groceryFood: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gGrocery" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#34D399"/>
      <stop offset="100%" stop-color="#10B981"/>
    </linearGradient>
  </defs>
  <path d="M4 20h16M5 20L8 5h8l3 15" 
        stroke="url(#gGrocery)" stroke-width="1.4" fill="url(#gGrocery)" opacity="0.12"/>
</svg>
`,

  babyBottle: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gBaby" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#60A5FA"/>
      <stop offset="100%" stop-color="#3B82F6"/>
    </linearGradient>
  </defs>
  <path d="M10 2h4v4h-4zM6 6h12l-2 14H8L6 6z"
        stroke="url(#gBaby)" stroke-width="1.4" fill="url(#gBaby)" opacity="0.12"/>
</svg>
`,

  cosmetics: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gCos" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#F472B6"/>
      <stop offset="100%" stop-color="#A855F7"/>
    </linearGradient>
  </defs>
  <rect x="5" y="3" width="6" height="18" rx="2" fill="url(#gCos)" opacity="0.12"/>
  <rect x="13" y="8" width="6" height="13" rx="2" stroke="url(#gCos)" stroke-width="1.3"/>
</svg>
`,

  book: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gBook" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#F59E0B"/>
      <stop offset="100%" stop-color="#EF4444"/>
    </linearGradient>
  </defs>
  <path d="M3 4h8v16H3zM13 4h8v16h-8z" 
        stroke="url(#gBook)" stroke-width="1.3" fill="url(#gBook)" opacity="0.10"/>
</svg>
`,

  headphones: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gHead" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#3B82F6"/>
      <stop offset="100%" stop-color="#A855F7"/>
    </linearGradient>
  </defs>
  <path d="M4 12a8 8 0 0 1 16 0" stroke="url(#gHead)" stroke-width="1" fill="none"/>
  <rect x="3" y="12" width="4" height="8" rx="2" fill="url(#gHead)" opacity="1.14"/>
  <rect x="17" y="12" width="4" height="8" rx="2" fill="url(#gHead)" opacity="1.14"/>
</svg>
`,

  smartwatch: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gWatch" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#06B6D4"/>
      <stop offset="100%" stop-color="#0EA5E9"/>
    </linearGradient>
  </defs>
  <rect x="7" y="6" width="10" height="12" rx="3" fill="url(#gWatch)" opacity="0.12"/>
  <circle cx="12" cy="12" r="3" stroke="url(#gWatch)" stroke-width="1.3"/>
</svg>
`,

  autoMotor: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gAuto" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#F97316"/>
      <stop offset="100%" stop-color="#EF4444"/>
    </linearGradient>
  </defs>
  <path d="M3 12l2-5h14l2 5v6H3v-6z"
        stroke="url(#gAuto)" stroke-width="1.3" fill="url(#gAuto)" opacity="1"/>
  <circle cx="7" cy="18" r="2" fill="url(#gAuto)"/>
  <circle cx="17" cy="18" r="2" fill="url(#gAuto)"/>
</svg>
`,
tools: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gTools" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#34D399"/>
      <stop offset="100%" stop-color="#10B981"/>
    </linearGradient>
  </defs>
  <path d="M12 2a5 5 0 0 0 0 10 5 5 0 0 0 4-2l6 6-2 2-6-6a5 5 0 0 0-2 4 5 5 0 0 0 0 10"
        stroke="url(#gTools)" stroke-width="1.3" fill="url(#gTools)" opacity="0.12"/>
</svg>
`,


box: `
<svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gBox" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#8B5CF6"/>
      <stop offset="100%" stop-color="#06B6D4"/>
    </linearGradient>
  </defs>
  <path d="M3 7l9-4 9 4v10l-9 4-9-4V7z"
        stroke="url(#gBox)" stroke-width="1.3" fill="url(#gBox)" opacity="1"/>
  <path d="M12 3v18" stroke="url(#gBox)" stroke-width="1.2"/>
</svg>
`,





edit: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
<defs>
  <linearGradient id="gEdit" x1="0" y1="0" x2="1" y2="1">
    <stop offset="0%" stop-color="#8B5CF6"/>
    <stop offset="100%" stop-color="#06B6D4"/>
  </linearGradient>
</defs>
<path d="M4 20h4l10-10-4-4L4 16v4z" stroke="url(#gEdit)" stroke-width="1.3" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
<path d="M14 6l4 4" stroke="url(#gEdit)" stroke-width="1.3" stroke-linecap="round"/>
</svg>
`,

delete: `
<?xml version="1.0" encoding="UTF-8"?><svg  viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" color="#FF0000FF" stroke-width="1.5"><path d="M20 9L18.005 20.3463C17.8369 21.3026 17.0062 22 16.0353 22H7.96474C6.99379 22 6.1631 21.3026 5.99496 20.3463L4 9" fill="#E40000FF"></path><path d="M20 9L18.005 20.3463C17.8369 21.3026 17.0062 22 16.0353 22H7.96474C6.99379 22 6.1631 21.3026 5.99496 20.3463L4 9H20Z" stroke="#E20000FF" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path><path d="M21 6H15.375M3 6H8.625M8.625 6V4C8.625 2.89543 9.52043 2 10.625 2H13.375C14.4796 2 15.375 2.89543 15.375 4V6M8.625 6H15.375" stroke="#B80000FF" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path></svg>
`,

view: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
<defs>
  <linearGradient id="gView" x1="0" y1="0" x2="1" y2="1">
    <stop offset="0%" stop-color="#8B5CF6"/>
    <stop offset="100%" stop-color="#06B6D4"/>
  </linearGradient>
</defs>
<path d="M2 12s4-6 10-6 10 6 10 6-4 6-10 6S2 12 2 12z" stroke="url(#gView)" stroke-width="1.3" fill="none"/>
<circle cx="12" cy="12" r="2.5" stroke="url(#gView)" stroke-width="1.3"/>
</svg>
`,

plus: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
<defs>
  <linearGradient id="gPlus" x1="0" y1="0" x2="1" y2="1">
    <stop offset="0%" stop-color="#8B5CF6"/>
    <stop offset="100%" stop-color="#06B6D4"/>
  </linearGradient>
</defs>
<path d="M12 5v14M5 12h14" stroke="url(#gPlus)" stroke-width="1.4" stroke-linecap="round"/>
</svg>
`,


minus: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
<defs>
  <linearGradient id="gMinus" x1="0" y1="0" x2="1" y2="1">
    <stop offset="0%" stop-color="#8B5CF6"/>
    <stop offset="100%" stop-color="#06B6D4"/>
  </linearGradient>
</defs>
<path d="M5 12h14" stroke="url(#gMinus)" stroke-width="1.4" stroke-linecap="round"/>
</svg>
`,

save: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
<defs>
  <linearGradient id="gSave" x1="0" y1="0" x2="1" y2="1">
    <stop offset="0%" stop-color="#8B5CF6"/>
    <stop offset="100%" stop-color="#06B6D4"/>
  </linearGradient>
</defs>
<path d="M5 5h10l4 4v10H5V5z" stroke="url(#gSave)" stroke-width="1.3" fill="none"/>
<path d="M9 5v5h6V5" stroke="url(#gSave)" stroke-width="1.3"/>
</svg>
`,

update: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
<defs>
  <linearGradient id="gUp" x1="0" y1="0" x2="1" y2="1">
    <stop offset="0%" stop-color="#8B5CF6"/>
    <stop offset="100%" stop-color="#06B6D4"/>
  </linearGradient>
</defs>
<path d="M4 4v6h6" stroke="url(#gUp)" stroke-width="1.3" stroke-linecap="round"/>
<path d="M20 20v-6h-6" stroke="url(#gUp)" stroke-width="1.3" stroke-linecap="round"/>
<path d="M6 10a7 7 0 0 1 12-4M18 14a7 7 0 0 1-12 4" stroke="url(#gUp)" stroke-width="1.3"/>
</svg>
`,


check: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
<defs>
  <linearGradient id="gCheck" x1="0" y1="0" x2="1" y2="1">
    <stop offset="0%" stop-color="#8B5CF6"/>
    <stop offset="100%" stop-color="#06B6D4"/>
  </linearGradient>
</defs>
<path d="M5 13l4 4 10-10" stroke="url(#gCheck)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
`,



close: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
<defs>
  <linearGradient id="gClose" x1="0" y1="0" x2="1" y2="1">
    <stop offset="0%" stop-color="#8B5CF6"/>
    <stop offset="100%" stop-color="#06B6D4"/>
  </linearGradient>
</defs>
<path d="M6 6l12 12M18 6L6 18" stroke="url(#gClose)" stroke-width="1.4" stroke-linecap="round"/>
</svg>
`,

error: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
<defs>
  <linearGradient id="gErr" x1="0" y1="0" x2="1" y2="1">
    <stop offset="0%" stop-color="#8B5CF6"/>
    <stop offset="100%" stop-color="#06B6D4"/>
  </linearGradient>
</defs>
<circle cx="12" cy="12" r="9" stroke="url(#gErr)" stroke-width="1.4" fill="none"/>
<path d="M12 8v5M12 16h.01" stroke="url(#gErr)" stroke-width="1.6" stroke-linecap="round"/>
</svg>
`,

warning: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
<defs>
  <linearGradient id="gWarn" x1="0" y="0" x2="1" y2="1">
    <stop offset="0%" stop-color="#8B5CF6"/>
    <stop offset="100%" stop-color="#06B6D4"/>
  </linearGradient>
</defs>
<path d="M12 4l9 16H3l9-16z" stroke="url(#gWarn)" stroke-width="1.3" fill="none" stroke-linejoin="round"/>
<path d="M12 10v4M12 17h.01" stroke="url(#gWarn)" stroke-width="1.5" stroke-linecap="round"/>
</svg>
`,



info: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
<defs>
  <linearGradient id="gInfo" x1="0" y="0" x2="1" y2="1">
    <stop offset="0%" stop-color="#8B5CF6"/>
    <stop offset="100%" stop-color="#06B6D4"/>
  </linearGradient>
</defs>
<circle cx="12" cy="12" r="9" stroke="url(#gInfo)" stroke-width="1.3" fill="none"/>
<path d="M12 10v5M12 7h.01" stroke="url(#gInfo)" stroke-width="1.5" stroke-linecap="round"/>
</svg>
`,

search: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
<defs>
  <linearGradient id="gSearch" x1="0" x2="1" y="0" y2="1">
    <stop offset="0%" stop-color="#8B5CF6"/>
    <stop offset="100%" stop-color="#06B6D4"/>
  </linearGradient>
</defs>
<circle cx="11" cy="11" r="6" stroke="url(#gSearch)" stroke-width="1.4" fill="none"/>
<path d="M21 21l-4.3-4.3" stroke="url(#gSearch)" stroke-width="1.4" stroke-linecap="round"/>
</svg>
`,

filter: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
<defs>
  <linearGradient id="gFilter" x1="0" y="0" x2="1" y2="1">
    <stop offset="0%" stop-color="#8B5CF6"/>
    <stop offset="100%" stop-color="#06B6D4"/>
  </linearGradient>
</defs>
<path d="M4 6h16M7 12h10M10 18h4" stroke="url(#gFilter)" stroke-width="1.5" stroke-linecap="round"/>
</svg>
`,

sort: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
<defs>
  <linearGradient id="gSort" x1="0" y="0" x2="1" y2="1">
    <stop offset="0%" stop-color="#8B5CF6"/>
    <stop offset="100%" stop-color="#06B6D4"/>
  </linearGradient>
</defs>
<path d="M8 6l-3 3h6l-3-3zM16 18l3-3h-6l3 3z" fill="url(#gSort)" stroke="none"/>
</svg>
`,

refresh: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
<defs>
  <linearGradient id="gRef" x1="0" x2="1" y="0" y2="1">
    <stop offset="0%" stop-color="#8B5CF6"/>
    <stop offset="100%" stop-color="#06B6D4"/>
  </linearGradient>
</defs>
<path d="M4 4v6h6" stroke="url(#gRef)" stroke-width="1.3" stroke-linecap="round"/>
<path d="M20 20v-6h-6" stroke="url(#gRef)" stroke-width="1.3" stroke-linecap="round"/>
<path d="M6 10a7 7 0 0 1 12-4M18 14a7 7 0 0 1-12 4" stroke="url(#gRef)" stroke-width="1.3"/>
</svg>
`,

print: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
<defs>
  <linearGradient id="gPrint" x1="0" x2="1" y="0" y2="1">
    <stop offset="0%" stop-color="#8B5CF6"/>
    <stop offset="100%" stop-color="#06B6D4"/>
  </linearGradient>
</defs>
<rect x="6" y="3" width="12" height="5" stroke="url(#gPrint)" stroke-width="1.3" fill="none"/>
<rect x="6" y="16" width="12" height="5" stroke="url(#gPrint)" stroke-width="1.3" fill="none"/>
<rect x="4" y="8" width="16" height="8" stroke="url(#gPrint)" stroke-width="1.3" fill="none"/>
</svg>
`,

download: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
<defs>
  <linearGradient id="gDown" x1="0" y="0" x2="1" y2="1">
    <stop offset="0%" stop-color="#8B5CF6"/>
    <stop offset="100%" stop-color="#06B6D4"/>
  </linearGradient>
</defs>
<path d="M12 3v12" stroke="url(#gDown)" stroke-width="1.4" stroke-linecap="round"/>
<path d="M8 11l4 4 4-4" stroke="url(#gDown)" stroke-width="1.4" stroke-linecap="round"/>
<rect x="4" y="17" width="16" height="4" stroke="url(#gDown)" stroke-width="1.3"fill="none"/>


</svg>
`,






}
