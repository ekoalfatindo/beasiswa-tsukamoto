let nextId = 1

class ToastStore {
  items = $state([])

  push({ title = '', message = '', type = 'success', duration = 4500 }) {
    const id = nextId++
    this.items = [...this.items, { id, title, message, type }]

    if (duration > 0) {
      setTimeout(() => this.remove(id), duration)
    }

    return id
  }

  success(message, title = 'Berhasil') {
    return this.push({ title, message, type: 'success' })
  }

  error(message, title = 'Gagal') {
    return this.push({ title, message, type: 'error', duration: 6000 })
  }

  info(message, title = 'Informasi') {
    return this.push({ title, message, type: 'info' })
  }

  remove(id) {
    this.items = this.items.filter((item) => item.id !== id)
  }
}

export const toast = new ToastStore()