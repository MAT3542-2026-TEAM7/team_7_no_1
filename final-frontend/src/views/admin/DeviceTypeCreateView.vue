<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import api, { ApiError } from '@/services/api.js'

const router = useRouter()
const step = ref('input')
const submitting = ref(false)
const errors = ref({})
const message = ref('')
const form = reactive({ code: '', name: '', max_hours: '', description: '' })

async function validate() {
  submitting.value = true
  errors.value = {}
  message.value = ''
  try {
    await api.post('device_types.php', form, { mode: 'validate' })
    step.value = 'confirm'
  } catch (error) {
    errors.value = error instanceof ApiError ? error.errors : {}
    message.value = error instanceof ApiError ? error.message : 'Có lỗi xảy ra, vui lòng thử lại.'
  } finally {
    submitting.value = false
  }
}

async function create() {
  submitting.value = true
  errors.value = {}
  try {
    await api.post('device_types.php', form)
    message.value = 'Bạn đã đăng ký thành công loại thiết bị.'
    step.value = 'complete'
  } catch (error) {
    errors.value = error instanceof ApiError ? error.errors : {}
    message.value = error instanceof ApiError ? error.message : 'Có lỗi xảy ra, vui lòng thử lại.'
    step.value = 'input'
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <main class="form-page">
    <h1>LOẠI THIẾT BỊ &gt; ĐĂNG KÝ</h1>
    <ol class="steps"><li :class="{ active: step === 'input' }">NHẬP</li><li :class="{ active: step === 'confirm' }">XÁC NHẬN</li><li :class="{ active: step === 'complete' }">HOÀN TẤT</li></ol>
    <p v-if="message" :class="{ error: step !== 'complete' }" role="alert">{{ message }}</p>

    <form v-if="step === 'input'" @submit.prevent="validate">
      <label>Mã loại thiết bị<input v-model="form.code" maxlength="2" autocomplete="off" /><small class="field-error">{{ errors.code }}</small></label>
      <label>Tên loại thiết bị<input v-model="form.name" maxlength="50" /><small class="field-error">{{ errors.name }}</small></label>
      <label>Giờ mượn tối đa<input v-model="form.max_hours" type="number" min="1" max="168" /><small class="field-error">{{ errors.max_hours }}</small></label>
      <label>Mô tả<textarea v-model="form.description" maxlength="500" /><small class="field-error">{{ errors.description }}</small></label>
      <button :disabled="submitting">Xác nhận</button>
      <button type="button" @click="router.push('/admin/device-types')">Hủy</button>
    </form>

    <section v-else-if="step === 'confirm'">
      <h2>Xác nhận thông tin</h2>
      <dl><dt>Mã loại</dt><dd>{{ form.code }}</dd><dt>Tên loại</dt><dd>{{ form.name }}</dd><dt>Giờ mượn tối đa</dt><dd>{{ form.max_hours }}</dd><dt>Mô tả</dt><dd>{{ form.description || '—' }}</dd></dl>
      <button :disabled="submitting" @click="create">Đăng ký</button>
      <button type="button" @click="step = 'input'">Sửa lại</button>
    </section>

    <section v-else><h2>Hoàn tất</h2><p>Bạn đã đăng ký thành công loại thiết bị.</p><button @click="router.push('/')">Trở về trang chủ</button></section>
  </main>
</template>

<style scoped>
.form-page { max-width: 42rem; margin: 2rem auto; padding: 0 1rem; } .steps { display: flex; gap: 1.5rem; padding: 0; list-style: none; } .active { font-weight: 700; color: #0759a7; } form { display: grid; gap: 1rem; } label { display: grid; gap: .35rem; } input, textarea, button { padding: .5rem; } textarea { min-height: 6rem; } small, .error, .field-error { color: #b00020; min-height: 1.1em; } dt { font-weight: 700; margin-top: .65rem; } dd { margin-left: 0; }
</style>
