<script setup>
// No12 — [Admin] Quản lý user > tìm kiếm: lọc, khóa / mở khóa, xóa, reset mật khẩu (gửi email).
// Mọi kiểm tra (quyền, ràng buộc khi xóa, xử lý trùng) nằm ở PHP: admin_users.php.
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppHeader from '@/components/AppHeader.vue'
import api, { ApiError } from '@/services/api.js'

const STATUS_LABELS = { 0: 'Chưa kích hoạt', 1: 'Hoạt động', 2: 'Bị khóa' }

const router = useRouter()

const filters = reactive({ status: '', q: '', reset: false })
const page = ref(1)
const perPage = ref(10)
const items = ref([])
const pagination = reactive({ total: 0, total_pages: 1 })
const loading = ref(false)
const busyId = ref(null) // user đang được xử lý (chặn bấm 2 lần)
const error = ref('')
const success = ref('')

const pageNumbers = computed(() => {
  const total = Math.max(1, pagination.total_pages)
  const start = Math.max(1, Math.min(page.value - 3, total - 6))
  const end = Math.min(total, start + 6)
  return Array.from({ length: end - start + 1 }, (_, index) => start + index)
})

function stt(index) {
  return (page.value - 1) * perPage.value + index + 1
}

// users.created dạng "Y-m-d H:i:s" → hiển thị Y-m-d H:i
function formatDate(value) {
  return value ? String(value).slice(0, 16) : ''
}

// Hết phiên hoặc không phải admin: về màn hình ĐĂNG NHẬP.
function handleAuthError(err) {
  if (err instanceof ApiError && (err.status === 401 || err.status === 403)) {
    router.push('/login')
    return true
  }
  return false
}

async function load() {
  loading.value = true
  try {
    const data = await api.get('admin_users.php', {
      status: filters.status,
      q: filters.q,
      reset: filters.reset ? 1 : '',
      page: page.value,
      per_page: perPage.value,
    })
    // Xóa dòng cuối của trang cuối: lùi về trang trước.
    if (data.items.length === 0 && page.value > 1) {
      page.value = data.pagination.total_pages
      return load()
    }
    items.value = data.items
    Object.assign(pagination, data.pagination)
  } catch (err) {
    if (!handleAuthError(err)) {
      error.value = err.message
      items.value = []
    }
  } finally {
    loading.value = false
  }
}

function search() {
  error.value = ''
  success.value = ''
  page.value = 1
  load()
}

function goPage(target) {
  if (target < 1 || target > pagination.total_pages || target === page.value) return
  page.value = target
  load()
}

// Hộp thoại xác nhận theo đúng câu trong đề; OK thì gọi API rồi tải lại danh sách.
async function act(user, question, request, doneMessage) {
  if (!window.confirm(question)) return
  error.value = ''
  success.value = ''
  busyId.value = user.id
  try {
    await request()
    success.value = doneMessage
  } catch (err) {
    if (handleAuthError(err)) return
    error.value = err.message
  } finally {
    busyId.value = null
  }
  await load()
}

function lock(user) {
  act(user, `Bạn có chắc chắn muốn khóa tài khoản ${user.email}?`,
    () => api.post('admin_users.php', { action: 'lock', id: user.id }),
    `Đã khóa tài khoản ${user.email}.`)
}

function unlock(user) {
  act(user, `Mở khóa tài khoản ${user.email}?`,
    () => api.post('admin_users.php', { action: 'unlock', id: user.id }),
    `Đã mở khóa tài khoản ${user.email}.`)
}

function remove(user) {
  act(user, `Bạn có chắc chắn muốn xóa tài khoản ${user.email}?`,
    () => api.delete('admin_users.php', { id: user.id }),
    `Đã xóa tài khoản ${user.email}.`)
}

function resetPassword(user) {
  act(user, `Cấp lại mật khẩu cho ${user.email}? Mật khẩu mới sẽ được gửi qua email.`,
    () => api.post('admin_users.php', { action: 'reset_password', id: user.id }),
    `Đã gửi mật khẩu mới tới ${user.email}.`)
}

