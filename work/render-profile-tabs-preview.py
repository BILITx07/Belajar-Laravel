from PIL import Image, ImageDraw, ImageFont

W, H = 1500, 1000
img = Image.new('RGB', (W, H), '#f4f6f9')
d = ImageDraw.Draw(img)
regular = ImageFont.truetype(r'C:\Windows\Fonts\segoeui.ttf', 14)
small = ImageFont.truetype(r'C:\Windows\Fonts\segoeui.ttf', 12)
bold = ImageFont.truetype(r'C:\Windows\Fonts\segoeuib.ttf', 15)
title = ImageFont.truetype(r'C:\Windows\Fonts\segoeuib.ttf', 26)

def box(coords, color, radius=12, outline=None, width=1):
    d.rounded_rectangle(coords, radius=radius, fill=color, outline=outline, width=width)

def text(x, y, value, ft=regular, color='#172033'):
    d.text((x, y), value, font=ft, fill=color)

def field(x, y, w, label, value):
    text(x, y, label, bold, '#334155')
    box((x, y+27, x+w, y+75), '#ffffff', 8, '#cbd5e1')
    text(x+14, y+42, value, regular, '#334155')

# Navigation rail and topbar
d.rectangle((0, 0, 78, H), fill='#ffffff')
box((18, 20, 60, 66), '#fad605', 10)
text(25, 33, 'PU', bold, '#10143a')
for i, item in enumerate(['HOME', 'MAP', 'LAY', 'GIS', 'SEC', 'USR']):
    text(19, 120+i*58, item, small, '#475569')
box((17, 482, 61, 526), '#10143a', 13)
text(22, 496, 'SET', small, '#ffffff')
text(20, 950, 'OUT', small, '#475569')
box((98, 18, 1478, 82), '#ffffff', 18, '#e2e8f0')
text(126, 39, 'SIPDIRA  /  Pengaturan Akun', bold, '#475569')
text(1040, 29, '11:18 WIB', bold, '#64748b')
text(1020, 52, 'Senin, 7 Desember 2026', small, '#8490a2')
box((1360, 25, 1455, 75), '#ffffff', 25, '#e2e8f0')
box((1368, 30, 1407, 70), '#fef3c7', 21, '#fad605', 2)
text(1383, 40, 'A', bold, '#10143a')
text(1416, 42, 'Admin', bold, '#b45309')

# Page header
text(120, 112, 'Profil & Keamanan Akun', title)
text(120, 151, 'Pengaturan akun lebih ringkas dalam satu ruang dengan navigasi per bagian.', regular, '#64748b')
box((120, 190, 1465, 300), '#ffffff', 15, '#e2e8f0')
box((145, 212, 211, 278), '#ffffff', 33, '#fad605', 4)
text(168, 229, 'A', ImageFont.truetype(r'C:\Windows\Fonts\segoeuib.ttf', 30), '#2854d8')
text(233, 216, 'Admin', ImageFont.truetype(r'C:\Windows\Fonts\segoeuib.ttf', 20))
text(233, 246, 'din***@gmail.com', regular, '#64748b')
box((233, 272, 344, 293), '#eff6ff', 11)
text(244, 274, 'SUPER ADMIN', small, '#2854d8')
box((1380, 224, 1440, 266), '#f8fafc', 9, '#e2e8f0')
text(1395, 237, 'Ubah', small, '#475569')

# Tab navigation
box((120, 320, 1465, 376), '#ffffff', 12, '#e2e8f0')
box((132, 328, 263, 368), '#10143a', 8)
text(163, 339, 'Profil', bold, '#ffffff')
text(303, 339, 'Email & Verifikasi', bold, '#64748b')
text(513, 339, 'Keamanan', bold, '#64748b')
text(1280, 339, 'Akun aktif', bold, '#059669')

# Profile tab content
box((120, 395, 1465, 944), '#ffffff', 15, '#e2e8f0')
text(155, 421, 'Informasi Profil', ImageFont.truetype(r'C:\Windows\Fonts\segoeuib.ttf', 19))
text(155, 452, 'Perbarui informasi dasar yang digunakan pada akun administrator.', regular, '#64748b')
d.line((155, 484, 1430, 484), fill='#e2e8f0', width=1)

# Account summary column
box((155, 515, 510, 895), '#f8fafc', 12)
text(182, 540, 'Ringkasan akun', bold, '#334155')
box((182, 582, 248, 648), '#ffffff', 33, '#fad605', 4)
text(205, 598, 'A', ImageFont.truetype(r'C:\Windows\Fonts\segoeuib.ttf', 29), '#2854d8')
text(182, 671, 'Admin', ImageFont.truetype(r'C:\Windows\Fonts\segoeuib.ttf', 20))
text(182, 702, 'din***@gmail.com', regular, '#64748b')
d.line((182, 741, 480, 741), fill='#e2e8f0', width=1)
text(182, 765, 'ROLE', small, '#64748b')
text(182, 785, 'Super Admin', bold, '#2854d8')
text(182, 827, 'STATUS AKUN', small, '#64748b')
text(182, 847, 'Aktif dan terlindungi', bold, '#059669')

# Main editable fields
field(555, 526, 390, 'Nama lengkap *', 'Admin')
field(975, 526, 420, 'Nama pengguna', 'Admin')
text(555, 630, 'Foto profil', bold, '#334155')
box((555, 660, 700, 708), '#ffffff', 8, '#cbd5e1')
text(578, 674, 'Pilih foto', bold, '#2854d8')
text(720, 677, 'PNG atau JPG, ukuran maksimal 2 MB.', small, '#64748b')
box((555, 752, 1395, 802), '#f8fafc', 8)
text(575, 769, 'Email utama', bold, '#334155')
text(765, 769, 'din***@gmail.com', regular, '#64748b')
text(555, 824, 'Email baru dan kata sandi dikelola di bagian Email & Verifikasi.', small, '#64748b')
box((555, 865, 1395, 913), '#2854d8', 9)
text(878, 879, 'Simpan perubahan profil', bold, '#ffffff')

img.save(r'C:\Users\user\Proyek_Billi\Belajar-Laravel\work\profile-account-tabs-preview.png')
