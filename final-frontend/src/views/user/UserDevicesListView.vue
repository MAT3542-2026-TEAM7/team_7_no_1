<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppHeader from '@/components/AppHeader.vue'
import api, { ApiError } from '@/services/api.js'

const route = useRoute()
const router = useRouter()

// Bộ lọc đang nhập và bộ lọc đã áp dụng (chỉ đổi khi nhấn Tìm kiếm).
const keyword = ref('')
const statuses = ref([])
const mine = ref(false)
const applied = ref({ q: '', status: '', my_borrowing: '' })

const perPage = ref(10)
const page = ref(1)
const items = ref([])
const pagination = ref({ page: 1, per_page: 10, total: 0, total_pages: 1 })
const loading = ref(false)
const message = ref('')

// Mượn / trả xong, màn mượn / trả quay về đây kèm ?done=borrow|return để báo kết quả.
const doneMessages = { borrow: 'Mượn thiết bị thành công.', return: 'Trả thiết bị thành công.' }
const notice = ref(doneMessages[route.query.done] || '')

const statusLabels = { available: 'Đang rảnh', borrowed: 'Đang mượn', mine: 'Đang mượn (tôi)' }

// Hết phiên hoặc không phải user: về màn hình ĐĂNG NHẬP. Lỗi khác hiện ngay trên trang.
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
    const data = await api.get('user_devices.php', {
      ...applied.value,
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
  applied.value = {
    q: keyword.value,
    status: statuses.value.join(','),
    my_borrowing: mine.value ? '1' : '',
  }
  notice.value = ''
  page.value = 1
  load()
}

function changePerPage() {
  page.value = 1
  load()
}

function goPage(number) {
  page.value = number
  load()
}

onMounted(load)
</script>

<template>
  <main class="page">
    <div class="blk">
      <h3>THIẾT BỊ &gt; TÌM KIẾM</h3>
      <AppHeader role="user" />

      <form @submit.prevent="search">
        <div class="fr">
          <label for="keyword">Từ khóa</label>
          <div class="ctl">
            <input id="keyword" v-model="keyword" type="text">
          </div>
        </div>

        <div class="fr">
          <label>Tình trạng</label>
          <div class="ctl">
            <label class="opt"><input v-model="statuses" type="checkbox" value="available"> Đang rảnh</label>
            <label class="opt"><input v-model="statuses" type="checkbox" value="borrowed"> Đang mượn</label>
          </div>
        </div>

        <div class="fr">
          <label>Thiết bị tôi đang mượn</label>
          <div class="ctl">
            <label class="opt"><input v-model="mine" type="checkbox"> Chỉ hiển thị thiết bị tôi đang mượn</label>
          </div>
        </div>

        <div class="btns">
          <button type="submit" class="btn pri">Tìm kiếm</button>
        </div>
      </form>

      <div v-if="notice" class="alert success">{{ notice }}</div>
      <div v-if="message" class="alert error">{{ message }}</div>

      <div class="cnt">
        <p class="count">Số thiết bị tìm thấy: {{ pagination.total }}</p>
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
            <th>Ảnh</th>
            <th>Mã thiết bị</th>
            <th>Tên thiết bị</th>
            <th>Tình trạng</th>
            <th>Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(item, index) in items" :key="item.id">
            <td>{{ (pagination.page - 1) * pagination.per_page + index + 1 }}</td>
            <td>
              <div class="img sm">
                <img v-if="item.image" :src="api.assetUrl('device', item.image)" :alt="item.name">
              </div>
            </td>
            <td>{{ item.code }}</td>
            <td>{{ item.name }}</td>
            <td>{{ statusLabels[item.status] }}</td>
            <td class="act">
              <!-- Mượn chỉ khi đang rảnh, Trả chỉ khi chính mình đang mượn; người khác đang mượn thì không có nút. -->
              <button
                v-if="item.status === 'available'"
                type="button"
                class="btn pri"
                @click="router.push(`/user/devices/${item.id}/borrow`)"
              >Mượn</button>
              <button
                v-else-if="item.status === 'mine'"
                type="button"
                class="btn pri"
                @click="router.push(`/user/devices/${item.id}/return`)"
              >Trả</button>
            </td>
          </tr>
          <tr v-if="items.length === 0">
            <td colspan="6">Không có thiết bị phù hợp.</td>
          </tr>
        </tbody>
      </table>

      <div v-if="pagination.total_pages > 1" class="btns">
        <button type="button" class="btn" :disabled="page <= 1" @click="goPage(page - 1)">Trước</button>
        <span>Trang {{ pagination.page }} / {{ pagination.total_pages }}</span>
        <button type="button" class="btn" :disabled="page >= pagination.total_pages" @click="goPage(page + 1)">Sau</button>
      </div>

      <div class="btns">
        <button type="button" class="btn" @click="router.push('/')">Trở về trang chủ</button>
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
</style>
