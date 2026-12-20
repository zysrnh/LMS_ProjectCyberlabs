export default (rows, url) => ({
    rows, busy: false, message: '',
    add(type) {
        this.rows.push({type, key:'', parts:Array.from({length:5}, () => ({text:'', image:''}))});
        this.message = '';
    },
    async upload(input, part) {
        const file = input.files[0];
        if (!file) return;
        input.value = '';
        this.busy = true;
        this.message = '';
        try {
            if (part) {
                if (!['image/jpeg','image/png','image/webp'].includes(file.type) || file.size > 3300000)
                    throw Error('Pilih JPG, PNG atau WebP maksimal 3 MB.');
                part.image = await new Promise((resolve,reject) => {
                    const reader = new FileReader();
                    reader.onload = () => resolve(reader.result);
                    reader.onerror = () => reject(Error('Gambar tidak terbaca.'));
                    reader.readAsDataURL(file);
                });
            } else {
                const data = new FormData();
                data.append('document', file);
                const response = await fetch(url, {method:'POST', body:data, headers:{
                    Accept:'application/json', 'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content
                }});
                const result = await response.json();
                if (!response.ok) throw Error(result.message || 'Periksa isi template.');
                if (this.rows.length + result.length > 50) throw Error('Maksimal 50 soal per materi.');
                this.rows.push(...result);
                this.message = result.length + ' soal ditambahkan. Periksa sebelum menyimpan.';
            }
        } catch (e) {
            this.message = e instanceof SyntaxError ? 'Dokumen gagal dibaca. Periksa format dan ukuran file.' : e.message;
        } finally {
            this.busy = false;
        }
    }
});
