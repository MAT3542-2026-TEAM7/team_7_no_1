// A — Tài khoản & phân quyền.
// Dự kiến thêm: /admin, /user (tuần 2), /register, /activate, /admin/users (T4), /user/profile (T5)
export default [
  { path: '/login', name: 'login', component: () => import('@/views/auth/LoginView.vue') },
]
