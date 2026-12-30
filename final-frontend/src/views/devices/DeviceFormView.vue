<script setup>
// No9 — [Admin] Thiết bị > Đăng ký và No10 — [Admin] Thiết bị > Sửa.
// Luồng 3 bước: NHẬP THÔNG TIN → XÁC NHẬN THÔNG TIN → HOÀN TẤT.
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppHeader from '@/components/AppHeader.vue'
import api, { ApiError } from '@/services/api.js'
import { loadDeviceTypes } from './deviceTypes.js'

const props = defineProps({
  mode: { type: String, default: 'create' },
  id: { type: Number, default: null },
})

const router = useRouter()
const isEdit = computed(() => props.mode === 'edit' && props.id !== null)

const step = ref('input') // input | confirm | done
const form = reactive({
  code: '',
  device_type_id: '',
  name: '',
  description: '',
  available_flag: true,
})
const errors = reactive({})
const notice = ref('')
const busy = ref(false)
const loading = ref(false)
const blocked = ref(false)

const types = ref([])
const existingImage = ref('')
const imageFile = ref(null)
const imagePreview = ref('')
const doneMessage = ref('')

const title = computed(() => (isEdit.value ? 'Thiết bị > Sửa' : 'Thiết bị > Đăng ký'))
const submitLabel = computed(() => (isEdit.value ? 'Cập nhật' : 'Đăng ký'))

const selectedType = computed(() =>
  types.value.find((type) => String(type.id) === String(form.device_type_id)) || null,
)
const selectedTypeLabel = computed(() =>
  selectedType.value ? `${selectedType.value.code} – ${selectedType.value.name}` : '',
)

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
    router.replace({ name: 'devices' })
    return
  }
  if (error instanceof ApiError && error.status === 422) {
    Object.assign(errors, error.errors)
    return
  }
  notice.value = error.message
}

// Chọn loại xong thì gợi ý mã kế tiếp (mã loại + số lớn nhất + 1), vẫn cho sửa.
function onTypeChange() {
  const type = selectedType.value
  if (type && type.next_code) {
    form.code = type.next_code
    delete errors.code
  }
}

function onFileChange(event) {
  const file = event.target.files?.[0] || null
  imageFile.value = file
  if (imagePreview.value.startsWith('blob:')) {
    URL.revokeObjectURL(imagePreview.value)
  }
  if (file) {
    imagePreview.value = URL.createObjectURL(file)
  } else {
    imagePreview.value = existingImage.value ? api.assetUrl('device', existingImage.value) : ''
  }
  delete errors.image
}

