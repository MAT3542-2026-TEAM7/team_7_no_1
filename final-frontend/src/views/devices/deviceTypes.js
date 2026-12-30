import api from '@/services/api.js'

// Danh sách loại thiết bị cho ô chọn ở No8 / No9 / No10, kèm gợi ý mã kế tiếp
// (next_code = mã loại + số lớn nhất + 1). Tạm đọc qua devices.php?types=1 của B;
// khi C có device_types.php?all=1 thì có thể chuyển sang endpoint đó.
export async function loadDeviceTypes() {
  const data = await api.get('devices.php', { types: 1 })
  if (Array.isArray(data)) return data
  return Array.isArray(data?.items) ? data.items : []
}
