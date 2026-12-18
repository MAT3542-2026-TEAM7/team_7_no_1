<script setup>
// No1 — Khối QUÊN MẬT KHẨU (USER), hiển thị trong màn Đăng nhập.
// Chỉ ghi nhận yêu cầu (password_request.php); admin xác nhận ở màn Quản lý user thì mới gửi mật khẩu mới.
import { ref } from 'vue'
import api, { ApiError } from '@/services/api.js'

const emit = defineEmits(['back'])

const email = ref('')
const error = ref('')       // lỗi của ô Email
const message = ref('')     // lỗi chung (gửi quá nhiều lần, mất kết nối)
const done = ref('')        // câu "Đã ghi nhận yêu cầu..." do PHP trả về
const submitting = ref(false)

async function submit() {
  error.value = ''
  message.value = ''
  submitting.value = true
  try {
    await api.post('password_request.php', { email: email.value })
    done.value = 'Đã ghi nhận yêu cầu. Nếu email đã đăng ký, mật khẩu mới sẽ được gửi tới email sau khi quản trị viên xác nhận.'
  } catch (err) {
    if (err instanceof ApiError && err.errors.email) {
      error.value = err.errors.email
    } else {
      message.value = err.message || 'Có lỗi xảy ra, vui lòng thử lại.'
    }
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div v-if="done" class="blk">
    <h3>QUÊN MẬT KHẨU — ĐÃ GHI NHẬN</h3>
    <p class="msg">{{ done }}</p>
    <p class="center"><a href="#" @click.prevent="emit('back')">Đăng nhập</a></p>
  </div>

  <form v-else class="blk" novalidate @submit.prevent="submit">
    <h3>QUÊN MẬT KHẨU (USER)</h3>
    <div v-if="message" class="alert error">{{ message }}</div>

    <div class="fr">
      <label for="forgot-email">Email</label>
      <div class="ctl">
        <p v-if="error" class="field-error">{{ error }}</p>
        <input id="forgot-email" v-model="email" type="text" autocomplete="email">
      </div>
    </div>

    <div class="btns">
      <button type="submit" class="btn pri" :disabled="submitting">Gửi yêu cầu</button>
    </div>
    <p class="center"><a href="#" @click.prevent="emit('back')">Đăng nhập</a></p>
  </form>
</template>
