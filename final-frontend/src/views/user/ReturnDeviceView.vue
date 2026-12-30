<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppHeader from '@/components/AppHeader.vue'
import api, { ApiError } from '@/services/api.js'

// No18 TRẢ THIẾT BỊ. Bản Bắt buộc: route riêng thay cho popup, 1 ảnh chụp khi trả.
const route = useRoute()
const router = useRouter()
const info = ref(null)
const message = ref('')
const errors = ref({})
const submitting = ref(false)
const form = reactive({ return_note: '', image: null })

// Hết phiên hoặc không phải user: về màn hình ĐĂNG NHẬP.
// Lỗi kiểm tra dữ liệu (422) hiện dưới từng ô và giữ giá trị đã nhập; lỗi khác hiện phía trên biểu mẫu.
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

async function load() {
  try {
    info.value = await api.get('borrow.php', { id: route.params.id, action: 'return' })
  } catch (error) {
    handleError(error)
  }
}

function pickImage(event) {
  form.image = event.target.files[0] || null
}

async function submit() {
  errors.value = {}
  message.value = ''
  submitting.value = true
  const data = new FormData()
  data.append('return_note', form.return_note)
  if (form.image) data.append('image', form.image)
  try {
    await api.post('borrow.php', data, { id: route.params.id, action: 'return' })
    router.push({ path: '/user/devices', query: { done: 'return' } })
  } catch (error) {
    handleError(error)
  } finally {
    submitting.value = false
  }
}

// 2026-12-31 08:00:00 → 2026-12-31 08:00
function formatTime(value) {
  return value ? String(value).slice(0, 16) : ''
}

onMounted(load)
</script>

<template>
  <main class="page">
    <div v-if="!info" class="blk">
      <h3>TRẢ THIẾT BỊ</h3>
      <AppHeader role="user" />
      <div v-if="message" class="alert error">{{ message }}</div>
      <p v-else class="msg">Đang tải...</p>
      <div class="btns">
        <button type="button" class="btn" @click="router.push('/user/devices')">Quay lại</button>
      </div>
    </div>

    <form v-else class="blk" @submit.prevent="submit">
      <h3>TRẢ THIẾT BỊ</h3>
      <AppHeader role="user" />
      <div v-if="message" class="alert error">{{ message }}</div>

      <!-- Thông tin lúc mượn: chỉ đọc. -->
      <div class="fr">
        <label>Mã thiết bị</label>
        <div class="ctl"><input type="text" :value="info.code" readonly></div>
      </div>
      <div class="fr">
        <label>Tên thiết bị</label>
        <div class="ctl"><input type="text" :value="info.name" readonly></div>
      </div>
      <div class="fr">
        <label>Ảnh thiết bị</label>
        <div class="ctl">
          <span class="thumbs">
            <div v-for="file in info.device_images" :key="file" class="img sm">
              <img :src="api.assetUrl('device', file)" :alt="info.name">
            </div>
          </span>
        </div>
      </div>
      <div class="fr">
        <label>Người mượn</label>
        <div class="ctl"><input type="text" :value="info.borrower_name" readonly></div>
      </div>
      <div class="fr">
        <label>Phòng học</label>
        <div class="ctl"><input type="text" :value="info.classroom_name" readonly></div>
      </div>
      <div class="fr">
        <label>Thời gian bắt đầu</label>
        <div class="ctl"><input type="text" :value="formatTime(info.start_transaction_plan)" readonly></div>
      </div>
      <div class="fr">
        <label>Thời gian kết thúc</label>
        <div class="ctl"><input type="text" :value="formatTime(info.end_transaction_plan)" readonly></div>
      </div>
      <div class="fr">
        <label>Ghi chú lúc mượn</label>
        <div class="ctl"><textarea :value="info.borrow_note || ''" rows="3" readonly></textarea></div>
      </div>
      <div class="fr">
        <label>Ảnh lúc mượn</label>
        <div class="ctl">
          <span class="thumbs">
            <div v-for="file in info.borrow_images" :key="file" class="img sm">
              <img :src="api.assetUrl('borrow', file)" alt="Ảnh lúc mượn">
            </div>
          </span>
        </div>
      </div>

      <!-- Thông tin khi trả. -->
      <div class="fr">
        <label for="note">Ghi chú lúc trả</label>
        <div class="ctl">
          <textarea id="note" v-model="form.return_note" rows="5" maxlength="1000"></textarea>
          <p v-if="errors.return_note" class="field-error">{{ errors.return_note }}</p>
        </div>
      </div>
      <div class="fr">
        <label for="image">Ảnh chụp khi trả</label>
        <div class="ctl">
          <input id="image" type="file" accept="image/*" @change="pickImage">
          <p v-if="errors.image" class="field-error">{{ errors.image }}</p>
        </div>
      </div>

      <div class="btns">
        <button type="button" class="btn" @click="router.push('/user/devices')">Hủy</button>
        <button type="submit" class="btn pri" :disabled="submitting">Trả</button>
      </div>
    </form>
  </main>
</template>

<style scoped>
/* Style chung lấy từ src/assets/main.css; ở đây chỉ bố cục riêng của màn này (theo trang mẫu). */
.page {
  max-width: 900px;
  margin: 20px auto;
  padding: 0 16px;
}
.thumbs {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
</style>
