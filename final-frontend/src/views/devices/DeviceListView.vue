<script setup>
// No8 — [Admin] Thiết bị > tìm kiếm.
// Bộ lọc: Từ khóa (mã/tên/mô tả), Loại thiết bị, Khả dụng (chọn nhiều), Tình trạng mượn (chọn nhiều).
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppHeader from '@/components/AppHeader.vue'
import api, { ApiError } from '@/services/api.js'
import { loadDeviceTypes } from './deviceTypes.js'

const router = useRouter()

const types = ref([])
const keyword = ref('')
const typeId = ref('')
const available = ref([]) // ['1'] Khả dụng, ['0'] Đang hỏng
const borrowStatus = ref([]) // ['borrowed'] Đang mượn, ['free'] Đang rảnh

const page = ref(1)
const perPage = ref(10)
const items = ref([])
const pagination = reactive({ total: 0, total_pages: 1 })
const loading = ref(false)
const message = ref('')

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

function redirectToLogin() {
  if (router.resolve('/login').matched.length > 0) {
    router.push('/login')
  }
}

function handleError(error) {
  if (error instanceof ApiError && (error.status === 401 || error.status === 403)) {
    redirectToLogin()
    return true
  }
  return false
}

async function loadTypes() {
  try {
    types.value = await loadDeviceTypes()
  } catch (error) {
    if (!handleError(error)) {
      message.value = error.message
    }
  }
}

async function load() {
  loading.value = true
  message.value = ''
  try {
    const data = await api.get('devices.php', {
      q: keyword.value,
      device_type_id: typeId.value,
      available: available.value.join(','),
      borrow_status: borrowStatus.value.join(','),
      page: page.value,
      per_page: perPage.value,
    })
    items.value = data.items
    Object.assign(pagination, data.pagination)
  } catch (error) {
    if (!handleError(error)) {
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

async function remove(item) {
  if (!window.confirm(`Bạn có chắc chắn muốn xóa thiết bị ${item.code} - ${item.name}?`)) return
  message.value = ''
  try {
    await api.delete('devices.php', { id: item.id })
    if (items.value.length === 1 && page.value > 1) {
      page.value -= 1
    }
    await load()
    await loadTypes()
  } catch (error) {
    if (!handleError(error)) {
      message.value = error.message
    }
  }
}

function edit(item) {
  router.push({ name: 'device-edit', params: { id: item.id } })
}

onMounted(() => {
  loadTypes()
  load()
})
</script>

<template>
  <div class="page">
    <div class="topbar">
      <h1>Thiết bị</h1>
      <div style="display: flex; align-items: center; gap: 16px">
        <router-link class="btn" :to="{ name: 'device-create' }">Thêm mới</router-link>
        <AppHeader />
      </div>
    </div>

    <div class="blk">
      <h3>THIẾT BỊ &gt; TÌM KIẾM</h3>

      <div class="fr">
        <label for="keyword">Từ khóa</label>
        <div class="ctl">
          <input id="keyword" v-model="keyword" type="text" @keyup.enter="search">
        </div>
      </div>

      <div class="fr">
        <label for="device_type_id">Loại thiết bị</label>
        <div class="ctl">
          <select id="device_type_id" v-model="typeId">
            <option value="">-- Tất cả --</option>
            <option v-for="type in types" :key="type.id" :value="String(type.id)">
              {{ type.code }} – {{ type.name }}
            </option>
          </select>
        </div>
      </div>

      <div class="fr">
        <label>Khả dụng</label>
        <div class="ctl">
          <label class="chk"><input v-model="available" type="checkbox" value="1"> Khả dụng</label>
          <label class="chk"><input v-model="available" type="checkbox" value="0"> Đang hỏng</label>
        </div>
      </div>

      <div class="fr">
        <label>Tình trạng mượn</label>
        <div class="ctl">
          <label class="chk"><input v-model="borrowStatus" type="checkbox" value="borrowed"> Đang mượn</label>
          <label class="chk"><input v-model="borrowStatus" type="checkbox" value="free"> Đang rảnh</label>
        </div>
      </div>

      <div class="btns">
        <button type="button" class="btn pri" :disabled="loading" @click="search">Tìm kiếm</button>
      </div>

      <div v-if="message" class="alert error">{{ message }}</div>

      <p class="count">Số thiết bị tìm thấy: {{ pagination.total }}</p>

      <table class="lst">
        <thead>
          <tr>
            <th>STT</th>
            <th>Ảnh</th>
            <th>Mã thiết bị</th>
            <th>Tên thiết bị</th>
            <th>Loại</th>
            <th>Khả dụng</th>
            <th>Tình trạng mượn</th>
            <th>Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading">
            <td colspan="8" class="center">Đang tải…</td>
          </tr>
          <tr v-else-if="items.length === 0">
            <td colspan="8" class="center">Không có thiết bị phù hợp.</td>
          </tr>
          <template v-else>
            <tr v-for="(item, index) in items" :key="item.id">
              <td class="center">{{ stt(index) }}</td>
              <td class="center">
                <div v-if="item.image" class="img sm">
                  <img :src="api.assetUrl('device', item.image)" :alt="item.name">
                </div>
                <span v-else>—</span>
              </td>
              <td>{{ item.code }}</td>
              <td>{{ item.name }}</td>
              <td>{{ item.type_name }}</td>
              <td>{{ item.available_flag === 1 ? 'Khả dụng' : 'Đang hỏng' }}</td>
              <td>{{ item.is_borrowed ? 'Đang mượn' : 'Đang rảnh' }}</td>
              <td class="act">
                <template v-if="!item.is_borrowed">
                  <button type="button" class="btn" @click="remove(item)">Xóa</button>
                  <button type="button" class="btn" @click="edit(item)">Sửa</button>
                </template>
                <span v-else>—</span>
              </td>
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
.ctl .chk {
  display: inline-flex;
  align-items: center;
  font-size: 13px;
  cursor: pointer;
}
table.lst td.center {
  text-align: center;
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
