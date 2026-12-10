from PIL import Image, ImageDraw, ImageFont

W, H = 1500, 1000
img = Image.new('RGB', (W, H), '#f4f6f9')
d = ImageDraw.Draw(img)
font_path = r'C:\Windows\Fonts\segoeui.ttf'
bold_path = r'C:\Windows\Fonts\segoeuib.ttf'

def font(size, bold=False):
    return ImageFont.truetype(bold_path if bold else font_path, size)

def box(x1, y1, x2, y2, fill, radius=12, outline=None, width=1):
    d.rounded_rectangle((x1, y1, x2, y2), radius=radius, fill=fill, outline=outline, width=width)

def txt(x, y, value, size=15, color='#172033', bold=False):
    d.text((x, y), value, font=font(size, bold), fill=color)

def line(x1, y1, x2, y2, color='#e2e8f0', width=1):
    d.line((x1, y1, x2, y2), fill=color, width=width)

# Application rail
d.rectangle((0, 0, 78, H), fill='#ffffff')
box(18, 20, 60, 66, '#fad605', 10)
txt(26, 31, 'PU', 13, '#10143a', True)
for i, glyph in enumerate(['HOME', 'MAP', 'LAY', 'GIS', 'SEC', 'USR', 'LOG']):
    y = 110 + i * 58
    if i == 6:
        box(17, y-6, 61, y+38, '#10143a', 13)
        txt(29, y+3, 'SET', 12, '#ffffff', True)
    else:
        txt(28, y, glyph, 22, '#475569', True)
txt(28, 948, 'OUT', 10, '#475569', True)

# Top bar
box(98, 18, 1478, 82, '#ffffff', 18, '#e2e8f0')
txt(126, 38, 'SIPDIRA', 15, '#475569', True)
txt(195, 37, '/', 17, '#cbd5e1')
txt(220, 38, 'Pengaturan Akun', 15, '#64748b', True)
txt(1030, 30, '11:18 WIB', 16, '#64748b', True)
txt(1002, 51, 'Senin, 7 Desember 2026', 12, '#8490a2')
box(1250, 27, 1296, 73, '#f8fafc', 23, '#e2e8f0')
txt(1265, 38, 'FS', 12, '#475569', True)
box(1306, 27, 1352, 73, '#f8fafc', 23, '#e2e8f0')
txt(1321, 39, '!', 17, '#475569', True)
box(1364, 25, 1455, 75, '#ffffff', 26, '#e2e8f0')
box(1370, 29, 1408, 69, '#fef3c7', 21, '#fad605', 2)
txt(1383, 39, 'A', 17, '#10143a', True)
txt(1415, 40, 'Admin', 14, '#b45309', True)

# Page heading
txt(120, 112, 'Profil & Keamanan Akun', 26, '#172033', True)
txt(120, 150, 'Kelola identitas, email, dan keamanan akun WebGIS Anda.', 15, '#64748b')
box(1240, 112, 1465, 154, '#ffffff', 22, '#cbd5e1')
txt(1260, 123, '<<  Kembali ke Dashboard', 13, '#475569', True)

left, mid, right, bottom = 120, 191, 720, 944
left2, right2 = 740, 1465

def panel(x1, x2, title, tag):
    box(x1, mid, x2, bottom, '#ffffff', 15, '#e2e8f0')
    d.rounded_rectangle((x1, mid, x2, mid+65), radius=15, fill='#ffffff', outline='#e2e8f0', width=1)
    d.rectangle((x1, mid+48, x2, mid+65), fill='#ffffff')
    line(x1, mid+65, x2, mid+65)
    txt(x1+28, mid+22, 'i', 19, '#2854d8', True)
    txt(x1+58, mid+22, title, 17, '#334155', True)
    box(x2-145, mid+18, x2-24, mid+47, '#f8fafc', 7, '#e2e8f0')
    txt(x2-131, mid+25, tag, 11, '#64748b', True)

