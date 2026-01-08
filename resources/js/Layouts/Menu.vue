<script setup>
  import { ref, watch, onMounted, computed } from 'vue'
  import CanPermission from '@/Pages/Permissions/CanPermission.vue'
  import { Link } from "@inertiajs/vue3";
  import { PieChartOutlined, BookOutlined, DesktopOutlined, BankOutlined, ShopOutlined ,UserOutlined, LockOutlined, TeamOutlined, SettingOutlined, BgColorsOutlined, AppstoreOutlined } from '@ant-design/icons-vue'
  import { isDarkMode } from '../theme/store/theme'
  import { useI18n } from 'vue-i18n'
  const { t } = useI18n()
  const collapsed = ref(false) 
  const openKeys = ref(JSON.parse(localStorage.getItem("openKeys")) || [])
  watch(openKeys, (val) => {
    localStorage.setItem("openKeys", JSON.stringify(val))
  }, { deep: true })







    function getCurrentKey() {
        const path = window.location.pathname
        return path
    }
    const selectedKeys = ref([getCurrentKey()])
    const handleOpenChange = (keys) => {
        const latestOpenKey = keys.find(key => !openKeys.value.includes(key));
        const rootSubmenuKeys = ['sub1', 'sub-students','sub-shop'];
        if (rootSubmenuKeys.includes(latestOpenKey)) {
            openKeys.value = latestOpenKey ? [latestOpenKey] : [];
        } else {
            openKeys.value = keys;
        }
    }





    // 📦 Example icon sources
    const icons = {

        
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
,        dashboard: `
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
` ,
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
,
        score: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gradScore" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#EC4899"/>
      <stop offset="100%" stop-color="#8B5CF6"/>
    </linearGradient>
  </defs>

  <!-- Background circle -->
  <circle cx="12" cy="12" r="10" fill="url(#gradScore)" opacity="0.15"/>

  <!-- Trophy / Star -->
  <path d="M12 6l1.2 2.5 2.8.4-2 2 0.5 2.8L12 12.7 9.5 13.7l0.5-2.8-2-2 2.8-.4L12 6z"
        fill="url(#gradScore)"/>

  <!-- Score Bars -->
  <rect x="6" y="15" width="2" height="4" rx="1" fill="url(#gradScore)" />
  <rect x="11" y="13" width="2" height="6" rx="1" fill="url(#gradScore)" />
  <rect x="16" y="11" width="2" height="8" rx="1" fill="url(#gradScore)" />
</svg>
` ,
   timetable: `
<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gradTimetable" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#3B82F6"/>
      <stop offset="100%" stop-color="#2563EB"/>
    </linearGradient>
  </defs>

  <!-- Calendar body -->
  <rect x="3" y="5" width="18" height="16" rx="2" fill="url(#gradTimetable)" opacity="0.15"/>
  
  <!-- Top bar -->
  <rect x="3" y="5" width="18" height="4" rx="1" fill="url(#gradTimetable)" />

  <!-- Date squares -->
  <rect x="6" y="11" width="3" height="3" rx="0.5" fill="url(#gradTimetable)" />
  <rect x="11" y="11" width="3" height="3" rx="0.5" fill="url(#gradTimetable)" />
  <rect x="16" y="11" width="3" height="3" rx="0.5" fill="url(#gradTimetable)" />

  <rect x="6" y="16" width="3" height="3" rx="0.5" fill="url(#gradTimetable)" />
  <rect x="11" y="16" width="3" height="3" rx="0.5" fill="url(#gradTimetable)" />
  <rect x="16" y="16" width="3" height="3" rx="0.5" fill="url(#gradTimetable)" />
</svg>
`,
        RoomManagement: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gradRoom" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#8B5CF6"/>
      <stop offset="100%" stop-color="#6D28D9"/>
    </linearGradient>
  </defs>

  <!-- Room outline -->
  <rect x="4" y="6" width="16" height="12" rx="2" fill="url(#gradRoom)" opacity="0.15"/>
  <rect x="4" y="6" width="16" height="12" rx="2" fill="none" stroke="url(#gradRoom)" stroke-width="2"/>

  <!-- Door -->
  <rect x="10" y="12" width="4" height="6" rx="1" fill="url(#gradRoom)"/>
</svg>
`,
        myProducts: `

        <!-- my-products_page (outline) 18x18 -->
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
  <defs>
    <linearGradient id="gMyProductsO" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#6366F1"/>
      <stop offset="100%" stop-color="#8B5CF6"/>
    </linearGradient>
  </defs>
  <rect x="5" y="6" width="14" height="12" rx="2" fill="none" stroke="url(#gMyProductsO)" stroke-width="1.3"/>
  <path d="M9 6a3 3 0 0 1 6 0" fill="none" stroke="url(#gMyProductsO)" stroke-width="1.2" stroke-linecap="round"/>
  <rect x="15.2" y="3.6" width="3" height="3" rx="0.8" fill="url(#gMyProductsO)" opacity="0.12"/>
  <path d="M16 4.6l1 1" stroke="url(#gMyProductsO)" stroke-width="1" stroke-linecap="round"/>
</svg>

        `,

        students: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gStudents" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#06B6D4"/>
      <stop offset="100%" stop-color="#3B82F6"/>
    </linearGradient>
  </defs>
  <circle cx="12" cy="7" r="3" fill="url(#gStudents)" opacity="0.95"/>
  <path d="M4 20c0-3.3 3.6-6 8-6s8 2.7 8 6" fill="none" stroke="url(#gStudents)" stroke-width="1.4" stroke-linecap="round"/>
</svg>
`,

        teachers: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gTeachers" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#F59E0B"/>
      <stop offset="100%" stop-color="#EF4444"/>
    </linearGradient>
  </defs>
  <path d="M12 3l6 3v3c0 3-2.7 6-6 6s-6-3-6-6V6l6-3z" fill="url(#gTeachers)"/>
  <path d="M7 20v-2a5 5 0 0 1 10 0v2" fill="none" stroke="url(#gTeachers)" stroke-width="1.2" stroke-linecap="round"/>
</svg>
`,

        academic: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gAcademic" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#10B981"/>
      <stop offset="100%" stop-color="#059669"/>
    </linearGradient>
  </defs>
  <path d="M12 3l9 5-9 5-9-5 9-5z" fill="url(#gAcademic)"/>
  <path d="M3 13v5a2 2 0 0 0 2 2h14" fill="none" stroke="url(#gAcademic)" stroke-width="1.2" stroke-linecap="round"/>
</svg>
`,

        education_levels: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gEduLevels" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#8B5CF6"/>
      <stop offset="100%" stop-color="#06B6D4"/>
    </linearGradient>
  </defs>
  <rect x="3" y="6" width="18" height="12" rx="2" fill="url(#gEduLevels)" opacity="0.12"/>
  <path d="M4 10h16M4 14h10" stroke="url(#gEduLevels)" stroke-width="1.4" stroke-linecap="round"/>
</svg>
`,

        academic_years: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gAcadYears" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#F97316"/>
      <stop offset="100%" stop-color="#F43F5E"/>
    </linearGradient>
  </defs>
  <rect x="3" y="4" width="18" height="16" rx="2" fill="url(#gAcadYears)" opacity="0.14"/>
  <path d="M8 2v4M16 2v4" stroke="url(#gAcadYears)" stroke-width="1.4" stroke-linecap="round"/>
  <text x="12" y="13" font-size="8" text-anchor="middle" fill="url(#gAcadYears)">AY</text>
</svg>
`,

        semesters: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gSemesters" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#06B6D4"/>
      <stop offset="100%" stop-color="#3B82F6"/>
    </linearGradient>
  </defs>
  <circle cx="6.5" cy="12" r="2.5" fill="url(#gSemesters)"/>
  <circle cx="12" cy="12" r="2.5" fill="url(#gSemesters)" opacity="0.85"/>
  <circle cx="17.5" cy="12" r="2.5" fill="url(#gSemesters)" opacity="0.6"/>
</svg>
`,

        programs: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gPrograms" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#06B6D4"/>
      <stop offset="100%" stop-color="#10B981"/>
    </linearGradient>
  </defs>
  <path d="M4 7h16v10H4z" fill="url(#gPrograms)" opacity="0.12"/>
  <path d="M7 10h10M7 13h6" stroke="url(#gPrograms)" stroke-width="1.4" stroke-linecap="round"/>
</svg>
`,

        MajorPricingList: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gMajorPricing" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#F59E0B"/>
      <stop offset="100%" stop-color="#F97316"/>
    </linearGradient>
  </defs>
  <rect x="3" y="5" width="6" height="14" rx="1" fill="url(#gMajorPricing)"/>
  <rect x="10.5" y="9" width="6" height="10" rx="1" fill="url(#gMajorPricing)" opacity="0.85"/>
  <rect x="18" y="12" width="3" height="7" rx="1" fill="url(#gMajorPricing)" opacity="0.7"/>
</svg>
`,

        MajorDegreeLevel: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gDegreeLevel" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#8B5CF6"/>
      <stop offset="100%" stop-color="#6366F1"/>
    </linearGradient>
  </defs>
  <path d="M12 3l8 4-8 4-8-4 8-4z" fill="url(#gDegreeLevel)"/>
  <path d="M6 12v6a2 2 0 0 0 2 2h8" stroke="url(#gDegreeLevel)" stroke-width="1.2" stroke-linecap="round" fill="none"/>
</svg>
`,

        faculties: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gFaculties" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#22C55E"/>
      <stop offset="100%" stop-color="#10B981"/>
    </linearGradient>
  </defs>
  <path d="M12 2l7 4v6c0 3-3 6-7 6s-7-3-7-6V6l7-4z" fill="url(#gFaculties)"/>
  <path d="M8 18h8" stroke="white" stroke-opacity="0.3" stroke-width="1.2" stroke-linecap="round"/>
</svg>
`,

        departments: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gDepartments" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#06B6D4"/>
      <stop offset="100%" stop-color="#3B82F6"/>
    </linearGradient>
  </defs>
  <rect x="3" y="5" width="18" height="4" rx="1.2" fill="url(#gDepartments)"/>
  <rect x="3" y="11" width="10" height="8" rx="1.2" fill="url(#gDepartments)" opacity="0.9"/>
  <rect x="13" y="11" width="8" height="8" rx="1.2" fill="url(#gDepartments)" opacity="0.6"/>
</svg>
`,

        majors: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gMajors" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#EC4899"/>
      <stop offset="100%" stop-color="#8B5CF6"/>
    </linearGradient>
  </defs>
  <path d="M4 7h16v10H4z" fill="url(#gMajors)" opacity="0.12"/>
  <path d="M6 10h12M6 13h8" stroke="url(#gMajors)" stroke-width="1.2" stroke-linecap="round"/>
  <circle cx="18" cy="9" r="1.2" fill="url(#gMajors)"/>
</svg>
`
      ,
      cash: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gCash" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#10B981"/>
      <stop offset="100%" stop-color="#06B6D4"/>
    </linearGradient>
  </defs>
  <rect x="2" y="6" width="20" height="12" rx="2" fill="url(#gCash)" opacity="0.12"/>
  <rect x="4" y="8" width="16" height="8" rx="1.2" stroke="url(#gCash)" stroke-width="1.2" fill="none"/>
  <circle cx="12" cy="12" r="2.2" fill="url(#gCash)"/>
</svg>
`,

}



    const renderGradientIcon = (svgCode, isActive = false) => {
        if (!svgCode) return null
        const replacedSvg = svgCode.replace(
            /url\(#grad(In)?active\)/gi,
            `url(#${isActive ? 'gradActive' : 'gradInactive'})`
        )
        return h('span', {
            innerHTML: replacedSvg,
            style: 'width:18px;height:18px;display:inline-block;'
        })
    }



  const props = defineProps({
    menuMode: {
      type: String,
      default: 'column',
      validator: (val) => ['row', 'column'].includes(val)
    }
  })

  const antMode = computed(() =>
    props.menuMode === 'row' ? 'horizontal' : 'inline'
  )


