<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppHeader from '@/components/AppHeader.vue'
import api, { ApiError } from '@/services/api.js'

const router = useRouter()
const keyword = ref('')
const appliedKeyword = ref('')
const perPage = ref(10)
const page = ref(1)
const items = ref([])
const pagination = ref({ total: 0, total_pages: 1 })
const loading = ref(false)
const message = ref('')

// Hết phiên hoặc không phải admin: về màn hình ĐĂNG NHẬP. Lỗi khác hiện ngay trên trang.
function handleError(error) {
  if (error instanceof ApiError && (error.status === 401 || error.status === 403)) {
    router.push('/login')
    return
  }
  message.value = error instanceof ApiError ? error.message : 'Có lỗi xảy ra, vui lòng thử lại.'
}

async function load() {
  loading.value = true
  message.value = ''
  try {
    const data = await api.get('device_types.php', {
      q: appliedKeyword.value,
      page: page.value,
      per_page: perPage.value,
    })
    items.value = data.items
    pagination.value = data.pagination
  } catch (error) {
    handleError(error)
  } finally {
    loading.value = false
  }
}

function search() {
  appliedKeyword.value = keyword.value
  page.value = 1
  load()
}

function changePerPage() {
  page.value = 1
  load()
}

async function remove(item) {
  if (!window.confirm(`Bạn có chắc chắn muốn xóa loại thiết bị ${item.name}?`)) return
  message.value = ''
  try {
    await api.delete('device_types.php', { id: item.id })
    await load()
  } catch (error) {
    handleError(error)
  }
}

onMounted(load)
</script>

<template>
  <main class="page">
    <div class="blk">
      <h3>LOẠI THIẾT BỊ &gt; TÌM KIẾM</h3>
      <AppHeader role="admin" />

      <form @submit.prevent="search">
        <div class="fr">
          <label for="keyword">Từ khóa</label>
          <div class="ctl">
            <input id="keyword" v-model="keyword" type="text">
          </div>
        </div>
        <div class="btns">
          <button type="submit" class="btn pri">Tìm kiếm</button>
          <button type="button" class="btn" @click="router.push('/admin/device-types/new')">Thêm mới</button>
        </div>
      </form>

      <div v-if="message" class="alert error">{{ message }}</div>

      <div class="cnt">
        <p class="count">Số loại thiết bị tìm thấy: {{ pagination.total }}</p>
        <label>
          Số dòng / trang
          <select v-model.number="perPage" @change="changePerPage">
            <option :value="10">10</option>
            <option :value="20">20</option>
          </select>
        </label>
      </div>

      <p v-if="loading" class="msg">Đang tải...</p>
      <table v-else class="lst">
        <thead>
          <tr>
            <th>STT</th>
            <th>Mã loại</th>
            <th>Tên loại</th>
            <th>Giờ mượn tối đa</th>
            <th>Số thiết bị</th>
            <th>Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(item, index) in items" :key="item.id">
            <td>{{ (pagination.page - 1) * pagination.per_page + index + 1 }}</td>
            <td>{{ item.code }}</td>
            <td>{{ item.name }}</td>
            <td>{{ item.max_hours }}</td>
            <td>{{ item.device_count }}</td>
            <td class="act">
              <button type="button" class="btn" @click="remove(item)">Xóa</button>
              <button type="button" class="btn" @click="router.push(`/admin/device-types/${item.id}/edit`)">Sửa</button>
            </td>
          </tr>
          <tr v-if="items.length === 0">
            <td colspan="6">Không có loại thiết bị phù hợp.</td>
          </tr>
        </tbody>
      </table>

      <div v-if="pagination.total_pages > 1" class="btns">
        <button type="button" class="btn" :disabled="page <= 1" @click="page--; load()">Trước</button>
        <span>Trang {{ pagination.page }} / {{ pagination.total_pages }}</span>
        <button type="button" class="btn" :disabled="page >= pagination.total_pages" @click="page++; load()">Sau</button>
      </div>
    </div>
  </main>
</template>

<style scoped>
/* Style chung lấy từ src/assets/main.css; ở đây chỉ bố cục riêng của màn này. */
.page {
  max-width: 1100px;
  margin: 20px auto;
  padding: 0 16px;
}
.cnt {
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.cnt label {
  font-size: 13px;
}
.cnt select {
  width: auto;
  margin-left: 6px;
}
.btns span {
  align-self: center;
  font-size: 13px;
}
</style>
