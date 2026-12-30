import { createRouter, createWebHistory } from 'vue-router'
import api from '@/services/api.js'
import routesA from './routes-a.js'
import routesB from './routes-b.js'
import routesC from './routes-c.js'

// Mỗi người chỉ thêm route vào tệp của mình (routes-a / b / c) để tránh xung đột khi merge.
const router = createRouter({
  history: createWebHistory(),
  routes: [...routesA, ...routesB, ...routesC],
})

// Vai trò đang đăng nhập ('admin' / 'user'), hoặc null nếu chưa đăng nhập.
async function currentRole() {
  try {
    const session = await api.get('session.php')
    return session.role
  } catch {
    return null
  }
}

// Chặn route theo quyền: route khai báo meta.requiresAdmin / meta.requiresUser.
// Chặn ở đây chỉ để giao diện dễ dùng hơn; kiểm tra quyền thật nằm ở PHP (require_admin / require_user).
router.beforeEach(async (to) => {
  // No13 Đăng ký: user đang đăng nhập thì chuyển sang màn Hồ sơ (chưa có màn Hồ sơ thì về trang chủ user).
  if (to.meta.guestOnly) {
    if ((await currentRole()) !== 'user') return true
    return router.getRoutes().some((route) => route.path === '/user/profile') ? '/user/profile' : { name: 'user-home' }
  }

  const needRole = to.meta.requiresAdmin ? 'admin' : to.meta.requiresUser ? 'user' : null
  if (needRole === null && to.name !== 'home') {
    return true
  }

  const role = await currentRole()

  // Trang gốc "/" (nút "Trở về trang chủ"): về trang chủ đúng quyền, chưa đăng nhập thì về ĐĂNG NHẬP.
  if (to.name === 'home') {
    return role === null ? { name: 'login' } : { name: `${role}-home` }
  }
  // Chưa đăng nhập hoặc sai quyền: về màn hình ĐĂNG NHẬP.
  return role === needRole ? true : { name: 'login' }
})

export default router