</script>

<style scoped>
  .ant-menu-item,
  .ant-menu-submenu-title {
    height: 44px;
    line-height: 44px;
    font-size: 14px;
  }
  .ant-menu a {
    text-decoration: none !important;
  }
  .ant-menu a:hover {
    text-decoration: none !important;
  }
</style>

<template>

  <a-menu  
:mode="antMode" :multiple="false" :overflowed-indicator="'⋯'" :theme="isDarkMode ? 'dark' : 'light'"
    :inline-collapsed="collapsed" :selected-keys="selectedKeys" :open-keys="openKeys" @openChange="handleOpenChange">

    <CanPermission :can="['manage_brands']">

      <a-menu-item key="/dashboard">
        <template #icon>
          <span style="display: inline-flex; align-items: center; gap: 4px;">
            <span v-html="icons.dashboard" style="width:18px;height:18px;display:inline-block"></span>
          </span>
        </template>
        <Link href="/dashboard">{{ t('dashboard') }}</Link>
      </a-menu-item>

      <a-menu-item key="/payment-methods">
        <template #icon>
          <span style="display: inline-flex; align-items: center; gap: 4px;">
            <span v-html="icons.cash" style="width:18px;height:18px;display:inline-block"></span>

          </span>
        </template>
        <Link href="/payment-methods">{{ t('payment_methods') }}</Link>
      </a-menu-item>





    </CanPermission>









    <CanPermission :can="['manage_brands']">
      <a-menu-item key="/brands">
        <template #icon>
          <span style="display: inline-flex; align-items: center; gap: 4px;">
            <span v-html="icons.brands" style="width:18px;height:18px;display:inline-block"></span>
          </span>
        </template>
        <Link href="/brands">{{ $t('menu.brands') }}</Link>
      </a-menu-item>
      <a-menu-item key="/schools">
        <template #icon>
          <span style="display: inline-flex; align-items: center; gap: 4px;">
            <span v-html="icons.school" style="width:18px;height:18px;display:inline-block"></span>


          </span>
        </template>

        <Link href="/schools">{{ $t('menu.school_branch') }}</Link>
      </a-menu-item>
    </CanPermission>



    <CanPermission :can="['manage_school']">
      <a-sub-menu :title="$t('menu.manage_school')" key="sub-school">
        <template #icon>
          <span style="display: inline-flex; align-items: center; gap: 4px;">
            <span v-html="icons.manage_school" style="width:18px;height:18px;display:inline-block"></span>

          </span>
        </template>
 


        
        <a-menu-item key="/students">
          <template #icon>
            <span style="display: inline-flex; align-items: center; gap: 4px;">
              <span v-html="icons.students" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/students">{{ $t('menu.students') }}</Link>
        </a-menu-item>
        <a-menu-item key="/students_explorer">
          <template #icon>
            <span style="display: inline-flex; align-items: center; gap: 4px;">
              <span v-html="icons.students" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/students_explorer">{{ $t('menu.students_explorer') }}</Link>
        </a-menu-item>


        

        <a-menu-item key="/admin/applicants">
          <template #icon>
            <span style="display: inline-flex; align-items: center; gap: 4px;">
              <span v-html="icons.students" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/admin/applicants">{{ $t('menu.applicants') }}</Link>
        </a-menu-item>

        

        <a-menu-item key="/teachers">
          <template #icon>
            <span style="display: inline-flex; align-items: center; gap: 4px;">
              <span v-html="icons.teacher" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/teachers">{{ $t('menu.teacher_list') }}</Link>
        </a-menu-item>
        
        <a-menu-item key="/educational/room-management/buildings">
          <template #icon>
            <span style="display: inline-flex; align-items: center; gap: 4px;">
              <span v-html="icons.RoomManagement" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/educational/room-management/buildings">{{ $t('menu.room_management') }}</Link>
        </a-menu-item>


        <a-sub-menu key="Score" :title="$t('menu.score')">
          <template #icon>
            <span style="display: inline-flex; align-items: center; gap: 4px;">
              <span v-html="icons.score" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <a-menu-item key="/educational/scores">
            <template #icon>
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.score" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/educational/scores">{{ $t('menu.score') }}</Link>
          </a-menu-item>
          <a-menu-item key="/educational/score/exams">
            <template #icon>
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.score" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/educational/score/exams">{{ $t('menu.exams') }}</Link>
          </a-menu-item>
          <a-menu-item key="/educational/score/score-types">
            <template #icon>
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.score" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/educational/score/score-types">{{ $t('menu.score-types') }}</Link>
          </a-menu-item>
        </a-sub-menu>


   

        <a-sub-menu key="timetable" :title="$t('menu.timetable')">
          <template #icon>
            <span style="display: inline-flex; align-items: center; gap: 4px;">
              <span v-html="icons.timetable" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>

          <a-menu-item key="/timetables">
            <template #icon>
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.timetable" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/timetables">{{ $t('menu.timetables') }}</Link>
          </a-menu-item>

          <a-menu-item key="/timeslots">
            <template #icon>
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.timetable" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/timeslots">{{ $t('menu.timeslots') }}</Link>
          </a-menu-item>


        </a-sub-menu>










        <a-sub-menu key="academic" :title="$t('menu.academic_section')">

          <template #icon>
            <span style="display: inline-flex; align-items: center; gap: 4px;">
              <span v-html="icons.academic" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>

          <a-menu-item key="/education-levels">
            <template #icon>
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.education_levels" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>

            <Link href="/education-levels">{{ $t('menu.education_levels') }}</Link>
          </a-menu-item>
          <a-menu-item key="/academic-years">
            <template #icon>
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.academic_years" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>

            <Link href="/academic-years">{{ $t('menu.academic_years') }}</Link>
          </a-menu-item>
          <a-menu-item key="/semesters">
            <template #icon>
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.academic_years" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/semesters">{{ $t('menu.semesters') }}</Link>
          </a-menu-item>
          <a-menu-item key="/terms">
            <template #icon>
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.academic_years" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/terms">{{ $t('menu.trem') }}</Link>
          </a-menu-item>
        </a-sub-menu>

        <a-sub-menu key="programs" :title="$t('menu.programs')">
          <template #icon>
            <span style="display: inline-flex; align-items: center; gap: 4px;">
              <span v-html="icons.programs" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>

          <a-menu-item key="/major-pricings">


            <template #icon>
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.MajorPricingList" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>

            <Link href="/major-pricings">{{ $t('menu.major-pricings') }}</Link>
          </a-menu-item>

          <a-menu-item key="/major-degree-levels">
            <template #icon>
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.MajorDegreeLevel" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/major-degree-levels">{{ $t('menu.major_degree_level') }}</Link>
          </a-menu-item>

          <a-menu-item key="/faculties">
            <template #icon>
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.faculties" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/faculties">{{ $t('menu.faculties') }}</Link>
          </a-menu-item>

          <a-menu-item key="/departments">
            <template #icon>
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.departments" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/departments">{{ $t('menu.departments') }}</Link>
          </a-menu-item>

          <a-menu-item key="/majors">
            <template #icon>
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.majors" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/majors">{{ $t('menu.majors') }}</Link>
          </a-menu-item>

          <a-menu-item key="/educational/subjects">
            <template #icon>
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.majors" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/educational/subjects">{{ $t('menu.courses') }}</Link>
          </a-menu-item>
        </a-sub-menu>










        <a-sub-menu key="reports" :title="'របាយការណ៍'">
          <template #icon>
            <span style="display: inline-flex; align-items: center; gap: 4px;">
              <span v-html="icons.reports" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <!-- 🧾 Student Payment Report -->
          <a-menu-item key="/studentpayments">
            <template #icon>
              <span v-html="icons.payment" style="width:18px;height:18px;display:inline-block"></span>
            </template>
            <Link href="/studentpayments">{{ $t('របាយការណ៍បង់ប្រាក់សិស្ស') }}</Link>
          </a-menu-item>
          <!-- 👩‍🏫 Teacher Report -->
          <a-menu-item key="/reports/teachers">
            <template #icon>
              <span v-html="icons.teacher" style="width:18px;height:18px;display:inline-block"></span>
            </template>

            <Link href="/reports/teachers">{{ $t('របាយការណ៍គ្រូ') }}</Link>
          </a-menu-item>




        </a-sub-menu>



      </a-sub-menu>

      <!-- <a-sub-menu key="Finance" :title="'Finance'">
            <template #icon>
                <BankOutlined />
            </template>
            <a-menu-item key="/Finance">
                <Link href="/Finance">Finance</Link>
            </a-menu-item>
        </a-sub-menu>

        <a-sub-menu key="Pharmacy" :title="'Pharmacy'">
            <template #icon>
                <BankOutlined />
            </template>
            <a-menu-item key="/Pharmacy">
                <Link href="/Pharmacy">Pharmacy</Link>
            </a-menu-item>
        </a-sub-menu> -->


    </CanPermission>



    <CanPermission :can="['manage_shop']">

      <a-sub-menu :title="$t('menu.shop')" key="sub-shop">
        <template #icon>
          <span style="display:inline-flex;align-items:center;gap:4px;">
            <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
          </span>
        </template>







        <a-menu-item key="/product">
          <template #icon>
            <span style="display:inline-flex;align-items:center;gap:4px;">
              <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/product">{{ $t('menu.Home') }}</Link>
        </a-menu-item>


        <a-menu-item key="/Banner">
          <template #icon>
            <span style="display:inline-flex;align-items:center;gap:4px;">
              <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/Banner">{{ $t('menu.Banner') }}</Link>
        </a-menu-item>


        <a-menu-item key="/user/Myorders">
          <template #icon>
            <span style="display:inline-flex;align-items:center;gap:4px;">
              <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/user/Myorders">{{ $t('menu.Myorders') }}</Link>
        </a-menu-item>


        <a-menu-item key="/ShippingAddress">
          <template #icon>
            <span style="display:inline-flex;align-items:center;gap:4px;">
              <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/ShippingAddress">{{ $t('menu.ShippingAddress') }}</Link>
        </a-menu-item>


        <a-menu-item key="/myCart">
          <template #icon>
            <span style="display:inline-flex;align-items:center;gap:4px;">
              <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/myCart">{{ $t('menu.myCart') }}</Link>
        </a-menu-item>


        <a-menu-item key="/myproduct">
          <template #icon>
            <span style="display:inline-flex;align-items:center;gap:4px;">
              <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/myproduct">{{ $t('menu.myproduct') }}</Link>
        </a-menu-item>



        <a-menu-item key="/categories/Index">
          <template #icon>
            <span style="display:inline-flex;align-items:center;gap:4px;">
              <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/categories/Index">{{ $t('menu.categories') }}</Link>
        </a-menu-item>


        <a-menu-item key="/sub-categories">
          <template #icon>
            <span style="display:inline-flex;align-items:center;gap:4px;">
              <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/sub-categories">{{ $t('menu.sub_categories') }}</Link>
        </a-menu-item>





        <a-menu-item key="/my-products_page">
          <template #icon>
            <span style="display:inline-flex;align-items:center;gap:4px;">
              <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/my-products_page">{{ $t('menu.my_products_page') }}</Link>
        </a-menu-item>


















        <a-menu-item key="/admin/orders">
          <template #icon>
            <span style="display:inline-flex;align-items:center;gap:4px;">
              <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/admin/orders">{{ $t('menu.admin_orders') }}</Link>
        </a-menu-item>




        <a-menu-item key="/Withdraw">
          <template #icon>
            <span style="display:inline-flex;align-items:center;gap:4px;">
              <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/Withdraw">{{ $t('menu.withdraw') }}</Link>
        </a-menu-item>


        <a-menu-item key="/Coupons/Promotions">
          <template #icon>
            <span style="display:inline-flex;align-items:center;gap:4px;">
              <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>

          <Link href="/Coupons/Promotions">{{ $t('menu.coupons_promotions') }}</Link>
        </a-menu-item>




        <a-menu-item key="/Reports">
          <template #icon>
            <span style="display:inline-flex;align-items:center;gap:4px;">
              <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/Reports">{{ $t('menu.reports') }}</Link>
        </a-menu-item>




        <a-menu-item key="/Settings">
          <template #icon>
            <span style="display:inline-flex;align-items:center;gap:4px;">
              <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>

          <Link href="/Settings">{{ $t('menu.settings') }}</Link>
        </a-menu-item>





        <!-- <a-menu-item key="/products/create">
                    <template #icon>
                        <ShoppingOutlined />
                    </template>
                    <Link href="/products/create">{{ $t('menu.product_create') }}</Link>
                </a-menu-item> -->
      </a-sub-menu>
    </CanPermission>

    <a-sub-menu :title="$t('menu.management_permissions')" key="sub1">
      <template #icon>
        <span style="display:inline-flex;align-items:center;gap:4px;">
          <span v-html="icons.promotion" style="width:18px;height:18px;display:inline-block"></span>
        </span>
      </template>

      <CanPermission :can="['view_permissions']">
        <a-menu-item key="/permissions">
          <template #icon>
            <LockOutlined />
          </template>
          <Link href="/permissions">{{ $t('menu.permissions') }}</Link>
        </a-menu-item>
      </CanPermission>

      <CanPermission :can="['view_roles']">
        <a-menu-item key="/roles">
          <template #icon>
            <UserOutlined />
          </template>
          <Link href="/roles">{{ $t('menu.roles') }}</Link>
        </a-menu-item>
      </CanPermission>

      <CanPermission :can="['view_user']">
        <a-menu-item key="/users">
          <template #icon>
            <TeamOutlined />
          </template>
          <Link href="/users">{{ $t('menu.users') }}</Link>
        </a-menu-item>


        <a-menu-item key="/sessionspage">
          <template #icon>
            <TeamOutlined />
          </template>
          <Link href="/sessionspage">{{ $t('menu.sessionspage') }}</Link>
        </a-menu-item>

      </CanPermission>


      <a-menu-item key="/my-sessionspage">
        <template #icon>
          <TeamOutlined />
        </template>
        <Link href="/my-sessionspage">{{ $t('menu.my_sessionspage') }}</Link>
      </a-menu-item>
    </a-sub-menu>

    <a-menu-item key="/theme/custom">
      <template #icon>
        <span style="display:inline-flex;align-items:center;gap:4px;">
          <span v-html="icons.themeui" style="width:18px;height:18px;display:inline-block"></span>
        </span>
      </template>
      <Link href="/theme/custom">{{ $t('menu.custom_theme') }}</Link>
    </a-menu-item>

    
    <a-menu-item key="/my_register">
      <template #icon>
        <span style="display:inline-flex;align-items:center;gap:4px;">
          <span v-html="icons.themeui" style="width:18px;height:18px;display:inline-block"></span>
        </span>
      </template>
      <Link href="/my_register">{{ $t('menu.my_register') }}</Link>
    </a-menu-item>

    


    <CanPermission :can="['manage_systemsettings']">
      <a-menu-item key="/admin/system-settings">

        <template #icon>
          <span style="display: inline-flex; align-items: center; gap: 4px;">
            <span v-html="icons.settings" style="width:18px;height:18px;display:inline-block"></span>
          </span>
        </template>

        <Link href="/admin/system-settings">{{ t('site_settings') }}</Link>
      </a-menu-item>
    </CanPermission>
  </a-menu>
</template>



