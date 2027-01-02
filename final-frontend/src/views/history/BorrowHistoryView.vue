<script setup>
// No11 — [Admin] Thiết bị > Lịch sử mượn.
// Bộ lọc: Thiết bị (mã/tên), Người mượn (tên/email); phân trang 10 / 20.
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppHeader from '@/components/AppHeader.vue'
import api, { ApiError } from '@/services/api.js'

const router = useRouter()

// Cùng địa chỉ API với src/services/api.js; nút Export CSV là liên kết tải tệp trực tiếp
// (trình duyệt gửi kèm cookie phiên) nên không đi qua hàm gọi JSON của api.js.
const API_BASE_URL = (import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000').replace(/\/+$/, '')

const deviceKeyword = ref('')
const borrowerKeyword = ref('')
const page = ref(1)
const perPage = ref(10)
const items = ref([])
const pagination = reactive({ total: 0, total_pages: 1 })
const loading = ref(false)
const message = ref('')

// Gửi đúng bộ lọc đang nhập; không gửi page / per_page vì CSV xuất tất cả bản ghi.
const exportUrl = computed(() => {
  const url = new URL(`${API_BASE_URL}/app/controller/history_csv.php`)
  const device = deviceKeyword.value.trim()
  const borrower = borrowerKeyword.value.trim()
  if (device !== '') url.searchParams.set('q', device)
  if (borrower !== '') url.searchParams.set('borrower', borrower)
  return url.toString()
})

const pageNumbers = computed(() => {
  const total = Math.max(1, pagination.total_pages)
  const windowSize = 7
  const start = Math.max(1, Math.min(page.value - Math.floor(windowSize / 2), total - windowSize + 1))
  const end = Math.min(total, start + windowSize - 1)
  return Array.from({ length: end - start + 1 }, (_, index) => start + index)
})

function stt(index) {
  return (page.value - 1) * perPage.value + index + 1
}

// DB trả 'YYYY-MM-DD HH:MM:SS'; hiển thị 'YYYY-MM-DD HH:MM' theo mẫu của đề.
function formatDateTime(value) {
  if (!value) return ''
  return String(value).replace('T', ' ').slice(0, 16)
}

function redirectToLogin() {
  if (router.resolve('/login').matched.length > 0) {
    router.push('/login')
  }
}

async function load() {
  loading.value = true
  message.value = ''
  try {
    const data = await api.get('history.php', {
      q: deviceKeyword.value,
      borrower: borrowerKeyword.value,
      page: page.value,
      per_page: perPage.value,
    })
    items.value = data.items
    Object.assign(pagination, data.pagination)
  } catch (error) {
    if (error instanceof ApiError && (error.status === 401 || error.status === 403)) {
      redirectToLogin()
    } else {
      message.value = error.message
      items.value = []
    }
  } finally {
    loading.value = false
  }
}

function search() {
  page.value = 1
  load()
}

function changePerPage() {
  page.value = 1
  load()
}

function goPage(target) {
  if (target < 1 || target > pagination.total_pages || target === page.value) return
  page.value = target
  load()
}

onMounted(load)
</script>

<template>
  <div class="page">
    <div class="topbar">
      <h1>Lịch sử mượn</h1>
      <AppHeader />
    </div>

    <div class="blk">
      <h3>THIẾT BỊ &gt; LỊCH SỬ MƯỢN</h3>

      <div class="fr">
        <label for="device">Thiết bị</label>
        <div class="ctl">
          <input id="device" v-model="deviceKeyword" type="text" placeholder="Mã hoặc tên thiết bị" @keyup.enter="search">
        </div>
      </div>

      <div class="fr">
        <label for="borrower">Người mượn</label>
        <div class="ctl">
          <input id="borrower" v-model="borrowerKeyword" type="text" placeholder="Tên hoặc email người mượn" @keyup.enter="search">
        </div>
      </div>

      <div class="btns">
        <button type="button" class="btn pri" :disabled="loading" @click="search">Tìm kiếm</button>
        <a class="btn" :href="exportUrl" title="Xuất tất cả bản ghi thỏa bộ lọc hiện tại ra tệp CSV">Export CSV</a>
      </div>

      <div v-if="message" class="alert error">{{ message }}</div>

      <p class="count">Số lượt mượn tìm thấy: {{ pagination.total }}</p>

      <table class="lst">
        <thead>
          <tr>
            <th>STT</th>
            <th>Mã thiết bị</th>
            <th>Tên thiết bị</th>
            <th>Ảnh lúc mượn</th>
            <th>Ảnh lúc trả</th>
            <th>Người mượn</th>
            <th>Phòng học</th>
            <th>Thời gian dự kiến mượn</th>
            <th>Thời điểm trả</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading">
            <td colspan="9" class="center">Đang tải…</td>
          </tr>
          <tr v-else-if="items.length === 0">
            <td colspan="9" class="center">Không có lượt mượn phù hợp.</td>
          </tr>
          <template v-else>
            <tr v-for="(item, index) in items" :key="item.id">
              <td class="center">{{ stt(index) }}</td>
              <td>{{ item.device_code }}</td>
              <td>{{ item.device_name }}</td>
              <td class="center">
                <div v-if="item.borrow_image" class="img sm">
                  <img :src="api.assetUrl('borrow', item.borrow_image)" :alt="'Ảnh lúc mượn ' + item.device_code">
                </div>
                <span v-else>—</span>
              </td>
              <td class="center">
                <div v-if="item.return_image" class="img sm">
                  <img :src="api.assetUrl('borrow', item.return_image)" :alt="'Ảnh lúc trả ' + item.device_code">
                </div>
                <span v-else>—</span>
              </td>
              <td>{{ item.borrower_name }}</td>
              <td>{{ item.classroom_name }}</td>
              <td class="nowrap">
                {{ formatDateTime(item.start_transaction_plan) }} ~ {{ formatDateTime(item.end_transaction_plan) }}
              </td>
              <td>{{ item.returned_date ? formatDateTime(item.returned_date) : 'Đang mượn' }}</td>
            </tr>
          </template>
        </tbody>
      </table>

      <div v-if="pagination.total > 0" class="pg">
        <label>
          Tổng {{ pagination.total }} bản ghi · Trang {{ page }}/{{ pagination.total_pages }}
          <select v-model.number="perPage" @change="changePerPage">
            <option :value="10">10 dòng / trang</option>
            <option :value="20">20 dòng / trang</option>
          </select>
        </label>
        <div class="pn">
          <button type="button" :disabled="page <= 1" @click="goPage(page - 1)">‹</button>
          <button
            v-for="number in pageNumbers"
            :key="number"
            type="button"
            :class="{ on: number === page }"
            @click="goPage(number)"
          >
            {{ number }}
          </button>
          <button type="button" :disabled="page >= pagination.total_pages" @click="goPage(page + 1)">›</button>
        </div>
      </div>
    </div>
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
table.lst td.center {
  text-align: center;
}
table.lst td.nowrap {
  white-space: nowrap;
}
.pg {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 10px;
  font-size: 13px;
}
.pg select {
  width: auto;
}
.pg .pn {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}
.pg .pn button {
  min-width: 30px;
  height: 28px;
  font-size: 13px;
  color: var(--sky-d);
  background: #fff;
  border: 1px solid var(--line);
  border-radius: 3px;
  cursor: pointer;
}
.pg .pn button:hover:not(:disabled) {
  background: var(--sky-l);
}
.pg .pn button.on {
  color: #fff;
  background: var(--sky);
  border-color: var(--sky);
}
.pg .pn button:disabled {
  color: #9db6c9;
  cursor: default;
}
</style>