onMounted(load)
</script>

<template>
  <main class="page">
    <div class="blk">
      <h3>QUẢN LÝ USER &gt; TÌM KIẾM</h3>
      <AppHeader role="admin" />

      <div class="fr">
        <label for="status">Trạng thái</label>
        <div class="ctl">
          <select id="status" v-model="filters.status">
            <option value="">-- Chọn --</option>
            <option v-for="(label, value) in STATUS_LABELS" :key="value" :value="value">{{ label }}</option>
          </select>
        </div>
      </div>
      <div class="fr">
        <label for="q">Từ khóa</label>
        <div class="ctl">
          <input id="q" v-model="filters.q" type="text" @keyup.enter="search">
        </div>
      </div>
      <div class="fr">
        <label>Yêu cầu reset</label>
        <div class="ctl">
          <label class="opt">
            <input v-model="filters.reset" type="checkbox"> Chỉ hiển thị user đang yêu cầu reset mật khẩu
          </label>
        </div>
      </div>
      <div class="btns">
        <button type="button" class="btn pri" :disabled="loading" @click="search">Tìm kiếm</button>
      </div>

      <div v-if="error" class="alert error">{{ error }}</div>
      <div v-if="success" class="alert success">{{ success }}</div>

      <p class="count">Số user tìm thấy: {{ pagination.total }}</p>
      <table class="lst">
        <thead>
          <tr>
            <th>STT</th>
            <th>Avatar</th>
            <th>Email</th>
            <th>Tên hiển thị</th>
            <th>Trạng thái</th>
            <th>Ngày đăng ký</th>
            <th>Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading && items.length === 0">
            <td colspan="7" class="center">Đang tải…</td>
          </tr>
          <tr v-else-if="items.length === 0">
            <td colspan="7" class="center">Không có user phù hợp.</td>
          </tr>
          <tr v-for="(user, index) in items" :key="user.id">
            <td class="center">{{ stt(index) }}</td>
            <td>
              <div class="img sm">
                <img v-if="user.avatar" :src="api.assetUrl('avatar', user.avatar)" :alt="user.name">
                <span v-else>Không ảnh</span>
              </div>
            </td>
            <td>{{ user.email }}</td>
            <td>{{ user.name }}</td>
            <td>{{ STATUS_LABELS[user.status] }}</td>
            <td>{{ formatDate(user.created) }}</td>
            <td class="act">
              <button v-if="user.reset_requested === 1" type="button" class="btn" :disabled="busyId === user.id"
                @click="resetPassword(user)">Reset mật khẩu</button>
              <button v-if="user.status === 1" type="button" class="btn" :disabled="busyId === user.id"
                @click="lock(user)">Khóa</button>
              <button v-if="user.status === 2" type="button" class="btn" :disabled="busyId === user.id"
                @click="unlock(user)">Mở khóa</button>
              <button type="button" class="btn" :disabled="busyId === user.id" @click="remove(user)">Xóa</button>
            </td>
          </tr>
        </tbody>
      </table>

      <div v-if="pagination.total > 0" class="pg">
        <label>
          Trang {{ page }}/{{ pagination.total_pages }}
          <select v-model.number="perPage" @change="search">
            <option :value="10">10 dòng / trang</option>
            <option :value="20">20 dòng / trang</option>
          </select>
        </label>
        <div class="pn">
          <button type="button" :disabled="page <= 1" @click="goPage(page - 1)">‹</button>
          <button v-for="number in pageNumbers" :key="number" type="button" :class="{ on: number === page }"
            @click="goPage(number)">{{ number }}</button>
          <button type="button" :disabled="page >= pagination.total_pages" @click="goPage(page + 1)">›</button>
        </div>
      </div>

      <p class="center"><RouterLink to="/admin">Trở về trang chủ</RouterLink></p>
    </div>
  </main>
</template>

<style scoped>
.page {
  max-width: 1100px;
  margin: 20px auto;
  padding: 0 16px;
}
td.center {
  text-align: center;
}
</style>
