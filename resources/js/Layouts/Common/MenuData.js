/**
 * RAW Menu Configuration
 * This file is shared between Menu.vue and AppPortal.vue
 */
export const getMenuData = (t, { isStudent, isTeacher, isAdmin, isLeader }) => [
  // --- Student Section ---
  {
    key: '/dashboard/students',
    href: '/dashboard/students',
    label: t('menu_dashboard'),
    icon: 'gauge-high',
    visible: isStudent,
  },
  {
    key: '/my_register',
    href: '/my_register',
    label: t('menu.my_register'),
    icon: 'graduation-cap',
    visible: isStudent,
  },
  {
    key: '/evaluation/report-issue',
    href: '/evaluation/report-issue',
    label: `${t('menu.suggestion_box')} (Suggestion Box)`,
    icon: 'MessageOutlined',
    badge: { count: 'Box', color: 'blue' },
    visible: true,
  },

  {
    key: '/myTranscript',
    href: '/myTranscript',
    label: t('menu.my_transcript'),
    icon: 'TrophyOutlined',
    visible: isStudent,
  },
  /*
  
  {
    key: '/educational/student/leave',
    href: '/educational/student/leave',
    label: t('menu.student_leave'),
    icon: 'FormOutlined',
    badge: { count: 'New', color: 'pink' },
    visible: isStudent,
  },

  {
    key: '/myAttendance',
    href: '/myAttendance',
    label: t('menu.my_attendance'),
    icon: 'CalendarOutlined',
    badge: { count: 'New', color: 'blue' },
    visible: isStudent,
  },
  {
    key: '/student/leader',
    href: '/student/leader',
    label: t('menu.student_leader') || 'ប្រធានថ្នាក់',
    icon: 'TrophyOutlined',
    badge: { count: 'Leader', color: 'gold' },
    visible: isStudent && isLeader,
  },
  {
    key: '/myTimetables',
    href: '/myTimetables',
    label: t('menu.my_timetable'),
    icon: 'CalendarOutlined',
    badge: { count: 'New', color: 'blue' },
    visible: isStudent,
  },

  { type: 'divider', visible: isStudent },
   */

  // --- Teacher Section ---
  {
    key: '/dashboard/teachers',
    href: '/dashboard/teachers',
    label: t('menu_dashboard'),
    icon: 'gauge-high',
    visible: isTeacher,
  },


  {
    key: '/teacher-portal/students',
    href: '/teacher-portal/students',
    label: t('menu.my_students'),
    icon: 'UserOutlined',
    visible: isTeacher,
  },


  {
    key: '/teacher-portal/students/score',
    href: '/teacher-portal/students/score',
    label: t('menu.student_scores'),
    icon: 'BookOutlined',
    visible: isTeacher,
  },
  /*

  {
    key: '/teacher-portal/students/attendance',
    href: '/teacher-portal/students/attendance',
    label: t('menu.student_attendance'),
    icon: 'CalendarOutlined',
    visible: isTeacher,
  },
  {
    key: '/myTimetables_teachers',
    href: '/myTimetables_teachers',
    label: t('menu.my_timetable'),
    icon: 'ScheduleOutlined',
    visible: isTeacher,
  },
  {
    key: '/myAttendance_teacher',
    href: '/myAttendance_teacher',
    label: t('menu.my_attendance_teaching'),
    icon: 'CalendarOutlined',
    visible: isTeacher,
  },
  { type: 'divider', visible: isTeacher },

*/

  // --- Admin Section ---
  {
    key: '/dashboard',
    href: '/dashboard',
    label: t('menu_dashboard'),
    icon: 'DashboardOutlined',
    gradient: 'bg-gradient-to-br from-blue-500 to-cyan-600',
    roles: ['Admin', 'Super-Admin'],
  },

  {
    key: 'students',
    label: t('menu.students'),
    icon: 'TeamOutlined',
    can: ['view_student', 'view_studentpayments'],
    roles: ['Admin', 'Super-Admin'],
    children: [
      { key: '/students', href: '/students', can: ['view_student'], label: t('menu.students'), icon: 'user-graduate' },
      { key: '/studentpayments', href: '/studentpayments', can: ['view_studentpayments'], label: t('menu.studentpayments'), icon: 'user-graduate' },
      { key: '/studentpayments/debts', href: '/studentpayments/debts', can: ['view_studentpayments'], label: `${t('menu.student_debts')} (Debts)`, icon: 'CreditCardOutlined' },
      { key: '/educational/billing', href: '/educational/billing', can: ['view_studentpayments'], label: t('menu.registration_billing'), icon: 'file-invoice-dollar' },
      { key: '/applicants', href: '/admin/applicants', can: ['view_student'], label: t('menu.applicants'), icon: 'user-graduate' },
    ],
  },

  {
    key: 'teachers-group',
    label: t('menu.teacher_list'),
    icon: 'chalkboard-user',
    can: ['view_teacher'],
    roles: ['Admin', 'Super-Admin'],
    children: [
      { key: '/teachers', href: '/teachers', label: t('menu.teacher_list'), icon: 'chalkboard-user' },
      { key: '/teachers/subject', href: '/teachers/subject', label: t('menu.teacher_subject_control'), icon: 'BookOutlined' },
      { key: '/teachers/TeacherTeachingTime', href: '/teachers/TeacherTeachingTime', label: t('menu.teacher_teaching_time_control'), icon: 'ClockCircleOutlined' },
    ]
  },


  {
    key: 'scores',
    label: t('menu.score'),
    icon: 'TrophyOutlined',
    can: ['view_scoressettings', 'view_scores'],
    children: [
      { key: '/educational/score/score-types', href: '/educational/score/score-types', label: t('menu.score_types'), can: ['view_scoressettings'], icon: 'TrophyOutlined', badge: { count: 'Dev', color: 'cyan' } },
      { key: '/educational/scores/settings/Academic Rules', href: '/educational/scores/settings/Academic Rules', can: ['view_scoressettings'], label: t('academic_rules'), icon: 'SafetyOutlined', badge: { count: 'Dev', color: 'cyan' } },
      { key: '/educational/scores/settings/Grade Settings', href: '/educational/scores/settings/Grade Settings', can: ['view_scoressettings'], label: t('grade_settings'), icon: 'TrophyOutlined', badge: { count: 'Dev', color: 'cyan' } },

      { key: '/educational/scores/settings/summaries', href: '/educational/scores/settings/summaries', label: 'សង្ខេបពិន្ទុ', can: ['view_scoressettings'], icon: 'TableOutlined' },
      { key: '/educational/scores/major-total', href: '/educational/scores/major-total', label: 'ពិន្ទុតាមដេប៉ាតឺម៉ង់', can: ['view_scores'], icon: 'BarChartOutlined' },
      { key: '/educational/scores/major-total/yearly', href: '/educational/scores/major-total/yearly', label: 'ពិន្ទុប្រចាំឆ្នាំ', can: ['view_scores'], icon: 'LineChartOutlined' },
      { key: '/educational/scores', href: '/educational/scores', label: t('menu.score'), icon: 'TrophyOutlined', badge: { count: 'Dev', color: 'cyan' } },
    ],
  },

  {
    key: 'ranking',
    label: t('menu.ranking'),
    icon: 'CrownOutlined',
    roles: ['Admin', 'Super-Admin', 'Teacher'],
    children: [
      { key: '/educational/ranking/students', href: '/educational/ranking/students', label: t('top_students') || 'សិស្សឆ្នើម', icon: 'UserOutlined' },
      { key: '/educational/ranking/teachers', href: '/educational/ranking/teachers', label: t('top_teachers') || 'គ្រូបង្រៀនឆ្នើម', icon: 'StarOutlined' },
    ],
  },

  /*
  {
    key: 'attendance',
    label: t('menu.attendance'),
    icon: 'TeamOutlined',
    can: ['view_attendance',],
    children: [
      {
        key: '/educational/attendance', href: '/educational/attendance', label: t('menu.attendance'),
        can: ['view_attendance',],
        icon: 'TeamOutlined', badge: { count: 'Dev', color: 'cyan' }
      },
      {
        key: '/educational/teacher/attendance', href: '/educational/teacher/attendance',
        can: ['view_attendance',],
        label: t('menu.teacher_attendance'), icon: 'TeamOutlined', badge: { count: 'Dev', color: 'cyan' }
      },
      {
        key: '/educational/student/leave/approval', href: '/educational/student/leave/approval',
        can: ['view_attendance',],
        label: t('menu.leave_approval'), icon: 'CheckSquareOutlined', badge: { count: 'Pro', color: 'orange' }
      },
    ],
  },
  */

  {
    key: 'evaluation_menu',
    label: t('menu.evaluation') || 'ការវាយតម្លៃ (Evaluation)',
    icon: 'FormOutlined',
    roles: ['Admin', 'Super-Admin'],
    children: [
      { key: '/evaluation/dashboard', href: '/evaluation/dashboard', label: 'ផ្ទាំងគ្រប់គ្រង', icon: 'DashboardOutlined' },
      { key: '/evaluation', href: '/evaluation', label: t('menu.evaluation_list') || 'បញ្ជីការវាយតម្លៃ', icon: 'UnorderedListOutlined' },
      { key: '/evaluation/criteria', href: '/evaluation/criteria', label: t('menu.criteria_management') || 'គ្រប់គ្រងលក្ខខណ្ឌ', icon: 'SettingOutlined' },
      { key: '/evaluation/forms', href: '/evaluation/forms', label: t('menu.form_builder') || 'បង្កើតទម្រង់', icon: 'FormOutlined' },
      { key: '/evaluation/admin/reports', href: '/evaluation/admin/reports', label: 'មតិយោបល់ (Reports)', icon: 'MessageOutlined', badge: { count: 'New', color: 'orange' } },

    ],
  },
  {
    key: 'events_menu',
    label: 'គ្រប់គ្រងព្រឹត្តិការណ៍ (Events)',
    icon: 'CalendarOutlined',
    roles: ['Admin', 'Super-Admin'],
    children: [
      { key: '/admin/events', href: '/admin/events', label: 'បញ្ជីព្រឹត្តិការណ៍', icon: 'UnorderedListOutlined' },
    ],
  },
  /*


  {
    key: 'timetables',
    label: t('menu.timetables'),
    icon: 'CalendarOutlined',
    can: ['view_timetables'],
    children: [
      { key: '/timetables', href: '/timetables', label: t('menu.timetables'), icon: 'CalendarOutlined' },
      { key: '/timeslots', href: '/timeslots', label: t('menu.timeslots'), icon: 'CalendarOutlined', can: ['view_timetables'] },
      { key: '/study-shifts', href: '/study-shifts', label: t('menu.study_shifts'), icon: 'CalendarOutlined', can: ['view_timetables'] },
    ],
  },
*/


  {
    key: 'academicyears',
    label: t('menu.academic_years'),
    icon: 'CalendarOutlined',
    can: ['view_academic_years'],
    children: [
      { key: '/academic-years', href: '/academic-years', label: t('menu.academic_years'), can: ['view_academic_years'], icon: 'calendar-check' },
      { key: '/semesters', href: '/semesters', label: t('menu.semesters'), can: ['view_academic_years'], icon: 'calendar-days' },
    ],
  },

  /*
  
    { key: '/rooms', href: '/rooms', label: t('menu.rooms'), icon: 'HomeOutlined', can: ['view_rooms'] },
  */

  {
    key: 'scholarships',
    label: t('menu.scholarships'),
    icon: 'AppstoreOutlined',
    can: ['view_structure'],
    children: [
      { key: '/educational/scholarships/settings', href: '/educational/scholarships/settings', label: 'ប្រភេទអាហារូបករណ៍', icon: 'award' },
      { key: '/educational/scholarships/candidates', href: '/educational/scholarships/candidates', label: 'បេក្ខជនអាហារូបករណ៍ (Pre-Student)', icon: 'user-plus' },
      { key: '/educational/scholarships/claims', href: '/educational/scholarships/claims', label: 'ការស្នើសុំ និងបញ្ជាក់ (Claims)', icon: 'user-check' },
    ],
  },

  {
    key: 'programs',
    label: t('menu.programs'),
    icon: 'AppstoreOutlined',
    can: ['view_structure'],
    children: [
      { key: '/educational/structure/tuition-fees', href: '/educational/structure/tuition-fees', label: 'តម្លៃសិក្សាគោល (Tuition Fees)', icon: 'dollar-sign' },
      { key: '/educational/curriculums', href: '/educational/curriculums', label: t('menu.curriculum'), icon: 'scroll' },
      { key: '/faculties', href: '/faculties', label: t('menu.faculties'), icon: 'book-open' },
      { key: '/departments', href: '/departments', label: t('menu.departments'), icon: 'book-open' },
      { key: '/majors', href: '/majors', label: t('menu.majors'), icon: 'book-open' },
      { key: '/major-degree-levels', href: '/major-degree-levels', label: t('menu.major_degree_level'), icon: 'medal' },
      { key: '/educational/subjects', href: '/educational/subjects', label: t('menu.subjects'), icon: 'book-open' },
    ],
  },



  { key: '/announcements', href: '/announcements', label: t('menu.announcements'), icon: 'bullhorn', gradient: 'bg-gradient-to-br from-red-400 to-red-600', can: ['view_announcements'] },
  { key: '/cms/posts', href: '/cms/posts', label: t('menu.cms_posts'), icon: 'newspaper', gradient: 'bg-gradient-to-br from-red-400 to-red-600', can: ['view_cms'] },


  /*
  { key: '/educational/expenses', href: '/educational/expenses', label: t('menu.expenses'), icon: 'DollarCircleOutlined', can: ['view_structure'] },

  {
    key: 'dormitory_menu',
    label: t('menu.dms') || 'Dormitory',
    icon: 'BankOutlined',
    can: ['view_announcements'],
    children: [
      { key: '/educational/dms/dashboard', href: '/educational/dms/dashboard', label: t('menu.dms_dashboard') || 'Dashboard', icon: 'DashboardOutlined' },
      { key: '/educational/dms', href: '/educational/dms', label: t('menu.dms_overview') || 'Overview', icon: 'LayoutOutlined' },
      { key: '/educational/dms/billing', href: '/educational/dms/billing', label: t('menu.dms_billing') || 'Billing', icon: 'DollarCircleOutlined' },
      { key: '/educational/dms/logs', href: '/educational/dms/logs', label: t('menu.dms_logs') || 'History Logs', icon: 'HistoryOutlined' },
      { key: '/educational/dms/prices', href: '/educational/dms/prices', label: t('menu.dms_prices') || 'Stay Pricing', icon: 'DollarOutlined' },
      { key: '/educational/dms/payments', href: '/educational/dms/payments', label: t('menu.dms_payments') || 'Fee Payments', icon: 'CreditCardOutlined' },
    ],
  },
  {
    key: 'lms_menu',
    label: t('menu.lms'),
    icon: 'book-open-reader',
    can: ['view_announcements'],
    badge: { count: 'Dev', color: 'cyan' },
    children: [
      { key: '/lms/library/Dashboard', href: '/lms/library/Dashboard', label: t('menu.lms_dashboard') || 'Dashboard', icon: 'DashboardOutlined' },
      { key: '/lms/library', href: '/lms/library', label: t('menu.search_books'), icon: 'magnifying-glass', badge: { count: 'Dev', color: 'cyan' } },
      { key: '/lms/books', href: '/lms/books', label: t('menu.manage_books'), icon: 'book-bookmark', badge: { count: 'Dev', color: 'cyan' } },
      { key: '/lms/categories', href: '/lms/categories', label: t('menu.book_categories'), icon: 'layer-group', badge: { count: 'Dev', color: 'cyan' } },
      { key: '/lms/locations', href: '/lms/locations', label: t('menu.book_locations'), icon: 'location-dot', badge: { count: 'Dev', color: 'cyan' } },
      { key: '/lms/borrows/create', href: '/lms/borrows/create', label: t('menu.issue_books'), icon: 'hand-holding-hand', badge: { count: 'Dev', color: 'cyan' } },
      { key: '/lms/borrows', href: '/lms/borrows', label: t('menu.borrow_history'), icon: 'clock-rotate-left', badge: { count: 'Dev', color: 'cyan' } },
    ],
  },


  {
    key: 'guesthouse_menu',
    label: 'Guesthouse',
    icon: 'HomeOutlined',
    roles: ['Admin', 'Super-Admin'],
    children: [
      { key: '/guesthouse/dashboard', href: '/guesthouse/dashboard', label: 'Dashboard', icon: 'DashboardOutlined' },
      { key: '/guesthouse/rooms', href: '/guesthouse/rooms', label: 'Rooms Management', icon: 'door-open' },
      { key: '/guesthouse/bookings', href: '/guesthouse/bookings', label: 'Bookings & Check-ins', icon: 'key' },
      { key: '/guesthouse/whiteboard', href: '/guesthouse/whiteboard', label: 'Whiteboard', icon: 'LayoutOutlined' },
      { key: '/guesthouse/reports', href: '/guesthouse/reports', label: 'Financial Reports', icon: 'BarChartOutlined' },
      { key: '/guesthouse/settings', href: '/guesthouse/settings', label: 'Settings (Amenities & Items)', icon: 'SettingOutlined' },
    ],
  },

  {
    key: 'cafes_pos_menu',
    label: 'Cafes POS',
    icon: 'ShopOutlined',
    roles: ['Admin', 'Super-Admin'],
    badge: { count: 'New', color: 'green' },
    children: [
      { key: '/cafes-pos/dashboard', href: '/cafes-pos/dashboard', label: t('cafe.dashboard'), icon: 'DashboardOutlined' },
      { key: '/cafes-pos/orders/pos', href: '/cafes-pos/orders/pos', label: t('cafe.pos'), icon: 'DesktopOutlined', badge: { count: 'Live', color: 'red' } },
      { key: '/cafes-pos/ingredients', href: '/cafes-pos/ingredients', label: t('cafe.ingredients'), icon: 'ExperimentOutlined' },
      { key: '/cafes-pos/products', href: '/cafes-pos/products', label: t('cafe.menu'), icon: 'UnorderedListOutlined' },
      { key: '/cafes-pos/orders', href: '/cafes-pos/orders', label: t('cafe.orders'), icon: 'HistoryOutlined' },
      { key: '/cafes-pos/tables', href: '/cafes-pos/tables', label: t('cafe.tables'), icon: 'TableOutlined' },
      { key: '/cafes-pos/stock', href: '/cafes-pos/stock', label: t('cafe.inventory'), icon: 'InboxOutlined' },
    ],
  },


  {
    key: 'clinic_menu',
    label: t('clinic.clinic') || 'Clinic System',
    icon: 'MedicineBoxOutlined',
    roles: ['Admin', 'Super-Admin'],
    badge: { count: 'New', color: 'cyan' },
    children: [
      { key: '/clinic/dashboard', href: '/clinic/dashboard', label: t('clinic.dashboard') || 'Dashboard', icon: 'DashboardOutlined' },
      { key: '/clinic/doctors', href: '/clinic/doctors', label: t('clinic.doctors') || 'Doctors', icon: 'user-doctor' },
      { key: '/clinic/patients', href: '/clinic/patients', label: t('clinic.patients') || 'Patients', icon: 'TeamOutlined' },
      { key: '/clinic/appointments', href: '/clinic/appointments', label: t('clinic.appointments') || 'Appointments', icon: 'CalendarOutlined' },
      { key: '/clinic/billing', href: '/clinic/billing', label: t('clinic.billing') || 'Billing', icon: 'CreditCardOutlined' },
      { key: '/clinic/inventory', href: '/clinic/inventory', label: t('clinic.inventory') || 'Inventory', icon: 'MedicineBoxOutlined' },
      { key: '/clinic/pos', href: '/clinic/pos', label: t('clinic.pos') || 'POS', icon: 'ShoppingCartOutlined' },
      { key: '/clinic/pos/history', href: '/clinic/pos/history', label: 'Sales History', icon: 'HistoryOutlined' },
    ],
  },


  {
    key: 'digital_marketplace_menu',
    label: 'Digital Marketplace',
    icon: 'ShoppingOutlined',
    roles: ['Admin', 'Super-Admin'],
    badge: { count: 'Pro', color: 'purple' },
    children: [
      { key: '/digital-marketplace', href: '/digital-marketplace', label: 'Marketplace', icon: 'AppstoreOutlined' },
      { key: 'digital-marketplace-admin', href: '/digital-marketplace/admin/stats', label: 'Marketplace Stats', icon: 'BarChartOutlined', roles: ['Admin'] },
    ],
  },


*/
  { key: '/Banner', href: '/Banner', label: t('menu.Banner'), icon: 'PictureOutlined', roles: ['Admin', 'Super-Admin'] },


  { key: '/payment-methods', href: '/payment-methods', label: t('payment_methods'), icon: 'CreditCardOutlined', roles: ['Admin', 'Super-Admin'] },
  {
    key: 'sub1',
    label: t('menu.management_permissions'),
    icon: 'SoundOutlined',
    can: ['view_permissions'],
    children: [
      { key: '/permissions', href: '/permissions', label: t('menu.permissions'), icon: 'LockOutlined', can: ['view_permissions'] },
      { key: '/roles', href: '/roles', label: t('menu.roles'), icon: 'UserOutlined', can: ['view_roles'] },
      { key: '/users', href: '/users', label: t('menu.users'), icon: 'TeamOutlined', can: ['view_user'] },
      { key: '/my-sessionspage', href: '/my-sessionspage', label: t('menu.my_sessionspage'), icon: 'user-clock' },
      { key: '/system/control', href: '/system/control', label: t('menu.system'), icon: 'SettingOutlined' },
    ],
  },
  { key: '/theme/custom', href: '/theme/custom', label: t('menu.custom_theme'), icon: 'BgColorsOutlined', },
];
