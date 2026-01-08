export default {


      school: '/icons/school.png',
    shop: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18">
  <defs>
    <!-- 🌈 Gradient for Active -->
    <linearGradient id="gradShopActive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#F43F5E"/>  <!-- rose -->
      <stop offset="100%" stop-color="#F59E0B"/> <!-- amber -->
    </linearGradient>
    <!-- ⚪ Gradient for Inactive -->
    <linearGradient id="gradShopInactive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#9CA3AF"/>
      <stop offset="100%" stop-color="#6B7280"/>
    </linearGradient>
  </defs>

  <!-- Roof -->
  <path fill="url(#gradShopActive)" d="M2 8l2-4h16l2 4v2H2V8z"/>

  <!-- Building -->
  <rect x="3" y="10" width="18" height="10" rx="1" ry="1" fill="url(#gradShopInactive)"/>

  <!-- Door -->
  <rect x="10" y="14" width="4" height="6" fill="#fff"/>
</svg>
`
,    dashboard: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18">
  <defs>
    <linearGradient id="gradActive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#3B82F6" />
      <stop offset="100%" stop-color="#06B6D4" />
    </linearGradient>
    <linearGradient id="gradInactive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#A1A1AAAD" />
      <stop offset="100%" stop-color="#71717A92" />
    </linearGradient>
  </defs>
  <path 
    fill="url(#gradActive)"
    d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"
  />
</svg>
`,


        brands: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18">
  <defs>
    <linearGradient id="gradBrandActive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#8B5CF6" />
      <stop offset="100%" stop-color="#EC4899" />
    </linearGradient>
    <linearGradient id="gradBrandInactive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#9CA3AF" />
      <stop offset="100%" stop-color="#6B7280" />
    </linearGradient>
  </defs>
  <path 
    fill="url(#gradBrandActive)"
    d="M6 3h6a5 5 0 0 1 0 10H6V3zm0 12h7a5 5 0 0 1 0 10H6v-10z"
  />
</svg>
`,





        school: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18">
  <defs>
    <!-- Gradient ពេល Active -->
    <linearGradient id="gradSchoolActive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#2563EB" />   <!-- blue -->
      <stop offset="100%" stop-color="#06B6D4" /> <!-- cyan -->
    </linearGradient>
    <!-- Gradient ពេល Inactive -->
    <linearGradient id="gradSchoolInactive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#9CA3AF" />
      <stop offset="100%" stop-color="#6B7280" />
    </linearGradient>
  </defs>

  <!-- Roof -->
  <path fill="url(#gradSchoolActive)" d="M3 10l9-7 9 7v2H3v-2z"/>
  
  <!-- Building -->
  <path fill="url(#gradSchoolActive)" d="M5 12h14v8H5z"/>
  
  <!-- Door -->
  <rect x="11" y="15" width="2" height="5" fill="#fff"/>
</svg>
`
        ,

        // ⚙️ SETTINGS
        settings: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18">
  <defs>
    <linearGradient id="gradSettingsActive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#8B5CF6"/>
      <stop offset="100%" stop-color="#EC4899"/>
    </linearGradient>
    <linearGradient id="gradSettingsInactive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#9CA3AF"/>
      <stop offset="100%" stop-color="#6B7280"/>
    </linearGradient>
  </defs>
  <path fill="url(#gradSettingsActive)" d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zm10 4c0-.7-.06-1.38-.18-2.05l2.11-1.65-2-3.46-2.49 1a9.93 9.93 0 0 0-3.54-2.05L15 2h-6l-.9 2.79a9.93 9.93 0 0 0-3.54 2.05l-2.49-1-2 3.46L2.18 9.95A10.4 10.4 0 0 0 2 12c0 .7.06 1.38.18 2.05l-2.11 1.65 2 3.46 2.49-1a9.93 9.93 0 0 0 3.54 2.05L9 22h6l.9-2.79a9.93 9.93 0 0 0 3.54-2.05l2.49 1 2-3.46-2.11-1.65A10.4 10.4 0 0 0 22 12z"/>
</svg>
`,

        // 🎨 THEME UI (custom theme)
        themeui: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18">
  <defs>
    <linearGradient id="gradThemeActive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#22C55E"/>
      <stop offset="100%" stop-color="#10B981"/>
    </linearGradient>
    <linearGradient id="gradThemeInactive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#9CA3AF"/>
      <stop offset="100%" stop-color="#6B7280"/>
    </linearGradient>
  </defs>
  <circle cx="12" cy="12" r="9" fill="url(#gradThemeActive)"/>
  <path fill="#fff" d="M12 3v18a9 9 0 0 0 0-18z"/>
</svg>
`,

        // 🛡️ PERMISSION / PROMOTION
        promotion: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18">
  <defs>
    <linearGradient id="gradPromotionActive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#F59E0B"/>
      <stop offset="100%" stop-color="#F97316"/>
    </linearGradient>
    <linearGradient id="gradPromotionInactive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#9CA3AF"/>
      <stop offset="100%" stop-color="#6B7280"/>
    </linearGradient>
  </defs>
  <path fill="url(#gradPromotionActive)" d="M12 2l8 4v6c0 5-3.33 9.74-8 10-4.67-.26-8-5-8-10V6l8-4z"/>
  <path fill="#fff" d="M12 8l-2 4h4l-2 4"/>
</svg>
`
,


        user: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18"><path fill="currentColor" d="M12 12a5 5 0 100-10 5 5 0 000 10zm0 2c-4.33 0-8 2.17-8 4v2h16v-2c0-1.83-3.67-4-8-4z"/></svg>`


   
   
   
   ,
   

   reports: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18">
  <defs>
    <linearGradient id="gradThemeActive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#22C55E"/>
      <stop offset="100%" stop-color="#10B981"/>
    </linearGradient>
    <linearGradient id="gradThemeInactive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#9CA3AF"/>
      <stop offset="100%" stop-color="#6B7280"/>
    </linearGradient>
  </defs>

  <!-- Outer circle (background) -->
  <circle cx="12" cy="12" r="10" fill="url(#gradThemeActive)" opacity="0.15" />

  <!-- Bar chart style -->
  <rect x="6" y="13" width="2" height="5" rx="1" fill="url(#gradThemeActive)" />
  <rect x="11" y="10" width="2" height="8" rx="1" fill="url(#gradThemeActive)" />
  <rect x="16" y="7" width="2" height="11" rx="1" fill="url(#gradThemeActive)" />

  <!-- Line spark above bars -->
  <path d="M5 10 L9 8 L13 12 L17 6" fill="none" stroke="url(#gradThemeActive)" stroke-width="1.5" stroke-linecap="round" />
</svg>
`




        ,
        payment: `
  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
    <defs>
      <linearGradient id="gradPay" x1="0" y1="0" x2="1" y2="1">
        <stop offset="0%" stop-color="#22C55E"/>
        <stop offset="100%" stop-color="#10B981"/>
      </linearGradient>
    </defs>
    <rect x="3" y="6" width="18" height="12" rx="2" ry="2" fill="url(#gradPay)" opacity="0.15"/>
    <path fill="url(#gradPay)" d="M5 10h14v2H5zM9 14h6v1H9z"/>
    <circle cx="7" cy="14" r="1" fill="url(#gradPay)" />
  </svg>
  `,

        teacher: `
  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
    <defs>
      <linearGradient id="gradTeacher" x1="0" y1="0" x2="1" y2="1">
        <stop offset="0%" stop-color="#22C55E"/>
        <stop offset="100%" stop-color="#10B981"/>
      </linearGradient>
    </defs>
    <circle cx="12" cy="8" r="3" fill="url(#gradTeacher)" opacity="0.9"/>
    <path fill="url(#gradTeacher)" d="M4 19c0-3 3-5 8-5s8 2 8 5v1H4z"/>
  </svg>
  `,

        major: `
  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
    <defs>
      <linearGradient id="gradMajor" x1="0" y1="0" x2="1" y2="1">
        <stop offset="0%" stop-color="#22C55E"/>
        <stop offset="100%" stop-color="#10B981"/>
      </linearGradient>
    </defs>
    <path fill="url(#gradMajor)" d="M12 2 1 7l11 5 9-4v9h2V7l-11-5z"/>
    <path fill="url(#gradMajor)" opacity="0.4" d="M12 12 3 8v8l9 4 9-4v-2l-9 4z"/>
  </svg>
  `,
        manage_school: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18">
  <defs>
    <linearGradient id="gradSchool" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#22C55E"/>
      <stop offset="100%" stop-color="#10B981"/>
    </linearGradient>
  </defs>

  <!-- Base building -->
  <rect x="4" y="9" width="16" height="10" rx="1.5" fill="url(#gradSchool)" opacity="0.15"/>
  
  <!-- Roof -->
  <path d="M3 9L12 4l9 5" fill="none" stroke="url(#gradSchool)" stroke-width="1.8" stroke-linejoin="round"/>

  <!-- Door -->
  <rect x="10.5" y="13" width="3" height="6" rx="0.5" fill="url(#gradSchool)"/>

  <!-- Windows -->
  <rect x="6.5" y="12" width="2" height="2" rx="0.3" fill="url(#gradSchool)"/>
  <rect x="15.5" y="12" width="2" height="2" rx="0.3" fill="url(#gradSchool)"/>

  <!-- Flag pole -->
  <path d="M12 4v-1.5" stroke="url(#gradSchool)" stroke-width="1.5" stroke-linecap="round"/>
  <path d="M12 2.5h3v2h-3z" fill="url(#gradSchool)"/>
</svg>
`
        
        
        
}