import { createRouter, createWebHistory } from 'vue-router'
import HomeView from '@/views/HomeView.vue'
import routesA from './routes-a.js'
import routesB from './routes-b.js'
import routesC from './routes-c.js'

// Mỗi người chỉ thêm route vào tệp của mình (routes-a / b / c) để tránh xung đột khi merge.
// Lưu ý: chặn route ở đây chỉ để giao diện dễ dùng hơn. Kiểm tra quyền thật PHẢI nằm phía PHP.
export default createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', name: 'home', component: HomeView },
    ...routesA,
    ...routesB,
    ...routesC,
  ],
})
