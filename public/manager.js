document.addEventListener('alpine:init', () => Alpine.data('manager', () => ({
    user: {}, action: '', reason: '', password: '', force: true, visible: false,
    confirmed: '', uncertain: false, busy: false, result: '', notice: '',
    init() {
        window.addEventListener('pagehide', () => this.clear())
    },
    clear() {
        this.result = this.password = this.reason = this.notice = ''
        this.confirmed = ''
        this.uncertain = false
        this.visible = false
        this.force = true
    },
    openPanel(button, action) {
        this.clear()
        this.user = JSON.parse(button.parentElement.dataset.account)
        this.action = action
        this.$refs.panel.showModal()
    },
    closePanel() {
        if (this.busy) return
        const refresh = !!this.confirmed || this.uncertain
        this.clear()
        this.$refs.panel.close()
        if (refresh) location.reload()
    },
    generate() {
        const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789'
        let value = ''
        while (value.length < 10) {
            const byte = crypto.getRandomValues(new Uint8Array(1))[0]
            if (byte < 256 - 256 % alphabet.length) value += alphabet[byte % alphabet.length]
        }
        this.password = value
        this.visible = true
    },
    async save() {
        if (this.busy || this.confirmed || this.uncertain) return
        this.busy = true
        this.notice = ''
        const {user_id, username, email, disabled} = this.user
        const data = {username, email, disabled: Number(disabled), reason: this.reason}
        if (this.action === 'reset') Object.assign(data, {password: this.password, force: this.force})
        try {
            const response = await fetch('/admin/ojs-users/'+user_id+'/'+this.action, {
                method: 'POST', headers: {'Content-Type':'application/json', Accept:'application/json',
                'X-CSRF-TOKEN':document.querySelector('[name="_token"]').value},
                body: JSON.stringify(data)
            })
            const body = await response.json()
            this.$refs.panel.scrollTop = 0
            if (!response.ok) {
                if (response.status === 422) this.notice = body.message
                else if (response.status === 429) this.notice = 'Terlalu banyak permintaan. Tunggu satu menit.'
                else if ([401,403,419].includes(response.status)) this.notice = 'Akses ditolak atau sesi berakhir. Muat ulang halaman.'
                else throw new Error()
            } else {
                if (body.verified !== true || !body.confirmation) throw new Error()
                this.password = ''
                this.result = body.message
                this.confirmed = body.confirmation
            }
        } catch {
            this.uncertain = true
            this.$refs.panel.scrollTop = 0
            this.notice = 'Hasil belum terkonfirmasi. Tutup dan periksa riwayat sebelum mengulang.'
        } finally { this.busy = false }
    },
    async copy() {
        try {
            await navigator.clipboard.writeText(this.result)
            this.notice = 'Pesan disalin.'
        } catch {
            this.$refs.message.select()
            this.notice = 'Salin teks yang dipilih secara manual.'
        }
    }
})))
