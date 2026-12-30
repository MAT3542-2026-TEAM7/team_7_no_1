<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppHeader from '@/components/AppHeader.vue'
import api, { ApiError } from '@/services/api.js'

const router = useRouter()
const step = ref('input')
const submitting = ref(false)
const errors = ref({})
const message = ref('')
const form = reactive({ code: '', name: '', max_hours: '', description: '' })

// Hết phiên hoặc không phải admin: về màn hình ĐĂNG NHẬP.
// Lỗi kiểm tra dữ liệu (422) hiện dưới từng ô; lỗi khác hiện phía trên biểu mẫu.
function handleError(error) {
  if (error instanceof ApiError && (error.status === 401 || error.status === 403)) {
    router.push('/login')
    return
  }
  if (error instanceof ApiError && error.status === 422) {
    errors.value = error.errors
    return
  }
  message.value = error instanceof ApiError ? error.message : 'Có lỗi xảy ra, vui lòng thử lại.'
}

async function validate() {
  submitting.value = true
  errors.value = {}
  message.value = ''
  try {
    await api.post('device_types.php', form, { mode: 'validate' })
    step.value = 'confirm'
  } catch (error) {
    handleError(error)
  } finally {
    submitting.value = false
  }
}

async function create() {
  submitting.value = true
  errors.value = {}
  message.value = ''
  try {
    await api.post('device_types.php', form)
    step.value = 'complete'
  } catch (error) {
    handleError(error)
    step.value = 'input'
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <main class="page">
    <div v-if="step !== 'complete'" class="blk">
      <h3>LOẠI THIẾT BỊ &gt; ĐĂNG KÝ: {{ step === 'input' ? 'NHẬP THÔNG TIN' : 'XÁC NHẬN THÔNG TIN' }}</h3>
      <AppHeader role="admin" />
      <div v-if="message" class="alert error">{{ message }}</div>

      <div class="fr">
        <label for="code">Mã loại</label>
        <div class="ctl">
          <input id="code" v-model="form.code" type="text" maxlength="2" autocomplete="off" :readonly="step === 'confirm'">
          <p v-if="errors.code" class="field-error">{{ errors.code }}</p>
        </div>
      </div>

      <div class="fr">
        <label for="name">Tên loại</label>
        <div class="ctl">
          <input id="name" v-model="form.name" type="text" maxlength="50" :readonly="step === 'confirm'">
          <p v-if="errors.name" class="field-error">{{ errors.name }}</p>
        </div>
      </div>

      <div class="fr">
        <label for="max_hours">Số giờ mượn tối đa</label>
        <div class="ctl">
          <input id="max_hours" v-model="form.max_hours" type="number" min="1" max="168" :readonly="step === 'confirm'">
          <p v-if="errors.max_hours" class="field-error">{{ errors.max_hours }}</p>
        </div>
      </div>

      <div class="fr">
        <label for="description">Mô tả</label>
        <div class="ctl">
          <textarea id="description" v-model="form.description" rows="4" maxlength="500" :readonly="step === 'confirm'"></textarea>
          <p v-if="errors.description" class="field-error">{{ errors.description }}</p>
        </div>
      </div>

      <div v-if="step === 'input'" class="btns">
        <button type="button" class="btn" @click="router.push('/admin/device-types')">Hủy</button>
        <button type="button" class="btn pri" :disabled="submitting" @click="validate">Xác nhận</button>
      </div>
      <div v-else class="btns">
        <button type="button" class="btn" :disabled="submitting" @click="step = 'input'">Sửa lại</button>
        <button type="button" class="btn pri" :disabled="submitting" @click="create">Đăng ký</button>
      </div>
    </div>

    <div v-else class="blk">
      <h3>LOẠI THIẾT BỊ &gt; ĐĂNG KÝ: HOÀN TẤT</h3>
      <AppHeader role="admin" />
      <p class="msg">Bạn đã đăng ký thành công loại thiết bị.</p>
      <div class="btns">
        <button type="button" class="btn pri" @click="router.push('/')">Trở về trang chủ</button>
      </div>
    </div>
  </main>
</template>

<style scoped>
/* Style chung lấy từ src/assets/main.css; ở đây chỉ căn khối giữa trang. */
.page {
  max-width: 1100px;
  margin: 20px auto;
  padding: 0 16px;
}
</style>
