<script setup>
// No1 — TRANG CHỦ (ADMIN): header (avatar, tên, menu con) và menu các màn hình admin.
import { useRouter } from 'vue-router'
import AppHeader from '@/components/AppHeader.vue'

const router = useRouter()

const menu = [
  { title: 'Quản lý user', links: [{ label: 'Tìm kiếm', to: '/admin/users' }] },
  {
    title: 'Phòng học',
    links: [
      { label: 'Tìm kiếm', to: '/admin/classrooms' },
      { label: 'Thêm mới', to: '/admin/classrooms/new' },
    ],
  },
  {
    title: 'Loại thiết bị',
    links: [
      { label: 'Tìm kiếm', to: '/admin/device-types' },
      { label: 'Thêm mới', to: '/admin/device-types/new' },
    ],
  },
  {
    title: 'Thiết bị',
    links: [
      { label: 'Tìm kiếm', to: '/admin/devices' },
      { label: 'Thêm mới', to: '/admin/devices/new' },
    ],
  },
  { title: 'Lịch sử mượn', links: [{ label: 'Xem lịch sử', to: '/admin/history' }] },
]

// Màn hình làm ở mốc sau chưa có route: hiện chữ thường, chưa bấm được.
function hasRoute(path) {
  return router.getRoutes().some((route) => route.path === path)
}
</script>

<template>
  <main class="page">
    <div class="blk">
      <h3>TRANG CHỦ (ADMIN)</h3>
      <AppHeader role="admin" />

      <div class="menu">
        <div v-for="group in menu" :key="group.title">
          <h4>{{ group.title }}</h4>
          <template v-for="link in group.links" :key="link.to">
            <RouterLink v-if="hasRoute(link.to)" :to="link.to">{{ link.label }}</RouterLink>
            <span v-else class="off" title="Chức năng có ở mốc sau">{{ link.label }}</span>
          </template>
        </div>
      </div>
    </div>
  </main>
</template>

<style scoped>
.page {
  max-width: 1100px;
  margin: 20px auto;
  padding: 0 16px;
}
</style>