panel(left, right, 'Informasi Akun', 'Profil pribadi')
panel(left2, right2, 'Keamanan & Kata Sandi', 'Proteksi akun')

# Identity summary
box(143, 275, 697, 387, '#f8fafc', 12)
d.ellipse((164, 292, 235, 363), fill='#ffffff', outline='#fad605', width=4)
txt(188, 310, 'A', 31, '#2854d8', True)
txt(253, 294, 'Admin', 19, '#172033', True)
txt(253, 321, 'din***@gmail.com', 13, '#64748b')
box(253, 347, 369, 372, '#eff6ff', 13)
txt(264, 352, 'SUPER ADMIN', 9, '#2854d8', True)
box(377, 347, 473, 372, '#ecfdf5', 13)
txt(388, 352, 'AKUN AKTIF', 9, '#059669', True)

def field(x, y, width, label, value='', placeholder=False):
    txt(x, y, label, 12, '#334155', True)
    box(x, y+23, x+width, y+65, '#ffffff', 8, '#cbd5e1')
    if value:
        txt(x+13, y+34, value, 13, '#334155', True)
    else:
        txt(x+13, y+34, label if placeholder else '', 12, '#94a3b8')

field(148, 407, 544, 'Nama lengkap *', 'Admin')
box(148, 485, 692, 531, '#2854d8', 9)
txt(318, 497, 'Simpan perubahan profil', 13, '#ffffff', True)
line(148, 550, 692, 550)
txt(148, 568, 'Email terdaftar', 14, '#334155', True)
box(148, 596, 692, 641, '#f8fafc', 8)
txt(160, 608, 'Saat ini din***@gmail.com - email baru perlu verifikasi kode.', 11, '#64748b')
field(148, 658, 544, 'Email baru', 'nama@instansi.go.id')
field(148, 738, 544, 'Password saat ini', '**********')
box(148, 816, 692, 862, '#ffffff', 9, '#2854d8')
txt(316, 828, 'Kirim kode verifikasi', 13, '#2854d8', True)
txt(148, 883, 'Email baru aktif setelah kode OTP berhasil diverifikasi.', 11, '#64748b')

# Security form
txt(770, 282, 'Perbarui kata sandi secara berkala untuk menjaga akun dari akses tidak berwenang.', 13, '#64748b')
txt(770, 304, 'Gunakan minimal 8 karakter dengan kombinasi huruf, angka, atau simbol.', 13, '#64748b')
line(770, 334, 1435, 334)
field(770, 356, 665, 'Password saat ini *', 'Masukkan kata sandi saat ini')
txt(1398, 389, 'O', 14, '#64748b')
field(770, 448, 665, 'Password baru *', 'Minimal 8 karakter')
txt(1398, 481, 'O', 14, '#64748b')
for j, color in enumerate(['#059669', '#e2e8f0', '#e2e8f0', '#e2e8f0']):
    box(770+j*167, 520, 928+j*167, 525, color, 3)
txt(770, 534, 'Kekuatan kata sandi akan terlihat saat Anda mulai mengetik.', 11, '#64748b')
field(770, 576, 665, 'Konfirmasi password baru *', 'Ketik ulang password baru')
txt(1398, 609, 'O', 14, '#64748b')
box(770, 658, 1435, 706, '#2854d8', 9)
txt(1007, 674, 'Perbarui kata sandi', 14, '#ffffff', True)
box(770, 728, 1435, 786, '#f8fafc', 9)
txt(789, 741, 'OK', 11, '#059669', True)
txt(817, 739, 'Jangan gunakan kata sandi yang sama dengan akun lain.', 12, '#64748b')
txt(817, 760, 'Perubahan berlaku setelah kata sandi baru disimpan.', 11, '#64748b')

img.save(r'C:\Users\user\Proyek_Billi\Belajar-Laravel\work\profile-account-preview.png')

