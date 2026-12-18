// A — Tài khoản & phân quyền.
// Dự kiến thêm: /user/profile (T5)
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
  // No13: không cần đăng nhập; user đang đăng nhập thì router/index.js chuyển đi (meta.guestOnly).
  {
    path: '/register',
    name: 'register',
    component: () => import('@/views/auth/RegisterView.vue'),
    meta: { guestOnly: true },
  },
  // No14: link trong email kích hoạt trỏ tới đây.
  { path: '/activate', name: 'activate', component: () => import('@/views/auth/ActivateView.vue') },
  {
    path: '/admin/users',
    name: 'admin-users',
    component: () => import('@/views/users/AdminUsersView.vue'),
    meta: { requiresAdmin: true },
  },
]
