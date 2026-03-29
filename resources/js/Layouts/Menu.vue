<script setup>
  import { ref, watch, computed } from 'vue'
  import CanPermission from '@/Pages/Permissions/CanPermission.vue'
  import { Link } from "@inertiajs/vue3";
  import { 
    UserOutlined, 
    LockOutlined, 
    TeamOutlined, 
    DashboardOutlined,
    ShopOutlined,
    BookOutlined,
    BankOutlined,
    CalendarOutlined,
    TrophyOutlined,
    HomeOutlined,
    AppstoreOutlined,
    BoxPlotOutlined,
    SoundOutlined,
    CreditCardOutlined,
    MessageOutlined,
    PictureOutlined,
    SettingOutlined,
    BgColorsOutlined
  } from '@ant-design/icons-vue'

  import { useI18n } from 'vue-i18n'
  const { t } = useI18n()
  const collapsed = ref(false) 
  const openKeys = ref(JSON.parse(localStorage.getItem("openKeys")) || [])
  
  // Watch openKeys to persist state
  watch(openKeys, (val) => {
    localStorage.setItem("openKeys", JSON.stringify(val))
  }, { deep: true })

  // Use usePage to get reactive url for selectedKeys
  import { usePage } from '@inertiajs/vue3'
  const page = usePage()
  
  // Selected keys should match the current URL path
  const selectedKeys = ref([])
  
  // Sync selected keys with URL
  watch(
    () => page.url,
    (url) => {
      // Get path without query params
      const path = url.split('?')[0]
      selectedKeys.value = [path]
      
      // Optional: Auto-expand submenus if they contain the active path
      // rootSubmenuKeys should be defined or we can infer them
    },
    { immediate: true }
  )

  const handleOpenChange = (keys) => {
    openKeys.value = keys;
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



const user = computed(() => page.props.auth.user)
const isStudent = computed(() => user.value?.student !== null)
</script>


<template>

  <a-menu  

:mode="antMode" :multiple="false" :overflowed-indicator="'⋯'" :theme="'light'"
    :inline-collapsed="collapsed" :selected-keys="selectedKeys" :open-keys="openKeys" @openChange="handleOpenChange">


<!--  for student  -->

  <a-menu-item v-if="isStudent" key="/dashboard/students">
        <template #icon>
          <i class="fa-solid fa-gauge-high"></i>
        </template>
      <Link href="/dashboard/students" :preserve-scroll="true">
        {{ $t('dashboard') }}
      </Link>
    </a-menu-item>

    <a-menu-item v-if="isStudent" key="/my_register">
      <template #icon>
        <i class="fa-solid fa-graduation-cap"></i>
      </template>
      <Link href="/my_register" :preserve-scroll="true">{{ $t('menu.my_register') }}</Link>
    </a-menu-item>

    <a-menu-item v-if="isStudent" key="/profile">
      <template #icon>
        <i class="fa-solid fa-money-bill-transfer"></i>
      </template>
      <Link href="/profile" :preserve-scroll="true">{{ $t('menu.top_up') }}</Link>
    </a-menu-item>

    




    <!-- for admin  -->

 <CanPermission :role="['Admin', 'Super-Admin']" > 
      <a-menu-item key="/dashboard">
        <template #icon>
          <DashboardOutlined />
        </template>
        <Link href="/dashboard" :preserve-scroll="true" :preserve-state="true" replace>{{ t('dashboard') }}</Link>
      </a-menu-item>
 </CanPermission> 



 
 <CanPermission :role="['Admin', 'Super-Admin']" > 



      <a-sub-menu :title="$t('menu.manage_school')" key="sub-school">
        <template #icon>
          <BankOutlined />
        </template>
          <a-menu-item key="/students">
            <template #icon>
              <i class="fa-solid fa-user-graduate"></i>
            </template>
            <Link href="/students" :preserve-scroll="true" :preserve-state="true" replace>{{ $t('menu.students') }}</Link>
          </a-menu-item>

          
        <!-- <a-sub-menu key="students" :title="$t('menu.students')">
          
          
          <template #icon>
            <span class="menu-icon">
              <span v-html="icons.students" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>


          <a-menu-item key="/students">
            <template #icon>
              <span class="menu-icon">
                <span v-html="icons.students" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/students">{{ $t('menu.students') }}</Link>
          </a-menu-item>

          
          <a-menu-item key="/students_explorer">
            <template #icon>
              <span class="menu-icon">
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.students" style="width:18px;height:18px;display:inline-block"></span>
              </span>
              </span>
            </template>
            <Link href="/students_explorer">{{ $t('menu.students_explorer') }}</Link>
          </a-menu-item>
          <a-menu-item key="/admin/applicants">
            <template #icon>
              <span class="menu-icon">
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.students" style="width:18px;height:18px;display:inline-block"></span>
              </span>
              </span>
            </template>
            <Link href="/admin/applicants">{{ $t('សិស្សដាក់ពាក្យ') }}</Link>
          </a-menu-item>
          <a-menu-item key="/studentpayments">
            <template #icon>
              <span class="menu-icon">
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.payment" style="width:18px;height:18px;display:inline-block"></span>
              </span>
              </span>
            </template>
            <Link href="/studentpayments">{{ $t('សិស្សបង់ប្រាក់') }}</Link>
          </a-menu-item>
        </a-sub-menu> -->




        <a-menu-item key="/teachers">
          <template #icon>
            <i class="fa-solid fa-chalkboard-user"></i>
          </template>
          <Link href="/teachers" :preserve-scroll="true" :preserve-state="true" replace>{{ $t('menu.teacher_list') }}</Link>
        </a-menu-item>
        



        <a-menu-item key="/educational/room-management/buildings">
          <template #icon>
            <HomeOutlined />
          </template>
          <Link href="/educational/room-management/buildings" :preserve-scroll="true" :preserve-state="true" replace>{{ $t('menu.room_management') }}</Link>
        </a-menu-item>



          <a-sub-menu key="scores" :title="$t('menu.score')">
            <template #icon>
              <TrophyOutlined />
            </template>

            <a-menu-item key="/educational/scores/dashboard">
              <template #icon>
                <TrophyOutlined />
              </template>
              <Link href="/educational/scores/dashboard" :preserve-scroll="true" :preserve-state="true" replace>{{ $t('menu.score_dashboard') }}
                      <a-badge 
                count="Dev" 
                color="cyan" 
                :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }"  />
              </Link>
            </a-menu-item>


            <a-menu-item key="/educational/score/score-types">
              <template #icon>
                <TrophyOutlined />
              </template>
              <Link href="/educational/score/score-types" :preserve-scroll="true" :preserve-state="true" replace>{{ $t('menu.score_types') }}
                      <a-badge 
                count="Dev" 
                color="cyan" 
                :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }"  />
              </Link>
            </a-menu-item>


            <a-menu-item key="/educational/scores/settings">
              <template #icon>
                <TrophyOutlined />
              </template>
              <Link href="/educational/scores/settings" :preserve-scroll="true" :preserve-state="true" replace>{{ $t('menu.score_settings') }}
                      <a-badge 
                count="Dev" 
                color="cyan" 
                :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }"  />
              </Link>
            </a-menu-item>





          <a-menu-item key="/educational/scores">
            <template #icon>
              <TrophyOutlined />
            </template>


              <Link href="/educational/scores" :preserve-scroll="true" :preserve-state="true" replace>{{ $t('menu.score') }}
                      <a-badge 
                count="Dev" 
                color="cyan" 
                :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }"  />
              </Link>
            </a-menu-item>

             <a-menu-item key="/educational/attendance">
            <template #icon>
              <TeamOutlined />
            </template>
            <Link href="/educational/attendance" :preserve-scroll="true" :preserve-state="true" replace>{{ $t('menu.attendance') }}
                  <a-badge 
              count="Dev" 
              color="cyan" 
              :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }" 
            /></Link>
          </a-menu-item>
          


          </a-sub-menu>





       

   


           <a-sub-menu key="timetables" :title="$t('menu.timetables')">
            <template #icon>
              <CalendarOutlined />
            </template>

          <a-menu-item key="/timetables">
            <template #icon>
              <CalendarOutlined />
            </template>
            <Link href="/timetables" :preserve-scroll="true" :preserve-state="true" replace>{{ $t('menu.timetables') }}</Link>
          </a-menu-item>

          <a-menu-item key="/timeslots">
            <template #icon>
              <CalendarOutlined />
            </template>
            <Link href="/timeslots" :preserve-scroll="true" :preserve-state="true" replace>{{ $t('menu.timeslots') }}</Link>
          </a-menu-item>

          <a-menu-item key="/study-shifts">
            <template #icon>
              <CalendarOutlined />
            </template>
            <Link href="/study-shifts" :preserve-scroll="true" :preserve-state="true" replace>{{ $t('menu.study_shifts') }}</Link>
          </a-menu-item>
          </a-sub-menu>

         











          <a-menu-item key="/academic-years">
            <template #icon>
              <i class="fa-solid fa-calendar-check"></i>
           </template>
            <Link href="/academic-years" :preserve-scroll="true" :preserve-state="true" replace>{{ $t('menu.academic_years') }}</Link>
          </a-menu-item>


    

        <a-sub-menu key="programs" :title="$t('menu.programs')">
          <template #icon>
            <AppstoreOutlined />
          </template>

        <a-menu-item key="/major-pricings">
            <template #icon>
              <i class="fa-solid fa-tags"></i>
           </template>
            <Link href="/major-pricings" :preserve-scroll="true" :preserve-state="true" replace>{{ $t('menu.major_pricing_list') }}</Link>
          </a-menu-item>



          <a-menu-item key="/faculties">
            <template #icon>
                            <i class="fa-solid fa-book-open"></i>

            </template>
            <Link href="/faculties" :preserve-scroll="true" :preserve-state="true" replace>{{ $t('menu.faculties') }}</Link>
          </a-menu-item>

          <a-menu-item key="/departments">
            <template #icon>
                         <i class="fa-solid fa-book-open"></i>

            </template>
            <Link href="/departments" :preserve-scroll="true" :preserve-state="true" replace>{{ $t('menu.departments') }}</Link>
          </a-menu-item>

          <a-menu-item key="/majors">
              <template #icon>
              <i class="fa-solid fa-book-open"></i>
            </template>
            <Link href="/majors" :preserve-scroll="true" :preserve-state="true" replace>{{ $t('menu.majors') }}</Link>
          </a-menu-item>
          
         <a-menu-item key="/major-degree-levels">
            <template #icon>
              <i class="fa-solid fa-medal"></i>
            </template>
            <Link href="/major-degree-levels" :preserve-scroll="true" :preserve-state="true" replace>{{ $t('menu.major_degree_level') }}</Link>
          </a-menu-item>

          <a-menu-item key="/educational/subjects">
            <template #icon>
              <i class="fa-solid fa-book-open"></i>
            </template>
           <Link href="/educational/subjects" :preserve-scroll="true" :preserve-state="true" replace>{{ $t('menu.subjects') }}</Link>
          </a-menu-item>

        <a-menu-item key="/educational/curriculums">
          <template #icon>
            <i class="fa-solid fa-scroll"></i>
          </template>
          <Link href="/educational/curriculums" :preserve-scroll="true" :preserve-state="true" replace>
            <span>{{ $t('menu.curriculum') }}</span>
            <a-badge 
              count="Dev" 
              color="cyan" 
              :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }" 
            />
          </Link>
        </a-menu-item>
        </a-sub-menu>
      </a-sub-menu>
 </CanPermission> 



    <CanPermission :can="['manage_shop']">



      <a-sub-menu  key="sub-shop">

        <template #title>
          <span>
            <ShopOutlined />
            <span style="margin-right: 8px;">{{ $t('menu.shop') }}</span>
            <a-badge count="Dev" color="cyan" :number-style="{ fontSize: '8px' }" />
          </span>
        </template>


    

            <a-menu-item key="/categoriespage">
          <template #icon>
            <i class="fa-solid fa-layer-group"></i>
            
          </template>

         <Link href="/categoriespage" :preserve-scroll="true">{{ $t('menu.categories') }}
                       <a-badge 
              count="Dev" 
              color="cyan" 
              :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }" 
            />
        </Link>
        </a-menu-item>

        <a-menu-item key="/admin/pos">
          <template #icon>
            <i class="fa-solid fa-layer-group"></i>
            
          </template>

         <Link href="/admin/pos" :preserve-scroll="true">{{ $t('menu.pos') }}
                       <a-badge 
              count="Dev" 
              color="cyan" 
              :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }" 
            />
        </Link>
        </a-menu-item>



        <a-menu-item key="/product">
          <template #icon>
            <i class="fa-solid fa-earth-americas"></i>
          </template>
          <Link href="/product" :preserve-scroll="true">{{ $t('public') }}
                         <a-badge 
              count="Dev" 
              color="cyan" 
              :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }" 
            />
          </Link>



        </a-menu-item>



   

   

        <a-menu-item key="/admin/products">
          <template #icon>
            <BoxPlotOutlined />
          </template>
          <Link href="/admin/products" :preserve-scroll="true">{{ $t('product') }}
                         <a-badge 
              count="Dev" 
              color="cyan" 
              :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }" 
            />
          </Link>
        </a-menu-item>

 



        <a-menu-item key="/admin/orders">
          <template #icon>
            <i class="fa-solid fa-receipt"></i>
          </template>
          <Link href="/admin/orders" :preserve-scroll="true">{{ $t('menu.admin_orders') }}
                         <a-badge 
              count="Dev" 
              color="cyan" 
              
              :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }" 
            />
          </Link>
        </a-menu-item>






      </a-sub-menu>
    </CanPermission>

    <CanPermission :can="['view_permissions']">


    <a-sub-menu :title="$t('menu.management_permissions')" key="sub1">
      <template #icon>
        <SoundOutlined />
      </template>

      <CanPermission :can="['view_permissions']">
        <a-menu-item key="/permissions">
          <template #icon>
              <!-- <span class="menu-icon">

            <LockOutlined />
            </span> -->

             <LockOutlined />


          </template>
          <Link href="/permissions" :preserve-scroll="true">{{ $t('menu.permissions') }}</Link>
        </a-menu-item>
      </CanPermission>

      <CanPermission :can="['view_roles']">
        <a-menu-item key="/roles">
          <template #icon>  
            <UserOutlined />
          </template>
          <Link href="/roles" :preserve-scroll="true">{{ $t('menu.roles') }}</Link>
        </a-menu-item>
      </CanPermission>

      <CanPermission :can="['view_user']">
        <a-menu-item key="/users">
          <template #icon>
            <TeamOutlined />
          </template>
          <Link href="/users" :preserve-scroll="true">{{ $t('menu.users') }}</Link>
        </a-menu-item>

        <a-menu-item key="/sessionspage">
          <template #icon>
            <i class="fa-solid fa-clock-rotate-left"></i>
          </template>
          <Link href="/sessionspage" :preserve-scroll="true">{{ $t('menu.sessionspage') }}</Link>
        </a-menu-item>

      </CanPermission>


      <a-menu-item key="/my-sessionspage">
        <template #icon>
          <i class="fa-solid fa-user-clock"></i>
        </template>
        <Link href="/my-sessionspage" :preserve-scroll="true">{{ $t('menu.my_sessionspage') }}</Link>
      </a-menu-item>
    </a-sub-menu>
    </CanPermission>




    <!-- <CanPermission :can="['manage_systemsettings']"> -->



      <CanPermission :can="['view_announcements']">
          <a-menu-item key="/announcements">
              <template #icon>
                <i class="fa-solid fa-bullhorn"></i>
              </template>
              <Link href="/announcements" :preserve-scroll="true">{{ $t('menu.announcements') }}</Link>
          </a-menu-item>


          <a-menu-item key="/cms/posts">
              <template #icon>
                <i class="fa-solid fa-newspaper"></i>
              </template>

              <Link href="/cms/posts" :preserve-scroll="true">{{ $t('menu.cms_posts') }}</Link>
          </a-menu-item>


        <a-menu-item key="/educational/dms">
          <template #icon>
            <i class="fa-solid fa-hotel"></i>
          </template>
          <Link href="/educational/dms" :preserve-scroll="true">{{ $t('menu.dms') }}
                <a-badge 
              count="Dev" 
              color="cyan" 
              :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }" 
            /></Link>
        </a-menu-item>





          <a-sub-menu key="lms_menu">
  <template #icon>
    <i class="fa-solid fa-book-open-reader"></i>
  </template>
  <template #title>{{ $t('menu.lms') }}
                            <a-badge 
              count="Dev" 
              color="cyan" 
              :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }" 
            />
    
  </template>

  <a-menu-item key="/lms/library">
    <template #icon>
      <i class="fa-solid fa-magnifying-glass"></i>
    </template>
    <Link href="/lms/library" :preserve-scroll="true">{{ $t('menu.search_books') }}
                              <a-badge 
              count="Dev" 
              color="cyan" 
              :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }" 
            />
    </Link>
  </a-menu-item>

  <a-menu-item key="/lms/books">
    <template #icon>
      <i class="fa-solid fa-book-bookmark"></i>
    </template>
    <Link href="/lms/books" :preserve-scroll="true">{{ $t('menu.manage_books') }}
                              <a-badge 
              count="Dev" 
              color="cyan" 
              :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }" 
            />
    </Link>
  </a-menu-item>

  <a-menu-item key="/lms/categories">
    <template #icon>
      <i class="fa-solid fa-layer-group"></i>
    </template>
    <Link href="/lms/categories" :preserve-scroll="true">{{ $t('menu.book_categories') }}
                            <a-badge 
              count="Dev" 
              color="cyan" 
              :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }" 
            /></Link>
  </a-menu-item>

            <a-menu-item key="/lms/locations">
              <template #icon>
                <i class="fa-solid fa-location-dot"></i>
              </template>
              <Link href="/lms/locations" :preserve-scroll="true">{{ $t('menu.book_locations') }}
                                      <a-badge 
                        count="Dev" 
                        color="cyan" 
                        :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }" 
                      /></Link>
            </a-menu-item>

        <a-menu-item key="/lms/borrows/create">
          <template #icon>
            <i class="fa-solid fa-hand-holding-hand"></i>
          </template>
          <Link href="/lms/borrows/create" :preserve-scroll="true">{{ $t('menu.issue_books') }}
                                  <a-badge 
                    count="Dev" 
                    color="cyan" 
                    :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }" 
                  /></Link>
        </a-menu-item>

          <a-menu-item key="/lms/borrows">
            <template #icon>
              <i class="fa-solid fa-clock-rotate-left"></i>
            </template>
            <Link href="/lms/borrows" :preserve-scroll="true">{{ $t('menu.borrow_history') }}
                                    <a-badge 
                      count="Dev" 
                      color="cyan" 
                      :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }" 
                    /></Link>
          </a-menu-item>
        </a-sub-menu>

          <a-menu-item key="/ms/chat">
              <template #icon>
                <MessageOutlined />
              </template>
              <Link href="/ms/chat" :preserve-scroll="true">{{ $t('menu.messages') }}
                                      <a-badge 
              count="Dev" 
              color="cyan" 
              :number-style="{ fontSize: '8px', marginLeft: '8px', verticalAlign: 'middle' }" 
            /></Link>
          </a-menu-item>




          
      </CanPermission>
      
 <CanPermission :role="['Admin', 'Super-Admin']" > 
 
        <a-menu-item key="/Banner">
          <template #icon>
            <PictureOutlined />
          </template>
          <Link href="/Banner" :preserve-scroll="true">{{ $t('menu.Banner') }}</Link>
        </a-menu-item>

      <a-menu-item key="/payment-methods">
        <template #icon>
          <CreditCardOutlined />
        </template>
        <Link href="/payment-methods" :preserve-scroll="true">{{ t('payment_methods') }}</Link>
      </a-menu-item>



<!-- 
      <a-menu-item key="/admin/system-settings">

        <template #icon>
          <span class="menu-icon">
            <span v-html="icons.settings" style="width:18px;height:18px;display:inline-block"></span>
          </span>
        </template>

        <Link href="/admin/system-settings" :preserve-scroll="true">{{ t('site_settings') }}</Link>
      </a-menu-item>
       -->
    </CanPermission>






        <a-menu-item key="/theme/custom">
      <template #icon>
        <BgColorsOutlined />
      </template>
      <Link href="/theme/custom" :preserve-scroll="true">{{ $t('menu.custom_theme') }}</Link>
    </a-menu-item>

    

  </a-menu>
</template>

<style scoped>
  .ant-menu a {
    text-decoration: none !important;
  }

.ant-menu-item-selected .menu-icon,
.ant-menu-submenu-selected .menu-icon {


}

.icon-box {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 14px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.gradient-blue { background: linear-gradient(135deg, #3b82f6, #2563eb); }
.gradient-purple { background: linear-gradient(135deg, #a855f7, #7c3aed); }
.gradient-orange { background: linear-gradient(135deg, #f97316, #ea580c); }
.gradient-green { background: linear-gradient(135deg, #22c55e, #16a34a); }


</style>



