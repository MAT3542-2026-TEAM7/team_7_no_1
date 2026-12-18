<script setup>
// No14 — [User] Kích hoạt email. Link trong email: /activate?token=...
// Gọi activate.php rồi hiển thị 1 trong 3 trường hợp: thành công / không hợp lệ / hết hạn.
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import api, { ApiError } from '@/services/api.js'

const route = useRoute()
const result = ref('loading') // loading | success | invalid | expired | error
const message = ref('')

onMounted(async () => {
  const token = typeof route.query.token === 'string' ? route.query.token : ''
  try {
    await api.get('activate.php', { token })
    result.value = 'success'
  } catch (error) {
    if (error instanceof ApiError && error.status === 410) {
      result.value = 'expired'
    } else if (error instanceof ApiError && error.status === 404) {
      result.value = 'invalid'
    } else {
      result.value = 'error'
      message.value = error.message
    }
  }
})
</script>

<template>
  <main class="auth-page">
    <div class="blk">
      <h3>KÍCH HOẠT TÀI KHOẢN</h3>

      <p v-if="result === 'loading'" class="msg">Đang kích hoạt…</p>

      <template v-else-if="result === 'success'">
        <p class="msg">Kích hoạt tài khoản thành công. Bạn có thể đăng nhập.</p>
        <p class="center"><RouterLink to="/login">Đăng nhập</RouterLink></p>
      </template>

      <p v-else-if="result === 'invalid'" class="msg">Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.</p>

      <template v-else-if="result === 'expired'">
        <p class="msg">Liên kết kích hoạt đã hết hạn. Vui lòng đăng ký lại.</p>
        <p class="center"><RouterLink to="/register">Đăng ký</RouterLink></p>
      </template>

      <div v-else class="alert error">{{ message }}</div>
    </div>
  </main>
</template>

<style scoped>
.auth-page {
  max-width: 560px;
  margin: 80px auto 0;
  padding: 0 16px;
}
</style>
