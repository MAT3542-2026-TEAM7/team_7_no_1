<script setup>
// No1 — ĐĂNG NHẬP (dùng chung cho user và admin).
// Kiểm tra dữ liệu do PHP làm (session.php); màn hình chỉ hiển thị lỗi PHP trả về.
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import api, { ApiError } from '@/services/api.js'
import ForgotPasswordBlock from './ForgotPasswordBlock.vue'

const router = useRouter()

const form = reactive({ login: '', password: '' })
const errors = reactive({ login: '', password: '' })
const message = ref('') // lỗi chung không gắn với ô nào (mất kết nối, lỗi máy chủ)
const submitting = ref(false)
const forgot = ref(false) // true: đang hiện khối QUÊN MẬT KHẨU thay cho biểu mẫu đăng nhập

function clearErrors() {
  errors.login = ''
  errors.password = ''
  message.value = ''
}

// Đăng nhập thành công: sang TRANG CHỦ (ADMIN) hoặc TRANG CHỦ (USER) theo quyền.
function goHome(role) {
  router.push(role === 'admin' ? '/admin' : '/user')
}

async function submit() {
  clearErrors()
  submitting.value = true
  try {
    const session = await api.post('session.php', {
      action: 'login',
      login: form.login,
      password: form.password,
    })
    goHome(session.role)
  } catch (error) {
    if (error instanceof ApiError) {
      errors.login = error.errors.login || ''
      errors.password = error.errors.password || ''
      if (!errors.login && !errors.password) {
        message.value = error.message
      }
    } else {
      message.value = 'Có lỗi xảy ra, vui lòng thử lại.'
    }
    // Giữ nguyên giá trị đã nhập để người dùng sửa lại.
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <main class="login-page">
    <ForgotPasswordBlock v-if="forgot" @back="forgot = false" />

    <form v-else class="blk" novalidate @submit.prevent="submit">
      <h3>ĐĂNG NHẬP</h3>
      <div v-if="message" class="alert error">{{ message }}</div>

      <div class="fr">
        <label for="login">Người dùng</label>
        <div class="ctl">
          <p v-if="errors.login" class="field-error">{{ errors.login }}</p>
          <input id="login" v-model="form.login" type="text" autocomplete="username">
        </div>
      </div>

      <div class="fr">
        <label for="password">Mật khẩu</label>
        <div class="ctl">
          <p v-if="errors.password" class="field-error">{{ errors.password }}</p>
          <input id="password" v-model="form.password" type="password" autocomplete="current-password">
        </div>
      </div>

      <div class="btns lg">
        <a class="fg" href="#" @click.prevent="forgot = true">Quên mật khẩu</a>
        <button type="submit" class="btn pri" :disabled="submitting">Đăng nhập</button>
        <RouterLink class="rg" to="/register">Đăng ký</RouterLink>
      </div>
    </form>
  </main>
</template>

<style scoped>
/* Style chung lấy từ src/assets/main.css; ở đây chỉ căn khối đăng nhập ra giữa màn hình. */
.login-page {
  max-width: 560px;
  margin: 80px auto 0;
  padding: 0 16px;
}
</style>
