<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppHeader from '@/components/AppHeader.vue'
import api, { ApiError } from '@/services/api.js'

const props = defineProps({
  mode: { type: String, default: 'create' },
  id: { type: Number, default: null },
})

const router = useRouter()
const isEdit = computed(() => props.mode === 'edit' && props.id !== null)

const step = ref('input') // input | confirm | done
const form = reactive({ name: '', building: '', description: '' })
const errors = reactive({})
const notice = ref('')
const busy = ref(false)
const loading = ref(false)

const avatarFile = ref(null)
const avatarPreview = ref('')
const fileInput = ref(null)
const doneMessage = ref('')

const title = computed(() => (isEdit.value ? 'PHÒNG HỌC > SỬA' : 'PHÒNG HỌC > ĐĂNG KÝ'))
const submitLabel = computed(() => (isEdit.value ? 'Cập nhật' : 'Đăng ký'))

function clearErrors() {
  Object.keys(errors).forEach((key) => delete errors[key])
  notice.value = ''
}

function redirectToLogin() {
  if (router.resolve('/login').matched.length > 0) {
    router.push('/login')
  }
}

function handleError(error) {
  if (error instanceof ApiError && (error.status === 401 || error.status === 403)) {
    redirectToLogin()
    return
  }
  if (error instanceof ApiError && error.status === 404) {
    // ID phòng học không tồn tại (vd vừa bị xóa): quay về màn hình tìm kiếm.
    router.replace({ name: 'classrooms' })
    return
  }
  if (error instanceof ApiError && error.status === 422) {
    Object.assign(errors, error.errors)
    return
  }
  notice.value = error.message
}

function onFileChange(event) {
  const file = event.target.files?.[0] || null
  avatarFile.value = file
  if (avatarPreview.value.startsWith('blob:')) {
    URL.revokeObjectURL(avatarPreview.value)
  }
  avatarPreview.value = file ? URL.createObjectURL(file) : ''
  if (errors.avatar) delete errors.avatar
}

function buildFormData() {
  const data = new FormData()
  data.append('name', form.name)
  data.append('building', form.building)
  data.append('description', form.description)
  if (avatarFile.value) {
    data.append('avatar', avatarFile.value)
  }
  return data
}

function endpointParams(extra = {}) {
  return isEdit.value ? { id: props.id, ...extra } : extra
}

async function validateStep() {
  busy.value = true
  clearErrors()
  try {
    const data = await api.post('classrooms.php', buildFormData(), endpointParams({ mode: 'validate' }))
    form.name = data.name
    form.building = data.building
    form.description = data.description
    step.value = 'confirm'
  } catch (error) {
    handleError(error)
  } finally {
    busy.value = false
  }
}

async function save() {
  busy.value = true
  clearErrors()
  try {
    await api.post('classrooms.php', buildFormData(), endpointParams())
    doneMessage.value = isEdit.value
      ? 'Bạn đã cập nhật thành công phòng học.'
      : 'Bạn đã đăng ký thành công phòng học.'
    step.value = 'done'
  } catch (error) {
    handleError(error)
    if (Object.keys(errors).length > 0) {
      step.value = 'input'
    }
  } finally {
    busy.value = false
  }
}

function backToInput() {
  clearErrors()
  step.value = 'input'
}

function goHome() {
  router.push(router.resolve('/admin').matched.length > 0 ? '/admin' : { name: 'classrooms' })
}

async function loadExisting() {
  loading.value = true
  try {
    const data = await api.get('classrooms.php', { id: props.id })
    form.name = data.name
    form.building = data.building
    form.description = data.description
    avatarPreview.value = api.assetUrl('avatar', data.avatar)
  } catch (error) {
    if (error instanceof ApiError && (error.status === 401 || error.status === 403)) {
      redirectToLogin()
      return
    }
    if (error instanceof ApiError && error.status === 404) {
      // ID không tồn tại: về màn hình tìm kiếm theo đặc tả No4.
      router.replace({ name: 'classrooms' })
      return
    }
    notice.value = error.message
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  if (isEdit.value) {
    loadExisting()
  }
})

onBeforeUnmount(() => {
  if (avatarPreview.value.startsWith('blob:')) {
    URL.revokeObjectURL(avatarPreview.value)
  }
})
</script>

