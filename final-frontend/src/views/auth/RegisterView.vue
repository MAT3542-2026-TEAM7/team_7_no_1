<script setup>
// No13 — [User] Đăng ký tài khoản: NHẬP THÔNG TIN → XÁC NHẬN THÔNG TIN → HOÀN TẤT.
// Kiểm tra dữ liệu do PHP làm (register.php): bước 1 gửi ?mode=validate, bước 2 gửi lại toàn bộ để lưu.
import { onBeforeUnmount, reactive, ref } from 'vue'
import api, { ApiError } from '@/services/api.js'

const step = ref('input') // input | confirm | done
const form = reactive({ email: '', password: '', password_confirm: '', name: '', introduction: '' })
const errors = reactive({})
const notice = ref('') // lỗi chung (gửi email thất bại, mất kết nối)
const busy = ref(false)

const avatarFile = ref(null)
const avatarPreview = ref('')

function clearErrors() {
  Object.keys(errors).forEach((key) => delete errors[key])
  notice.value = ''
}

function onFileChange(event) {
  if (avatarPreview.value) URL.revokeObjectURL(avatarPreview.value)
  avatarFile.value = event.target.files?.[0] || null
  avatarPreview.value = avatarFile.value ? URL.createObjectURL(avatarFile.value) : ''
}

function buildFormData() {
  const data = new FormData()
  for (const [key, value] of Object.entries(form)) data.append(key, value)
  if (avatarFile.value) data.append('avatar', avatarFile.value)
  return data
}

function handleError(error) {
  if (error instanceof ApiError && error.status === 422 && Object.keys(error.errors).length > 0) {
    Object.assign(errors, error.errors)
    step.value = 'input' // hiện lỗi tại từng ô, giữ nguyên giá trị đã nhập
    return
  }
  notice.value = error.message || 'Có lỗi xảy ra, vui lòng thử lại.'
}

// Bước 1 → 2: chỉ kiểm tra, chưa lưu.
async function confirmStep() {
  clearErrors()
  busy.value = true
  try {
    await api.post('register.php', buildFormData(), { mode: 'validate' })
    step.value = 'confirm'
  } catch (error) {
    handleError(error)
  } finally {
    busy.value = false
  }
}

// Bước 2 → 3: PHP kiểm tra lại, lưu và gửi email kích hoạt.
async function register() {
  clearErrors()
  busy.value = true
  try {
    await api.post('register.php', buildFormData())
    step.value = 'done'
  } catch (error) {
    handleError(error)
  } finally {
    busy.value = false
  }
}

function backToInput() {
  clearErrors()
  step.value = 'input'
}

onBeforeUnmount(() => {
  if (avatarPreview.value) URL.revokeObjectURL(avatarPreview.value)
})
</script>

<template>
  <main class="auth-page">
    <!-- 1) NHẬP THÔNG TIN -->
    <form v-if="step === 'input'" class="blk" novalidate @submit.prevent="confirmStep">
      <h3>ĐĂNG KÝ TÀI KHOẢN — 1) NHẬP THÔNG TIN</h3>
      <div v-if="notice" class="alert error">{{ notice }}</div>

      <div class="fr">
        <label for="email">Email</label>
        <div class="ctl">
          <p v-if="errors.email" class="field-error">{{ errors.email }}</p>
          <input id="email" v-model="form.email" type="text" autocomplete="email">
        </div>
      </div>
      <div class="fr">
        <label for="password">Mật khẩu</label>
        <div class="ctl">
          <p v-if="errors.password" class="field-error">{{ errors.password }}</p>
          <input id="password" v-model="form.password" type="password" autocomplete="new-password">
        </div>
      </div>
      <div class="fr">
        <label for="password_confirm">Nhập lại mật khẩu</label>
        <div class="ctl">
          <p v-if="errors.password_confirm" class="field-error">{{ errors.password_confirm }}</p>
          <input id="password_confirm" v-model="form.password_confirm" type="password" autocomplete="new-password">
        </div>
      </div>
      <div class="fr">
        <label for="name">Tên hiển thị</label>
        <div class="ctl">
          <p v-if="errors.name" class="field-error">{{ errors.name }}</p>
          <input id="name" v-model="form.name" type="text" autocomplete="name">
        </div>
      </div>
      <div class="fr">
        <label for="avatar">Avatar</label>
        <div class="ctl">
          <p v-if="errors.avatar" class="field-error">{{ errors.avatar }}</p>
          <div v-if="avatarPreview" class="img"><img :src="avatarPreview" alt="Avatar"></div>
          <input id="avatar" type="file" accept=".jpg,.jpeg,.png,.gif,image/*" @change="onFileChange">
          <span v-if="avatarFile" class="hint">Đã chọn: {{ avatarFile.name }}</span>
        </div>
      </div>
      <div class="fr">
        <label for="introduction">Tự giới thiệu</label>
        <div class="ctl">
          <p v-if="errors.introduction" class="field-error">{{ errors.introduction }}</p>
          <textarea id="introduction" v-model="form.introduction" rows="5"></textarea>
        </div>
      </div>

      <div class="btns">
        <button type="submit" class="btn pri" :disabled="busy">Xác nhận</button>
      </div>
      <p class="center"><RouterLink to="/login">Đăng nhập</RouterLink></p>
    </form>

    <!-- 2) XÁC NHẬN THÔNG TIN -->
    <div v-else-if="step === 'confirm'" class="blk">
      <h3>ĐĂNG KÝ TÀI KHOẢN — 2) XÁC NHẬN THÔNG TIN</h3>
      <div v-if="notice" class="alert error">{{ notice }}</div>

      <div class="fr">
        <label>Email</label>
        <div class="ctl"><input type="text" :value="form.email" readonly></div>
      </div>
      <div class="fr">
        <label>Mật khẩu</label>
        <div class="ctl"><input type="password" value="********" readonly></div>
      </div>
      <div class="fr">
        <label>Nhập lại mật khẩu</label>
        <div class="ctl"><input type="password" value="********" readonly></div>
      </div>
      <div class="fr">
        <label>Tên hiển thị</label>
        <div class="ctl"><input type="text" :value="form.name" readonly></div>
      </div>
      <div class="fr">
        <label>Avatar</label>
        <div class="ctl">
          <div class="img">
            <img v-if="avatarPreview" :src="avatarPreview" alt="Avatar">
            <span v-else>Không chọn ảnh</span>
          </div>
        </div>
      </div>
      <div class="fr">
        <label>Tự giới thiệu</label>
        <div class="ctl"><textarea rows="5" :value="form.introduction" readonly></textarea></div>
      </div>

      <div class="btns">
        <button type="button" class="btn" :disabled="busy" @click="backToInput">Sửa lại</button>
        <button type="button" class="btn pri" :disabled="busy" @click="register">Đăng ký</button>
      </div>
    </div>

    <!-- 3) HOÀN TẤT -->
    <div v-else class="blk">
      <h3>ĐĂNG KÝ TÀI KHOẢN — 3) HOÀN TẤT</h3>
      <p class="msg">Đăng ký thành công. Email kích hoạt đã được gửi tới <b>{{ form.email }}</b>.</p>
      <p class="msg">Vui lòng bấm vào liên kết trong email trong vòng 24 giờ để kích hoạt tài khoản.</p>
      <p class="center"><RouterLink to="/login">Đến trang đăng nhập</RouterLink></p>
    </div>
  </main>
</template>

<style scoped>
.auth-page {
  max-width: 720px;
  margin: 40px auto 0;
  padding: 0 16px;
}
</style>
