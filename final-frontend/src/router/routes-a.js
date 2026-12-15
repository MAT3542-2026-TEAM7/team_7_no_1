// A — Tài khoản & phân quyền.
// Dự kiến thêm: /register, /activate, /admin/users (T4), /user/profile (T5)
export default [
  // Trang gốc không có giao diện riêng: router/index.js chuyển sang trang chủ đúng quyền hoặc ĐĂNG NHẬP.
  { path: '/', name: 'home', component: () => import('@/views/auth/LoginView.vue') },
  { path: '/login', name: 'login', component: () => import('@/views/auth/LoginView.vue') },
  {
    path: '/admin',
    name: 'admin-home',
    component: () => import('@/views/home/AdminHomeView.vue'),
    meta: { requiresAdmin: true },
  },
  {
    path: '/user',
    name: 'user-home',
    component: () => import('@/views/home/UserHomeView.vue'),
    meta: { requiresUser: true },
  },
]