<template>
  <div class="page">
    <div class="topbar">
      <h1>{{ isEdit ? 'Phòng học > Sửa' : 'Phòng học > Đăng ký' }}</h1>
      <div style="display: flex; align-items: center; gap: 16px">
        <router-link class="btn" :to="{ name: 'classrooms' }">Quay lại danh sách</router-link>
        <AppHeader />
      </div>
    </div>

    <div v-if="step === 'done'" class="blk">
      <p class="msg">{{ doneMessage }}</p>
      <div class="btns">
        <button type="button" class="btn pri" @click="goHome">Trở về trang chủ</button>
      </div>
    </div>

    <template v-else>
      <div class="blk">
        <h3>1) NHẬP THÔNG TIN</h3>
        <div v-if="loading" class="alert">Đang tải dữ liệu…</div>
        <div v-if="notice" class="alert error">{{ notice }}</div>

        <div class="fr">
          <label for="name">Tên phòng học</label>
          <div class="ctl">
            <input
              id="name"
              v-model="form.name"
              type="text"
              :disabled="step === 'confirm' || loading"
            >
            <p v-if="errors.name" class="field-error">{{ errors.name }}</p>
          </div>
        </div>

        <div class="fr">
          <label for="building">Tòa nhà</label>
          <div class="ctl">
            <select id="building" v-model="form.building" :disabled="step === 'confirm' || loading">
              <option value="">-- Chọn --</option>
              <option value="A5">A5</option>
              <option value="T3">T3</option>
              <option value="T4">T4</option>
              <option value="T5">T5</option>
            </select>
            <p v-if="errors.building" class="field-error">{{ errors.building }}</p>
          </div>
        </div>

        <div class="fr">
          <label for="description">Mô tả chi tiết</label>
          <div class="ctl">
            <textarea
              id="description"
              v-model="form.description"
              rows="5"
              :disabled="step === 'confirm' || loading"
            ></textarea>
            <p v-if="errors.description" class="field-error">{{ errors.description }}</p>
          </div>
        </div>

        <div class="fr">
          <label for="avatar">Avatar</label>
          <div class="ctl">
            <template v-if="step === 'input'">
              <div v-if="avatarPreview" class="img">
                <img :src="avatarPreview" alt="Avatar phòng học">
              </div>
              <input
                id="avatar"
                ref="fileInput"
                type="file"
                accept=".jpg,.jpeg,.png,.gif,image/*"
                :disabled="loading"
                @change="onFileChange"
              >
              <p class="field-hint">
                {{ isEdit ? 'Bỏ trống để giữ ảnh cũ.' : 'Bắt buộc.' }}
                Định dạng jpg, jpeg, png, gif · tối đa 2MB.
              </p>
            </template>
            <p v-if="errors.avatar" class="field-error">{{ errors.avatar }}</p>
          </div>
        </div>

        <div v-if="step === 'input'" class="btns">
          <button type="button" class="btn pri" :disabled="busy || loading" @click="validateStep">
            Xác nhận
          </button>
        </div>
      </div>

      <div v-if="step === 'confirm'" class="blk">
        <h3>2) XÁC NHẬN THÔNG TIN</h3>

        <div class="fr">
          <label>Tên phòng học</label>
          <div class="ctl"><input type="text" :value="form.name" readonly></div>
        </div>

        <div class="fr">
          <label>Tòa nhà</label>
          <div class="ctl"><input type="text" :value="form.building" readonly></div>
        </div>

        <div class="fr">
          <label>Mô tả chi tiết</label>
          <div class="ctl"><textarea rows="5" :value="form.description" readonly></textarea></div>
        </div>

        <div class="fr">
          <label>Avatar</label>
          <div class="ctl">
            <div class="img">
              <img v-if="avatarPreview" :src="avatarPreview" alt="Avatar phòng học">
              <span v-else>Chưa có ảnh</span>
            </div>
          </div>
        </div>

        <div v-if="notice" class="alert error">{{ notice }}</div>

        <div class="btns">
          <button type="button" class="btn" :disabled="busy" @click="backToInput">Sửa lại</button>
          <button type="button" class="btn pri" :disabled="busy" @click="save">{{ submitLabel }}</button>
        </div>
      </div>
    </template>
  </div>
</template>

<style scoped>
/* Style chung lấy từ src/assets/main.css; ở đây chỉ bố cục riêng của màn này. */
.page {
  max-width: 1180px;
  margin: 0 auto;
  padding: 18px 24px 40px;
}
.topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 18px;
  padding: 12px 20px;
  background: #fff;
  border: 1px solid var(--line);
  border-radius: 8px;
  box-shadow: 0 1px 4px rgba(43, 138, 219, 0.12);
}
.topbar h1 {
  margin: 0;
  font-size: 17px;
  color: var(--sky-d);
}
.field-hint {
  flex-basis: 100%;
  margin: 0;
  font-size: 12px;
  color: #5b7a93;
}
</style>
