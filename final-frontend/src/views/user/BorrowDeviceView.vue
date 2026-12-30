<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppHeader from '@/components/AppHeader.vue'
import api, { ApiError } from '@/services/api.js'

// No17 MƯỢN THIẾT BỊ. Bản Bắt buộc: route riêng thay cho popup, 1 ảnh chụp thiết bị.
const route = useRoute()
const router = useRouter()
const info = ref(null)
const message = ref('')
const errors = ref({})
const submitting = ref(false)
const form = reactive({
  classroom_id: '',
  start_transaction_plan: '',
  end_transaction_plan: '',
  borrow_note: '',
  image: null,
})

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
    info.value = await api.get('borrow.php', { id: route.params.id, action: 'borrow' })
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
  data.append('classroom_id', form.classroom_id)
  data.append('start_transaction_plan', form.start_transaction_plan)
  data.append('end_transaction_plan', form.end_transaction_plan)
  data.append('borrow_note', form.borrow_note)
  if (form.image) data.append('image', form.image)
  try {
    await api.post('borrow.php', data, { id: route.params.id, action: 'borrow' })
    router.push({ path: '/user/devices', query: { done: 'borrow' } })
  } catch (error) {
    handleError(error)
  } finally {
    submitting.value = false
  }
}

onMounted(load)
</script>

<template>
  <main class="page">
    <div v-if="!info" class="blk">
      <h3>MƯỢN THIẾT BỊ</h3>
      <AppHeader role="user" />
      <div v-if="message" class="alert error">{{ message }}</div>
      <p v-else class="msg">Đang tải...</p>
      <div class="btns">
        <button type="button" class="btn" @click="router.push('/user/devices')">Quay lại</button>
      </div>
    </div>

    <form v-else class="blk" @submit.prevent="submit">
      <h3>MƯỢN THIẾT BỊ</h3>
      <AppHeader role="user" />
      <div v-if="message" class="alert error">{{ message }}</div>

      <div class="fr">
        <label>Mã thiết bị</label>
        <div class="ctl"><input type="text" :value="info.device.code" readonly></div>
      </div>
      <div class="fr">
        <label>Tên thiết bị</label>
        <div class="ctl"><input type="text" :value="info.device.name" readonly></div>
      </div>
      <div class="fr">
        <label>Ảnh thiết bị</label>
        <div class="ctl">
          <span class="thumbs">
            <div v-for="file in info.device.images" :key="file" class="img sm">
              <img :src="api.assetUrl('device', file)" :alt="info.device.name">
            </div>
          </span>
        </div>
      </div>
      <div class="fr">
        <label>Người mượn</label>
        <div class="ctl"><input type="text" :value="info.borrower_name" readonly></div>
      </div>
      <div class="fr">
        <label></label>
        <div class="ctl">
          <span class="info">Loại: {{ info.device.device_type_name }} · mượn tối đa {{ info.device.max_hours }} giờ</span>
        </div>
      </div>

      <div class="fr">
        <label for="classroom">Phòng học</label>
        <div class="ctl">
          <select id="classroom" v-model="form.classroom_id">
            <option value="">-- Chọn --</option>
            <option v-for="room in info.classrooms" :key="room.id" :value="room.id">{{ room.building }} - {{ room.name }}</option>
          </select>
          <p v-if="errors.classroom_id" class="field-error">{{ errors.classroom_id }}</p>
        </div>
      </div>
      <div class="fr">
        <label for="start">Thời gian bắt đầu</label>
        <div class="ctl">
          <input id="start" v-model="form.start_transaction_plan" type="datetime-local">
          <p v-if="errors.start_transaction_plan" class="field-error">{{ errors.start_transaction_plan }}</p>
        </div>
      </div>
      <div class="fr">
        <label for="end">Thời gian kết thúc</label>
        <div class="ctl">
          <input id="end" v-model="form.end_transaction_plan" type="datetime-local">
          <p v-if="errors.end_transaction_plan" class="field-error">{{ errors.end_transaction_plan }}</p>
        </div>
      </div>
      <div class="fr">
        <label for="note">Ghi chú</label>
        <div class="ctl">
          <textarea id="note" v-model="form.borrow_note" rows="5" maxlength="1000"></textarea>
          <p v-if="errors.borrow_note" class="field-error">{{ errors.borrow_note }}</p>
        </div>
      </div>
      <div class="fr">
        <label for="image">Ảnh chụp thiết bị</label>
        <div class="ctl">
          <input id="image" type="file" accept="image/*" @change="pickImage">
          <p v-if="errors.image" class="field-error">{{ errors.image }}</p>
        </div>
      </div>

      <div class="btns">
        <button type="button" class="btn" @click="router.push('/user/devices')">Hủy</button>
        <button type="submit" class="btn pri" :disabled="submitting">Mượn</button>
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
.info {
  display: inline-block;
  font-size: 12px;
  color: #3f6a8f;
  background: var(--sky-xl);
  border: 1px solid var(--line);
  padding: 2px 8px;
  border-radius: 3px;
}
</style>