function buildFormData() {
  const data = new FormData()
  data.append('code', form.code)
  data.append('device_type_id', String(form.device_type_id))
  data.append('name', form.name)
  data.append('description', form.description)
  data.append('available_flag', form.available_flag ? '1' : '0')
  if (imageFile.value) {
    data.append('image', imageFile.value)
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
    const data = await api.post('devices.php', buildFormData(), endpointParams({ mode: 'validate' }))
    form.code = data.code
    form.device_type_id = String(data.device_type_id)
    form.name = data.name
    form.description = data.description
    form.available_flag = Boolean(data.available_flag)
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
    await api.post('devices.php', buildFormData(), endpointParams())
    doneMessage.value = isEdit.value
      ? 'Bạn đã cập nhật thành công thiết bị.'
      : 'Bạn đã đăng ký thành công thiết bị.'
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
  router.push(router.resolve('/admin').matched.length > 0 ? '/admin' : { name: 'devices' })
}

async function loadTypes() {
  try {
    types.value = await loadDeviceTypes()
  } catch (error) {
    if (error instanceof ApiError && (error.status === 401 || error.status === 403)) {
      redirectToLogin()
      return
    }
    notice.value = error.message
  }
}

async function loadExisting() {
  loading.value = true
  try {
    const data = await api.get('devices.php', { id: props.id })
    form.code = data.code
    form.device_type_id = String(data.type_id)
    form.name = data.name
    form.description = data.description
    form.available_flag = Boolean(data.available_flag)
    existingImage.value = data.image || ''
    imagePreview.value = existingImage.value ? api.assetUrl('device', existingImage.value) : ''
  } catch (error) {
    if (error instanceof ApiError && (error.status === 401 || error.status === 403)) {
      redirectToLogin()
      return
    }
    if (error instanceof ApiError && error.status === 404) {
      router.replace({ name: 'devices' })
      return
    }
    if (error instanceof ApiError && error.status === 409) {
      blocked.value = true
      notice.value = error.message
      return
    }
    notice.value = error.message
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  loadTypes()
  if (isEdit.value) {
    loadExisting()
  }
})

onBeforeUnmount(() => {
  if (imagePreview.value.startsWith('blob:')) {
    URL.revokeObjectURL(imagePreview.value)
  }
})
</script>

<template>
  <div class="page">
    <div class="topbar">
      <h1>{{ title }}</h1>
      <div style="display: flex; align-items: center; gap: 16px">
        <router-link class="btn" :to="{ name: 'devices' }">Quay lại danh sách</router-link>
        <AppHeader />
      </div>
    </div>

    <div v-if="blocked" class="blk">
      <div class="alert error">{{ notice }}</div>
      <div class="btns">
        <router-link class="btn" :to="{ name: 'devices' }">Quay lại danh sách</router-link>
      </div>
    </div>

    <div v-else-if="step === 'done'" class="blk">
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
          <label for="code">Mã thiết bị</label>
          <div class="ctl">
            <input
              id="code"
              v-model="form.code"
              type="text"
              placeholder="VD: MC0005"
              :disabled="step === 'confirm' || loading"
            >
            <p class="field-hint">Đúng 6 ký tự chữ in hoa / số; 2 ký tự đầu là mã loại.</p>
            <p v-if="errors.code" class="field-error">{{ errors.code }}</p>
          </div>
        </div>

        <div class="fr">
          <label for="device_type_id">Loại thiết bị</label>
          <div class="ctl">
            <select
              id="device_type_id"
              v-model="form.device_type_id"
              :disabled="step === 'confirm' || loading"
              @change="onTypeChange"
            >
              <option value="">-- Chọn --</option>
              <option v-for="type in types" :key="type.id" :value="String(type.id)">
                {{ type.code }} – {{ type.name }}
              </option>
            </select>
            <p v-if="errors.device_type_id" class="field-error">{{ errors.device_type_id }}</p>
          </div>
        </div>

        <div class="fr">
          <label for="name">Tên thiết bị</label>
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
          <label for="description">Mô tả thêm</label>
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
          <label for="available_flag">Khả dụng</label>
          <div class="ctl">
            <label class="chk">
              <input
                id="available_flag"
                v-model="form.available_flag"
                type="checkbox"
                :disabled="step === 'confirm' || loading"
              >
              Khả dụng
            </label>
            <p class="field-hint">Bỏ chọn = đang hỏng (không cho mượn).</p>
            <p v-if="errors.available_flag" class="field-error">{{ errors.available_flag }}</p>
          </div>
        </div>

        <div class="fr">
          <label for="image">Ảnh thiết bị</label>
          <div class="ctl">
            <div v-if="imagePreview" class="img">
              <img :src="imagePreview" alt="Ảnh thiết bị">
            </div>
            <template v-if="step === 'input'">
              <input
                id="image"
                type="file"
                accept=".jpg,.jpeg,.png,.gif,image/*"
                :disabled="loading"
                @change="onFileChange"
              >
              <p class="field-hint">
                {{ isEdit ? 'Bỏ trống để giữ ảnh cũ. ' : 'Bắt buộc 1 ảnh. ' }}
                Định dạng jpg, jpeg, png, gif · tối đa 2MB.
              </p>
            </template>
            <p v-if="errors.image" class="field-error">{{ errors.image }}</p>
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
          <label>Mã thiết bị</label>
          <div class="ctl"><input type="text" :value="form.code" readonly></div>
        </div>

        <div class="fr">
          <label>Loại thiết bị</label>
          <div class="ctl"><input type="text" :value="selectedTypeLabel" readonly></div>
        </div>

        <div class="fr">
          <label>Tên thiết bị</label>
          <div class="ctl"><input type="text" :value="form.name" readonly></div>
        </div>

        <div class="fr">
          <label>Mô tả thêm</label>
          <div class="ctl"><textarea rows="5" :value="form.description" readonly></textarea></div>
        </div>

        <div class="fr">
          <label>Khả dụng</label>
          <div class="ctl">
            <input type="text" :value="form.available_flag ? 'Khả dụng' : 'Đang hỏng'" readonly>
          </div>
        </div>

        <div class="fr">
          <label>Ảnh thiết bị</label>
          <div class="ctl">
            <div class="img">
              <img v-if="imagePreview" :src="imagePreview" alt="Ảnh thiết bị">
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
.ctl .chk {
  display: inline-flex;
  align-items: center;
  font-size: 13px;
  cursor: pointer;
}
.field-hint {
  flex-basis: 100%;
  margin: 0;
  font-size: 12px;
  color: #5b7a93;
}
</style>
