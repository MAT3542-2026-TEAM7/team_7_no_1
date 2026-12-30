<script setup>
// No1 — TRANG CHỦ (USER): bố cục giống trang chủ admin, chỉ có các màn hình user được vào.
import { useRouter } from 'vue-router'
import AppHeader from '@/components/AppHeader.vue'

const router = useRouter()

const menu = [
  { title: 'Mượn / trả thiết bị', links: [{ label: 'Tìm kiếm thiết bị', to: '/user/devices' }] },
  { title: 'Tài khoản', links: [{ label: 'Hồ sơ', to: '/user/profile' }] },
]

// Màn hình làm ở mốc sau chưa có route: hiện chữ thường, chưa bấm được.
function hasRoute(path) {
  return router.getRoutes().some((route) => route.path === path)
}
</script>

<template>
  <main class="page">
    <div class="blk">
      <h3>TRANG CHỦ (USER)</h3>
      <AppHeader role="user" />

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
