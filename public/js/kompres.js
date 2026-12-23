(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const inputs = Array.from(document.querySelectorAll('input[type="file"][accept*="jpg"], input[type="file"][accept*="png"], input[type="file"][accept*="jpeg"]'));
        if (inputs.length === 0) return;

        inputs.forEach(function (input) {
            const pratinjau = document.createElement('div');
            pratinjau.className = 'unggah-pratinjau';
            pratinjau.setAttribute('aria-live', 'polite');
            input.insertAdjacentElement('afterend', pratinjau);

            input.addEventListener('change', function () {
                const files = Array.from(input.files || []).filter(function (file) {
                    return file.type.startsWith('image/');
                });
                pratinjau.innerHTML = '';

                if (files.length === 0) return;

                const judul = document.createElement('strong');
                judul.textContent = files.length === 1 ? '1 foto dipilih' : files.length + ' foto dipilih';
                pratinjau.appendChild(judul);

                files.forEach(function (file) {
                    const baris = document.createElement('div');
                    baris.className = 'unggah-pratinjau-item';
                    const gambar = document.createElement('img');
                    gambar.src = URL.createObjectURL(file);
                    gambar.alt = file.name;
                    const nama = document.createElement('span');
                    nama.textContent = file.name;
                    baris.appendChild(gambar);
                    baris.appendChild(nama);
                    pratinjau.appendChild(baris);
                });
            });
        });

        function kompres(file) {
            if (!file.type.startsWith('image/')) return Promise.resolve(file);

            return new Promise(function (resolve, reject) {
                const pembaca = new FileReader();
                pembaca.onload = function () {
                    const gambar = new Image();
                    gambar.onload = function () {
                        const sisiTerpanjang = Math.max(gambar.width, gambar.height);
                        const skala = sisiTerpanjang > 1600 ? 1600 / sisiTerpanjang : 1;
                        const lebar = Math.round(gambar.width * skala);
                        const tinggi = Math.round(gambar.height * skala);
                        const canvas = document.createElement('canvas');
                        canvas.width = lebar;
                        canvas.height = tinggi;
                        const context = canvas.getContext('2d');
                        context.fillStyle = '#ffffff';
                        context.fillRect(0, 0, lebar, tinggi);
                        context.drawImage(gambar, 0, 0, lebar, tinggi);
                        canvas.toBlob(function (blob) {
                            if (!blob) {
                                reject(new Error('Gambar tidak dapat dikompres.'));
                                return;
                            }
                            const nama = file.name.replace(/\.[^.]+$/, '') + '.jpg';
                            resolve(new File([blob], nama, { type: 'image/jpeg' }));
                        }, 'image/jpeg', 0.82);
                    };
                    gambar.onerror = function () {
                        reject(new Error('Gambar tidak dapat dibaca.'));
                    };
                    gambar.src = pembaca.result;
                };
                pembaca.onerror = function () {
                    reject(new Error('Gambar tidak dapat dibaca.'));
                };
                pembaca.readAsDataURL(file);
            });
        }

        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', async function (event) {
                const inputGambar = Array.from(form.querySelectorAll('input[type="file"][accept*="jpg"], input[type="file"][accept*="png"], input[type="file"][accept*="jpeg"]'));
                if (inputGambar.length === 0) return;

                event.preventDefault();

                try {
                    let total = 0;
                    for (const input of inputGambar) {
                        const files = Array.from(input.files || []);
                        if (files.length === 0) continue;

                        const kompresan = await Promise.all(files.map(kompres));
                        const transfer = new DataTransfer();
                        kompresan.forEach(function (file) {
                            transfer.items.add(file);
                            total += file.size;
                        });
                        input.files = transfer.files;
                    }

                    if (total >= 4 * 1024 * 1024) {
                        let pesan = form.querySelector('.pesan-kompres-gambar');
                        if (!pesan) {
                            pesan = document.createElement('p');
                            pesan.className = 'pesan gagal pesan-kompres-gambar';
                            pesan.setAttribute('role', 'alert');
                            form.prepend(pesan);
                        }
                        pesan.textContent = 'Total ukuran foto harus kurang dari 4 MB. Kurangi jumlah foto atau pilih foto yang lebih kecil.';
                        return;
                    }

                    form.querySelector('.pesan-kompres-gambar')?.remove();
                    form.submit();
                } catch (error) {
                    let pesan = form.querySelector('.pesan-kompres-gambar');
                    if (!pesan) {
                        pesan = document.createElement('p');
                        pesan.className = 'pesan gagal pesan-kompres-gambar';
                        pesan.setAttribute('role', 'alert');
                        form.prepend(pesan);
                    }
                    pesan.textContent = 'Foto tidak dapat diproses. Pilih kembali JPG atau PNG.';
                }
            });
        });
    });
})();
